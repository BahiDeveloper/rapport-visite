<?php
// Inclure la configuration et la connexion à la base de données
include_once('../config/config.php');

header('Content-Type: application/json');

// Vérifier si l'ID de l'ouvrage a été fourni
if (!isset($_POST['ouvrage_id']) || empty($_POST['ouvrage_id'])) {
    echo json_encode([
        'success' => false,
        'message' => 'ID d\'ouvrage manquant'
    ]);
    exit;
}

$ouvrageId = intval($_POST['ouvrage_id']);

try {
    // Démarrer une transaction
    $pdo->beginTransaction();

    // 1. Supprimer d'abord les photos associées à cet ouvrage (contrainte de clé étrangère)
    // Récupérer les chemins des fichiers photos pour pouvoir les supprimer du serveur
    $queryPhotos = "SELECT chemin_fichier FROM photos WHERE ouvrage_id = :ouvrage_id";
    $stmtPhotos = $pdo->prepare($queryPhotos);
    $stmtPhotos->execute([':ouvrage_id' => $ouvrageId]);
    $photos = $stmtPhotos->fetchAll(PDO::FETCH_ASSOC);

    // Supprimer les fichiers physiques
    foreach ($photos as $photo) {
        $cheminFichier = $photo['chemin_fichier'];
        if (file_exists("../" . $cheminFichier)) {
            unlink("../" . $cheminFichier);
        }
    }

    // Supprimer les enregistrements de photos de la base de données
    $queryDeletePhotos = "DELETE FROM photos WHERE ouvrage_id = :ouvrage_id";
    $stmtDeletePhotos = $pdo->prepare($queryDeletePhotos);
    $stmtDeletePhotos->execute([':ouvrage_id' => $ouvrageId]);

    // 2. Supprimer l'ouvrage lui-même
    $queryDeleteOuvrage = "DELETE FROM ouvrages WHERE id = :ouvrage_id";
    $stmtDeleteOuvrage = $pdo->prepare($queryDeleteOuvrage);
    $stmtDeleteOuvrage->execute([':ouvrage_id' => $ouvrageId]);

    // Valider la transaction
    $pdo->commit();

    echo json_encode([
        'success' => true,
        'message' => 'Ouvrage supprimé avec succès'
    ]);

} catch (PDOException $e) {
    // Annuler la transaction en cas d'erreur
    $pdo->rollBack();

    echo json_encode([
        'success' => false,
        'message' => 'Erreur lors de la suppression de l\'ouvrage: ' . $e->getMessage()
    ]);
}