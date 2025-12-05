<?php
include_once('../config/config.php');

header('Content-Type: application/json');

try {
    $stmt = $pdo->query("SELECT DISTINCT type_ouvrage AS libelle FROM ouvrages WHERE type_ouvrage IS NOT NULL AND type_ouvrage <> '' ORDER BY libelle");
    $types = $stmt->fetchAll(PDO::FETCH_ASSOC);
    echo json_encode([
        'success' => true,
        'types' => $types
    ]);
} catch (PDOException $e) {
    echo json_encode([
        'success' => false,
        'message' => 'Erreur de base de données: ' . $e->getMessage()
    ]);
}
?>