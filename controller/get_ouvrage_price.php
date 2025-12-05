<?php
// Fichier: controller/get_ouvrage_price.php
include_once('../config/config.php');

header('Content-Type: application/json');

$ouvrageId = isset($_GET['ouvrage_id']) ? intval($_GET['ouvrage_id']) : 0;

if ($ouvrageId <= 0) {
    echo json_encode([
        'success' => false,
        'message' => 'ID d\'ouvrage invalide'
    ]);
    exit;
}

try {
    // D'abord, calculer le prix basé sur les produits temporaires
    $queryTemp = "
        SELECT COALESCE(SUM(quantite_utilisee * prix_unitaire), 0) as total
        FROM devis_ligne_produits_tmp
        WHERE ouvrage_id = :ouvrage_id
    ";
    $stmtTemp = $pdo->prepare($queryTemp);
    $stmtTemp->execute([':ouvrage_id' => $ouvrageId]);
    $totalTemp = $stmtTemp->fetchColumn();
    
    // Si des produits temporaires existent, utiliser ce total
    if ($totalTemp > 0) {
        echo json_encode([
            'success' => true,
            'prix_total' => $totalTemp,
            'source' => 'temp'
        ]);
        exit;
    }
    
    // Sinon, vérifier le prix dans la table ouvrages
    $queryOuvrage = "
        SELECT COALESCE(prix_total, 0) as prix_total
        FROM ouvrages
        WHERE id = :ouvrage_id
    ";
    $stmtOuvrage = $pdo->prepare($queryOuvrage);
    $stmtOuvrage->execute([':ouvrage_id' => $ouvrageId]);
    $prixOuvrage = $stmtOuvrage->fetchColumn();
    
    // Si l'ouvrage a un prix total défini, l'utiliser
    if ($prixOuvrage > 0) {
        echo json_encode([
            'success' => true,
            'prix_total' => $prixOuvrage,
            'source' => 'ouvrage'
        ]);
        exit;
    }
    
    // Sinon, vérifier s'il y a des produits associés à cet ouvrage dans une ligne de devis
    $queryDevis = "
        SELECT COALESCE(SUM(dlp.quantite_utilisee * dlp.prix_unitaire), 0) as total
        FROM devis_lignes dl
        JOIN devis_ligne_produits dlp ON dlp.devis_ligne_id = dl.id
        WHERE dl.ouvrage_id = :ouvrage_id
        GROUP BY dl.ouvrage_id
    ";
    $stmtDevis = $pdo->prepare($queryDevis);
    $stmtDevis->execute([':ouvrage_id' => $ouvrageId]);
    $totalDevis = $stmtDevis->fetchColumn();
    
    // Si des produits sont trouvés dans les lignes de devis, utiliser ce total
    if ($totalDevis > 0) {
        echo json_encode([
            'success' => true,
            'prix_total' => $totalDevis,
            'source' => 'devis'
        ]);
        exit;
    }
    
    // Si aucun prix n'est trouvé, retourner 0
    echo json_encode([
        'success' => true,
        'prix_total' => 0,
        'source' => 'default'
    ]);
} catch (PDOException $e) {
    error_log("Erreur lors de la récupération du prix: " . $e->getMessage());
    echo json_encode([
        'success' => false,
        'message' => 'Erreur lors de la récupération du prix',
        'error' => $e->getMessage()
    ]);
}