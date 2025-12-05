<?php
// includes/navbar.php
// Navbar unique pour toute l'application avec gestion des permissions

// Récupérer les informations utilisateur
$userRole = $_SESSION['user']['role_id'] ?? 0;
$userId = $_SESSION['user']['id'] ?? 0;
$userName = $_SESSION['user']['name'] ?? 'Utilisateur';

$baseUrl = $baseUrl ?? '';
if ($baseUrl !== '' && substr($baseUrl, -1) !== '/') {
    $baseUrl .= '/';
}

// Définir les permissions par rôle
// 1 = Bureau d'étude, 2 = Facturation, 3 = Admin
$permissions = [
    'liste_devis' => [2, 3], // Facturation et Admin
    'gestion_utilisateurs' => [3], // Admin seulement
    'galerie' => [1, 2, 3], // Tous
    'rapports' => [1, 2, 3], // Tous
];

// Fonction pour vérifier les permissions
if (!function_exists('hasPermission')) {
    function hasPermission($feature, $userRole, $permissions)
    {
        return isset($permissions[$feature]) && in_array($userRole, $permissions[$feature]);
    }
}

// Charger les notifications si nécessaire
if (file_exists(__DIR__ . '/../classes/NotificationManager.php')) {
    require_once(__DIR__ . '/../classes/NotificationManager.php');
    $notificationManager = new NotificationManager($pdo);
    $unreadCount = $notificationManager->countUnreadNotifications($userRole, $userId);
    $recentNotifications = $notificationManager->getNotificationsForRole($userRole, $userId, 5, 0, false);
} else {
    $unreadCount = 0;
    $recentNotifications = [];
}
?>

<nav class="navbar navbar-expand-lg navbar-dark sticky-top">
    <div class="container-fluid">
        <a class="navbar-brand" href="<?php echo $baseUrl; ?>index.php">
            <img src="<?php echo $baseUrl; ?>assets/img/logo.png" alt="Logo DYM" class="logo-site">
            DYM
        </a>
        <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarMain"
                aria-controls="navbarMain" aria-expanded="false" aria-label="Toggle navigation">
            <span class="navbar-toggler-icon"></span>
        </button>
        
        <div class="collapse navbar-collapse" id="navbarMain">
            <ul class="navbar-nav ms-auto">
                <!-- Accueil -->
                <li class="nav-item">
                    <a class="nav-link <?php echo basename($_SERVER['PHP_SELF']) == 'index.php' ? 'active' : ''; ?>"
                       href="<?php echo $baseUrl; ?>index.php">
                        <i class="fas fa-home"></i> Accueil
                    </a>
                </li>

                <!-- Galerie (visible pour tous) -->
                <li class="nav-item">
                    <a class="nav-link <?php echo basename($_SERVER['PHP_SELF']) == 'views/galeries/index.php' ? 'active' : ''; ?>"
                       href="<?php echo $baseUrl; ?>views/galeries/index.php">
                        <i class="fas fa-images"></i> Galerie
                    </a>
                </li>

                <!-- Liste des Devis (visible uniquement pour Facturation et Admin) -->
                <?php if (hasPermission('liste_devis', $userRole, $permissions)): ?>
                <li class="nav-item">
                    <a class="nav-link <?php echo basename($_SERVER['PHP_SELF']) == 'liste_devis.php' ? 'active' : ''; ?>"
                       href="<?php echo $baseUrl; ?>liste_devis.php">
                        <i class="fas fa-list"></i> Liste des Devis
                    </a>
                </li>
                <?php endif; ?>

                <!-- Gestion Utilisateurs (visible uniquement pour Admin) -->
                <?php if (hasPermission('gestion_utilisateurs', $userRole, $permissions)): ?>
                <li class="nav-item">
                    <a class="nav-link <?php echo basename($_SERVER['PHP_SELF']) == 'users.php' ? 'active' : ''; ?>"
                       href="<?php echo $baseUrl; ?>users.php">
                        <i class="fas fa-users-cog"></i> Gestion Utilisateurs
                    </a>
                </li>
                <?php endif; ?>
                
                <!-- Notifications -->
                <li class="nav-item dropdown">
                    <a class="nav-link dropdown-toggle position-relative" href="#" id="notificationsDropdown" 
                       role="button" data-bs-toggle="dropdown" aria-expanded="false">
                        <i class="fas fa-bell"></i>
                        <?php if ($unreadCount > 0): ?>
                            <span class="position-absolute top-0 start-100 translate-middle badge rounded-pill bg-danger">
                                <?php echo $unreadCount > 99 ? '99+' : $unreadCount; ?>
                                <span class="visually-hidden">notifications non lues</span>
                            </span>
                        <?php endif; ?>
                    </a>
                    <div class="dropdown-menu dropdown-menu-end notification-dropdown" 
                         aria-labelledby="notificationsDropdown">
                        <div class="d-flex justify-content-between align-items-center px-3 py-2 border-bottom">
                            <h6 class="mb-0">Notifications</h6>
                            <?php if ($unreadCount > 0): ?>
                                <button class="btn btn-sm btn-link text-decoration-none mark-all-read">
                                    Tout marquer comme lu
                                </button>
                            <?php endif; ?>
                        </div>
                        
                        <?php if (empty($recentNotifications)): ?>
                            <div class="text-center py-3">
                                <i class="fas fa-bell-slash text-muted"></i>
                                <p class="mb-0 text-muted">Aucune notification</p>
                            </div>
                        <?php else: ?>
                            <?php foreach ($recentNotifications as $notification): ?>
                                <a href="<?php echo $baseUrl; ?>notification_detail.php?id=<?php echo $notification['id']; ?>"
                                   class="dropdown-item py-2 border-bottom notification-item <?php echo $notification['is_read'] ? '' : 'bg-light'; ?>"
                                   data-notification-id="<?php echo $notification['id']; ?>">
                                    <div class="d-flex justify-content-between align-items-center">
                                        <span class="notification-title">
                                            <?php echo htmlspecialchars($notification['titre']); ?>
                                        </span>
                                        <small class="text-muted notification-time">
                                            <?php 
                                                $date = new DateTime($notification['created_at']);
                                                echo formatTimeAgo($date);
                                            ?>
                                        </small>
                                    </div>
                                    <div class="notification-message">
                                        <?php echo htmlspecialchars($notification['message']); ?>
                                    </div>
                                    <?php if ($notification['devis_id']): ?>
                                        <div class="text-primary small mt-1">
                                            <i class="fas fa-file-invoice-dollar"></i> 
                                            Devis: <?php echo htmlspecialchars($notification['code_devis'] ?? 'N/A'); ?>
                                        </div>
                                    <?php endif; ?>
                                </a>
                            <?php endforeach; ?>
                            
                            <div class="text-center py-2">
                                <a href="<?php echo $baseUrl; ?>notifications.php" class="btn btn-link btn-sm text-decoration-none">
                                    Voir toutes les notifications
                                </a>
                            </div>
                        <?php endif; ?>
                    </div>
                </li>
                
                <!-- Menu utilisateur -->
                <li class="nav-item dropdown">
                    <a class="nav-link dropdown-toggle" href="#" id="userDropdown" role="button" 
                       data-bs-toggle="dropdown" aria-expanded="false">
                        <i class="fas fa-user-circle"></i> 
                        <?php echo htmlspecialchars($userName); ?>
                        <span class="badge badge-role ms-1">
                            <?php 
                                echo match($userRole) {
                                    1 => 'Bureau d\'étude',
                                    2 => 'Facturation',
                                    3 => 'Admin',
                                    default => 'Utilisateur'
                                };
                            ?>
                        </span>
                    </a>
                    <ul class="dropdown-menu dropdown-menu-end" aria-labelledby="userDropdown">
                        <li>
                            <span class="dropdown-item-text">
                                <i class="fas fa-id-badge me-2"></i>
                                <?php echo htmlspecialchars($userName); ?>
                            </span>
                        </li>
                        <li><hr class="dropdown-divider"></li>
                        <li>
                            <a class="dropdown-item" href="<?php echo $baseUrl; ?>profil.php">
                                <i class="fas fa-user-edit me-2"></i>Mon profil
                            </a>
                        </li>
                        <li>
                            <a class="dropdown-item" href="<?php echo $baseUrl; ?>logout.php">
                                <i class="fas fa-sign-out-alt me-2"></i>Déconnexion
                            </a>
                        </li>
                    </ul>
                </li>
            </ul>
        </div>
    </div>
</nav>

<!-- Styles spécifiques à la navbar -->
<style>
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
        max-width: 40px;
        margin-right: 10px;
        transition: transform 0.3s ease;
    }
    
    .logo-site:hover {
        transform: scale(1.1);
    }
    
    .navbar-nav .nav-link {
        color: rgba(255, 255, 255, 0.9) !important;
        font-weight: 500;
        transition: all 0.3s ease;
        position: relative;
        padding: 0.5rem 1rem;
    }
    
    .navbar-nav .nav-link:hover {
        color: white !important;
        transform: translateY(-2px);
    }
    
    .navbar-nav .nav-link.active {
        color: white !important;
    }
    
    .navbar-nav .nav-link.active::after {
        content: '';
        position: absolute;
        bottom: 0;
        left: 50%;
        transform: translateX(-50%);
        width: 30px;
        height: 3px;
        background: #fff;
        border-radius: 2px;
    }
    
    .badge-role {
        font-size: 0.7rem;
        padding: 0.2rem 0.5rem;
        border-radius: 20px;
        background: rgba(255, 255, 255, 0.2);
        color: white;
    }
    
    .notification-dropdown {
        width: 320px;
        max-height: 400px;
        overflow-y: auto;
        border-radius: 8px;
        box-shadow: 0 10px 30px rgba(0, 0, 0, 0.1);
    }
    
    .notification-item {
        transition: background-color 0.2s ease;
    }
    
    .notification-item:hover {
        background-color: #f8f9fa !important;
    }
    
    .notification-title {
        font-weight: 600;
        display: block;
        overflow: hidden;
        text-overflow: ellipsis;
        white-space: nowrap;
        max-width: 200px;
    }
    
    .notification-message {
        font-size: 0.85rem;
        color: #6c757d;
        margin-top: 0.25rem;
        word-break: break-word;
        overflow-wrap: break-word;
        display: -webkit-box;
        -webkit-line-clamp: 2;
        -webkit-box-orient: vertical;
        overflow: hidden;
    }
    
    @media (max-width: 991px) {
        .navbar-collapse {
            margin-top: 1rem;
        }
        
        .navbar-nav .nav-link {
            padding: 0.75rem 0;
            border-bottom: 1px solid rgba(255, 255, 255, 0.1);
        }
        
        .notification-dropdown {
            position: absolute;
            top: 100%;
            right: 0;
            left: 0;
            width: 100%;
            max-width: 500px;
            margin: 0 auto;
        }
    }
</style>

<!-- Script pour gérer les notifications -->
<script>
    // Fonction pour formater le temps écoulé
    function formatTimeAgo(date) {
        const now = new Date();
        const diff = Math.floor((now - date) / 1000); // Différence en secondes
        
        if (diff < 60) return 'À l\'instant';
        if (diff < 3600) return `Il y a ${Math.floor(diff / 60)}m`;
        if (diff < 86400) return `Il y a ${Math.floor(diff / 3600)}h`;
        return `Il y a ${Math.floor(diff / 86400)}j`;
    }
    
    // Marquer une notification comme lue
    document.addEventListener('DOMContentLoaded', function() {
        // Gérer le clic sur "Tout marquer comme lu"
        const markAllBtn = document.querySelector('.mark-all-read');
        if (markAllBtn) {
            markAllBtn.addEventListener('click', function(e) {
                e.preventDefault();
                e.stopPropagation();
                
                fetch('<?php echo $baseUrl; ?>controller/notifications_ajax.php', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/x-www-form-urlencoded',
                    },
                    body: 'action=mark_all_read'
                })
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        // Recharger la page pour mettre à jour les notifications
                        location.reload();
                    }
                });
            });
        }
        
        // Gérer le clic sur une notification
        document.querySelectorAll('.notification-item').forEach(item => {
            item.addEventListener('click', function() {
                const notificationId = this.dataset.notificationId;
                
                // Marquer comme lu via AJAX
                fetch('<?php echo $baseUrl; ?>controller/notifications_ajax.php', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/x-www-form-urlencoded',
                    },
                    body: `action=mark_read&notification_id=${notificationId}`
                });
            });
        });
    });
</script>

<?php
// Fonction helper pour formater le temps écoulé
if (!function_exists('formatTimeAgo')) {
    function formatTimeAgo($date)
    {
        $now = new DateTime();
        $diff = $date->diff($now);

        if ($diff->days > 0) {
            return "Il y a {$diff->days}j";
        } elseif ($diff->h > 0) {
            return "Il y a {$diff->h}h";
        } elseif ($diff->i > 0) {
            return "Il y a {$diff->i}m";
        }

        return "À l'instant";
    }
}
?>