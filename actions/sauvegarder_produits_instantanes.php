<?php
include_once('../config/config.php');

header('Content-Type: application/json');

try {
    $data = json_decode(file_get_contents('php://input'), true);
    
    if (empty($data['ouvrage_id'])) {
        throw new Exception("ID d'ouvrage manquant");
    }

    // Commencer une transaction
    $pdo->beginTransaction();

    // Supprimer les anciennes associations temporaires
    $stmtDelete = $pdo->prepare("
        DELETE FROM devis_ligne_produits_tmp 
        WHERE ouvrage_id = :ouvrage_id
    ");
    $stmtDelete->execute([':ouvrage_id' => $data['ouvrage_id']]);

    // Insérer les nouveaux produits
    $queryInsert = "
        INSERT INTO devis_ligne_produits_tmp (
            ouvrage_id, product_id, designation,
            quantite_utilisee, prix_unitaire, total_produit,
            created_at
        ) VALUES (
            :ouvrage_id, :product_id, :designation,
            :quantite, :prix_unitaire, (:quantite * :prix_unitaire),
            NOW()
        )
    ";
    $stmtInsert = $pdo->prepare($queryInsert);

    foreach ($data['produits'] as $produit) {
        $stmtInsert->execute([
            ':ouvrage_id' => $data['ouvrage_id'],
            ':product_id' => $produit['id'] ?? null,
            ':designation' => $produit['designation'],
            ':quantite' => $produit['quantite'],
            ':prix_unitaire' => $produit['prixUnitaire']
        ]);
    }

    $pdo->commit();

    echo json_encode(['success' => true]);
} catch (Exception $e) {
    $pdo->rollBack();
    echo json_encode([
        'success' => false,
        'message' => $e->getMessage()
    ]);
}