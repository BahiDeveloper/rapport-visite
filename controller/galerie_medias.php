<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/GalerieController.php';
require_once __DIR__ . '/../views/galeries/partials/media_list.php';

header('Content-Type: application/json');
header('Cache-Control: no-store, no-cache, must-revalidate');
header('Pragma: no-cache');

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    http_response_code(405);
    echo json_encode([
        'success' => false,
        'message' => 'Méthode non autorisée.'
    ]);
    exit;
}

$rapportId = isset($_GET['rapport_id']) ? (int) $_GET['rapport_id'] : 0;
if ($rapportId <= 0) {
    http_response_code(400);
    echo json_encode([
        'success' => false,
        'message' => 'Identifiant de rapport invalide.'
    ]);
    exit;
}

$clientId = isset($_GET['client_id']) ? (int) $_GET['client_id'] : 0;

try {
    $controller = new GalerieController($pdo);
    $rapport = $controller->getReportGallery($rapportId);

    if (!$rapport) {
        http_response_code(404);
        echo json_encode([
            'success' => false,
            'message' => 'Rapport introuvable.'
        ]);
        exit;
    }

    if ($clientId <= 0) {
        $clientId = (int) ($rapport['client_id'] ?? 0);
    }

    $rapportId = (int) ($rapport['id'] ?? $rapportId);
    $rapportClientId = (int) ($rapport['client_id'] ?? 0);

    $mediasHtml = renderGalerieMediaList($rapport['medias'], $rapportId, $rapportClientId);

    $clientMediaCount = 0;
    if ($clientId > 0) {
        $stmt = $pdo->prepare('SELECT COUNT(m.id) FROM medias m INNER JOIN rapports r ON r.id = m.rapport_id WHERE r.client_id = :client_id');
        $stmt->execute([':client_id' => $clientId]);
        $clientMediaCount = (int) $stmt->fetchColumn();
    }

    echo json_encode([
        'success' => true,
        'medias_html' => $mediasHtml,
        'rapport' => [
            'id' => $rapportId,
            'client_id' => $rapportClientId ?: null,
            'nb_medias' => (int) $rapport['nb_medias'],
            'nb_photos' => (int) $rapport['nb_photos'],
            'nb_ouvrages' => (int) $rapport['nb_ouvrages'],
        ],
        'client' => [
            'id' => $clientId ?: null,
            'nb_medias' => $clientMediaCount,
        ],
    ]);
} catch (Throwable $e) {
    error_log('Erreur lors du rafraîchissement des médias : ' . $e->getMessage());
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => 'Une erreur est survenue lors du chargement des médias.'
    ]);
}
