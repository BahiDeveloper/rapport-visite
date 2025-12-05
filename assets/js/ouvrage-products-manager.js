/**
 * Gestionnaire pour les produits associés aux ouvrages
 * Ce module permet de stocker temporairement les produits dans le localStorage
 * et d'y accéder plus tard
 */
const ouvrageProductsManager = {
    /**
     * Clé utilisée pour le stockage dans localStorage
     */
    storageKey: 'ouvrage_products',
    
    /**
     * Initialise le stockage si nécessaire
     */
    init: function() {
        if (!localStorage.getItem(this.storageKey)) {
            localStorage.setItem(this.storageKey, JSON.stringify({}));
        }
    },
    
    /**
     * Récupère tous les produits stockés
     * @returns {Object} Tous les produits stockés par ouvrage
     */
    getAllProduits: function() {
        this.init();
        return JSON.parse(localStorage.getItem(this.storageKey));
    },
    
    /**
     * Récupère les produits pour un ouvrage spécifique
     * @param {string|number} ouvrageId - ID de l'ouvrage
     * @returns {Array} Tableau des produits pour cet ouvrage
     */
    getProduits: function(ouvrageId) {
        const allProduits = this.getAllProduits();
        return allProduits[ouvrageId] || [];
    },
    
    /**
     * Enregistre les produits pour un ouvrage
     * @param {string|number} ouvrageId - ID de l'ouvrage
     * @param {Array} produits - Tableau des produits à stocker
     */
    setProduits: function(ouvrageId, produits) {
        const allProduits = this.getAllProduits();
        allProduits[ouvrageId] = this._normalizeProduits(produits);
        this._saveAllProduits(allProduits);
    },
    
    /**
     * Fusionne les produits existants avec de nouveaux produits
     * @param {string|number} ouvrageId - ID de l'ouvrage
     * @param {Array} nouveauxProduits - Nouveaux produits à fusionner
     */
    mergeProduits: function(ouvrageId, nouveauxProduits) {
        const produits = this.getProduits(ouvrageId);
        
        // Créer une map des produits existants
        const produitsMap = {};
        produits.forEach(p => {
            const key = p.id || p.designation;
            produitsMap[key] = p;
        });
        
        // Fusionner avec les nouveaux produits
        nouveauxProduits.forEach(np => {
            const key = np.id || np.designation;
            const prix = parseFloat(np.prix_moyen || np.prixUnitaire || np.unit_price) || 0;
            if (produitsMap[key]) {
                // Si le produit existe déjà, mettre à jour la quantité
                produitsMap[key].quantite = parseFloat(np.quantite);
                produitsMap[key].prixUnitaire = prix;
            } else {
                // Sinon, ajouter le nouveau produit
                produitsMap[key] = Object.assign({}, np, { prixUnitaire: prix });
            }
        });
        
        // Convertir la map en tableau
        const nouveauProduits = Object.values(produitsMap);
        this.setProduits(ouvrageId, nouveauProduits);

        return nouveauProduits;
    },

    /**
     * Applique un gabarit en remplaçant les produits existants
     * @param {string|number} ouvrageId - ID de l'ouvrage
     * @param {Array} produitsGabarit - Produits provenant du gabarit
     * @returns {Array} Liste des produits du gabarit
     */
    applyGabarit: function(ouvrageId, produitsGabarit) {
        this.setProduits(ouvrageId, produitsGabarit);
        return produitsGabarit;
    },
    
    /**
     * Supprime les produits pour un ouvrage
     * @param {string|number} ouvrageId - ID de l'ouvrage
     */
    removeProduits: function(ouvrageId) {
        const allProduits = this.getAllProduits();
        delete allProduits[ouvrageId];
        this._saveAllProduits(allProduits);
    },

    /**
     * Nettoie tout le stockage
     */
    clearAll: function() {
        this._saveAllProduits({});
    },

    /**
     * Normalise les produits afin de réduire la taille stockée
     * @param {Array} produits
     * @returns {Array}
     */
    _normalizeProduits: function(produits) {
        return (produits || []).map(produit => ({
            id: produit.id ?? null,
            designation: produit.designation ?? produit.libelle ?? '',
            description: produit.description ?? '',
            quantite: parseFloat(produit.quantite) || 0,
            prixUnitaire: parseFloat(produit.prixUnitaire ?? produit.prix_moyen ?? produit.prixUnitaireHT ?? produit.unit_price) || 0,
            unite: produit.unite ?? produit.uniteMesure ?? produit.unit ?? '',
            tva: parseFloat(produit.tva ?? produit.taxe ?? produit.taux_tva) || 0
        }));
    },

    /**
     * Sauvegarde sécurisée avec gestion de dépassement de quota
     * @param {Object} allProduits
     */
    _saveAllProduits: function(allProduits) {
        try {
            localStorage.setItem(this.storageKey, JSON.stringify(allProduits));
        } catch (error) {
            if (this._isQuotaExceeded(error)) {
                console.warn('Le stockage des produits dépasse le quota autorisé. Vidage du cache.', error);
                localStorage.removeItem(this.storageKey);
            } else {
                throw error;
            }
        }
    },

    /**
     * Détermine si l'erreur est liée au quota de stockage
     * @param {Error} error
     * @returns {boolean}
     */
    _isQuotaExceeded: function(error) {
        const quotaExceeded = error && (error.code === 22 || error.code === 1014);
        if (!quotaExceeded && error && error.name) {
            return /QuotaExceededError/i.test(error.name);
        }
        return quotaExceeded;
    }
};

// Initialiser au chargement
document.addEventListener('DOMContentLoaded', function() {
    ouvrageProductsManager.init();
});
