/**
 * Gestionnaire des produits utilisant localStorage
 * Ce script gère le stockage local des produits pour chaque ouvrage
 */
const ProduitsManager = {
    // Préfixe pour toutes les clés de stockage
    prefix: 'devis_produits_',
    
    // Génère la clé de stockage pour un ouvrage
    getKey: function(ouvrageId) {
        return this.prefix + ouvrageId;
    },
    
    // Sauvegarde les produits d'un ouvrage dans localStorage
    sauvegarder: function(ouvrageId, produits) {
        if (!ouvrageId) {
            console.error("Erreur: ID d'ouvrage non défini");
            return false;
        }
        
        try {
            const key = this.getKey(ouvrageId);
            localStorage.setItem(key, JSON.stringify(produits));
            console.log(`Produits sauvegardés pour l'ouvrage ${ouvrageId}:`, produits.length);
            return true;
        } catch (error) {
            console.error(`Erreur lors de la sauvegarde des produits pour l'ouvrage ${ouvrageId}:`, error);
            return false;
        }
    },
    
    // Récupère les produits d'un ouvrage depuis localStorage
    charger: function(ouvrageId) {
        if (!ouvrageId) {
            console.error("Erreur: ID d'ouvrage non défini");
            return [];
        }
        
        try {
            const key = this.getKey(ouvrageId);
            const data = localStorage.getItem(key);
            
            if (!data) {
                return [];
            }
            
            const produits = JSON.parse(data);
            console.log(`Produits chargés pour l'ouvrage ${ouvrageId}:`, produits.length);
            return produits;
        } catch (error) {
            console.error(`Erreur lors du chargement des produits pour l'ouvrage ${ouvrageId}:`, error);
            return [];
        }
    },
    
    // Supprime les produits d'un ouvrage dans localStorage
    supprimer: function(ouvrageId) {
        if (!ouvrageId) {
            return false;
        }
        
        try {
            const key = this.getKey(ouvrageId);
            localStorage.removeItem(key);
            console.log(`Produits supprimés pour l'ouvrage ${ouvrageId}`);
            return true;
        } catch (error) {
            console.error(`Erreur lors de la suppression des produits pour l'ouvrage ${ouvrageId}:`, error);
            return false;
        }
    },
    
    // Récupère les IDs de tous les ouvrages ayant des produits stockés
    getOuvragesIds: function() {
        const ouvragesIds = [];
        
        for (let i = 0; i < localStorage.length; i++) {
            const key = localStorage.key(i);
            
            if (key && key.startsWith(this.prefix)) {
                const ouvrageId = key.substring(this.prefix.length);
                ouvragesIds.push(ouvrageId);
            }
        }
        
        return ouvragesIds;
    },
    
    // Nettoie tous les produits stockés (à appeler après la validation finale du devis)
    nettoyerTout: function() {
        try {
            const keysToRemove = [];
            
            for (let i = 0; i < localStorage.length; i++) {
                const key = localStorage.key(i);
                
                if (key && key.startsWith(this.prefix)) {
                    keysToRemove.push(key);
                }
            }
            
            keysToRemove.forEach(key => localStorage.removeItem(key));
            console.log(`${keysToRemove.length} entrées de produits nettoyées`);
            
            return true;
        } catch (error) {
            console.error("Erreur lors du nettoyage des produits:", error);
            return false;
        }
    },
    
    // Calcule le total des produits pour un ouvrage
    calculerTotal: function(ouvrageId) {
        const produits = this.charger(ouvrageId);
        let total = 0;
        
        produits.forEach(produit => {
            const quantite = parseFloat(produit.quantite) || 0;
            const prix = parseFloat(produit.prix_moyen || produit.prix_unitaire || produit.unit_price) || 0;
            total += quantite * prix;
        });
        
        return total;
    }
};