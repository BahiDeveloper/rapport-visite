<?php
include_once('../config/config.php');

header('Content-Type: application/json');

// Vérifier si l'ID du produit est fourni
if (!isset($_GET['product_id']) || empty($_GET['product_id'])) {
    echo json_encode([
        'success' => false,
        'message' => 'ID de produit non spécifié'
    ]);
    exit;
}

$product_id = intval($_GET['product_id']);

try {
    // Récupérer les informations du produit
    $query = "
        SELECT
            id,
            product_name,
            unit,
            prix_moyen,
            unit_price,
            COALESCE(prix_moyen, unit_price) as prix_retenu
        FROM products
        WHERE id = :product_id
    ";
    
    $stmt = $pdo->prepare($query);
    $stmt->bindParam(':product_id', $product_id, PDO::PARAM_INT);
    $stmt->execute();
    $product = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$product) {
        echo json_encode([
            'success' => false,
            'message' => 'Produit non trouvé'
        ]);
        exit;
    }
    
    // Renvoyer les informations du produit
    echo json_encode([
        'success' => true,
        'product' => $product
    ]);
    
} catch (PDOException $e) {
    echo json_encode([
        'success' => false,
        'message' => 'Erreur de base de données: ' . $e->getMessage()
    ]);
}
?>