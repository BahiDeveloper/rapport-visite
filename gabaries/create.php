<?php
session_start();
require_once '../config/config.php';

$pageTitle = 'Créer un gabarit - DYM Rapport';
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
                <span class="text-gray-900 font-medium">Nouveau gabarit</span>
            </nav>

            <!-- Titre et description -->
            <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
                <div>
                    <h1 class="text-3xl font-bold text-gray-900 flex items-center">
                        <i class="fas fa-plus-circle text-blue-600 mr-3"></i>
                        Créer un gabarit
                    </h1>
                    <p class="mt-2 text-gray-600">Définissez un nouveau modèle de projet avec ses produits et spécifications</p>
                </div>

                <!-- Actions rapides -->
                <div class="flex flex-wrap items-center space-x-3">
                    <button type="button" id="previewBtn" class="inline-flex items-center px-4 py-2 border border-gray-300 text-gray-700 hover:bg-gray-50 rounded-lg transition-colors text-sm font-medium">
                        <i class="fas fa-eye mr-2"></i>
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

    <!-- Contenu principal -->
    <div class="container mx-auto px-6 py-8">
        <!-- Indicateur de progression -->
        <div class="mb-8">
            <div class="bg-white rounded-xl shadow-sm border border-gray-200 p-6">
                <div class="flex items-center justify-between mb-4">
                    <h3 class="text-lg font-semibold text-gray-900">Progression</h3>
                    <span id="progressPercentage" class="text-sm font-medium text-blue-600">0%</span>
                </div>
                <div class="w-full bg-gray-200 rounded-full h-2">
                    <div id="progressBar" class="bg-blue-600 h-2 rounded-full transition-all duration-300" style="width: 0%"></div>
                </div>
                <div class="flex justify-between text-xs text-gray-500 mt-2">
                    <span>Informations</span>
                    <span>Produits</span>
                    <span>Finalisation</span>
                </div>
            </div>
        </div>

        <!-- Formulaire principal -->
        <form id="createGabaritForm" class="space-y-8">
            <?php include 'partials/_form.php'; ?>

            <!-- Actions du formulaire -->
            <div class="bg-white rounded-xl shadow-sm border border-gray-200 p-6">
                <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
                    <!-- Informations d'aide -->
                    <div class="flex items-center text-sm text-gray-600">
                        <i class="fas fa-info-circle text-blue-500 mr-2"></i>
                        <span>Tous les champs marqués d'un <span class="text-red-500">*</span> sont obligatoires</span>
                    </div>

                    <!-- Boutons d'action -->
                    <div class="flex flex-wrap items-center space-x-3">
                        <!-- <button type="button" id="saveDraftBtn" class="inline-flex items-center px-6 py-3 border border-gray-300 text-gray-700 hover:bg-gray-50 rounded-lg transition-all duration-200 font-medium">
                            <i class="fas fa-save mr-2"></i>
                            Sauvegarder brouillon
                        </button> -->
                        <button type="submit" id="submitBtn" class="inline-flex items-center px-8 py-3 bg-blue-600 hover:bg-blue-700 text-white rounded-lg transition-all duration-200 font-medium shadow-sm hover:shadow-md">
                            <i class="fas fa-check mr-2"></i>
                            <span id="submitBtnText">Créer le gabarit</span>
                        </button>
                    </div>
                </div>
            </div>
        </form>
    </div>
</div>

<!-- Modal d'aperçu -->
<div id="previewModal" class="hidden fixed inset-0 bg-gray-600 bg-opacity-50 overflow-y-auto h-full w-full z-50">
    <div class="relative top-4 mx-auto p-5 border w-11/12 max-w-4xl shadow-lg rounded-xl bg-white mb-4">
        <div class="flex items-center justify-between p-4 border-b border-gray-200">
            <h3 class="text-xl font-semibold text-gray-900">
                <i class="fas fa-eye text-blue-600 mr-2"></i>
                Aperçu du gabarit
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
            <h3 class="text-lg font-semibold text-gray-900 mb-2">Gabarit créé avec succès !</h3>
            <p class="text-gray-600 mb-6">Votre nouveau gabarit a été enregistré et est maintenant disponible.</p>
            <div class="flex space-x-3 justify-center">
                <a href="index.php" class="px-6 py-2 border border-gray-300 rounded-lg text-gray-700 hover:bg-gray-50 transition-colors">
                    Retour à la liste
                </a>
                <button id="createAnother" class="px-6 py-2 bg-blue-600 hover:bg-blue-700 text-white rounded-lg transition-colors">
                    Créer un autre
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
        let isSubmitting = false;

        // Fonction pour calculer et mettre à jour la progression
        function updateProgress() {
            let progress = 0;

            // Nom (25%)
            if ($('#nom').val().trim()) progress += 25;

            // Type d'ouvrage (25%)
            if ($('#type_ouvrage').val()) progress += 25;

            // Au moins un produit (25%)
            const hasProducts = $('#produitTableBody tr').toArray().some(row =>
                $(row).find('.produit-id').val()
            );
            if (hasProducts) progress += 25;

            // Description ou spécifications (25%)
            if ($('#description').val().trim() || $('#specifications').val().trim()) progress += 25;

            $('#progressBar').css('width', progress + '%');
            $('#progressPercentage').text(progress + '%');

            // Changer la couleur selon la progression
            const progressBar = $('#progressBar');
            if (progress < 25) {
                progressBar.removeClass('bg-yellow-500 bg-green-500').addClass('bg-red-500');
            } else if (progress < 75) {
                progressBar.removeClass('bg-red-500 bg-green-500').addClass('bg-yellow-500');
            } else {
                progressBar.removeClass('bg-red-500 bg-yellow-500').addClass('bg-green-500');
            }
        }

        // Synchroniser le champ visible avec la valeur soumise
        $('#type_ouvrage_autocomplete').on('input change', function() {
            $('#type_ouvrage').val($(this).val());
            updateProgress();
        });

        // Générer l'aperçu
        function generatePreview() {
            const nom = $('#nom').val().trim();
            const typeOuvrage = $('#type_ouvrage_autocomplete').val();
            const specifications = $('#specifications').val().trim();
            const dimensions = $('#dimensions').val().trim();
            const description = $('#description').val().trim();

            let previewHtml = `
            <div class="space-y-6">
                <div class="border-b border-gray-200 pb-4">
                    <h2 class="text-2xl font-bold text-gray-900">${nom || 'Nom du gabarit'}</h2>
                    ${typeOuvrage ? `<p class="text-gray-600 mt-1"><strong>Type d'ouvrage :</strong> ${typeOuvrage}</p>` : ''}
                </div>
                
                ${description ? `
                <div>
                    <h3 class="text-lg font-semibold text-gray-900 mb-2">Description</h3>
                    <p class="text-gray-700">${description}</p>
                </div>
                ` : ''}
                
                ${specifications || dimensions ? `
                <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                    ${specifications ? `
                    <div>
                        <h3 class="text-lg font-semibold text-gray-900 mb-2">Spécifications</h3>
                        <p class="text-gray-700 whitespace-pre-line">${specifications}</p>
                    </div>
                    ` : ''}
                    
                    ${dimensions ? `
                    <div>
                        <h3 class="text-lg font-semibold text-gray-900 mb-2">Dimensions</h3>
                        <p class="text-gray-700 whitespace-pre-line">${dimensions}</p>
                    </div>
                    ` : ''}
                </div>
                ` : ''}
        `;

            // Ajouter le tableau des produits
            const produits = [];
            $('#produitTableBody tr').each(function() {
                const productId = $(this).find('.produit-id').val();
                const designation = $(this).find('.produit-autocomplete').val();
                const quantite = $(this).find('.quantite-produit').val();
                const unite = $(this).find('.unite-produit').text();
                const prix = $(this).find('.prix-moyen-produit').val();

                if (productId && designation) {
                    produits.push({
                        designation,
                        quantite,
                        unite,
                        prix: parseFloat(prix) || 0
                    });
                }
            });

            if (produits.length > 0) {
                previewHtml += `
                <div>
                    <h3 class="text-lg font-semibold text-gray-900 mb-4">Produits (${produits.length})</h3>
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
                produits.forEach(p => {
                    const total = p.quantite * p.prix;
                    totalGeneral += total;
                    previewHtml += `
                    <tr>
                        <td class="px-4 py-3 text-sm text-gray-900">${p.designation}</td>
                        <td class="px-4 py-3 text-sm text-gray-900">${p.quantite}</td>
                        <td class="px-4 py-3 text-sm text-gray-500">${p.unite}</td>
                        <td class="px-4 py-3 text-sm text-gray-900">${GabaritForm.formatPrice(p.prix)}</td>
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

        // Event listeners pour la progression
        $('#nom, #type_ouvrage, #description, #specifications').on('input change', updateProgress);
        $(document).on('input change', '.produit-id', updateProgress);

        // Aperçu
        $('#previewBtn').on('click', function() {
            const previewContent = generatePreview();
            $('#previewContent').html(previewContent);
            $('#previewModal').removeClass('hidden');
        });

        $('#closePreview').on('click', function() {
            $('#previewModal').addClass('hidden');
        });

        // Fermer les modaux en cliquant à l'extérieur
        $('#previewModal, #successModal').on('click', function(e) {
            if (e.target === this) {
                $(this).addClass('hidden');
            }
        });

        // Sauvegarde brouillon (localStorage pour démo)
        $('#saveDraftBtn').on('click', function() {
            const draftData = {
                nom: $('#nom').val(),
                type_ouvrage: $('#type_ouvrage').val(),
                specifications: $('#specifications').val(),
                dimensions: $('#dimensions').val(),
                description: $('#description').val(),
                timestamp: new Date().toISOString()
            };

            // En production, vous enverriez ceci au serveur
            localStorage.setItem('gabarit_draft', JSON.stringify(draftData));

            Swal.fire({
                icon: 'success',
                title: 'Brouillon sauvegardé',
                text: 'Vos modifications ont été sauvegardées localement.',
                timer: 2000,
                showConfirmButton: false
            });
        });

        // Soumission du formulaire
        $('#createGabaritForm').on('submit', function(e) {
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
            submitBtn.find('i').removeClass('fa-check').addClass('fa-spinner fa-spin');
            submitBtn.find('span').text('Création en cours...');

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
                nom: $('#nom').val(),
                type_ouvrage: $('#type_ouvrage').val(),
                specifications: $('#specifications').val(),
                dimensions: $('#dimensions').val(),
                description: $('#description').val(),
                produits: produits
            };

            $.ajax({
                url: '../controller/gabarit_controller.php?action=create',
                method: 'POST',
                data: JSON.stringify(payload),
                contentType: 'application/json',
                dataType: 'json',
                success: function(res) {
                    if (res.success) {
                        // Supprimer le brouillon
                        localStorage.removeItem('gabarit_draft');

                        // Afficher le modal de succès
                        $('#successModal').removeClass('hidden');
                    } else {
                        Swal.fire({
                            icon: 'error',
                            title: 'Erreur',
                            text: res.message || 'Une erreur est survenue lors de la création.',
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
                    submitBtn.find('i').removeClass('fa-spinner fa-spin').addClass('fa-check');
                    submitBtn.find('span').text(originalText);
                }
            });
        });

        // Créer un autre gabarit
        $('#createAnother').on('click', function() {
            window.location.reload();
        });

        // Restaurer un brouillon au chargement
        $(document).ready(function() {
            const draft = localStorage.getItem('gabarit_draft');
            if (draft) {
                try {
                    const draftData = JSON.parse(draft);
                    const draftDate = new Date(draftData.timestamp).toLocaleString('fr-FR');

                    Swal.fire({
                        icon: 'question',
                        title: 'Brouillon trouvé',
                        text: `Un brouillon a été trouvé (${draftDate}). Voulez-vous le restaurer ?`,
                        showCancelButton: true,
                        confirmButtonText: 'Restaurer',
                        cancelButtonText: 'Ignorer',
                        confirmButtonColor: '#3b82f6'
                    }).then((result) => {
                        if (result.isConfirmed) {
                            $('#nom').val(draftData.nom || '');
                            $('#type_ouvrage').val(draftData.type_ouvrage || '');
                            $('#type_ouvrage_autocomplete').val(draftData.type_ouvrage || '');
                            $('#specifications').val(draftData.specifications || '');
                            $('#dimensions').val(draftData.dimensions || '');
                            $('#description').val(draftData.description || '');
                            updateProgress();
                        }
                    });
                } catch (e) {
                    localStorage.removeItem('gabarit_draft');
                }
            }

            // Initialiser la progression
            updateProgress();
        });
    });
</script>

<?php include '../includes/footer.php'; ?>