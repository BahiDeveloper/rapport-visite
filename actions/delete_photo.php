<?php
// Inclure la configuration et la connexion à la base de données
include_once('../config/config.php');

header('Content-Type: application/json');

// Vérifier si l'ID de la photo a été fourni
if (!isset($_POST['photo_id']) || empty($_POST['photo_id'])) {
    echo json_encode([
        'success' => false,
        'message' => 'ID de photo manquant'
    ]);
    exit;
}

$photoId = intval($_POST['photo_id']);

try {
    // 1. Récupérer le chemin du fichier photo
    $queryPhoto = "SELECT chemin_fichier FROM photos WHERE id = :photo_id";
    $stmtPhoto = $pdo->prepare($queryPhoto);
    $stmtPhoto->execute([':photo_id' => $photoId]);
    
    if ($stmtPhoto->rowCount() === 0) {
        echo json_encode([
            'success' => false,
            'message' => 'Photo non trouvée'
        ]);
        exit;
    }
    
    $photo = $stmtPhoto->fetch(PDO::FETCH_ASSOC);
    $cheminFichier = $photo['chemin_fichier'];
    
    // 2. Supprimer le fichier physique
    if (file_exists("../" . $cheminFichier)) {
        unlink("../" . $cheminFichier);
    }
    
    // 3. Supprimer l'enregistrement de la base de données
    $queryDeletePhoto = "DELETE FROM photos WHERE id = :photo_id";
    $stmtDeletePhoto = $pdo->prepare($queryDeletePhoto);
    $stmtDeletePhoto->execute([':photo_id' => $photoId]);
    
    echo json_encode([
        'success' => true,
        'message' => 'Photo supprimée avec succès'
    ]);

} catch (PDOException $e) {
    echo json_encode([
        'success' => false,
        'message' => 'Erreur lors de la suppression de la photo: ' . $e->getMessage()
    ]);
}