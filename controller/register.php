<?php
// Fichier: controller/register.php
header('Content-Type: application/json');

// Connexion à la base de données
require_once '../config/config.php';

// Récupérer les données de la requête
$data = json_decode(file_get_contents('php://input'), true);
$name = $data['name'] ?? '';
$email = $data['email'] ?? '';
$password = $data['password'] ?? '';
$role = $data['role'] ?? '';

// Valider les entrées
if (empty($name) || empty($email) || empty($password) || empty($role)) {
    echo json_encode([
        'success' => false,
        'message' => 'Tous les champs sont requis'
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

// Valider le rôle
if (!in_array($role, ['bureau_etude', 'facturation'])) {
    echo json_encode([
        'success' => false,
        'message' => 'Rôle invalide'
    ]);
    exit;
}

try {
    // Vérifier si l'email existe déjà
    $checkQuery = "SELECT COUNT(*) FROM users WHERE email = :email";
    $checkStmt = $pdo->prepare($checkQuery);
    $checkStmt->bindParam(':email', $email, PDO::PARAM_STR);
    $checkStmt->execute();
    
    if ($checkStmt->fetchColumn() > 0) {
        echo json_encode([
            'success' => false,
            'message' => 'Cette adresse email est déjà utilisée'
        ]);
        exit;
    }
    
    // Récupérer l'ID du rôle
    $roleQuery = "SELECT id FROM roles WHERE name = :role";
    $roleStmt = $pdo->prepare($roleQuery);
    $roleStmt->bindParam(':role', $role, PDO::PARAM_STR);
    $roleStmt->execute();
    $roleId = $roleStmt->fetchColumn();
    
    if (!$roleId) {
        echo json_encode([
            'success' => false,
            'message' => 'Rôle introuvable'
        ]);
        exit;
    }
    
    // Hacher le mot de passe
    $hashedPassword = password_hash($password, PASSWORD_DEFAULT);
    
    // Insérer le nouvel utilisateur
    $insertQuery = "INSERT INTO users (role_id, name, email, password, created_at) 
                    VALUES (:role_id, :name, :email, :password, NOW())";
    
    $insertStmt = $pdo->prepare($insertQuery);
    $insertStmt->bindParam(':role_id', $roleId, PDO::PARAM_INT);
    $insertStmt->bindParam(':name', $name, PDO::PARAM_STR);
    $insertStmt->bindParam(':email', $email, PDO::PARAM_STR);
    $insertStmt->bindParam(':password', $hashedPassword, PDO::PARAM_STR);
    $insertStmt->execute();
    
    echo json_encode([
        'success' => true,
        'message' => 'Utilisateur créé avec succès'
    ]);
    
} catch (PDOException $e) {
    // Erreur de base de données
    error_log("Erreur d'inscription: " . $e->getMessage());
    echo json_encode([
        'success' => false,
        'message' => 'Erreur de connexion à la base de données'
    ]);
}
?>