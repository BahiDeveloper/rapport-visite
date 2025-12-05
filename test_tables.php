<?php
include_once('config/config.php');

echo "=== ANALYSE ET NETTOYAGE DE LA TABLE TEMPORAIRE ===\n\n";

try {
    // 1. Analyser le contenu de la table temporaire
    echo "1. ANALYSE DE LA TABLE TEMPORAIRE\n";
    echo str_repeat("-", 50) . "\n";
    
    $queryAnalyse = "
    SELECT 
        ouvrage_id,
        COUNT(*) as nb_lignes,
        COUNT(DISTINCT product_id) as nb_produits_uniques,
        COUNT(DISTINCT designation) as nb_designations_uniques
    FROM devis_ligne_produits_tmp
    GROUP BY ouvrage_id
    ORDER BY ouvrage_id
    ";
    
    $stmtAnalyse = $pdo->prepare($queryAnalyse);
    $stmtAnalyse->execute();
    $analyses = $stmtAnalyse->fetchAll(PDO::FETCH_ASSOC);
    
    echo "Nombre d'ouvrages dans la table temporaire: " . count($analyses) . "\n\n";
    
    foreach ($analyses as $analyse) {
        echo "Ouvrage ID: {$analyse['ouvrage_id']}\n";
        echo "  - Total lignes: {$analyse['nb_lignes']}\n";
        echo "  - Produits uniques: {$analyse['nb_produits_uniques']}\n";
        echo "  - Désignations uniques: {$analyse['nb_designations_uniques']}\n";
        
        if ($analyse['nb_lignes'] > $analyse['nb_produits_uniques']) {
            echo "  ⚠️  DOUBLONS DÉTECTÉS!\n";
        }
        echo "\n";
    }
    
    // 2. Identifier les doublons spécifiques
    echo "2. DOUBLONS SPÉCIFIQUES\n";
    echo str_repeat("-", 50) . "\n";
    
    $queryDoublons = "
    SELECT 
        ouvrage_id,
        product_id,
        designation,
        COUNT(*) as nb_occurrences,
        GROUP_CONCAT(CONCAT('ID:', id, ' Q:', quantite_utilisee, ' P:', prix_unitaire) SEPARATOR ' | ') as details
    FROM devis_ligne_produits_tmp
    GROUP BY ouvrage_id, product_id, designation
    HAVING COUNT(*) > 1
    ORDER BY ouvrage_id, nb_occurrences DESC
    ";
    
    $stmtDoublons = $pdo->prepare($queryDoublons);
    $stmtDoublons->execute();
    $doublons = $stmtDoublons->fetchAll(PDO::FETCH_ASSOC);
    
    if (empty($doublons)) {
        echo "✅ Aucun doublon trouvé\n\n";
    } else {
        echo "⚠️  DOUBLONS TROUVÉS:\n\n";
        foreach ($doublons as $doublon) {
            echo "Ouvrage: {$doublon['ouvrage_id']} | Produit: {$doublon['product_id']}\n";
            echo "Désignation: {$doublon['designation']}\n";
            echo "Occurrences: {$doublon['nb_occurrences']}\n";
            echo "Détails: {$doublon['details']}\n";
            echo str_repeat("-", 30) . "\n";
        }
    }
    
    // 3. Proposer des actions de nettoyage
    echo "3. ACTIONS DE NETTOYAGE PROPOSÉES\n";
    echo str_repeat("-", 50) . "\n";
    
    $totalLignes = 0;
    foreach ($analyses as $analyse) {
        $totalLignes += $analyse['nb_lignes'];
    }
    
    echo "Options disponibles:\n";
    echo "A. Vider complètement la table temporaire\n";
    echo "B. Supprimer uniquement les doublons (garder 1 exemplaire de chaque)\n";
    echo "C. Analyser ligne par ligne un ouvrage spécifique\n";
    echo "D. Transférer les données vers les tables définitives\n";
    echo "E. Annuler (ne rien faire)\n\n";
    
    echo "Total de lignes à traiter: $totalLignes\n";
    echo "Nombre de doublons: " . count($doublons) . "\n\n";
    
    // Simulation du nettoyage (ne pas exécuter automatiquement)
    echo "4. SIMULATION DE NETTOYAGE (OPTION B)\n";
    echo str_repeat("-", 50) . "\n";
    
    if (!empty($doublons)) {
        echo "Les lignes suivantes seraient supprimées (gardant la plus récente):\n\n";
        
        foreach ($doublons as $doublon) {
            // Trouver toutes les lignes de ce doublon
            $queryDetails = "
            SELECT id, quantite_utilisee, prix_unitaire, created_at
            FROM devis_ligne_produits_tmp
            WHERE ouvrage_id = :ouvrage_id 
            AND product_id = :product_id 
            AND designation = :designation
            ORDER BY created_at DESC
            ";
            
            $stmtDetails = $pdo->prepare($queryDetails);
            $stmtDetails->bindParam(':ouvrage_id', $doublon['ouvrage_id']);
            $stmtDetails->bindParam(':product_id', $doublon['product_id']);
            $stmtDetails->bindParam(':designation', $doublon['designation']);
            $stmtDetails->execute();
            
            $details = $stmtDetails->fetchAll(PDO::FETCH_ASSOC);
            
            echo "Produit: {$doublon['designation']} (Ouvrage: {$doublon['ouvrage_id']})\n";
            echo "  À GARDER: ID {$details[0]['id']} (le plus récent)\n";
            
            for ($i = 1; $i < count($details); $i++) {
                echo "  À SUPPRIMER: ID {$details[$i]['id']}\n";
            }
            echo "\n";
        }
    }
    
    // 5. Scripts de nettoyage prêts à utiliser
    echo "5. SCRIPTS DE NETTOYAGE\n";
    echo str_repeat("-", 50) . "\n";
    
    echo "-- OPTION A: Vider complètement la table temporaire\n";
    echo "TRUNCATE TABLE devis_ligne_produits_tmp;\n\n";
    
    echo "-- OPTION B: Supprimer les doublons (garder le plus récent)\n";
    if (!empty($doublons)) {
        foreach ($doublons as $doublon) {
            echo "DELETE FROM devis_ligne_produits_tmp \n";
            echo "WHERE ouvrage_id = '{$doublon['ouvrage_id']}' \n";
            echo "  AND product_id = '{$doublon['product_id']}' \n";
            echo "  AND designation = '" . addslashes($doublon['designation']) . "' \n";
            echo "  AND id NOT IN (\n";
            echo "    SELECT * FROM (\n";
            echo "      SELECT MAX(id) FROM devis_ligne_produits_tmp \n";
            echo "      WHERE ouvrage_id = '{$doublon['ouvrage_id']}' \n";
            echo "        AND product_id = '{$doublon['product_id']}'\n";
            echo "        AND designation = '" . addslashes($doublon['designation']) . "'\n";
            echo "    ) as temp\n";
            echo "  );\n\n";
        }
    }
    
    echo "6. RECOMMANDATIONS\n";
    echo str_repeat("-", 50) . "\n";
    echo "1. Sauvegardez la table avant tout nettoyage\n";
    echo "2. Si la table temporaire contient des données importantes, transférez-les d'abord\n";
    echo "3. Modifiez votre code pour éviter les doublons futurs\n";
    echo "4. Considérez ajouter une contrainte UNIQUE sur (ouvrage_id, product_id)\n\n";
    
    echo "Script d'analyse terminé.\n";
    
} catch (PDOException $e) {
    echo "ERREUR PDO: " . $e->getMessage() . "\n";
    echo "Trace: " . $e->getTraceAsString() . "\n";
} catch (Exception $e) {
    echo "ERREUR: " . $e->getMessage() . "\n";
}
?>