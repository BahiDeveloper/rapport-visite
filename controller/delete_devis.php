<?php
// controller/delete_devis.php
session_start();
include_once('../config/config.php');

// Vérifier si une requête POST est reçue (suppression multiple)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['devis_ids'])) {
    $devis_ids = $_POST['devis_ids'];
    $success = true;
    $message = '';
    
    try {
        $pdo->beginTransaction();
        
        // Préparer la requête de suppression
        $query = "DELETE FROM devis WHERE id = ?";
        $stmt = $pdo->prepare($query);
        
        // Supprimer chaque devis
        foreach ($devis_ids as $id) {
            if (!$stmt->execute([$id])) {
                $success = false;
                break;
            }
        }
        
        if ($success) {
            $pdo->commit();
            $count = count($devis_ids);
            $message = "$count devis supprimé(s) avec succès.";
            $_SESSION['success_message'] = $message;
        } else {
            $pdo->rollBack();
            $message = "Erreur lors de la suppression des devis.";
            $_SESSION['error_message'] = $message;
        }
        
    } catch (PDOException $e) {
        $pdo->rollBack();
        $message = "Erreur de base de données : " . $e->getMessage();
        $_SESSION['error_message'] = $message;
    }
    
    // Retourner une réponse JSON
    header('Content-Type: application/json');
    echo json_encode([
        'success' => $success,
        'message' => $message
    ]);
    exit;
}

// Suppression d'un seul devis (requête GET)
if (isset($_GET['id'])) {
    $id = (int)$_GET['id'];
    
    try {
        // Récupérer d'abord les informations du devis pour le message
        $query = "SELECT code_devis FROM devis WHERE id = ?";
        $stmt = $pdo->prepare($query);
        $stmt->execute([$id]);
        $devis = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if ($devis) {
            // Supprimer le devis
            $query = "DELETE FROM devis WHERE id = ?";
            $stmt = $pdo->prepare($query);
            
            if ($stmt->execute([$id])) {
                $_SESSION['success_message'] = "Le devis " . $devis['code_devis'] . " a été supprimé avec succès.";
            } else {
                $_SESSION['error_message'] = "Erreur lors de la suppression du devis.";
            }
        } else {
            $_SESSION['error_message'] = "Devis introuvable.";
        }
        
    } catch (PDOException $e) {
        $_SESSION['error_message'] = "Erreur de base de données : " . $e->getMessage();
    }
    
    header('Location: ../liste_devis.php');
    exit;
}

// Si aucun ID n'est fourni, rediriger
header('Location: ../liste_devis.php');
exit;
?>