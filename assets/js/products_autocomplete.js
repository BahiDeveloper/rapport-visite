(function () {
    // Variables globales
    let productsList = [];
    let currentOuvrageRow = null;

    // Base du script pour les requêtes relatives
    const SCRIPT_BASE = new URL('.', document.currentScript.src);

    // Configuration principale
    function init() {
        // Vérifier les dépendances
        if (typeof jQuery === 'undefined' || typeof jQuery.ui === 'undefined') {
            console.error('jQuery et jQuery UI sont requis');
            loadDependencies();
            return;
        }

        // Charger les produits et configurer l'interface
        loadProducts();
        setupEventListeners();
        addCustomStyles();
    }

    // Charger les dépendances dynamiquement
    function loadDependencies() {
        const loadScript = (src, callback) => {
            const script = document.createElement('script');
            script.src = src;
            script.onload = callback;
            script.onerror = () => console.error(`Erreur de chargement: ${src}`);
            document.head.appendChild(script);
        };

        // Charger jQuery si absent
        if (typeof jQuery.ui !== 'undefined') {
            // Configuration globale de jQuery UI Autocomplete
            $.ui.autocomplete.prototype._renderItem = function (ul, item) {
                return $("<li>")
                    .attr("data-value", item.value)
                    .append(`
                        <div class='ui-menu-item-wrapper'>
                            <strong>${item.label}</strong>
                            <div class='produit-info'>
                                <span>${item.product.prix_moyen ? 'Prix moyen' : 'Prix unitaire'}: ${parseFloat(item.product.prix_moyen || item.product.unit_price || 0).toLocaleString('fr-FR', {
                        style: 'currency',
                        currency: 'XOF',
                        minimumFractionDigits: 0
                    })}</span>
                                <span>Unité: ${item.product.unit}</span>
                            </div>
                        </div>
                    `)
                    .appendTo(ul);
            };
        }
        else if (typeof jQuery.ui === 'undefined') {
            // Charger jQuery UI si jQuery est présent
            loadScript('https://code.jquery.com/ui/1.13.2/jquery-ui.min.js', init);
        }
    }

    // Charger la liste des produits
    function loadProducts() {
        const url = new URL('../../controller/get_product_list.php', SCRIPT_BASE);
        fetch(url)
            .then(response => response.json())
            .then(data => {
                if (data.success && data.products) {
                    productsList = data.products;
                    setupAutoComplete();
                } else {
                    throw new Error('Impossible de charger les produits');
                }
            })
            .catch(handleLoadError);
    }

    // Gestion des erreurs de chargement
    function handleLoadError(error) {
        console.error('Erreur de chargement:', error);
        Swal.fire({
            icon: 'error',
            title: 'Erreur de chargement',
            text: 'Impossible de charger la liste des produits. Veuillez réessayer.'
        });
    }

    // Configuration de l'autocomplétion
    function setupAutoComplete() {
        document.querySelectorAll('.produit-autocomplete:not(.ui-autocomplete-input)').forEach(initAutocompleteInput);
    }

    // Helper pour trouver le champ de prix dans une ligne
    function findPriceInput(row) {
        return row.querySelector('.prix-moyen-produit') || row.querySelector('.prix-unitaire-produit');
    }

    // Initialiser l'autocomplétion pour un input
    function initAutocompleteInput(input) {
        const $input = $(input);

        // Créer/trouver le champ caché pour l'ID du produit
        let $hiddenInput = $input.siblings('.produit-id');
        if (!$hiddenInput.length) {
            $hiddenInput = $('<input>', {
                type: 'hidden',
                class: 'produit-id'
            });
            $input.after($hiddenInput);
        }

        // Configuration de l'autocomplétion
        $input.autocomplete({
            source: function (request, response) {
                const term = request.term.toLowerCase();
                const matches = productsList
                    .filter(p => p.product_name.toLowerCase().includes(term))
                    .map(p => ({
                        label: p.product_name,
                        value: p.product_name,
                        product: p
                    }));
                response(matches);
            },
            minLength: 1,
            select: function (event, ui) {
                const product = ui.item.product;
                $hiddenInput.val(product.id);

                // Mettre à jour la ligne de produit
                const row = $input.closest('tr')[0];
                if (row) {
                    updateProductRowDetails(row, product);
                }

                return true;
            }
        }).autocomplete("instance")._renderItem = customAutocompleteRenderer;
    }

    // Rendu personnalisé des suggestions d'autocomplétion
    function customAutocompleteRenderer(ul, item) {
        const priceLabel = item.product.prix_moyen ? 'Prix moyen' : 'Prix unitaire';
        const priceValue = parseFloat(item.product.prix_moyen || item.product.unit_price || 0).toLocaleString('fr-FR', {
            style: 'currency',
            currency: 'XOF',
            minimumFractionDigits: 0
        });

        return $("<li>")
            .append(`
                <div class='ui-menu-item-wrapper'>
                    <strong>${item.label}</strong>
                    <div class='produit-info'>
                        <span>${priceLabel}: ${priceValue}</span>
                        <span>Unité: ${item.product.unit}</span>
                    </div>
                </div>
            `)
            .appendTo(ul);
    }

    // Configuration des événements
    function setupEventListeners() {

        // Gestion de la validation des produits
        const btnValiderProduits = document.getElementById('validerProduits');
        if (btnValiderProduits) {
            btnValiderProduits.addEventListener('click', validateProducts);
        }

        // Gestion des détails de produits dans les ouvrages
        const ouvragesTableBody = document.getElementById('ouvragesTableBody');
        if (ouvragesTableBody) {
            ouvragesTableBody.addEventListener('click', handleProductDetailsClick);
        }
    }

    // Ajouter une nouvelle ligne de produit
    function addProductRow() {
        const produitTableBody = document.getElementById('produitTableBody');
        if (!produitTableBody) return;

        // Vérifier s'il y a déjà une ligne vide
        const existingEmptyRows = Array.from(produitTableBody.querySelectorAll('tr'))
            .filter(row => {
                const input = row.querySelector('.produit-autocomplete');
                return !input.value.trim();
            });

        // S'il existe déjà une ligne vide, donner le focus
        if (existingEmptyRows.length > 0) {
            existingEmptyRows[0].querySelector('.produit-autocomplete').focus();
            return;
        }

        // Créer une nouvelle ligne avec le style Bootstrap
        const row = document.createElement('tr');
        row.className = 'produit-row';
        row.innerHTML = `
            <td>
                <input type="text" class="form-control form-control-sm produit-autocomplete" placeholder="Saisissez un nom de produit" autocomplete="off">
                <input type="hidden" class="produit-id">
            </td>
            <td>
                <input type="number" class="form-control form-control-sm quantite-produit" value="1" min="0" step="0.01">
            </td>
            <td class="unite-produit">-</td>
            <td>
                <input type="number" class="form-control form-control-sm prix-unitaire-produit" value="0" min="0" step="0.01" placeholder="0.00">
            </td>
            <td class="total-produit">0 F CFA</td>
            <td>
                <button type="button" class="btn btn-sm btn-danger btn-supprimer-produit" title="Supprimer cette ligne">
                    <i class="fas fa-trash"></i>
                </button>
            </td>
        `;

        produitTableBody.appendChild(row);

        // Initialiser l'autocomplétion et les événements
        initAutocompleteInput(row.querySelector('.produit-autocomplete'));
        attachProductRowEvents(row);

        // Donner le focus à l'input de saisie du produit
        row.querySelector('.produit-autocomplete').focus();
    }

    // Mettre à jour les détails d'une ligne de produit
    function updateProductRowDetails(row, product) {
        const uniteElem = row.querySelector('.unite-produit');
        const prixInput = findPriceInput(row);
        const quantiteInput = row.querySelector('.quantite-produit');

        if (uniteElem) uniteElem.textContent = product.unit;
        if (prixInput) {
            const prix = product.prix_moyen || product.unit_price || 0;
            prixInput.value = prix;
            prixInput.disabled = !!product.prix_moyen;
        }

        // Recalculer le total
        calculateRowTotal(row);
    }

    // Attacher les événements à une ligne de produit
    function attachProductRowEvents(row) {
        const quantiteInput = row.querySelector('.quantite-produit');
        const prixInput = findPriceInput(row);
        const deleteBtn = row.querySelector('.btn-supprimer-produit');

        if (quantiteInput) {
            quantiteInput.addEventListener('input', () => calculateRowTotal(row));
        }

        if (prixInput) {
            prixInput.addEventListener('input', () => calculateRowTotal(row));
        }

        if (deleteBtn) {
            deleteBtn.addEventListener('click', () => handleProductDelete(row));
        }
    }

    // Calculer le total d'une ligne de produit
    function calculateRowTotal(row) {
        const quantiteInput = row.querySelector('.quantite-produit');
        const prixInput = findPriceInput(row);
        const totalElem = row.querySelector('.total-produit');

        if (quantiteInput && prixInput && totalElem) {
            const quantite = parseFloat(quantiteInput.value) || 0;
            const prix = parseFloat(prixInput.value) || 0;
            const total = quantite * prix;

            totalElem.textContent = total.toLocaleString('fr-FR', {
                style: 'currency',
                currency: 'XOF',
                minimumFractionDigits: 0
            });

            updateTotalProduits();
        }
    }

    // Supprimer un produit
    function handleProductDelete(row) {
        const tbody = row.closest('tbody');
        if (tbody.rows.length > 1) {
            row.remove();
        } else {
            // Réinitialiser la dernière ligne
            row.querySelector('.produit-autocomplete').value = '';
            row.querySelector('.produit-id').value = '';
            row.querySelector('.quantite-produit').value = '1';
            const prixInput = findPriceInput(row);
            prixInput.value = '0';
            prixInput.disabled = false;
            row.querySelector('.unite-produit').textContent = '-';
            row.querySelector('.total-produit').textContent = '0 F CFA';
        }
        updateTotalProduits();
    }

    // Mettre à jour le total des produits
    function updateTotalProduits() {
        const totalElement = document.getElementById('totalProduits');
        if (!totalElement) return 0;

        const produitRows = document.querySelectorAll('#produitTableBody tr');
        let totalProduits = 0;

        produitRows.forEach(row => {
            const quantiteInput = row.querySelector('.quantite-produit');
            const prixInput = findPriceInput(row);

            if (quantiteInput && prixInput) {
                const quantite = parseFloat(quantiteInput.value) || 0;
                const prix = parseFloat(prixInput.value) || 0;
                totalProduits += quantite * prix;
            }
        });

        totalElement.textContent = totalProduits.toLocaleString('fr-FR', {
            style: 'currency',
            currency: 'XOF',
            minimumFractionDigits: 0
        });

        return totalProduits;
    }

    // Gérer le clic sur les détails de produits
    function handleProductDetailsClick(e) {
        const btnDetailsProduits = e.target.closest('.btn-details-produits');
        if (!btnDetailsProduits) return;

        currentOuvrageRow = btnDetailsProduits.closest('tr');

        const ouvrageId = btnDetailsProduits.dataset.ouvrageId ||
            currentOuvrageRow.dataset.ouvrageId || 0;

        const ligneId = btnDetailsProduits.dataset.ligneId ||
            currentOuvrageRow.dataset.ligneId || 0;

        loadProductsForOuvrage(ouvrageId, ligneId);
    }

    // Charger les produits pour un ouvrage
    function loadProductsForOuvrage(ouvrageId, ligneId) {
        const produitTableBody = document.getElementById('produitTableBody');
        if (!produitTableBody) return;

        let fetchUrl = '';
        if (ligneId > 0) {
            fetchUrl = `controller/get_ligne_products.php?ligne_id=${ligneId}`;
        } else if (ouvrageId > 0) {
            fetchUrl = `controller/get_ouvrage_products.php?ouvrage_id=${ouvrageId}`;
        }

        if (!fetchUrl) {
            produitTableBody.innerHTML = '';
            addProductRow();
            return;
        }

        fetch(fetchUrl)
            .then(response => response.json())
            .then(data => {
                const products = data.success ? data.products : data;
                produitTableBody.innerHTML = '';

                if (products && products.length > 0) {
                    products.forEach(produit => {
                        const row = createProductRow(produit);
                        produitTableBody.appendChild(row);
                    });
                } else {
                    addProductRow();
                }

                updateTotalProduits();
            })
            .catch(handleLoadError);
    }

    // Créer une ligne de produit
    function createProductRow(produit) {
        const row = document.createElement('tr');
        row.dataset.productId = produit.product_id || produit.id;
        row.dataset.id = produit.id || '';

        const prixUnitaire = produit.prix_moyen || produit.unit_price || 0;
        const totalProduit = (produit.quantite || 0) * prixUnitaire;
        const disabledAttr = (produit.prix_moyen && parseFloat(produit.prix_moyen) > 0) ? 'disabled' : '';

        row.className = 'produit-row';
        row.innerHTML = `
            <td>
                <input type="text" class="form-control form-control-sm produit-autocomplete" value="${produit.designation || produit.product_name}" autocomplete="off" placeholder="Saisissez un nom de produit">
                <input type="hidden" class="produit-id" value="${produit.product_id || produit.id}">
            </td>
            <td>
                <input type="number" class="form-control form-control-sm quantite-produit" value="${produit.quantite || 1}" min="0" step="0.01">
            </td>
            <td class="unite-produit">${produit.unite || produit.unit || '-'}</td>
            <td>
                <input type="number" class="form-control form-control-sm prix-unitaire-produit" value="${prixUnitaire}" min="0" step="0.01" ${disabledAttr} placeholder="0.00">
            </td>
            <td class="total-produit">${totalProduit.toLocaleString('fr-FR', { style: 'currency', currency: 'XOF', minimumFractionDigits: 0 })}</td>
            <td>
                <button type="button" class="btn btn-sm btn-danger btn-supprimer-produit" title="Supprimer cette ligne">
                    <i class="fas fa-trash"></i>
                </button>
            </td>
        `;

        // Initialiser l'autocomplétion et les événements
        initAutocompleteInput(row.querySelector('.produit-autocomplete'));
        attachProductRowEvents(row);

        return row;
    }

    // Validation des produits
    function validateProducts() {
        if (!currentOuvrageRow) return;

        const totalProduits = updateTotalProduits();

        // Mettre à jour le prix unitaire de l'ouvrage
        const prixUnitaireInput = currentOuvrageRow.querySelector('.prix-unitaire');
        if (prixUnitaireInput) {
            prixUnitaireInput.value = totalProduits.toFixed(2);
        }

        // Mettre à jour le total de l'ouvrage
        const quantiteInput = currentOuvrageRow.querySelector('.quantite');
        const totalLigneElem = currentOuvrageRow.querySelector('.total-ligne');

        if (quantiteInput && totalLigneElem) {
            const quantite = parseFloat(quantiteInput.value) || 1;
            const totalLigne = totalProduits * quantite;

            totalLigneElem.textContent = totalLigne.toLocaleString('fr-FR', {
                style: 'currency',
                currency: 'XOF',
                minimumFractionDigits: 0
            });
        }

        // Collecter et stocker les données des produits
        const produitsData = collectProductsData();
        currentOuvrageRow.dataset.produits = JSON.stringify(produitsData);

        // Mettre à jour les totaux globaux si la fonction existe
        if (typeof updateTotaux === 'function') {
            updateTotaux();
        }

        // Fermer le modal
        const produitModal = document.getElementById('produitModal');
        if (produitModal && typeof bootstrap !== 'undefined') {
            const modalInstance = bootstrap.Modal.getInstance(produitModal);
            if (modalInstance) {
                modalInstance.hide();
            }
        }

        // Afficher un message de confirmation
        if (produitsData.length > 0 && typeof Swal !== 'undefined') {
            Swal.fire({
                title: "Produits ajoutés",
                text: `${produitsData.length} produit(s) ont été ajoutés à cet ouvrage`,
                icon: "success",
                timer: 2000,
                showConfirmButton: false
            });
        }
    }

    // Collecter les données des produits
    function collectProductsData() {
        const produitRows = document.querySelectorAll('#produitTableBody tr');
        const produitsData = [];

        produitRows.forEach(row => {
            const inputProduit = row.querySelector('.produit-autocomplete');
            const hiddenInput = row.querySelector('.produit-id');

            if (inputProduit && inputProduit.value) {
                const productId = hiddenInput?.value || null;
                const productName = inputProduit.value;
                const quantiteInput = row.querySelector('.quantite-produit');
                const prixInput = findPriceInput(row);
                const uniteElem = row.querySelector('.unite-produit');

                const quantite = parseFloat(quantiteInput?.value) || 0;
                const prix = parseFloat(prixInput?.value) || 0;
                const unite = uniteElem?.textContent || '-';

                if (productName && quantite > 0) {
                    produitsData.push({
                        id: row.dataset.id || null,
                        product_id: productId,
                        designation: productName,
                        quantite: quantite,
                        unite: unite,
                        prixUnitaire: prix
                    });
                }
            }
        });

        return produitsData;
    }

    // Styles personnalisés pour l'autocomplétion
    function addCustomStyles() {
        if (document.getElementById('dym-autocomplete-styles')) return;

        const style = document.createElement('style');
        style.id = 'dym-autocomplete-styles';
        style.textContent = `
            /* Styles de base pour l'autocomplétion */
            .ui-autocomplete {
                position: absolute;
                z-index: 9999;
                cursor: default;
                list-style-type: none;
                margin: 0;
                padding: 0;
                border: 1px solid #ccc;
                background-color: white;
                box-shadow: 0 2px 10px rgba(0,0,0,0.1);
                max-height: 300px;
                overflow-y: auto;
                overflow-x: hidden;
                border-radius: 4px;
            }
    
            .ui-menu-item {
                padding: 0;
                margin: 0;
            }
    
            .ui-menu-item-wrapper {
                display: block;
                padding: 8px 12px;
                clear: both;
                font-weight: normal;
                line-height: 1.42857143;
                color: #333;
                white-space: nowrap;
                transition: background-color 0.2s;
            }
    
            .ui-menu-item-wrapper:hover,
            .ui-menu-item-wrapper.ui-state-active {
                background-color: #f8f9fa;
                color: #212529;
                cursor: pointer;
            }
    
            .produit-info {
                display: flex;
                justify-content: space-between;
                margin-top: 5px;
                font-size: 12px;
                color: #6c757d;
            }
    
            .ui-helper-hidden-accessible {
                position: absolute;
                left: -9999px;
            }
        `;
        document.head.appendChild(style);
    }

    // Gestion des erreurs génériques
    function handleGenericError(message) {
        console.error(message);
        if (typeof Swal !== 'undefined') {
            Swal.fire({
                title: 'Erreur',
                text: message,
                icon: 'error'
            });
        }
    }

    // Point d'entrée principal
    function initializeProductManagement() {
        // Ajouter les styles personnalisés
        addCustomStyles();

        // Initialisation immédiate
        try {
            init();
        } catch (error) {
            handleGenericError('Erreur lors de l\'initialisation de la gestion des produits');
            console.error(error);
        }

        // Réessayer après le chargement complet du DOM
        document.addEventListener('DOMContentLoaded', () => {
            try {
                init();
            } catch (error) {
                console.error('Erreur lors de l\'initialisation après chargement du DOM', error);
            }
        });
    }

    // Exposer les fonctions globalement
    window.DYMProductAutocomplete = {
        init: initializeProductManagement,
        addRow: addProductRow,
        loadProducts: loadProducts,
        updateTotal: updateTotalProduits,
        collectData: collectProductsData,
        initAutocomplete: initAutocompleteInput
    };

    // Initialisation automatique
    initializeProductManagement();

    // Exposer globalement la fonction d'initialisation d'autocomplétion pour un usage externe
    window.initProductAutocomplete = initAutocompleteInput;
})();