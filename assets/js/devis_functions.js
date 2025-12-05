/**
 * Fonctions principales pour la gestion des devis
 * À intégrer dans le script principal
 */

// Document ready
document.addEventListener('DOMContentLoaded', function () {
    // Initialiser la date
    const dateInput = document.getElementById('dateDevis');
    if (dateInput) {
        dateInput.valueAsDate = new Date();
    }

    // Attacher les événements aux ouvrages existants
    document.querySelectorAll('#ouvragesTableBody tr').forEach(attacherEvenementOuvrage);

    // Initialiser les totaux
    updateTotaux();

    // Attacher l'événement au bouton d'enregistrement du devis
    const btnEnregistrer = document.getElementById('enregistrerDevis');
    if (btnEnregistrer) {
        btnEnregistrer.addEventListener('click', enregistrerDevis);
    }

    // Bouton pour ajouter un ouvrage
    const btnAjouterOuvrage = document.getElementById('ajouterOuvrage');
    if (btnAjouterOuvrage) {
        btnAjouterOuvrage.addEventListener('click', ajouterOuvrage);
    }

    // Bouton pour valider les produits
    const btnValiderProduits = document.getElementById('validerProduits');
    if (btnValiderProduits) {
        btnValiderProduits.addEventListener('click', validerProduits);
    }

    // Bouton pour ajouter un produit
    const btnAjouterProduit = document.getElementById('ajouterProduit');
    if (btnAjouterProduit) {
        btnAjouterProduit.addEventListener('click', ajouterProduitRow);
    }
});

// Variables globales
let currentOuvrageRow = null;
let currentOuvrageId = null;
const produitModal = document.getElementById('produitModal') ?
    new bootstrap.Modal(document.getElementById('produitModal')) : null;

/**
 * Fonction pour charger les produits d'un ouvrage
 */
function chargerProduitsPourOuvrage(ouvrageId) {
    console.log("Chargement des produits pour l'ouvrage ID:", ouvrageId);
    currentOuvrageId = ouvrageId;

    // Afficher un indicateur de chargement
    const produitTableBody = document.getElementById('produitTableBody');
    if (!produitTableBody) return;

    produitTableBody.innerHTML = '<tr><td colspan="6" class="text-center"><div class="spinner-border text-primary" role="status"><span class="visually-hidden">Chargement...</span></div></td></tr>';

    // Vérifier d'abord si des produits existent en localStorage
    const produits = ProduitsManager.charger(ouvrageId);

    if (produits && produits.length > 0) {
        // Utiliser les produits du localStorage
        afficherProduits(produits);
    } else {
        // Si aucun produit n'est trouvé en localStorage, essayer de charger depuis le serveur
        fetch(`controller/get_ouvrage_products.php?ouvrage_id=${ouvrageId}`)
            .then(response => response.json())
            .then(data => {
                console.log("Produits récupérés du serveur:", data);

                if (data && data.length > 0) {
                    // Sauvegarder en localStorage pour utilisation future
                    ProduitsManager.sauvegarder(ouvrageId, data);
                    afficherProduits(data);
                } else {
                    // Si aucun produit n'est trouvé, afficher une ligne vide
                    produitTableBody.innerHTML = '';
                    ajouterProduitRow();
                }
            })
            .catch(error => {
                console.error("Erreur lors du chargement des produits:", error);
                produitTableBody.innerHTML = '';
                ajouterProduitRow();

                // Afficher un message d'erreur
                Swal.fire({
                    icon: 'error',
                    title: 'Erreur',
                    text: 'Impossible de charger les produits. Veuillez réessayer.',
                    timer: 3000
                });
            });
    }
}

/**
 * Fonction pour afficher les produits dans le tableau
 */
function afficherProduits(produits) {
    const produitTableBody = document.getElementById('produitTableBody');
    if (!produitTableBody) return;

    produitTableBody.innerHTML = '';

    // Dédupliquer les produits (par ID ou nom)
    const produitsUniques = new Map();

    produits.forEach(produit => {
        // Créer une clé unique basée sur l'ID ou la désignation
        const key = produit.id ? `id-${produit.id}` : `name-${produit.designation}`;

        // Si ce produit n'existe pas encore dans notre Map, l'ajouter
        if (!produitsUniques.has(key)) {
            produitsUniques.set(key, produit);
        }
    });

    // Calculer le total de tous les produits
    let totalProduits = 0;

    // Créer les lignes pour chaque produit unique
    produitsUniques.forEach(produit => {
        const totalProduit = parseFloat(produit.quantite) * parseFloat(produit.prix_unitaire);
        totalProduits += totalProduit;

        const row = document.createElement('tr');
        row.dataset.productId = produit.id || '';
        row.innerHTML = `
            <td>${produit.designation}</td>
            <td><input type="number" class="form-control form-control-sm quantite-produit" value="${produit.quantite}" min="1" step="any"></td>
            <td>${produit.unite || 'Pièce(s)'}</td>
            <td><input type="number" class="form-control form-control-sm prix-unitaire-produit" value="${produit.prix_unitaire}" min="0" step="any"></td>
            <td class="total-produit">${totalProduit.toLocaleString('fr-FR', { style: 'currency', currency: 'XOF', minimumFractionDigits: 0 })}</td>
            <td>
                <button class="btn btn-sm btn-danger btn-supprimer-produit">
                    <i class="fas fa-trash"></i>
                </button>
            </td>
        `;
        produitTableBody.appendChild(row);
        attacherEvenementsProduit(row);
    });

    // Mettre à jour le total affiché
    const totalProduitsElem = document.getElementById('totalProduits');
    if (totalProduitsElem) {
        totalProduitsElem.textContent = totalProduits.toLocaleString('fr-FR', {
            style: 'currency',
            currency: 'XOF',
            minimumFractionDigits: 0
        });
    }

    // Mettre à jour le prix de l'ouvrage
    if (currentOuvrageRow) {
        const prixUnitaireInput = currentOuvrageRow.querySelector('.prix-unitaire');
        if (prixUnitaireInput) {
            prixUnitaireInput.value = totalProduits.toFixed(2);

            // Mettre à jour le total de la ligne
            const quantiteInput = currentOuvrageRow.querySelector('.quantite');
            if (quantiteInput) {
                const quantite = parseFloat(quantiteInput.value) || 1;
                const totalLigne = totalProduits * quantite;

                const totalLigneElem = currentOuvrageRow.querySelector('.total-ligne');
                if (totalLigneElem) {
                    totalLigneElem.textContent = totalLigne.toLocaleString('fr-FR', {
                        style: 'currency',
                        currency: 'XOF',
                        minimumFractionDigits: 0
                    });
                }
            }
        }
    }

    // Mettre à jour les totaux globaux
    updateTotaux();
}

/**
 * Fonction pour valider et sauvegarder les produits
 */
function validerProduits() {
    if (!currentOuvrageRow || !currentOuvrageId) {
        Swal.fire({
            icon: 'error',
            title: 'Erreur',
            text: 'Impossible de déterminer l\'ouvrage en cours.'
        });
        return;
    }

    // Collecter les produits du tableau
    const produitRows = document.querySelectorAll('#produitTableBody tr');
    const produits = [];

    produitRows.forEach(row => {
        const designation = row.cells[0].textContent.trim();
        const quantite = parseFloat(row.querySelector('.quantite-produit').value) || 0;
        const unite = row.cells[2].textContent.trim();
        const prix_unitaire = parseFloat(row.querySelector('.prix-unitaire-produit').value) || 0;
        const productId = row.dataset.productId || null;

        if (designation && quantite > 0) {
            produits.push({
                id: productId,
                designation: designation,
                quantite: quantite,
                unite: unite,
                prix_unitaire: prix_unitaire
            });
        }
    });

    // Sauvegarder les produits dans localStorage
    const resultat = ProduitsManager.sauvegarder(currentOuvrageId, produits);

    if (resultat) {
        // Calculer le total
        const total = ProduitsManager.calculerTotal(currentOuvrageId);

        // Mettre à jour le prix unitaire dans l'ouvrage
        const prixUnitaireInput = currentOuvrageRow.querySelector('.prix-unitaire');
        if (prixUnitaireInput) {
            prixUnitaireInput.value = total.toFixed(2);

            // Mettre à jour le total de la ligne
            const quantiteInput = currentOuvrageRow.querySelector('.quantite');
            if (quantiteInput) {
                const quantite = parseFloat(quantiteInput.value) || 1;
                const totalLigne = total * quantite;

                const totalLigneElem = currentOuvrageRow.querySelector('.total-ligne');
                if (totalLigneElem) {
                    totalLigneElem.textContent = totalLigne.toLocaleString('fr-FR', {
                        style: 'currency',
                        currency: 'XOF',
                        minimumFractionDigits: 0
                    });
                }
            }
        }

        // Mettre à jour les totaux globaux
        updateTotaux();

        // Fermer le modal
        if (produitModal) {
            produitModal.hide();
        }

        // Afficher un message de succès
        Swal.fire({
            icon: 'success',
            title: 'Produits sauvegardés',
            text: `${produits.length} produit(s) enregistrés pour cet ouvrage.`,
            timer: 2000,
            showConfirmButton: false
        });
    } else {
        Swal.fire({
            icon: 'error',
            title: 'Erreur',
            text: 'Une erreur est survenue lors de la sauvegarde des produits.'
        });
    }
}

/**
 * Fonction pour ajouter un nouveau produit au tableau
 */
function ajouterProduitRow() {
    const produitTableBody = document.getElementById('produitTableBody');
    if (!produitTableBody) return;

    const row = document.createElement('tr');
    row.innerHTML = `
        <td><input type="text" class="form-control form-control-sm produit-autocomplete" placeholder="Saisissez un nom de produit"></td>
        <td><input type="number" class="form-control form-control-sm quantite-produit" value="1" min="1" step="any"></td>
        <td>Pièce(s)</td>
        <td><input type="number" class="form-control form-control-sm prix-unitaire-produit" value="0" min="0" step="any"></td>
        <td class="total-produit">0 F CFA</td>
        <td>
            <button class="btn btn-sm btn-danger btn-supprimer-produit">
                <i class="fas fa-trash"></i>
            </button>
        </td>
    `;

    produitTableBody.appendChild(row);
    attacherEvenementsProduit(row);

    // Initialiser l'autocomplétion si disponible
    initAutoComplete(row.querySelector('.produit-autocomplete'));
}

/**
 * Fonction pour attacher les événements aux produits
 */
function attacherEvenementsProduit(row) {
    // Calculer le total lors de la modification de la quantité
    const quantiteInput = row.querySelector('.quantite-produit');
    if (quantiteInput) {
        quantiteInput.addEventListener('input', function () {
            calculerTotalProduit(row);
        });
    }

    // Calculer le total lors de la modification du prix
    const prixInput = row.querySelector('.prix-unitaire-produit');
    if (prixInput) {
        prixInput.addEventListener('input', function () {
            calculerTotalProduit(row);
        });
    }

    // Supprimer un produit
    const btnSupprimer = row.querySelector('.btn-supprimer-produit');
    if (btnSupprimer) {
        btnSupprimer.addEventListener('click', function () {
            if (produitTableBody.rows.length > 1) {
                row.remove();
            } else {
                // Si c'est la dernière ligne, juste vider les champs
                if (row.querySelector('.produit-autocomplete')) {
                    row.querySelector('.produit-autocomplete').value = '';
                }
                if (quantiteInput) {
                    quantiteInput.value = '1';
                }
                if (prixInput) {
                    prixInput.value = '0';
                }
                row.querySelector('.total-produit').textContent = '0 F CFA';
            }
            calculerTotalProduits();
        });
    }
}

/**
 * Fonction pour calculer le total d'un produit
 */
function calculerTotalProduit(row) {
    const quantite = parseFloat(row.querySelector('.quantite-produit').value) || 0;
    const prixUnitaire = parseFloat(row.querySelector('.prix-unitaire-produit').value) || 0;
    const totalProduit = quantite * prixUnitaire;

    const totalProduitElem = row.querySelector('.total-produit');
    if (totalProduitElem) {
        totalProduitElem.textContent = totalProduit.toLocaleString('fr-FR', {
            style: 'currency',
            currency: 'XOF',
            minimumFractionDigits: 0
        });
    }

    // Recalculer le total de tous les produits
    calculerTotalProduits();
}

/**
 * Fonction pour calculer le total de tous les produits
 */
function calculerTotalProduits() {
    const produitRows = document.querySelectorAll('#produitTableBody tr');
    let total = 0;

    produitRows.forEach(row => {
        const quantite = parseFloat(row.querySelector('.quantite-produit').value) || 0;
        const prixUnitaire = parseFloat(row.querySelector('.prix-unitaire-produit').value) || 0;
        total += quantite * prixUnitaire;
    });

    const totalProduitsElem = document.getElementById('totalProduits');
    if (totalProduitsElem) {
        totalProduitsElem.textContent = total.toLocaleString('fr-FR', {
            style: 'currency',
            currency: 'XOF',
            minimumFractionDigits: 0
        });
    }

    return total;
}

/**
 * Fonction pour mettre à jour tous les totaux
 */
function updateTotaux() {
    let totalTTC = 0;
    const lignes = document.querySelectorAll('#ouvragesTableBody tr');

    lignes.forEach(ligne => {
        const quantite = parseFloat(ligne.querySelector('.quantite').value) || 0;
        const prixUnitaire = parseFloat(ligne.querySelector('.prix-unitaire').value) || 0;
        const totalLigne = quantite * prixUnitaire;

        // Mettre à jour le total de la ligne
        const totalLigneElem = ligne.querySelector('.total-ligne');
        if (totalLigneElem) {
            totalLigneElem.textContent = totalLigne.toLocaleString('fr-FR', {
                style: 'currency',
                currency: 'XOF',
                minimumFractionDigits: 0,
                maximumFractionDigits: 0
            });
        }

        totalTTC += totalLigne;
    });

    // Mettre à jour le total TTC
    const totalTTCElem = document.getElementById('totalTTC');
    if (totalTTCElem) {
        totalTTCElem.textContent = totalTTC.toLocaleString('fr-FR', {
            style: 'currency',
            currency: 'XOF',
            minimumFractionDigits: 0,
            maximumFractionDigits: 0
        });
    }
}

/**
 * Fonction pour ajouter un nouvel ouvrage
 */
function ajouterOuvrage() {
    const ouvragesTableBody = document.getElementById('ouvragesTableBody');
    if (!ouvragesTableBody) return;

    const nouvelleRow = document.createElement('tr');
    nouvelleRow.innerHTML = `
        <td>
            <select class="form-select form-select-sm type-ouvrage" onchange="toggleAutreTypeInput(this)">
                <option>Pergola</option>
                <option>Auvent</option>
                <option>Portillon</option>
                <option>Autre</option>
            </select>
            <input type="text" class="form-control form-control-sm autre-type-input mt-1" style="display:none;" placeholder="Précisez le type d'ouvrage">
        </td>
        <td>
            <input type="text" class="form-control form-control-sm specifications" placeholder="Spécificités">
        </td>
        <td>
            <input type="number" class="form-control form-control-sm quantite" value="1" min="1">
        </td>
        <td>
            <input type="text" class="form-control form-control-sm dimensions" placeholder="L x l x H">
        </td>
        <td>
            <input type="number" class="form-control form-control-sm prix-unitaire" value="0" min="0" step="0.01" readonly>
        </td>
        <td class="total-ligne">0 F CFA</td>
        <td>
            <button class="btn btn-primary btn-sm btn-action btn-details-produits">
                <i class="fas fa-list"></i> Produits
            </button>
            <button class="btn btn-danger btn-sm btn-action btn-supprimer-ouvrage">
                <i class="fas fa-trash"></i>
            </button>
        </td>
    `;

    ouvragesTableBody.appendChild(nouvelleRow);
    attacherEvenementOuvrage(nouvelleRow);

    // Mettre à jour les totaux
    updateTotaux();
}

/**
 * Fonction pour attacher les événements à un ouvrage
 */
function attacherEvenementOuvrage(row) {
    // Mettre à jour le total lors de la modification de la quantité
    const quantiteInput = row.querySelector('.quantite');
    if (quantiteInput) {
        quantiteInput.addEventListener('input', function () {
            const quantite = parseFloat(this.value) || 0;
            const prixUnitaire = parseFloat(row.querySelector('.prix-unitaire').value) || 0;
            const totalLigne = quantite * prixUnitaire;

            row.querySelector('.total-ligne').textContent = totalLigne.toLocaleString('fr-FR', {
                style: 'currency',
                currency: 'XOF',
                minimumFractionDigits: 0,
                maximumFractionDigits: 0
            });

            updateTotaux();
        });
    }

    // Bouton de détails des produits
    const btnDetailsProduits = row.querySelector('.btn-details-produits');
    if (btnDetailsProduits) {
        btnDetailsProduits.addEventListener('click', function () {
            // Stocker la ligne courante de l'ouvrage
            currentOuvrageRow = this.closest('tr');

            // Récupérer l'ID de l'ouvrage
            const ouvrageId = currentOuvrageRow.dataset.ouvrageId || 0;

            // Charger les produits pour cet ouvrage
            chargerProduitsPourOuvrage(ouvrageId);

            // Afficher le modal
            if (produitModal) {
                produitModal.show();
            }
        });
    }

    // Bouton de suppression
    const btnSupprimer = row.querySelector('.btn-supprimer-ouvrage');
    if (btnSupprimer) {
        btnSupprimer.addEventListener('click', function () {
            const tbody = row.closest('tbody');
            if (tbody.rows.length > 1) {
                // Supprimer les produits associés dans localStorage si l'ouvrage a un ID
                const ouvrageId = row.dataset.ouvrageId;
                if (ouvrageId) {
                    ProduitsManager.supprimer(ouvrageId);
                }

                // Supprimer la ligne
                row.remove();
                updateTotaux();
            } else {
                Swal.fire({
                    title: 'Information',
                    text: 'Vous ne pouvez pas supprimer la dernière ligne.',
                    icon: 'info'
                });
            }
        });
    }
}

/**
 * Fonction pour enregistrer le devis complet
 */
function enregistrerDevis() {
    // Collecter toutes les données du devis
    const devisData = {
        rapport_id: rapport_id, // Variable globale définie dans la page
        client_id: document.getElementById('clientId') ? document.getElementById('clientId').value : 0,

        devis: {
            code_projet: document.getElementById('codeProjet').value,
            date_devis: document.getElementById('dateDevis').value,
            statut: document.getElementById('statutDevis').value,
            notes: document.getElementById('notesDevis').value,
            total_ttc: parseFloat(document.getElementById('totalTTC').textContent.replace(/[^\d.-]/g, ''))
        },
        ouvrages: []
    };

    // Collecter les informations des ouvrages
    const ouvrageRows = document.querySelectorAll('#ouvragesTableBody tr');
    ouvrageRows.forEach(row => {
        // Gérer le cas du type d'ouvrage personnalisé
        let typeOuvrage = row.querySelector('.type-ouvrage').value;
        const autreTypeInput = row.querySelector('.autre-type-input');
        if (typeOuvrage === 'Autre' && autreTypeInput && autreTypeInput.value.trim() !== '') {
            typeOuvrage = autreTypeInput.value.trim();
        }

        const ouvrageId = row.dataset.ouvrageId || null;

        // Charger les produits depuis localStorage
        const produits = ouvrageId ? ProduitsManager.charger(ouvrageId) : [];

        const ouvrage = {
            id: ouvrageId,
            type_ouvrage: typeOuvrage,
            specifications: row.querySelector('.specifications').value,
            quantite: parseFloat(row.querySelector('.quantite').value) || 1,
            dimensions: row.querySelector('.dimensions').value,
            prix_unitaire: parseFloat(row.querySelector('.prix-unitaire').value) || 0,
            produits: produits
        };

        devisData.ouvrages.push(ouvrage);
    });

    // Afficher un indicateur de chargement
    Swal.fire({
        title: 'Enregistrement du devis',
        html: 'Veuillez patienter...',
        allowOutsideClick: false,
        didOpen: () => {
            Swal.showLoading();
        }
    });

    // Envoyer les données au serveur
    fetch('controller/enregistrer_devis_complet.php', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json'
        },
        body: JSON.stringify(devisData)
    })
        .then(response => response.json())
        .then(result => {
            if (result.success) {
                // Nettoyer le localStorage après sauvegarde réussie
                ProduitsManager.nettoyerTout();

                Swal.fire({
                    title: 'Devis enregistré',
                    text: `Le devis a été enregistré avec succès. Numéro de devis : ${result.code_devis}`,
                    icon: 'success',
                    confirmButtonText: 'Générer PDF',
                    showCancelButton: true,
                    cancelButtonText: 'Retour à la liste'
                }).then((action) => {
                    if (action.isConfirmed) {
                        // Rediriger vers la page de génération de PDF
                        window.open(`controller/generer_devis_pdf.php?id=${result.devis_id}`, '_blank');
                        window.location.href = 'liste_devis.php';
                    } else {
                        // Rediriger vers la liste des devis
                        window.location.href = 'liste_devis.php';
                    }
                });
            } else {
                Swal.fire({
                    title: 'Erreur',
                    text: result.message || 'Une erreur est survenue lors de l\'enregistrement du devis',
                    icon: 'error'
                });
            }
        })
        .catch(error => {
            console.error('Erreur:', error);
            Swal.fire({
                title: 'Erreur',
                text: 'Une erreur réseau est survenue',
                icon: 'error'
            });
        });
}

/**
* Fonction pour basculer l'affichage du champ "Autre type d'ouvrage"
*/
function toggleAutreTypeInput(selectElement) {
    if (!selectElement) return;

    const autreTypeInput = selectElement.parentNode.querySelector('.autre-type-input');
    if (!autreTypeInput) return;

    if (selectElement.value === 'Autre') {
        autreTypeInput.style.display = 'block';
    } else {
        autreTypeInput.style.display = 'none';
        autreTypeInput.value = '';
    }
}

/**
* Fonction pour initialiser l'autocomplétion sur les produits
*/
function initAutoComplete(input) {
    if (!input) return;

    // Vérifier si jQuery et jQuery UI sont disponibles
    if (typeof $ === 'undefined' || !$.ui) {
        console.warn("jQuery UI n'est pas disponible pour l'autocomplétion des produits");
        return;
    }

    // Créer un champ caché pour stocker l'ID du produit
    const hiddenInput = document.createElement('input');
    hiddenInput.type = 'hidden';
    hiddenInput.className = 'produit-id';
    input.parentNode.appendChild(hiddenInput);

    // Charger la liste des produits
    $.getJSON('controller/get_products_list.php', function (data) {
        if (data.success && data.products) {
            $(input).autocomplete({
                source: data.products.map(p => ({
                    label: p.product_name,
                    value: p.product_name,
                    id: p.id,
                    unit: p.unit,
                    price: p.unit_price
                })),
                minLength: 2,
                select: function (event, ui) {
                    // Mettre à jour le champ caché
                    $(hiddenInput).val(ui.item.id);

                    // Mettre à jour les détails du produit
                    const row = $(input).closest('tr');
                    row.find('td:nth-child(3)').text(ui.item.unit);
                    row.find('.prix-unitaire-produit').val(ui.item.price);
                    row.attr('data-product-id', ui.item.id);

                    // Recalculer le total
                    setTimeout(() => {
                        calculerTotalProduit(row[0]);
                    }, 100);

                    return true;
                }
            });
        }
    });
}