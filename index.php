<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Vérifier si l'utilisateur est connecté
if (!isset($_SESSION['user']) || empty($_SESSION['user'])) {
    // Rediriger vers la page de connexion
    header('Location: login.php');
    exit;
}

require_once __DIR__ . '/config/config.php';

try {
    // Requête pour récupérer les rapports avec les informations des clients, le chemin du PDF et l'état des devis
    $query = "
        SELECT
            r.id,
            r.code_projet,
            r.pdf_file_path,
            r.client_id,
            c.nom as nom_client,
            r.created_at,
            (SELECT COUNT(*) FROM devis d WHERE d.rapport_id = r.id) as devis_exists
        FROM rapports r
        JOIN clients1 c ON r.client_id = c.id
        ORDER BY r.created_at DESC
    ";

    $stmt = $pdo->query($query);
    $rapports = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    die("Erreur de connexion : " . $e->getMessage());
}
?>

<?php
require_once('classes/NotificationManager.php');
$notificationManager = new NotificationManager($pdo);

// Récupérer le rôle de l'utilisateur
$userRole = $_SESSION['user']['role_id'] ?? 0;
$userId = $_SESSION['user']['id'] ?? 0;

// Compter les notifications non lues
$unreadCount = $notificationManager->countUnreadNotifications($userRole, $userId);

// Récupérer les 5 dernières notifications
$recentNotifications = $notificationManager->getNotificationsForRole($userRole, $userId, 5, 0, false);
?>

<?php
$pageTitle = 'Accueil - Gestion des Rapports';
$extraCss = [
    'https://cdn.datatables.net/1.13.6/css/dataTables.bootstrap5.min.css',
    'https://cdn.jsdelivr.net/npm/sweetalert2@11/dist/sweetalert2.min.css',
];
$extraHeadContent = <<<HTML
    <style>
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

        /* Actions button group */
        .btn-group-actions {
            display: flex;
            gap: 8px;
        }

        /* Add new report button */
        .btn-add-report {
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

        .btn-add-report::before {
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

        .btn-add-report:hover::before {
            width: 100%;
        }

        .btn-add-report i {
            font-size: 1.2rem;
        }

        /* Custom DataTables styling */
        .dataTables_wrapper .dataTables_length,
        .dataTables_wrapper .dataTables_filter {
            margin-bottom: 1.5rem;
        }

        .dataTables_wrapper .dataTables_length select,
        .dataTables_wrapper .dataTables_filter input {
            border: 1px solid #e0e0e0;
            border-radius: 8px;
            padding: 8px 12px;
            background-color: white;
            box-shadow: 0 2px 8px rgba(0, 0, 0, 0.04);
        }

        .dataTables_wrapper .dataTables_paginate .paginate_button {
            border-radius: 50px;
            margin: 0 3px;
            border: none !important;
            background: var(--light) !important;
        }

        .dataTables_wrapper .dataTables_paginate .paginate_button.current {
            background: var(--primary) !important;
            color: white !important;
        }

        .dataTables_wrapper .dataTables_paginate .paginate_button:hover {
            background: var(--secondary) !important;
            color: white !important;
        }

        /* Status badge for PDF */
        .badge-pdf {
            display: inline-block;
            padding: 5px 10px;
            border-radius: 50px;
            font-size: 0.75rem;
            font-weight: 500;
        }

        .badge-pdf-available {
            background-color: rgba(87, 204, 153, 0.2);
            color: var(--success);
        }

        .badge-pdf-unavailable {
            background-color: rgba(229, 107, 111, 0.2);
            color: var(--danger);
        }

        /* Project code styling */
        .project-code {
            font-weight: 600;
            color: var(--primary);
            display: flex;
            align-items: center;
        }

        .project-code i {
            margin-right: 8px;
            opacity: 0.7;
        }

        /* Client name styling */
        .client-name {
            display: flex;
            align-items: center;
        }

        .client-name i {
            margin-right: 8px;
            color: var(--accent);
        }

        /* Date styling */
        .date-created {
            display: flex;
            align-items: center;
            color: #6c757d;
            font-size: 0.85rem;
        }

        .date-created i {
            margin-right: 8px;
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
            h1.display-4 {
                font-size: 1.5rem;
            }

            .card-header {
                font-size: 1.1rem;
                padding: 1rem;
            }

            .navbar-brand {
                font-size: 1.2rem;
            }

            .logo-site {
                max-width: 40px;
            }

            .btn-lg {
                padding: 0.6rem 1.5rem;
                font-size: 0.9rem;
            }

            .table thead th {
                font-size: 0.75rem;
                padding: 10px 8px;
            }

            .project-code,
            .client-name,
            .date-created {
                font-size: 0.9rem;
            }

            .btn-sm {
                padding: 0.35rem 0.8rem;
                font-size: 0.75rem;
            }
        }

        /* Ensure that tables scroll horizontally on small screens */
        @media (max-width: 767px) {
            .table-responsive {
                overflow-x: auto;
                -webkit-overflow-scrolling: touch;
            }
        }

        /* Sweet Alert custom styles */
        .swal2-popup {
            border-radius: 15px;
            padding: 2rem;
        }

        .swal2-title {
            font-family: 'Poppins', sans-serif;
            font-weight: 600;
        }

        .swal2-confirm,
        .swal2-cancel {
            border-radius: 50px !important;
            padding: 0.6rem 2rem !important;
            font-weight: 500 !important;
            box-shadow: 0 4px 10px rgba(0, 0, 0, 0.1) !important;
        }
    </style>
HTML;
include 'includes/header.php';
?>

    <div class="container">
        <!-- Header Section -->
        <h1 class="display-4 mb-4">Gestion des rapports de visite et devis</h1>

        <!-- Add New Report Button -->
        <div class="text-center my-4">
            <a href="create_rapport.php" class="btn btn-primary btn-lg btn-add-report">
                <i class="fas fa-file-circle-plus"></i> Nouveau rapport
            </a>
        </div>

        <!-- Reports List -->
        <div class="card">
            <div class="card-header d-flex justify-content-between align-items-center">
                <span><i class="fas fa-folder-open me-2"></i>Rapports existants</span>
            </div>
            <div class="card-body">
                <div class="table-responsive">
                    <table id="myTable" class="table table-borderless table-hover">
                        <thead>
                            <tr>
                                <th><i class="fas fa-hashtag me-2"></i>Code Projet</th>
                                <th><i class="fas fa-building me-2"></i>Client</th>
                                <th><i class="fas fa-calendar-alt me-2"></i>Date de création</th>
                                <th><i class="fas fa-cogs me-2"></i>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($rapports as $rapport): ?>
                                <tr>
                                    <td>
                                        <div class="project-code">
                                            <i class="fas fa-file-code"></i>
                                            <?php echo htmlspecialchars($rapport['code_projet']); ?>
                                        </div>
                                    </td>
                                    <td>
                                        <div class="client-name">
                                            <i class="fas fa-user-tie"></i>
                                            <?php echo htmlspecialchars($rapport['nom_client']); ?>
                                        </div>
                                    </td>
                                    <td data-order="<?php echo strtotime($rapport['created_at']); ?>">
                                        <div class="date-created">
                                            <i class="far fa-clock"></i>
                                            <?php echo date('d/m/Y H:i', strtotime($rapport['created_at'])); ?>
                                        </div>
                                    </td>
                                    <td>
                                        <div class="btn-group-actions">
                                            <?php if (!empty($rapport['pdf_file_path'])): ?>
                                                <a href="<?php echo htmlspecialchars($rapport['pdf_file_path']); ?>" target="_blank" class="btn btn-info btn-sm">
                                                    <i class="fas fa-eye me-1"></i> Visualiser
                                                </a>
                                            <?php else: ?>
                                                <span class="badge badge-pdf badge-pdf-unavailable">
                                                    <i class="fas fa-times-circle me-1"></i> Aucun PDF
                                                </span>
                                            <?php endif; ?>

                                            <a href="views/galeries/show.php?client_id=<?php echo urlencode($rapport['client_id']); ?>"
                                                class="btn btn-secondary btn-sm">
                                                <i class="fas fa-paperclip me-1"></i> Médias
                                            </a>

                                            <a href="edit_rapport.php?id=<?php echo $rapport['id']; ?>"
                                                class="btn btn-warning btn-sm">
                                                <i class="fas fa-pencil-alt me-1"></i> Éditer
                                            </a>

                                            <!-- Bouton de devis dynamique (même URL mais texte différent) -->
                                            <a href="devis.php?rapport_id=<?php echo $rapport['id']; ?>"
                                                class="btn btn-success btn-sm">
                                                <i class="fas fa-file-invoice-dollar me-1"></i>
                                                <?php if ($rapport['devis_exists'] > 0): ?>
                                                    Modifier devis
                                                <?php else: ?>
                                                    Faire un devis
                                                <?php endif; ?>
                                            </a>

                                            <button onclick="confirmerSuppression(<?php echo $rapport['id']; ?>)"
                                                class="btn btn-danger btn-sm">
                                                <i class="fas fa-trash-alt me-1"></i> Supprimer
                                            </button>
                                        </div>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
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
        // Vérifier les paramètres d'URL pour afficher les messages
        document.addEventListener("DOMContentLoaded", function() {
            // Fonction pour obtenir les paramètres de l'URL
            function getUrlParameter(name) {
                name = name.replace(/[\[]/, '\\[').replace(/[\]]/, '\\]');
                var regex = new RegExp('[\\?&]' + name + '=([^&#]*)');
                var results = regex.exec(location.search);
                return results === null ? '' : decodeURIComponent(results[1].replace(/\+/g, ' '));
            }

            // Vérifier s'il y a un message de succès
            var message = getUrlParameter('message');
            if (message) {
                Swal.fire({
                    title: '<i class="fas fa-check-circle text-success me-3"></i>Succès',
                    html: message,
                    icon: 'success',
                    confirmButtonColor: 'var(--success)',
                    confirmButtonText: '<i class="fas fa-thumbs-up me-2"></i>Compris!',
                    customClass: {
                        title: 'text-success'
                    }
                });
            }

            // Vérifier s'il y a un message d'erreur
            var error = getUrlParameter('error');
            if (error) {
                Swal.fire({
                    title: '<i class="fas fa-exclamation-triangle text-danger me-3"></i>Erreur',
                    html: error,
                    icon: 'error',
                    confirmButtonColor: 'var(--danger)',
                    confirmButtonText: '<i class="fas fa-times me-2"></i>Fermer',
                    customClass: {
                        title: 'text-danger'
                    }
                });
            }
        });

        // Fonction pour confirmer la suppression avec SweetAlert2
        function confirmerSuppression(id) {
            Swal.fire({
                title: '<i class="fas fa-trash-alt text-danger me-3"></i>Êtes-vous sûr?',
                html: 'Cette action supprimera définitivement le rapport et <b>toutes les données associées</b>.',
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: 'var(--danger)',
                cancelButtonColor: 'var(--secondary)',
                confirmButtonText: '<i class="fas fa-trash-alt me-2"></i>Oui, supprimer!',
                cancelButtonText: '<i class="fas fa-ban me-2"></i>Annuler',
                backdrop: `rgba(41, 50, 65, 0.4)`,
                showClass: {
                    popup: 'animate__animated animate__fadeInDown'
                },
                hideClass: {
                    popup: 'animate__animated animate__fadeOutUp'
                }
            }).then((result) => {
                if (result.isConfirmed) {
                    // Animation de chargement
                    Swal.fire({
                        title: 'Suppression en cours',
                        html: 'Veuillez patienter...',
                        allowOutsideClick: false,
                        didOpen: () => {
                            Swal.showLoading();
                        }
                    });
                    window.location.href = 'actions/delete_rapport.php?id=' + id;
                }
            });
        }

        // S'assurer que jQuery et DataTables sont chargés
        document.addEventListener("DOMContentLoaded", function() {
            // Vérifier que jQuery et DataTables sont disponibles
            if (typeof jQuery !== 'undefined' && typeof jQuery.fn.DataTable !== 'undefined') {
                // Initialiser DataTables
                jQuery(function($) {
                    $('#myTable').DataTable({
                        language: {
                            url: "//cdn.datatables.net/plug-ins/1.13.6/i18n/fr-FR.json"
                        },
                        order: [], // Tri par date de création décroissant
                        pageLength: 10, // Nombre d'entrées par page
                        responsive: true,
                        columnDefs: [{
                                responsivePriority: 1,
                                targets: 0
                            },
                            {
                                responsivePriority: 2,
                                targets: 3
                            },
                            {
                                responsivePriority: 3,
                                targets: 1
                            }
                        ],
                        dom: '<"d-flex justify-content-between align-items-center mb-4"lf>rt<"d-flex justify-content-between align-items-center mt-4"ip>'
                    });
                });
            } else {
                console.error("jQuery ou DataTables n'est pas disponible");
                // Fallback avec SweetAlert au lieu de l'alerte simple
                Swal.fire({
                    title: '<i class="fas fa-exclamation-circle text-warning me-3"></i>Erreur',
                    html: "Le tableau interactif n'a pas pu être initialisé. Rechargez la page ou contactez l'administrateur.",
                    icon: 'warning',
                    confirmButtonColor: 'var(--primary)',
                    confirmButtonText: '<i class="fas fa-sync-alt me-2"></i>Rafraîchir',
                    showClass: {
                        popup: 'animate__animated animate__fadeInDown'
                    }
                }).then((result) => {
                    if (result.isConfirmed) {
                        window.location.reload();
                    }
                });
            }
        });
    </script>
</body>

</html>