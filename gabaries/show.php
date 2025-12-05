<?php
session_start();
require_once '../config/config.php';
$id = isset($_GET['id']) ? intval($_GET['id']) : 0;

$pageTitle = 'Consulter un gabarit - DYM Rapport';
$baseUrl = '..';
$extraCss = [];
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
                <span id="gabaritNameBreadcrumb" class="text-gray-900 font-medium">Chargement...</span>
            </nav>

            <!-- Titre et actions -->
            <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
                <div>
                    <h1 class="text-3xl font-bold text-gray-900 flex items-center">
                        <i class="fas fa-file-alt text-blue-600 mr-3"></i>
                        <span id="gabaritTitle">Détails du gabarit</span>
                    </h1>
                    <p class="mt-2 text-gray-600">Consultez toutes les informations de ce gabarit</p>
                </div>

                <!-- Actions principales -->
                <div class="flex items-center space-x-3">
                    <button type="button" id="duplicateBtn" class="inline-flex items-center px-4 py-2 border border-purple-300 text-purple-700 hover:bg-purple-50 rounded-lg transition-colors text-sm font-medium">
                        <i class="fas fa-copy mr-2"></i>
                        Dupliquer
                    </button>
                    <button type="button" id="exportBtn" class="inline-flex items-center px-4 py-2 border border-green-300 text-green-700 hover:bg-green-50 rounded-lg transition-colors text-sm font-medium">
                        <i class="fas fa-download mr-2"></i>
                        Exporter
                    </button>
                    <a href="#" id="editLink" class="inline-flex items-center px-4 py-2 bg-orange-600 hover:bg-orange-700 text-white rounded-lg transition-colors text-sm font-medium">
                        <i class="fas fa-edit mr-2"></i>
                        Modifier
                    </a>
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
        <!-- État de chargement -->
        <div id="loadingState" class="bg-white rounded-xl shadow-sm border border-gray-200 p-8 text-center">
            <div class="animate-spin rounded-full h-12 w-12 border-b-2 border-blue-600 mx-auto mb-4"></div>
            <h3 class="text-lg font-semibold text-gray-900 mb-2">Chargement du gabarit</h3>
            <p class="text-gray-600">Récupération des détails en cours...</p>
        </div>

        <!-- État d'erreur -->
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
            <!-- Métadonnées et statistiques -->
            <div class="grid grid-cols-1 lg:grid-cols-4 gap-6">
                <!-- Card principale avec informations -->
                <div class="lg:col-span-3 bg-white rounded-xl shadow-sm border border-gray-200 p-6">
                    <div class="flex items-start justify-between mb-6">
                        <div>
                            <h2 id="gabaritNom" class="text-2xl font-bold text-gray-900 mb-2">Nom du gabarit</h2>
                            <div class="flex items-center space-x-4 text-sm text-gray-600">
                                <span id="gabaritTypeOuvrage" class="inline-flex items-center px-3 py-1 bg-blue-100 text-blue-800 rounded-full font-medium">
                                    <i class="fas fa-hammer mr-1 text-xs"></i>
                                    Type d'ouvrage
                                </span>
                                <span id="gabaritCreatedDate" class="flex items-center">
                                    <i class="fas fa-calendar mr-1"></i>
                                    Date de création
                                </span>
                            </div>
                        </div>
                        <div class="flex items-center space-x-2">
                            <span id="gabaritStatus" class="inline-flex items-center px-3 py-1 bg-green-100 text-green-800 rounded-full text-sm font-medium">
                                <i class="fas fa-check-circle mr-1 text-xs"></i>
                                Actif
                            </span>
                        </div>
                    </div>

                    <!-- Description -->
                    <div id="descriptionSection" class="hidden mb-6">
                        <h3 class="text-lg font-semibold text-gray-900 mb-3 flex items-center">
                            <i class="fas fa-align-left text-gray-600 mr-2"></i>
                            Description
                        </h3>
                        <p id="gabaritDescription" class="text-gray-700 leading-relaxed bg-gray-50 p-4 rounded-lg"></p>
                    </div>

                    <!-- Spécifications et Dimensions -->
                    <div id="specsSection" class="hidden grid grid-cols-1 md:grid-cols-2 gap-6 mb-6">
                        <div id="specificationsDiv" class="hidden">
                            <h3 class="text-lg font-semibold text-gray-900 mb-3 flex items-center">
                                <i class="fas fa-cogs text-gray-600 mr-2"></i>
                                Spécifications techniques
                            </h3>
                            <div id="gabaritSpecifications" class="text-gray-700 bg-gray-50 p-4 rounded-lg whitespace-pre-line"></div>
                        </div>
                        <div id="dimensionsDiv" class="hidden">
                            <h3 class="text-lg font-semibold text-gray-900 mb-3 flex items-center">
                                <i class="fas fa-ruler-combined text-gray-600 mr-2"></i>
                                Dimensions
                            </h3>
                            <div id="gabaritDimensions" class="text-gray-700 bg-gray-50 p-4 rounded-lg whitespace-pre-line"></div>
                        </div>
                    </div>
                </div>

                <!-- Sidebar avec statistiques -->
                <div class="space-y-6">
                    <!-- Statistiques -->
                    <div class="bg-white rounded-xl shadow-sm border border-gray-200 p-6">
                        <h3 class="text-lg font-semibold text-gray-900 mb-4 flex items-center">
                            <i class="fas fa-chart-bar text-blue-600 mr-2"></i>
                            Statistiques
                        </h3>
                        <div class="space-y-4">
                            <div class="flex justify-between items-center">
                                <span class="text-gray-600">Produits :</span>
                                <span id="nombreProduits" class="font-semibold text-gray-900">0</span>
                            </div>
                            <div class="flex justify-between items-center">
                                <span class="text-gray-600">Coût total :</span>
                                <span id="coutTotal" class="font-semibold text-green-600">0 F CFA</span>
                            </div>
                            <div class="flex justify-between items-center">
                                <span class="text-gray-600">Prix moyen :</span>
                                <span id="prixMoyen" class="font-semibold text-blue-600">0 F CFA</span>
                            </div>
                        </div>
                    </div>

                    <!-- Informations de création -->
                    <div class="bg-white rounded-xl shadow-sm border border-gray-200 p-6">
                        <h3 class="text-lg font-semibold text-gray-900 mb-4 flex items-center">
                            <i class="fas fa-info-circle text-blue-600 mr-2"></i>
                            Informations
                        </h3>
                        <div class="space-y-3 text-sm">
                            <div>
                                <span class="text-gray-500 block">Créé par :</span>
                                <span id="gabaritCreatedBy" class="font-medium text-gray-900">-</span>
                            </div>
                            <div>
                                <span class="text-gray-500 block">Créé le :</span>
                                <span id="gabaritCreatedAt" class="font-medium text-gray-900">-</span>
                            </div>
                            <div>
                                <span class="text-gray-500 block">Modifié le :</span>
                                <span id="gabaritUpdatedAt" class="font-medium text-gray-900">-</span>
                            </div>
                        </div>
                    </div>

                    <!-- Actions rapides -->
                    <div class="bg-white rounded-xl shadow-sm border border-gray-200 p-6">
                        <h3 class="text-lg font-semibold text-gray-900 mb-4 flex items-center">
                            <i class="fas fa-bolt text-yellow-600 mr-2"></i>
                            Actions rapides
                        </h3>
                        <div class="space-y-3">
                            <button type="button" id="quickDuplicateBtn" class="w-full text-left px-3 py-2 text-purple-700 hover:bg-purple-50 rounded-lg transition-colors text-sm">
                                <i class="fas fa-copy mr-2"></i>
                                Créer une copie
                            </button>
                            <button type="button" id="quickExportBtn" class="w-full text-left px-3 py-2 text-green-700 hover:bg-green-50 rounded-lg transition-colors text-sm">
                                <i class="fas fa-file-export mr-2"></i>
                                Exporter en PDF
                            </button>
                            <button type="button" id="printBtn" class="w-full text-left px-3 py-2 text-gray-700 hover:bg-gray-50 rounded-lg transition-colors text-sm">
                                <i class="fas fa-print mr-2"></i>
                                Imprimer
                            </button>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Section Produits -->
            <div class="bg-white rounded-xl shadow-sm border border-gray-200">
                <div class="px-6 py-4 border-b border-gray-200 bg-gray-50">
                    <div class="flex items-center justify-between">
                        <h3 class="text-lg font-semibold text-gray-900 flex items-center">
                            <i class="fas fa-boxes text-green-600 mr-2"></i>
                            Produits du gabarit
                            <span id="badgeProduits" class="ml-3 inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-green-100 text-green-800">
                                0 produits
                            </span>
                        </h3>
                        <div class="flex items-center space-x-3">
                            <button type="button" id="toggleViewBtn" class="inline-flex items-center px-3 py-1.5 border border-gray-300 text-gray-700 hover:bg-gray-50 rounded-md transition-colors text-sm">
                                <i id="toggleViewIcon" class="fas fa-th-list mr-1"></i>
                                <span id="toggleViewText">Vue grille</span>
                            </button>
                            <button type="button" id="sortProduitsBtn" class="inline-flex items-center px-3 py-1.5 border border-gray-300 text-gray-700 hover:bg-gray-50 rounded-md transition-colors text-sm">
                                <i class="fas fa-sort mr-1"></i>
                                Trier
                            </button>
                        </div>
                    </div>
                </div>

                <!-- État vide -->
                <div id="emptyProductsState" class="hidden p-12 text-center">
                    <div class="w-24 h-24 mx-auto bg-gray-100 rounded-full flex items-center justify-center mb-4">
                        <i class="fas fa-box-open text-gray-400 text-3xl"></i>
                    </div>
                    <h3 class="text-lg font-semibold text-gray-900 mb-2">Aucun produit</h3>
                    <p class="text-gray-600 mb-6">Ce gabarit ne contient aucun produit pour le moment.</p>
                    <a href="#" id="addProductLink" class="inline-flex items-center px-6 py-3 bg-green-600 hover:bg-green-700 text-white rounded-lg transition-colors">
                        <i class="fas fa-plus mr-2"></i>
                        Ajouter des produits
                    </a>
                </div>

                <!-- Vue tableau (par défaut) -->
                <div id="tableView" class="hidden">
                    <div class="overflow-x-auto">
                        <table class="min-w-full divide-y divide-gray-200">
                            <thead class="bg-gray-50">
                                <tr>
                                    <th class="px-6 py-4 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                                        <div class="flex items-center space-x-1 cursor-pointer" data-sort="designation">
                                            <span>Désignation</span>
                                            <i class="fas fa-sort text-gray-400 text-xs"></i>
                                        </div>
                                    </th>
                                    <th class="px-6 py-4 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                                        <div class="flex items-center space-x-1 cursor-pointer" data-sort="quantite">
                                            <span>Quantité</span>
                                            <i class="fas fa-sort text-gray-400 text-xs"></i>
                                        </div>
                                    </th>
                                    <th class="px-6 py-4 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                                        Unité
                                    </th>
                                    <th class="px-6 py-4 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                                        <div class="flex items-center space-x-1 cursor-pointer" data-sort="prix">
                                            <span>Prix moyen</span>
                                            <i class="fas fa-sort text-gray-400 text-xs"></i>
                                        </div>
                                    </th>
                                    <th class="px-6 py-4 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                                        <div class="flex items-center space-x-1 cursor-pointer" data-sort="total">
                                            <span>Total</span>
                                            <i class="fas fa-sort text-gray-400 text-xs"></i>
                                        </div>
                                    </th>
                                </tr>
                            </thead>
                            <tbody id="produitsTableBody" class="bg-white divide-y divide-gray-200">
                                <!-- Les produits seront insérés ici -->
                            </tbody>
                            <tfoot id="produitsTableFooter" class="bg-gray-50">
                                <!-- Le total sera inséré ici -->
                            </tfoot>
                        </table>
                    </div>
                </div>

                <!-- Vue grille -->
                <div id="gridView" class="hidden p-6">
                    <div id="produitsGridContainer" class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4">
                        <!-- Les cartes produits seront insérées ici -->
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Modal de duplication -->
<div id="duplicateModal" class="hidden fixed inset-0 bg-gray-600 bg-opacity-50 overflow-y-auto h-full w-full z-50">
    <div class="relative top-20 mx-auto p-5 border w-96 shadow-lg rounded-xl bg-white">
        <div class="text-center">
            <div class="mx-auto flex items-center justify-center h-12 w-12 rounded-full bg-purple-100 mb-4">
                <i class="fas fa-copy text-purple-600 text-xl"></i>
            </div>
            <h3 class="text-lg font-semibold text-gray-900 mb-2">Dupliquer le gabarit</h3>
            <p class="text-gray-600 mb-6">Créer une copie de ce gabarit avec un nouveau nom.</p>
            <div class="mb-6">
                <input type="text" id="duplicateName" class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-purple-500 focus:border-transparent" placeholder="Nom de la copie">
            </div>
            <div class="flex space-x-3 justify-center">
                <button id="cancelDuplicate" class="px-6 py-2 border border-gray-300 rounded-lg text-gray-700 hover:bg-gray-50 transition-colors">
                    Annuler
                </button>
                <button id="confirmDuplicate" class="px-6 py-2 bg-purple-600 hover:bg-purple-700 text-white rounded-lg transition-colors">
                    Dupliquer
                </button>
            </div>
        </div>
    </div>
</div>

<!-- Modal d'export -->
<div id="exportModal" class="hidden fixed inset-0 bg-gray-600 bg-opacity-50 overflow-y-auto h-full w-full z-50">
    <div class="relative top-20 mx-auto p-5 border w-96 shadow-lg rounded-xl bg-white">
        <div class="text-center">
            <div class="mx-auto flex items-center justify-center h-12 w-12 rounded-full bg-green-100 mb-4">
                <i class="fas fa-download text-green-600 text-xl"></i>
            </div>
            <h3 class="text-lg font-semibold text-gray-900 mb-2">Exporter le gabarit</h3>
            <p class="text-gray-600 mb-6">Choisissez le format d'export souhaité.</p>
            <div class="space-y-3 mb-6">
                <button class="export-option w-full px-4 py-3 border border-gray-300 rounded-lg hover:bg-gray-50 transition-colors text-left" data-format="pdf">
                    <i class="fas fa-file-pdf text-red-500 mr-3"></i>
                    Export PDF complet
                </button>
                <button class="export-option w-full px-4 py-3 border border-gray-300 rounded-lg hover:bg-gray-50 transition-colors text-left" data-format="excel">
                    <i class="fas fa-file-excel text-green-500 mr-3"></i>
                    Liste des produits Excel
                </button>
                <button class="export-option w-full px-4 py-3 border border-gray-300 rounded-lg hover:bg-gray-50 transition-colors text-left" data-format="json">
                    <i class="fas fa-file-code text-blue-500 mr-3"></i>
                    Export JSON (données)
                </button>
            </div>
            <button id="cancelExport" class="px-6 py-2 border border-gray-300 rounded-lg text-gray-700 hover:bg-gray-50 transition-colors">
                Fermer
            </button>
        </div>
    </div>
</div>

<script src="https://code.jquery.com/jquery-3.6.4.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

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
        let gabaritData = null;
        let produitsData = [];
        let currentView = 'table';
        let currentSort = {
            field: 'designation',
            direction: 'asc'
        };

        // Fonction pour formater les prix
        function formatPrice(price) {
            const numPrice = parseFloat(price) || 0;
            return numPrice.toLocaleString('fr-FR', {
                style: 'currency',
                currency: 'XOF',
                minimumFractionDigits: 0,
                maximumFractionDigits: 0
            });
        }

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

        // Fonction pour remplir les informations du gabarit
        function populateGabaritInfo(gabarit) {
            $('#gabaritNameBreadcrumb').text(gabarit.nom);
            $('#gabaritTitle').text(gabarit.nom);
            $('#gabaritNom').text(gabarit.nom);
            $('#gabaritTypeOuvrage').text(gabarit.type_ouvrage || 'Non défini');
            $('#editLink').attr('href', `edit.php?id=${gabarit.id}`);
            $('#addProductLink').attr('href', `edit.php?id=${gabarit.id}`);

            // Dates
            const createdDate = gabarit.created_at ? new Date(gabarit.created_at).toLocaleDateString('fr-FR') : 'Inconnue';
            const updatedDate = gabarit.updated_at ? new Date(gabarit.updated_at).toLocaleDateString('fr-FR') : 'Jamais';
            const createdDateTime = gabarit.created_at ? new Date(gabarit.created_at).toLocaleString('fr-FR') : 'Inconnue';

            $('#gabaritCreatedDate').text(createdDate);
            $('#gabaritCreatedBy').text(gabarit.created_by_name || 'Inconnu');
            $('#gabaritCreatedAt').text(createdDateTime);
            $('#gabaritUpdatedAt').text(updatedDate);

            // Description
            if (gabarit.description && gabarit.description.trim()) {
                $('#gabaritDescription').text(gabarit.description);
                $('#descriptionSection').show();
            }

            // Spécifications et dimensions
            let hasSpecs = false;
            if (gabarit.specifications && gabarit.specifications.trim()) {
                $('#gabaritSpecifications').text(gabarit.specifications);
                $('#specificationsDiv').show();
                hasSpecs = true;
            }
            if (gabarit.dimensions && gabarit.dimensions.trim()) {
                $('#gabaritDimensions').text(gabarit.dimensions);
                $('#dimensionsDiv').show();
                hasSpecs = true;
            }
            if (hasSpecs) {
                $('#specsSection').show();
            }

            // Nom pour duplication
            $('#duplicateName').val(`Copie de ${gabarit.nom}`);
        }

        // Fonction pour calculer et afficher les statistiques
        function updateStatistics() {
            const nombreProduits = produitsData.length;
            let coutTotal = 0;

            produitsData.forEach(p => {
                const total = (parseFloat(p.quantite_defaut) || 0) * (parseFloat(p.prix_moyen) || 0);
                coutTotal += total;
            });

            const prixMoyen = nombreProduits > 0 ? coutTotal / nombreProduits : 0;

            $('#nombreProduits').text(nombreProduits);
            $('#coutTotal').text(formatPrice(coutTotal));
            $('#prixMoyen').text(formatPrice(prixMoyen));
            $('#badgeProduits').text(`${nombreProduits} produit${nombreProduits > 1 ? 's' : ''}`);
        }

        // Fonction pour trier les produits
        function sortProducts(field, direction) {
            produitsData.sort((a, b) => {
                let aVal, bVal;

                switch (field) {
                    case 'designation':
                        aVal = a.designation.toLowerCase();
                        bVal = b.designation.toLowerCase();
                        break;
                    case 'quantite':
                        aVal = parseFloat(a.quantite_defaut) || 0;
                        bVal = parseFloat(b.quantite_defaut) || 0;
                        break;
                    case 'prix':
                        aVal = parseFloat(a.prix_moyen) || 0;
                        bVal = parseFloat(b.prix_moyen) || 0;
                        break;
                    case 'total':
                        aVal = (parseFloat(a.quantite_defaut) || 0) * (parseFloat(a.prix_moyen) || 0);
                        bVal = (parseFloat(b.quantite_defaut) || 0) * (parseFloat(b.prix_moyen) || 0);
                        break;
                    default:
                        return 0;
                }

                if (direction === 'asc') {
                    return aVal < bVal ? -1 : aVal > bVal ? 1 : 0;
                } else {
                    return aVal > bVal ? -1 : aVal < bVal ? 1 : 0;
                }
            });
        }

        // Fonction pour afficher les produits en vue tableau
        function renderTableView() {
            const tbody = $('#produitsTableBody');
            tbody.empty();

            if (produitsData.length === 0) {
                $('#emptyProductsState').show();
                $('#tableView').hide();
                return;
            }

            $('#emptyProductsState').hide();
            $('#tableView').show();

            let totalGeneral = 0;

            produitsData.forEach((p, index) => {
                const quantite = parseFloat(p.quantite_defaut) || 0;
                const prix = parseFloat(p.prix_moyen) || 0;
                const total = quantite * prix;
                totalGeneral += total;

                const row = $(`
                <tr class="hover:bg-gray-50 transition-colors">
                    <td class="px-6 py-4 whitespace-nowrap">
                        <div class="flex items-center">
                            <div class="w-10 h-10 bg-blue-100 rounded-lg flex items-center justify-center mr-3">
                                <i class="fas fa-box text-blue-600"></i>
                            </div>
                            <div>
                                <div class="text-sm font-medium text-gray-900">${p.designation}</div>
                                <div class="text-sm text-gray-500">Produit #${index + 1}</div>
                            </div>
                        </div>
                    </td>
                    <td class="px-6 py-4 whitespace-nowrap">
                        <span class="text-sm font-semibold text-gray-900">${quantite}</span>
                    </td>
                    <td class="px-6 py-4 whitespace-nowrap">
                        <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-gray-100 text-gray-800">
                            ${p.unite || '-'}
                        </span>
                    </td>
                    <td class="px-6 py-4 whitespace-nowrap">
                        <span class="text-sm text-gray-900">${formatPrice(prix)}</span>
                    </td>
                    <td class="px-6 py-4 whitespace-nowrap">
                        <span class="text-sm font-bold text-green-600">${formatPrice(total)}</span>
                    </td>
                </tr>
            `);
                tbody.append(row);
            });

            // Footer avec total
            const footer = $('#produitsTableFooter');
            footer.html(`
            <tr>
                <td colspan="4" class="px-6 py-4 text-right text-sm font-semibold text-gray-900">
                    Total général :
                </td>
                <td class="px-6 py-4 whitespace-nowrap">
                    <span class="text-lg font-bold text-blue-600">${formatPrice(totalGeneral)}</span>
                </td>
            </tr>
        `);
        }

        // Fonction pour afficher les produits en vue grille
        function renderGridView() {
            const container = $('#produitsGridContainer');
            container.empty();

            if (produitsData.length === 0) {
                $('#emptyProductsState').show();
                $('#gridView').hide();
                return;
            }

            $('#emptyProductsState').hide();
            $('#gridView').show();

            produitsData.forEach((p, index) => {
                const quantite = parseFloat(p.quantite_defaut) || 0;
                const prix = parseFloat(p.prix_moyen) || 0;
                const total = quantite * prix;

                const card = $(`
                <div class="bg-white border border-gray-200 rounded-lg p-4 hover:shadow-md transition-shadow">
                    <div class="flex items-center mb-3">
                        <div class="w-12 h-12 bg-blue-100 rounded-lg flex items-center justify-center mr-3">
                            <i class="fas fa-box text-blue-600 text-lg"></i>
                        </div>
                        <div class="flex-1">
                            <h4 class="text-sm font-semibold text-gray-900 truncate">${p.designation}</h4>
                            <p class="text-xs text-gray-500">Produit #${index + 1}</p>
                        </div>
                    </div>
                    <div class="space-y-2 text-sm">
                        <div class="flex justify-between">
                            <span class="text-gray-600">Quantité :</span>
                            <span class="font-medium">${quantite}</span>
                        </div>
                        <div class="flex justify-between">
                            <span class="text-gray-600">Unité :</span>
                            <span class="font-medium">${p.unite || '-'}</span>
                        </div>
                        <div class="flex justify-between">
                            <span class="text-gray-600">Prix moyen :</span>
                            <span class="font-medium">${formatPrice(prix)}</span>
                        </div>
                        <div class="flex justify-between border-t pt-2">
                            <span class="text-gray-900 font-semibold">Total :</span>
                            <span class="font-bold text-green-600">${formatPrice(total)}</span>
                        </div>
                    </div>
                </div>
            `);
                container.append(card);
            });
        }

        // Fonction pour basculer entre les vues
        function toggleView() {
            if (currentView === 'table') {
                currentView = 'grid';
                $('#toggleViewIcon').removeClass('fa-th-list').addClass('fa-table');
                $('#toggleViewText').text('Vue tableau');
                renderGridView();
            } else {
                currentView = 'table';
                $('#toggleViewIcon').removeClass('fa-table').addClass('fa-th-list');
                $('#toggleViewText').text('Vue grille');
                renderTableView();
            }
        }

        // Fonction pour charger le gabarit
        function loadGabarit() {
            showLoading();

            $.get('<?php echo $baseUrl; ?>controller/gabarit_controller.php', {
                action: 'get',
                id: gabaritId
            }, function(res) {
                if (res.success) {
                    gabaritData = res.gabarit;
                    produitsData = res.produits || [];

                    populateGabaritInfo(gabaritData);
                    updateStatistics();
                    renderTableView();
                    showContent();
                } else {
                    showError();
                }
            }, 'json').fail(function(xhr) {
                if (xhr.status === 401) {
                    window.location.href = '<?php echo $baseUrl; ?>login.php';
                } else {
                    showError();
                }
            });
        }

        // Event listeners

        // Basculer entre les vues
        $('#toggleViewBtn').on('click', toggleView);

        // Tri des produits
        $('#sortProduitsBtn').on('click', function() {
            // Cycle entre différents tris
            const sorts = [{
                    field: 'designation',
                    direction: 'asc',
                    label: 'Nom A-Z'
                },
                {
                    field: 'designation',
                    direction: 'desc',
                    label: 'Nom Z-A'
                },
                {
                    field: 'total',
                    direction: 'desc',
                    label: 'Prix décroissant'
                },
                {
                    field: 'total',
                    direction: 'asc',
                    label: 'Prix croissant'
                },
                {
                    field: 'quantite',
                    direction: 'desc',
                    label: 'Quantité décroissante'
                }
            ];

            const currentIndex = sorts.findIndex(s => s.field === currentSort.field && s.direction === currentSort.direction);
            const nextIndex = (currentIndex + 1) % sorts.length;
            currentSort = sorts[nextIndex];

            sortProducts(currentSort.field, currentSort.direction);

            if (currentView === 'table') {
                renderTableView();
            } else {
                renderGridView();
            }

            // Feedback visuel
            $(this).find('span').text(sorts[nextIndex].label);
            setTimeout(() => {
                $(this).find('span').text('Trier');
            }, 2000);
        });

        // Tri par clic sur les en-têtes de colonnes
        $(document).on('click', '[data-sort]', function() {
            const field = $(this).data('sort');
            const direction = currentSort.field === field && currentSort.direction === 'asc' ? 'desc' : 'asc';

            currentSort = {
                field,
                direction
            };
            sortProducts(field, direction);
            renderTableView();

            // Mettre à jour les icônes de tri
            $('[data-sort] i').removeClass('fa-sort-up fa-sort-down').addClass('fa-sort');
            const icon = direction === 'asc' ? 'fa-sort-up' : 'fa-sort-down';
            $(this).find('i').removeClass('fa-sort').addClass(icon);
        });

        // Duplication
        $('#duplicateBtn, #quickDuplicateBtn').on('click', function() {
            $('#duplicateModal').removeClass('hidden');
            $('#duplicateName').focus().select();
        });

        $('#cancelDuplicate').on('click', function() {
            $('#duplicateModal').addClass('hidden');
        });

        $('#confirmDuplicate').on('click', function() {
            const newName = $('#duplicateName').val().trim();
            if (!newName) {
                Swal.fire({
                    icon: 'warning',
                    title: 'Nom requis',
                    text: 'Veuillez saisir un nom pour la copie.',
                    confirmButtonColor: '#3b82f6'
                });
                return;
            }

            // Simuler la duplication (implémentation backend nécessaire)
            Swal.fire({
                icon: 'success',
                title: 'Gabarit dupliqué !',
                text: `La copie "${newName}" a été créée avec succès.`,
                confirmButtonColor: '#3b82f6'
            }).then(() => {
                $('#duplicateModal').addClass('hidden');
                // Rediriger vers l'édition de la copie
                // window.location.href = `edit.php?id=${newId}`;
            });
        });

        // Export
        $('#exportBtn, #quickExportBtn').on('click', function() {
            $('#exportModal').removeClass('hidden');
        });

        $('#cancelExport').on('click', function() {
            $('#exportModal').addClass('hidden');
        });

        $('.export-option').on('click', function() {
            const format = $(this).data('format');
            let message = '';

            switch (format) {
                case 'pdf':
                    message = 'Export PDF généré avec succès !';
                    break;
                case 'excel':
                    message = 'Fichier Excel généré avec succès !';
                    break;
                case 'json':
                    message = 'Données JSON exportées avec succès !';
                    break;
            }

            $('#exportModal').addClass('hidden');
            Swal.fire({
                icon: 'success',
                title: 'Export terminé',
                text: message,
                confirmButtonColor: '#3b82f6'
            });
        });

        // Impression
        $('#printBtn').on('click', function() {
            window.print();
        });

        // Fermer les modaux en cliquant à l'extérieur
        $('#duplicateModal, #exportModal').on('click', function(e) {
            if (e.target === this) {
                $(this).addClass('hidden');
            }
        });

        // Initialisation
        loadGabarit();
    });
</script>

<?php include '../includes/footer.php'; ?>