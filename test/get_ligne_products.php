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