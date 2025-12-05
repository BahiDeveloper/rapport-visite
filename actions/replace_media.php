<?php
include_once('../config/config.php');
require_once __DIR__ . '/../classes/RapportService.php';

$rapportService = new RapportService($pdo);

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

function describeSizeLimit(?int $limit): string
{
    if ($limit === null || $limit <= 0) {
        return 'la taille maximale autorisée.';
    }

    return 'la taille maximale autorisée (' . formatBytes($limit) . ').';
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

    return in_array(strtolower($mimeType), $dangerousMimeTypes, true);
}

function extractSingleUpload(array $files): ?array
{
    if (!isset($files['name'], $files['tmp_name'], $files['error'], $files['size'])) {
        return null;
    }

    if (is_array($files['name'])) {
        $count = count($files['name']);
        if ($count === 0) {
            return null;
        }
        if ($count > 1) {
            return null;
        }

        return [
            'name' => $files['name'][0],
            'type' => $files['type'][0] ?? null,
            'tmp_name' => $files['tmp_name'][0],
            'error' => $files['error'][0],
            'size' => $files['size'][0],
        ];
    }

    return $files;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    respondJson(405, [
        'success' => false,
        'message' => 'Méthode non autorisée.',
    ]);
}

$mediaId = isset($_POST['media_id']) ? (int) $_POST['media_id'] : 0;
if ($mediaId <= 0) {
    respondJson(400, [
        'success' => false,
        'message' => 'Média introuvable.',
    ]);
}

if (!isset($_FILES['medias'])) {
    respondJson(400, [
        'success' => false,
        'message' => 'Fichier manquant.',
    ]);
}

$postMaxBytes = iniShorthandToBytes((string) ini_get('post_max_size'));
$contentLength = isset($_SERVER['CONTENT_LENGTH']) ? (int) $_SERVER['CONTENT_LENGTH'] : 0;
if ($postMaxBytes > 0 && $contentLength > $postMaxBytes) {
    $message = 'La taille totale du fichier dépasse la limite autorisée (' . formatBytes($postMaxBytes) . ').';
    error_log('Replace upload rejected: content length ' . $contentLength . ' > post_max_size ' . $postMaxBytes);
    respondJson(413, [
        'success' => false,
        'message' => $message,
        'errors' => [$message],
    ]);
}

$maxFileSizeBytes = iniShorthandToBytes((string) ini_get('upload_max_filesize'));

$rawFiles = $_FILES['medias'];
if (isset($rawFiles['name']) && is_array($rawFiles['name'])) {
    $validCount = 0;
    $fileCount = count($rawFiles['name']);
    for ($i = 0; $i < $fileCount; $i++) {
        $errorCode = $rawFiles['error'][$i] ?? UPLOAD_ERR_OK;
        $name = $rawFiles['name'][$i] ?? '';
        if ($errorCode === UPLOAD_ERR_NO_FILE || $name === null || $name === '') {
            continue;
        }
        $validCount++;
    }

    if ($validCount > 1) {
        respondJson(400, [
            'success' => false,
            'message' => 'Un seul fichier peut être téléversé à la fois.',
        ]);
    }
}

$file = extractSingleUpload($rawFiles);
if ($file === null) {
    respondJson(400, [
        'success' => false,
        'message' => 'Aucun fichier valide fourni.',
    ]);
}

$originalName = normalizeUtf8String($file['name'] ?? '');
$file['name'] = $originalName;

if ($file['error'] === UPLOAD_ERR_NO_FILE) {
    respondJson(400, [
        'success' => false,
        'message' => 'Veuillez sélectionner un fichier.',
    ]);
}

if ($file['error'] !== UPLOAD_ERR_OK) {
    switch ($file['error']) {
        case UPLOAD_ERR_INI_SIZE:
        case UPLOAD_ERR_FORM_SIZE:
            $message = $originalName . ' dépasse ' . describeSizeLimit($maxFileSizeBytes ?: $postMaxBytes ?: null);
            break;
        case UPLOAD_ERR_PARTIAL:
            $message = $originalName . " n'a pas été entièrement transféré. Veuillez réessayer.";
            break;
        case UPLOAD_ERR_NO_TMP_DIR:
            $message = "Le dossier temporaire est manquant. Contactez l'administrateur.";
            break;
        case UPLOAD_ERR_CANT_WRITE:
            $message = "Le fichier " . $originalName . " n'a pas pu être écrit sur le disque.";
            break;
        case UPLOAD_ERR_EXTENSION:
            $message = "Le chargement de " . $originalName . " a été interrompu par une extension PHP.";
            break;
        default:
            $message = "Le fichier n'a pas pu être téléversé.";
            break;
    }

    respondJson(400, [
        'success' => false,
        'message' => $message,
        'errors' => [$message],
    ]);
}

if ($maxFileSizeBytes > 0 && ($file['size'] ?? 0) > $maxFileSizeBytes) {
    $message = $originalName . ' dépasse ' . describeSizeLimit($maxFileSizeBytes);
    respondJson(400, [
        'success' => false,
        'message' => $message,
        'errors' => [$message],
    ]);
}

try {
    $stmt = $pdo->prepare('SELECT m.id, m.rapport_id, m.chemin_fichier, m.nom_original, m.type_mime, r.client_id FROM medias m INNER JOIN rapports r ON r.id = m.rapport_id WHERE m.id = :id');
    $stmt->execute([':id' => $mediaId]);
    $existingMedia = $stmt->fetch(PDO::FETCH_ASSOC);
    if (!$existingMedia) {
        respondJson(404, [
            'success' => false,
            'message' => 'Média introuvable.',
        ]);
    }
} catch (Throwable $exception) {
    respondJson(500, [
        'success' => false,
        'message' => "Impossible de charger les informations du média.",
    ]);
}

$rapportId = (int) $existingMedia['rapport_id'];
$clientId = (int) ($existingMedia['client_id'] ?? 0);

if (isset($_POST['rapport_id'])) {
    $rapportIdFromPost = (int) $_POST['rapport_id'];
    if ($rapportIdFromPost > 0 && $rapportIdFromPost !== $rapportId) {
        respondJson(400, [
            'success' => false,
            'message' => 'Le rapport sélectionné ne correspond pas au média.',
        ]);
    }
}

$detectedMime = detectMimeType($file['tmp_name'], $file['type'] ?? null);
$extension = strtolower(pathinfo($originalName, PATHINFO_EXTENSION));
$sanitizedExt = preg_replace('/[^a-z0-9]+/i', '', $extension ?? '');
if ($sanitizedExt === null) {
    $sanitizedExt = '';
}

if ($sanitizedExt === '') {
    $mimeParts = explode('/', $detectedMime);
    if (count($mimeParts) === 2) {
        $guessedExt = preg_replace('/[^a-z0-9]+/i', '', $mimeParts[1]);
        if ($guessedExt !== null && $guessedExt !== '') {
            $sanitizedExt = strtolower($guessedExt);
        }
    }
}

if (isDangerousUpload($sanitizedExt, $detectedMime)) {
    respondJson(400, [
        'success' => false,
        'message' => "Ce type de fichier n'est pas autorisé.",
    ]);
}

$uploadDir = '../uploads/media/' . $rapportId . '/';
if (!is_dir($uploadDir) && !mkdir($uploadDir, 0755, true) && !is_dir($uploadDir)) {
    respondJson(500, [
        'success' => false,
        'message' => "Impossible de préparer le dossier de destination.",
    ]);
}

$uniqueName = uniqid('media_', true);
if ($sanitizedExt !== '') {
    $uniqueName .= '.' . $sanitizedExt;
}
$destination = $uploadDir . $uniqueName;

if (!move_uploaded_file($file['tmp_name'], $destination)) {
    respondJson(500, [
        'success' => false,
        'message' => "Le fichier n'a pas pu être enregistré.",
    ]);
}

$newMime = detectMimeType($destination, $detectedMime);
$absoluteDestination = realpath($destination) ?: $destination;
$relativePath = $rapportService->normalisePublicPath($absoluteDestination);
if ($relativePath === '') {
    $relativePath = $rapportService->normalisePublicPath('uploads/media/' . $rapportId . '/' . $uniqueName);
}

try {
    $pdo->beginTransaction();
    $update = $pdo->prepare('UPDATE medias SET chemin_fichier = :chemin, type_mime = :mime, nom_original = :nom WHERE id = :id');
    $update->execute([
        ':chemin' => $relativePath,
        ':mime' => $newMime,
        ':nom' => $originalName !== '' ? $originalName : ($existingMedia['nom_original'] ?? ''),
        ':id' => $mediaId,
    ]);
    $pdo->commit();
} catch (Throwable $exception) {
    $pdo->rollBack();
    if (is_file($destination)) {
        @unlink($destination);
    }
    respondJson(500, [
        'success' => false,
        'message' => "Impossible de mettre à jour le média.",
    ]);
}

$newRealPath = realpath($destination) ?: $destination;
$oldPath = $existingMedia['chemin_fichier'] ?? '';
if (!empty($oldPath)) {
    $candidates = [];
    $relativeCandidate = __DIR__ . '/../' . ltrim($oldPath, '/');
    $candidates[] = $relativeCandidate;
    $candidates[] = $oldPath;

    foreach ($candidates as $candidate) {
        if (!$candidate) {
            continue;
        }
        $resolved = realpath($candidate);
        if ($resolved && $newRealPath && $resolved === $newRealPath) {
            continue;
        }
        if ($resolved && is_file($resolved)) {
            @unlink($resolved);
            break;
        }
        if (is_file($candidate)) {
            @unlink($candidate);
            break;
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

$mediaStmt = $pdo->prepare('SELECT id, rapport_id, chemin_fichier, type_mime, nom_original, description, created_at FROM medias WHERE id = :id');
$mediaStmt->execute([':id' => $mediaId]);
$updatedMedia = $mediaStmt->fetch(PDO::FETCH_ASSOC) ?: [];
if ($updatedMedia) {
    $updatedMedia['id'] = (int) $updatedMedia['id'];
    $updatedMedia['rapport_id'] = (int) ($updatedMedia['rapport_id'] ?? $rapportId);
    $updatedMedia['chemin_fichier'] = $rapportService->normalisePublicPath($updatedMedia['chemin_fichier'] ?? '');
    $updatedMedia['nom_original'] = normalizeUtf8String($updatedMedia['nom_original'] ?? '');
}

respondJson(200, [
    'success' => true,
    'message' => 'Média remplacé avec succès.',
    'media' => $updatedMedia,
    'rapport' => [
        'id' => $rapportId,
        'nb_medias' => $rapportMediaCount,
    ],
    'client' => [
        'id' => $clientId ?: null,
        'nb_medias' => $clientMediaCount,
    ],
    'errors' => [],
]);