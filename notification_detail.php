<?php
// notification_detail.php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Vérifier si l'utilisateur est connecté
if (!isset($_SESSION['user']) || empty($_SESSION['user'])) {
    header('Location: login.php');
    exit;
}

require_once __DIR__ . '/config/config.php';

// Vérifier l'ID de la notification
$notificationId = isset($_GET['id']) ? intval($_GET['id']) : 0;

if (!$notificationId) {
    header('Location: index.php');
    exit;
}

// Récupérer les informations de la notification
try {
    $sql = "SELECT n.*, d.code_devis, d.id as devis_id
            FROM notifications n
            LEFT JOIN devis d ON n.devis_id = d.id
            WHERE n.id = :id";
    
    $stmt = $pdo->prepare($sql);
    $stmt->execute(['id' => $notificationId]);
    $notification = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$notification) {
        header('Location: index.php');
        exit;
    }
    
    // Vérifier que l'utilisateur a le droit de voir cette notification
    $userRole = $_SESSION['user']['role_id'] ?? 0;
    $userId = $_SESSION['user']['id'] ?? 0;
    
    $hasAccess = false;
    
    // Vérifier les permissions
    if ($notification['role_id'] == 0 || $notification['role_id'] == $userRole) {
        $hasAccess = true;
    }
    
    if ($notification['user_id'] && $notification['user_id'] == $userId) {
        $hasAccess = true;
    }
    
    if (!$hasAccess) {
        header('Location: index.php?error=Vous n\'avez pas accès à cette notification');
        exit;
    }
    
    // Marquer la notification comme lue
    $updateSql = "UPDATE notifications SET is_read = 1 WHERE id = :id";
    $updateStmt = $pdo->prepare($updateSql);
    $updateStmt->execute(['id' => $notificationId]);
    
} catch (PDOException $e) {
    die("Erreur : " . $e->getMessage());
}
?>

<?php
$pageTitle = 'Détail de la notification - DYM';
$extraCss = [
    'assets/css/responsive-styles.css',
];
$extraHeadContent = <<<HTML
<!-- CSS Bootstrap -->
    <!-- Font Awesome -->
    <!-- Google Fonts -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <!-- Styles personnalisés -->
    
    <style>
        :root {
            --primary: #000000;
            --secondary: #333333;
            --accent: #666666;
            --light: #f5f5f5;
            --dark: #121212;
            --success: #28a745;
            --info: #17a2b8;
        }
        
        body {
            font-family: 'Poppins', sans-serif;
            background-color: #f8f9fa;
        }
        
        .notification-detail-container {
            max-width: 800px;
            margin: 2rem auto;
            padding: 0 1rem;
        }
        
        .notification-card {
            background: white;
            border-radius: 10px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.05);
            overflow: hidden;
        }
        
        .notification-header {
            background: linear-gradient(135deg, var(--primary), var(--secondary));
            color: white;
            padding: 1.5rem;
        }
        
        .notification-title-main {
            font-size: 1.5rem;
            font-weight: 600;
            margin: 0;
        }
        
        .notification-meta {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-top: 0.5rem;
            opacity: 0.9;
            font-size: 0.9rem;
        }
        
        .notification-body {
            padding: 2rem;
        }
        
        .notification-content {
            font-size: 1.1rem;
            line-height: 1.6;
            color: var(--dark);
            margin-bottom: 1.5rem;
        }
        
        .notification-type {
            display: inline-block;
            padding: 0.25rem 0.75rem;
            border-radius: 20px;
            font-size: 0.85rem;
            font-weight: 500;
            margin-right: 1rem;
        }
        
        .type-success {
            background: rgba(40, 167, 69, 0.1);
            color: var(--success);
        }
        
        .type-validation {
            background: rgba(23, 162, 184, 0.1);
            color: var(--info);
        }
        
        .type-info {
            background: rgba(102, 102, 102, 0.1);
            color: var(--accent);
        }
        
        .related-section {
            background: var(--light);
            border-radius: 8px;
            padding: 1.5rem;
            margin-top: 1.5rem;
        }
        
        .related-title {
            font-weight: 600;
            color: var(--secondary);
            margin-bottom: 1rem;
        }
        
        .devis-info {
            display: flex;
            align-items: center;
            gap: 1rem;
        }
        
        .devis-code {
            font-weight: 600;
            color: var(--primary);
        }
        
        .action-buttons {
            display: flex;
            gap: 1rem;
            margin-top: 2rem;
            padding-top: 2rem;
            border-top: 1px solid #eee;
        }
        
        @media (max-width: 768px) {
            .notification-title-main {
                font-size: 1.2rem;
            }
            
            .notification-meta {
                flex-direction: column;
                align-items: flex-start;
                gap: 0.5rem;
            }
            
            .notification-body {
                padding: 1.5rem;
            }
            
            .action-buttons {
                flex-direction: column;
            }
            
            .action-buttons .btn {
                width: 100%;
            }
        }
    </style>
HTML;
include 'includes/header.php';
?>

<div class="notification-detail-container">
        <div class="notification-card">
            <div class="notification-header">
                <h1 class="notification-title-main">
                    <i class="fas fa-bell me-2"></i>
                    <?php echo htmlspecialchars($notification['titre']); ?>
                </h1>
                <div class="notification-meta">
                    <div>
                        <span class="notification-type <?php echo getTypeClass($notification['type']); ?>">
                            <?php echo ucfirst($notification['type']); ?>
                        </span>
                        <span>
                            <i class="far fa-clock me-1"></i>
                            <?php echo date('d/m/Y à H:i', strtotime($notification['created_at'])); ?>
                        </span>
                    </div>
                    <div>
                        <?php if ($notification['is_read']): ?>
                            <span class="badge bg-success">
                                <i class="fas fa-check-circle me-1"></i>Lu
                            </span>
                        <?php else: ?>
                            <span class="badge bg-warning">
                                <i class="fas fa-clock me-1"></i>Non lu
                            </span>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
            
            <div class="notification-body">
                <div class="notification-content">
                    <?php echo nl2br(htmlspecialchars($notification['message'])); ?>
                </div>
                
                <?php if ($notification['devis_id']): ?>
                    <div class="related-section">
                        <h3 class="related-title">
                            <i class="fas fa-file-invoice-dollar me-2"></i>
                            Devis associé
                        </h3>
                        <div class="devis-info">
                            <div>
                                <span>Code du devis :</span>
                                <span class="devis-code">
                                    <?php echo htmlspecialchars($notification['code_devis']); ?>
                                </span>
                            </div>
                            <a href="devis_detail.php?id=<?php echo $notification['devis_id']; ?>" 
                               class="btn btn-sm btn-primary">
                                <i class="fas fa-eye me-1"></i>Voir le devis
                            </a>
                        </div>
                    </div>
                <?php endif; ?>
                
                <div class="action-buttons">
                    <a href="javascript:history.back()" class="btn btn-secondary">
                        <i class="fas fa-arrow-left me-2"></i>Retour
                    </a>
                    <a href="notifications.php" class="btn btn-info">
                        <i class="fas fa-bell me-2"></i>Toutes les notifications
                    </a>
                    <?php if ($notification['devis_id']): ?>
                        <a href="liste_devis.php" class="btn btn-success">
                            <i class="fas fa-list me-2"></i>Liste des devis
                        </a>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Scripts -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>

<?php
// Fonction pour obtenir la classe CSS selon le type de notification
function getTypeClass($type) {
    switch ($type) {
        case 'success':
            return 'type-success';
        case 'validation':
            return 'type-validation';
        case 'info':
        default:
            return 'type-info';
    }
}
?>