<?php
include_once('../config/config.php');

// Fonction de logging
function debugLog($message, $filename = 'produits_sauvegardes_debug.log') {
    $logDir = __DIR__ . '/../logs/';
    
    // Créer le dossier logs s'il n'existe pas
    if (!is_dir($logDir)) {
        mkdir($logDir, 0777, true);
    }
    
    $logFile = $logDir . $filename;
    $timestamp = date('[Y-m-d H:i:s]');
    
    // Ajouter le message au fichier log
    file_put_contents($logFile, 
        $timestamp . ' ' . $message . PHP_EOL, 
        FILE_APPEND
    );
}

// Activer les erreurs PDO
$pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

// Recevoir les données JSON
$jsonData = file_get_contents('php://input');
debugLog("Données JSON reçues: " . $jsonData);
$data = json_decode($jsonData, true);

// Vérifier que les données requises sont présentes
if (!isset($data['ouvrage_id']) || !isset($data['produits']) || !is_array($data['produits'])) {
    echo json_encode([
        'success' => false,
        'message' => 'Données invalides'
    ]);
    exit;
}

// Ne pas convertir en entier pour préserver les IDs de type "groupe-XXXXX"
$ouvrageId = $data['ouvrage_id'];
$produits = $data['produits'];

debugLog("Sauvegarde des produits pour l'ouvrage ID: " . $ouvrageId);
debugLog("Nombre de produits reçus: " . count($produits));

try {
    // Commencer une transaction
    $pdo->beginTransaction();
    
    // D'abord nettoyer les produits existants pour cet ouvrage
    $deleteQuery = "DELETE FROM devis_ligne_produits_tmp WHERE ouvrage_id = :ouvrage_id";
    $deleteStmt = $pdo->prepare($deleteQuery);
    $deleteStmt->bindParam(':ouvrage_id', $ouvrageId, PDO::PARAM_STR);
    $deleteStmt->execute();
    
    debugLog("Suppression des anciens produits: " . $deleteStmt->rowCount() . " lignes supprimées");
    
    // Préparer la requête d'insertion
    $insertQuery = "
    INSERT INTO devis_ligne_produits_tmp
    (ouvrage_id, product_id, designation, quantite_utilisee, prix_unitaire, total_produit, created_at)
    VALUES (:ouvrage_id, :product_id, :designation, :quantite, :prix_unitaire, :total_produit, NOW())
    ";

    $insertStmt = $pdo->prepare($insertQuery);
    
    // Préparer la requête de mise à jour du prix des produits uniquement si le prix est absent
    // Met à jour à la fois le prix catalogue et le prix moyen pour les produits sans prix
    $updatePriceStmt = $pdo->prepare(
        "UPDATE products
         SET unit_price = :unit_price,
             prix_moyen = :prix_moyen,
             updated_at = NOW()
         WHERE id = :id AND (unit_price IS NULL OR unit_price = 0)"
    );
    
    // Tableau pour dédupliquer les produits
    $produitMap = [];
    
    // Première passe : regrouper les produits par ID
    foreach ($produits as $index => $produit) {
        debugLog("Traitement du produit #" . ($index + 1) . ": " . print_r($produit, true));
        
        // Vérifier si le produit a un ID ou une désignation
        if (empty($produit['id']) && empty($produit['designation'])) {
            debugLog("Produit sans ID ni désignation ignoré");
            continue;
        }
        
        // Utiliser l'ID s'il existe, sinon créer une clé basée sur la désignation
        $productId = !empty($produit['id']) ? $produit['id'] : null;
        $mapKey = $productId !== null ? 'id_' . $productId : 'name_' . $produit['designation'];
        
        $quantite = isset($produit['quantite']) ? floatval($produit['quantite']) : 0;
        $prixUnitaire = isset($produit['prixUnitaire']) ? floatval($produit['prixUnitaire']) : 0;
        $designation = isset($produit['designation']) ? $produit['designation'] : 'Produit sans nom';
        
        // Ignorer les produits avec quantité nulle
        if ($quantite <= 0) {
            debugLog("Produit avec quantité nulle ignoré: " . print_r($produit, true));
            continue;
        }
        
        // Dédupliquer en regroupant par clé et en sommant les quantités
        if (isset($produitMap[$mapKey])) {
            $produitMap[$mapKey]['quantite'] += $quantite;
        } else {
            $produitMap[$mapKey] = [
                'id' => $productId,
                'designation' => $designation,
                'quantite' => $quantite,
                'prixUnitaire' => $prixUnitaire
            ];
        }
    }
    
    // Seconde passe : insérer les produits uniques
    $totalInserted = 0;
    foreach ($produitMap as $key => $data) {
        $totalProduit = $data['quantite'] * $data['prixUnitaire'];
        $productId = $data['id'];
        
        debugLog("Insertion du produit: ID=" . $productId . ", Désignation=" . $data['designation'] . 
                ", Quantité=" . $data['quantite'] . ", Prix=" . $data['prixUnitaire']);
        
        // Insérer le produit
        $insertStmt->bindParam(':ouvrage_id', $ouvrageId, PDO::PARAM_STR);
        $insertStmt->bindParam(':product_id', $productId, PDO::PARAM_INT);
        $insertStmt->bindParam(':designation', $data['designation'], PDO::PARAM_STR);
        $insertStmt->bindParam(':quantite', $data['quantite']);
        $insertStmt->bindParam(':prix_unitaire', $data['prixUnitaire']);
        $insertStmt->bindParam(':total_produit', $totalProduit);
        $insertStmt->execute();
        
        // Mettre à jour le prix du produit dans le catalogue uniquement si l'ID est défini
        // et qu'un prix unitaire valide est fourni
        if (!empty($productId) && $data['prixUnitaire'] > 0) {
            $updatePriceStmt->execute([
                ':unit_price' => $data['prixUnitaire'],
                ':prix_moyen' => $data['prixUnitaire'],
                ':id' => $productId
            ]);
        }

        $totalInserted++;
    }
    
    // Valider la transaction
    $pdo->commit();
    
    debugLog("Total de produits insérés après déduplication: " . $totalInserted);
    
    // Gérer la mise à jour du prix de l'ouvrage si demandé
    $updateOuvragePrice = isset($data['update_ouvrage_price']) && $data['update_ouvrage_price'] === true;
    if ($updateOuvragePrice && is_numeric($ouvrageId)) {
        debugLog("Mise à jour du prix de l'ouvrage demandée pour l'ouvrage ID: " . $ouvrageId);
        // Calcul du prix total des produits
        $totalPrice = 0;
        foreach ($produitMap as $data) {
            $totalPrice += $data['quantite'] * $data['prixUnitaire'];
        }
        
        // Mise à jour du prix dans la table ouvrages
        $updateQuery = "UPDATE ouvrages SET prix_total = :prix_total WHERE id = :ouvrage_id";
        $updateStmt = $pdo->prepare($updateQuery);
        $updateStmt->bindParam(':prix_total', $totalPrice, PDO::PARAM_STR);
        $updateStmt->bindParam(':ouvrage_id', $ouvrageId, PDO::PARAM_INT);
        $updateStmt->execute();
        
        debugLog("Prix de l'ouvrage mis à jour: " . $totalPrice);
    }
    
    echo json_encode([
        'success' => true,
        'message' => 'Produits sauvegardés avec succès',
        'count' => $totalInserted
    ]);
    
} catch (PDOException $e) {
    // Annuler la transaction en cas d'erreur
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    
    debugLog("Erreur PDO: " . $e->getMessage());
    debugLog("Trace de l'erreur: " . $e->getTraceAsString());
    
    echo json_encode([
        'success' => false,
        'message' => 'Erreur lors de la sauvegarde des produits: ' . $e->getMessage()
    ]);
}
?>