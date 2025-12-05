<?php
include_once('../config/config.php');

header('Content-Type: application/json');

try {
    // Récupérer la liste des produits
    $query = "
        SELECT
            id,
            product_name,
            unit,
            prix_moyen,
            unit_price
        FROM products
        ORDER BY product_name ASC
    ";
    
    $stmt = $pdo->query($query);
    $products = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Renvoyer la liste des produits
    echo json_encode([
        'success' => true,
        'products' => $products
    ]);
    
} catch (PDOException $e) {
    echo json_encode([
        'success' => false,
        'message' => 'Erreur de base de données: ' . $e->getMessage()
    ]);
}
?>