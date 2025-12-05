<?php
// Inclure la configuration et la connexion à la base de données
include_once('../config/config.php');

if (isset($_GET['id']) && is_numeric($_GET['id'])) {
    try {
        // Début de la transaction
        $pdo->beginTransaction();

        // Récupérer l'ID du rapport
        $rapportId = $_GET['id'];

        // 1. Supprimer les photos associées (et les fichiers physiques)
        $stmtPhotos = $pdo->prepare("
            SELECT p.chemin_fichier 
            FROM photos p 
            JOIN ouvrages o ON p.ouvrage_id = o.id 
            WHERE o.rapport_id = ?
        ");
        $stmtPhotos->execute([$rapportId]);
        $photos = $stmtPhotos->fetchAll(PDO::FETCH_COLUMN);

        // Supprimer les fichiers physiques
        foreach ($photos as $chemin) {
            if (file_exists($chemin)) {
                unlink($chemin);
            }
        }

        // 2. Supprimer le rapport (cela supprimera automatiquement les ouvrages et photos associés)
        $stmtRapport = $pdo->prepare("DELETE FROM rapports WHERE id = ?");
        $stmtRapport->execute([$rapportId]);

        // Valider la transaction
        $pdo->commit();

        // Redirection avec message de succès
        header('Location: ../index.php?message=Rapport supprimé avec succès');
        exit();

    } catch(Exception $e) {
        // En cas d'erreur, annuler la transaction
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        header('Location: ../index.php?error=Erreur lors de la suppression : ' . urlencode($e->getMessage()));
        exit();
    }
} else {
    header('Location: ../index.php?error=ID de rapport invalide');
    exit();
}
?>