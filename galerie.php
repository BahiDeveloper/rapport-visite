<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Vérifier si l'utilisateur est connecté
if (!isset($_SESSION['user']) || empty($_SESSION['user'])) {
    header('Location: login.php');
    exit;
}

require_once __DIR__ . '/config/config.php';

try {
    // Récupérer les filtres
    $clientId = isset($_GET['client_id']) ? intval($_GET['client_id']) : null;
    $rapportId = isset($_GET['rapport_id']) ? intval($_GET['rapport_id']) : null;
    $ouvrageId = isset($_GET['ouvrage_id']) ? intval($_GET['ouvrage_id']) : null;

    // Construire la requête SQL pour les photos
    $sql = "
        SELECT 
            p.id as photo_id,
            p.chemin_fichier,
            p.description,
            p.created_at,
            o.id as ouvrage_id,
            o.type_ouvrage,
            o.designation_ouvrage,
            r.id as rapport_id,
            r.code_projet,
            c.id as client_id,
            c.nom as client_nom,
            c.localisation as client_localisation
        FROM photos p
        JOIN ouvrages o ON p.ouvrage_id = o.id
        JOIN rapports r ON o.rapport_id = r.id
        JOIN clients1 c ON r.client_id = c.id
        WHERE 1=1
    ";

    $params = [];

    if ($clientId) {
        $sql .= " AND c.id = :client_id";
        $params['client_id'] = $clientId;
    }

    if ($rapportId) {
        $sql .= " AND r.id = :rapport_id";
        $params['rapport_id'] = $rapportId;
    }

    if ($ouvrageId) {
        $sql .= " AND o.id = :ouvrage_id";
        $params['ouvrage_id'] = $ouvrageId;
    }

    $sql .= " ORDER BY c.nom, r.code_projet, o.type_ouvrage, p.created_at DESC";

    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $photos = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // Récupérer la liste des clients pour le filtre
    $clientsSql = "
        SELECT DISTINCT c.id, c.nom, c.localisation, COUNT(DISTINCT p.id) as nb_photos
        FROM clients1 c
        JOIN rapports r ON c.id = r.client_id
        JOIN ouvrages o ON r.id = o.rapport_id
        JOIN photos p ON o.id = p.ouvrage_id
        GROUP BY c.id, c.nom, c.localisation
        ORDER BY c.nom
    ";
    $clientsStmt = $pdo->query($clientsSql);
    $clients = $clientsStmt->fetchAll(PDO::FETCH_ASSOC);

    // Récupérer les projets selon le client sélectionné
    $projetsSql = "
        SELECT DISTINCT r.id, r.code_projet, c.nom as client_nom, r.client_id
        FROM rapports r
        JOIN clients1 c ON r.client_id = c.id
        JOIN ouvrages o ON r.id = o.rapport_id
        JOIN photos p ON o.id = p.ouvrage_id
        WHERE 1=1
    ";
    $projetsParams = [];

    if ($clientId) {
        $projetsSql .= " AND c.id = :client_id";
        $projetsParams['client_id'] = $clientId;
    }

    $projetsSql .= " ORDER BY c.nom, r.code_projet";
    $projetsStmt = $pdo->prepare($projetsSql);
    $projetsStmt->execute($projetsParams);
    $projets = $projetsStmt->fetchAll(PDO::FETCH_ASSOC);

    // Récupérer les ouvrages selon le rapport sélectionné
    $ouvragesSql = "
        SELECT DISTINCT o.id, o.type_ouvrage, o.designation_ouvrage, o.rapport_id, r.code_projet
        FROM ouvrages o
        JOIN photos p ON o.id = p.ouvrage_id
        JOIN rapports r ON o.rapport_id = r.id
        WHERE 1=1
    ";
    $ouvragesParams = [];

    if ($rapportId) {
        $ouvragesSql .= " AND r.id = :rapport_id";
        $ouvragesParams['rapport_id'] = $rapportId;
    } elseif ($clientId) {
        $ouvragesSql .= " AND r.client_id = :client_id";
        $ouvragesParams['client_id'] = $clientId;
    }

    $ouvragesSql .= " ORDER BY r.code_projet, o.type_ouvrage";
    $ouvragesStmt = $pdo->prepare($ouvragesSql);
    $ouvragesStmt->execute($ouvragesParams);
    $ouvrages = $ouvragesStmt->fetchAll(PDO::FETCH_ASSOC);

    // Récupérer les médias liés aux rapports
    $mediaSql = "
        SELECT
            m.id as media_id,
            m.chemin_fichier,
            m.type_mime,
            m.nom_original,
            m.created_at,
            r.id as rapport_id,
            r.code_projet,
            c.id as client_id,
            c.nom as client_nom,
            c.localisation as client_localisation
        FROM medias m
        JOIN rapports r ON m.rapport_id = r.id
        JOIN clients1 c ON r.client_id = c.id
        WHERE 1=1
    ";
    $mediaParams = [];
    if ($clientId) {
        $mediaSql .= " AND c.id = :client_id";
        $mediaParams['client_id'] = $clientId;
    }
    if ($rapportId) {
        $mediaSql .= " AND r.id = :rapport_id";
        $mediaParams['rapport_id'] = $rapportId;
    }
    $mediaSql .= " ORDER BY c.nom, r.code_projet, m.created_at DESC";
    $mediaStmt = $pdo->prepare($mediaSql);
    $mediaStmt->execute($mediaParams);
    $medias = $mediaStmt->fetchAll(PDO::FETCH_ASSOC);

    // Grouper les médias
    $mediasGroupees = [];
    foreach ($medias as $media) {
        $cId = $media['client_id'];
        $rId = $media['rapport_id'];
        if (!isset($mediasGroupees[$cId])) {
            $mediasGroupees[$cId] = [
                'client_nom' => $media['client_nom'],
                'client_localisation' => $media['client_localisation'],
                'rapports' => []
            ];
        }
        if (!isset($mediasGroupees[$cId]['rapports'][$rId])) {
            $mediasGroupees[$cId]['rapports'][$rId] = [
                'code_projet' => $media['code_projet'],
                'medias' => []
            ];
        }
        $mediasGroupees[$cId]['rapports'][$rId]['medias'][] = $media;
    }
} catch (PDOException $e) {
    die("Erreur : " . $e->getMessage());
}

// Grouper les photos par client, projet et ouvrage
$photosGroupees = [];
foreach ($photos as $photo) {
    $clientId = $photo['client_id'];
    $rapportId = $photo['rapport_id'];
    $ouvrageId = $photo['ouvrage_id'];

    if (!isset($photosGroupees[$clientId])) {
        $photosGroupees[$clientId] = [
            'nom' => $photo['client_nom'],
            'localisation' => $photo['client_localisation'],
            'nb_photos' => 0,
            'projets' => []
        ];
    }

    if (!isset($photosGroupees[$clientId]['projets'][$rapportId])) {
        $photosGroupees[$clientId]['projets'][$rapportId] = [
            'code_projet' => $photo['code_projet'],
            'nb_photos' => 0,
            'ouvrages' => []
        ];
    }

    if (!isset($photosGroupees[$clientId]['projets'][$rapportId]['ouvrages'][$ouvrageId])) {
        $photosGroupees[$clientId]['projets'][$rapportId]['ouvrages'][$ouvrageId] = [
            'type_ouvrage' => $photo['type_ouvrage'],
            'designation_ouvrage' => $photo['designation_ouvrage'],
            'nb_photos' => 0,
            'photos' => []
        ];
    }

    $photosGroupees[$clientId]['projets'][$rapportId]['ouvrages'][$ouvrageId]['photos'][] = $photo;
    $photosGroupees[$clientId]['projets'][$rapportId]['ouvrages'][$ouvrageId]['nb_photos']++;
    $photosGroupees[$clientId]['projets'][$rapportId]['nb_photos']++;
    $photosGroupees[$clientId]['nb_photos']++;
}
?>

<?php
$pageTitle = 'Galerie Photos - Gestion des Ouvrages';
$extraCss = [
    'https://cdn.jsdelivr.net/npm/sweetalert2@11/dist/sweetalert2.min.css',
    'https://cdnjs.cloudflare.com/ajax/libs/lightbox2/2.11.3/css/lightbox.min.css',
    'assets/css/styles.css',
];
$extraHeadContent = <<<HTML
<!-- CSS Bootstrap -->
    <!-- Font Awesome -->
    <!-- SweetAlert2 CSS -->
    <!-- Google Fonts -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <!-- Lightbox CSS -->
    <!-- Styles spécifiques à la galerie -->

    <style>
        :root {
            --primary: #000000;
            --secondary: #333333;
            --accent: #666666;
            --light: #f5f5f5;
            --dark: #121212;
            --success: #28a745;
            --danger: #dc3545;
            --warning: #ffc107;
            --info: #17a2b8;
        }

        body {
            font-family: 'Poppins', sans-serif;
            background-color: #f8f9fa;
            color: var(--dark);
        }

        /* Container principal */
        .gallery-container {
            max-width: 1400px;
            margin: 0 auto;
            padding: 2rem;
        }

        /* En-tête */
        .gallery-header {
            margin-bottom: 2rem;
            text-align: center;
        }

        .gallery-header h1 {
            font-weight: 700;
            color: var(--primary);
            position: relative;
            padding-bottom: 15px;
        }

        .gallery-header h1:after {
            content: '';
            position: absolute;
            bottom: 0;
            left: 50%;
            transform: translateX(-50%);
            width: 80px;
            height: 4px;
            background: linear-gradient(90deg, var(--primary), var(--secondary));
            border-radius: 2px;
        }

        /* Section des filtres */
        .filter-section {
            background: white;
            padding: 2rem;
            border-radius: 15px;
            box-shadow: 0 5px 20px rgba(0, 0, 0, 0.08);
            margin-bottom: 2rem;
        }

        .filter-title {
            font-weight: 600;
            color: var(--primary);
            margin-bottom: 1.5rem;
            display: flex;
            align-items: center;
        }

        .filter-title i {
            margin-right: 0.5rem;
        }

        /* Statistiques */
        .stats-container {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 1.5rem;
            margin-bottom: 2rem;
        }

        .stat-card {
            background: white;
            padding: 1.5rem;
            border-radius: 15px;
            text-align: center;
            box-shadow: 0 3px 15px rgba(0, 0, 0, 0.06);
            transition: transform 0.3s ease;
        }

        .stat-card:hover {
            transform: translateY(-5px);
        }

        .stat-number {
            font-size: 2.5rem;
            font-weight: 700;
            color: var(--primary);
            margin-bottom: 0.5rem;
        }

        .stat-label {
            color: var(--accent);
            font-size: 0.9rem;
        }

        /* Accordéon des clients */
        .clients-accordion {
            margin-top: 2rem;
        }

        .accordion-item {
            border: none;
            margin-bottom: 1rem;
            border-radius: 15px;
            overflow: hidden;
            box-shadow: 0 3px 15px rgba(0, 0, 0, 0.06);
            transition: transform 0.3s ease;
        }

        .accordion-item:hover {
            transform: translateY(-3px);
            box-shadow: 0 5px 20px rgba(0, 0, 0, 0.1);
        }

        .accordion-button {
            background: linear-gradient(135deg, var(--primary), var(--secondary));
            color: white;
            font-weight: 600;
            padding: 1.2rem 1.5rem;
        }

        .accordion-button:not(.collapsed) {
            background: linear-gradient(135deg, var(--secondary), var(--accent));
            color: white;
        }

        .accordion-button::after {
            filter: brightness(0) invert(1);
        }

        .client-info {
            display: flex;
            justify-content: space-between;
            align-items: center;
            width: 100%;
        }

        .client-name {
            font-size: 1.2rem;
            font-weight: 600;
        }

        .client-stats {
            display: flex;
            gap: 2rem;
            align-items: center;
        }

        .client-stat {
            display: flex;
            align-items: center;
            gap: 0.5rem;
            color: rgba(255, 255, 255, 0.9);
            font-size: 0.9rem;
        }

        /* Contenu de l'accordéon */
        .accordion-body {
            background-color: white;
            padding: 0;
        }

        /* Projets */
        .project-section {
            border-bottom: 1px solid var(--light);
            padding: 1.5rem;
        }

        .project-section:last-child {
            border-bottom: none;
        }

        .project-header {
            background-color: var(--light);
            padding: 1rem 1.5rem;
            margin: -1.5rem -1.5rem 1rem -1.5rem;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .project-title {
            font-weight: 600;
            color: var(--secondary);
            margin: 0;
            display: flex;
            align-items: center;
        }

        .project-title i {
            margin-right: 0.5rem;
        }

        /* Ouvrages */
        .ouvrage-section {
            margin-bottom: 1.5rem;
            background-color: #f9f9f9;
            border-radius: 10px;
            padding: 1rem;
        }

        .ouvrage-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 1rem;
            padding-bottom: 0.5rem;
            border-bottom: 2px solid var(--light);
        }

        .ouvrage-title {
            font-weight: 500;
            color: var(--accent);
            margin: 0;
        }

        .ouvrage-count {
            background-color: var(--primary);
            color: white;
            padding: 0.2rem 0.8rem;
            border-radius: 20px;
            font-size: 0.85rem;
        }

        /* Grille de photos */
        .photo-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(200px, 1fr));
            gap: 1rem;
        }

        .photo-item {
            position: relative;
            overflow: hidden;
            border-radius: 10px;
            box-shadow: 0 3px 10px rgba(0, 0, 0, 0.1);
            transition: transform 0.3s ease;
            cursor: pointer;
        }

        .photo-item:hover {
            transform: translateY(-5px);
            box-shadow: 0 5px 20px rgba(0, 0, 0, 0.15);
        }

        .photo-item img {
            width: 100%;
            height: 200px;
            object-fit: cover;
        }

        .photo-overlay {
            position: absolute;
            bottom: 0;
            left: 0;
            right: 0;
            background: linear-gradient(to top, rgba(0, 0, 0, 0.8), transparent);
            color: white;
            padding: 1rem;
            transform: translateY(100%);
            transition: transform 0.3s ease;
        }

        .photo-item:hover .photo-overlay {
            transform: translateY(0);
        }

        .photo-description {
            font-size: 0.85rem;
            margin: 0;
        }

        .photo-date {
            font-size: 0.75rem;
            opacity: 0.8;
            margin-top: 0.25rem;
        }

        /* Médias */
        .media-section {
            margin-top: 1.5rem;
        }

        .media-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(200px, 1fr));
            gap: 1rem;
        }

        .media-item {
            position: relative;
            overflow: hidden;
            border-radius: 10px;
            box-shadow: 0 3px 10px rgba(0, 0, 0, 0.1);
            transition: transform 0.3s ease;
            cursor: pointer;
            background: white;
        }

        .media-item:hover {
            transform: translateY(-5px);
            box-shadow: 0 5px 20px rgba(0, 0, 0, 0.15);
        }

        .media-item img,
        .media-item video {
            width: 100%;
            height: 200px;
            object-fit: cover;
        }

        .media-item .file-icon {
            display: flex;
            align-items: center;
            justify-content: center;
            width: 100%;
            height: 200px;
            font-size: 4rem;
            color: var(--accent);
        }

        .media-overlay {
            position: absolute;
            bottom: 0;
            left: 0;
            right: 0;
            background: linear-gradient(to top, rgba(0, 0, 0, 0.8), transparent);
            color: white;
            padding: 1rem;
            transform: translateY(100%);
            transition: transform 0.3s ease;
        }

        .media-item:hover .media-overlay {
            transform: translateY(0);
        }

        .media-name {
            font-size: 0.85rem;
            margin: 0;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
        }

        .media-date {
            font-size: 0.75rem;
            opacity: 0.8;
            margin-top: 0.25rem;
        }

        .media-item .delete-btn {
            position: absolute;
            top: 10px;
            right: 10px;
            z-index: 2;
        }

        /* État vide */
        .empty-state {
            text-align: center;
            padding: 3rem;
            color: var(--accent);
        }

        .empty-state i {
            font-size: 4rem;
            margin-bottom: 1rem;
            opacity: 0.5;
        }

        /* Boutons */
        .btn-filter-reset {
            background: linear-gradient(135deg, var(--danger), #ff6b6b);
            color: white;
            border: none;
            padding: 0.6rem 1.5rem;
            border-radius: 25px;
            font-weight: 500;
            transition: all 0.3s ease;
        }

        .btn-filter-reset:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(0, 0, 0, 0.2);
        }

        .btn-expand-all {
            background: linear-gradient(135deg, var(--info), #5bc0de);
            color: white;
            border: none;
            padding: 0.5rem 1.2rem;
            border-radius: 20px;
            font-size: 0.9rem;
            transition: all 0.3s ease;
        }

        .btn-expand-all:hover {
            transform: translateY(-2px);
        }

        /* Responsive */
        @media (max-width: 768px) {
            .gallery-container {
                padding: 1rem;
            }

            .filter-section {
                padding: 1rem;
            }

            .photo-grid {
                grid-template-columns: repeat(auto-fill, minmax(150px, 1fr));
                gap: 0.75rem;
            }

            .photo-item img {
                height: 150px;
            }

            .client-stats {
                display: none;
            }

            .stats-container {
                grid-template-columns: repeat(2, 1fr);
                gap: 1rem;
            }
        }
    </style>
HTML;
include 'includes/header.php';
?>

<div class="gallery-container">
        <div class="gallery-header">
            <h1><i class="fas fa-images me-3"></i>Galerie Photos</h1>
            <p class="text-muted">Parcourez toutes les photos par client, projet et ouvrage</p>
        </div>

        <!-- Statistiques -->
        <div class="stats-container">
            <div class="stat-card">
                <div class="stat-number"><?php echo count($photos); ?></div>
                <div class="stat-label">Photos totales</div>
            </div>
            <div class="stat-card">
                <div class="stat-number"><?php echo count($clients); ?></div>
                <div class="stat-label">Clients</div>
            </div>
            <div class="stat-card">
                <div class="stat-number"><?php echo count($projets); ?></div>
                <div class="stat-label">Projets</div>
            </div>
            <div class="stat-card">
                <div class="stat-number"><?php echo count($ouvrages); ?></div>
                <div class="stat-label">Ouvrages</div>
            </div>
        </div>

        <!-- Filtres -->
        <div class="filter-section">
            <h3 class="filter-title"><i class="fas fa-filter"></i>Filtrer les photos</h3>
            <div class="row g-3">
                <div class="col-md-4">
                    <label for="filterClient" class="form-label">Client</label>
                    <select class="form-select" id="filterClient">
                        <option value="">Tous les clients</option>
                        <?php foreach ($clients as $client): ?>
                            <option value="<?php echo $client['id']; ?>"
                                <?php echo ($clientId == $client['id']) ? 'selected' : ''; ?>>
                                <?php echo htmlspecialchars($client['nom']); ?>
                                (<?php echo $client['nb_photos']; ?> photo<?php echo $client['nb_photos'] > 1 ? 's' : ''; ?>)
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-4">
                    <label for="filterProjet" class="form-label">Projet</label>
                    <select class="form-select" id="filterProjet">
                        <option value="">Tous les projets</option>
                        <?php foreach ($projets as $projet): ?>
                            <option value="<?php echo $projet['id']; ?>"
                                data-client-id="<?php echo $projet['client_id']; ?>"
                                <?php echo ($rapportId == $projet['id']) ? 'selected' : ''; ?>>
                                <?php echo htmlspecialchars($projet['code_projet']); ?> - <?php echo htmlspecialchars($projet['client_nom']); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-4">
                    <label for="filterOuvrage" class="form-label">Ouvrage</label>
                    <select class="form-select" id="filterOuvrage">
                        <option value="">Tous les ouvrages</option>
                        <?php foreach ($ouvrages as $ouvrage): ?>
                            <option value="<?php echo $ouvrage['id']; ?>"
                                data-rapport-id="<?php echo $ouvrage['rapport_id']; ?>"
                                <?php echo ($ouvrageId == $ouvrage['id']) ? 'selected' : ''; ?>>
                                <?php echo htmlspecialchars($ouvrage['type_ouvrage']); ?> - <?php echo htmlspecialchars($ouvrage['designation_ouvrage']); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>
            <div class="text-end mt-3">
                <a href="galerie.php" class="btn btn-filter-reset">
                    <i class="fas fa-times me-1"></i>Réinitialiser les filtres
                </a>
            </div>
        </div>

        <!-- Accordéon des photos groupées -->
        <div class="card">
            <div class="card-header d-flex flex-wrap justify-content-between align-items-center gap-2">
                <h5 class="mb-0"><i class="fas fa-camera me-2"></i>Photos par client</h5>
                <div class="d-flex align-items-center gap-2 ms-auto">
                    <div class="btn-group view-selector" role="group" aria-label="Mode d'affichage">
                        <button type="button" class="btn btn-outline-light active" data-view="grid-view" title="Vue grille"><i class="fas fa-th"></i></button>
                        <button type="button" class="btn btn-outline-light" data-view="list-view" title="Vue liste"><i class="fas fa-bars"></i></button>
                        <button type="button" class="btn btn-outline-light" data-view="masonry-view" title="Vue masonry"><i class="fas fa-grip-vertical"></i></button>
                        <button type="button" class="btn btn-outline-light" data-view="timeline-view" title="Vue chronologique"><i class="fas fa-stream"></i></button>
                        <button type="button" class="btn btn-outline-light" data-view="table-view" title="Vue tableau"><i class="fas fa-table"></i></button>
                    </div>
                    <button class="btn btn-expand-all" id="expandAllBtn">
                        <i class="fas fa-expand-alt me-1"></i>Tout afficher
                    </button>
                </div>
            </div>
            <div class="card-body p-0">
                <?php if (empty($photosGroupees)): ?>
                    <div class="empty-state">
                        <i class="fas fa-camera-retro"></i>
                        <h3>Aucune photo trouvée</h3>
                        <p>Aucune photo ne correspond aux critères de recherche.</p>
                    </div>
                <?php else: ?>
                    <div id="gallery" class="grid-view">
                        <div class="accordion clients-accordion" id="clientsAccordion">
                        <?php foreach ($photosGroupees as $clientId => $clientData): ?>
                            <div class="accordion-item">
                                <h2 class="accordion-header" id="heading<?php echo $clientId; ?>">
                                    <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse"
                                        data-bs-target="#collapse<?php echo $clientId; ?>"
                                        aria-expanded="false" aria-controls="collapse<?php echo $clientId; ?>">
                                        <div class="client-info">
                                            <div class="client-name">
                                                <i class="fas fa-user-tie me-2"></i>
                                                <?php echo htmlspecialchars($clientData['nom']); ?>
                                            </div>
                                            <div class="client-stats">
                                                <div class="client-stat">
                                                    <i class="fas fa-map-marker-alt"></i>
                                                    <?php echo htmlspecialchars($clientData['localisation']); ?>
                                                </div>
                                                <div class="client-stat">
                                                    <i class="fas fa-images"></i>
                                                    <?php echo $clientData['nb_photos']; ?> photos
                                                </div>
                                                <div class="client-stat">
                                                    <i class="fas fa-project-diagram"></i>
                                                    <?php echo count($clientData['projets']); ?> projets
                                                </div>
                                            </div>
                                        </div>
                                    </button>
                                </h2>
                                <div id="collapse<?php echo $clientId; ?>"
                                    class="accordion-collapse collapse"
                                    aria-labelledby="heading<?php echo $clientId; ?>"
                                    data-bs-parent="#clientsAccordion">
                                    <div class="accordion-body">
                                        <?php foreach ($clientData['projets'] as $rapportId => $projetData): ?>
                                            <div class="project-section">
                                                <div class="project-header">
                                                    <h4 class="project-title">
                                                        <i class="fas fa-folder-open"></i>
                                                        Projet: <?php echo htmlspecialchars($projetData['code_projet']); ?>
                                                    </h4>
                                                    <span class="badge bg-primary"><?php echo $projetData['nb_photos']; ?> photos</span>
                                                </div>

                                                <?php foreach ($projetData['ouvrages'] as $ouvrageId => $ouvrageData): ?>
                                                    <div class="ouvrage-section">
                                                        <div class="ouvrage-header">
                                                            <h5 class="ouvrage-title">
                                                                <i class="fas fa-tools me-2"></i>
                                                                <?php echo htmlspecialchars($ouvrageData['type_ouvrage']); ?> -
                                                                <?php echo htmlspecialchars($ouvrageData['designation_ouvrage']); ?>
                                                            </h5>
                                                            <span class="ouvrage-count"><?php echo $ouvrageData['nb_photos']; ?> photos</span>
                                                        </div>

                                                        <div class="photo-grid">
                                                            <?php foreach ($ouvrageData['photos'] as $photo): ?>
                                                                <div class="photo-item">
                                                                    <a href="<?php echo htmlspecialchars($photo['chemin_fichier']); ?>"
                                                                        data-lightbox="gallery-<?php echo $ouvrageId; ?>"
                                                                        data-title="<?php echo htmlspecialchars($photo['description']); ?>">
                                                                        <img src="<?php echo htmlspecialchars($photo['chemin_fichier']); ?>"
                                                                            alt="<?php echo htmlspecialchars($photo['description']); ?>">
                                                                        <div class="photo-overlay">
                                                                            <p class="photo-description">
                                                                                <?php echo htmlspecialchars($photo['description']); ?>
                                                                            </p>
                                                                            <p class="photo-date">
                                                                                <i class="fas fa-calendar-alt me-1"></i>
                                                                                <?php echo date('d/m/Y H:i', strtotime($photo['created_at'])); ?>
                                                                            </p>
                                                                        </div>
                                                                    </a>
                                                                </div>
                                                            <?php endforeach; ?>
                                                        </div>
                                                    </div>
                                                <?php endforeach; ?>

                                                <?php
                                                $rapportMedias = $mediasGroupees[$clientId]['rapports'][$rapportId]['medias'] ?? [];
                                                if (!empty($rapportMedias)):
                                                ?>
                                                    <div class="media-section">
                                                        <h5 class="media-title"><i class="fas fa-photo-video me-2"></i>Médias</h5>
                                                        <button class="btn btn-sm btn-danger mb-3 delete-selected">Supprimer la sélection</button>
                                                        <div class="media-grid">
                                                            <?php foreach ($rapportMedias as $media): ?>
                                                                <?php
                                                                    $iconClass = 'fa-file';
                                                                    if (strpos($media['type_mime'], 'pdf') !== false) {
                                                                        $iconClass = 'fa-file-pdf';
                                                                    } elseif (strpos($media['type_mime'], 'word') !== false || strpos($media['type_mime'], 'msword') !== false) {
                                                                        $iconClass = 'fa-file-word';
                                                                    } elseif (strpos($media['type_mime'], 'excel') !== false || strpos($media['type_mime'], 'spreadsheetml') !== false) {
                                                                        $iconClass = 'fa-file-excel';
                                                                    } elseif (strpos($media['type_mime'], 'powerpoint') !== false || strpos($media['type_mime'], 'presentationml') !== false) {
                                                                        $iconClass = 'fa-file-powerpoint';
                                                                    } elseif (strpos($media['type_mime'], 'zip') !== false) {
                                                                        $iconClass = 'fa-file-archive';
                                                                    }
                                                                ?>
                                                                <div class="media-item">
                                                                    <input type="checkbox" class="form-check-input media-checkbox" value="<?php echo $media['media_id']; ?>">
                                                                    <a href="<?php echo htmlspecialchars($media['chemin_fichier']); ?>" target="_blank">
                                                                        <?php if (strpos($media['type_mime'], 'image/') === 0): ?>
                                                                            <img src="<?php echo htmlspecialchars($media['chemin_fichier']); ?>" alt="<?php echo htmlspecialchars($media['nom_original']); ?>">
                                                                        <?php elseif (strpos($media['type_mime'], 'video/') === 0): ?>
                                                                            <video>
                                                                                <source src="<?php echo htmlspecialchars($media['chemin_fichier']); ?>" type="<?php echo htmlspecialchars($media['type_mime']); ?>">
                                                                            </video>
                                                                        <?php else: ?>
                                                                            <div class="file-icon"><i class="fas <?php echo $iconClass; ?>"></i></div>
                                                                        <?php endif; ?>
                                                                        <div class="media-overlay">
                                                                            <p class="media-name"><?php echo htmlspecialchars($media['nom_original']); ?></p>
                                                                            <p class="media-date"><i class="fas fa-calendar-alt me-1"></i><?php echo date('d/m/Y H:i', strtotime($media['created_at'])); ?></p>
                                                                        </div>
                                                                    </a>
                                                                    <button class="btn btn-sm btn-danger delete-btn" onclick="deleteMedia(<?php echo $media['media_id']; ?>)">Supprimer</button>
                                                                </div>
                                                            <?php endforeach; ?>
                                                        </div>
                                                    </div>
                                                <?php endif; ?>

                                            </div>
                                        <?php endforeach; ?>
                                    </div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                         </div>
                    </div>
                <?php endif; ?>
            </div>
        </div>

    </div>

    <!-- Scripts -->
    <script src="https://code.jquery.com/jquery-3.6.4.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/lightbox2/2.11.3/js/lightbox.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <script src="assets/js/gallery-view.js"></script>
    <script>
        $(document).ready(function() {
            // Configuration Lightbox
            lightbox.option({
                'resizeDuration': 200,
                'wrapAround': true,
                'albumLabel': 'Photo %1 sur %2'
            });

            // Filtrage en cascade
            const filterClient = $('#filterClient');
            const filterProjet = $('#filterProjet');
            const filterOuvrage = $('#filterOuvrage');

            // Sauvegarder toutes les options
            const allProjets = filterProjet.html();
            const allOuvrages = filterOuvrage.html();

            // Fonction pour filtrer les projets selon le client
            function filterProjetsByClient(clientId) {
                if (!clientId) {
                    filterProjet.html(allProjets);
                    filterProjet.val('');
                    filterOuvragesByProjet('');
                    return;
                }

                const firstOption = '<option value="">Tous les projets</option>';
                const filteredOptions = $(allProjets).filter(function() {
                    return $(this).val() === '' || $(this).data('client-id') == clientId;
                });

                filterProjet.html(firstOption);
                filterProjet.append(filteredOptions);
                filterProjet.val('');
                filterOuvragesByProjet('');
            }

            // Fonction pour filtrer les ouvrages selon le projet
            function filterOuvragesByProjet(projetId) {
                if (!projetId) {
                    // Si pas de projet sélectionné, montrer les ouvrages du client sélectionné
                    const selectedClientId = filterClient.val();
                    if (selectedClientId) {
                        // Filtrer par client
                        const firstOption = '<option value="">Tous les ouvrages</option>';
                        const projetsIds = [];
                        filterProjet.find('option').each(function() {
                            if ($(this).val()) {
                                projetsIds.push($(this).val());
                            }
                        });

                        const filteredOptions = $(allOuvrages).filter(function() {
                            const rapportId = $(this).data('rapport-id');
                            return $(this).val() === '' || projetsIds.indexOf(rapportId + '') !== -1;
                        });

                        filterOuvrage.html(firstOption);
                        filterOuvrage.append(filteredOptions);
                    } else {
                        filterOuvrage.html(allOuvrages);
                    }
                } else {
                    const firstOption = '<option value="">Tous les ouvrages</option>';
                    const filteredOptions = $(allOuvrages).filter(function() {
                        return $(this).val() === '' || $(this).data('rapport-id') == projetId;
                    });

                    filterOuvrage.html(firstOption);
                    filterOuvrage.append(filteredOptions);
                }
                filterOuvrage.val('');
            }

            // Événements de changement
            filterClient.on('change', function() {
                const clientId = $(this).val();
                filterProjetsByClient(clientId);
                applyFilters();
            });

            filterProjet.on('change', function() {
                const projetId = $(this).val();
                filterOuvragesByProjet(projetId);
                applyFilters();
            });

            filterOuvrage.on('change', function() {
                applyFilters();
            });

            // Fonction pour appliquer les filtres
            function applyFilters() {
                const clientId = filterClient.val();
                const projetId = filterProjet.val();
                const ouvrageId = filterOuvrage.val();

                let params = new URLSearchParams();
                if (clientId) params.append('client_id', clientId);
                if (projetId) params.append('rapport_id', projetId);
                if (ouvrageId) params.append('ouvrage_id', ouvrageId);

                const queryString = params.toString();
                window.location.href = 'galerie.php' + (queryString ? '?' + queryString : '');
            }

            // Bouton Tout afficher/Tout cacher
            $('#expandAllBtn').on('click', function() {
                const allCollapses = $('.accordion-collapse');
                const allButtons = $('.accordion-button');

                if ($(this).data('expanded')) {
                    // Tout cacher
                    allCollapses.removeClass('show');
                    allButtons.addClass('collapsed').attr('aria-expanded', 'false');
                    $(this).data('expanded', false);
                    $(this).html('<i class="fas fa-expand-alt me-1"></i>Tout afficher');
                } else {
                    // Tout afficher
                    allCollapses.addClass('show');
                    allButtons.removeClass('collapsed').attr('aria-expanded', 'true');
                    $(this).data('expanded', true);
                    $(this).html('<i class="fas fa-compress-alt me-1"></i>Tout cacher');
                }
            });

            // Initialiser les filtres en cascade au chargement
            const initialClientId = filterClient.val();
            const initialProjetId = filterProjet.val();

            if (initialClientId) {
                filterProjetsByClient(initialClientId);
                if (initialProjetId) {
                    filterProjet.val(initialProjetId);
                    filterOuvragesByProjet(initialProjetId);
                }
            }
        });

        function deleteMedia(mediaId) {
            Swal.fire({
                title: 'Supprimer ce média ?',
                icon: 'warning',
                showCancelButton: true,
                confirmButtonText: 'Oui, supprimer',
                cancelButtonText: 'Annuler'
            }).then((result) => {
                if (!result.isConfirmed) return;
                fetch('actions/delete_media.php', {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/x-www-form-urlencoded'
                        },
                        body: new URLSearchParams({
                            media_id: mediaId
                        })
                    })
                    .then(response => response.json())
                    .then(data => {
                        if (data.success) {
                            Swal.fire('Supprimé !', '', 'success').then(() => location.reload());
                        } else {
                            Swal.fire('Erreur', data.message || 'Erreur lors de la suppression', 'error');
                        }
                    });
            });
        }

        document.querySelectorAll('.delete-selected').forEach(button => {
            button.addEventListener('click', () => {
                const selected = Array.from(document.querySelectorAll('.media-checkbox:checked')).map(cb => cb.value);
                if (selected.length === 0) {
                    Swal.fire('Aucun média sélectionné', '', 'info');
                    return;
                }
                Swal.fire({
                    title: 'Supprimer les médias sélectionnés ?',
                    icon: 'warning',
                    showCancelButton: true,
                    confirmButtonText: 'Oui, supprimer',
                    cancelButtonText: 'Annuler'
                }).then((result) => {
                    if (!result.isConfirmed) return;
                    fetch('actions/delete_media.php', {
                            method: 'POST',
                            headers: {
                                'Content-Type': 'application/x-www-form-urlencoded'
                            },
                            body: new URLSearchParams({
                                media_ids: selected.join(',')
                            })
                        })
                        .then(response => response.json())
                        .then(data => {
                            if (data.success) {
                                Swal.fire('Supprimé !', '', 'success').then(() => location.reload());
                            } else {
                                Swal.fire('Erreur', data.message || 'Erreur lors de la suppression', 'error');
                            }
                        });
                });
            });
        });
    </script>
</body>

</html>