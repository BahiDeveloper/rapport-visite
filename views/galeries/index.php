<?php
require_once '../../config/config.php';
require_once '../../controller/GalerieController.php';

$pageTitle = 'Galeries Clients - DYM Rapport';
$baseUrl = '../..';
$extraHeadContent = <<<HTML
    <style>
        .hover-lift {
            transition: transform 0.2s ease-in-out;
        }

        .hover-lift:hover {
            transform: translateY(-5px);
        }

        .avatar-circle {
            width: 50px;
            height: 50px;
            border-radius: 50%;
            background: linear-gradient(45deg, var(--primary), var(--secondary));
            color: white;
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: bold;
            font-size: 1.1rem;
        }

        .card {
            transition: all 0.3s ease;
        }

        .card:hover {
            box-shadow: 0 0.5rem 1rem rgba(0, 0, 0, 0.15) !important;
        }

        .bg-light {
            background-color: #f8f9fa !important;
        }
    </style>
HTML;

require_once '../../includes/header.php';

// Initialisation du contrôleur
$galerieController = new GalerieController($pdo);

$defaultPerPage = 12;
$page = isset($_GET['page']) ? (int) $_GET['page'] : 1;
$perPage = isset($_GET['per_page']) ? (int) $_GET['per_page'] : $defaultPerPage;
$perPage = $perPage > 0 ? min($perPage, 100) : $defaultPerPage;
$searchTerm = isset($_GET['search']) ? trim((string) $_GET['search']) : '';

$pagination = $galerieController->getPaginatedClientsWithGalleries($page, $perPage, $searchTerm === '' ? null : $searchTerm);
$clients = $pagination['clients'];
$currentPage = $pagination['page'];
$totalPages = $pagination['total_pages'];
$totalClients = $pagination['total'];
$stats = $galerieController->getGaleriesStats();

// Si aucun client avec galeries et aucune recherche, récupérer tous les clients
if ($totalClients === 0 && $searchTerm === '') {
    $clients = $galerieController->getAllClients();
    $showAllClients = true;
    $currentPage = 1;
    $totalPages = 1;
} else {
    $showAllClients = false;
}

$buildPageUrl = static function (int $targetPage) use ($perPage, $searchTerm, $defaultPerPage) {
    $targetPage = max(1, $targetPage);
    $params = ['page' => $targetPage];

    if ($perPage !== $defaultPerPage) {
        $params['per_page'] = $perPage;
    }

    if ($searchTerm !== '') {
        $params['search'] = $searchTerm;
    }

    $queryString = http_build_query($params);

    return $queryString !== '' ? ('?' . $queryString) : '';
};
?>

<div class="container mx-auto px-6 py-8 mt-5">
    <!-- En-tête de la page -->
    <div class="row mb-4">
        <div class="col-12">
            <div class="d-flex justify-content-between align-items-center">
                <div>
                    <h1 class="h2 mb-1">
                        <i class="fas fa-images text-primary me-2"></i>
                        Galeries Clients
                    </h1>
                    <p class="text-muted mb-0">Accédez aux photos et médias de vos projets</p>
                </div>
                <div class="text-end">
                    <?php if (!$showAllClients): ?>
                        <div class="row g-2">
                            <div class="col-auto">
                                <div class="card border-0 bg-primary text-white">
                                    <div class="card-body text-center py-2 px-3">
                                        <small class="d-block">Clients avec galeries</small>
                                        <strong class="h5 mb-0"><?= $stats['nb_clients_avec_galeries'] ?></strong>
                                    </div>
                                </div>
                            </div>
                            <div class="col-auto">
                                <div class="card border-0 bg-success text-white">
                                    <div class="card-body text-center py-2 px-3">
                                        <small class="d-block">Total médias</small>
                                        <strong class="h5 mb-0"><?= $stats['nb_total_medias'] + $stats['nb_total_photos'] ?></strong>
                                    </div>
                                </div>
                            </div>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>

    <!-- Barre de recherche -->
    <div class="row mb-4">
        <div class="col-lg-6 col-md-8 mx-auto">
            <div class="card border-0 shadow-sm">
                <div class="card-body">
                    <form method="get" action="index.php" class="input-group">
                        <span class="input-group-text border-0 bg-light">
                            <i class="fas fa-search text-muted"></i>
                        </span>
                        <input type="text"
                            class="form-control border-0 bg-light"
                            placeholder="Rechercher un client par nom, téléphone ou localisation..."
                            id="searchInput"
                            name="search"
                            value="<?= sanitize($searchTerm) ?>">
                        <input type="hidden" name="per_page" value="<?= (int) $perPage ?>">
                        <input type="hidden" name="page" value="1">
                        <button class="btn btn-primary" type="submit">
                            <i class="fas fa-arrow-right"></i>
                        </button>
                        <?php if ($searchTerm !== ''): ?>
                            <a href="index.php" class="btn btn-outline-secondary">
                                <i class="fas fa-times"></i>
                            </a>
                        <?php endif; ?>
                    </form>
                </div>
            </div>
        </div>
    </div>

    <?php if ($showAllClients): ?>
        <!-- Alerte si aucune galerie -->
        <div class="row mb-4">
            <div class="col-12">
                <div class="alert alert-info border-0" role="alert">
                    <div class="d-flex align-items-center">
                        <i class="fas fa-info-circle me-2"></i>
                        <div>
                            <strong>Aucune galerie disponible actuellement</strong><br>
                            <small>Voici la liste de tous vos clients. Les galeries apparaîtront après ajout de médias ou photos aux rapports.</small>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    <?php endif; ?>

    <!-- Liste des clients -->
    <div class="row" id="clientsList">
        <?php if (empty($clients)): ?>
            <div class="col-12">
                <div class="card border-0 shadow-sm">
                    <div class="card-body text-center py-5">
                        <i class="fas fa-users text-muted" style="font-size: 3rem;"></i>
                        <?php if ($searchTerm !== '' && !$showAllClients): ?>
                            <h4 class="text-muted mt-3">Aucun client ne correspond à votre recherche</h4>
                            <p class="text-muted">Modifiez vos critères ou réinitialisez la recherche.</p>
                        <?php else: ?>
                            <h4 class="text-muted mt-3">Aucun client trouvé</h4>
                            <p class="text-muted">Commencez par créer des clients et des rapports.</p>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        <?php else: ?>
            <?php foreach ($clients as $client): ?>
                <div class="col-xl-4 col-lg-6 col-md-6 mb-4 client-card"
                    data-search="<?= strtolower($client['nom'] . ' ' . $client['telephone'] . ' ' . $client['localisation']) ?>">
                    <div class="card border-0 shadow-sm h-100 hover-lift">
                        <div class="card-header border-0 bg-light">
                            <div class="d-flex justify-content-between align-items-center">
                                <div class="d-flex align-items-center">
                                    <div class="avatar-circle me-3">
                                        <?= strtoupper(substr($client['nom'], 0, 2)) ?>
                                    </div>
                                    <div>
                                        <h6 class="mb-0 fw-bold"><?= sanitize($client['nom']) ?></h6>
                                        <small class="text-muted">
                                            <i class="fas fa-phone me-1"></i>
                                            <?= sanitize($client['telephone']) ?>
                                        </small>
                                    </div>
                                </div>
                                <div class="text-end">
                                    <?php if ($client['en_chantier']): ?>
                                        <span class="badge bg-warning text-dark">
                                            <i class="fas fa-hard-hat me-1"></i>Chantier
                                        </span>
                                    <?php endif; ?>
                                    <?php if ($client['habitation']): ?>
                                        <span class="badge bg-info">
                                            <i class="fas fa-home me-1"></i>Habitat
                                        </span>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>

                        <div class="card-body">
                            <!-- Localisation -->
                            <div class="mb-3">
                                <small class="text-muted d-block">
                                    <i class="fas fa-map-marker-alt me-1"></i>
                                    <?= sanitize($client['localisation']) ?>
                                </small>
                                <?php if ($client['email']): ?>
                                    <small class="text-muted d-block mt-1">
                                        <i class="fas fa-envelope me-1"></i>
                                        <?= sanitize($client['email']) ?>
                                    </small>
                                <?php endif; ?>
                            </div>

                            <!-- Statistiques -->
                            <?php if (!$showAllClients): ?>
                                <div class="row g-2 mb-3">
                                    <div class="col-4">
                                        <div class="text-center p-2 bg-light rounded">
                                            <div class="fw-bold text-primary"><?= $client['nb_rapports'] ?></div>
                                            <small class="text-muted">Rapports</small>
                                        </div>
                                    </div>
                                    <div class="col-4">
                                        <div class="text-center p-2 bg-light rounded">
                                            <div class="fw-bold text-success"><?= $client['nb_medias'] ?></div>
                                            <small class="text-muted">Médias</small>
                                        </div>
                                    </div>
                                    <div class="col-4">
                                        <div class="text-center p-2 bg-light rounded">
                                            <div class="fw-bold text-info"><?= $client['nb_photos'] ?></div>
                                            <small class="text-muted">Ouvrages</small>
                                        </div>
                                    </div>
                                </div>

                                <!-- Date du dernier rapport -->
                                <?php if ($client['dernier_rapport']): ?>
                                    <div class="mb-3">
                                        <small class="text-muted">
                                            <i class="fas fa-clock me-1"></i>
                                            Dernière activité: <?= date('d/m/Y', strtotime($client['dernier_rapport'])) ?>
                                        </small>
                                    </div>
                                <?php endif; ?>
                            <?php else: ?>
                                <div class="mb-3">
                                    <small class="text-muted">
                                        <i class="fas fa-folder me-1"></i>
                                        <?= $client['nb_rapports'] ?> rapport(s)
                                    </small>
                                </div>
                            <?php endif; ?>
                        </div>

                        <div class="card-footer border-0 bg-transparent">
                            <?php if (!$showAllClients && ($client['nb_medias'] > 0 || $client['nb_photos'] > 0)): ?>
                                <?php $groupKey = $client['identity_key'] ?? null; ?>
                                <a href="show.php?client_id=<?= $client['id'] ?><?= $groupKey ? '&amp;group_key=' . urlencode($groupKey) : '' ?>"
                                    class="btn btn-primary w-100">
                                    <i class="fas fa-images me-2"></i>
                                    Voir la galerie
                                </a>
                            <?php else: ?>
                                <button class="btn btn-outline-secondary w-100" disabled>
                                    <i class="fas fa-images me-2"></i>
                                    Aucune galerie
                                </button>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        <?php endif; ?>
    </div>

    <?php if (!$showAllClients && $totalPages > 1): ?>
        <?php
        $previousPage = $currentPage > 1 ? $currentPage - 1 : 1;
        $nextPage = $currentPage < $totalPages ? $currentPage + 1 : $totalPages;
        ?>
        <nav aria-label="Pagination des clients" class="mt-4">
            <ul class="pagination justify-content-center">
                <li class="page-item <?= $currentPage <= 1 ? 'disabled' : '' ?>">
                    <a class="page-link" href="index.php<?= sanitize($buildPageUrl($previousPage)) ?>" tabindex="<?= $currentPage <= 1 ? '-1' : '0' ?>">
                        Précédent
                    </a>
                </li>
                <?php for ($pageNumber = 1; $pageNumber <= $totalPages; $pageNumber++): ?>
                    <li class="page-item <?= $pageNumber === $currentPage ? 'active' : '' ?>">
                        <a class="page-link" href="index.php<?= sanitize($buildPageUrl($pageNumber)) ?>">
                            <?= $pageNumber ?>
                        </a>
                    </li>
                <?php endfor; ?>
                <li class="page-item <?= $currentPage >= $totalPages ? 'disabled' : '' ?>">
                    <a class="page-link" href="index.php<?= sanitize($buildPageUrl($nextPage)) ?>" tabindex="<?= $currentPage >= $totalPages ? '-1' : '0' ?>">
                        Suivant
                    </a>
                </li>
            </ul>
        </nav>
    <?php endif; ?>

    <!-- Message si aucun résultat de recherche -->
    <div class="row d-none" id="noResults">
        <div class="col-12">
            <div class="card border-0 shadow-sm">
                <div class="card-body text-center py-5">
                    <i class="fas fa-search text-muted" style="font-size: 3rem;"></i>
                    <h4 class="text-muted mt-3">Aucun client trouvé</h4>
                    <p class="text-muted">Essayez avec d'autres termes de recherche.</p>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
    document.addEventListener('DOMContentLoaded', function() {
        const searchInput = document.getElementById('searchInput');
        const searchForm = searchInput ? searchInput.closest('form') : null;
        const clientCards = document.querySelectorAll('.client-card');
        const noResults = document.getElementById('noResults');
        const pageInput = searchForm ? searchForm.querySelector('input[name="page"]') : null;

        if (searchInput && searchForm) {
            searchForm.addEventListener('submit', function() {
                if (pageInput) {
                    pageInput.value = '1';
                }
            });
        }

        if (noResults) {
            const hasVisibleCards = clientCards.length > 0;
            const hasSearchTerm = searchInput && searchInput.value.trim() !== '';

            if (hasSearchTerm && !hasVisibleCards) {
                noResults.classList.remove('d-none');
            } else {
                noResults.classList.add('d-none');
            }
        }

        // Animation d'entrée
        clientCards.forEach((card, index) => {
            card.style.opacity = '0';
            card.style.transform = 'translateY(20px)';

            setTimeout(() => {
                card.style.transition = 'all 0.5s ease';
                card.style.opacity = '1';
                card.style.transform = 'translateY(0)';
            }, index * 100);
        });
    });
</script>

<?php require_once '../../includes/footer.php'; ?>