<?php
// Configuration de débogage PHP
ini_set('display_errors', 0);  // Désactiver l'affichage des erreurs
ini_set('log_errors', 1);      // Activer la journalisation des erreurs
error_reporting(E_ALL);

// Fonction de log sécurisée et minimal
function safeLog($message)
{
    // Option 1: Utiliser error_log() qui respecte la configuration PHP
    error_log($message);

    // Option 2 (optionnelle): Log dans un fichier spécifique si possible
    $logFile = __DIR__ . '/debug_search.log';
    @file_put_contents($logFile, date('Y-m-d H:i:s') . ' - ' . $message . PHP_EOL, FILE_APPEND);
}

// Nettoyer tous les buffers de sortie
while (ob_get_level()) {
    ob_end_clean();
}

// Vérifier et configurer les en-têtes AVANT toute sortie
header('Content-Type: application/json; charset=utf-8');
header('X-Content-Type-Options: nosniff');
header('Cache-Control: no-cache, no-store, must-revalidate');
header('Pragma: no-cache');
header('Expires: 0');

try {
    // Vérification drastique des paramètres
    if (!isset($_GET['term'])) {
        throw new Exception("Aucun terme de recherche fourni");
    }

    $searchTerm = trim($_GET['term']);
    safeLog("Recherche de client: $searchTerm");

    // Validation du terme
    if (strlen($searchTerm) < 2) {
        throw new Exception("Le terme de recherche est trop court");
    }

    // Connexion à la base de données
    include_once '../config/config.php';

    // Requête de recherche
    $query = "
        SELECT id, nom, telephone, email, localisation, en_chantier, habitation
        FROM clients1
        WHERE nom LIKE :term
        ORDER BY nom ASC
        LIMIT 10
    ";

    try {
        $stmt = $pdo->prepare($query);
        $stmt->execute([':term' => "%{$searchTerm}%"]);
        $clients = $stmt->fetchAll();

        safeLog("Clients trouvés: " . count($clients));

        // Réponse JSON
        echo json_encode([
            'success' => true,
            'clients' => $clients,
            'search_term' => $searchTerm
        ], JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
        exit;
    } catch (PDOException $e) {
        safeLog("Erreur de requête: " . $e->getMessage());
        throw new Exception("Erreur lors de la recherche");
    }
} catch (Exception $e) {
    safeLog("Erreur finale: " . $e->getMessage());

    // Réponse d'erreur JSON
    echo json_encode([
        'success' => false,
        'message' => $e->getMessage()
    ], JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
    exit;
}
