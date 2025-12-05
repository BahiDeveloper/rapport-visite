<?php
include_once('../config/config.php');

// Fonction de logging
function debugLog($message, $filename = 'ouvrage_products_debug.log') {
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

header('Content-Type: application/json');

$ouvrageId = isset($_GET['ouvrage_id']) ? $_GET['ouvrage_id'] : 0;
$devisId = isset($_GET['devis_id']) ? $_GET['devis_id'] : 0; // AJOUT: récupérer l'ID du devis

debugLog("Début de la récupération des produits pour l'ouvrage ID: " . $ouvrageId . " (devis: " . $devisId . ")");

if (empty($ouvrageId)) {
    debugLog("ID d'ouvrage invalide");
    echo json_encode([]);
    exit;
}

try {
    // MODIFICATION IMPORTANTE: Vérifier d'abord dans la table temporaire
    $queryTemp = "
    SELECT
        t.product_id as id,
        t.designation,
        t.quantite_utilisee as quantite,
        COALESCE(p.prix_moyen, t.prix_unitaire) as prix_moyen,
        t.prix_unitaire as unit_price,
        COALESCE(p.prix_moyen, t.prix_unitaire) as prix_unitaire,
        COALESCE(p.unit, 'unité') as unite
    FROM devis_ligne_produits_tmp t
    LEFT JOIN products p ON t.product_id = p.id
    WHERE t.ouvrage_id = :ouvrage_id
    ORDER BY t.designation
    ";

    $stmtTemp = $pdo->prepare($queryTemp);
    $stmtTemp->bindParam(':ouvrage_id', $ouvrageId, PDO::PARAM_STR);
    $stmtTemp->execute();

    $produitsTmp = $stmtTemp->fetchAll(PDO::FETCH_ASSOC);
    $nbProduitsTmp = count($produitsTmp);
    
    debugLog("Nombre de produits trouvés dans la table temporaire: " . $nbProduitsTmp);
    
    // Si des produits sont trouvés dans la table temporaire, les renvoyer
    if ($nbProduitsTmp > 0) {
        // Pour chaque produit, récupérer l'unité depuis la table products
        foreach ($produitsTmp as &$produit) {
            if (!empty($produit['id'])) {
                $queryUnit = "SELECT unit FROM products WHERE id = :product_id LIMIT 1";
                $stmtUnit = $pdo->prepare($queryUnit);
                $stmtUnit->bindParam(':product_id', $produit['id'], PDO::PARAM_INT);
                $stmtUnit->execute();
                
                $unit = $stmtUnit->fetchColumn();
                if ($unit) {
                    $produit['unite'] = $unit;
                }
            }
        }
        
        debugLog("Renvoi des produits depuis la table temporaire");
        echo json_encode($produitsTmp);
        exit;
    }
    
    // Si aucun produit dans la table temporaire, rechercher dans les tables standards
    debugLog("Aucun produit dans la table temporaire, recherche dans les tables standards");
    
    // CORRECTION: Limiter aux produits du devis spécifique
    if (is_numeric($ouvrageId)) {
        // Si on a un devis_id, on filtre par ce devis spécifique
        if (!empty($devisId)) {
            $query = "
            SELECT
                p.id,
                p.product_name as designation,
                dlp.quantite_utilisee as quantite,
                p.unit as unite,
                COALESCE(p.prix_moyen, dlp.prix_unitaire) as prix_moyen,
                dlp.prix_unitaire as unit_price,
                COALESCE(p.prix_moyen, dlp.prix_unitaire) as prix_unitaire
            FROM devis_lignes dl
            INNER JOIN devis_ligne_produits dlp ON dlp.devis_ligne_id = dl.id
            INNER JOIN products p ON p.id = dlp.product_id
            WHERE dl.ouvrage_id = :ouvrage_id
            AND dl.devis_id = :devis_id
            ORDER BY p.product_name
            ";
            
            debugLog("Requête SQL avec devis spécifique: " . $query);
            
            $stmt = $pdo->prepare($query);
            $stmt->bindParam(':ouvrage_id', $ouvrageId, PDO::PARAM_INT);
            $stmt->bindParam(':devis_id', $devisId, PDO::PARAM_INT);
            $stmt->execute();
            
        } else {
            // Sinon, on prend le dernier devis qui utilise cet ouvrage
            $query = "
            SELECT
                p.id,
                p.product_name as designation,
                dlp.quantite_utilisee as quantite,
                p.unit as unite,
                COALESCE(p.prix_moyen, dlp.prix_unitaire) as prix_moyen,
                dlp.prix_unitaire as unit_price,
                COALESCE(p.prix_moyen, dlp.prix_unitaire) as prix_unitaire
            FROM devis_lignes dl
            INNER JOIN devis_ligne_produits dlp ON dlp.devis_ligne_id = dl.id
            INNER JOIN products p ON p.id = dlp.product_id
            WHERE dl.ouvrage_id = :ouvrage_id
            AND dl.devis_id = (
                SELECT MAX(devis_id)
                FROM devis_lignes
                WHERE ouvrage_id = :ouvrage_id2
            )
            ORDER BY p.product_name
            ";
            
            debugLog("Requête SQL sans devis spécifique (dernier devis): " . $query);
            
            $stmt = $pdo->prepare($query);
            $stmt->bindParam(':ouvrage_id', $ouvrageId, PDO::PARAM_INT);
            $stmt->bindParam(':ouvrage_id2', $ouvrageId, PDO::PARAM_INT);
            $stmt->execute();
        }
        
        $produits = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        debugLog("Nombre de produits trouvés dans les tables standards: " . count($produits));
        
        echo json_encode($produits);
    } else {
        // Pour les ID non numériques (comme 'groupe-123'), on renvoie un tableau vide
        debugLog("ID d'ouvrage non numérique, aucun produit à rechercher dans les tables standards");
        echo json_encode([]);
    }
    
} catch (PDOException $e) {
    debugLog("Erreur PDO : " . $e->getMessage());
    debugLog("Trace de l'erreur : " . $e->getTraceAsString());
    
    echo json_encode([
        'success' => false,
        'error' => 'Erreur lors de la récupération des produits',
        'message' => $e->getMessage()
    ]);
}
?>