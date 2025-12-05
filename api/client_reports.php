<?php
// Configuration de débogage PHP
ini_set('display_errors', 0);  // Désactiver l'affichage des erreurs
ini_set('log_errors', 1);      // Activer la journalisation des erreurs
error_reporting(E_ALL);

// Chemin de log adaptatif et sécurisé
$logFile = __DIR__ . '/debug_client_reports.log';

// Fonction de log détaillée et sécurisée
function safeLog($message, $data = null)
{
    global $logFile;

    try {
        $timestamp = date('Y-m-d H:i:s');
        $logMessage = "[$timestamp] $message\n";

        if ($data !== null) {
            $logMessage .= print_r($data, true) . "\n";
        }

        // Vérifier que le répertoire est accessible en écriture
        $dir = dirname($logFile);
        if (is_writable($dir)) {
            error_log($logMessage, 3, $logFile);
        } else {
            error_log($logMessage);
        }
    } catch (Exception $e) {
        // Silence en cas d'erreur d'écriture
    }
}

// Nettoyer tous les buffers de sortie
while (ob_get_level()) {
    ob_end_clean();
}

// Log des informations système
safeLog('Démarrage du script client_reports');
safeLog('Variables GET', $_GET);

try {
    // Vérification drastique des paramètres
    if (!isset($_GET['client_id'])) {
        throw new Exception("Aucun ID client fourni");
    }

    $clientId = intval($_GET['client_id']);
    safeLog('ID client', $clientId);

    // Validation de l'ID
    if ($clientId <= 0) {
        throw new Exception("ID client invalide");
    }

    // Connexion à la base de données
    include_once '../config/config.php';

    // Vérifier si le client existe
    $stmtClient = $pdo->prepare("SELECT id, nom FROM clients1 WHERE id = :id");
    $stmtClient->execute([':id' => $clientId]);
    $client = $stmtClient->fetch();

    if (!$client) {
        throw new Exception("Client non trouvé");
    }

    // Récupérer les rapports du client
    $query = "
        SELECT id, code_projet, pdf_file_path, created_at, updated_at
        FROM rapports
        WHERE client_id = :client_id
        ORDER BY created_at DESC
    ";

    $stmt = $pdo->prepare($query);
    $stmt->execute([':client_id' => $clientId]);
    $reports = $stmt->fetchAll();

    safeLog('Rapports trouvés', count($reports));

    // FORCER le type de contenu JSON avant toute sortie
    header('Content-Type: application/json; charset=utf-8');
    header('X-Content-Type-Options: nosniff');
    header('Cache-Control: no-cache, no-store, must-revalidate');
    header('Pragma: no-cache');
    header('Expires: 0');

    // Réponse JSON sécurisée
    $response = json_encode([
        'success' => true,
        'client' => $client,
        'reports' => $reports
    ], JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT | JSON_THROW_ON_ERROR);

    // Sortie JSON propre
    echo $response;
    exit;
} catch (Exception $e) {
    safeLog('Erreur finale', [
        'message' => $e->getMessage(),
        'trace' => $e->getTraceAsString()
    ]);

    // FORCER le type de contenu JSON avant toute sortie
    header('Content-Type: application/json; charset=utf-8');
    header('X-Content-Type-Options: nosniff');
    header('Cache-Control: no-cache, no-store, must-revalidate');
    header('Pragma: no-cache');
    header('Expires: 0');

    // Réponse d'erreur JSON
    $errorResponse = json_encode([
        'success' => false,
        'message' => $e->getMessage()
    ], JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT | JSON_THROW_ON_ERROR);

    echo $errorResponse;
    exit;
}
