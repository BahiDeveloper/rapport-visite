<?php
include_once('../config/config.php');

header('Content-Type: application/json');

// Vérifier si l'ID de la ligne est fourni
if (!isset($_GET['ligne_id']) || empty($_GET['ligne_id'])) {
    echo json_encode([
        'success' => false,
        'message' => 'ID de ligne non spécifié'
    ]);
    exit;
}

$ligne_id = intval($_GET['ligne_id']);

try {
    // Récupérer l'ouvrage associé à la ligne pour pouvoir lire la table temporaire
    $queryOuvrage = "SELECT ouvrage_id FROM devis_lignes WHERE id = :ligne_id LIMIT 1";
    $stmtOuvrage = $pdo->prepare($queryOuvrage);
    $stmtOuvrage->bindParam(':ligne_id', $ligne_id, PDO::PARAM_INT);
    $stmtOuvrage->execute();
    $ouvrage_id = $stmtOuvrage->fetchColumn();

    if ($ouvrage_id === false) {
        echo json_encode([
            'success' => false,
            'message' => 'Ligne introuvable'
        ]);
        exit;
    }

    // Vérifier s'il existe des produits sauvegardés dans la table temporaire
    $queryTemp = "
        SELECT
            tmp.id,
            tmp.product_id,
            tmp.quantite_utilisee as quantite,
            CASE
                WHEN ABS(tmp.prix_unitaire - COALESCE(p.prix_moyen, p.unit_price, tmp.prix_unitaire)) > 1.0
                THEN tmp.prix_unitaire
                ELSE COALESCE(p.prix_moyen, p.unit_price, tmp.prix_unitaire)
            END as prix_unitaire,
            COALESCE(p.prix_moyen, tmp.prix_unitaire) as prix_moyen,
            tmp.prix_unitaire as unit_price,
            tmp.total_produit,
            COALESCE(p.product_name, tmp.designation) as designation,
            COALESCE(p.unit, 'unité') as unite,
            COALESCE(p.prix_moyen, p.unit_price, tmp.prix_unitaire) as prix_catalogue,
            tmp.prix_unitaire as prix_sauvegarde,
            CASE
                WHEN ABS(tmp.prix_unitaire - COALESCE(p.prix_moyen, p.unit_price, tmp.prix_unitaire)) > 1.0
                THEN 'personnalisé'
                ELSE 'catalogue'
            END as type_prix
        FROM devis_ligne_produits_tmp tmp
        LEFT JOIN products p ON tmp.product_id = p.id
        WHERE tmp.ouvrage_id = :ouvrage_id
        ORDER BY tmp.id ASC
    ";

    $stmtTemp = $pdo->prepare($queryTemp);
    $stmtTemp->bindParam(':ouvrage_id', $ouvrage_id, PDO::PARAM_STR);
    $stmtTemp->execute();
    $productsTmp = $stmtTemp->fetchAll(PDO::FETCH_ASSOC);

    if (!empty($productsTmp)) {
        error_log("=== RÉCUPÉRATION PRIX (TABLE TEMPORAIRE) - Ligne ID: $ligne_id / Ouvrage ID: $ouvrage_id ===");
        foreach ($productsTmp as &$productTmp) {
            if (!isset($productTmp['total_produit']) || $productTmp['total_produit'] === null) {
                $productTmp['total_produit'] = round($productTmp['quantite'] * $productTmp['prix_unitaire'], 2);
            }

            $diffTmp = abs($productTmp['prix_sauvegarde'] - $productTmp['prix_catalogue']);
            error_log("📦 {$productTmp['designation']} | Type: {$productTmp['type_prix']} | Prix final: {$productTmp['prix_unitaire']} | Catalogue: {$productTmp['prix_catalogue']} | Sauvegardé: {$productTmp['prix_sauvegarde']} | Diff: $diffTmp");
        }
        unset($productTmp);

        echo json_encode([
            'success' => true,
            'products' => $productsTmp
        ]);
        exit;
    }

    // SOLUTION 1 : LOGIQUE INTELLIGENTE SANS MODIFICATION BDD
    // Si le prix sauvegardé diffère du prix catalogue → prix personnalisé
    // Sinon → prix catalogue actuel (pour récupérer les mises à jour de prix)
    $query = "
        SELECT
            dlp.id,
            dlp.product_id,
            dlp.quantite_utilisee as quantite,
            CASE
                WHEN ABS(dlp.prix_unitaire - COALESCE(p.prix_moyen, p.unit_price, 0)) > 1.0
                THEN dlp.prix_unitaire
                ELSE COALESCE(p.prix_moyen, p.unit_price, dlp.prix_unitaire)
            END as prix_unitaire,
            COALESCE(p.prix_moyen, dlp.prix_unitaire) as prix_moyen,
            dlp.prix_unitaire as unit_price,
            dlp.total_produit,
            p.product_name as designation,
            p.unit as unite,
            COALESCE(p.prix_moyen, p.unit_price) as prix_catalogue,
            dlp.prix_unitaire as prix_sauvegarde,
            CASE
                WHEN ABS(dlp.prix_unitaire - COALESCE(p.prix_moyen, p.unit_price, 0)) > 1.0
                THEN 'personnalisé'
                ELSE 'catalogue'
            END as type_prix
        FROM devis_ligne_produits dlp
        JOIN products p ON dlp.product_id = p.id
        WHERE dlp.devis_ligne_id = :ligne_id
        ORDER BY dlp.id ASC
    ";

    $stmt = $pdo->prepare($query);
    $stmt->bindParam(':ligne_id', $ligne_id, PDO::PARAM_INT);
    $stmt->execute();
    $products = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // Log pour debugging
    error_log("=== RÉCUPÉRATION PRIX (SOLUTION 1) - Ligne ID: $ligne_id ===");
    foreach ($products as $product) {
        $diff = abs($product['prix_sauvegarde'] - $product['prix_catalogue']);
        error_log("📦 {$product['designation']} | Type: {$product['type_prix']} | Prix final: {$product['prix_unitaire']} | Catalogue: {$product['prix_catalogue']} | Sauvegardé: {$product['prix_sauvegarde']} | Diff: $diff");
    }

    // Renvoyer les produits
    echo json_encode([
        'success' => true,
        'products' => $products
    ]);

} catch (PDOException $e) {
    error_log("❌ Erreur dans get_ligne_products.php: " . $e->getMessage());
    echo json_encode([
        'success' => false,
        'message' => 'Erreur de base de données: ' . $e->getMessage()
    ]);
}
?>