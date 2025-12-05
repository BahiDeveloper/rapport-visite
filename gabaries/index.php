<?php
session_start();
require_once '../config/config.php';

$pageTitle = 'Gabarits - DYM Rapport';
$baseUrl = '..';
$extraCss = [];
$extraHeadContent = <<<HTML
    <script src="https://cdn.tailwindcss.com"></script>
HTML;

include '../includes/header.php';
?>
<div class="min-h-screen bg-gray-50">
    <!-- Header Section -->
    <div class="bg-white shadow-sm border-b border-gray-200">
        <div class="container mx-auto px-6 py-8">
            <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
                <div>
                    <h1 class="text-3xl font-bold text-gray-900">Gabarits</h1>
                    <p class="mt-2 text-gray-600">Gérez vos modèles de projets et configurations</p>
                </div>
                <a href="create.php" class="inline-flex items-center px-6 py-3 bg-blue-600 hover:bg-blue-700 text-white font-medium rounded-lg shadow-sm transition-all duration-200 hover:shadow-md">
                    <i class="fas fa-plus mr-2"></i>
                    Nouveau gabarit
                </a>
            </div>
        </div>
    </div>

    <!-- Main Content -->
    <div class="container mx-auto px-6 py-8">
        <!-- Stats Cards -->
        <div class="grid grid-cols-1 md:grid-cols-3 gap-6 mb-8">
            <div class="bg-white rounded-xl shadow-sm border border-gray-200 p-6">
                <div class="flex items-center">
                    <div class="p-3 bg-blue-100 rounded-lg">
                        <i class="fas fa-layer-group text-blue-600 text-xl"></i>
                    </div>
                    <div class="ml-4">
                        <p class="text-sm font-medium text-gray-600">Total gabarits</p>
                        <p class="text-2xl font-bold text-gray-900" id="totalGabarits">-</p>
                    </div>
                </div>
            </div>
            <div class="bg-white rounded-xl shadow-sm border border-gray-200 p-6">
                <div class="flex items-center">
                    <div class="p-3 bg-green-100 rounded-lg">
                        <i class="fas fa-boxes text-green-600 text-xl"></i>
                    </div>
                    <div class="ml-4">
                        <p class="text-sm font-medium text-gray-600">Produits utilisés</p>
                        <p class="text-2xl font-bold text-gray-900" id="totalProduits">-</p>
                    </div>
                </div>
            </div>
            <div class="bg-white rounded-xl shadow-sm border border-gray-200 p-6">
                <div class="flex items-center">
                    <div class="p-3 bg-purple-100 rounded-lg">
                        <i class="fas fa-hammer text-purple-600 text-xl"></i>
                    </div>
                    <div class="ml-4">
                        <p class="text-sm font-medium text-gray-600">Types d'ouvrage</p>
                        <p class="text-2xl font-bold text-gray-900" id="totalTypes">-</p>
                    </div>
                </div>
            </div>
        </div>

        <!-- Search and Filters -->
        <div class="bg-white rounded-xl shadow-sm border border-gray-200 mb-6 p-6">
            <div class="flex flex-col lg:flex-row lg:items-center gap-4">
                <div class="flex-1">
                    <div class="relative">
                        <i class="fas fa-search absolute left-3 top-1/2 transform -translate-y-1/2 text-gray-400"></i>
                        <input type="text" id="searchInput" placeholder="Rechercher un gabarit..."
                            class="w-full pl-10 pr-4 py-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-transparent">
                    </div>
                </div>
                <div class="flex gap-3">
                    <select id="typeFilter" class="px-4 py-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-transparent">
                        <option value="">Tous les types</option>
                    </select>
                    <button id="resetFilters" class="px-4 py-3 text-gray-600 hover:text-gray-800 border border-gray-300 rounded-lg hover:bg-gray-50 transition-colors">
                        <i class="fas fa-times"></i>
                    </button>
                </div>
            </div>
        </div>

        <!-- Gabarits Table -->
        <div class="bg-white rounded-xl shadow-sm border border-gray-200 overflow-hidden">
            <div class="px-6 py-4 border-b border-gray-200 bg-gray-50">
                <h3 class="text-lg font-semibold text-gray-900">Liste des gabarits</h3>
            </div>

            <!-- Loading State -->
            <div id="loadingState" class="flex items-center justify-center py-12">
                <div class="animate-spin rounded-full h-8 w-8 border-b-2 border-blue-600"></div>
                <span class="ml-3 text-gray-600">Chargement...</span>
            </div>

            <!-- Empty State -->
            <div id="emptyState" class="hidden text-center py-12 px-6">
                <div class="w-24 h-24 mx-auto bg-gray-100 rounded-full flex items-center justify-center mb-4">
                    <i class="fas fa-layer-group text-gray-400 text-3xl"></i>
                </div>
                <h3 class="text-lg font-semibold text-gray-900 mb-2">Aucun gabarit trouvé</h3>
                <p class="text-gray-600 mb-6">Commencez par créer votre premier gabarit pour organiser vos projets.</p>
                <a href="create.php" class="inline-flex items-center px-6 py-3 bg-blue-600 hover:bg-blue-700 text-white font-medium rounded-lg transition-colors">
                    <i class="fas fa-plus mr-2"></i>
                    Créer un gabarit
                </a>
            </div>

            <!-- Table -->
            <div id="tableContainer" class="hidden">
                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-gray-200">
                        <thead class="bg-gray-50">
                            <tr>
                                <th class="px-6 py-4 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                                    <div class="flex items-center space-x-1">
                                        <span>Gabarit</span>
                                        <i class="fas fa-sort text-gray-400 text-xs"></i>
                                    </div>
                                </th>
                                <th class="px-6 py-4 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                                    <div class="flex items-center space-x-1">
                                        <span>Type d'ouvrage</span>
                                        <i class="fas fa-sort text-gray-400 text-xs"></i>
                                    </div>
                                </th>
                                <th class="px-6 py-4 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                                    Produits
                                </th>
                                <th class="px-6 py-4 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                                    Créé par
                                </th>
                                <th class="px-6 py-4 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                                    Date
                                </th>
                                <th class="px-6 py-4 text-right text-xs font-medium text-gray-500 uppercase tracking-wider">
                                    Actions
                                </th>
                            </tr>
                        </thead>
                        <tbody id="gabaritTableBody" class="bg-white divide-y divide-gray-200">
                            <!-- Rows will be inserted here -->
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <!-- Pagination -->
        <div id="paginationContainer" class="hidden mt-6 flex items-center justify-between">
            <div class="text-sm text-gray-700">
                Affichage de <span id="showingFrom">1</span> à <span id="showingTo">10</span> sur <span id="totalItems">0</span> résultats
            </div>
            <div class="flex space-x-2" id="paginationButtons">
                <!-- Pagination buttons will be inserted here -->
            </div>
        </div>
    </div>
</div>

<!-- Delete Confirmation Modal -->
<div id="deleteModal" class="hidden fixed inset-0 bg-gray-600 bg-opacity-50 overflow-y-auto h-full w-full z-50">
    <div class="relative top-20 mx-auto p-5 border w-96 shadow-lg rounded-xl bg-white">
        <div class="mt-3 text-center">
            <div class="mx-auto flex items-center justify-center h-12 w-12 rounded-full bg-red-100 mb-4">
                <i class="fas fa-exclamation-triangle text-red-600 text-xl"></i>
            </div>
            <h3 class="text-lg font-semibold text-gray-900 mb-2">Supprimer le gabarit</h3>
            <p class="text-gray-600 mb-6">Êtes-vous sûr de vouloir supprimer ce gabarit ? Cette action est irréversible.</p>
            <div class="flex space-x-3 justify-center">
                <button id="cancelDelete" class="px-6 py-2 border border-gray-300 rounded-lg text-gray-700 hover:bg-gray-50 transition-colors">
                    Annuler
                </button>
                <button id="confirmDelete" class="px-6 py-2 bg-red-600 hover:bg-red-700 text-white rounded-lg transition-colors">
                    Supprimer
                </button>
            </div>
        </div>
    </div>
</div>

<script src="https://code.jquery.com/jquery-3.6.4.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

<script>
    $(function() {
        let currentPage = 1;
        let allGabarits = [];
        let filteredGabarits = [];
        let gabaritToDelete = null;

        function showLoading() {
            $('#loadingState').show();
            $('#emptyState').hide();
            $('#tableContainer').hide();
            $('#paginationContainer').hide();
        }

        function hideLoading() {
            $('#loadingState').hide();
        }

        function showEmptyState() {
            $('#emptyState').show();
            $('#tableContainer').hide();
            $('#paginationContainer').hide();
        }

        function showTable() {
            $('#emptyState').hide();
            $('#tableContainer').show();
            $('#paginationContainer').show();
        }

        function updateStats() {
            $('#totalGabarits').text(allGabarits.length);

            const totalProduits = allGabarits.reduce((sum, g) => sum + parseInt(g.nombre_produits || 0), 0);
            $('#totalProduits').text(totalProduits);

            const uniqueTypes = new Set(allGabarits.map(g => g.type_ouvrage).filter(t => t));
            $('#totalTypes').text(uniqueTypes.size);
        }

        function populateTypeFilter() {
            const uniqueTypes = [...new Set(allGabarits.map(g => g.type_ouvrage).filter(t => t))];
            const select = $('#typeFilter');
            select.find('option:not(:first)').remove();

            uniqueTypes.forEach(type => {
                select.append(`<option value="${type}">${type}</option>`);
            });
        }

        function filterGabarits() {
            const searchTerm = $('#searchInput').val().toLowerCase();
            const typeFilter = $('#typeFilter').val();

            filteredGabarits = allGabarits.filter(g => {
                const matchesSearch = !searchTerm ||
                    g.nom.toLowerCase().includes(searchTerm) ||
                    (g.type_ouvrage && g.type_ouvrage.toLowerCase().includes(searchTerm)) ||
                    (g.description && g.description.toLowerCase().includes(searchTerm));

                const matchesType = !typeFilter || g.type_ouvrage === typeFilter;

                return matchesSearch && matchesType;
            });

            currentPage = 1;
            renderTable();
        }

        function renderTable() {
            const itemsPerPage = 10;
            const startIndex = (currentPage - 1) * itemsPerPage;
            const endIndex = startIndex + itemsPerPage;
            const pageItems = filteredGabarits.slice(startIndex, endIndex);

            if (filteredGabarits.length === 0) {
                showEmptyState();
                return;
            }

            showTable();

            const tbody = $('#gabaritTableBody');
            tbody.empty();

            pageItems.forEach(g => {
                const createdDate = g.created_at ? new Date(g.created_at).toLocaleDateString('fr-FR') : '-';
                const description = g.description ?
                    (g.description.length > 60 ? g.description.substring(0, 60) + '...' : g.description) :
                    'Aucune description';

                const tr = $(`
                <tr class="hover:bg-gray-50 transition-colors">
                    <td class="px-6 py-4 whitespace-nowrap">
                        <div>
                            <div class="text-sm font-medium text-gray-900">${g.nom}</div>
                            <div class="text-sm text-gray-500">${description}</div>
                        </div>
                    </td>
                    <td class="px-6 py-4 whitespace-nowrap">
                        <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium ${
                            g.type_ouvrage ? 'bg-blue-100 text-blue-800' : 'bg-gray-100 text-gray-500'
                        }">
                            ${g.type_ouvrage || 'Non défini'}
                        </span>
                    </td>
                    <td class="px-6 py-4 whitespace-nowrap">
                        <div class="flex items-center">
                            <i class="fas fa-box text-gray-400 mr-2"></i>
                            <span class="text-sm text-gray-900">${g.nombre_produits || 0}</span>
                        </div>
                    </td>
                    <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">
                        ${g.created_by_name || 'Inconnu'}
                    </td>
                    <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">
                        ${createdDate}
                    </td>
                    <td class="px-6 py-4 whitespace-nowrap text-right text-sm font-medium">
                        <div class="flex items-center justify-end space-x-2">
                            <a href="show.php?id=${g.id}" class="inline-flex items-center px-3 py-1.5 text-xs font-medium text-blue-600 hover:text-blue-700 hover:bg-blue-50 rounded-md transition-colors">
                                <i class="fas fa-eye mr-1"></i>
                                Voir
                            </a>
                            <a href="edit.php?id=${g.id}" class="inline-flex items-center px-3 py-1.5 text-xs font-medium text-green-600 hover:text-green-700 hover:bg-green-50 rounded-md transition-colors">
                                <i class="fas fa-edit mr-1"></i>
                                Modifier
                            </a>
                            <button data-id="${g.id}" data-name="${g.nom}" class="deleteBtn inline-flex items-center px-3 py-1.5 text-xs font-medium text-red-600 hover:text-red-700 hover:bg-red-50 rounded-md transition-colors">
                                <i class="fas fa-trash mr-1"></i>
                                Supprimer
                            </button>
                        </div>
                    </td>
                </tr>
            `);
                tbody.append(tr);
            });

            renderPagination();
        }

        function renderPagination() {
            const itemsPerPage = 10;
            const totalPages = Math.ceil(filteredGabarits.length / itemsPerPage);
            const startItem = ((currentPage - 1) * itemsPerPage) + 1;
            const endItem = Math.min(currentPage * itemsPerPage, filteredGabarits.length);

            $('#showingFrom').text(startItem);
            $('#showingTo').text(endItem);
            $('#totalItems').text(filteredGabarits.length);

            const paginationButtons = $('#paginationButtons');
            paginationButtons.empty();

            if (totalPages <= 1) {
                $('#paginationContainer').hide();
                return;
            }

            $('#paginationContainer').show();

            // Previous button
            const prevDisabled = currentPage === 1;
            paginationButtons.append(`
            <button ${prevDisabled ? 'disabled' : ''} data-page="${currentPage - 1}" 
                    class="pagination-btn px-3 py-2 text-sm border border-gray-300 rounded-l-md ${
                        prevDisabled ? 'bg-gray-50 text-gray-400 cursor-not-allowed' : 'bg-white text-gray-700 hover:bg-gray-50'
                    }">
                Précédent
            </button>
        `);

            // Page numbers
            for (let i = 1; i <= totalPages; i++) {
                if (i === 1 || i === totalPages || (i >= currentPage - 2 && i <= currentPage + 2)) {
                    const isActive = i === currentPage;
                    paginationButtons.append(`
                    <button data-page="${i}" 
                            class="pagination-btn px-3 py-2 text-sm border-t border-b border-r border-gray-300 ${
                                isActive ? 'bg-blue-600 text-white' : 'bg-white text-gray-700 hover:bg-gray-50'
                            }">
                        ${i}
                    </button>
                `);
                } else if (i === currentPage - 3 || i === currentPage + 3) {
                    paginationButtons.append(`
                    <span class="px-3 py-2 text-sm border-t border-b border-r border-gray-300 bg-white text-gray-500">
                        ...
                    </span>
                `);
                }
            }

            // Next button
            const nextDisabled = currentPage === totalPages;
            paginationButtons.append(`
            <button ${nextDisabled ? 'disabled' : ''} data-page="${currentPage + 1}" 
                    class="pagination-btn px-3 py-2 text-sm border border-gray-300 rounded-r-md ${
                        nextDisabled ? 'bg-gray-50 text-gray-400 cursor-not-allowed' : 'bg-white text-gray-700 hover:bg-gray-50'
                    }">
                Suivant
            </button>
        `);
        }

        function loadGabarits() {
            showLoading();

            $.get('<?php echo $baseUrl; ?>controller/gabarit_controller.php', {
                action: 'list'
            }, function(res) {
                hideLoading();

                if (res.success) {
                    allGabarits = res.gabarits || [];
                    filteredGabarits = [...allGabarits];

                    updateStats();
                    populateTypeFilter();
                    renderTable();
                } else {
                    Swal.fire({
                        icon: 'error',
                        title: 'Erreur',
                        text: res.message || 'Erreur lors du chargement des gabarits'
                    });
                    showEmptyState();
                }
            }, 'json').fail(function() {
                hideLoading();
                Swal.fire({
                    icon: 'error',
                    title: 'Erreur',
                    text: 'Impossible de charger les gabarits'
                });
                showEmptyState();
            });
        }

        // Event listeners
        $('#searchInput').on('input', filterGabarits);
        $('#typeFilter').on('change', filterGabarits);

        $('#resetFilters').on('click', function() {
            $('#searchInput').val('');
            $('#typeFilter').val('');
            filterGabarits();
        });

        $(document).on('click', '.pagination-btn:not([disabled])', function() {
            currentPage = parseInt($(this).data('page'));
            renderTable();
        });

        // Delete functionality
        $(document).on('click', '.deleteBtn', function() {
            gabaritToDelete = {
                id: $(this).data('id'),
                name: $(this).data('name')
            };
            $('#deleteModal').removeClass('hidden');
        });

        $('#cancelDelete').on('click', function() {
            $('#deleteModal').addClass('hidden');
            gabaritToDelete = null;
        });

        $('#confirmDelete').on('click', function() {
            if (gabaritToDelete) {
                $.get('<?php echo $baseUrl; ?>controller/gabarit_controller.php', {
                    action: 'delete',
                    id: gabaritToDelete.id
                }, function(res) {
                    $('#deleteModal').addClass('hidden');

                    if (res.success) {
                        Swal.fire({
                            icon: 'success',
                            title: 'Supprimé !',
                            text: 'Le gabarit a été supprimé avec succès.',
                            timer: 2000,
                            showConfirmButton: false
                        });
                        loadGabarits();
                    } else {
                        Swal.fire({
                            icon: 'error',
                            title: 'Erreur',
                            text: res.message || 'Erreur lors de la suppression'
                        });
                    }
                    gabaritToDelete = null;
                }, 'json').fail(function() {
                    $('#deleteModal').addClass('hidden');
                    Swal.fire({
                        icon: 'error',
                        title: 'Erreur',
                        text: 'Impossible de supprimer le gabarit'
                    });
                    gabaritToDelete = null;
                });
            }
        });

        // Close modal when clicking outside
        $('#deleteModal').on('click', function(e) {
            if (e.target === this) {
                $('#deleteModal').addClass('hidden');
                gabaritToDelete = null;
            }
        });

        // Initialize
        loadGabarits();
    });
</script>

<?php include '../includes/footer.php'; ?>