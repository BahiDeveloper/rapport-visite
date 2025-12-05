<?php
// Fichier: controller/synchro_prix_ouvrages.php
include_once('../config/config.php');

header('Content-Type: application/json');

try {
    // Récupérer tous les ouvrages
    $query = "SELECT id FROM ouvrages";
    $stmt = $pdo->prepare($query);
    $stmt->execute();
    $ouvrages = $stmt->fetchAll(PDO::FETCH_COLUMN);

    $updates = 0;
    $pdo->beginTransaction();

    foreach ($ouvrages as $ouvrageId) {
        // Calculer le prix total des produits pour cet ouvrage
        $queryProduits = "
            SELECT COALESCE(SUM(quantite_utilisee * prix_unitaire), 0) as total
            FROM devis_ligne_produits_tmp
            WHERE ouvrage_id = :ouvrage_id
        ";
        $stmtProduits = $pdo->prepare($queryProduits);
        $stmtProduits->execute([':ouvrage_id' => $ouvrageId]);
        $total = $stmtProduits->fetchColumn();

        // Mettre à jour le prix total de l'ouvrage dans la table ouvrages
        if ($total > 0) {
            $queryUpdate = "
                UPDATE ouvrages
                SET prix_total = :prix_total
                WHERE id = :ouvrage_id
            ";
            $stmtUpdate = $pdo->prepare($queryUpdate);
            $stmtUpdate->execute([
                ':prix_total' => $total,
                ':ouvrage_id' => $ouvrageId
            ]);
            $updates++;
        }

        // Mettre à jour également toutes les lignes de devis liées à cet ouvrage
        $queryUpdateLignes = "
            UPDATE devis_lignes
            SET prix_unitaire = :prix_unitaire,
                total_ligne = quantite * :prix_unitaire
            WHERE ouvrage_id = :ouvrage_id
        ";
        $stmtUpdateLignes = $pdo->prepare($queryUpdateLignes);
        $stmtUpdateLignes->execute([
            ':prix_unitaire' => $total,
            ':ouvrage_id' => $ouvrageId
        ]);
    }

    // Mettre à jour les totaux des devis
    $queryUpdateDevis = "
        UPDATE devis d
        SET total_ttc = (
            SELECT COALESCE(SUM(dl.total_ligne), 0)
            FROM devis_lignes dl
            WHERE dl.devis_id = d.id
        )
    ";
    $stmtUpdateDevis = $pdo->prepare($queryUpdateDevis);
    $stmtUpdateDevis->execute();

    $pdo->commit();

    echo json_encode([
        'success' => true,
        'message' => "Synchronisation réussie. $updates ouvrages mis à jour.",
        'updates' => $updates
    ]);
} catch (Exception $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    
    error_log("Erreur lors de la synchronisation des prix: " . $e->getMessage());
    
    echo json_encode([
        'success' => false,
        'message' => "Erreur: " . $e->getMessage()
    ]);
}