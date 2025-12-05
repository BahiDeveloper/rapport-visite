<?php
// Fichier: classes/NotificationManager.php

class NotificationManager {
    private $pdo;
    
    public function __construct($pdo) {
        $this->pdo = $pdo;
    }
    
    /**
     * Crée une nouvelle notification
     * 
     * @param string $type Type de notification (devis_cree, produits_ajoutes, etc.)
     * @param string $titre Titre de la notification
     * @param string $message Message de la notification
     * @param string $entiteType Type d'entité concernée (devis, client, etc.)
     * @param int $entiteId ID de l'entité concernée
     * @param int $fromRoleId ID du rôle qui envoie la notification
     * @param int $toRoleId ID du rôle qui reçoit la notification
     * @param int|null $devisId ID du devis concerné (facultatif)
     * @param int|null $fromUserId ID de l'utilisateur qui envoie la notification (facultatif)
     * @param int|null $toUserId ID de l'utilisateur destinataire spécifique (facultatif)
     * @return int|bool ID de la notification créée ou false en cas d'erreur
     */
    public function createNotification($type, $titre, $message, $entiteType, $entiteId, 
                                       $fromRoleId, $toRoleId, $devisId = null, 
                                       $fromUserId = null, $toUserId = null) {
        try {
            $query = "
                INSERT INTO notifications (
                    type, titre, message, entite_type, entite_id, devis_id,
                    from_role_id, to_role_id, from_user_id, to_user_id
                ) VALUES (
                    :type, :titre, :message, :entite_type, :entite_id, :devis_id,
                    :from_role_id, :to_role_id, :from_user_id, :to_user_id
                )
            ";
            
            $stmt = $this->pdo->prepare($query);
            $stmt->bindParam(':type', $type);
            $stmt->bindParam(':titre', $titre);
            $stmt->bindParam(':message', $message);
            $stmt->bindParam(':entite_type', $entiteType);
            $stmt->bindParam(':entite_id', $entiteId, PDO::PARAM_INT);
            $stmt->bindParam(':devis_id', $devisId, PDO::PARAM_INT);
            $stmt->bindParam(':from_role_id', $fromRoleId, PDO::PARAM_INT);
            $stmt->bindParam(':to_role_id', $toRoleId, PDO::PARAM_INT);
            $stmt->bindParam(':from_user_id', $fromUserId, PDO::PARAM_INT);
            $stmt->bindParam(':to_user_id', $toUserId, PDO::PARAM_INT);
            
            $stmt->execute();
            return $this->pdo->lastInsertId();
            
        } catch (PDOException $e) {
            error_log("Erreur lors de la création de la notification: " . $e->getMessage());
            return false;
        }
    }
    
    /**
     * Récupère les notifications pour un rôle spécifique
     * 
     * @param int $roleId ID du rôle
     * @param int|null $userId ID de l'utilisateur spécifique (facultatif)
     * @param int $limit Nombre maximal de notifications à récupérer
     * @param int $offset Offset pour la pagination
     * @param bool $unreadOnly Ne récupérer que les notifications non lues
     * @return array Tableau de notifications
     */
    public function getNotificationsForRole($roleId, $userId = null, $limit = 20, $offset = 0, $unreadOnly = false) {
        try {
            $query = "
                SELECT n.*, u_from.name as from_user_name, u_to.name as to_user_name,
                       r_from.name as from_role_name, r_to.name as to_role_name,
                       d.code_devis, c.nom as client_nom
                FROM notifications n
                LEFT JOIN users u_from ON n.from_user_id = u_from.id
                LEFT JOIN users u_to ON n.to_user_id = u_to.id
                LEFT JOIN roles r_from ON n.from_role_id = r_from.id
                LEFT JOIN roles r_to ON n.to_role_id = r_to.id
                LEFT JOIN devis d ON n.devis_id = d.id
                LEFT JOIN clients1 c ON d.client_id = c.id
                WHERE n.to_role_id = :role_id
            ";
            
            // Ajouter des conditions optionnelles
            if ($userId !== null) {
                $query .= " AND (n.to_user_id IS NULL OR n.to_user_id = :user_id)";
            }
            
            if ($unreadOnly) {
                $query .= " AND n.is_read = 0";
            }
            
            $query .= " ORDER BY n.created_at DESC LIMIT :limit OFFSET :offset";
            
            $stmt = $this->pdo->prepare($query);
            $stmt->bindParam(':role_id', $roleId, PDO::PARAM_INT);
            
            if ($userId !== null) {
                $stmt->bindParam(':user_id', $userId, PDO::PARAM_INT);
            }
            
            $stmt->bindParam(':limit', $limit, PDO::PARAM_INT);
            $stmt->bindParam(':offset', $offset, PDO::PARAM_INT);
            
            $stmt->execute();
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
            
        } catch (PDOException $e) {
            error_log("Erreur lors de la récupération des notifications: " . $e->getMessage());
            return [];
        }
    }
    
    /**
     * Compte le nombre de notifications non lues pour un rôle spécifique
     * 
     * @param int $roleId ID du rôle
     * @param int|null $userId ID de l'utilisateur spécifique (facultatif)
     * @return int Nombre de notifications non lues
     */
    public function countUnreadNotifications($roleId, $userId = null) {
        try {
            $query = "
                SELECT COUNT(*) as count
                FROM notifications
                WHERE to_role_id = :role_id AND is_read = 0
            ";
            
            if ($userId !== null) {
                $query .= " AND (to_user_id IS NULL OR to_user_id = :user_id)";
            }
            
            $stmt = $this->pdo->prepare($query);
            $stmt->bindParam(':role_id', $roleId, PDO::PARAM_INT);
            
            if ($userId !== null) {
                $stmt->bindParam(':user_id', $userId, PDO::PARAM_INT);
            }
            
            $stmt->execute();
            $result = $stmt->fetch(PDO::FETCH_ASSOC);
            
            return (int) $result['count'];
            
        } catch (PDOException $e) {
            error_log("Erreur lors du comptage des notifications: " . $e->getMessage());
            return 0;
        }
    }
    
    /**
     * Marque une notification comme lue
     * 
     * @param int $notificationId ID de la notification
     * @return bool Succès ou échec
     */
    public function markAsRead($notificationId) {
        try {
            $query = "UPDATE notifications SET is_read = 1 WHERE id = :id";
            $stmt = $this->pdo->prepare($query);
            $stmt->bindParam(':id', $notificationId, PDO::PARAM_INT);
            return $stmt->execute();
            
        } catch (PDOException $e) {
            error_log("Erreur lors du marquage de la notification: " . $e->getMessage());
            return false;
        }
    }
    
    /**
     * Marque toutes les notifications d'un utilisateur comme lues
     * 
     * @param int $roleId ID du rôle
     * @param int|null $userId ID de l'utilisateur spécifique (facultatif)
     * @return bool Succès ou échec
     */
    public function markAllAsRead($roleId, $userId = null) {
        try {
            $query = "UPDATE notifications SET is_read = 1 WHERE to_role_id = :role_id";
            
            if ($userId !== null) {
                $query .= " AND (to_user_id IS NULL OR to_user_id = :user_id)";
            }
            
            $stmt = $this->pdo->prepare($query);
            $stmt->bindParam(':role_id', $roleId, PDO::PARAM_INT);
            
            if ($userId !== null) {
                $stmt->bindParam(':user_id', $userId, PDO::PARAM_INT);
            }
            
            return $stmt->execute();
            
        } catch (PDOException $e) {
            error_log("Erreur lors du marquage de toutes les notifications: " . $e->getMessage());
            return false;
        }
    }
    
    /**
     * Supprime une notification
     * 
     * @param int $notificationId ID de la notification
     * @return bool Succès ou échec
     */
    public function deleteNotification($notificationId) {
        try {
            $query = "DELETE FROM notifications WHERE id = :id";
            $stmt = $this->pdo->prepare($query);
            $stmt->bindParam(':id', $notificationId, PDO::PARAM_INT);
            return $stmt->execute();
            
        } catch (PDOException $e) {
            error_log("Erreur lors de la suppression de la notification: " . $e->getMessage());
            return false;
        }
    }
    
    /**
     * Crée une notification pour un nouveau devis créé
     * 
     * @param int $devisId ID du devis
     * @param string $codeDevis Code du devis
     * @param string $clientNom Nom du client
     * @param int $fromRoleId ID du rôle expéditeur
     * @param int $fromUserId ID de l'utilisateur expéditeur
     * @return int|bool ID de la notification ou false en cas d'erreur
     */
    public function notifyNewDevis($devisId, $codeDevis, $clientNom, $fromRoleId, $fromUserId) {
        $titre = "Nouveau devis créé";
        $message = "Un nouveau devis {$codeDevis} a été créé pour le client {$clientNom}.";
        
        // Si créé par le bureau d'étude, notifier la facturation
        $toRoleId = ($fromRoleId == 1) ? 2 : 1;
        
        return $this->createNotification(
            'devis_cree',
            $titre,
            $message,
            'devis',
            $devisId,
            $fromRoleId,
            $toRoleId,
            $devisId,
            $fromUserId
        );
    }
    
    /**
     * Crée une notification pour un devis modifié
     * 
     * @param int $devisId ID du devis
     * @param string $codeDevis Code du devis
     * @param string $clientNom Nom du client
     * @param int $fromRoleId ID du rôle expéditeur
     * @param int $fromUserId ID de l'utilisateur expéditeur
     * @return int|bool ID de la notification ou false en cas d'erreur
     */
    public function notifyDevisModified($devisId, $codeDevis, $clientNom, $fromRoleId, $fromUserId) {
        $titre = "Devis modifié";
        $message = "Le devis {$codeDevis} pour {$clientNom} a été modifié.";
        
        // Notifier le rôle opposé
        $toRoleId = ($fromRoleId == 1) ? 2 : 1;
        
        return $this->createNotification(
            'devis_modifie',
            $titre,
            $message,
            'devis',
            $devisId,
            $fromRoleId,
            $toRoleId,
            $devisId,
            $fromUserId
        );
    }
    
    /**
     * Crée une notification pour des produits ajoutés à un devis
     * 
     * @param int $devisId ID du devis
     * @param string $codeDevis Code du devis
     * @param string $clientNom Nom du client
     * @param int $nombreProduits Nombre de produits ajoutés
     * @param int $fromRoleId ID du rôle expéditeur
     * @param int $fromUserId ID de l'utilisateur expéditeur
     * @return int|bool ID de la notification ou false en cas d'erreur
     */
    public function notifyProductsAdded($devisId, $codeDevis, $clientNom, $nombreProduits, $fromRoleId, $fromUserId) {
        $titre = "Produits ajoutés au devis";
        $message = "{$nombreProduits} produit(s) ont été ajoutés au devis {$codeDevis} pour {$clientNom}.";
        
        // Notifier le service facturation
        $toRoleId = 2; // Facturation
        
        return $this->createNotification(
            'produits_ajoutes',
            $titre,
            $message,
            'devis',
            $devisId,
            $fromRoleId,
            $toRoleId,
            $devisId,
            $fromUserId
        );
    }
    
    /**
     * Crée une notification pour des prix modifiés dans un devis
     * 
     * @param int $devisId ID du devis
     * @param string $codeDevis Code du devis
     * @param string $clientNom Nom du client
     * @param float $montantTotal Nouveau montant total
     * @param int $fromRoleId ID du rôle expéditeur
     * @param int $fromUserId ID de l'utilisateur expéditeur
     * @return int|bool ID de la notification ou false en cas d'erreur
     */
    public function notifyPricesUpdated($devisId, $codeDevis, $clientNom, $montantTotal, $fromRoleId, $fromUserId) {
        $montantFormate = number_format($montantTotal, 0, ',', ' ') . ' F CFA';
        $titre = "Prix mis à jour";
        $message = "Les prix du devis {$codeDevis} pour {$clientNom} ont été mis à jour. Nouveau montant total: {$montantFormate}.";
        
        // Notifier le bureau d'étude
        $toRoleId = 1; // Bureau d'étude
        
        return $this->createNotification(
            'prix_modifies',
            $titre,
            $message,
            'devis',
            $devisId,
            $fromRoleId,
            $toRoleId,
            $devisId,
            $fromUserId
        );
    }
    
    /**
     * Crée une notification pour un devis validé
     * 
     * @param int $devisId ID du devis
     * @param string $codeDevis Code du devis
     * @param string $clientNom Nom du client
     * @param float $montantTotal Montant total du devis
     * @param int $fromRoleId ID du rôle expéditeur
     * @param int $fromUserId ID de l'utilisateur expéditeur
     * @return int|bool ID de la notification ou false en cas d'erreur
     */
    public function notifyDevisValidated($devisId, $codeDevis, $clientNom, $montantTotal, $fromRoleId, $fromUserId) {
        $montantFormate = number_format($montantTotal, 0, ',', ' ') . ' F CFA';
        $titre = "Devis validé";
        $message = "Le devis {$codeDevis} pour {$clientNom} d'un montant de {$montantFormate} a été validé.";
        
        // Notifier les deux rôles
        $notif1 = $this->createNotification(
            'devis_valide',
            $titre,
            $message,
            'devis',
            $devisId,
            $fromRoleId,
            1, // Bureau d'étude
            $devisId,
            $fromUserId
        );
        
        $notif2 = $this->createNotification(
            'devis_valide',
            $titre,
            $message,
            'devis',
            $devisId,
            $fromRoleId,
            2, // Facturation
            $devisId,
            $fromUserId
        );
        
        return ($notif1 && $notif2);
    }
}