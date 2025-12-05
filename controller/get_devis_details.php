<?php
include_once('../config/config.php');

header('Content-Type: application/json');

try {
    // Vérifier l'ID du devis
    $devis_id = isset($_GET['id']) ? intval($_GET['id']) : 0;

    if ($devis_id <= 0) {
        throw new Exception("ID de devis invalide");
    }

    // Récupérer les informations du devis
    $queryDevis = "
        SELECT 
            d.id, 
            d.code_devis, 
            d.date_devis, 
            d.statut, 
            d.total_ttc, 
            d.notes,
            c.nom as client_nom, 
            c.telephone as client_telephone, 
            c.email as client_email, 
            c.localisation as client_localisation
        FROM devis d
        JOIN clients1 c ON d.client_id = c.id
        WHERE d.id = :devis_id
    ";
    $stmtDevis = $pdo->prepare($queryDevis);
    $stmtDevis->execute([':devis_id' => $devis_id]);
    $devis = $stmtDevis->fetch(PDO::FETCH_ASSOC);

    if (!$devis) {
        throw new Exception("Devis non trouvé");
    }

    // Récupérer les lignes de devis
    $queryLignes = "
        SELECT 
            type_ouvrage, 
            specifications, 
            quantite, 
            prix_unitaire
        FROM devis_lignes
        WHERE devis_id = :devis_id
    ";
    $stmtLignes = $pdo->prepare($queryLignes);
    $stmtLignes->execute([':devis_id' => $devis_id]);
    $lignes = $stmtLignes->fetchAll(PDO::FETCH_ASSOC);

    // Récupérer les produits pour chaque ligne
    $lignesAvecProduits = [];
    foreach ($lignes as &$ligne) {
        $queryProduits = "
            SELECT 
                p.product_name as designation, 
                dlp.quantite_utilisee as quantite, 
                dlp.prix_unitaire as prixUnitaire
            FROM devis_ligne_produits dlp
            JOIN devis_lignes dl ON dlp.devis_ligne_id = dl.id
            JOIN products p ON dlp.product_id = p.id
            WHERE dl.devis_id = :devis_id
        ";
        $stmtProduits = $pdo->prepare($queryProduits);
        $stmtProduits->execute([':devis_id' => $devis_id]);
        $ligne['produits'] = $stmtProduits->fetchAll(PDO::FETCH_ASSOC);
        $lignesAvecProduits[] = $ligne;
    }

    // Préparer la réponse JSON
    $response = [
        'code_devis' => $devis['code_devis'],
        'date_devis' => date('d/m/Y', strtotime($devis['date_devis'])),
        'statut' => $devis['statut'],
        'total_ttc' => floatval($devis['total_ttc']),
        'notes' => $devis['notes'] ?? '',
        'client' => [
            'nom' => $devis['client_nom'],
            'telephone' => $devis['client_telephone'],
            'email' => $devis['client_email'],
            'localisation' => $devis['client_localisation']
        ],
        'ouvrages' => $lignesAvecProduits
    ];

    echo json_encode($response);
} catch (Exception $e) {
    http_response_code(400);
    echo json_encode([
        'error' => true,
        'message' => $e->getMessage()
    ]);
}