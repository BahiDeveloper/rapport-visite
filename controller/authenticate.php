<?php
// Fichier: controller/authenticate.php
header('Content-Type: application/json');

// Récupération des données
$data = json_decode(file_get_contents('php://input'), true);
$email = $data['email'] ?? '';
$password = $data['password'] ?? '';

// Vérification des données
if (empty($email) || empty($password)) {
    echo json_encode([
        'success' => false,
        'message' => 'Veuillez remplir tous les champs'
    ]);
    exit;
}

// Connexion à la base de données
require_once '../config/config.php';

try {
    // Récupération de l'utilisateur
    $query = "SELECT u.*, r.name as role_name 
              FROM users u 
              JOIN roles r ON u.role_id = r.id 
              WHERE u.email = :email AND u.is_active = 1";
    $stmt = $pdo->prepare($query);
    $stmt->bindParam(':email', $email, PDO::PARAM_STR);
    $stmt->execute();
    
    if ($stmt->rowCount() == 0) {
        echo json_encode([
            'success' => false,
            'message' => 'Email ou mot de passe incorrect'
        ]);
        exit;
    }
    
    $user = $stmt->fetch(PDO::FETCH_ASSOC);
    
    // Vérification du mot de passe
    if (!password_verify($password, $user['password'])) {
        echo json_encode([
            'success' => false,
            'message' => 'Email ou mot de passe incorrect'
        ]);
        exit;
    }
    
    // Mise à jour de la dernière connexion
    $updateQuery = "UPDATE users SET last_login = NOW() WHERE id = :id";
    $updateStmt = $pdo->prepare($updateQuery);
    $updateStmt->bindParam(':id', $user['id'], PDO::PARAM_INT);
    $updateStmt->execute();
    
    // Création de la session
    session_start();
    $_SESSION['user'] = [
        'id' => $user['id'],
        'name' => $user['name'],
        'email' => $user['email'],
        'role_id' => $user['role_id'],
        'role' => $user['role_name']
    ];
    
    echo json_encode([
        'success' => true,
        'message' => 'Connexion réussie'
    ]);
    
} catch (PDOException $e) {
    echo json_encode([
        'success' => false,
        'message' => 'Erreur de connexion à la base de données'
    ]);
    
    // Log de l'erreur
    error_log('Erreur d\'authentification: ' . $e->getMessage());
}
?>