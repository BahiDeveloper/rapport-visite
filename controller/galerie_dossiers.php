<?php

require_once '../config/config.php';
require_once 'GalerieController.php';

header('Content-Type: application/json');
header('Cache-Control: no-store, no-cache, must-revalidate');
header('Pragma: no-cache');
header('Expires: 0');

$controller = new GalerieController($pdo);
$method = $_SERVER['REQUEST_METHOD'];

try {
    if ($method === 'GET') {
        $clientId = isset($_GET['client_id']) ? (int) $_GET['client_id'] : 0;
        if ($clientId <= 0) {
            throw new InvalidArgumentException('Le paramètre client_id est requis.');
        }

        $response = [
            'success' => true,
            'dossiers' => $controller->getClientDossiers($clientId),
        ];

        if (isset($_GET['dossier_id']) && is_numeric($_GET['dossier_id'])) {
            $dossierId = (int) $_GET['dossier_id'];
            $controller->ensureDossierOwnership($dossierId, $clientId);
            $response['assignments'] = $controller->getDossierAssignments($dossierId);
        }

        echo json_encode($response);
        exit;
    }

    if ($method !== 'POST') {
        throw new InvalidArgumentException('Méthode HTTP non prise en charge.');
    }

    $raw = file_get_contents('php://input');
    $data = json_decode($raw, true);
    if (!is_array($data)) {
        $data = $_POST;
    }

    $action = $data['action'] ?? null;
    if (!$action) {
        throw new InvalidArgumentException('Le paramètre action est requis.');
    }

    switch ($action) {
        case 'create':
            $clientId = isset($data['client_id']) ? (int) $data['client_id'] : 0;
            $titre = isset($data['titre']) ? (string) $data['titre'] : '';
            $rapportId = isset($data['rapport_id']) && $data['rapport_id'] !== '' ? (int) $data['rapport_id'] : null;
            $description = $data['description'] ?? null;
            $couleur = $data['couleur'] ?? null;
            $icone = $data['icone'] ?? null;

            if ($clientId <= 0) {
                throw new InvalidArgumentException('Le client est requis pour créer un dossier.');
            }

            $dossier = $controller->createClientDossier($clientId, $rapportId, $titre, $description, $couleur, $icone);
            echo json_encode([
                'success' => true,
                'dossier' => $dossier,
            ]);
            break;

        case 'update':
            $dossierId = isset($data['dossier_id']) ? (int) $data['dossier_id'] : 0;
            $clientId = isset($data['client_id']) ? (int) $data['client_id'] : 0;
            if ($dossierId <= 0 || $clientId <= 0) {
                throw new InvalidArgumentException('Les identifiants du dossier et du client sont requis.');
            }

            $controller->ensureDossierOwnership($dossierId, $clientId);
            $fields = array_intersect_key($data, array_flip(['titre', 'description', 'couleur', 'icone']));
            $dossier = $controller->updateClientDossier($dossierId, $fields);

            echo json_encode([
                'success' => true,
                'dossier' => $dossier,
            ]);
            break;

        case 'delete':
            $dossierId = isset($data['dossier_id']) ? (int) $data['dossier_id'] : 0;
            $clientId = isset($data['client_id']) ? (int) $data['client_id'] : 0;
            if ($dossierId <= 0 || $clientId <= 0) {
                throw new InvalidArgumentException('Les identifiants du dossier et du client sont requis.');
            }

            $controller->ensureDossierOwnership($dossierId, $clientId);
            $result = $controller->deleteClientDossier($dossierId);

            if (!is_array($result)) {
                $result = [
                    'deleted' => (bool) $result,
                    'media_ids' => [],
                    'rapport_ids' => [],
                ];
            }

            echo json_encode([
                'success' => !empty($result['deleted']),
                'deleted_media_ids' => $result['media_ids'] ?? [],
                'deleted_rapport_ids' => $result['rapport_ids'] ?? [],
            ]);
            break;

        case 'sync-items':
            $dossierId = isset($data['dossier_id']) ? (int) $data['dossier_id'] : 0;
            $clientId = isset($data['client_id']) ? (int) $data['client_id'] : 0;
            $mediaIds = isset($data['media_ids']) && is_array($data['media_ids']) ? $data['media_ids'] : [];

            if ($dossierId <= 0 || $clientId <= 0) {
                throw new InvalidArgumentException('Les identifiants du dossier et du client sont requis.');
            }

            $controller->ensureDossierOwnership($dossierId, $clientId);
            $assignments = $controller->syncClientDossierItems($dossierId, $mediaIds);

            echo json_encode([
                'success' => true,
                'assignments' => $assignments,
            ]);
            break;

        case 'assign-item':
            $clientId = isset($data['client_id']) ? (int) $data['client_id'] : 0;
            $itemType = isset($data['item_type']) ? (string) $data['item_type'] : '';
            $itemId = isset($data['item_id']) ? (int) $data['item_id'] : 0;
            $dossierIds = isset($data['dossier_ids']) && is_array($data['dossier_ids']) ? $data['dossier_ids'] : [];

            $dossierClientMap = [];
            if (isset($data['dossier_client_map']) && is_array($data['dossier_client_map'])) {
                foreach ($data['dossier_client_map'] as $dossierId => $ownerId) {
                    $dossierId = (int) $dossierId;
                    $ownerId = (int) $ownerId;
                    if ($dossierId > 0 && $ownerId > 0) {
                        $dossierClientMap[$dossierId] = $ownerId;
                    }
                }
            }

            $allowedClientIds = [];
            if (isset($data['allowed_client_ids']) && is_array($data['allowed_client_ids'])) {
                $allowedClientIds = array_values(array_unique(array_filter(array_map('intval', $data['allowed_client_ids']), static fn ($id) => $id > 0)));
            }

            $targetOwnerId = isset($data['target_owner_id']) ? (int) $data['target_owner_id'] : 0;

            if ($clientId <= 0 || $itemId <= 0) {
                throw new InvalidArgumentException('Les identifiants de l\'élément et du client sont requis.');
            }

            if ($itemType !== 'media') {
                throw new InvalidArgumentException('Seuls les médias peuvent être assignés à des dossiers.');
            }

            $assignments = $controller->syncItemDossiers($itemType, $itemId, $clientId, $dossierIds, $dossierClientMap, $allowedClientIds, $targetOwnerId);
            $refreshClientIds = array_merge([$clientId], $allowedClientIds, array_values($dossierClientMap));
            $dossiers = $controller->getClientDossiers($refreshClientIds);

            echo json_encode([
                'success' => true,
                'dossier_ids' => $assignments,
                'dossiers' => $dossiers,
            ]);
            break;

        case 'bulk-assign':
            $dossierId = isset($data['dossier_id']) ? (int) $data['dossier_id'] : 0;
            $clientId = isset($data['client_id']) ? (int) $data['client_id'] : 0;
            $mediaIds = isset($data['media_ids']) && is_array($data['media_ids']) ? $data['media_ids'] : [];
            $dossierOwnerId = isset($data['dossier_owner_id']) ? (int) $data['dossier_owner_id'] : 0;
            $allowedClientIds = [];
            if (isset($data['allowed_client_ids']) && is_array($data['allowed_client_ids'])) {
                $allowedClientIds = array_values(array_unique(array_filter(array_map('intval', $data['allowed_client_ids']), static fn ($id) => $id > 0)));
            }

            if ($dossierId <= 0 || $clientId <= 0) {
                throw new InvalidArgumentException('Les identifiants du dossier et du client sont requis.');
            }

            if ($dossierOwnerId <= 0) {
                $dossierOwnerId = $clientId;
            }

            $controller->ensureDossierOwnership($dossierId, $dossierOwnerId);
            $result = $controller->assignMultipleMediaToDossier($dossierId, $clientId, $mediaIds, $dossierOwnerId, $allowedClientIds);

            $processed = isset($result['processed_ids']) && is_array($result['processed_ids'])
                ? array_values(array_unique(array_map('intval', $result['processed_ids'])))
                : [];

            $refreshClientIds = array_merge([$dossierOwnerId, $clientId], $allowedClientIds);
            $dossiers = $controller->getClientDossiers($refreshClientIds);
            $mediaAssignments = !empty($processed)
                ? $controller->getMediaAssignmentsForClients($refreshClientIds, $processed)
                : [];

            echo json_encode([
                'success' => true,
                'dossiers' => $dossiers,
                'processed_media_ids' => $processed,
                'dossier_media_ids' => $result['dossier_media_ids'] ?? [],
                'media_assignments' => $mediaAssignments,
            ]);
            break;

        default:
            throw new InvalidArgumentException('Action non reconnue.');
    }
} catch (Throwable $e) {
    http_response_code(400);
    echo json_encode([
        'success' => false,
        'message' => $e->getMessage(),
    ]);
}
