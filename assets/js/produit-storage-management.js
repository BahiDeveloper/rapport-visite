class OuvrageProductsManager {
    constructor() {
        this.storageKey = 'dym_ouvrage_products';
    }

    // Méthode pour fusionner les produits avec gestion des doublons
    mergeProduits(ouvrageId, newProduits) {
        const storedData = this.getAllProduits();
        
        // Initialiser un conteneur pour les produits fusionnés
        const mergedProduits = {};

        // D'abord ajouter les produits existants
        if (storedData[ouvrageId]) {
            storedData[ouvrageId].forEach(produit => {
                const key = produit.id ? `id-${produit.id}` : `name-${produit.designation}`;
                mergedProduits[key] = {
                    ...produit,
                    quantite: produit.quantite || 0
                };
            });
        }

        // Fusionner les nouveaux produits
        newProduits.forEach(produit => {
            const key = produit.id ? `id-${produit.id}` : `name-${produit.designation}`;
            
            if (mergedProduits[key]) {
                // Si le produit existe déjà, mettre à jour la quantité et le prix
                mergedProduits[key].quantite = produit.quantite;
                mergedProduits[key].prixUnitaire = produit.prixUnitaire;
            } else {
                // Sinon ajouter le nouveau produit
                mergedProduits[key] = produit;
            }
        });

        // Convertir l'objet fusionné en tableau
        const finalProduits = Object.values(mergedProduits);

        // Sauvegarder les produits fusionnés
        storedData[ouvrageId] = finalProduits;
        
        try {
            localStorage.setItem(this.storageKey, JSON.stringify(storedData));
            return true;
        } catch (error) {
            console.error('Erreur lors de la sauvegarde des produits:', error);
            return false;
        }
    }

    // Méthode pour supprimer les produits d'un ouvrage spécifique
    clearOuvrageProduits(ouvrageId) {
        const storedData = this.getAllProduits();
        delete storedData[ouvrageId];
        
        try {
            localStorage.setItem(this.storageKey, JSON.stringify(storedData));
            return true;
        } catch (error) {
            console.error('Erreur lors de la suppression des produits:', error);
            return false;
        }
    }

    // Les autres méthodes restent identiques...
}

// Modification de la validation des produits
document.getElementById('validerProduits').addEventListener('click', function() {
    if (currentOuvrageRow) {
        const produitRows = document.querySelectorAll('#produitTableBody tr');
        const produitsData = [];
        
        produitRows.forEach(row => {
            const inputProduit = row.querySelector('.produit-autocomplete');
            const hiddenInput = row.querySelector('.produit-id');
            
            if (inputProduit && inputProduit.value) {
                const productId = hiddenInput ? hiddenInput.value : null;
                const productName = inputProduit.value;
                const quantite = parseFloat(row.querySelector('.quantite-produit').value) || 0;
                const unite = row.querySelector('.unite-produit').textContent;
                const prixUnitaire = parseFloat(row.querySelector('.prix-unitaire-produit').value) || 0;
                
                if (productName && quantite > 0) {
                    produitsData.push({
                        id: productId,
                        designation: productName,
                        quantite: quantite,
                        unite: unite,
                        prixUnitaire: prixUnitaire
                    });
                }
            }
        });

        // Sauvegarde côté serveur et localStorage
        fetch('controller/sauvegarder_produits_instantanes.php', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json'
            },
            body: JSON.stringify({
                ouvrage_id: currentOuvrageId,
                produits: produitsData,
                update_ouvrage_price: true
            })
        })
        .then(response => response.json())
        .then(result => {
            if (result.success) {
                // Fusionner et sauvegarder dans le localStorage
                ouvrageProductsManager.mergeProduits(currentOuvrageId, produitsData);

                const totalProduits = calculerTotalProduits();
                
                // Mettre à jour le prix unitaire de l'ouvrage
                currentOuvrageRow.querySelector('.prix-unitaire').value = totalProduits.toFixed(2);
                
                // Mettre à jour le total de l'ouvrage
                const quantite = parseFloat(currentOuvrageRow.querySelector('.quantite').value) || 1;
                const totalOuvrage = totalProduits * quantite;
                currentOuvrageRow.querySelector('.total-ligne').textContent = 
                    totalOuvrage.toLocaleString('fr-FR', { 
                        style: 'currency', 
                        currency: 'XOF', 
                        minimumFractionDigits: 0 
                    });
                
                // Stocker les produits comme attribut de données
                currentOuvrageRow.dataset.produits = JSON.stringify(produitsData);
                
                // Mettre à jour les totaux globaux
                updateTotaux();
                
                // Fermer le modal
                produitModal.hide();

                // Message de confirmation
                Swal.fire({
                    icon: 'success',
                    title: 'Produits sauvegardés',
                    text: `${produitsData.length} produit(s) ont été ajoutés à l'ouvrage`,
                    toast: true,
                    position: 'top-end',
                    showConfirmButton: false,
                    timer: 3000
                });
            } else {
                Swal.fire({
                    icon: 'error',
                    title: 'Erreur',
                    text: result.message || 'Impossible de sauvegarder les produits'
                });
            }
        })
        .catch(error => {
            console.error('Erreur:', error);
            Swal.fire({
                icon: 'error',
                title: 'Erreur de réseau',
                text: 'Impossible de sauvegarder les produits'
            });
        });
    }
});

// Modification du chargement des produits pour un ouvrage
function chargerProduitsPourOuvrage(ouvrageId) {
    currentOuvrageId = ouvrageId;
    
    // Vérifier d'abord les produits stockés localement
    const localStoredProduits = ouvrageProductsManager.getProduits(ouvrageId);
    
    if (localStoredProduits.length > 0) {
        const produitTableBody = document.getElementById('produitTableBody');
        produitTableBody.innerHTML = ''; // Vider le tableau

        let totalProduits = 0;
        localStoredProduits.forEach(produit => {
            const totalProduit = produit.quantite * produit.prixUnitaire;
            totalProduits += totalProduit;

            ajouterProduitRow(produit);
        });

        document.getElementById('totalProduits').textContent = 
            totalProduits.toLocaleString('fr-FR', { 
                style: 'currency', 
                currency: 'XOF', 
                minimumFractionDigits: 0 
            });

        return; // Sortir après avoir chargé les produits locaux
    }

    // Charger depuis le serveur si pas de produits locaux
    fetch(`controller/get_ouvrage_products.php?ouvrage_id=${ouvrageId}`)
        .then(response => response.json())
        .then(produits => {
            const produitTableBody = document.getElementById('produitTableBody');
            produitTableBody.innerHTML = ''; // Vider le tableau

            if (produits && produits.length > 0) {
                let totalProduits = 0;
                
                produits.forEach(produit => {
                    const totalProduit = produit.quantite * produit.prix_unitaire;
                    totalProduits += totalProduit;

                    // Convertir les données du serveur au format attendu
                    ajouterProduitRow({
                        id: produit.id,
                        designation: produit.designation,
                        quantite: produit.quantite,
                        unite: produit.unite,
                        prixUnitaire: produit.prix_unitaire
                    });
                });

                document.getElementById('totalProduits').textContent = 
                    totalProduits.toLocaleString('fr-FR', { 
                        style: 'currency', 
                        currency: 'XOF', 
                        minimumFractionDigits: 0 
                    });

                // Sauvegarder dans localStorage
                ouvrageProductsManager.mergeProduits(ouvrageId, produits.map(p => ({
                    id: p.id,
                    designation: p.designation,
                    quantite: p.quantite,
                    unite: p.unite,
                    prixUnitaire: p.prix_unitaire
                })));
            } else {
                // Ajouter une ligne vide
                ajouterProduitRow();
            }
        })
        .catch(error => {
            console.error('Erreur lors du chargement des produits:', error);
            ajouterProduitRow();
        });
}