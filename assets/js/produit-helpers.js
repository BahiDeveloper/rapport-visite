/**
 * Fonction pour ajouter une ligne de produit dans le tableau
 * Cette fonction remplace les versions existantes pour uniformiser le comportement
 */
function ajouterProduitRow(produit = null) {
    const produitTableBody = document.getElementById('produitTableBody');
    const row = document.createElement('tr');

    // Si un produit est fourni, pré-remplir les champs
    const designation = produit ? produit.designation : '';
    const productId = produit ? produit.id : '';
    const quantite = produit ? produit.quantite : 1;
    const unite = produit ? produit.unite : '-';
    const prixUnitaire = produit ? produit.prixUnitaire : 0;

    row.innerHTML = `
        <td>
            <input type="text" class="form-control form-control-sm produit-autocomplete" 
                   placeholder="Saisissez un nom de produit" value="${designation}">
            <input type="hidden" class="produit-id" value="${productId}">
        </td>
        <td>
            <input type="number" class="form-control form-control-sm quantite-produit" 
                   value="${quantite}" min="1">
        </td>
        <td class="unite-produit">${unite}</td>
        <td>
            <input type="number" class="form-control form-control-sm prix-unitaire-produit" 
                   value="${prixUnitaire}" min="0" step="0.01">
        </td>
        <td class="total-produit">
            ${(quantite * prixUnitaire).toLocaleString('fr-FR', {
        style: 'currency',
        currency: 'XOF',
        minimumFractionDigits: 0
    })}
        </td>
        <td>
            <button class="btn btn-sm btn-danger btn-supprimer-produit">
                <i class="fas fa-trash"></i>
            </button>
        </td>
    `;

    produitTableBody.appendChild(row);

    // Attacher les événements à la nouvelle ligne
    attacherEvenementsProduit(row);

    // Initialiser l'autocomplétion sur la nouvelle ligne
    initAutoComplete(row.querySelector('.produit-autocomplete'));

    return row;
}

/**
 * Attachement des événements au produit
 */
function attacherEvenementsProduit(row) {
    const quantiteInput = row.querySelector('.quantite-produit');
    const prixInput = row.querySelector('.prix-unitaire-produit');
    const btnSupprimer = row.querySelector('.btn-supprimer-produit');

    if (quantiteInput) {
        quantiteInput.addEventListener('input', function () {
            calculerTotalProduit(row);
        });
    }

    if (prixInput) {
        prixInput.addEventListener('input', function () {
            calculerTotalProduit(row);
        });
    }

    if (btnSupprimer) {
        btnSupprimer.addEventListener('click', function () {
            const tbody = row.closest('tbody');
            if (tbody.rows.length > 1) {
                row.remove();
            } else {
                // Réinitialiser la ligne au lieu de la supprimer
                const autocomplete = row.querySelector('.produit-autocomplete');
                if (autocomplete) autocomplete.value = '';

                const hiddenInput = row.querySelector('.produit-id');
                if (hiddenInput) hiddenInput.value = '';

                if (quantiteInput) quantiteInput.value = '1';
                if (prixInput) prixInput.value = '0';

                const totalElement = row.querySelector('.total-produit');
                if (totalElement) totalElement.textContent = '0 F CFA';

                const uniteElement = row.querySelector('.unite-produit');
                if (uniteElement) uniteElement.textContent = '-';
            }
            calculerTotalProduits();
        });
    }
}

/**
 * Calcul du total d'un produit
 */
function calculerTotalProduit(row) {
    const quantite = parseFloat(row.querySelector('.quantite-produit').value) || 0;
    const prixUnitaire = parseFloat(row.querySelector('.prix-unitaire-produit').value) || 0;
    const totalProduit = quantite * prixUnitaire;

    const totalElement = row.querySelector('.total-produit');
    if (totalElement) {
        totalElement.textContent = totalProduit.toLocaleString('fr-FR', {
            style: 'currency',
            currency: 'XOF',
            minimumFractionDigits: 0
        });
    }

    calculerTotalProduits();
}

/**
 * Calcul du total de tous les produits
 */
function calculerTotalProduits() {
    const produitRows = document.querySelectorAll('#produitTableBody tr');
    let total = 0;

    produitRows.forEach(row => {
        const quantite = parseFloat(row.querySelector('.quantite-produit').value) || 0;
        const prixUnitaire = parseFloat(row.querySelector('.prix-unitaire-produit').value) || 0;
        total += quantite * prixUnitaire;
    });

    const totalElement = document.getElementById('totalProduits');
    if (totalElement) {
        totalElement.textContent = total.toLocaleString('fr-FR', {
            style: 'currency',
            currency: 'XOF',
            minimumFractionDigits: 0
        });
    }

    return total;
}

/**
 * Initialisation de l'autocomplétion
 */
function initAutoComplete(element) {
    if (!element) return;

    // S'assurer que jQuery et jQuery UI sont chargés
    if (typeof $ === 'undefined' || !$.fn.autocomplete) {
        console.error('jQuery ou jQuery UI non chargés');
        return;
    }

    const $input = $(element);
    let $hiddenInput = $input.siblings('.produit-id');

    // Si l'input caché n'existe pas, le créer
    if ($hiddenInput.length === 0) {
        $hiddenInput = $('<input>', {
            type: 'hidden',
            class: 'produit-id'
        });
        $input.after($hiddenInput);
    }

    // Charger la liste des produits
    $.getJSON('controller/get_product_list.php', function (data) {
        if (!data.success || !data.products) {
            console.error('Erreur lors du chargement des produits');
            return;
        }

        const produits = data.products;

        $input.autocomplete({
            source: produits.map(p => ({
                label: p.product_name,
                value: p.product_name,
                id: p.id,
                unit: p.unit,
                price: p.unit_price
            })),
            minLength: 2,
            select: function (event, ui) {
                $hiddenInput.val(ui.item.id);

                const row = $input.closest('tr');
                const uniteElement = row.find('.unite-produit');
                if (uniteElement.length) uniteElement.text(ui.item.unit);

                const prixInput = row.find('.prix-unitaire-produit');
                if (prixInput.length) prixInput.val(ui.item.price);

                // Recalculer le total après un court délai
                setTimeout(() => {
                    calculerTotalProduit(row[0]);
                }, 100);

                return true;
            }
        });
    });
}

/**
 * Sauvegarder les produits pour un ouvrage
 */
function sauvegarderProduitsOuvrage(ouvrageId, produits) {
    return new Promise((resolve, reject) => {
        // Afficher un indicateur de chargement
        Swal.fire({
            title: 'Sauvegarde en cours',
            text: 'Veuillez patienter...',
            allowOutsideClick: false,
            didOpen: () => {
                Swal.showLoading();
            }
        });

        // Envoyer les données au serveur
        fetch('controller/sauvegarder_produits_instantanes.php', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json'
            },
            body: JSON.stringify({
                ouvrage_id: ouvrageId,
                produits: produits,
                update_ouvrage_price: true
            })
        })
            .then(response => response.json())
            .then(result => {
                if (result.success) {
                    // Sauvegarder également dans le localStorage
                    if (typeof ouvrageProductsManager !== 'undefined') {
                        ouvrageProductsManager.setProduits(ouvrageId, produits);
                    }

                    Swal.fire({
                        icon: 'success',
                        title: 'Produits sauvegardés',
                        text: `${result.count} produit(s) ont été sauvegardés`,
                        toast: true,
                        position: 'top-end',
                        showConfirmButton: false,
                        timer: 3000
                    });

                    resolve(result);
                } else {
                    Swal.fire({
                        icon: 'error',
                        title: 'Erreur',
                        text: result.message || 'Erreur lors de la sauvegarde',
                        toast: true,
                        position: 'top-end',
                        showConfirmButton: false,
                        timer: 3000
                    });

                    reject(result);
                }
            })
            .catch(error => {
                console.error('Erreur:', error);

                Swal.fire({
                    icon: 'error',
                    title: 'Erreur réseau',
                    text: 'Impossible de communiquer avec le serveur',
                    toast: true,
                    position: 'top-end',
                    showConfirmButton: false,
                    timer: 3000
                });

                reject(error);
            });
    });
}