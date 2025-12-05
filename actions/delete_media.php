<?php
include_once('../config/config.php');
header('Content-Type: application/json');

$ids = [];
if (isset($_POST['media_ids'])) {
    $ids = array_filter(array_map('intval', explode(',', (string) $_POST['media_ids'])));
} elseif (isset($_POST['media_id'])) {
    $ids = [intval($_POST['media_id'])];
} else {
    echo json_encode(['success' => false, 'message' => 'ID manquant']);
    exit;
}

if (empty($ids)) {
    echo json_encode(['success' => false, 'message' => 'Aucun ID valide']);
    exit;
}

try {
    $placeholders = implode(',', array_fill(0, count($ids), '?'));

    $stmt = $pdo->prepare("SELECT id, chemin_fichier FROM medias WHERE id IN ($placeholders)");
    $stmt->execute($ids);
    $medias = $stmt->fetchAll(PDO::FETCH_ASSOC);

    if (!$medias) {
        echo json_encode(['success' => false, 'message' => 'Média introuvable']);
        exit;
    }

    $pdo->beginTransaction();

    $deleteAssignments = $pdo->prepare("DELETE FROM galerie_dossier_items WHERE media_type = 'media' AND media_id IN ($placeholders)");
    $deleteAssignments->execute($ids);

    $deleteMedias = $pdo->prepare("DELETE FROM medias WHERE id IN ($placeholders)");
    $deleteMedias->execute($ids);

    $pdo->commit();

    $baseDir = dirname(__DIR__);
    foreach ($medias as $media) {
        if (empty($media['chemin_fichier'])) {
            continue;
        }
        $relativePath = ltrim($media['chemin_fichier'], '/');
        $absolutePath = $baseDir . DIRECTORY_SEPARATOR . str_replace(['\\', '/'], DIRECTORY_SEPARATOR, $relativePath);
        if (is_file($absolutePath)) {
            @unlink($absolutePath);
        }
    }

    echo json_encode(['success' => true]);
} catch (PDOException $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}
