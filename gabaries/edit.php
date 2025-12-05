<?php
session_start();
require_once '../config/config.php';
$id = isset($_GET['id']) ? intval($_GET['id']) : 0;

$pageTitle = 'Modifier un gabarit - DYM Rapport';
$baseUrl = '..';
$extraCss = [
    'https://code.jquery.com/ui/1.13.2/themes/ui-lightness/jquery-ui.css',
];
$extraHeadContent = <<<HTML
    <script src="https://cdn.tailwindcss.com"></script>
HTML;

include '../includes/header.php';
?>
<div class="min-h-screen bg-gray-50">
    <!-- Header avec breadcrumb -->
    <div class="bg-white shadow-sm border-b border-gray-200">
        <div class="container mx-auto px-6 py-6">
            <!-- Breadcrumb -->
            <nav class="flex items-center space-x-2 text-sm text-gray-600 mb-4">
                <a href="index.php" class="hover:text-blue-600 transition-colors">
                    <i class="fas fa-layer-group mr-1"></i>
                    Gabarits
                </a>
                <i class="fas fa-chevron-right text-gray-400 text-xs"></i>
                <span id="gabaritNameBreadcrumb" class="text-gray-400">Chargement...</span>
                <i class="fas fa-chevron-right text-gray-400 text-xs"></i>
                <span class="text-gray-900 font-medium">Modification</span>
            </nav>

            <!-- Titre et description -->
            <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
                <div>
                    <h1 class="text-3xl font-bold text-gray-900 flex items-center">
                        <i class="fas fa-edit text-orange-600 mr-3"></i>
                        Modifier le gabarit
                    </h1>
                    <p class="mt-2 text-gray-600">Modifiez les informations et produits de ce gabarit</p>
                </div>

                <!-- Actions rapides -->
                <div class="flex items-center space-x-3">
                    <button type="button" id="compareChangesBtn" class="inline-flex items-center px-4 py-2 border border-purple-300 text-purple-700 hover:bg-purple-50 rounded-lg transition-colors text-sm font-medium">
                        <i class="fas fa-eye mr-2"></i>
                        Voir les modifications
                    </button>
                    <button type="button" id="previewBtn" class="inline-flex items-center px-4 py-2 border border-gray-300 text-gray-700 hover:bg-gray-50 rounded-lg transition-colors text-sm font-medium">
                        <i class="fas fa-search mr-2"></i>
                        Aperçu
                    </button>
                    <a href="index.php" class="inline-flex items-center px-4 py-2 border border-gray-300 text-gray-700 hover:bg-gray-50 rounded-lg transition-colors text-sm font-medium">
                        <i class="fas fa-arrow-left mr-2"></i>
                        Retour
                    </a>
                </div>
            </div>
        </div>
    </div>

    <!-- Indicateurs de statut -->
    <div class="container mx-auto px-6 py-6">
        <!-- Statut de chargement -->
        <div id="loadingState" class="bg-white rounded-xl shadow-sm border border-gray-200 p-8 text-center">
            <div class="animate-spin rounded-full h-12 w-12 border-b-2 border-blue-600 mx-auto mb-4"></div>
            <h3 class="text-lg font-semibold text-gray-900 mb-2">Chargement du gabarit</h3>
            <p class="text-gray-600">Récupération des données en cours...</p>
        </div>

        <!-- Statut d'erreur -->
        <div id="errorState" class="hidden bg-white rounded-xl shadow-sm border border-gray-200 p-8 text-center">
            <div class="w-16 h-16 mx-auto bg-red-100 rounded-full flex items-center justify-center mb-4">
                <i class="fas fa-exclamation-triangle text-red-600 text-2xl"></i>
            </div>
            <h3 class="text-lg font-semibold text-gray-900 mb-2">Gabarit introuvable</h3>
            <p class="text-gray-600 mb-6">Le gabarit demandé n'existe pas ou a été supprimé.</p>
            <a href="index.php" class="inline-flex items-center px-6 py-3 bg-blue-600 hover:bg-blue-700 text-white rounded-lg transition-colors">
                <i class="fas fa-arrow-left mr-2"></i>
                Retour à la liste
            </a>
        </div>

        <!-- Contenu principal -->
        <div id="mainContent" class="hidden space-y-8">
            <!-- Informations sur les modifications -->
            <div class="bg-orange-50 border border-orange-200 rounded-xl p-6">
                <div class="flex items-start">
                    <i class="fas fa-info-circle text-orange-600 mt-0.5 mr-3"></i>
                    <div class="text-sm">
                        <p class="font-medium text-orange-900 mb-2">Mode modification</p>
                        <div class="text-orange-800 space-y-1">
                            <p>• Les modifications seront sauvegardées automatiquement en brouillon</p>
                            <p>• Utilisez le bouton "Voir les modifications" pour comparer avec la version originale</p>
                            <p>• Cliquez sur "Enregistrer" pour valider définitivement vos changements</p>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Métadonnées du gabarit -->
            <div class="bg-white rounded-xl shadow-sm border border-gray-200 p-6">
                <h3 class="text-lg font-semibold text-gray-900 mb-4 flex items-center">
                    <i class="fas fa-info text-blue-600 mr-2"></i>
                    Informations sur le gabarit
                </h3>
                <div class="grid grid-cols-1 md:grid-cols-3 gap-6 text-sm">
                    <div>
                        <span class="text-gray-500">Créé le :</span>
                        <p id="createdDate" class="font-medium text-gray-900">-</p>
                    </div>
                    <div>
                        <span class="text-gray-500">Créé par :</span>
                        <p id="createdBy" class="font-medium text-gray-900">-</p>
                    </div>
                    <div>
                        <span class="text-gray-500">Dernière modification :</span>
                        <p id="lastModified" class="font-medium text-gray-900">-</p>
                    </div>
                </div>
            </div>

            <!-- Formulaire principal -->
            <form id="editGabaritForm" class="space-y-8">
                <?php include 'partials/_form.php'; ?>

                <!-- Actions du formulaire -->
                <div class="bg-white rounded-xl shadow-sm border border-gray-200 p-6">
                    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
                        <!-- Informations sur les modifications -->
                        <div class="flex items-center text-sm text-gray-600">
                            <i class="fas fa-clock text-orange-500 mr-2"></i>
                            <span id="unsavedChanges" class="hidden text-orange-600 font-medium">Modifications non sauvegardées</span>
                            <span id="allSaved" class="text-green-600 font-medium">Toutes les modifications sont sauvegardées</span>
                        </div>

                        <!-- Boutons d'action -->
                        <div class="flex items-center space-x-3">
                            <button type="button" id="resetBtn" class="inline-flex items-center px-6 py-3 border border-gray-300 text-gray-700 hover:bg-gray-50 rounded-lg transition-all duration-200 font-medium">
                                <i class="fas fa-undo mr-2"></i>
                                Annuler les modifications
                            </button>
                            <button type="submit" id="submitBtn" class="inline-flex items-center px-8 py-3 bg-orange-600 hover:bg-orange-700 text-white rounded-lg transition-all duration-200 font-medium shadow-sm hover:shadow-md">
                                <i class="fas fa-save mr-2"></i>
                                <span id="submitBtnText">Enregistrer les modifications</span>
                            </button>
                        </div>
                    </div>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Modal de comparaison des modifications -->
<div id="compareModal" class="hidden fixed inset-0 bg-gray-600 bg-opacity-50 overflow-y-auto h-full w-full z-50">
    <div class="relative top-4 mx-auto p-5 border w-11/12 max-w-6xl shadow-lg rounded-xl bg-white mb-4">
        <div class="flex items-center justify-between p-4 border-b border-gray-200">
            <h3 class="text-xl font-semibold text-gray-900">
                <i class="fas fa-code-compare text-purple-600 mr-2"></i>
                Comparaison des modifications
            </h3>
            <button id="closeCompare" class="text-gray-400 hover:text-gray-600 transition-colors">
                <i class="fas fa-times text-xl"></i>
            </button>
        </div>
        <div id="compareContent" class="p-6">
            <!-- Le contenu de comparaison sera inséré ici -->
        </div>
    </div>
</div>

<!-- Modal d'aperçu -->
<div id="previewModal" class="hidden fixed inset-0 bg-gray-600 bg-opacity-50 overflow-y-auto h-full w-full z-50">
    <div class="relative top-4 mx-auto p-5 border w-11/12 max-w-4xl shadow-lg rounded-xl bg-white mb-4">
        <div class="flex items-center justify-between p-4 border-b border-gray-200">
            <h3 class="text-xl font-semibold text-gray-900">
                <i class="fas fa-eye text-blue-600 mr-2"></i>
                Aperçu du gabarit modifié
            </h3>
            <button id="closePreview" class="text-gray-400 hover:text-gray-600 transition-colors">
                <i class="fas fa-times text-xl"></i>
            </button>
        </div>
        <div id="previewContent" class="p-6">
            <!-- Le contenu de l'aperçu sera inséré ici -->
        </div>
    </div>
</div>

<!-- Modal de succès -->
<div id="successModal" class="hidden fixed inset-0 bg-gray-600 bg-opacity-50 overflow-y-auto h-full w-full z-50">
    <div class="relative top-20 mx-auto p-5 border w-96 shadow-lg rounded-xl bg-white">
        <div class="text-center">
            <div class="mx-auto flex items-center justify-center h-16 w-16 rounded-full bg-green-100 mb-4">
                <i class="fas fa-check text-green-600 text-2xl"></i>
            </div>
            <h3 class="text-lg font-semibold text-gray-900 mb-2">Modifications enregistrées !</h3>
            <p class="text-gray-600 mb-6">Les modifications du gabarit ont été sauvegardées avec succès.</p>
            <div class="flex space-x-3 justify-center">
                <a href="index.php" class="px-6 py-2 border border-gray-300 rounded-lg text-gray-700 hover:bg-gray-50 transition-colors">
                    Retour à la liste
                </a>
                <button id="continueEditing" class="px-6 py-2 bg-orange-600 hover:bg-orange-700 text-white rounded-lg transition-colors">
                    Continuer la modification
                </button>
            </div>
        </div>
    </div>
</div>

<script src="https://code.jquery.com/jquery-3.6.4.min.js"></script>
<script src="https://code.jquery.com/ui/1.13.2/jquery-ui.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<script src="<?php echo $baseUrl; ?>assets/js/types_ouvrages_autocomplete.js"></script>
<script src="<?php echo $baseUrl; ?>assets/js/products_autocomplete.js"></script>
<script src="<?php echo $baseUrl; ?>assets/js/gabarit-form.js"></script>

<script>
    $(function() {
        const gabaritId = <?php echo intval($id); ?>;
        console.log('Gabarit ID:', gabaritId);
        if (!gabaritId) {
            $('#loadingState').hide();
            $('#errorState').show();
            $('#errorState p').text("Identifiant du gabarit invalide.");
            return;
        }
        let originalData = null;
        let currentData = null;
        let isSubmitting = false;
        let hasUnsavedChanges = false;

        // Fonction pour afficher l'état de chargement
        function showLoading() {
            $('#loadingState').show();
            $('#errorState').hide();
            $('#mainContent').hide();
        }

        // Fonction pour afficher l'état d'erreur
        function showError() {
            $('#loadingState').hide();
            $('#errorState').show();
            $('#mainContent').hide();
        }

        // Fonction pour afficher le contenu principal
        function showContent() {
            $('#loadingState').hide();
            $('#errorState').hide();
            $('#mainContent').show();
        }

        // Fonction pour marquer les modifications non sauvegardées
        function markUnsavedChanges() {
            hasUnsavedChanges = true;
            $('#unsavedChanges').removeClass('hidden');
            $('#allSaved').addClass('hidden');
        }

        // Fonction pour marquer tout comme sauvegardé
        function markAllSaved() {
            hasUnsavedChanges = false;
            $('#unsavedChanges').addClass('hidden');
            $('#allSaved').removeClass('hidden');
        }

        // Fonction pour collecter les données actuelles du formulaire
        function collectFormData() {
            const produits = [];
            $('#produitTableBody tr').each(function() {
                const product_id = $(this).find('.produit-id').val();
                const designation = $(this).find('.produit-autocomplete').val();
                const quantite = $(this).find('.quantite-produit').val();
                const unite = $(this).find('.unite-produit').text();
                const prix = $(this).find('.prix-moyen-produit').val();

                if (product_id) {
                    produits.push({
                        product_id: product_id,
                        designation: designation,
                        quantite_defaut: quantite,
                        unite: unite,
                        prix_moyen: prix
                    });
                }
            });

            return {
                nom: $('#nom').val(),
                type_ouvrage: $('#type_ouvrage').val(),
                specifications: $('#specifications').val(),
                dimensions: $('#dimensions').val(),
                description: $('#description').val(),
                produits: produits
            };
        }

        // Fonction pour générer la comparaison
        function generateComparison() {
            const current = collectFormData();

            let compareHtml = '<div class="grid grid-cols-1 lg:grid-cols-2 gap-8">';

            // Colonne originale
            compareHtml += `
            <div>
                <h4 class="text-lg font-semibold text-gray-900 mb-4 flex items-center">
                    <i class="fas fa-file text-gray-600 mr-2"></i>
                    Version originale
                </h4>
                <div class="bg-gray-50 rounded-lg p-4 space-y-4">
        `;

            compareHtml += `<div><strong>Nom :</strong> ${originalData.nom || '-'}</div>`;
            compareHtml += `<div><strong>Type d'ouvrage :</strong> ${originalData.type_ouvrage || '-'}</div>`;
            compareHtml += `<div><strong>Spécifications :</strong> ${originalData.specifications || '-'}</div>`;
            compareHtml += `<div><strong>Dimensions :</strong> ${originalData.dimensions || '-'}</div>`;
            compareHtml += `<div><strong>Description :</strong> ${originalData.description || '-'}</div>`;
            compareHtml += `<div><strong>Produits :</strong> ${originalData.produits ? originalData.produits.length : 0}</div>`;

            compareHtml += '</div></div>';

            // Colonne modifiée
            compareHtml += `
            <div>
                <h4 class="text-lg font-semibold text-gray-900 mb-4 flex items-center">
                    <i class="fas fa-edit text-orange-600 mr-2"></i>
                    Version modifiée
                </h4>
                <div class="bg-orange-50 rounded-lg p-4 space-y-4">
        `;

            // Comparer chaque champ
            const isNomChanged = current.nom !== originalData.nom;
            compareHtml += `<div class="${isNomChanged ? 'font-bold text-orange-800' : ''}"><strong>Nom :</strong> ${current.nom || '-'}</div>`;

            const isTypeChanged = current.type_ouvrage !== originalData.type_ouvrage;
            compareHtml += `<div class="${isTypeChanged ? 'font-bold text-orange-800' : ''}"><strong>Type d'ouvrage :</strong> ${current.type_ouvrage || '-'}</div>`;

            const isSpecChanged = current.specifications !== originalData.specifications;
            compareHtml += `<div class="${isSpecChanged ? 'font-bold text-orange-800' : ''}"><strong>Spécifications :</strong> ${current.specifications || '-'}</div>`;

            const isDimChanged = current.dimensions !== originalData.dimensions;
            compareHtml += `<div class="${isDimChanged ? 'font-bold text-orange-800' : ''}"><strong>Dimensions :</strong> ${current.dimensions || '-'}</div>`;

            const isDescChanged = current.description !== originalData.description;
            compareHtml += `<div class="${isDescChanged ? 'font-bold text-orange-800' : ''}"><strong>Description :</strong> ${current.description || '-'}</div>`;

            const isProduitsChanged = current.produits.length !== (originalData.produits ? originalData.produits.length : 0);
            compareHtml += `<div class="${isProduitsChanged ? 'font-bold text-orange-800' : ''}"><strong>Produits :</strong> ${current.produits.length}</div>`;

            compareHtml += '</div></div></div>';

            // Résumé des modifications
            const changes = [];
            if (isNomChanged) changes.push('Nom');
            if (isTypeChanged) changes.push('Type d\'ouvrage');
            if (isSpecChanged) changes.push('Spécifications');
            if (isDimChanged) changes.push('Dimensions');
            if (isDescChanged) changes.push('Description');
            if (isProduitsChanged) changes.push('Produits');

            if (changes.length > 0) {
                compareHtml += `
                <div class="mt-6 p-4 bg-yellow-50 border border-yellow-200 rounded-lg">
                    <h5 class="font-semibold text-yellow-800 mb-2">Modifications détectées :</h5>
                    <p class="text-yellow-700">${changes.join(', ')}</p>
                </div>
            `;
            } else {
                compareHtml += `
                <div class="mt-6 p-4 bg-green-50 border border-green-200 rounded-lg">
                    <p class="text-green-700 font-medium">Aucune modification détectée</p>
                </div>
            `;
            }

            return compareHtml;
        }

        // Fonction pour générer l'aperçu (réutilise la logique de create.php)
        function generatePreview() {
            const current = collectFormData();

            let previewHtml = `
            <div class="space-y-6">
                <div class="border-b border-gray-200 pb-4">
                    <h2 class="text-2xl font-bold text-gray-900">${current.nom || 'Nom du gabarit'}</h2>
                    ${current.type_ouvrage ? `<p class="text-gray-600 mt-1"><strong>Type d'ouvrage :</strong> ${current.type_ouvrage}</p>` : ''}
                </div>
                
                ${current.description ? `
                <div>
                    <h3 class="text-lg font-semibold text-gray-900 mb-2">Description</h3>
                    <p class="text-gray-700">${current.description}</p>
                </div>
                ` : ''}
                
                ${current.specifications || current.dimensions ? `
                <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                    ${current.specifications ? `
                    <div>
                        <h3 class="text-lg font-semibold text-gray-900 mb-2">Spécifications</h3>
                        <p class="text-gray-700 whitespace-pre-line">${current.specifications}</p>
                    </div>
                    ` : ''}
                    
                    ${current.dimensions ? `
                    <div>
                        <h3 class="text-lg font-semibold text-gray-900 mb-2">Dimensions</h3>
                        <p class="text-gray-700 whitespace-pre-line">${current.dimensions}</p>
                    </div>
                    ` : ''}
                </div>
                ` : ''}
        `;

            // Tableau des produits
            if (current.produits.length > 0) {
                previewHtml += `
                <div>
                    <h3 class="text-lg font-semibold text-gray-900 mb-4">Produits (${current.produits.length})</h3>
                    <div class="overflow-x-auto">
                        <table class="min-w-full divide-y divide-gray-200 border border-gray-200 rounded-lg">
                            <thead class="bg-gray-50">
                                <tr>
                                    <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">Désignation</th>
                                    <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">Quantité</th>
                                    <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">Unité</th>
                                    <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">Prix moyen</th>
                                    <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">Total</th>
                                </tr>
                            </thead>
                            <tbody class="bg-white divide-y divide-gray-200">
            `;

                let totalGeneral = 0;
                current.produits.forEach(p => {
                    const total = p.quantite_defaut * p.prix_moyen;
                    totalGeneral += total;
                    previewHtml += `
                    <tr>
                        <td class="px-4 py-3 text-sm text-gray-900">${p.designation}</td>
                        <td class="px-4 py-3 text-sm text-gray-900">${p.quantite_defaut}</td>
                        <td class="px-4 py-3 text-sm text-gray-500">${p.unite}</td>
                        <td class="px-4 py-3 text-sm text-gray-900">${GabaritForm.formatPrice(p.prix_moyen)}</td>
                        <td class="px-4 py-3 text-sm font-semibold text-gray-900">${GabaritForm.formatPrice(total)}</td>
                    </tr>
                `;
                });

                previewHtml += `
                            </tbody>
                            <tfoot class="bg-gray-50">
                                <tr>
                                    <td colspan="4" class="px-4 py-3 text-right text-sm font-semibold text-gray-900">Total général :</td>
                                    <td class="px-4 py-3 text-sm font-bold text-blue-600">${GabaritForm.formatPrice(totalGeneral)}</td>
                                </tr>
                            </tfoot>
                        </table>
                    </div>
                </div>
            `;
            } else {
                previewHtml += `
                <div class="text-center py-8 text-gray-500">
                    <i class="fas fa-box text-4xl mb-2"></i>
                    <p>Aucun produit ajouté</p>
                </div>
            `;
            }

            previewHtml += '</div>';
            return previewHtml;
        }

        // Charger les données du gabarit
        function loadGabarit() {
            showLoading();

            $.get('<?php echo $baseUrl; ?>controller/gabarit_controller.php', {
                action: 'get',
                id: gabaritId
            }, function(res) {
                if (res.success) {
                    originalData = res.gabarit;

                    // Remplir les informations meta
                    $('#gabaritNameBreadcrumb').text(originalData.nom);
                    $('#createdDate').text(originalData.created_at ? new Date(originalData.created_at).toLocaleDateString('fr-FR') : '-');
                    $('#createdBy').text(originalData.created_by_name || 'Inconnu');
                    $('#lastModified').text(originalData.updated_at ? new Date(originalData.updated_at).toLocaleDateString('fr-FR') : '-');

                    // Remplir le formulaire
                    $('#nom').val(originalData.nom);
                    $('#type_ouvrage').val(originalData.type_ouvrage);
                    $('#type_ouvrage_autocomplete').val(originalData.type_ouvrage);
                    $('#specifications').val(originalData.specifications);
                    $('#dimensions').val(originalData.dimensions);
                    $('#description').val(originalData.description);

                    // Remplir les produits
                    const tbody = $('#produitTableBody');
                    tbody.empty();

                    if (res.produits && res.produits.length) {
                        originalData.produits = res.produits;
                        res.produits.forEach(p => {
                            GabaritForm.addProductRow();
                            const row = $('#produitTableBody tr').last();
                            row.find('.produit-autocomplete').val(p.designation);
                            row.find('.produit-id').val(p.product_id);
                            row.find('.quantite-produit').val(p.quantite_defaut);
                            row.find('.prix-moyen-produit').val(p.prix_moyen);
                            row.find('.unite-produit').text(p.unite);
                        });
                    } else {
                        originalData.produits = [];
                        GabaritForm.addProductRow();
                    }

                    GabaritForm.updateTotals();
                    markAllSaved();
                    showContent();

                } else {
                    showError();
                }
            }, 'json').fail(function(xhr) {
                if (xhr.status === 401) {
                    window.location.href = '../login.php';
                } else {
                    showError();
                }
            });
        }

        // Event listeners pour détecter les modifications
        $('#nom, #specifications, #dimensions, #description').on('input change', function() {
            markUnsavedChanges();
        });

        $('#type_ouvrage_autocomplete').on('input change', function() {
            $('#type_ouvrage').val($(this).val());
            markUnsavedChanges();
        });

        $(document).on('input change', '.produit-autocomplete, .produit-id, .quantite-produit, .prix-moyen-produit', function() {
            markUnsavedChanges();
        });

        // Comparaison des modifications
        $('#compareChangesBtn').on('click', function() {
            const compareContent = generateComparison();
            $('#compareContent').html(compareContent);
            $('#compareModal').removeClass('hidden');
        });

        $('#closeCompare').on('click', function() {
            $('#compareModal').addClass('hidden');
        });

        // Aperçu
        $('#previewBtn').on('click', function() {
            const previewContent = generatePreview();
            $('#previewContent').html(previewContent);
            $('#previewModal').removeClass('hidden');
        });

        $('#closePreview').on('click', function() {
            $('#previewModal').addClass('hidden');
        });

        // Réinitialiser les modifications
        $('#resetBtn').on('click', function() {
            if (hasUnsavedChanges) {
                Swal.fire({
                    icon: 'warning',
                    title: 'Annuler les modifications ?',
                    text: 'Toutes les modifications non sauvegardées seront perdues.',
                    showCancelButton: true,
                    confirmButtonText: 'Oui, annuler',
                    cancelButtonText: 'Non, continuer',
                    confirmButtonColor: '#dc2626'
                }).then((result) => {
                    if (result.isConfirmed) {
                        location.reload();
                    }
                });
            } else {
                Swal.fire({
                    icon: 'info',
                    title: 'Aucune modification',
                    text: 'Il n\'y a aucune modification à annuler.',
                    timer: 2000,
                    showConfirmButton: false
                });
            }
        });

        // Soumission du formulaire
        $('#editGabaritForm').on('submit', function(e) {
            e.preventDefault();

            if (isSubmitting) return;

            // Validation
            if (!GabaritForm.validateForm()) {
                Swal.fire({
                    icon: 'warning',
                    title: 'Formulaire incomplet',
                    text: 'Veuillez corriger les erreurs avant de continuer.',
                    confirmButtonColor: '#3b82f6'
                });
                return;
            }

            isSubmitting = true;
            const submitBtn = $('#submitBtn');
            const originalText = submitBtn.find('span').text();

            // UI feedback
            submitBtn.prop('disabled', true);
            submitBtn.find('i').removeClass('fa-save').addClass('fa-spinner fa-spin');
            submitBtn.find('span').text('Enregistrement...');

            // Collecter les données des produits
            const produits = [];
            $('#produitTableBody tr').each(function() {
                const product_id = $(this).find('.produit-id').val();
                const quantite = $(this).find('.quantite-produit').val();
                const prix = $(this).find('.prix-moyen-produit').val();
                if (product_id) {
                    produits.push({
                        product_id: product_id,
                        quantite_defaut: quantite,
                        prix_moyen: prix
                    });
                }
            });

            const payload = {
                id: gabaritId,
                nom: $('#nom').val(),
                type_ouvrage: $('#type_ouvrage').val(),
                specifications: $('#specifications').val(),
                dimensions: $('#dimensions').val(),
                description: $('#description').val(),
                produits: produits
            };

            $.ajax({
                url: '<?php echo $baseUrl; ?>controller/gabarit_controller.php?action=update',
                method: 'POST',
                data: JSON.stringify(payload),
                contentType: 'application/json',
                success: function(res) {
                    if (res.success) {
                        markAllSaved();
                        $('#successModal').removeClass('hidden');
                    } else {
                        Swal.fire({
                            icon: 'error',
                            title: 'Erreur',
                            text: res.message || 'Une erreur est survenue lors de la modification.',
                            confirmButtonColor: '#3b82f6'
                        });
                    }
                },
                error: function() {
                    Swal.fire({
                        icon: 'error',
                        title: 'Erreur réseau',
                        text: 'Impossible de communiquer avec le serveur.',
                        confirmButtonColor: '#3b82f6'
                    });
                },
                complete: function() {
                    isSubmitting = false;
                    submitBtn.prop('disabled', false);
                    submitBtn.find('i').removeClass('fa-spinner fa-spin').addClass('fa-save');
                    submitBtn.find('span').text(originalText);
                }
            });
        });

        // Continuer la modification
        $('#continueEditing').on('click', function() {
            $('#successModal').addClass('hidden');
            loadGabarit(); // Recharger les données fraîches
        });

        // Fermer les modaux en cliquant à l'extérieur
        $('#compareModal, #previewModal, #successModal').on('click', function(e) {
            if (e.target === this) {
                $(this).addClass('hidden');
            }
        });

        // Avertir avant de quitter si modifications non sauvegardées
        window.addEventListener('beforeunload', function(e) {
            if (hasUnsavedChanges) {
                e.preventDefault();
                e.returnValue = 'Vous avez des modifications non sauvegardées. Êtes-vous sûr de vouloir quitter ?';
            }
        });

        // Initialisation
        loadGabarit();
    });
</script>

<?php include '../includes/footer.php'; ?>