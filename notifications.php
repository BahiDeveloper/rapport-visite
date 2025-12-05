<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Vérifier si l'utilisateur est connecté
if (!isset($_SESSION['user'])) {
    header('Location: login.php');
    exit;
}

require_once __DIR__ . '/config/config.php';
require_once('classes/NotificationManager.php');

$notificationManager = new NotificationManager($pdo);

// Récupérer le rôle et l'ID de l'utilisateur
$userRole = $_SESSION['user']['role_id'] ?? 0;
$userId = $_SESSION['user']['id'] ?? 0;

// Pagination
$page = isset($_GET['page']) ? intval($_GET['page']) : 1;
$perPage = 20;
$offset = ($page - 1) * $perPage;

// Récupérer les notifications
$notifications = $notificationManager->getNotificationsForRole($userRole, $userId, $perPage, $offset);

// Si la requête est AJAX (pour marquer comme lu)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    header('Content-Type: application/json');
    
    if ($_POST['action'] === 'mark_read' && isset($_POST['notification_id'])) {
        $success = $notificationManager->markAsRead($_POST['notification_id']);
        echo json_encode(['success' => $success]);
        exit;
    }
    
    if ($_POST['action'] === 'mark_all_read') {
        $success = $notificationManager->markAllAsRead($userRole, $userId);
        echo json_encode(['success' => $success]);
        exit;
    }
    
    echo json_encode(['success' => false, 'message' => 'Action non reconnue']);
    exit;
}
?>
<?php
$pageTitle = 'Notifications - DYM';
$extraCss = [];
$extraHeadContent = <<<HTML
<!-- CSS Bootstrap -->
    <!-- Font Awesome -->
    <!-- Google Fonts -->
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
            background-color: #ffffff;
            color: var(--dark);
        }
        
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
        
        .container {
            max-width: 1300px;
            padding: 2rem;
        }
        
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
        
        .card {
            border: none;
            border-radius: 15px;
            overflow: hidden;
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.08);
            transition: transform 0.3s ease, box-shadow 0.3s ease;
        }
        
        .notification-card {
            margin-bottom: 1rem;
            transition: all 0.3s ease;
        }
        
        .notification-card:hover {
            transform: translateY(-3px);
            box-shadow: 0 15px 35px rgba(0, 0, 0, 0.1);
        }
        
        .notification-unread {
            border-left: 4px solid var(--primary);
            background-color: rgba(0, 0, 0, 0.03);
        }
        
        .notification-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 0.5rem;
        }
        
        .notification-title {
            font-weight: 600;
            font-size: 1.1rem;
        }
        
        .notification-time {
            color: var(--accent);
            font-size: 0.85rem;
        }
        
        .notification-message {
            margin-bottom: 0.5rem;
            color: var(--dark);
        }
        
        .notification-footer {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-top: 1rem;
            padding-top: 0.5rem;
            border-top: 1px solid #eee;
        }
        
        .notification-source {
            font-size: 0.85rem;
            color: var(--accent);
        }
        
        .notification-actions {
            display: flex;
            gap: 0.5rem;
        }
        
        .btn-mark-read {
            background: none;
            border: none;
            color: var(--primary);
            cursor: pointer;
            padding: 0.25rem 0.5rem;
            border-radius: 4px;
            transition: all 0.2s;
        }
        
        .btn-mark-read:hover {
            background-color: rgba(0, 0, 0, 0.05);
        }
        
        .empty-state {
            text-align: center;
            padding: 3rem;
        }
        
        .empty-state i {
            font-size: 3rem;
            color: #ccc;
            margin-bottom: 1rem;
        }
        
        .pagination-container {
            display: flex;
            justify-content: center;
            margin-top: 2rem;
        }
        
        /* Badge de type de notification */
        .badge-notification-type {
            padding: 0.35rem 0.7rem;
            border-radius: 50px;
            font-size: 0.7rem;
            font-weight: 500;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }
        
        .badge-devis-cree {
            background-color: rgba(23, 162, 184, 0.2);
            color: var(--info);
        }
        
        .badge-devis-modifie {
            background-color: rgba(255, 193, 7, 0.2);
            color: var(--warning);
        }
        
        .badge-produits-ajoutes {
            background-color: rgba(40, 167, 69, 0.2);
            color: var(--success);
        }
        
        .badge-prix-modifies {
            background-color: rgba(220, 53, 69, 0.2);
            color: var(--danger);
        }
        
        .badge-devis-valide {
            background-color: rgba(40, 167, 69, 0.2);
            color: var(--success);
        }
        
        .badge-message {
            background-color: rgba(150, 150, 150, 0.2);
            color: var(--secondary);
        }
    </style>
HTML;
include 'includes/header.php';
?>

<div class="container">
        <!-- Header Section -->
        <h1 class="display-4 mb-4">Centre de Notifications</h1>

        <!-- Actions bar -->
        <div class="row mb-4">
            <div class="col-md-8">
                <div class="btn-group" role="group">
                    <button type="button" class="btn btn-outline-primary" id="btnAllNotifications">Toutes</button>
                    <button type="button" class="btn btn-outline-primary" id="btnUnreadNotifications">Non lues</button>
                    <button type="button" class="btn btn-outline-info" id="btnDevisCreated">Devis créés</button>
                    <button type="button" class="btn btn-outline-warning" id="btnDevisModified">Devis modifiés</button>
                    <button type="button" class="btn btn-outline-success" id="btnProductsAdded">Produits ajoutés</button>
                </div>
            </div>
            <div class="col-md-4 text-end">
                <button class="btn btn-primary" id="btnMarkAllRead">
                    <i class="fas fa-check-double me-1"></i> Tout marquer comme lu
                </button>
            </div>
        </div>

        <!-- Notifications List -->
        <div id="notificationsContainer">
            <?php if (empty($notifications)): ?>
                <div class="empty-state">
                    <i class="fas fa-bell-slash"></i>
                    <h4>Pas de notifications</h4>
                    <p>Vous n'avez aucune notification pour le moment.</p>
                </div>
            <?php else: ?>
                <?php foreach ($notifications as $notification): ?>
                    <?php 
                        // Déterminer la classe du badge selon le type
                        $badgeClass = '';
                        switch ($notification['type']) {
                            case 'devis_cree':
                                $badgeClass = 'badge-devis-cree';
                                $icon = 'fa-file-invoice-dollar';
                                break;
                            case 'devis_modifie':
                                $badgeClass = 'badge-devis-modifie';
                                $icon = 'fa-edit';
                                break;
                            case 'produits_ajoutes':
                                $badgeClass = 'badge-produits-ajoutes';
                                $icon = 'fa-plus-circle';
                                break;
                            case 'prix_modifies':
                                $badgeClass = 'badge-prix-modifies';
                                $icon = 'fa-money-bill-wave';
                                break;
                            case 'devis_valide':
                                $badgeClass = 'badge-devis-valide';
                                $icon = 'fa-check-circle';
                                break;
                            default:
                                $badgeClass = 'badge-message';
                                $icon = 'fa-envelope';
                                break;
                        }
                        
                        // Formater la date
                        $date = new DateTime($notification['created_at']);
                        $now = new DateTime();
                        $diff = $date->diff($now);
                        
                        if ($diff->days > 0) {
                            $timeAgo = "Il y a {$diff->days} jour" . ($diff->days > 1 ? 's' : '');
                        } elseif ($diff->h > 0) {
                            $timeAgo = "Il y a {$diff->h} heure" . ($diff->h > 1 ? 's' : '');
                        } elseif ($diff->i > 0) {
                            $timeAgo = "Il y a {$diff->i} minute" . ($diff->i > 1 ? 's' : '');
                        } else {
                            $timeAgo = "À l'instant";
                        }
                    ?>
                    <div class="card notification-card <?php echo $notification['is_read'] ? '' : 'notification-unread'; ?>"
                         data-notification-id="<?php echo $notification['id']; ?>"
                         data-notification-type="<?php echo $notification['type']; ?>">
                        <div class="card-body">
                            <div class="notification-header">
                                <div class="d-flex align-items-center">
                                    <span class="notification-title"><?php echo htmlspecialchars($notification['titre']); ?></span>
                                    <span class="badge-notification-type <?php echo $badgeClass; ?> ms-2">
                                        <i class="fas <?php echo $icon; ?> me-1"></i>
                                        <?php 
                                            $typeLabel = '';
                                            switch ($notification['type']) {
                                                case 'devis_cree': $typeLabel = 'Création'; break;
                                                case 'devis_modifie': $typeLabel = 'Modification'; break;
                                                case 'produits_ajoutes': $typeLabel = 'Produits'; break;
                                                case 'prix_modifies': $typeLabel = 'Prix'; break;
                                                case 'devis_valide': $typeLabel = 'Validation'; break;
                                                default: $typeLabel = 'Message'; break;
                                            }
                                            echo $typeLabel;
                                        ?>
                                    </span>
                                </div>
                                <span class="notification-time"><?php echo $timeAgo; ?></span>
                            </div>
                            
                            <div class="notification-message">
                                <?php echo htmlspecialchars($notification['message']); ?>
                            </div>
                            
                            <?php if ($notification['devis_id']): ?>
                                <div class="notification-devis-info mt-2">
                                    <a href="modifier_devis.php?id=<?php echo $notification['devis_id']; ?>" class="btn btn-sm btn-outline-primary">
                                        <i class="fas fa-external-link-alt me-1"></i> Voir le devis <?php echo htmlspecialchars($notification['code_devis'] ?? ''); ?>
                                    </a>
                                </div>
                            <?php endif; ?>
                            
                            <div class="notification-footer">
                                <div class="notification-source">
                                    <i class="fas fa-user me-1"></i> 
                                    De: <?php echo htmlspecialchars($notification['from_user_name'] ?? ($notification['from_role_name'] ?? 'Système')); ?>
                                </div>
                                <div class="notification-actions">
                                    <?php if (!$notification['is_read']): ?>
                                        <button class="btn-mark-read" data-notification-id="<?php echo $notification['id']; ?>">
                                            <i class="fas fa-check me-1"></i> Marquer comme lu
                                        </button>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
                
                <!-- Pagination -->
                <div class="pagination-container">
                    <nav aria-label="Navigation des pages de notifications">
                        <ul class="pagination">
                            <?php 
                                // Logique de pagination simple
                                if ($page > 1): 
                            ?>
                                <li class="page-item">
                                    <a class="page-link" href="?page=<?php echo $page - 1; ?>" aria-label="Précédent">
                                        <span aria-hidden="true">&laquo;</span>
                                    </a>
                                </li>
                            <?php endif; ?>
                            
                            <li class="page-item active"><a class="page-link" href="#"><?php echo $page; ?></a></li>
                            
                            <?php 
                                // S'il y a exactement $perPage notifications, il y a probablement une page suivante
                                if (count($notifications) >= $perPage): 
                            ?>
                                <li class="page-item">
                                    <a class="page-link" href="?page=<?php echo $page + 1; ?>" aria-label="Suivant">
                                        <span aria-hidden="true">&raquo;</span>
                                    </a>
                                </li>
                            <?php endif; ?>
                        </ul>
                    </nav>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <!-- Scripts -->
    <script src="https://code.jquery.com/jquery-3.6.4.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        $(document).ready(function() {
            // Marquer une notification comme lue
            $('.btn-mark-read').on('click', function() {
                const notificationId = $(this).data('notification-id');
                const notificationCard = $(this).closest('.notification-card');
                
                $.ajax({
                    url: 'notifications.php',
                    method: 'POST',
                    data: {
                        action: 'mark_read',
                        notification_id: notificationId
                    },
                    dataType: 'json',
                    success: function(response) {
                        if (response.success) {
                            notificationCard.removeClass('notification-unread');
                            notificationCard.find('.notification-actions').empty();
                            
                            // Mettre à jour le compteur dans la navbar si existant
                            updateNotificationCounter();
                        }
                    }
                });
            });
            
            // Marquer toutes les notifications comme lues
            $('#btnMarkAllRead').on('click', function() {
                $.ajax({
                    url: 'notifications.php',
                    method: 'POST',
                    data: {
                        action: 'mark_all_read'
                    },
                    dataType: 'json',
                    success: function(response) {
                        if (response.success) {
                            $('.notification-card').removeClass('notification-unread');
                            $('.notification-actions').empty();
                            
                            // Mettre à jour le compteur dans la navbar si existant
                            updateNotificationCounter();
                        }
                    }
                });
            });
            
            // Filtres
            $('#btnAllNotifications').on('click', function() {
                $('.notification-card').show();
                setActiveButton($(this));
            });
            
            $('#btnUnreadNotifications').on('click', function() {
                $('.notification-card').hide();
                $('.notification-unread').show();
                setActiveButton($(this));
            });
            
            $('#btnDevisCreated').on('click', function() {
                $('.notification-card').hide();
                $('.notification-card[data-notification-type="devis_cree"]').show();
                setActiveButton($(this));
            });
            
            $('#btnDevisModified').on('click', function() {
                $('.notification-card').hide();
                $('.notification-card[data-notification-type="devis_modifie"]').show();
                setActiveButton($(this));
            });
            
            $('#btnProductsAdded').on('click', function() {
                $('.notification-card').hide();
                $('.notification-card[data-notification-type="produits_ajoutes"]').show();
                setActiveButton($(this));
            });
            
            // Fonction pour définir le bouton actif
            function setActiveButton(button) {
                $('.btn-group .btn').removeClass('active');
                button.addClass('active');
            }
            
            // Fonction pour mettre à jour le compteur dans la navbar
            function updateNotificationCounter() {
                // Si le compteur existe dans la navbar, le mettre à jour
                const unreadNotifications = $('.notification-unread').length;
                const navbarCounter = $('#notificationsDropdown .badge');
                
                if (navbarCounter.length) {
                    if (unreadNotifications > 0) {
                        navbarCounter.text(unreadNotifications > 99 ? '99+' : unreadNotifications);
                    } else {
                        navbarCounter.remove();
                    }
                }
            }
        });
    </script>
</body>
</html>