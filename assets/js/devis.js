/**
 * Script principal pour la gestion des devis
 */
document.addEventListener('DOMContentLoaded', function () {
    // Variables globales
    let currentOuvrageRow = null;
    let currentOuvrageId = null;

    // Initialisation des modals Bootstrap
    let clientModal = null;
    let produitModal = null;

    // Initialiser les modals si les éléments existent
    const clientModalElement = document.getElementById('clientModal');
    if (clientModalElement) {
        clientModal = new bootstrap.Modal(clientModalElement);
    }

    const produitModalElement = document.getElementById('produitModal');
    if (produitModalElement) {
        produitModal = new bootstrap.Modal(produitModalElement);

        // Correction du problème de backdrop
        produitModalElement.addEventListener('hidden.bs.modal', function () {
            // Supprimer manuellement les backdrops résiduels
            document.querySelectorAll('.modal-backdrop').forEach(function (backdrop) {
                backdrop.remove();
            });

            // Réinitialiser les styles du body
            document.body.classList.remove('modal-open');
            document.body.style.removeProperty('overflow');
            document.body.style.removeProperty('padding-right');
        });
    }

    // Initialisation de la date
    const dateInput = document.getElementById('dateDevis');
    if (dateInput) {
        dateInput.valueAsDate = new Date();
    }

    // Fonction pour charger les produits d'un ouvrage
    function chargerProduitsPourOuvrage(ouvrageId) {
        // Sauvegarder l'ID de l'ouvrage actuel
        currentOuvrageId = ouvrageId;

        // Afficher un indicateur de chargement
        const produitTableBody = document.getElementById('produitTableBody');
        if (produitTableBody) {
            produitTableBody.innerHTML = '<tr><td colspan="6" class="text-center"><div class="spinner-border text-primary" role="status"><span class="visually-hidden">Chargement...</span></div></td></tr>';
        }

        // Appeler l'API pour récupérer les produits de l'ouvrage
        fetch(`controller/get_ouvrage_products.php?ouvrage_id=${ouvrageId}`)
            .then(response => response.json())
            .then(produits => {
                if (produitTableBody) {
                    produitTableBody.innerHTML = ''; // Vider le tableau
                }

                if (produits && produits.length > 0) {
                    let totalProduits = 0;

                    produits.forEach(produit => {
                        const totalProduit = produit.quantite * produit.prix_unitaire;
                        totalProduits += totalProduit;

                        // Créer une nouvelle ligne
                        const row = document.createElement('tr');
                        row.dataset.productId = produit.id;
                        row.innerHTML = `
                            <td>${produit.designation}</td>
                            <td><input type="number" class="form-control form-control-sm quantite-produit" value="${produit.quantite}" min="0.01" step="0.01"></td>
                            <td class="unite-produit">${produit.unite}</td>
                            <td><input type="number" class="form-control form-control-sm prix-unitaire-produit" value="${produit.prix_unitaire}" min="0" step="0.01"></td>
                            <td class="total-produit">${totalProduit.toLocaleString('fr-FR', { style: 'currency', currency: 'XOF', minimumFractionDigits: 0 })}</td>
                            <td>
                                <button class="btn btn-sm btn-danger btn-supprimer-produit">
                                    <i class="fas fa-trash"></i>
                                </button>
                            </td>
                        `;

                        // Ajouter la ligne au tableau
                        if (produitTableBody) {
                            produitTableBody.appendChild(row);
                        }

                        // Attacher les événements à cette ligne
                        attacherEvenementsProduit(row);
                    });

                    // Mettre à jour le total des produits
                    const totalProduitsElement = document.getElementById('totalProduits');
                    if (totalProduitsElement) {
                        totalProduitsElement.textContent =
                            totalProduits.toLocaleString('fr-FR', {
                                style: 'currency',
                                currency: 'XOF',
                                minimumFractionDigits: 0
                            });
                    }

                    // Mettre à jour le prix de l'ouvrage avec le total des produits
                    if (currentOuvrageRow) {
                        const prixUnitaireInput = currentOuvrageRow.querySelector('.prix-unitaire');
                        if (prixUnitaireInput) {
                            prixUnitaireInput.value = totalProduits.toFixed(2);
                            prixUnitaireInput.classList.add('price-update');
                            setTimeout(() => {
                                prixUnitaireInput.classList.remove('price-update');
                            }, 1000);
                        }

                        // Mettre à jour le total de la ligne
                        const quantite = parseFloat(currentOuvrageRow.querySelector('.quantite').value) || 1;
                        const totalLigne = totalProduits * quantite;
                        const totalLigneElement = currentOuvrageRow.querySelector('.total-ligne');
                        if (totalLigneElement) {
                            totalLigneElement.textContent =
                                totalLigne.toLocaleString('fr-FR', {
                                    style: 'currency',
                                    currency: 'XOF',
                                    minimumFractionDigits: 0
                                });
                            totalLigneElement.classList.add('price-update');
                            setTimeout(() => {
                                totalLigneElement.classList.remove('price-update');
                            }, 1000);
                        }

                        // Mettre à jour les totaux globaux
                        updateTotaux();
                    }
                } else {
                    // Si aucun produit, ajouter une ligne vide
                    ajouterProduitRow();
                }

                // Afficher le modal
                if (produitModal) {
                    produitModal.show();
                }
            })
            .catch(error => {
                console.error('Erreur lors du chargement des produits:', error);

                // Même en cas d'erreur, permettre d'ajouter des produits
                if (produitTableBody) {
                    produitTableBody.innerHTML = `
                        <tr>
                            <td colspan="6" class="text-center text-danger">
                                Erreur lors du chargement des produits. Vous pouvez en ajouter manuellement.
                            </td>
                        </tr>
                    `;
                }

                ajouterProduitRow();

                // Afficher le modal
                if (produitModal) {
                    produitModal.show();
                }
            });
    }

    // Fonction pour attacher les événements aux produits
    function attacherEvenementsProduit(row) {
        // Événement pour la quantité
        const quantiteInput = row.querySelector('.quantite-produit');
        if (quantiteInput) {
            quantiteInput.addEventListener('input', function () {
                calculerTotalProduit(row);
            });
        }

        // Événement pour le prix unitaire
        const prixInput = row.querySelector('.prix-unitaire-produit');
        if (prixInput) {
            prixInput.addEventListener('input', function () {
                calculerTotalProduit(row);
            });
        }

        // Événement pour le bouton de suppression
        const btnSupprimer = row.querySelector('.btn-supprimer-produit');
        if (btnSupprimer) {
            btnSupprimer.addEventListener('click', function () {
                const tbody = row.closest('tbody');

                // Si c'est la dernière ligne, ne pas la supprimer mais la réinitialiser
                if (tbody && tbody.rows.length <= 1) {
                    if (quantiteInput) quantiteInput.value = '1';
                    if (prixInput) prixInput.value = '0';

                    const totalProduitCell = row.querySelector('.total-produit');
                    if (totalProduitCell) {
                        totalProduitCell.textContent = '0 F CFA';
                    }
                } else {
                    // Animation de disparition
                    row.style.transition = 'opacity 0.3s';
                    row.style.opacity = '0';

                    // Supprimer après l'animation
                    setTimeout(() => {
                        row.remove();
                        calculerTotalProduits();
                    }, 300);
                }

                calculerTotalProduits();
            });
        }
    }

    // Calcul du total d'un produit
    function calculerTotalProduit(row) {
        const quantiteInput = row.querySelector('.quantite-produit');
        const prixInput = row.querySelector('.prix-unitaire-produit');
        const totalCell = row.querySelector('.total-produit');

        if (quantiteInput && prixInput && totalCell) {
            const quantite = parseFloat(quantiteInput.value) || 0;
            const prixUnitaire = parseFloat(prixInput.value) || 0;
            const totalProduit = quantite * prixUnitaire;

            totalCell.textContent =
                totalProduit.toLocaleString('fr-FR', {
                    style: 'currency',
                    currency: 'XOF',
                    minimumFractionDigits: 0
                });

            // Animation de mise à jour
            totalCell.classList.add('price-update');
            setTimeout(() => {
                totalCell.classList.remove('price-update');
            }, 700);

            // Calculer le total global des produits
            calculerTotalProduits();
        }
    }

    // Calcul du total des produits
    function calculerTotalProduits() {
        const produitRows = document.querySelectorAll('#produitTableBody tr');
        let total = 0;

        produitRows.forEach(row => {
            const quantiteInput = row.querySelector('.quantite-produit');
            const prixInput = row.querySelector('.prix-unitaire-produit');

            if (quantiteInput && prixInput) {
                const quantite = parseFloat(quantiteInput.value) || 0;
                const prixUnitaire = parseFloat(prixInput.value) || 0;
                total += quantite * prixUnitaire;
            }
        });

        // Mettre à jour le total affiché
        const totalProduitsElement = document.getElementById('totalProduits');
        if (totalProduitsElement) {
            totalProduitsElement.textContent =
                total.toLocaleString('fr-FR', {
                    style: 'currency',
                    currency: 'XOF',
                    minimumFractionDigits: 0
                });
        }

        return total;
    }

    // Fonction pour ajouter une ligne de produit
    function ajouterProduitRow() {
        const produitTableBody = document.getElementById('produitTableBody');
        if (!produitTableBody) return;

        const row = document.createElement('tr');
        row.innerHTML = `
            <td>
                <input type="text" class="form-control form-control-sm produit-autocomplete" placeholder="Saisissez un nom de produit">
                <input type="hidden" class="produit-id">
            </td>
            <td>
                <input type="number" class="form-control form-control-sm quantite-produit" value="1" min="0.01" step="0.01">
            </td>
            <td class="unite-produit">Pièce(s)</td>
            <td>
                <input type="number" class="form-control form-control-sm prix-unitaire-produit" value="0" min="0" step="0.01">
            </td>
            <td class="total-produit">0 F CFA</td>
            <td>
                <button class="btn btn-sm btn-danger btn-supprimer-produit">
                    <i class="fas fa-trash"></i>
                </button>
            </td>
        `;

        // Ajouter avec animation d'apparition
        row.style.opacity = '0';
        produitTableBody.appendChild(row);

        // Attacher les événements
        attacherEvenementsProduit(row);

        // Initialiser l'autocomplétion si disponible
        if (window.produitsAutocomplete && typeof window.produitsAutocomplete.attachAutocomplete === 'function') {
            const autocompleteInput = row.querySelector('.produit-autocomplete');
            if (autocompleteInput) {
                window.produitsAutocomplete.attachAutocomplete(autocompleteInput);
            }
        }

        // Animation d'apparition
        setTimeout(() => {
            row.style.transition = 'opacity 0.5s';
            row.style.opacity = '1';
        }, 10);
    }

    // Fonction pour sauvegarder les produits instantanément
    function sauvegarderProduitsInstantanes(ouvrageId, produits) {
        // Vérifier les données
        if (!ouvrageId || !produits || !Array.isArray(produits)) {
            console.error('Données invalides pour la sauvegarde des produits');
            return Promise.reject('Données invalides');
        }

        // Envoyer les données au serveur
        return fetch('controller/sauvegarder_produits_instantanes.php', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json'
            },
            body: JSON.stringify({
                ouvrage_id: ouvrageId,
                produits: produits
            })
        })
            .then(response => response.json())
            .then(result => {
                if (result.success) {
                    // Notification de succès
                    if (typeof Swal !== 'undefined') {
                        Swal.fire({
                            icon: 'success',
                            title: 'Produits sauvegardés',
                            text: 'Les produits ont été sauvegardés avec succès.',
                            toast: true,
                            position: 'top-end',
                            showConfirmButton: false,
                            timer: 2000
                        });
                    }
                    return true;
                } else {
                    // Notification d'erreur
                    if (typeof Swal !== 'undefined') {
                        Swal.fire({
                            icon: 'error',
                            title: 'Erreur',
                            text: result.message || 'Impossible de sauvegarder les produits.',
                            toast: true,
                            position: 'top-end',
                            showConfirmButton: false,
                            timer: 3000
                        });
                    }
                    return false;
                }
            })
            .catch(error => {
                console.error('Erreur de sauvegarde:', error);

                // Notification d'erreur
                if (typeof Swal !== 'undefined') {
                    Swal.fire({
                        icon: 'error',
                        title: 'Erreur de réseau',
                        text: 'Impossible de sauvegarder les produits.',
                        toast: true,
                        position: 'top-end',
                        showConfirmButton: false,
                        timer: 3000
                    });
                }

                return false;
            });
    }

    // Fonction pour mettre à jour les totaux de tous les ouvrages
    function updateTotaux() {
        const showPrices = document.body.classList.contains('role-facturation');
        let totalTTC = 0;

        // Parcourir toutes les lignes d'ouvrages
        const ouvrageRows = document.querySelectorAll('#ouvragesTableBody tr');
        ouvrageRows.forEach(row => {
            const quantiteInput = row.querySelector('.quantite');
            const prixUnitaireInput = row.querySelector('.prix-unitaire');
            const totalLigneElement = row.querySelector('.total-ligne');

            if (quantiteInput && prixUnitaireInput && totalLigneElement) {
                const quantite = parseFloat(quantiteInput.value) || 0;
                const prixUnitaire = parseFloat(prixUnitaireInput.value) || 0;
                const totalLigne = quantite * prixUnitaire;

                // Ajouter au total TTC
                totalTTC += totalLigne;

                // Mettre à jour l'affichage du total de la ligne
                if (showPrices) {
                    totalLigneElement.textContent = totalLigne.toLocaleString('fr-FR', {
                        style: 'currency',
                        currency: 'XOF',
                        minimumFractionDigits: 0
                    });
                } else {
                    totalLigneElement.textContent = '***';
                }
            }
        });

        // Mettre à jour le total TTC global
        const totalTTCElement = document.getElementById('totalTTC');
        if (totalTTCElement) {
            if (showPrices) {
                totalTTCElement.textContent = totalTTC.toLocaleString('fr-FR', {
                    style: 'currency',
                    currency: 'XOF',
                    minimumFractionDigits: 0
                });
            } else {
                totalTTCElement.textContent = '***';
            }
        }
    }

    // Fonction pour attacher les événements aux ouvrages
    function attacherEvenementOuvrage(row) {
        // Événement pour mettre à jour les totaux lors du changement de quantité
        const quantiteInput = row.querySelector('.quantite');
        if (quantiteInput) {
            quantiteInput.addEventListener('input', function () {
                // Calculer le total de la ligne
                const prixUnitaireInput = row.querySelector('.prix-unitaire');
                const totalLigneElement = row.querySelector('.total-ligne');

                if (prixUnitaireInput && totalLigneElement) {
                    const quantite = parseFloat(this.value) || 0;
                    const prixUnitaire = parseFloat(prixUnitaireInput.value) || 0;
                    const totalLigne = quantite * prixUnitaire;

                    totalLigneElement.textContent = totalLigne.toLocaleString('fr-FR', {
                        style: 'currency',
                        currency: 'XOF',
                        minimumFractionDigits: 0
                    });

                    // Animation de mise à jour
                    totalLigneElement.classList.add('price-update');
                    setTimeout(() => {
                        totalLigneElement.classList.remove('price-update');
                    }, 700);
                }

                // Mettre à jour les totaux globaux
                updateTotaux();
            });
        }

        // Événement pour le bouton de détails des produits
        const btnDetailsProduits = row.querySelector('.btn-details-produits');
        if (btnDetailsProduits) {
            btnDetailsProduits.addEventListener('click', function () {
                currentOuvrageRow = row;
                const ouvrageId = row.dataset.ouvrageId || 0;

                // Charger les produits de cet ouvrage
                chargerProduitsPourOuvrage(ouvrageId);
            });
        }

        // Événement pour le bouton de suppression d'ouvrage
        const btnSupprimerOuvrage = row.querySelector('.btn-supprimer-ouvrage');
        if (btnSupprimerOuvrage) {
            btnSupprimerOuvrage.addEventListener('click', function () {
                const tbody = row.closest('tbody');

                // Vérifier s'il y a plus d'une ligne
                if (tbody && tbody.rows.length > 1) {
                    // Confirmation de suppression
                    if (typeof Swal !== 'undefined') {
                        Swal.fire({
                            title: 'Confirmation',
                            text: 'Voulez-vous vraiment supprimer cet ouvrage ?',
                            icon: 'warning',
                            showCancelButton: true,
                            confirmButtonText: 'Oui, supprimer',
                            cancelButtonText: 'Annuler'
                        }).then((result) => {
                            if (result.isConfirmed) {
                                // Animation de disparition
                                row.style.transition = 'opacity 0.5s, transform 0.5s';
                                row.style.opacity = '0';
                                row.style.transform = 'translateX(20px)';

                                // Supprimer après l'animation
                                setTimeout(() => {
                                    row.remove();
                                    updateTotaux();

                                    // Notification de succès
                                    Swal.fire({
                                        title: 'Supprimé !',
                                        text: 'L\'ouvrage a été supprimé avec succès.',
                                        icon: 'success',
                                        toast: true,
                                        position: 'top-end',
                                        showConfirmButton: false,
                                        timer: 2000
                                    });
                                }, 500);
                            }
                        });
                    } else {
                        // Sans SweetAlert, utiliser confirm standard
                        if (confirm('Voulez-vous vraiment supprimer cet ouvrage ?')) {
                            row.remove();
                            updateTotaux();
                        }
                    }
                } else {
                    // Notification si c'est la dernière ligne
                    if (typeof Swal !== 'undefined') {
                        Swal.fire({
                            title: 'Information',
                            text: 'Vous ne pouvez pas supprimer la dernière ligne.',
                            icon: 'info',
                            toast: true,
                            position: 'top-end',
                            showConfirmButton: false,
                            timer: 2000
                        });
                    } else {
                        alert('Vous ne pouvez pas supprimer la dernière ligne.');
                    }
                }
            });
        }
    }

    // Événement pour valider les produits du modal
    const btnValiderProduits = document.getElementById('validerProduits');
    if (btnValiderProduits) {
        btnValiderProduits.addEventListener('click', function () {
            if (!currentOuvrageRow || !currentOuvrageId) {
                console.error('Aucun ouvrage sélectionné');
                return;
            }

            // Collecter les produits
            const produitRows = document.querySelectorAll('#produitTableBody tr');
            const produitsData = [];

            produitRows.forEach(row => {
                // Récupérer l'ID du produit
                let productId = row.dataset.productId;

                // Récupérer les informations du produit
                let designation = '';
                if (row.cells[0].querySelector('input')) {
                    // Cas d'un nouveau produit avec autocomplétion
                    designation = row.cells[0].querySelector('input').value;
                    const hiddenInput = row.cells[0].querySelector('.produit-id');
                    if (hiddenInput && hiddenInput.value) {
                        productId = hiddenInput.value;
                    }
                } else {
                    // Cas d'un produit existant
                    designation = row.cells[0].textContent;
                }

                // Récupérer l'unité
                const unite = row.cells[2].textContent || 'Pièce(s)';

                // Récupérer quantité et prix
                const quantiteInput = row.querySelector('.quantite-produit');
                const prixInput = row.querySelector('.prix-unitaire-produit');

                if (quantiteInput && prixInput && designation && designation.trim() !== '' && productId) {
                    const quantite = parseFloat(quantiteInput.value) || 0;
                    const prixUnitaire = parseFloat(prixInput.value) || 0;

                    // Ne pas ajouter les produits avec quantité nulle
                    if (quantite > 0) {
                        produitsData.push({
                            id: productId,
                            designation: designation,
                            quantite: quantite,
                            unite: unite,
                            prixUnitaire: prixUnitaire
                        });
                    }
                }
            });

            // Vérifier s'il y a des produits à sauvegarder
            if (produitsData.length === 0) {
                if (typeof Swal !== 'undefined') {
                    Swal.fire({
                        icon: 'warning',
                        title: 'Aucun produit',
                        text: 'Veuillez ajouter au moins un produit valide.',
                        toast: true,
                        position: 'top-end',
                        showConfirmButton: false,
                        timer: 3000
                    });
                } else {
                    alert('Veuillez ajouter au moins un produit valide.');
                }
                return;
            }

            // Sauvegarder les produits
            sauvegarderProduitsInstantanes(currentOuvrageId, produitsData)
                .then(success => {
                    if (success) {
                        // Calculer le total des produits
                        const totalProduits = calculerTotalProduits();

                        // Mettre à jour le prix unitaire de l'ouvrage
                        const prixUnitaireInput = currentOuvrageRow.querySelector('.prix-unitaire');
                        if (prixUnitaireInput) {
                            prixUnitaireInput.value = totalProduits.toFixed(2);
                        }

                        // Mettre à jour le total de l'ouvrage
                        const quantiteInput = currentOuvrageRow.querySelector('.quantite');
                        const totalLigneElement = currentOuvrageRow.querySelector('.total-ligne');

                        if (quantiteInput && totalLigneElement) {
                            const quantite = parseFloat(quantiteInput.value) || 1;
                            const totalLigne = totalProduits * quantite;

                            totalLigneElement.textContent = totalLigne.toLocaleString('fr-FR', {
                                style: 'currency',
                                currency: 'XOF',
                                minimumFractionDigits: 0
                            });
                        }

                        // Stocker les produits comme attribut de données
                        currentOuvrageRow.dataset.produits = JSON.stringify(produitsData);

                        // Mettre à jour les totaux globaux
                        updateTotaux();

                        // Fermer le modal
                        if (produitModal) {
                            produitModal.hide();
                        }
                    }
                });
        });
    }

    // Événement pour ajouter un produit
    const btnAjouterProduit = document.getElementById('ajouterProduit');
    if (btnAjouterProduit) {
        btnAjouterProduit.addEventListener('click', function () {
            ajouterProduitRow();
        });
    }

    // Événement pour ajouter un ouvrage
    const btnAjouterOuvrage = document.getElementById('ajouterOuvrage');
    if (btnAjouterOuvrage) {
        btnAjouterOuvrage.addEventListener('click', function () {
            // Créer une nouvelle ligne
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

            // Ajouter avec animation
            nouvelleRow.style.opacity = '0';
            nouvelleRow.style.transform = 'translateY(-10px)';

            const ouvragesTableBody = document.getElementById('ouvragesTableBody');
            if (ouvragesTableBody) {
                ouvragesTableBody.appendChild(nouvelleRow);
            }

            // Attacher les événements
            attacherEvenementOuvrage(nouvelleRow);

            // Animation d'apparition
            setTimeout(() => {
                nouvelleRow.style.transition = 'opacity 0.5s, transform 0.5s';
                nouvelleRow.style.opacity = '1';
                nouvelleRow.style.transform = 'translateY(0)';
            }, 10);

            // Mettre à jour les totaux
            updateTotaux();
        });
    }

    // Événement pour enregistrer le devis
    const btnEnregistrerDevis = document.getElementById('enregistrerDevis');
    if (btnEnregistrerDevis) {
        btnEnregistrerDevis.addEventListener('click', function () {
            // Collecter les données du devis
            const rapportIdElement = document.querySelector('input[name="rapport_id"]');
            const clientIdElement = document.getElementById('clientId');

            const devisData = {
                rapport_id: rapportIdElement ? parseInt(rapportIdElement.value) || 0 : 0,
                client_id: clientIdElement ? parseInt(clientIdElement.value) || 0 : 0,

                devis: {
                    code_projet: document.getElementById('codeProjet').value,
                    date_devis: document.getElementById('dateDevis').value,
                    statut: document.getElementById('statutDevis').value,
                    notes: document.getElementById('notesDevis').value,
                    total_ttc: parseFloat(document.getElementById('totalTTC').textContent.replace(/[^\d.-]/g, '')) || 0
                },
                ouvrages: []
            };

            // Collecter les informations des ouvrages
            const ouvrageRows = document.querySelectorAll('#ouvragesTableBody tr');
            let auMoinsUnOuvrage = false;

            ouvrageRows.forEach(row => {
                // Gérer le cas du type d'ouvrage personnalisé
                const typeOuvrageSelect = row.querySelector('.type-ouvrage');
                let typeOuvrage = typeOuvrageSelect ? typeOuvrageSelect.value : '';

                const autreTypeInput = row.querySelector('.autre-type-input');
                if (typeOuvrage === 'Autre' && autreTypeInput && autreTypeInput.value.trim() !== '') {
                    typeOuvrage = autreTypeInput.value.trim();
                }

                const specificationsInput = row.querySelector('.specifications');
                const quantiteInput = row.querySelector('.quantite');
                const dimensionsInput = row.querySelector('.dimensions');
                const prixUnitaireInput = row.querySelector('.prix-unitaire');

                // Vérifier si les inputs existent et ont des valeurs
                if (specificationsInput && quantiteInput) {
                    const specifications = specificationsInput.value.trim();
                    const quantite = parseFloat(quantiteInput.value) || 0;

                    // Vérifier si les informations essentielles sont présentes
                    if (typeOuvrage && specifications && quantite > 0) {
                        auMoinsUnOuvrage = true;

                        const ouvrage = {
                            id: row.dataset.ouvrageId || null,
                            type_ouvrage: typeOuvrage,
                            specifications: specifications,
                            quantite: quantite,
                            dimensions: dimensionsInput ? dimensionsInput.value : '',
                            prix_unitaire: prixUnitaireInput ? parseFloat(prixUnitaireInput.value) || 0 : 0,
                            produits: row.dataset.produits ? JSON.parse(row.dataset.produits) : []
                        };

                        devisData.ouvrages.push(ouvrage);
                    }
                }
            });

            // Vérifier s'il y a au moins un ouvrage
            if (!auMoinsUnOuvrage) {
                if (typeof Swal !== 'undefined') {
                    Swal.fire({
                        icon: 'error',
                        title: 'Erreur',
                        text: 'Veuillez ajouter au moins un ouvrage avec des informations valides.',
                    });
                } else {
                    alert('Veuillez ajouter au moins un ouvrage avec des informations valides.');
                }
                return;
            }

            // Afficher un indicateur de chargement
            if (typeof Swal !== 'undefined') {
                Swal.fire({
                    title: 'Enregistrement du devis',
                    html: 'Veuillez patienter...',
                    allowOutsideClick: false,
                    didOpen: () => {
                        Swal.showLoading();
                    }
                });
            }

            // Envoyer les données au serveur
            fetch('controller/enregistrer_devis.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json'
                },
                body: JSON.stringify(devisData)
            })
                .then(response => response.json())
                .then(result => {
                    if (result.success) {
                        // Ajouter un élément caché pour indiquer que le devis a été sauvegardé
                        const devisSauvegarde = document.createElement('div');
                        devisSauvegarde.id = 'devisSauvegarde';
                        devisSauvegarde.style.display = 'none';
                        document.body.appendChild(devisSauvegarde);

                        if (typeof Swal !== 'undefined') {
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
                            if (confirm(`Le devis a été enregistré avec succès. Numéro de devis : ${result.code_devis}\nVoulez-vous générer un PDF ?`)) {
                                window.open(`controller/generer_devis_pdf.php?id=${result.devis_id}`, '_blank');
                            }
                            window.location.href = 'liste_devis.php';
                        }
                    } else {
                        if (typeof Swal !== 'undefined') {
                            Swal.fire({
                                title: 'Erreur',
                                text: result.message || 'Une erreur est survenue lors de l\'enregistrement du devis',
                                icon: 'error'
                            });
                        } else {
                            alert('Erreur : ' + (result.message || 'Une erreur est survenue lors de l\'enregistrement du devis'));
                        }
                    }
                })
                .catch(error => {
                    console.error('Erreur:', error);

                    if (typeof Swal !== 'undefined') {
                        Swal.fire({
                            title: 'Erreur',
                            text: 'Une erreur réseau est survenue',
                            icon: 'error'
                        });
                    } else {
                        alert('Une erreur réseau est survenue');
                    }
                });
        });
    }

    // Fonction pour gérer l'affichage du champ "Autre" dans le type d'ouvrage
    window.toggleAutreTypeInput = function (selectElement) {
        const autreTypeInput = selectElement.parentNode.querySelector('.autre-type-input');
        if (autreTypeInput) {
            if (selectElement.value === 'Autre') {
                autreTypeInput.style.display = 'block';
            } else {
                autreTypeInput.style.display = 'none';
                autreTypeInput.value = '';
            }
        }
    };

    // Initialiser les événements pour les ouvrages existants
    document.querySelectorAll('#ouvragesTableBody tr').forEach(attacherEvenementOuvrage);

    // Initialiser les totaux
    updateTotaux();

    // Grouper les ouvrages (si le bouton existe)
    const btnGroupOuvrages = document.getElementById('btnGroupOuvrages');
    if (btnGroupOuvrages) {
        btnGroupOuvrages.addEventListener('click', function () {
            const selectMultiOuvrages = document.getElementById('selectMultiOuvrages');
            if (!selectMultiOuvrages) return;

            const selectedOptions = selectMultiOuvrages.selectedOptions;
            const selectedIds = Array.from(selectedOptions).map(option => option.value);

            if (selectedIds.length < 2) {
                if (typeof Swal !== 'undefined') {
                    Swal.fire('Information', 'Sélectionnez au moins 2 ouvrages à grouper', 'info');
                } else {
                    alert('Sélectionnez au moins 2 ouvrages à grouper');
                }
                return;
            }

            // Récupérer les données des ouvrages sélectionnés
            const ouvragesSelectionnes = [];
            selectedIds.forEach(id => {
                const row = document.querySelector(`tr[data-ouvrage-id="${id}"]`);
                if (row) {
                    ouvragesSelectionnes.push({
                        row: row,
                        data: {
                            id: id,
                            type: row.querySelector('.type-ouvrage').value,
                            specs: row.querySelector('.specifications').value,
                            quantite: parseFloat(row.querySelector('.quantite').value) || 1,
                            dimensions: row.querySelector('.dimensions').value,
                            prix: parseFloat(row.querySelector('.prix-unitaire').value) || 0,
                            produits: row.dataset.produits ? JSON.parse(row.dataset.produits) : []
                        }
                    });
                }
            });

            // Vérifier s'il y a assez d'ouvrages sélectionnés
            if (ouvragesSelectionnes.length < 2) {
                if (typeof Swal !== 'undefined') {
                    Swal.fire('Erreur', 'Impossible de trouver tous les ouvrages sélectionnés', 'error');
                } else {
                    alert('Impossible de trouver tous les ouvrages sélectionnés');
                }
                return;
            }

            // Vérifier la similarité
            const firstOuvrage = ouvragesSelectionnes[0].data;
            const areSimilar = ouvragesSelectionnes.every(item =>
                item.data.type === firstOuvrage.type &&
                item.data.dimensions === firstOuvrage.dimensions);

            if (!areSimilar) {
                if (typeof Swal !== 'undefined') {
                    Swal.fire('Attention', 'Les ouvrages doivent avoir le même type et dimensions pour être groupés', 'warning');
                } else {
                    alert('Les ouvrages doivent avoir le même type et dimensions pour être groupés');
                }
                return;
            }

            // Créer la ligne groupée
            const totalQuantite = ouvragesSelectionnes.reduce((sum, item) => sum + item.data.quantite, 0);
            const totalPrix = ouvragesSelectionnes.reduce((sum, item) => sum + item.data.prix, 0);

            const nouvelleRow = document.createElement('tr');
            nouvelleRow.dataset.ouvrageId = 'groupe-' + Date.now();
            nouvelleRow.dataset.ouvragesGroupes = JSON.stringify(selectedIds);
            nouvelleRow.innerHTML = `
                <td>
                    <select class="form-select form-select-sm type-ouvrage" disabled>
                        <option selected>${firstOuvrage.type} (Groupe)</option>
                    </select>
                </td>
                <td>
                    <input type="text" class="form-control form-control-sm specifications" 
                           value="${firstOuvrage.specs}" readonly>
                </td>
                <td>
                    <input type="number" class="form-control form-control-sm quantite" 
                           value="${totalQuantite}" readonly>
                </td>
                <td>
                    <input type="text" class="form-control form-control-sm dimensions" 
                           value="${firstOuvrage.dimensions}" readonly>
                </td>
                <td>
                    <input type="number" class="form-control form-control-sm prix-unitaire prix-grise" 
                           value="${totalPrix.toFixed(2)}" readonly>
                           </td>
                <td class="total-ligne">
                    ${(totalQuantite * totalPrix).toLocaleString('fr-FR', {
                style: 'currency',
                currency: 'XOF',
                minimumFractionDigits: 0
            })}
                </td>
                <td>
                    <button class="btn btn-primary btn-sm btn-action btn-details-produits">
                        <i class="fas fa-list"></i> Détails
                    </button>
                </td>
            `;

            // Combiner les produits
            const produitsCombines = [];
            const produitMap = new Map(); // Pour dédupliquer les produits

            ouvragesSelectionnes.forEach(item => {
                if (item.data.produits && Array.isArray(item.data.produits)) {
                    item.data.produits.forEach(produit => {
                        const key = produit.id.toString();

                        if (produitMap.has(key)) {
                            // Produit existant, ajouter les quantités
                            const existingProduit = produitMap.get(key);
                            existingProduit.quantite += produit.quantite;
                        } else {
                            // Nouveau produit
                            produitMap.set(key, { ...produit });
                        }
                    });
                }
            });

            // Convertir la Map en tableau
            produitMap.forEach(produit => {
                produitsCombines.push(produit);
            });

            // Enregistrer les produits combinés
            nouvelleRow.dataset.produits = JSON.stringify(produitsCombines);

            // Ajouter avec animation
            nouvelleRow.style.opacity = '0';
            nouvelleRow.style.transform = 'translateY(-10px)';

            const ouvragesTableBody = document.getElementById('ouvragesTableBody');
            if (ouvragesTableBody) {
                ouvragesTableBody.prepend(nouvelleRow);
            }

            // Attacher les événements
            attacherEvenementOuvrage(nouvelleRow);

            // Animation d'apparition
            setTimeout(() => {
                nouvelleRow.style.transition = 'opacity 0.5s, transform 0.5s';
                nouvelleRow.style.opacity = '1';
                nouvelleRow.style.transform = 'translateY(0)';
            }, 10);

            // Supprimer les lignes originales avec animation
            ouvragesSelectionnes.forEach(item => {
                const row = item.row;
                row.style.transition = 'opacity 0.5s, transform 0.5s';
                row.style.opacity = '0';
                row.style.transform = 'translateX(20px)';

                setTimeout(() => {
                    row.remove();
                }, 500);
            });

            // Mettre à jour les totaux après un court délai
            setTimeout(() => {
                updateTotaux();
            }, 600);

            // Notification de succès
            if (typeof Swal !== 'undefined') {
                Swal.fire({
                    title: 'Succès',
                    text: `Groupement de ${selectedIds.length} ouvrages créé`,
                    icon: 'success',
                    toast: true,
                    position: 'top-end',
                    showConfirmButton: false,
                    timer: 3000
                });
            } else {
                alert(`Groupement de ${selectedIds.length} ouvrages créé`);
            }
        });
    }

    // Si des ouvrages sont chargés depuis un rapport, mettre à jour les prix
    const rapportIdElement = document.querySelector('input[name="rapport_id"]');
    const rapportId = rapportIdElement ? parseInt(rapportIdElement.value) : 0;

    if (rapportId > 0) {
        // Pour chaque ouvrage, vérifier s'il a déjà des produits associés
        document.querySelectorAll('#ouvragesTableBody tr[data-ouvrage-id]').forEach(row => {
            const ouvrageId = row.dataset.ouvrageId;
            if (ouvrageId) {
                fetch(`controller/get_ouvrage_products.php?ouvrage_id=${ouvrageId}`)
                    .then(response => response.json())
                    .then(produits => {
                        if (produits && produits.length > 0) {
                            let totalProduits = 0;

                            // Calculer le total des produits
                            produits.forEach(produit => {
                                totalProduits += produit.quantite * produit.prix_unitaire;
                            });

                            // Stocker les produits comme attribut de données
                            row.dataset.produits = JSON.stringify(produits);

                            // Mettre à jour le prix de l'ouvrage
                            const prixUnitaireInput = row.querySelector('.prix-unitaire');
                            if (prixUnitaireInput) {
                                prixUnitaireInput.value = totalProduits.toFixed(2);
                            }

                            // Mettre à jour le total de la ligne
                            const quantiteInput = row.querySelector('.quantite');
                            const totalLigneElement = row.querySelector('.total-ligne');

                            if (quantiteInput && totalLigneElement) {
                                const quantite = parseFloat(quantiteInput.value) || 1;
                                const totalLigne = totalProduits * quantite;

                                totalLigneElement.textContent = totalLigne.toLocaleString('fr-FR', {
                                    style: 'currency',
                                    currency: 'XOF',
                                    minimumFractionDigits: 0,
                                    maximumFractionDigits: 0
                                });
                            }
                        }

                        // Mettre à jour les totaux globaux après avoir traité tous les ouvrages
                        updateTotaux();
                    })
                    .catch(error => {
                        console.error('Erreur lors du chargement des produits pour l\'ouvrage', ouvrageId, ':', error);
                    });
            }
        });

        // Afficher une notification que les données ont été chargées
        if (typeof Swal !== 'undefined') {
            Swal.fire({
                title: "Rapport chargé",
                text: "Les données du rapport ont été chargées. Ajoutez les produits nécessaires pour chaque ouvrage.",
                icon: "info",
                timer: 3000,
                showConfirmButton: false
            });
        }
    }
});