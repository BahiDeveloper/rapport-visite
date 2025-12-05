<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require_once __DIR__ . '/config/config.php';

try {
    // Requête pour récupérer tous les clients ayant des devis
    $query_clients = "
        SELECT 
            c.id as client_id,
            c.nom as nom_client,
            c.telephone,
            c.email,
            COUNT(d.id) as nombre_devis,
            MAX(d.date_devis) as dernier_devis,
            SUM(d.total_ttc) as montant_total
        FROM clients1 c
        JOIN devis d ON c.id = d.client_id
        GROUP BY c.id, c.nom, c.telephone, c.email
        ORDER BY MAX(d.date_devis) DESC
    ";
    
    $stmt_clients = $pdo->query($query_clients);
    $clients_list = $stmt_clients->fetchAll(PDO::FETCH_ASSOC);
    
    // Requête pour récupérer tous les devis avec plus d'informations
    $query_devis = "
        SELECT 
            d.id,
            d.client_id,
            d.code_devis,
            d.date_devis,
            d.statut,
            d.sous_total_ht,
            d.total_ttc,
            d.created_at,
            d.updated_at,
            r.code_projet as code_rapport,
            r.id as rapport_id,
            -- Vérifier s'il s'agit du seul devis pour ce rapport
            (SELECT COUNT(*) FROM devis d2 WHERE d2.rapport_id = d.rapport_id) as nombre_devis_rapport
        FROM devis d
        LEFT JOIN rapports r ON d.rapport_id = r.id
        ORDER BY d.date_devis DESC
    ";
    
    $stmt_devis = $pdo->query($query_devis);
    $all_devis = $stmt_devis->fetchAll(PDO::FETCH_ASSOC);
    
    // Organiser les devis par client
    $devis_by_client = [];
    foreach ($all_devis as $devis) {
        $client_id = $devis['client_id'];
        if (!isset($devis_by_client[$client_id])) {
            $devis_by_client[$client_id] = [];
        }
        $devis_by_client[$client_id][] = $devis;
    }

} catch (PDOException $e) {
    die("Erreur de connexion : " . $e->getMessage());
}
?>
<?php
$pageTitle = 'Gestion des Devis - DYM';
$extraCss = [
    'https://cdn.jsdelivr.net/npm/sweetalert2@11/dist/sweetalert2.min.css',
];
$extraHeadContent = <<<HTML
<!-- CSS Bootstrap -->
    <!-- CSS DataTables -->
    <!-- Font Awesome -->
    <!-- SweetAlert2 CSS -->
    <!-- Google Fonts -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <style>
        :root {
            --primary: #000000;           /* Noir principal */
            --secondary: #333333;         /* Gris foncé */
            --accent: #666666;            /* Gris moyen */
            --light: #f5f5f5;             /* Blanc cassé */
            --dark: #121212;              /* Noir profond */
            --success: #28a745;           /* Vert */
            --danger: #dc3545;            /* Rouge */
            --warning: #ffc107;           /* Jaune */
            --info: #17a2b8;              /* Bleu */
            --excel: #1d7f47;             /* Vert Excel */
        }
        
        body {
            font-family: 'Poppins', sans-serif;
            background-color: #ffffff;
            color: var(--dark);
            overflow-x: hidden;
        }
        
        /* Navbar styling */
        .navbar {
            background: linear-gradient(to right, #000000, #333333); 
            box-shadow: 0 4px 20px rgba(0, 0, 0, 0.15);
            padding: 0.8rem 1.5rem;
        }
        
        .navbar-brand {
            display: flex;
            align-items: center;
            font-weight: 600;
            font-size: 1.4rem;
            color: white !important;
        }
        
        .logo-site {
            max-width: 100px;
            margin-right: 15px;
        }
        
        .logo-site:hover {
            transform: scale(1.05);
        }
        
        .container {
            max-width: 1300px;
            padding: 2rem;
        }
        
        /* Main title */
        h1.display-4 {
            font-weight: 700;
            color: var(--primary);
            margin-bottom: 1.5rem;
            text-align: center;
            position: relative;
            padding-bottom: 15px;
        }
        
        h1.display-4:after {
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
        
        /* Card styling */
        .card {
            border: none;
            border-radius: 15px;
            overflow: hidden;
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.08);
            transition: transform 0.3s ease, box-shadow 0.3s ease;
        }
        
        .card:hover {
            transform: translateY(-5px);
            box-shadow: 0 15px 35px rgba(0, 0, 0, 0.12);
        }
        
        .card-header {
            background: linear-gradient(135deg, var(--primary), var(--secondary));
            color: white;
            font-size: 1.3rem;
            font-weight: 600;
            padding: 1.2rem 1.5rem;
            border: none;
        }
        
        .card-body {
            padding: 1.5rem;
        }
        
        /* Button styling */
        .btn {
            border-radius: 50px;
            padding: 0.6rem 1.5rem;
            font-weight: 500;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            transition: all 0.3s ease;
            box-shadow: 0 4px 10px rgba(0, 0, 0, 0.1);
        }
        
        .btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 6px 15px rgba(0, 0, 0, 0.15);
        }
        
        .btn-primary {
            background: linear-gradient(135deg, var(--primary), var(--secondary));
            border: none;
        }
        
        .btn-info {
            background: linear-gradient(135deg, var(--info), #5bc0de);
            border: none;
            color: white;
        }
        
        .btn-warning {
            background: linear-gradient(135deg, var(--warning), #ffdb6d);
            border: none;
            color: white;
        }
        
        .btn-danger {
            background: linear-gradient(135deg, var(--danger), #f56c6c);
            border: none;
        }
        
        .btn-success {
            background: linear-gradient(135deg, var(--success), #34ce57);
            border: none;
        }
        
        /* Style spécial pour le bouton Excel */
        .btn-excel {
            background: linear-gradient(135deg, var(--excel), #28a745);
            border: none;
            color: white;
        }
        
        .btn-excel:hover {
            background: linear-gradient(135deg, #155724, #1e6b3a);
            transform: translateY(-2px);
            color: white;
        }
        
        .btn-lg {
            padding: 0.8rem 2rem;
            font-size: 1rem;
        }
        
        .btn-sm {
            padding: 0.4rem 1rem;
            font-size: 0.8rem;
        }
        
        /* Table styling */
        .table {
            border-collapse: separate;
            border-spacing: 0 8px;
        }
        
        .table thead th {
            border: none;
            background-color: var(--light);
            color: var(--dark);
            font-weight: 600;
            text-transform: uppercase;
            font-size: 0.85rem;
            letter-spacing: 0.5px;
            padding: 15px;
        }
        
        .table tbody tr {
            background-color: white;
            box-shadow: 0 2px 10px rgba(0, 0, 0, 0.03);
            border-radius: 10px;
            margin-bottom: 10px;
            transition: transform 0.2s ease;
        }
        
        .table tbody tr:hover {
            transform: translateY(-3px);
            box-shadow: 0 5px 15px rgba(0, 0, 0, 0.08);
        }
        
        .table tbody td {
            border: none;
            padding: 15px;
            vertical-align: middle;
        }
        
        .table tbody td:first-child {
            border-top-left-radius: 10px;
            border-bottom-left-radius: 10px;
        }
        
        .table tbody td:last-child {
            border-top-right-radius: 10px;
            border-bottom-right-radius: 10px;
        }
        
        /* Status badge */
        .badge-status {
            display: inline-block;
            padding: 5px 10px;
            border-radius: 50px;
            font-size: 0.75rem;
            font-weight: 500;
        }
        
        .badge-brouillon {
            background-color: rgba(150, 150, 150, 0.2);
            color: var(--secondary);
        }
        
        .badge-encours {
            background-color: rgba(255, 193, 7, 0.2);
            color: var(--warning);
        }
        
        .badge-valide {
            background-color: rgba(40, 167, 69, 0.2);
            color: var(--success);
        }
        
        .badge-archive {
            background-color: rgba(23, 162, 184, 0.2);
            color: var(--info);
        }
        
        /* Actions button group */
        .btn-group-actions {
            display: flex;
            gap: 8px;
            flex-wrap: wrap;
        }
        
        /* Add new button */
        .btn-add-new {
            margin-bottom: 2rem;
            padding: 1rem 2rem;
            font-size: 1.1rem;
            display: inline-flex;
            align-items: center;
            gap: 10px;
            position: relative;
            overflow: hidden;
            z-index: 1;
        }
        
        .btn-add-new::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            width: 0%;
            height: 100%;
            background-color: rgba(255, 255, 255, 0.2);
            transition: width 0.4s ease;
            z-index: -1;
        }
        
        .btn-add-new:hover::before {
            width: 100%;
        }
        
        .btn-add-new i {
            font-size: 1.2rem;
        }
        
        /* Badge unique */
        .badge-unique {
            background: linear-gradient(135deg, var(--primary), var(--secondary));
            color: white;
            font-size: 0.7rem;
            padding: 3px 8px;
            border-radius: 12px;
            margin-left: 5px;
        }
        
        /* Tooltip personnalisé */
        .devis-tooltip {
            position: relative;
            cursor: help;
        }
        
        .devis-tooltip:hover::after {
            content: attr(data-tooltip);
            position: absolute;
            bottom: 125%;
            left: 50%;
            transform: translateX(-50%);
            background-color: var(--dark);
            color: white;
            padding: 8px 12px;
            border-radius: 8px;
            font-size: 0.8rem;
            white-space: nowrap;
            z-index: 1000;
            opacity: 0;
            animation: tooltipFadeIn 0.3s ease forwards;
        }
        
        @keyframes tooltipFadeIn {
            from { opacity: 0; transform: translateX(-50%) translateY(5px); }
            to { opacity: 1; transform: translateX(-50%) translateY(0); }
        }
        
        /* Animation pour les boutons d'export */
        .btn-export-animation {
            position: relative;
            overflow: hidden;
        }
        
        .btn-export-animation::before {
            content: '';
            position: absolute;
            top: 0;
            left: -100%;
            width: 100%;
            height: 100%;
            background: linear-gradient(90deg, transparent, rgba(255,255,255,0.3), transparent);
            transition: left 0.5s ease;
        }
        
        .btn-export-animation:hover::before {
            left: 100%;
        }
        
        /* Responsive adjustments */
        @media (max-width: 992px) {
            .btn-group-actions {
                flex-direction: column;
                width: 100%;
            }
            
            .btn-group-actions .btn {
                margin: 3px 0;
                width: 100%;
                justify-content: center;
            }
            
            h1.display-4 {
                font-size: 1.8rem;
            }
            
            .table tbody td {
                padding: 10px;
            }
            
            .container {
                padding: 1rem;
            }
        }
        
        @media (max-width: 576px) {
            .btn-group-actions .btn {
                font-size: 0.75rem;
                padding: 0.3rem 0.8rem;
            }
            
            .btn-group-actions .btn i {
                margin-right: 0.25rem;
            }
        }
        
        /* Indicateurs visuels pour les types d'export */
        /* .btn-pdf-indicator::after {
            content: 'PDF';
            position: absolute;
            top: -8px;
            right: -8px;
            background: #dc3545;
            color: white;
            font-size: 0.6rem;
            padding: 1px 4px;
            border-radius: 3px;
            font-weight: bold;
        }
        
        .btn-excel-indicator::after {
            content: 'XLS';
            position: absolute;
            top: -8px;
            right: -8px;
            background: #1d7f47;
            color: white;
            font-size: 0.6rem;
            padding: 1px 4px;
            border-radius: 3px;
            font-weight: bold;
        } */
        
        /* Améliorations pour l'accessibilité */
        .btn:focus {
            outline: 2px solid var(--primary);
            outline-offset: 2px;
        }
        
        /* Animation de chargement pour les exports */
        .btn-loading {
            position: relative;
            pointer-events: none;
        }
        
        .btn-loading::after {
            content: '';
            position: absolute;
            width: 16px;
            height: 16px;
            margin: auto;
            border: 2px solid transparent;
            border-top-color: #ffffff;
            border-radius: 50%;
            animation: spin 1s linear infinite;
        }
        
        @keyframes spin {
            0% { transform: rotate(0deg); }
            100% { transform: rotate(360deg); }
        }
    </style>
HTML;
include 'includes/header.php';
?>

<div class="container">
        <!-- Header Section -->
        <h1 class="display-4 mb-4">Gestion des Devis</h1>

        <!-- Messages de session -->
        <?php if (isset($_SESSION['success_message'])): ?>
            <div class="alert alert-success alert-dismissible fade show" role="alert">
                <i class="fas fa-check-circle me-2"></i> <?php echo $_SESSION['success_message']; ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>
            <?php unset($_SESSION['success_message']); ?>
        <?php endif; ?>
        
        <?php if (isset($_SESSION['error_message'])): ?>
            <div class="alert alert-danger alert-dismissible fade show" role="alert">
                <i class="fas fa-exclamation-circle me-2"></i> <?php echo $_SESSION['error_message']; ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>
            <?php unset($_SESSION['error_message']); ?>
        <?php endif; ?>

        <!-- Add New Button -->
        <div class="text-center my-4">
            <a href="devis.php" class="btn btn-primary btn-lg btn-add-new">
                <i class="fas fa-file-invoice-dollar"></i> Nouveau Devis
            </a>
        </div>

        <!-- Liste des Clients et leurs Devis -->
        <div class="row">
            <div class="col-12">
                <div class="card">
                    <div class="card-header d-flex justify-content-between align-items-center">
                        <span><i class="fas fa-users me-2"></i>Clients et leurs devis</span>
                        <div class="d-flex gap-2">
                            <button class="btn btn-sm btn-outline-light" id="exportAllBtn">
                                <i class="fas fa-download me-1"></i> Export Global
                            </button>
                            <button class="btn btn-sm btn-outline-light" id="expandAllBtn">
                                <i class="fas fa-expand-alt me-1"></i> Tout afficher
                            </button>
                        </div>
                    </div>
                    <div class="card-body">
                        <!-- Recherche et filtres -->
                        <div class="row mb-4">
                            <div class="col-md-6">
                                <div class="input-group">
                                    <span class="input-group-text"><i class="fas fa-search"></i></span>
                                    <input type="text" class="form-control" id="searchClient" placeholder="Rechercher un client...">
                                </div>
                            </div>
                            <div class="col-md-3">
                                <select class="form-select" id="filterStatus">
                                    <option value="">Tous les statuts</option>
                                    <option value="Brouillon">Brouillon</option>
                                    <option value="En cours">En cours</option>
                                    <option value="Validé">Validé</option>
                                    <option value="Archivé">Archivé</option>
                                </select>
                            </div>
                            <div class="col-md-3">
                                <select class="form-select" id="sortOrder">
                                    <option value="date_desc">Date (récent → ancien)</option>
                                    <option value="date_asc">Date (ancien → récent)</option>
                                    <option value="montant_desc">Montant (élevé → bas)</option>
                                    <option value="montant_asc">Montant (bas → élevé)</option>
                                    <option value="nombre_desc">Nombre de devis (élevé → bas)</option>
                                </select>
                            </div>
                        </div>
                        
                        <!-- Statistiques rapides -->
                        <div class="row mb-4">
                            <div class="col-md-3">
                                <div class="card bg-primary text-white">
                                    <div class="card-body text-center">
                                        <h5 class="card-title"><?php echo count($clients_list); ?></h5>
                                        <p class="card-text">Clients avec devis</p>
                                    </div>
                                </div>
                            </div>
                            <div class="col-md-3">
                                <div class="card bg-success text-white">
                                    <div class="card-body text-center">
                                        <h5 class="card-title"><?php echo count($all_devis); ?></h5>
                                        <p class="card-text">Total devis</p>
                                    </div>
                                </div>
                            </div>
                            <div class="col-md-3">
                                <div class="card bg-info text-white">
                                    <div class="card-body text-center">
                                        <h5 class="card-title"><?php echo number_format(array_sum(array_column($clients_list, 'montant_total')), 0, ',', ' '); ?> F</h5>
                                        <p class="card-text">Montant total</p>
                                    </div>
                                </div>
                            </div>
                            <div class="col-md-3">
                                <div class="card bg-warning text-white">
                                    <div class="card-body text-center">
                                        <h5 class="card-title"><?php echo count($clients_list) > 0 ? round(array_sum(array_column($clients_list, 'montant_total')) / count($clients_list), 0) : 0; ?> F</h5>
                                        <p class="card-text">Moyenne / client</p>
                                    </div>
                                </div>
                            </div>
                        </div>
                        
                        <!-- Liste accordéon des clients -->
                        <div class="accordion" id="clientsAccordion">
                            <?php if (empty($clients_list)): ?>
                                <div class="alert alert-info text-center">
                                    <i class="fas fa-info-circle me-2"></i> Aucun client avec des devis n'a été trouvé.
                                </div>
                            <?php else: ?>
                                <?php foreach ($clients_list as $index => $client): ?>
                                    <div class="accordion-item client-card mb-3" data-client-id="<?php echo $client['client_id']; ?>" data-nombre-devis="<?php echo $client['nombre_devis']; ?>" data-montant-total="<?php echo $client['montant_total']; ?>" data-dernier-devis="<?php echo strtotime($client['dernier_devis']); ?>">
                                        <h2 class="accordion-header" id="heading<?php echo $client['client_id']; ?>">
                                            <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#collapse<?php echo $client['client_id']; ?>" aria-expanded="false" aria-controls="collapse<?php echo $client['client_id']; ?>">
                                                <div class="d-flex justify-content-between align-items-center w-100">
                                                    <div>
                                                        <strong class="client-name"><i class="fas fa-user-tie me-2"></i><?php echo htmlspecialchars($client['nom_client']); ?></strong>
                                                        <span class="badge bg-primary ms-2 rounded-pill"><?php echo $client['nombre_devis']; ?> devis</span>
                                                    </div>
                                                    <div class="d-none d-md-flex">
                                                        <div class="me-4">
                                                            <i class="fas fa-phone-alt text-muted me-1"></i> <?php echo htmlspecialchars($client['telephone']); ?>
                                                        </div>
                                                        <div class="me-4">
                                                            <i class="fas fa-envelope text-muted me-1"></i> <?php echo htmlspecialchars($client['email']); ?>
                                                        </div>
                                                        <div class="me-4">
                                                            <i class="fas fa-calendar-alt text-muted me-1"></i> Dernier: <?php echo date('d/m/Y', strtotime($client['dernier_devis'])); ?>
                                                        </div>
                                                        <div>
                                                            <i class="fas fa-money-bill-wave text-success me-1"></i> <?php echo number_format($client['montant_total'], 0, ',', ' '); ?> F CFA
                                                        </div>
                                                    </div>
                                                </div>
                                            </button>
                                        </h2>
                                        <div id="collapse<?php echo $client['client_id']; ?>" class="accordion-collapse collapse" aria-labelledby="heading<?php echo $client['client_id']; ?>" data-bs-parent="#clientsAccordion">
                                            <div class="accordion-body">
                                                <!-- Informations mobiles (visibles uniquement sur petit écran) -->
                                                <div class="d-md-none mb-3">
                                                    <div class="mb-2">
                                                        <i class="fas fa-phone-alt text-muted me-1"></i> <?php echo htmlspecialchars($client['telephone']); ?>
                                                    </div>
                                                    <div class="mb-2">
                                                        <i class="fas fa-envelope text-muted me-1"></i> <?php echo htmlspecialchars($client['email']); ?>
                                                    </div>
                                                    <div class="mb-2">
                                                        <i class="fas fa-calendar-alt text-muted me-1"></i> Dernier: <?php echo date('d/m/Y', strtotime($client['dernier_devis'])); ?>
                                                    </div>
                                                    <div>
                                                        <i class="fas fa-money-bill-wave text-success me-1"></i> <?php echo number_format($client['montant_total'], 0, ',', ' '); ?> F CFA
                                                    </div>
                                                </div>
                                                
                                                <!-- Actions rapides pour ce client -->
                                                <div class="d-flex flex-wrap gap-2 mb-3">
                                                    <a href="devis.php?client_id=<?php echo $client['client_id']; ?>" class="btn btn-sm btn-primary">
                                                        <i class="fas fa-plus-circle me-1"></i> Nouveau devis
                                                    </a>
                                                    <button class="btn btn-sm btn-outline-danger btn-delete-selected" data-client-id="<?php echo $client['client_id']; ?>" style="display: none;">
                                                        <i class="fas fa-trash-alt me-1"></i> Supprimer la sélection
                                                    </button>
                                                    <button class="btn btn-sm btn-outline-primary btn-historique" data-client-id="<?php echo $client['client_id']; ?>">
                                                        <i class="fas fa-history me-1"></i> Historique complet
                                                    </button>
                                                    <button class="btn btn-sm btn-outline-success btn-export-client" data-client-id="<?php echo $client['client_id']; ?>">
                                                        <i class="fas fa-file-export me-1"></i> Exporter les devis
                                                    </button>
                                                </div>
                                                
                                                <!-- Tableau des devis pour ce client -->
                                                <?php if (isset($devis_by_client[$client['client_id']])): ?>
                                                    <div class="table-responsive">
                                                        <table class="table table-hover table-borderless devis-table">
                                                            <thead class="table-light">
                                                                <tr>
                                                                    <th width="40">
                                                                        <input type="checkbox" class="form-check-input select-all-devis" data-client-id="<?php echo $client['client_id']; ?>">
                                                                    </th>
                                                                    <th><i class="fas fa-hashtag me-1"></i>Code</th>
                                                                    <th><i class="fas fa-calendar-alt me-1"></i>Date</th>
                                                                    <th><i class="fas fa-file-alt me-1"></i>Rapport</th>
                                                                    <th><i class="fas fa-tag me-1"></i>Statut</th>
                                                                    <th><i class="fas fa-money-bill-wave me-1"></i>Montant</th>
                                                                    <th><i class="fas fa-cogs me-1"></i>Actions</th>
                                                                </tr>
                                                            </thead>
                                                            <tbody>
                                                                <?php foreach ($devis_by_client[$client['client_id']] as $devis): ?>
                                                                    <tr class="devis-row" data-statut="<?php echo $devis['statut']; ?>">
                                                                        <td>
                                                                            <input type="checkbox" class="form-check-input devis-checkbox" value="<?php echo $devis['id']; ?>" data-client-id="<?php echo $client['client_id']; ?>">
                                                                        </td>
                                                                        <td>
                                                                            <div class="devis-code">
                                                                                <i class="fas fa-file-invoice"></i>
                                                                                <?php echo htmlspecialchars($devis['code_devis']); ?>
                                                                                <?php if ($devis['rapport_id'] && $devis['nombre_devis_rapport'] == 1): ?>
                                                                                    <span class="badge-unique devis-tooltip" data-tooltip="Devis unique pour ce rapport">
                                                                                        <i class="fas fa-star"></i>
                                                                                    </span>
                                                                                <?php endif; ?>
                                                                            </div>
                                                                        </td>
                                                                        <td>
                                                                            <div class="date-created">
                                                                                <?php echo date('d/m/Y', strtotime($devis['date_devis'])); ?>
                                                                            </div>
                                                                        </td>
                                                                        <td>
                                                                            <?php if ($devis['rapport_id']): ?>
                                                                                <a href="edit_rapport.php?id=<?php echo $devis['rapport_id']; ?>" class="text-decoration-none">
                                                                                    <i class="fas fa-file-alt me-1"></i>
                                                                                    <?php echo htmlspecialchars($devis['code_rapport']); ?>
                                                                                </a>
                                                                            <?php else: ?>
                                                                                <span class="text-muted"><i class="fas fa-times me-1"></i> Aucun</span>
                                                                            <?php endif; ?>
                                                                        </td>
                                                                        <td>
                                                                            <?php 
                                                                                $status_class = '';
                                                                                switch ($devis['statut']) {
                                                                                    case 'Brouillon':
                                                                                        $status_class = 'badge-brouillon';
                                                                                        break;
                                                                                    case 'En cours':
                                                                                        $status_class = 'badge-encours';
                                                                                        break;
                                                                                    case 'Validé':
                                                                                        $status_class = 'badge-valide';
                                                                                        break;
                                                                                    case 'Archivé':
                                                                                        $status_class = 'badge-archive';
                                                                                        break;
                                                                                }
                                                                            ?>
                                                                            <span class="badge-status <?php echo $status_class; ?>">
                                                                                <?php echo htmlspecialchars($devis['statut']); ?>
                                                                            </span>
                                                                        </td>
                                                                        <td>
                                                                            <div class="price">
                                                                                <?php echo number_format($devis['total_ttc'], 0, ',', ' '); ?> F CFA
                                                                            </div>
                                                                        </td>
                                                                        <td>
                                                                            <div class="btn-group-actions">
                                                                                <?php if ($devis['rapport_id']): ?>
                                                                                    <!-- Pour les devis avec rapport, charger avec le rapport_id -->
                                                                                    <a href="devis.php?rapport_id=<?php echo $devis['rapport_id']; ?>" class="btn btn-warning btn-sm devis-tooltip" data-tooltip="Modifier ce devis">
                                                                                        <i class="fas fa-edit me-1"></i>
                                                                                    </a>
                                                                                <?php else: ?>
                                                                                    <!-- Pour les devis sans rapport, utiliser devis_id -->
                                                                                    <a href="devis.php?devis_id=<?php echo $devis['id']; ?>" class="btn btn-warning btn-sm devis-tooltip" data-tooltip="Modifier ce devis">
                                                                                        <i class="fas fa-edit me-1"></i>
                                                                                    </a>
                                                                                <?php endif; ?>
                                                                                <a href="controller/generer_devis_pdf.php?id=<?php echo $devis['id']; ?>" target="_blank" class="btn btn-info btn-sm devis-tooltip btn-export-animation btn-pdf-indicator" data-tooltip="Télécharger PDF">
                                                                                    <i class="fas fa-file-pdf me-1"></i>
                                                                                </a>
                                                                                <a href="controller/generer_devis_excel.php?id=<?php echo $devis['id']; ?>" class="btn btn-excel btn-sm devis-tooltip btn-export-animation btn-excel-indicator" data-tooltip="Télécharger Excel" onclick="showExportProgress(this)">
                                                                                    <i class="fas fa-file-excel me-1"></i>
                                                                                </a>
                                                                                <button onclick="confirmerSuppression(<?php echo $devis['id']; ?>)" class="btn btn-danger btn-sm devis-tooltip" data-tooltip="Supprimer ce devis">
                                                                                    <i class="fas fa-trash-alt"></i>
                                                                                </button>
                                                                                <?php if ($devis['rapport_id'] && $devis['nombre_devis_rapport'] == 1): ?>
                                                                                    <a href="devis.php?rapport_id=<?php echo $devis['rapport_id']; ?>&copy=1" class="btn btn-success btn-sm devis-tooltip" data-tooltip="Dupliquer comme nouveau devis">
                                                                                        <i class="fas fa-copy"></i>
                                                                                    </a>
                                                                                <?php endif; ?>
                                                                            </div>
                                                                        </td>
                                                                    </tr>
                                                                <?php endforeach; ?>
                                                            </tbody>
                                                        </table>
                                                    </div>
                                                <?php else: ?>
                                                    <div class="alert alert-info">Aucun devis trouvé pour ce client.</div>
                                                <?php endif; ?>
                                            </div>
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Scripts -->
    <!-- jQuery d'abord -->
    <script src="https://code.jquery.com/jquery-3.6.4.min.js"></script>
    <!-- Puis DataTables -->
    <script src="https://cdn.datatables.net/1.13.6/js/jquery.dataTables.min.js"></script>
    <script src="https://cdn.datatables.net/1.13.6/js/dataTables.bootstrap5.min.js"></script>
    <!-- Puis Bootstrap -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <!-- SweetAlert2 JS -->
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

    <script>
        // Script pour la gestion des clients et des devis
        $(document).ready(function() {
            // Gestion des cases à cocher pour la sélection multiple
            $('.select-all-devis').on('change', function() {
                const clientId = $(this).data('client-id');
                const isChecked = $(this).prop('checked');
                $(`.devis-checkbox[data-client-id="${clientId}"]`).prop('checked', isChecked);
                updateDeleteButton(clientId);
            });
            
            // Gestion des cases à cocher individuelles
            $('.devis-checkbox').on('change', function() {
                const clientId = $(this).data('client-id');
                updateDeleteButton(clientId);
                updateSelectAllCheckbox(clientId);
            });
            
            // Mise à jour du checkbox "Tout sélectionner"
            function updateSelectAllCheckbox(clientId) {
                const totalCheckboxes = $(`.devis-checkbox[data-client-id="${clientId}"]`).length;
                const checkedCheckboxes = $(`.devis-checkbox[data-client-id="${clientId}"]:checked`).length;
                const selectAllCheckbox = $(`.select-all-devis[data-client-id="${clientId}"]`);
                
                if (checkedCheckboxes === 0) {
                    selectAllCheckbox.prop('checked', false);
                    selectAllCheckbox.prop('indeterminate', false);
                } else if (checkedCheckboxes === totalCheckboxes) {
                    selectAllCheckbox.prop('checked', true);
                    selectAllCheckbox.prop('indeterminate', false);
                } else {
                    selectAllCheckbox.prop('checked', false);
                    selectAllCheckbox.prop('indeterminate', true);
                }
            }
            
            // Afficher/masquer le bouton de suppression multiple
            function updateDeleteButton(clientId) {
                const selectedCount = $(`.devis-checkbox[data-client-id="${clientId}"]:checked`).length;
                const deleteButton = $(`.btn-delete-selected[data-client-id="${clientId}"]`);
                
                if (selectedCount > 0) {
                    deleteButton.show();
                    deleteButton.text(`Supprimer (${selectedCount})`);
                    deleteButton.prepend('<i class="fas fa-trash-alt me-1"></i>');
                } else {
                    deleteButton.hide();
                }
            }
            
            // Gestion de la suppression multiple
            $('.btn-delete-selected').on('click', function() {
                const clientId = $(this).data('client-id');
                const selectedIds = [];
                
                $(`.devis-checkbox[data-client-id="${clientId}"]:checked`).each(function() {
                    selectedIds.push($(this).val());
                });
                
                if (selectedIds.length === 0) {
                    Swal.fire({
                        icon: 'warning',
                        title: 'Aucune sélection',
                        text: 'Veuillez sélectionner au moins un devis à supprimer.'
                    });
                    return;
                }
                
                Swal.fire({
                    title: '<i class="fas fa-trash-alt text-danger me-3"></i>Supprimer les devis sélectionnés?',
                    html: `Vous êtes sur le point de supprimer ${selectedIds.length} devis. Cette action est irréversible.`,
                    icon: 'warning',
                    showCancelButton: true,
                    confirmButtonColor: '#dc3545',
                    cancelButtonColor: '#6c757d',
                    confirmButtonText: '<i class="fas fa-trash-alt me-2"></i>Oui, supprimer!',
                    cancelButtonText: '<i class="fas fa-ban me-2"></i>Annuler',
                    showLoaderOnConfirm: true,
                    preConfirm: async () => {
                        try {
                            const response = await $.ajax({
                                url: 'controller/delete_devis.php',
                                type: 'POST',
                                data: { devis_ids: selectedIds },
                                dataType: 'json'
                            });
                            
                            if (response.success) {
                                return response;
                            } else {
                                throw new Error(response.message);
                            }
                        } catch (error) {
                            Swal.showValidationMessage(`Erreur: ${error.message || error}`);
                            return false;
                        }
                    },
                    allowOutsideClick: () => !Swal.isLoading()
                }).then((result) => {
                    if (result.isConfirmed && result.value.success) {
                        Swal.fire({
                            icon: 'success',
                            title: 'Suppression réussie!',
                            text: result.value.message,
                            timer: 2000,
                            showConfirmButton: false
                        }).then(() => {
                            location.reload();
                        });
                    }
                });
            });
            
            // Filtrage des clients par recherche
            $('#searchClient').on('keyup', function() {
                const searchTerm = $(this).val().toLowerCase();
                
                $('.client-card').each(function() {
                    const clientName = $(this).find('.client-name').text().toLowerCase();
                    
                    if (clientName.includes(searchTerm)) {
                        $(this).show();
                    } else {
                        $(this).hide();
                    }
                });
            });
            
            // Filtrage par statut de devis
            $('#filterStatus').on('change', function() {
                const selectedStatus = $(this).val();
                
                if (selectedStatus === '') {
                    // Afficher tous les devis
                    $('.devis-row').show();
                    $('.client-card').show();
                } else {
                    // Pour chaque client, vérifier s'il a au moins un devis correspondant
                    $('.client-card').each(function() {
                        const clientId = $(this).data('client-id');
                        const devisRows = $(this).find('.devis-row');
                        
                        // Masquer tous les devis d'abord
                        devisRows.hide();
                        
                        // Afficher seulement les devis avec le statut sélectionné
                        const matchingDevis = devisRows.filter(function() {
                            return $(this).data('statut') === selectedStatus;
                        });
                        
                        matchingDevis.show();
                        
                        // Si aucun devis ne correspond, masquer le client
                        if (matchingDevis.length === 0) {
                            $(this).hide();
                        } else {
                            $(this).show();
                        }
                    });
                }
            });
            
            // Tri des clients
            $('#sortOrder').on('change', function() {
                const sortValue = $(this).val();
                const clientsContainer = $('#clientsAccordion');
                const clients = clientsContainer.find('.client-card').get();
                
                clients.sort(function(a, b) {
                    switch(sortValue) {
                        case 'date_desc':
                            return $(b).data('dernier-devis') - $(a).data('dernier-devis');
                        case 'date_asc':
                            return $(a).data('dernier-devis') - $(b).data('dernier-devis');
                        case 'montant_desc':
                            return $(b).data('montant-total') - $(a).data('montant-total');
                        case 'montant_asc':
                            return $(a).data('montant-total') - $(b).data('montant-total');
                        case 'nombre_desc':
                            return $(b).data('nombre-devis') - $(a).data('nombre-devis');
                        default:
                            return 0;
                    }
                });
                
                $.each(clients, function(index, client) {
                    clientsContainer.append(client);
                });
            });
            
            // Bouton pour tout afficher/cacher
            $('#expandAllBtn').on('click', function() {
                const allCollapses = $('.accordion-collapse');
                const allButtons = $('.accordion-button');
                
                if ($(this).data('expanded')) {
                    // Tout cacher
                    allCollapses.removeClass('show');
                    allButtons.addClass('collapsed').attr('aria-expanded', 'false');
                    $(this).data('expanded', false);
                    $(this).html('<i class="fas fa-expand-alt me-1"></i> Tout afficher');
                } else {
                    // Tout afficher
                    allCollapses.addClass('show');
                    allButtons.removeClass('collapsed').attr('aria-expanded', 'true');
                    $(this).data('expanded', true);
                    $(this).html('<i class="fas fa-compress-alt me-1"></i> Tout cacher');
                }
            });
            
            // Export global de tous les devis
            $('#exportAllBtn').on('click', function() {
                Swal.fire({
                    title: 'Export Global',
                    text: 'Choisissez le format d\'export pour tous les devis',
                    icon: 'question',
                    showCancelButton: true,
                    confirmButtonText: '<i class="fas fa-file-excel me-2"></i>Excel',
                    cancelButtonText: '<i class="fas fa-ban me-2"></i>Annuler',
                    confirmButtonColor: '#1d7f47',
                    cancelButtonColor: '#6c757d'
                }).then((result) => {
                    if (result.isConfirmed) {
                        // Rediriger vers l'export global Excel
                        window.location.href = 'controller/export_global_excel.php';
                    }
                });
            });
            
            // Export des devis d'un client spécifique
            $('.btn-export-client').on('click', function() {
                const clientId = $(this).data('client-id');
                const clientName = $(this).closest('.accordion-item').find('.client-name').text().trim();
                
                Swal.fire({
                    title: 'Export Client',
                    text: `Exporter tous les devis de ${clientName}`,
                    icon: 'question',
                    showCancelButton: true,
                    confirmButtonText: '<i class="fas fa-file-excel me-2"></i>Excel',
                    cancelButtonText: '<i class="fas fa-ban me-2"></i>Annuler',
                    confirmButtonColor: '#1d7f47',
                    cancelButtonColor: '#6c757d'
                }).then((result) => {
                    if (result.isConfirmed) {
                        window.location.href = `controller/export_client_excel.php?client_id=${clientId}`;
                    }
                });
            });
            
            // Historique complet d'un client
            $('.btn-historique').on('click', function() {
                const clientId = $(this).data('client-id');
                const clientName = $(this).closest('.accordion-item').find('.client-name').text().trim();
                
                Swal.fire({
                    title: 'Historique Client',
                    text: `Afficher l'historique complet de ${clientName}`,
                    icon: 'info',
                    showCancelButton: true,
                    confirmButtonText: '<i class="fas fa-eye me-2"></i>Voir',
                    cancelButtonText: '<i class="fas fa-ban me-2"></i>Annuler',
                    confirmButtonColor: '#17a2b8',
                    cancelButtonColor: '#6c757d'
                }).then((result) => {
                    if (result.isConfirmed) {
                        window.open(`historique_client.php?client_id=${clientId}`, '_blank');
                    }
                });
            });
        });

        // Fonction pour afficher l'animation de chargement lors de l'export
        function showExportProgress(button) {
            const originalContent = button.innerHTML;
            button.classList.add('btn-loading');
            button.innerHTML = '<i class="fas fa-spinner fa-spin me-1"></i>Export...';
            button.style.pointerEvents = 'none';
            
            // Notification de succès après un délai
            setTimeout(() => {
                button.classList.remove('btn-loading');
                button.innerHTML = originalContent;
                button.style.pointerEvents = 'auto';
                
                // Toast de succès
                Swal.fire({
                    toast: true,
                    position: 'top-end',
                    icon: 'success',
                    title: 'Export Excel terminé!',
                    showConfirmButton: false,
                    timer: 3000,
                    timerProgressBar: true
                });
            }, 2000);
        }

        // Fonction pour confirmer la suppression
        function confirmerSuppression(id) {
            Swal.fire({
                title: '<i class="fas fa-trash-alt text-danger me-3"></i>Êtes-vous sûr?',
                html: 'Cette action supprimera définitivement ce devis.<br><small class="text-muted">Cette action est irréversible.</small>',
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#dc3545',
                cancelButtonColor: '#6c757d',
                confirmButtonText: '<i class="fas fa-trash-alt me-2"></i>Oui, supprimer!',
                cancelButtonText: '<i class="fas fa-ban me-2"></i>Annuler',
                backdrop: `rgba(41, 50, 65, 0.4)`,
                showClass: {
                    popup: 'animate__animated animate__fadeInDown'
                },
                hideClass: {
                    popup: 'animate__animated animate__fadeOutUp'
                },
                customClass: {
                    confirmButton: 'btn btn-danger',
                    cancelButton: 'btn btn-secondary'
                },
                buttonsStyling: false
            }).then((result) => {
                if (result.isConfirmed) {
                    // Animation de chargement
                    Swal.fire({
                        title: 'Suppression en cours',
                        html: '<div class="d-flex justify-content-center align-items-center"><div class="spinner-border text-danger me-3" role="status"></div>Veuillez patienter...</div>',
                        allowOutsideClick: false,
                        showConfirmButton: false,
                        didOpen: () => {
                            Swal.showLoading();
                        }
                    });
                    
                    // Redirection après un court délai pour l'effet visuel
                    setTimeout(() => {
                        window.location.href = 'controller/delete_devis.php?id=' + id;
                    }, 1000);
                }
            });
        }
        
        // Améliorer l'expérience utilisateur avec des animations
        $(document).ready(function() {
            // Animation pour les cartes statistiques
            $('.card').each(function(index) {
                $(this).css('animation-delay', (index * 0.1) + 's');
                $(this).addClass('animate__animated animate__fadeInUp');
            });
            
            // Effet de survol pour les lignes de devis
            $('.devis-row').hover(
                function() {
                    $(this).addClass('shadow-sm');
                    $(this).find('.btn-group-actions .btn').addClass('btn-sm-hover');
                },
                function() {
                    $(this).removeClass('shadow-sm');
                    $(this).find('.btn-group-actions .btn').removeClass('btn-sm-hover');
                }
            );
            
            // Animation pour les tooltips
            $('[data-tooltip]').hover(
                function() {
                    $(this).addClass('tooltip-active');
                },
                function() {
                    $(this).removeClass('tooltip-active');
                }
            );
            
            // Compteur animé pour les statistiques
            $('.card-title').each(function() {
                const $this = $(this);
                const countTo = parseInt($this.text().replace(/[^\d]/g, ''));
                
                if (countTo && countTo > 0) {
                    $({ countNum: 0 }).animate({
                        countNum: countTo
                    }, {
                        duration: 2000,
                        easing: 'linear',
                        step: function() {
                            const formattedNumber = Math.floor(this.countNum).toLocaleString();
                            if ($this.text().includes('F')) {
                                $this.text(formattedNumber + ' F');
                            } else {
                                $this.text(formattedNumber);
                            }
                        },
                        complete: function() {
                            const finalNumber = countTo.toLocaleString();
                            if ($this.text().includes('F')) {
                                $this.text(finalNumber + ' F');
                            } else {
                                $this.text(finalNumber);
                            }
                        }
                    });
                }
            });
        });
        
        // Gestion responsive des boutons d'action
        function adjustActionButtons() {
            if (window.innerWidth < 768) {
                $('.btn-group-actions').addClass('btn-group-vertical');
                $('.btn-group-actions .btn').removeClass('btn-sm').addClass('btn-xs');
            } else {
                $('.btn-group-actions').removeClass('btn-group-vertical');
                $('.btn-group-actions .btn').removeClass('btn-xs').addClass('btn-sm');
            }
        }
        
        // Appliquer au chargement et au redimensionnement
        $(window).on('resize', adjustActionButtons);
        adjustActionButtons();
        
        // Fonction de recherche avancée
        function rechercheAvancee() {
            const searchTerm = $('#searchClient').val().toLowerCase();
            const statusFilter = $('#filterStatus').val();
            
            $('.client-card').each(function() {
                const clientName = $(this).find('.client-name').text().toLowerCase();
                const devisRows = $(this).find('.devis-row');
                let showClient = false;
                
                if (statusFilter === '') {
                    // Recherche sans filtre de statut
                    showClient = clientName.includes(searchTerm);
                    devisRows.show();
                } else {
                    // Recherche avec filtre de statut
                    devisRows.hide();
                    const matchingDevis = devisRows.filter(function() {
                        return $(this).data('statut') === statusFilter;
                    });
                    matchingDevis.show();
                    
                    showClient = clientName.includes(searchTerm) && matchingDevis.length > 0;
                }
                
                if (showClient) {
                    $(this).show();
                } else {
                    $(this).hide();
                }
            });
        }
        
        // Appliquer la recherche avancée
        $('#searchClient, #filterStatus').on('input change', rechercheAvancee);
        
        // Notification pour les nouvelles fonctionnalités
        $(document).ready(function() {
            // Vérifier si c'est la première visite avec les nouvelles fonctionnalités
            if (!localStorage.getItem('devis_excel_intro_seen')) {
                setTimeout(() => {
                    Swal.fire({
                        title: '🎉 Nouvelle fonctionnalité!',
                        html: `
                            <div class="text-start">
                                <p><strong>Export Excel disponible!</strong></p>
                                <ul class="list-unstyled">
                                    <li><i class="fas fa-file-excel text-success me-2"></i>Export Excel pour chaque devis</li>
                                    <li><i class="fas fa-download text-primary me-2"></i>Export global de tous les devis</li>
                                    <li><i class="fas fa-user text-info me-2"></i>Export par client</li>
                                </ul>
                                <small class="text-muted">Recherchez les boutons verts Excel dans les actions!</small>
                            </div>
                        `,
                        icon: 'info',
                        confirmButtonText: '<i class="fas fa-check me-2"></i>Compris!',
                        confirmButtonColor: '#1d7f47',
                        showClass: {
                            popup: 'animate__animated animate__bounceIn'
                        }
                    });
                    localStorage.setItem('devis_excel_intro_seen', 'true');
                }, 3000);
            }
        });
    </script>
    
</body>
</html>