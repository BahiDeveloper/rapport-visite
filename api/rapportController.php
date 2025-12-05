<?php

declare(strict_types=1);

header('Content-Type: application/json');

session_start();

function send_json(array $data, int $status = 200): void
{
    http_response_code($status);
    echo json_encode($data);
    exit;
}

define('CONFIG_THROW_ON_DB_ERROR', true);

try {
    require_once __DIR__ . '/../config/config.php';
    require_once __DIR__ . '/../classes/RapportService.php';

    $service = new RapportService($pdo);
} catch (Throwable $e) {
    send_json([
        'error' => 'Erreur interne',
        'details' => $e->getMessage(),
    ], 500);
}

if (!isset($_SESSION['user']) || empty($_SESSION['user'])) {
    send_json([
        'error' => 'Non authentifié',
        'code' => 'UNAUTHORIZED',
        'success' => false,
    ], 401);
}

$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';
$id = isset($_GET['id']) ? (int) $_GET['id'] : null;
$resource = $_GET['resource'] ?? 'rapport';

try {
    switch ($resource) {
        case 'rapport':
            if ($method === 'GET') {
                if (!$id) {
                    send_json(['error' => 'Identifiant manquant'], 400);
                }
                $data = $service->getRapport($id);
                send_json(['success' => true, 'data' => $data]);
            }

            $input = file_get_contents('php://input');
            $payload = $input ? json_decode($input, true) : [];
            if (!is_array($payload)) {
                send_json(['error' => 'Corps de requête JSON invalide'], 400);
            }

            if ($method === 'POST') {
                $result = $service->createRapport($payload);
                send_json($result, 201);
            }

            if ($method === 'PUT') {
                if (!$id) {
                    send_json(['error' => 'Identifiant manquant'], 400);
                }
                $result = $service->updateRapport($id, $payload);
                send_json($result);
            }

            send_json(['error' => 'Méthode non autorisée'], 405);

        case 'pdf':
            if ($method !== 'POST' || !$id) {
                send_json(['error' => 'Requête invalide'], 400);
            }

            if (empty($_FILES['pdf'])) {
                send_json(['error' => 'PDF requis'], 400);
            }

            $path = $service->storePdf($id, $_FILES['pdf']);
            send_json(['success' => true, 'pdf_url' => $path]);

        case 'ouvrage':
            if ($method !== 'DELETE' || !$id) {
                send_json(['error' => 'Requête invalide'], 400);
            }
            $service->deleteOuvrage($id);
            send_json(['success' => true]);

        case 'photo':
            if ($method !== 'DELETE' || !$id) {
                send_json(['error' => 'Requête invalide'], 400);
            }
            $service->deletePhoto($id);
            send_json(['success' => true]);

        case 'photo-upload':
            if ($method !== 'POST' || !$id) {
                send_json(['error' => 'Requête invalide'], 400);
            }
            if (empty($_FILES['photo'])) {
                send_json(['error' => 'Photo requise'], 400);
            }
            $photo = $service->uploadPhoto($id, $_FILES['photo']);
            send_json(['success' => true, 'photo' => $photo], 201);

        default:
            send_json(['error' => 'Ressource inconnue'], 404);
    }
} catch (InvalidArgumentException $e) {
    send_json(['error' => $e->getMessage()], 400);
} catch (RuntimeException $e) {
    send_json(['error' => $e->getMessage()], 422);
} catch (Throwable $e) {
    send_json(['error' => 'Erreur interne', 'details' => $e->getMessage()], 500);
}
