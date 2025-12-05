<?php

declare(strict_types=1);

class FolderService
{
    private PDO $pdo;

    public function __construct(PDO $pdo)
    {
        $this->pdo = $pdo;
    }

    /**
     * Assure l'existence d'un dossier par défaut pour un rapport.
     * Retourne toujours les informations du dossier synchronisées.
     */
    public function ensureDefaultFolder(int $rapportId): array
    {
        $rapportStmt = $this->pdo->prepare(
            'SELECT r.id, r.client_id, r.code_projet
             FROM rapports r
             WHERE r.id = :rapport_id'
        );
        $rapportStmt->execute([':rapport_id' => $rapportId]);
        $rapport = $rapportStmt->fetch(PDO::FETCH_ASSOC);

        if (!$rapport) {
            throw new InvalidArgumentException('Rapport introuvable pour la création du dossier par défaut.');
        }

        $folderStmt = $this->pdo->prepare(
            'SELECT * FROM folders WHERE rapport_id = :rapport_id AND is_default = 1 LIMIT 1'
        );
        $folderStmt->execute([':rapport_id' => $rapportId]);
        $folder = $folderStmt->fetch(PDO::FETCH_ASSOC);

        if (!$folder) {
            $name = $rapport['code_projet'] ?: 'Rapport #' . $rapportId;
            $insert = $this->pdo->prepare(
                'INSERT INTO folders (client_id, rapport_id, parent_id, name, description, is_default, created_at, updated_at)
                 VALUES (:client_id, :rapport_id, NULL, :name, NULL, 1, NOW(), NOW())'
            );
            $insert->execute([
                ':client_id' => (int) $rapport['client_id'],
                ':rapport_id' => $rapportId,
                ':name' => $name,
            ]);
            $folderId = (int) $this->pdo->lastInsertId();
            $folder = $this->getFolderById($folderId);
        } else {
            $folder['id'] = (int) $folder['id'];
        }

        $this->synchroniseDefaultFolderItems((int) $folder['id'], $rapportId);

        return $this->getFolderById((int) $folder['id']);
    }

    /**
     * Retourne la liste des dossiers pour un client.
     */
    public function getClientFolders(int $clientId): array
    {
        $stmt = $this->pdo->prepare(
            'SELECT
                f.id,
                f.client_id,
                f.rapport_id,
                f.parent_id,
                f.name,
                f.description,
                f.is_default,
                f.created_by,
                f.created_at,
                f.updated_at,
                COALESCE(SUM(CASE WHEN fd.item_type = "media" THEN 1 ELSE 0 END), 0) AS nb_medias,
                COALESCE(SUM(CASE WHEN fd.item_type = "photo" THEN 1 ELSE 0 END), 0) AS nb_photos
             FROM folders f
             LEFT JOIN folder_details fd ON fd.folder_id = f.id
             WHERE f.client_id = :client_id
             GROUP BY f.id
             ORDER BY f.parent_id IS NULL DESC, f.parent_id, f.name'
        );
        $stmt->execute([':client_id' => $clientId]);
        $folders = $stmt->fetchAll(PDO::FETCH_ASSOC);

        foreach ($folders as &$folder) {
            $folder['id'] = (int) $folder['id'];
            $folder['client_id'] = (int) $folder['client_id'];
            $folder['rapport_id'] = $folder['rapport_id'] !== null ? (int) $folder['rapport_id'] : null;
            $folder['parent_id'] = $folder['parent_id'] !== null ? (int) $folder['parent_id'] : null;
            $folder['is_default'] = (int) $folder['is_default'];
            $folder['created_by'] = $folder['created_by'] !== null ? (int) $folder['created_by'] : null;
            $folder['nb_medias'] = (int) $folder['nb_medias'];
            $folder['nb_photos'] = (int) $folder['nb_photos'];
        }
        unset($folder);

        return $folders;
    }

    public function getFolderById(int $folderId): ?array
    {
        $stmt = $this->pdo->prepare(
            'SELECT
                f.id,
                f.client_id,
                f.rapport_id,
                f.parent_id,
                f.name,
                f.description,
                f.is_default,
                f.created_by,
                f.created_at,
                f.updated_at,
                COALESCE(SUM(CASE WHEN fd.item_type = "media" THEN 1 ELSE 0 END), 0) AS nb_medias,
                COALESCE(SUM(CASE WHEN fd.item_type = "photo" THEN 1 ELSE 0 END), 0) AS nb_photos
             FROM folders f
             LEFT JOIN folder_details fd ON fd.folder_id = f.id
             WHERE f.id = :folder_id
             GROUP BY f.id'
        );
        $stmt->execute([':folder_id' => $folderId]);
        $folder = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$folder) {
            return null;
        }

        $folder['id'] = (int) $folder['id'];
        $folder['client_id'] = (int) $folder['client_id'];
        $folder['rapport_id'] = $folder['rapport_id'] !== null ? (int) $folder['rapport_id'] : null;
        $folder['parent_id'] = $folder['parent_id'] !== null ? (int) $folder['parent_id'] : null;
        $folder['is_default'] = (int) $folder['is_default'];
        $folder['created_by'] = $folder['created_by'] !== null ? (int) $folder['created_by'] : null;
        $folder['nb_medias'] = (int) $folder['nb_medias'];
        $folder['nb_photos'] = (int) $folder['nb_photos'];

        return $folder;
    }

    public function getFolderContents(int $folderId): array
    {
        $mediasStmt = $this->pdo->prepare(
            'SELECT
                m.id,
                m.rapport_id,
                m.chemin_fichier,
                m.type_mime,
                m.nom_original,
                m.description,
                m.created_at,
                fd.position
             FROM folder_details fd
             INNER JOIN medias m ON m.id = fd.media_id
             WHERE fd.folder_id = :folder_id
               AND fd.item_type = "media"
             ORDER BY fd.position ASC, m.created_at DESC'
        );
        $mediasStmt->execute([':folder_id' => $folderId]);
        $medias = $mediasStmt->fetchAll(PDO::FETCH_ASSOC);
        foreach ($medias as &$media) {
            $media['id'] = (int) $media['id'];
            $media['rapport_id'] = (int) $media['rapport_id'];
            $media['position'] = $media['position'] !== null ? (int) $media['position'] : null;
        }
        unset($media);

        $photosStmt = $this->pdo->prepare(
            'SELECT
                p.id,
                p.ouvrage_id,
                p.chemin_fichier,
                p.description,
                p.created_at,
                p.updated_at,
                fd.position,
                o.type_ouvrage,
                o.designation_ouvrage
             FROM folder_details fd
             INNER JOIN photos p ON p.id = fd.photo_id
             LEFT JOIN ouvrages o ON o.id = p.ouvrage_id
             WHERE fd.folder_id = :folder_id
               AND fd.item_type = "photo"
             ORDER BY fd.position ASC, p.created_at DESC'
        );
        $photosStmt->execute([':folder_id' => $folderId]);
        $photos = $photosStmt->fetchAll(PDO::FETCH_ASSOC);
        foreach ($photos as &$photo) {
            $photo['id'] = (int) $photo['id'];
            $photo['ouvrage_id'] = (int) $photo['ouvrage_id'];
            $photo['position'] = $photo['position'] !== null ? (int) $photo['position'] : null;
        }
        unset($photo);

        return [
            'medias' => $medias,
            'photos' => $photos,
        ];
    }

    public function assignMediaToFolder(int $mediaId, int $folderId): void
    {
        $mediaStmt = $this->pdo->prepare(
            'SELECT id, rapport_id FROM medias WHERE id = :id'
        );
        $mediaStmt->execute([':id' => $mediaId]);
        $media = $mediaStmt->fetch(PDO::FETCH_ASSOC);
        if (!$media) {
            return;
        }

        $rapportStmt = $this->pdo->prepare(
            'SELECT client_id FROM rapports WHERE id = :id'
        );
        $rapportStmt->execute([':id' => $media['rapport_id']]);
        $rapport = $rapportStmt->fetch(PDO::FETCH_ASSOC);
        if (!$rapport) {
            return;
        }

        $folder = $this->getFolderRow($folderId);
        if (!$folder || (int) $folder['client_id'] !== (int) $rapport['client_id']) {
            return;
        }

        if ($folder['rapport_id'] !== null && (int) $folder['rapport_id'] !== (int) $media['rapport_id']) {
            return;
        }

        $existsStmt = $this->pdo->prepare(
            'SELECT id FROM folder_details
             WHERE folder_id = :folder_id
               AND item_type = "media"
               AND media_id = :media_id
             LIMIT 1'
        );
        $existsStmt->execute([
            ':folder_id' => $folderId,
            ':media_id' => $mediaId,
        ]);

        if ($existsStmt->fetchColumn()) {
            return;
        }

        $position = $this->getNextPosition($folderId, 'media');
        $insertStmt = $this->pdo->prepare(
            'INSERT INTO folder_details (folder_id, item_type, media_id, position, created_at, updated_at)
             VALUES (:folder_id, "media", :media_id, :position, NOW(), NOW())'
        );
        $insertStmt->execute([
            ':folder_id' => $folderId,
            ':media_id' => $mediaId,
            ':position' => $position,
        ]);
    }

    public function assignPhotoToFolder(int $photoId, int $folderId): void
    {
        $photoStmt = $this->pdo->prepare(
            'SELECT p.id, p.ouvrage_id, o.rapport_id
             FROM photos p
             INNER JOIN ouvrages o ON o.id = p.ouvrage_id
             WHERE p.id = :id'
        );
        $photoStmt->execute([':id' => $photoId]);
        $photo = $photoStmt->fetch(PDO::FETCH_ASSOC);
        if (!$photo) {
            return;
        }

        $rapportStmt = $this->pdo->prepare(
            'SELECT client_id FROM rapports WHERE id = :id'
        );
        $rapportStmt->execute([':id' => $photo['rapport_id']]);
        $rapport = $rapportStmt->fetch(PDO::FETCH_ASSOC);
        if (!$rapport) {
            return;
        }

        $folder = $this->getFolderRow($folderId);
        if (!$folder || (int) $folder['client_id'] !== (int) $rapport['client_id']) {
            return;
        }

        if ($folder['rapport_id'] !== null && (int) $folder['rapport_id'] !== (int) $photo['rapport_id']) {
            return;
        }

        $existsStmt = $this->pdo->prepare(
            'SELECT id FROM folder_details
             WHERE folder_id = :folder_id
               AND item_type = "photo"
               AND photo_id = :photo_id
             LIMIT 1'
        );
        $existsStmt->execute([
            ':folder_id' => $folderId,
            ':photo_id' => $photoId,
        ]);

        if ($existsStmt->fetchColumn()) {
            return;
        }

        $position = $this->getNextPosition($folderId, 'photo');
        $insertStmt = $this->pdo->prepare(
            'INSERT INTO folder_details (folder_id, item_type, photo_id, position, created_at, updated_at)
             VALUES (:folder_id, "photo", :photo_id, :position, NOW(), NOW())'
        );
        $insertStmt->execute([
            ':folder_id' => $folderId,
            ':photo_id' => $photoId,
            ':position' => $position,
        ]);
    }

    private function getNextPosition(int $folderId, string $itemType): int
    {
        $stmt = $this->pdo->prepare(
            'SELECT MAX(position) FROM folder_details WHERE folder_id = :folder_id AND item_type = :item_type'
        );
        $stmt->execute([
            ':folder_id' => $folderId,
            ':item_type' => $itemType,
        ]);
        $max = $stmt->fetchColumn();
        return $max !== null ? ((int) $max + 1) : 1;
    }

    private function synchroniseDefaultFolderItems(int $folderId, int $rapportId): void
    {
        $mediaStmt = $this->pdo->prepare(
            'SELECT id FROM medias WHERE rapport_id = :rapport_id'
        );
        $mediaStmt->execute([':rapport_id' => $rapportId]);
        $mediaIds = $mediaStmt->fetchAll(PDO::FETCH_COLUMN);
        foreach ($mediaIds as $mediaId) {
            $this->assignMediaToFolder((int) $mediaId, $folderId);
        }

        $photoStmt = $this->pdo->prepare(
            'SELECT p.id
             FROM photos p
             INNER JOIN ouvrages o ON o.id = p.ouvrage_id
             WHERE o.rapport_id = :rapport_id'
        );
        $photoStmt->execute([':rapport_id' => $rapportId]);
        $photoIds = $photoStmt->fetchAll(PDO::FETCH_COLUMN);
        foreach ($photoIds as $photoId) {
            $this->assignPhotoToFolder((int) $photoId, $folderId);
        }
    }

    private function getFolderRow(int $folderId): ?array
    {
        $stmt = $this->pdo->prepare('SELECT * FROM folders WHERE id = :id');
        $stmt->execute([':id' => $folderId]);
        $folder = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$folder) {
            return null;
        }

        $folder['id'] = (int) $folder['id'];
        $folder['client_id'] = (int) $folder['client_id'];
        $folder['rapport_id'] = $folder['rapport_id'] !== null ? (int) $folder['rapport_id'] : null;
        $folder['parent_id'] = $folder['parent_id'] !== null ? (int) $folder['parent_id'] : null;
        $folder['is_default'] = (int) $folder['is_default'];
        $folder['created_by'] = $folder['created_by'] !== null ? (int) $folder['created_by'] : null;

        return $folder;
    }
}