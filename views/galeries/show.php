<?php
require_once '../../config/config.php';
require_once '../../controller/GalerieController.php';
require_once __DIR__ . '/partials/media_list.php';

$pageTitle = 'Galerie client - DYM Rapport';
$baseUrl = '../..';
$extraHeadContent = <<<HTML
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/sweetalert2@11/dist/sweetalert2.min.css">
    <style>
        .avatar-circle-large {
            width: 80px;
            height: 80px;
            border-radius: 50%;
            background: linear-gradient(45deg, var(--primary), var(--secondary));
            color: white;
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: bold;
            font-size: 1.8rem;
        }

        .media-card {
            cursor: pointer;
            transition: all 0.3s ease;
        }

        .media-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 0.5rem 1rem rgba(0, 0, 0, 0.2) !important;
        }

                .media-card.selected {
            border: 2px solid var(--primary);
            box-shadow: 0 0 0 0.25rem rgba(13, 110, 253, 0.15);
        }

        .media-thumbnail {
            transition: transform 0.3s ease;
        }

        .media-card:hover .media-thumbnail {
            transform: scale(1.05);
        }

        .nav-tabs .nav-link {
            border: none;
            color: #6c757d;
            background: none;
            border-radius: 8px;
            margin-right: 10px;
        }

        .nav-tabs .nav-link.active {
            background: var(--primary);
            color: white;
        }

        .nav-tabs .nav-link:hover {
            background: var(--light);
            border-color: transparent;
        }

        .nav-tabs .nav-link.active:hover {
            background: var(--primary);
            color: white;
        }

        .bg-opacity-10 {
            background-color: rgba(var(--bs-bg-opacity-rgb), 0.1) !important;
        }

        #dossierList .list-group-item {
            border: none;
        }

        #dossierList .list-group-item-action {
            cursor: pointer;
        }

        #dossierList .list-group-item.active {
            background: var(--primary);
            color: #fff;
        }

        #dossierList .list-group-item .badge {
            font-size: 0.75rem;
        }

        .dossier-badge {
            background-color: #e9ecef;
            color: #495057;
            font-size: 0.75rem;
        }

        .dossier-owner-badge {
            font-size: 0.7rem;
            background-color: rgba(13, 110, 253, 0.08);
            color: #0d6efd;
        }

        .assign-to-dossier {
            white-space: nowrap;
        }

                .media-selection {
            position: absolute;
            top: 0.75rem;
            left: 0.75rem;
            z-index: 2;
        }

        .media-selection .form-check-input {
            width: 1.1rem;
            height: 1.1rem;
            cursor: pointer;
        }

        .delete-media-btn {
            white-space: nowrap;
        }

        .selection-toolbar .form-check-input {
            cursor: pointer;
        }
    </style>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11" defer></script>
HTML;

require_once '../../includes/header.php';

// Vérification de l'ID client
$clientIdParam = $_GET['client_id'] ?? null;
if (!$clientIdParam || !is_numeric($clientIdParam)) {
    header('Location: index.php');
    exit;
}
$clientId = (int) $clientIdParam;
$groupKeyParam = isset($_GET['group_key']) ? (string) $_GET['group_key'] : '';

// Initialisation du contrôleur
$galerieController = new GalerieController($pdo);

// Récupération des données
$client = null;
if ($groupKeyParam !== '') {
    $client = $galerieController->getClientGroupByKey($groupKeyParam);
}

if (!$client) {
    $client = $galerieController->getClientById($clientId);
}

if (!$client) {
    header('Location: index.php');
    exit;
}

$clientIds = $client['client_ids'] ?? [];
if (!is_array($clientIds) || empty($clientIds)) {
    $clientIds = [$client['id'] ?? $clientId];
}

$clientIds = array_map('intval', $clientIds);
$clientIds = array_values(array_unique(array_filter($clientIds, static fn (int $value): bool => $value > 0)));
$primaryClientId = (int) ($client['id'] ?? $clientId);
if (!in_array($primaryClientId, $clientIds, true)) {
    $clientIds[] = $primaryClientId;
}
sort($clientIds);

$secondaryClientIds = array_values(array_filter($clientIds, static fn (int $value): bool => $value !== $primaryClientId));

$galeries = $galerieController->getClientGalleries($clientIds);
$dossiers = $galerieController->getClientDossiers($clientIds);
$clientIdsJson = htmlspecialchars(json_encode($clientIds, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES), ENT_QUOTES);
?>

<div class="container mx-auto px-6 py-8 mt-5" data-client-id="<?= $primaryClientId ?>" data-client-ids='<?= $clientIdsJson ?>' data-initial-dossiers='<?= htmlspecialchars(json_encode($dossiers, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES), ENT_QUOTES); ?>'>
    <!-- Breadcrumb et navigation -->
    <div class="row mb-4">
        <div class="col-12">
            <nav aria-label="breadcrumb">
                <ol class="breadcrumb">
                    <li class="breadcrumb-item">
                        <a href="<?= rtrim($baseUrl, '/') ?>/views/galeries/index.php" class="text-decoration-none">
                            <i class="fas fa-images me-1"></i>Galeries
                        </a>
                    </li>
                    <li class="breadcrumb-item active" aria-current="page">
                        <?= sanitize($client['nom']) ?>
                    </li>
                </ol>
            </nav>
        </div>
    </div>

    <!-- En-tête client -->
    <div class="row mb-4">
        <div class="col-12">
            <div class="card border-0 shadow-sm">
                <div class="card-body">
                    <div class="row align-items-center">
                        <div class="col-md-8">
                            <div class="d-flex align-items-center">
                                <div class="avatar-circle-large me-4">
                                    <?= strtoupper(substr($client['nom'], 0, 2)) ?>
                                </div>
                                <div>
                                    <h1 class="h3 mb-1 fw-bold"><?= sanitize($client['nom']) ?></h1>
                                    <div class="text-muted">
                                        <i class="fas fa-phone me-2"></i><?= sanitize($client['telephone']) ?>
                                        <?php if ($client['email']): ?>
                                            <span class="mx-2">•</span>
                                            <i class="fas fa-envelope me-2"></i><?= sanitize($client['email']) ?>
                                        <?php endif; ?>
                                    </div>
                                    <div class="text-muted mt-1">
                                        <i class="fas fa-map-marker-alt me-2"></i><?= sanitize($client['localisation']) ?>
                                    </div>
                                    <?php if (!empty($secondaryClientIds)): ?>
                                        <div class="text-muted mt-2 small">
                                            <i class="fas fa-link me-1"></i>
                                            Cette galerie fusionne <?= count($clientIds) ?> fiches clients correspondantes.
                                        </div>
                                    <?php endif; ?>
                                    <div class="mt-2">
                                        <?php if ($client['en_chantier']): ?>
                                            <span class="badge bg-warning text-dark me-2">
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
                        </div>
                        <div class="col-md-4 text-md-end mt-3 mt-md-0">
                            <div class="row g-2">
                                <div class="col-4">
                                    <div class="text-center p-3 bg-primary bg-opacity-10 rounded">
                                        <div class="h4 mb-0 text-primary"><?= $client['nb_rapports'] ?></div>
                                        <small class="text-muted">Projets</small>
                                    </div>
                                </div>
                                <div class="col-4">
                                    <div class="text-center p-3 bg-success bg-opacity-10 rounded">
                                        <div class="h4 mb-0 text-success" data-client-medias-count><?= $client['nb_medias'] ?></div>
                                        <small class="text-muted">Médias</small>
                                    </div>
                                </div>
                                <div class="col-4">
                                    <div class="text-center p-3 bg-info bg-opacity-10 rounded">
                                        <div class="h4 mb-0 text-info"><?= $client['nb_photos'] ?></div>
                                        <small class="text-muted">Ouvrages</small>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="row">
        <div class="col-lg-3 mb-4">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-header border-0 bg-light d-flex justify-content-between align-items-center">
                    <div class="fw-bold">
                        <i class="fas fa-folder-tree me-2 text-primary"></i>Dossiers virtuels
                    </div>
                    <button class="btn btn-sm btn-outline-primary" data-bs-toggle="modal" data-bs-target="#dossierModal">
                        <i class="fas fa-plus me-1"></i>Nouveau
                    </button>
                </div>
                <div class="card-body p-0">
                    <div id="dossierList" class="list-group list-group-flush" data-client-id="<?= $primaryClientId ?>" data-client-ids='<?= $clientIdsJson ?>'></div>
                </div>
            </div>
        </div>
        <div class="col-lg-9">
            <?php if (empty($galeries)): ?>
                <div class="card border-0 shadow-sm">
                    <div class="card-body text-center py-5">
                        <i class="fas fa-folder-open text-muted" style="font-size: 4rem;"></i>
                        <h3 class="text-muted mt-4">Aucune galerie disponible</h3>
                        <p class="text-muted">Ce client n'a pas encore de médias ou ouvrages associés à ses rapports.</p>
                        <a href="<?= rtrim($baseUrl, '/') ?>/views/galeries/index.php" class="btn btn-primary mt-3">
                            <i class="fas fa-arrow-left me-2"></i>Retour aux galeries
                        </a>
                    </div>
                </div>
            <?php else: ?>
                <div class="card border-0 shadow-sm mb-4 d-none" data-global-selection-container>
                    <div class="card-body d-flex align-items-center justify-content-between flex-wrap gap-2 selection-toolbar"
                        data-global-selection-toolbar>
                        <div class="form-check mb-0">
                            <input class="form-check-input" type="checkbox" id="select-all-global"
                                data-global-select-all>
                            <label class="form-check-label" for="select-all-global">
                                Tout sélectionner
                            </label>
                        </div>
                        <div class="d-flex align-items-center gap-2">
                            <span class="small text-muted d-none" data-global-selection-count></span>
                            <button type="button" class="btn btn-sm btn-outline-primary d-none"
                                data-global-assign-selected>
                                <i class="fas fa-folder-plus me-1"></i>Ajouter au dossier
                            </button>
                            <button type="button" class="btn btn-sm btn-danger d-none" data-global-delete-selected>
                                <i class="fas fa-trash me-1"></i>Supprimer la sélection
                            </button>
                        </div>
                    </div>
                </div>
                <?php foreach ($galeries as $index => $rapport): ?>
                    <div class="mb-4">
                        <div class="card border-0 shadow-sm"
                            data-rapport-id="<?= (int) $rapport['id'] ?>"
                            data-rapport-client-id="<?= (int) $rapport['client_id'] ?>">
                            <div class="card-header border-0 bg-light">
                                <div class="d-flex flex-column flex-lg-row justify-content-between align-items-lg-center gap-3">
                                    <div>
                                        <h4 class="mb-1 fw-bold">
                                            <i class="fas fa-folder text-primary me-2"></i>
                                            <?= sanitize($rapport['code_projet']) ?>
                                        </h4>
                                        <small class="text-muted">
                                            Créé le <?= date('d/m/Y à H:i', strtotime($rapport['created_at'])) ?>
                                            <?php if ($rapport['version_visite'] > 0): ?>
                                                • Version visite <?= $rapport['version_visite'] ?>
                                            <?php endif; ?>
                                            <?php if ($rapport['niveau_projet']): ?>
                                                • Niveau <?= $rapport['niveau_projet'] ?>
                                            <?php endif; ?>
                                        </small>
                                    </div>
                                    <div class="d-flex flex-wrap gap-2 align-items-center justify-content-lg-end">
                                        <button type="button" class="btn btn-sm btn-primary btn-add-media"
                                            data-rapport-id="<?= (int) $rapport['id'] ?>"
                                            data-client-id="<?= (int) $rapport['client_id'] ?>">
                                            <i class="fas fa-upload me-1"></i>Ajouter des médias
                                        </button>
                                        <span class="badge bg-success" data-rapport-medias-count="<?= (int) $rapport['id'] ?>">
                                            <?= $rapport['nb_medias'] ?> média(s)
                                        </span>
                                        <span class="badge bg-info">
                                            <?= $rapport['nb_photos'] ?> ouvrage(s)
                                        </span>
                                        <span class="badge bg-secondary">
                                            <?= $rapport['nb_ouvrages'] ?> ouvrage(s)
                                        </span>
                                        <button type="button"
                                            class="btn btn-sm btn-outline-secondary d-flex align-items-center gap-1"
                                            data-rapport-toggle
                                            data-rapport-id="<?= (int) $rapport['id'] ?>"
                                            data-target="#rapport-body-<?= (int) $rapport['id'] ?>"
                                            aria-expanded="true"
                                            aria-controls="rapport-body-<?= (int) $rapport['id'] ?>"
                                            data-label-open="Replier"
                                            data-label-closed="Déplier">
                                            <i class="fas fa-chevron-up" data-rapport-toggle-icon></i>
                                            <span data-rapport-toggle-text>Replier</span>
                                        </button>
                                    </div>
                                </div>
                            </div>

                            <div class="card-body" id="rapport-body-<?= (int) $rapport['id'] ?>" data-rapport-body>
                                <?php
                                $hasMedias = !empty($rapport['medias']);
                                $hasPhotos = !empty($rapport['photos']);
                                ?>
                                <?php if ($hasMedias || $hasPhotos): ?>
                                    <ul class="nav nav-tabs border-0 mb-4" id="project-tabs-<?= $rapport['id'] ?>" role="tablist">
                                        <li class="nav-item" role="presentation">
                                            <button class="nav-link <?= $hasMedias || !$hasPhotos ? 'active' : '' ?> fw-bold"
                                                id="medias-tab-<?= $rapport['id'] ?>"
                                                data-bs-toggle="tab"
                                                data-bs-target="#medias-<?= $rapport['id'] ?>"
                                                type="button" role="tab">
                                                <i class="fas fa-file me-2"></i>
                                                Médias (<span data-rapport-medias-count-text="<?= (int) $rapport['id'] ?>"><?= count($rapport['medias']) ?></span>)
                                            </button>
                                        </li>
                                        <?php if ($hasPhotos): ?>
                                            <li class="nav-item" role="presentation">
                                                <button class="nav-link <?= !$hasMedias ? 'active' : '' ?> fw-bold"
                                                    id="photos-tab-<?= $rapport['id'] ?>"
                                                    data-bs-toggle="tab"
                                                    data-bs-target="#photos-<?= $rapport['id'] ?>"
                                                    type="button" role="tab">
                                                    <i class="fas fa-camera me-2"></i>
                                                    Ouvrages (<?= count($rapport['photos']) ?>)
                                                </button>
                                            </li>
                                        <?php endif; ?>
                                    </ul>

                                    <div class="tab-content" id="project-content-<?= $rapport['id'] ?>">
                                        <div class="tab-pane fade <?= $hasMedias || !$hasPhotos ? 'show active' : '' ?>"
                                            id="medias-<?= $rapport['id'] ?>"
                                            role="tabpanel"
                                            aria-labelledby="medias-tab-<?= $rapport['id'] ?>"
                                            data-rapport-medias-wrapper="<?= (int) $rapport['id'] ?>"
                                            data-rapport-client-id="<?= (int) $rapport['client_id'] ?>">
                                            <div class="d-flex align-items-center justify-content-between flex-wrap gap-2 mb-3 selection-toolbar d-none"
                                                data-rapport-selection-toolbar="<?= (int) $rapport['id'] ?>"
                                                data-rapport-client-id="<?= (int) $rapport['client_id'] ?>">
                                                <div class="form-check mb-0">
                                                    <input class="form-check-input" type="checkbox"
                                                        id="select-all-<?= (int) $rapport['id'] ?>"
                                                        data-rapport-select-all="<?= (int) $rapport['id'] ?>"
                                                        data-client-id="<?= (int) $rapport['client_id'] ?>">
                                                    <label class="form-check-label" for="select-all-<?= (int) $rapport['id'] ?>">
                                                        Tout sélectionner
                                                    </label>
                                                </div>
                                                <div class="d-flex align-items-center gap-2">
                                                    <span class="small text-muted d-none"
                                                        data-rapport-selection-count="<?= (int) $rapport['id'] ?>"></span>
                                                    <button type="button"
                                                        class="btn btn-sm btn-outline-primary d-none"
                                                        data-rapport-assign-selected="<?= (int) $rapport['id'] ?>"
                                                        data-client-id="<?= (int) $rapport['client_id'] ?>">
                                                        <i class="fas fa-folder-plus me-1"></i>Ajouter au dossier
                                                    </button>
                                                    <button type="button" class="btn btn-sm btn-danger d-none"
                                                        data-rapport-delete-selected="<?= (int) $rapport['id'] ?>"
                                                        data-client-id="<?= (int) $rapport['client_id'] ?>">
                                                        <i class="fas fa-trash me-1"></i>Supprimer la sélection
                                                    </button>
                                                </div>
                                            </div>
                                            <div data-rapport-medias-list="<?= (int) $rapport['id'] ?>">
                                                <?= renderGalerieMediaList($rapport['medias'], (int) $rapport['id'], (int) $rapport['client_id']) ?>
                                            </div>
                                        </div>

                                        <?php if ($hasPhotos): ?>
                                            <div class="tab-pane fade <?= empty($rapport['medias']) ? 'show active' : '' ?>"
                                                id="photos-<?= $rapport['id'] ?>"
                                                role="tabpanel"
                                                aria-labelledby="photos-tab-<?= $rapport['id'] ?>">
                                                <?php
                                                $photosByOuvrage = [];
                                                foreach ($rapport['photos'] as $photo) {
                                                    $photosByOuvrage[$photo['type_ouvrage']][] = $photo;
                                                }
                                                ?>
                                                <?php foreach ($photosByOuvrage as $typeOuvrage => $photos): ?>
                                                    <div class="mb-4">
                                                        <h5 class="mb-3">
                                                            <i class="fas fa-tools text-primary me-2"></i>
                                                            <?= ucfirst(sanitize($typeOuvrage)) ?>
                                                        </h5>
                                                        <div class="row g-3">
                                                            <?php foreach ($photos as $photo): ?>
                                                                <div class="col-lg-3 col-md-4 col-sm-6 gallery-item">
                                                                    <div class="card border-0 shadow-sm media-card"
                                                                        data-media-src="<?= sanitize($photo['chemin_fichier']) ?>"
                                                                        data-media-name="<?= sanitize($photo['designation_ouvrage']) ?>"
                                                                        data-media-type="image/jpeg"
                                                                        data-media-date="<?= date('d/m/Y H:i', strtotime($photo['created_at'])) ?>"
                                                                        data-media-ouvrage="<?= sanitize($photo['type_ouvrage']) ?>">
                                                                        <div class="position-relative overflow-hidden rounded-top">
                                                                            <img src="<?= sanitize($photo['chemin_fichier']) ?>"
                                                                                class="card-img-top media-thumbnail"
                                                                                alt="<?= sanitize($photo['designation_ouvrage']) ?>"
                                                                                style="height: 200px; object-fit: cover;">
                                                                            <div class="position-absolute top-0 end-0 m-2">
                                                                                <span class="badge bg-info bg-opacity-75">
                                                                                    Ouvrage
                                                                                </span>
                                                                            </div>
                                                                        </div>
                                                                        <div class="card-body p-3">
                                                                            <h6 class="card-title mb-1 text-truncate" title="<?= sanitize($photo['designation_ouvrage']) ?>">
                                                                                <?= sanitize($photo['designation_ouvrage']) ?>
                                                                            </h6>
                                                                            <small class="text-muted">
                                                                                <?= date('d/m/Y H:i', strtotime($photo['created_at'])) ?>
                                                                            </small>
                                                                            <?php if ($photo['description']): ?>
                                                                                <p class="small text-muted mt-1 mb-0">
                                                                                    <?= sanitize($photo['description']) ?>
                                                                                </p>
                                                                            <?php endif; ?>
                                                                        </div>
                                                                    </div>
                                                                </div>
                                                            <?php endforeach; ?>
                                                        </div>
                                                    </div>
                                                <?php endforeach; ?>
                                            </div>
                                        <?php endif; ?>
                                    </div>
                                <?php else: ?>
                                    <div class="text-center py-4">
                                        <i class="fas fa-folder-open text-muted fa-3x mb-3"></i>
                                        <h5 class="text-muted">Aucun média dans ce projet</h5>
                                    </div>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>

                <div class="text-center mt-4">
                    <a href="<?= rtrim($baseUrl, '/') ?>/views/galeries/index.php" class="btn btn-outline-primary">
                        <i class="fas fa-arrow-left me-2"></i>Retour aux galeries
                    </a>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<!-- Modal création/édition de dossier -->
<div class="modal fade" id="dossierModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog">
        <form class="modal-content" id="dossierForm">
            <div class="modal-header">
                <h5 class="modal-title">Nouveau dossier</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <input type="hidden" id="dossierId" name="dossier_id">
                <input type="hidden" id="dossierClientId" value="<?= (int) $clientId ?>">
                <div class="mb-3">
                    <label for="dossierTitre" class="form-label">Titre du dossier<span class="text-danger">*</span></label>
                    <input type="text" class="form-control" id="dossierTitre" required maxlength="191" placeholder="Ex. Sélection client">
                </div>
                <div class="mb-3">
                    <label for="dossierDescription" class="form-label">Description</label>
                    <textarea class="form-control" id="dossierDescription" rows="2" maxlength="500" placeholder="Ajoutez des notes pour retrouver rapidement les fichiers"></textarea>
                </div>
                <div class="row g-3">
                    <div class="col-md-6">
                        <label for="dossierCouleur" class="form-label">Couleur</label>
                        <input type="text" class="form-control" id="dossierCouleur" placeholder="#0052CC">
                        <div class="form-text">Format hexadécimal (#RRGGBB)</div>
                    </div>
                    <div class="col-md-6">
                        <label for="dossierIcone" class="form-label">Icône</label>
                        <input type="text" class="form-control" id="dossierIcone" placeholder="fas fa-folder-open">
                        <div class="form-text">Classe Font Awesome optionnelle</div>
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Annuler</button>
                <button type="submit" class="btn btn-primary">Enregistrer</button>
            </div>
        </form>
    </div>
</div>

<!-- Modal d'assignation à un dossier -->
<div class="modal fade" id="assignModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog">
        <form class="modal-content" id="assignForm">
            <div class="modal-header">
                <h5 class="modal-title">Ajouter aux dossiers</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <input type="hidden" id="assignItemId">
                <input type="hidden" id="assignItemType">
                <input type="hidden" id="assignClientId" value="<?= (int) $clientId ?>">
                <div id="assignBulkInfo" class="alert alert-info d-none mb-3"></div>
                <div id="assignDossierList" class="list-group"></div>
                <div id="assignEmptyMessage" class="alert alert-info mb-0 d-none">
                    Créez un dossier pour organiser vos fichiers, puis revenez ici pour y ajouter cet élément.
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Fermer</button>
                <button type="submit" class="btn btn-primary">Mettre à jour</button>
            </div>
        </form>
    </div>
</div>

<!-- Modal d'ajout de médias -->
<div class="modal fade" id="uploadMediaModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <form class="modal-content" id="uploadMediaForm" enctype="multipart/form-data">
            <div class="modal-header">
                <h5 class="modal-title">Ajouter des médias</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Fermer"></button>
            </div>
            <div class="modal-body">
                <input type="hidden" name="rapport_id" id="uploadMediaRapportId">
                <input type="hidden" name="media_id" id="uploadReplaceMediaId">
                <div class="mb-3">
                    <label for="uploadMediaInput" class="form-label">Sélectionner des fichiers</label>
                    <input type="file" class="form-control" name="medias[]" id="uploadMediaInput" multiple required>
                    <div id="uploadReplaceInfo" class="alert alert-warning d-none mt-3 mb-0 small" role="alert"></div>
                    <div id="uploadMediaHelpText" class="form-text">Tous les formats de fichiers sont acceptés.</div>
                </div>
                <div class="mb-3" id="uploadDossierGroup">
                    <label for="uploadDossierSelect" class="form-label">Ajouter automatiquement au dossier</label>
                    <select class="form-select" name="dossier_id" id="uploadDossierSelect">
                        <option value="">Ne pas associer</option>
                    </select>
                    <input type="hidden" name="dossier_owner_id" id="uploadDossierOwnerId">
                    <div id="uploadDossierHelper" class="form-text">Optionnel&nbsp;: les fichiers seront automatiquement ajoutés au dossier sélectionné.</div>
                    <div id="uploadDossierEmptyMessage" class="form-text text-muted d-none">Aucun dossier disponible pour ce client pour le moment.</div>
                </div>
                <div id="uploadMediaFeedback" class="alert alert-danger d-none" role="alert"></div>
                <div id="uploadMediaProgressWrapper" class="progress mt-3 d-none" style="height: 6px;">
                    <div id="uploadMediaProgressBar" class="progress-bar" role="progressbar" style="width: 0%;" aria-valuemin="0" aria-valuemax="100" aria-valuenow="0"></div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Annuler</button>
                <button type="submit" class="btn btn-primary">
                    <span class="default-label"><i class="fas fa-upload me-1"></i>Importer</span>
                    <span class="loading-label d-none">
                        <span class="spinner-border spinner-border-sm me-2" role="status" aria-hidden="true"></span>
                        Importation...
                    </span>
                </button>
            </div>
        </form>
    </div>
</div>

<!-- Modal pour affichage des médias -->
<div class="modal fade" id="mediaModal" tabindex="-1" aria-labelledby="mediaModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-xl modal-dialog-centered">
        <div class="modal-content border-0">
            <div class="modal-header border-0">
                <h5 class="modal-title" id="mediaModalLabel"></h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body text-center p-0">
                <div id="mediaContent"></div>
            </div>
            <div class="modal-footer border-0 justify-content-between">
                <div id="mediaInfo" class="text-start"></div>
                <div>
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">
                        Fermer
                    </button>
                    <a id="downloadMedia" href="#" download class="btn btn-primary">
                        <i class="fas fa-download me-2"></i>Télécharger
                    </a>
                </div>
            </div>
        </div>
    </div>
</div>

<script src="<?= htmlspecialchars(rtrim($baseUrl, '/'), ENT_QUOTES) ?>/assets/js/gallery/show.js"></script>
<?php require_once '../../includes/footer.php'; ?>
