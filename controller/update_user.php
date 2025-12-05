<?php
// Fichier: controller/update_user.php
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
$name = $data['name'] ?? '';
$email = $data['email'] ?? '';
$password = $data['password'] ?? '';
$role_id = $data['role_id'] ?? '';
$is_active = $data['is_active'] ?? 1;

// Valider les entrées
if (empty($id) || empty($name) || empty($email) || empty($role_id)) {
    echo json_encode([
        'success' => false,
        'message' => 'Les champs id, nom, email et rôle sont requis'
    ]);
    exit;
}

// Valider l'email
if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    echo json_encode([
        'success' => false,
        'message' => 'Adresse email invalide'
    ]);
    exit;
}

try {
    // Vérifier si l'email existe déjà (pour un autre utilisateur)
    $checkQuery = "SELECT COUNT(*) FROM users WHERE email = :email AND id != :id";
    $checkStmt = $pdo->prepare($checkQuery);
    $checkStmt->bindParam(':email', $email, PDO::PARAM_STR);
    $checkStmt->bindParam(':id', $id, PDO::PARAM_INT);
    $checkStmt->execute();
    
    if ($checkStmt->fetchColumn() > 0) {
        echo json_encode([
            'success' => false,
            'message' => 'Cette adresse email est déjà utilisée par un autre utilisateur'
        ]);
        exit;
    }
    
    // Mettre à jour l'utilisateur
    if (!empty($password)) {
        // Si un nouveau mot de passe est fourni
        $hashedPassword = password_hash($password, PASSWORD_DEFAULT);
        $updateQuery = "UPDATE users SET name = :name, email = :email, password = :password, role_id = :role_id, is_active = :is_active, updated_at = NOW() WHERE id = :id";
        $updateStmt = $pdo->prepare($updateQuery);
        $updateStmt->bindParam(':password', $hashedPassword, PDO::PARAM_STR);
    } else {
        // Si aucun nouveau mot de passe n'est fourni
        $updateQuery = "UPDATE users SET name = :name, email = :email, role_id = :role_id, is_active = :is_active, updated_at = NOW() WHERE id = :id";
        $updateStmt = $pdo->prepare($updateQuery);
    }
    
    $updateStmt->bindParam(':name', $name, PDO::PARAM_STR);
    $updateStmt->bindParam(':email', $email, PDO::PARAM_STR);
    $updateStmt->bindParam(':role_id', $role_id, PDO::PARAM_INT);
    $updateStmt->bindParam(':is_active', $is_active, PDO::PARAM_INT);
    $updateStmt->bindParam(':id', $id, PDO::PARAM_INT);
    $updateStmt->execute();
    
    echo json_encode([
        'success' => true,
        'message' => 'Utilisateur mis à jour avec succès'
    ]);
    
} catch (PDOException $e) {
    // Erreur de base de données
    error_log("Erreur de mise à jour de l'utilisateur: " . $e->getMessage());
    echo json_encode([
        'success' => false,
        'message' => 'Erreur de connexion à la base de données'
    ]);
}
?>