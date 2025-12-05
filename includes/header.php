<?php
$pageTitle = isset($pageTitle) && is_string($pageTitle) && $pageTitle !== ''
    ? $pageTitle
    : 'DYM Rapport';
$includeNavbar = isset($includeNavbar) ? (bool) $includeNavbar : true;
$extraCss = $extraCss ?? [];
if (!is_array($extraCss)) {
    $extraCss = [$extraCss];
}
$extraHeadContent = $extraHeadContent ?? '';
$bodyClass = is_string($bodyClass ?? null) ? trim($bodyClass) : '';

$providedBaseUrl = $baseUrl ?? null;
if ($providedBaseUrl === null) {
    $projectRoot = realpath(dirname(__DIR__));
    $documentRoot = $_SERVER['DOCUMENT_ROOT'] ?? '';
    $normalizedBase = '';

    if ($projectRoot !== false && $documentRoot !== '') {
        $normalizedProjectRoot = str_replace('\\', '/', $projectRoot);
        $resolvedDocumentRoot = realpath($documentRoot) ?: $documentRoot;
        $normalizedDocumentRoot = rtrim(str_replace('\\', '/', $resolvedDocumentRoot), '/');

        if ($normalizedDocumentRoot !== '' && strpos($normalizedProjectRoot, $normalizedDocumentRoot) === 0) {
            $relativePath = substr($normalizedProjectRoot, strlen($normalizedDocumentRoot));
            $relativePath = trim(str_replace('\\', '/', $relativePath), '/');

            $normalizedBase = $relativePath === '' ? '/' : '/' . $relativePath;
        }
    }

    if ($normalizedBase === '') {
        $normalizedBase = '/';
    }

    $baseUrl = $normalizedBase;
} else {
    $baseUrl = trim((string) $providedBaseUrl);
}

if ($baseUrl !== '' && substr($baseUrl, -1) !== '/') {
    $baseUrl .= '/';
}

$apiBasePath = ($baseUrl === '' ? './' : $baseUrl) . 'api/';
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no">
    <title><?= htmlspecialchars($pageTitle, ENT_QUOTES, 'UTF-8'); ?></title>
    <meta name="api-base-url" content="<?= htmlspecialchars($apiBasePath, ENT_QUOTES, 'UTF-8'); ?>">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        :root {
            --primary: #000000;
            --secondary: #333333;
            --accent: #666666;
            --light: #f5f5f5;
            --dark: #121212;
            --success: #28a745;
            --danger: #dc3545;
            --warning: #ffc107;
            --info: #17a2b8;
        }

        body {
            font-family: 'Poppins', sans-serif;
            background-color: #ffffff;
            color: var(--dark);
        }
    </style>
<?php foreach ($extraCss as $cssPath):
    if (!is_string($cssPath)) {
        continue;
    }
    $trimmedPath = trim($cssPath);
    if ($trimmedPath === '') {
        continue;
    }
    if (
        !preg_match('#^(https?:)?//#i', $trimmedPath)
        && strpos($trimmedPath, '/') !== 0
        && strpos($trimmedPath, './') !== 0
        && strpos($trimmedPath, '../') !== 0
    ) {
        $trimmedPath = $baseUrl . ltrim($trimmedPath, '/');
    }
?>
    <link rel="stylesheet" href="<?= htmlspecialchars($trimmedPath, ENT_QUOTES, 'UTF-8'); ?>">
<?php endforeach; ?>
    <?= $extraHeadContent; ?>
</head>
<body <?= $bodyClass !== '' ? 'class="' . htmlspecialchars($bodyClass, ENT_QUOTES, 'UTF-8') . '"' : ''; ?> data-api-base="<?= htmlspecialchars($apiBasePath, ENT_QUOTES, 'UTF-8'); ?>">
<?php if ($includeNavbar):
    include __DIR__ . '/navbar.php';
endif; ?>
