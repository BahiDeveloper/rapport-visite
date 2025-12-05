<?php
// controller/notifications_ajax.php
// Gestionnaire AJAX pour les notifications

session_start();

// Vérifier l'authentification
if (!isset($_SESSION['user']) || empty($_SESSION['user'])) {
    header('Content-Type: application/json');
    echo json_encode(['success' => false, 'message' => 'Non authentifié']);
    exit;
}

include_once('../config/config.php');
require_once('../classes/NotificationManager.php');

$notificationManager = new NotificationManager($pdo);
$userRole = $_SESSION['user']['role_id'] ?? 0;
$userId = $_SESSION['user']['id'] ?? 0;

// Définir le type de réponse
header('Content-Type: application/json');

// Récupérer l'action demandée
$action = $_POST['action'] ?? $_GET['action'] ?? '';

switch ($action) {
    case 'get_count':
        // Obtenir le nombre de notifications non lues
        $count = $notificationManager->countUnreadNotifications($userRole, $userId);
        echo json_encode(['success' => true, 'count' => $count]);
        break;
        
    case 'get_recent':
        // Obtenir les notifications récentes
        $limit = intval($_POST['limit'] ?? 5);
        $offset = intval($_POST['offset'] ?? 0);
        $notifications = $notificationManager->getNotificationsForRole($userRole, $userId, $limit, $offset, false);
        
        // Formatage des notifications pour le frontend
        $formattedNotifications = [];
        foreach ($notifications as $notif) {
            $formattedNotifications[] = [
                'id' => $notif['id'],
                'titre' => $notif['titre'],
                'message' => $notif['message'],
                'type' => $notif['type'],
                'is_read' => $notif['is_read'],
                'created_at' => $notif['created_at'],
                'devis_id' => $notif['devis_id'],
                'code_devis' => $notif['code_devis'] ?? null
            ];
        }
        
        echo json_encode(['success' => true, 'notifications' => $formattedNotifications]);
        break;
        
    case 'mark_read':
        // Marquer une notification comme lue
        $notificationId = intval($_POST['notification_id'] ?? 0);
        
        if ($notificationId) {
            try {
                $sql = "UPDATE notifications 
                        SET is_read = 1 
                        WHERE id = :id 
                        AND (role_id = :role_id OR role_id = 0 OR user_id = :user_id)";
                
                $stmt = $pdo->prepare($sql);
                $stmt->execute([
                    'id' => $notificationId,
                    'role_id' => $userRole,
                    'user_id' => $userId
                ]);
                
                echo json_encode(['success' => true]);
            } catch (PDOException $e) {
                echo json_encode(['success' => false, 'message' => 'Erreur lors de la mise à jour']);
            }
        } else {
            echo json_encode(['success' => false, 'message' => 'ID de notification manquant']);
        }
        break;
        
    case 'mark_all_read':
        // Marquer toutes les notifications comme lues
        try {
            $sql = "UPDATE notifications 
                    SET is_read = 1 
                    WHERE is_read = 0 
                    AND (
                        role_id = :role_id 
                        OR role_id = 0 
                        OR user_id = :user_id
                    )";
            
            $stmt = $pdo->prepare($sql);
            $stmt->execute([
                'role_id' => $userRole,
                'user_id' => $userId
            ]);
            
            $count = $stmt->rowCount();
            echo json_encode(['success' => true, 'count' => $count]);
        } catch (PDOException $e) {
            echo json_encode(['success' => false, 'message' => 'Erreur lors de la mise à jour']);
        }
        break;
        
    case 'get_all':
        // Obtenir toutes les notifications avec pagination
        $limit = intval($_POST['limit'] ?? 20);
        $offset = intval($_POST['offset'] ?? 0);
        $filter = $_POST['filter'] ?? 'all'; // all, unread, read
        
        try {
            $sql = "SELECT n.*, d.code_devis 
                    FROM notifications n
                    LEFT JOIN devis d ON n.devis_id = d.id
                    WHERE (
                        n.role_id = :role_id 
                        OR n.role_id = 0 
                        OR n.user_id = :user_id
                    )";
            
            if ($filter === 'unread') {
                $sql .= " AND n.is_read = 0";
            } elseif ($filter === 'read') {
                $sql .= " AND n.is_read = 1";
            }
            
            $sql .= " ORDER BY n.created_at DESC LIMIT :limit OFFSET :offset";
            
            $stmt = $pdo->prepare($sql);
            $stmt->bindValue(':role_id', $userRole, PDO::PARAM_INT);
            $stmt->bindValue(':user_id', $userId, PDO::PARAM_INT);
            $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
            $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
            $stmt->execute();
            
            $notifications = $stmt->fetchAll(PDO::FETCH_ASSOC);
            echo json_encode(['success' => true, 'notifications' => $notifications]);
        } catch (PDOException $e) {
            echo json_encode(['success' => false, 'message' => 'Erreur lors de la récupération']);
        }
        break;
        
    default:
        echo json_encode(['success' => false, 'message' => 'Action non reconnue']);
        break;
}
?>