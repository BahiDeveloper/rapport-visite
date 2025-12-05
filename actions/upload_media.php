<?php
// Gestion de l'upload de médias pour un rapport
include_once('../config/config.php');
require_once __DIR__ . '/../classes/RapportService.php';
require_once __DIR__ . '/../classes/GalerieDossierService.php';

$rapportService = new RapportService($pdo);
$dossierService = new GalerieDossierService($pdo);

function iniShorthandToBytes($value): int
{
    if (!is_string($value) || $value === '') {
        return 0;
    }

    $value = trim($value);
    if ($value === '') {
        return 0;
    }

    if (!preg_match('/^([0-9]+(?:\.[0-9]+)?)\s*([gmk]?)$/i', $value, $matches)) {
        return 0;
    }

    $number = (float) $matches[1];
    $unit = strtolower($matches[2]);

    switch ($unit) {
        case 'g':
            $number *= 1024;
            // no break
        case 'm':
            $number *= 1024;
            // no break
        case 'k':
            $number *= 1024;
            break;
        default:
            break;
    }

    return (int) round($number);
}

function formatBytes(int $bytes): string
{
    if ($bytes <= 0) {
        return '0 o';
    }

    $units = ['o', 'Ko', 'Mo', 'Go', 'To'];
    $power = (int) floor(log($bytes) / log(1024));
    $power = max(0, min($power, count($units) - 1));
    $normalized = $bytes / (1024 ** $power);

    if ($normalized >= 10 || $power === 0) {
        $display = number_format($normalized, 0, ',', ' ');
    } else {
        $display = number_format($normalized, 1, ',', ' ');
    }

    return $display . ' ' . $units[$power];
}

function detectMimeType(string $filePath, ?string $fallback = null): string
{
    if (function_exists('finfo_open')) {
        $finfo = finfo_open(FILEINFO_MIME_TYPE);
        if ($finfo) {
            $detected = finfo_file($finfo, $filePath) ?: null;
            finfo_close($finfo);
            if (!empty($detected)) {
                return $detected;
            }
        }
    }

    if (function_exists('mime_content_type')) {
        $detected = @mime_content_type($filePath);
        if (!empty($detected)) {
            return $detected;
        }
    }

    return $fallback ?: 'application/octet-stream';
}

function isDangerousUpload(string $extension, string $mimeType): bool
{
    $extension = strtolower($extension);

    $dangerousExtensions = [
        'php', 'phtml', 'phps', 'php3', 'php4', 'php5', 'php7', 'php8', 'phar',
        'exe', 'msi', 'cmd', 'bat', 'com', 'scr', 'ps1', 'psm1', 'vbs', 'js', 'sh',
    ];

    if ($extension !== '' && in_array($extension, $dangerousExtensions, true)) {
        return true;
    }

    $dangerousMimeTypes = array_map('strtolower', [
        'application/x-httpd-php',
        'application/x-php',
        'text/x-php',
        'application/x-sh',
        'text/x-shellscript',
        'application/x-csh',
        'application/x-msdownload',
        'application/x-msdos-program',
        'application/x-msi',
        'application/x-bat',
        'application/x-executable',
        'application/x-dosexec',
    ]);

    $normalizedMime = strtolower($mimeType);

    if (in_array($normalizedMime, $dangerousMimeTypes, true)) {
        return true;
    }

    return false;
}

function normalizeUtf8String(?string $value): string
{
    if ($value === null) {
        return '';
    }

    $normalized = (string) $value;
    if ($normalized === '') {
        return '';
    }

    $converted = $normalized;

    $hasMbString = function_exists('mb_check_encoding') && function_exists('mb_convert_encoding');
    if ($hasMbString && !@mb_check_encoding($converted, 'UTF-8')) {
        $converted = @mb_convert_encoding($converted, 'UTF-8', 'UTF-8, ISO-8859-1, Windows-1252');
    } elseif (!$hasMbString && function_exists('iconv')) {
        $converted = @iconv('ISO-8859-1', 'UTF-8//IGNORE', $converted);
    }

    if ($converted === false || $converted === null || $converted === '') {
        $converted = function_exists('utf8_encode') ? @utf8_encode($normalized) : $normalized;
    }

    if (!is_string($converted) || $converted === '') {
        $converted = $normalized;
    }

    $converted = str_replace("\0", '', $converted);
    $converted = preg_replace('/[\x00-\x1F\x7F]/u', '', $converted);
    if ($converted === null) {
        $converted = preg_replace('/[\x00-\x1F\x7F]/', '', $normalized) ?? '';
    }

    return $converted;
}

function respondJson(int $statusCode, array $payload): void
{
    http_response_code($statusCode);
    header('Content-Type: application/json; charset=utf-8');

    $options = JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES;
    if (defined('JSON_INVALID_UTF8_SUBSTITUTE')) {
        $options |= JSON_INVALID_UTF8_SUBSTITUTE;
    }

    $json = json_encode($payload, $options);
    if ($json === false) {
        $fallback = [
            'success' => false,
            'message' => 'Réponse JSON invalide.',
            'debug' => ['error' => json_last_error_msg()],
        ];
        $json = json_encode($fallback, $options & ~JSON_INVALID_UTF8_SUBSTITUTE);
        if ($json === false) {
            $json = '{"success":false,"message":"Réponse JSON invalide."}';
        }
    }

    echo $json;
    exit;
}

function appendQueryParam(string $url, string $param, string $value): string
{
    $separator = '?';
    if (strpos($url, '?') !== false) {
        $lastChar = substr($url, -1);
        if ($lastChar === '?' || $lastChar === '&') {
            $separator = '';
        } else {
            $separator = '&';
        }
    }

    return $url . $separator . urlencode($param) . '=' . urlencode($value);
}

$isAjax = (!empty($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest')
    || (isset($_SERVER['HTTP_ACCEPT']) && stripos($_SERVER['HTTP_ACCEPT'], 'application/json') !== false);

$redirectBase = trim($_POST['redirect_to'] ?? '../index.php');
if ($redirectBase === '') {
    $redirectBase = '../index.php';
}

$postMaxBytes = iniShorthandToBytes((string) ini_get('post_max_size'));
$contentLength = isset($_SERVER['CONTENT_LENGTH']) ? (int) $_SERVER['CONTENT_LENGTH'] : 0;
if ($postMaxBytes > 0 && $contentLength > $postMaxBytes) {
    $message = 'La taille totale des fichiers dépasse la limite autorisée (' . formatBytes($postMaxBytes) . ').';
    error_log('Upload rejected: content length ' . $contentLength . ' > post_max_size ' . $postMaxBytes);
    if ($isAjax) {
        respondJson(413, [
            'success' => false,
            'message' => $message,
            'errors' => [$message],
        ]);
    }

    header('Location: ' . appendQueryParam($redirectBase, 'error', $message));
    exit;
}

$maxFileSizeBytes = iniShorthandToBytes((string) ini_get('upload_max_filesize'));

function describeSizeLimit(?int $limit): string
{
    if ($limit === null || $limit <= 0) {
        return 'la taille maximale autorisée.';
    }

    return 'la taille maximale autorisée (' . formatBytes($limit) . ').';
}

// Vérification des données requises
if (!isset($_POST['rapport_id']) || !isset($_FILES['medias'])) {
    error_log("Missing data: rapport_id or medias");
    if ($isAjax) {
        respondJson(400, [
            'success' => false,
            'message' => 'Données manquantes.',
            'debug' => [
                'post_keys' => array_keys($_POST),
                'files_keys' => array_keys($_FILES)
            ]
        ]);
    }
    header('Location: ' . appendQueryParam($redirectBase, 'error', 'Données manquantes.'));
    exit;
}

$rapportId = (int) $_POST['rapport_id'];
if ($rapportId <= 0) {
    if ($isAjax) {
        respondJson(400, [
            'success' => false,
            'message' => 'Rapport inconnu.',
        ]);
    }
    header('Location: ' . appendQueryParam($redirectBase, 'error', 'Rapport inconnu.'));
    exit;
}

$dossierId = isset($_POST['dossier_id']) ? (int) $_POST['dossier_id'] : 0;
$dossierOwnerId = isset($_POST['dossier_owner_id']) ? (int) $_POST['dossier_owner_id'] : 0;
$allowedClientIds = [];
if (isset($_POST['allowed_client_ids'])) {
    $rawAllowed = $_POST['allowed_client_ids'];
    if (!is_array($rawAllowed)) {
        $rawAllowed = [$rawAllowed];
    }
    $allowedClientIds = array_values(array_unique(array_filter(array_map('intval', $rawAllowed), static fn ($id) => $id > 0)));
}

$files = $_FILES['medias'];
if (!is_array($files['name'])) {
    $files = [
        'name' => [$files['name']],
        'type' => [$files['type']],
        'tmp_name' => [$files['tmp_name']],
        'error' => [$files['error']],
        'size' => [$files['size']],
    ];
}

error_log("Processing upload for rapport_id: " . $rapportId . ", files count: " . count($files['name']));

try {
    $rapportData = $rapportService->getRapport($rapportId);
    $clientId = (int) ($rapportData['client']['id'] ?? 0);
} catch (Throwable $e) {
    if ($isAjax) {
        respondJson(404, [
            'success' => false,
            'message' => 'Rapport introuvable.',
        ]);
    }
    header('Location: ' . appendQueryParam($redirectBase, 'error', 'Rapport introuvable.'));
    exit;
}

$uploadDir = '../uploads/media/' . $rapportId . '/';
if (!is_dir($uploadDir)) {
    if (!mkdir($uploadDir, 0755, true) && !is_dir($uploadDir)) {
        if ($isAjax) {
            respondJson(500, [
                'success' => false,
                'message' => "Impossible de créer le dossier de destination.",
            ]);
        }
        header('Location: ' . appendQueryParam($redirectBase, 'error', "Impossible de créer le dossier de destination."));
        exit;
    }
}

$errors = [];
$createdMedias = [];
$fileCount = count($files['name']);
$dossierAssignment = null;

for ($i = 0; $i < $fileCount; $i++) {
    $originalName = normalizeUtf8String($files['name'][$i] ?? '');
    $errorCode = $files['error'][$i];

    if ($errorCode === UPLOAD_ERR_NO_FILE) {
        continue;
    }

    if ($errorCode !== UPLOAD_ERR_OK) {
        switch ($errorCode) {
            case UPLOAD_ERR_INI_SIZE:
            case UPLOAD_ERR_FORM_SIZE:
                $errors[] = $originalName . ' dépasse ' . describeSizeLimit($maxFileSizeBytes ?: $postMaxBytes ?: null);
                break;
            case UPLOAD_ERR_PARTIAL:
                $errors[] = $originalName . ' n\'a pas été entièrement transféré. Veuillez réessayer.';
                break;
            case UPLOAD_ERR_NO_TMP_DIR:
                $errors[] = "Le dossier temporaire est manquant. Contactez l'administrateur.";
                break;
            case UPLOAD_ERR_CANT_WRITE:
                $errors[] = "Le fichier " . $originalName . " n'a pas pu être écrit sur le disque.";
                break;
            case UPLOAD_ERR_EXTENSION:
                $errors[] = "Le chargement de " . $originalName . " a été interrompu par une extension PHP.";
                break;
            default:
                $errors[] = $originalName . ' non téléchargé.';
                break;
        }
        continue;
    }

    if ($maxFileSizeBytes > 0 && ($files['size'][$i] ?? 0) > $maxFileSizeBytes) {
        $errors[] = $originalName . ' dépasse ' . describeSizeLimit($maxFileSizeBytes);
        continue;
    }

    $detectedMime = detectMimeType($files['tmp_name'][$i], $files['type'][$i] ?? null);

    $ext = strtolower(pathinfo($originalName, PATHINFO_EXTENSION));
    $sanitizedExt = preg_replace('/[^a-z0-9]+/i', '', $ext);
    if ($sanitizedExt === null) {
        $sanitizedExt = '';
    }

    if ($sanitizedExt === '') {
        $mimeParts = explode('/', $detectedMime);
        if (count($mimeParts) === 2) {
            $guessedExt = preg_replace('/[^a-z0-9]+/i', '', $mimeParts[1]);
            if ($guessedExt === null) {
                $guessedExt = '';
            }
            if ($guessedExt !== '') {
                $sanitizedExt = strtolower($guessedExt);
            }
        }
    }

    if (isDangerousUpload($sanitizedExt, $detectedMime)) {
        $errors[] = $originalName . " n'a pas pu être importé car son format est potentiellement dangereux.";
        continue;
    }

    $uniqueName = uniqid('media_', true);
    if ($sanitizedExt !== '') {
        $uniqueName .= '.' . $sanitizedExt;
    }
    $destination = $uploadDir . $uniqueName;

    if (!move_uploaded_file($files['tmp_name'][$i], $destination)) {
        $errors[] = $originalName . " erreur lors de l'enregistrement.";
        continue;
    }

    $mime = detectMimeType($destination, $detectedMime);

    // CORRECTION : Utiliser un chemin relatif fixe au lieu de normalisePublicPath()
    $relativePath = 'uploads/media/' . $rapportId . '/' . $uniqueName;
    
    error_log("File uploaded: " . $originalName . " -> " . $relativePath);

    $stmt = $pdo->prepare("INSERT INTO medias (rapport_id, chemin_fichier, type_mime, nom_original, created_at) VALUES (:rapport_id, :chemin_fichier, :type_mime, :nom_original, NOW())");
    $stmt->execute([
        ':rapport_id' => $rapportId,
        ':chemin_fichier' => $relativePath,
        ':type_mime' => $mime,
        ':nom_original' => $originalName,
    ]);

    $mediaId = (int) $pdo->lastInsertId();
    if ($mediaId > 0) {
        $mediaStmt = $pdo->prepare('SELECT id, chemin_fichier, type_mime, nom_original, description, created_at FROM medias WHERE id = :id');
        $mediaStmt->execute([':id' => $mediaId]);
        $mediaRow = $mediaStmt->fetch(PDO::FETCH_ASSOC);
        if ($mediaRow) {
            $mediaRow['id'] = (int) $mediaRow['id'];
            $mediaRow['rapport_id'] = $rapportId;
            // Ne pas re-normaliser le chemin ici
            $mediaRow['dossiers'] = [];
            $createdMedias[] = $mediaRow;
        }
    }
}

if ($dossierId > 0 && !empty($createdMedias)) {
    if ($dossierOwnerId <= 0 && $clientId > 0) {
        $dossierOwnerId = $clientId;
    }

    $mediaIdsToAssign = array_map(static fn (array $media): int => (int) ($media['id'] ?? 0), $createdMedias);
    $mediaIdsToAssign = array_values(array_filter($mediaIdsToAssign, static fn (int $value): bool => $value > 0));

    $assignmentClientId = $clientId > 0 ? $clientId : ($dossierOwnerId > 0 ? $dossierOwnerId : 0);

    if ($assignmentClientId > 0 && !empty($mediaIdsToAssign)) {
        try {
            $assignmentResult = $dossierService->assignMultipleMediaToDossier(
                $dossierId,
                $assignmentClientId,
                $mediaIdsToAssign,
                $dossierOwnerId > 0 ? $dossierOwnerId : null,
                $allowedClientIds
            );
            $dossierAssignment = [
                'dossier_id' => $dossierId,
                'processed_ids' => $assignmentResult['processed_ids'] ?? [],
                'dossier_media_ids' => $assignmentResult['dossier_media_ids'] ?? [],
            ];
        } catch (Throwable $e) {
            error_log('Erreur lors de l\'assignation automatique des médias au dossier #' . $dossierId . ' : ' . $e->getMessage());
            $errors[] = "Les médias ont été importés mais n'ont pas pu être ajoutés au dossier sélectionné.";
        }
    }
}

$reportCountStmt = $pdo->prepare('SELECT COUNT(*) FROM medias WHERE rapport_id = :rapport_id');
$reportCountStmt->execute([':rapport_id' => $rapportId]);
$rapportMediaCount = (int) $reportCountStmt->fetchColumn();

$clientMediaCount = null;
if ($clientId > 0) {
    $clientCountStmt = $pdo->prepare('SELECT COUNT(m.id) FROM medias m INNER JOIN rapports r ON r.id = m.rapport_id WHERE r.client_id = :client_id');
    $clientCountStmt->execute([':client_id' => $clientId]);
    $clientMediaCount = (int) $clientCountStmt->fetchColumn();
}

error_log("Upload completed: " . count($createdMedias) . " files, " . count($errors) . " errors");

if ($isAjax) {
    $success = !empty($createdMedias);
    $statusCode = $success ? 200 : 400;
    $message = $success ? 'Médias ajoutés avec succès.' : (!empty($errors) ? implode(' ', $errors) : "Aucun fichier n'a été téléversé.");

    respondJson($statusCode, [
        'success' => $success,
        'message' => $message,
        'errors' => $errors,
        'medias' => $createdMedias,
        'dossier' => $dossierAssignment,
        'rapport' => [
            'id' => $rapportId,
            'nb_medias' => $rapportMediaCount,
        ],
        'client' => [
            'id' => $clientId,
            'nb_medias' => $clientMediaCount,
        ],
    ]);
}

if (!empty($createdMedias)) {
    $redirectUrl = appendQueryParam($redirectBase, 'message', 'Médias ajoutés avec succès');
    if (!empty($errors)) {
        $redirectUrl = appendQueryParam($redirectUrl, 'warning', implode(' ', $errors));
    }
} else {
    $errorMessage = !empty($errors) ? implode(' ', $errors) : 'Aucun fichier traité.';
    $redirectUrl = appendQueryParam($redirectBase, 'error', $errorMessage);
}

header('Location: ' . $redirectUrl);
exit;