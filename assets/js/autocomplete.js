/**
 * Gestion de l'autocomplétion pour les produits
 */
class ProduitsAutocomplete {
    constructor() {
        this.produitsList = [];
        this.initialized = false;
    }
    
    /**
     * Initialise l'autocomplétion
     */
    init() {
        if (this.initialized) return;
        
        this.chargerProduits()
            .then(() => {
                this.setupAutoComplete();
                this.initialized = true;
                console.log('Autocomplétion initialisée avec succès');
            })
            .catch(error => {
                console.error('Erreur d\'initialisation de l\'autocomplétion:', error);
            });
    }
    
    /**
     * Charge la liste des produits depuis le serveur
     */
    chargerProduits() {
        return fetch('controller/get_products_list.php')
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    this.produitsList = data.products;
                    return this.produitsList;
                } else {
                    throw new Error(data.message || 'Erreur de chargement des produits');
                }
            });
    }
    
    /**
     * Configure l'autocomplétion sur les éléments requis
     */
    setupAutoComplete() {
        // S'assurer que jQuery et jQuery UI sont chargés
        this.loadDependencies()
            .then(() => {
                // Appliquer l'autocomplétion aux champs existants
                document.querySelectorAll('.produit-autocomplete').forEach(input => {
                    this.attachAutocomplete(input);
                });
                
                // Observer les modifications du DOM pour les nouveaux champs
                this.setupMutationObserver();
            });
    }
    
    /**
     * Attache l'autocomplétion à un élément input
     */
    attachAutocomplete(input) {
        if (!input || typeof $ === 'undefined' || typeof $.ui === 'undefined') return;
        
        // Éviter d'attacher plusieurs fois
        if ($(input).autocomplete('instance')) return;
        
        $(input).autocomplete({
            source: (request, response) => {
                const term = request.term.toLowerCase();
                const matches = this.produitsList
                    .filter(p => p.product_name.toLowerCase().includes(term))
                    .slice(0, 10);
                
                response(matches.map(p => ({
                    label: p.product_name,
                    value: p.product_name,
                    id: p.id,
                    unit: p.unit,
                    price: p.unit_price
                })));
            },
            minLength: 2,
            select: (event, ui) => {
                // Vérifier les doublons
                if (this.verifierDoublons(ui.item.id, ui.item.label, input)) {
                    return false;
                }
                
                const row = input.closest('tr');
                row.dataset.productId = ui.item.id;
                
                // Mettre à jour l'ID du produit
                const hiddenInput = row.querySelector('.produit-id');
                if (hiddenInput) hiddenInput.value = ui.item.id;
                
                // Mettre à jour l'unité
                const uniteCell = row.querySelector('.unite-produit');
                if (uniteCell) uniteCell.textContent = ui.item.unit;
                
                // Mettre à jour le prix unitaire
                const prixInput = row.querySelector('.prix-unitaire-produit');
                if (prixInput) prixInput.value = ui.item.price;
                
                // Calculer le total
                setTimeout(() => {
                    const event = new Event('input');
                    if (prixInput) prixInput.dispatchEvent(event);
                }, 100);
                
                // Highlight animé
                row.classList.add('animate-update');
                setTimeout(() => {
                    row.classList.remove('animate-update');
                }, 1000);
                
                return true;
            }
        }).autocomplete("instance")._renderItem = function(ul, item) {
            // Personnalisation de l'affichage des suggestions
            return $("<li>")
                .append("<div><strong>" + item.label + "</strong><br><small>Unité: " + 
                        item.unit + " - Prix: " + item.price + " F CFA</small></div>")
                .appendTo(ul);
        };
    }
    
    /**
     * Vérifie si un produit est déjà dans la liste
     */
    verifierDoublons(productId, designation, currentInput) {
        const currentRow = currentInput.closest('tr');
        const produitRows = document.querySelectorAll('#produitTableBody tr');
        let doublon = false;
        
        produitRows.forEach(row => {
            // Ne pas comparer avec la ligne courante
            if (row === currentRow) return;
            
            const rowProductId = row.dataset.productId;
            if (rowProductId && rowProductId === productId.toString()) {
                doublon = true;
                
                // Highlight la ligne en doublon
                row.classList.add('highlight');
                setTimeout(() => {
                    row.classList.remove('highlight');
                }, 2000);
                
                // Option: incrémenter la quantité du produit existant
                const quantiteInput = row.querySelector('.quantite-produit');
                if (quantiteInput) {
                    const quantite = parseFloat(quantiteInput.value) || 0;
                    quantiteInput.value = quantite + 1;
                    
                    // Déclencher le calcul du total
                    const event = new Event('input');
                    quantiteInput.dispatchEvent(event);
                }
            }
        });
        
        if (doublon) {
            // Notification visuelle
            if (typeof Swal !== 'undefined') {
                Swal.fire({
                    icon: 'warning',
                    title: 'Produit déjà ajouté',
                    text: `Le produit "${designation}" est déjà dans la liste. Sa quantité a été augmentée.`,
                    toast: true,
                    position: 'top-end',
                    showConfirmButton: false,
                    timer: 3000
                });
            } else {
                alert(`Produit "${designation}" déjà ajouté. Sa quantité a été augmentée.`);
            }
        }
        
        return doublon;
    }
    
    /**
     * Charge jQuery et jQuery UI si nécessaire
     */
    loadDependencies() {
        return new Promise((resolve, reject) => {
            if (typeof $ !== 'undefined' && typeof $.ui !== 'undefined') {
                resolve();
                return;
            }
            
            // Charger jQuery si nécessaire
            if (typeof $ === 'undefined') {
                const jqueryScript = document.createElement('script');
                jqueryScript.src = 'https://code.jquery.com/jquery-3.6.0.min.js';
                jqueryScript.onload = () => {
                    this.loadJQueryUI().then(resolve).catch(reject);
                };
                jqueryScript.onerror = reject;
                document.head.appendChild(jqueryScript);
            } else {
                this.loadJQueryUI().then(resolve).catch(reject);
            }
        });
    }
    
    /**
     * Charge jQuery UI
     */
    loadJQueryUI() {
        return new Promise((resolve, reject) => {
            const uiScript = document.createElement('script');
            uiScript.src = 'https://code.jquery.com/ui/1.13.2/jquery-ui.min.js';
            
            const uiCss = document.createElement('link');
            uiCss.rel = 'stylesheet';
            uiCss.href = 'https://code.jquery.com/ui/1.13.2/themes/base/jquery-ui.css';
            
            document.head.appendChild(uiCss);
            
            uiScript.onload = resolve;
            uiScript.onerror = reject;
            document.head.appendChild(uiScript);
        });
    }
    
    /**
     * Configure un observateur de mutations pour détecter les nouveaux champs
     */
    setupMutationObserver() {
        const observer = new MutationObserver(mutations => {
            mutations.forEach(mutation => {
                if (mutation.type === 'childList') {
                    mutation.addedNodes.forEach(node => {
                        if (node.nodeType === 1) { // Élément node
                            const inputs = node.querySelectorAll('.produit-autocomplete');
                            inputs.forEach(input => this.attachAutocomplete(input));
                        }
                    });
                }
            });
        });
        
        // Observer le tbody des produits
        const produitTableBody = document.getElementById('produitTableBody');
        if (produitTableBody) {
            observer.observe(produitTableBody, {
                childList: true,
                subtree: true
            });
        }
    }
}

// Initialisation
document.addEventListener('DOMContentLoaded', () => {
    window.produitsAutocomplete = new ProduitsAutocomplete();
    window.produitsAutocomplete.init();
});