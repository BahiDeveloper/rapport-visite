<?php
// Fichier: controller/delete_user.php
session_start();

// Vérifier si l'utilisateur est connecté et est administrateur
if (!isset($_SESSION['user']) || empty($_SESSION['user']) || $_SESSION['user']['role_id'] != 3) {
    echo json_encode([
        'success' => false,
        'message' => 'Accès non autorisé'
    ]);
    exit;
}

header('Content-Type: application/json');

// Connexion à la base de données
require_once '../config/config.php';

// Récupérer les données de la requête
$data = json_decode(file_get_contents('php://input'), true);
$id = $data['id'] ?? '';

// Valider les entrées
if (empty($id)) {
    echo json_encode([
        'success' => false,
        'message' => 'L\'ID de l\'utilisateur est requis'
    ]);
    exit;
}

// Vérifier si l'utilisateur essaie de se supprimer lui-même
if ($id == $_SESSION['user']['id']) {
    echo json_encode([
        'success' => false,
        'message' => 'Vous ne pouvez pas supprimer votre propre compte'
    ]);
    exit;
}

try {
    // Supprimer l'utilisateur
    $deleteQuery = "DELETE FROM users WHERE id = :id";
    $deleteStmt = $pdo->prepare($deleteQuery);
    $deleteStmt->bindParam(':id', $id, PDO::PARAM_INT);
    $deleteStmt->execute();
    
    if ($deleteStmt->rowCount() > 0) {
        echo json_encode([
            'success' => true,
            'message' => 'Utilisateur supprimé avec succès'
        ]);
    } else {
        echo json_encode([
            'success' => false,
            'message' => 'Utilisateur non trouvé'
        ]);
    }
    
} catch (PDOException $e) {
    // Erreur de base de données
    error_log("Erreur de suppression de l'utilisateur: " . $e->getMessage());
    echo json_encode([
        'success' => false,
        'message' => 'Erreur de connexion à la base de données'
    ]);
}
?>