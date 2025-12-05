<?php

declare(strict_types=1);

class GalerieDossierService
{
    private PDO $pdo;

    public function __construct(PDO $pdo)
    {
        $this->pdo = $pdo;
    }

    /**
     * Retourne la liste des dossiers d'un client avec le nombre d'éléments associés.
     */
    public function getDossiersForClient(int $clientId): array
    {
        $stmt = $this->pdo->prepare(
            'SELECT
                d.id,
                d.client_id,
                d.rapport_id,
                d.titre,
                d.description,
                d.couleur,
                d.icone,
                d.created_at,
                d.updated_at,
                COALESCE(SUM(CASE WHEN i.media_type = "media" THEN 1 ELSE 0 END), 0) AS nb_medias
             FROM galerie_dossiers d
             LEFT JOIN galerie_dossier_items i ON i.dossier_id = d.id
             WHERE d.client_id = :client_id
             GROUP BY d.id
             ORDER BY d.created_at DESC'
        );
        $stmt->execute([':client_id' => $clientId]);
        $dossiers = $stmt->fetchAll(PDO::FETCH_ASSOC);

        foreach ($dossiers as &$dossier) {
            $dossier['id'] = (int) $dossier['id'];
            $dossier['client_id'] = (int) $dossier['client_id'];
            $dossier['rapport_id'] = $dossier['rapport_id'] !== null ? (int) $dossier['rapport_id'] : null;
            $dossier['nb_medias'] = (int) $dossier['nb_medias'];
        }
        unset($dossier);

        return $dossiers;
    }

    /**
     * Crée un nouveau dossier et retourne ses informations.
     */
    public function createDossier(int $clientId, ?int $rapportId, string $titre, ?string $description = null, ?string $couleur = null, ?string $icone = null): array
    {
        $titre = trim($titre);
        if ($titre === '') {
            throw new InvalidArgumentException('Le titre du dossier est requis.');
        }

        $couleur = $this->normaliseCouleur($couleur);
        $description = $description !== null ? trim($description) : null;
        $icone = $icone !== null ? trim($icone) : null;

        $stmt = $this->pdo->prepare(
            'INSERT INTO galerie_dossiers (client_id, rapport_id, titre, description, couleur, icone, created_at, updated_at)
             VALUES (:client_id, :rapport_id, :titre, :description, :couleur, :icone, NOW(), NOW())'
        );
        $stmt->execute([
            ':client_id' => $clientId,
            ':rapport_id' => $rapportId,
            ':titre' => $titre,
            ':description' => $description,
            ':couleur' => $couleur,
            ':icone' => $icone,
        ]);

        $id = (int) $this->pdo->lastInsertId();
        $dossier = $this->getDossierById($id);
        if (!$dossier) {
            throw new RuntimeException('Le dossier vient d\'être créé mais est introuvable.');
        }

        return $dossier;
    }

    /**
     * Met à jour un dossier existant.
     */
    public function updateDossier(int $dossierId, array $data): ?array
    {
        $fields = [];
        $params = [':id' => $dossierId];

        if (array_key_exists('titre', $data)) {
            $titre = trim((string) $data['titre']);
            if ($titre === '') {
                throw new InvalidArgumentException('Le titre du dossier est requis.');
            }
            $fields[] = 'titre = :titre';
            $params[':titre'] = $titre;
        }

        if (array_key_exists('description', $data)) {
            $fields[] = 'description = :description';
            $params[':description'] = $data['description'] !== null ? trim((string) $data['description']) : null;
        }

        if (array_key_exists('couleur', $data)) {
            $fields[] = 'couleur = :couleur';
            $params[':couleur'] = $this->normaliseCouleur($data['couleur']);
        }

        if (array_key_exists('icone', $data)) {
            $fields[] = 'icone = :icone';
            $params[':icone'] = $data['icone'] !== null ? trim((string) $data['icone']) : null;
        }

        if (empty($fields)) {
            return $this->getDossierById($dossierId);
        }

        $fields[] = 'updated_at = NOW()';
        $sql = 'UPDATE galerie_dossiers SET ' . implode(', ', $fields) . ' WHERE id = :id';

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);

        return $this->getDossierById($dossierId);
    }

    /**
     * Supprime un dossier et son contenu.
     */
    public function deleteDossier(int $dossierId): array
    {
        $dossier = $this->getDossierById($dossierId);
        if (!$dossier) {
            return [
                'deleted' => false,
                'media_ids' => [],
                'media_files' => [],
                'rapport_ids' => [],
            ];
        }

        $mediaStmt = $this->pdo->prepare(
            'SELECT DISTINCT m.id, m.chemin_fichier, m.rapport_id
             FROM galerie_dossier_items i
             INNER JOIN medias m ON m.id = i.media_id
             WHERE i.dossier_id = :id AND i.media_type = "media"'
        );
        $mediaStmt->execute([':id' => $dossierId]);
        $mediaRows = $mediaStmt->fetchAll(PDO::FETCH_ASSOC) ?: [];

        $mediaIds = [];
        $mediaFiles = [];
        $rapportIds = [];

        foreach ($mediaRows as $row) {
            $mediaId = isset($row['id']) ? (int) $row['id'] : 0;
            if ($mediaId > 0) {
                $mediaIds[] = $mediaId;
            }
            if (!empty($row['chemin_fichier'])) {
                $mediaFiles[] = (string) $row['chemin_fichier'];
            }
            if (isset($row['rapport_id']) && $row['rapport_id'] !== null) {
                $rapportIds[] = (int) $row['rapport_id'];
            }
        }

        $mediaIds = array_values(array_unique(array_filter($mediaIds, static fn ($id) => $id > 0)));
        $mediaFiles = array_values(array_filter(array_map(static fn ($path) => is_string($path) ? trim($path) : '', $mediaFiles), static fn ($path) => $path !== ''));
        $rapportIds = array_values(array_unique(array_filter($rapportIds, static fn ($id) => $id > 0)));

        $this->pdo->beginTransaction();
        try {
            if (!empty($mediaIds)) {
                $placeholders = implode(',', array_fill(0, count($mediaIds), '?'));

                $deleteAssignments = $this->pdo->prepare(
                    "DELETE FROM galerie_dossier_items
                     WHERE media_type = 'media' AND media_id IN ($placeholders)"
                );
                $deleteAssignments->execute($mediaIds);

                $deleteMedias = $this->pdo->prepare("DELETE FROM medias WHERE id IN ($placeholders)");
                $deleteMedias->execute($mediaIds);
            }

            $deleteItems = $this->pdo->prepare('DELETE FROM galerie_dossier_items WHERE dossier_id = :id');
            $deleteItems->execute([':id' => $dossierId]);

            $deleteDossier = $this->pdo->prepare('DELETE FROM galerie_dossiers WHERE id = :id');
            $deleteDossier->execute([':id' => $dossierId]);

            $this->pdo->commit();

            $this->deleteMediaFiles($mediaFiles);

            return [
                'deleted' => $deleteDossier->rowCount() > 0,
                'media_ids' => $mediaIds,
                'media_files' => $mediaFiles,
                'rapport_ids' => $rapportIds,
            ];
        } catch (Throwable $e) {
            $this->pdo->rollBack();
            throw $e;
        }
    }

    /**
     * Synchronise les éléments d'un dossier à partir des identifiants fournis.
     */
    public function syncDossierItems(int $dossierId, array $mediaIds): array
    {
        $mediaIds = $this->prepareIdList($mediaIds);

        $this->pdo->beginTransaction();
        try {
            $existingMedia = $this->fetchExistingItems($dossierId, 'media');

            $mediaToDelete = array_diff($existingMedia, $mediaIds);

            if (!empty($mediaToDelete)) {
                $delete = $this->pdo->prepare(
                    'DELETE FROM galerie_dossier_items
                     WHERE dossier_id = :dossier_id AND media_type = "media" AND media_id IN (' . implode(',', $mediaToDelete) . ')'
                );
                $delete->execute([':dossier_id' => $dossierId]);
            }

            $mediaToAdd = array_diff($mediaIds, $existingMedia);

            foreach ($mediaToAdd as $mediaId) {
                $this->insertItem($dossierId, 'media', (int) $mediaId);
            }

            $this->pdo->commit();
        } catch (Throwable $e) {
            $this->pdo->rollBack();
            throw $e;
        }

        return $this->getDossierAssignments($dossierId);
    }

    /**
     * Affecte un élément (media/photo) à la liste de dossiers transmise.
     */
    public function syncItemDossiers(string $type, int $itemId, int $clientId, array $dossierIds, array $dossierClientMap = [], array $allowedClientIds = [], ?int $targetOwnerId = null): array
    {
        if ($type !== 'media') {
            throw new InvalidArgumentException('Seuls les médias peuvent être assignés à des dossiers.');
        }

        $dossierIds = $this->prepareIdList($dossierIds);
        $allowedClients = $this->prepareIdList($allowedClientIds);

        $resolvedOwners = [];
        foreach ($dossierClientMap as $dossierId => $ownerId) {
            $dossierId = (int) $dossierId;
            $ownerId = (int) $ownerId;
            if ($dossierId > 0 && $ownerId > 0) {
                $resolvedOwners[$dossierId] = $ownerId;
            }
        }

        $this->pdo->beginTransaction();
        try {
            $context = $this->getItemContext($type, $itemId);
            if (!$context) {
                throw new InvalidArgumentException('Élément introuvable.');
            }

            $itemClientId = (int) ($context['client_id'] ?? 0);
            if ($itemClientId <= 0) {
                throw new InvalidArgumentException('Client de l\'élément introuvable.');
            }

            $itemRapportId = $context['rapport_id'] !== null ? (int) $context['rapport_id'] : null;

            $allowedCandidates = array_merge($allowedClients, [$clientId, $itemClientId]);
            if ($targetOwnerId !== null && $targetOwnerId > 0) {
                $allowedCandidates[] = $targetOwnerId;
            }

            $dossiersInfo = [];
            if (!empty($dossierIds)) {
                $placeholders = implode(',', array_fill(0, count($dossierIds), '?'));
                $stmt = $this->pdo->prepare("SELECT id, client_id, rapport_id FROM galerie_dossiers WHERE id IN ($placeholders)");
                $stmt->execute($dossierIds);
                while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
                    $id = (int) ($row['id'] ?? 0);
                    if ($id <= 0) {
                        continue;
                    }
                    $ownerId = (int) ($row['client_id'] ?? 0);
                    $rapportId = $row['rapport_id'] !== null ? (int) $row['rapport_id'] : null;
                    $dossiersInfo[$id] = [
                        'client_id' => $ownerId,
                        'rapport_id' => $rapportId,
                    ];
                    if (!isset($resolvedOwners[$id]) && $ownerId > 0) {
                        $resolvedOwners[$id] = $ownerId;
                    }
                    if ($ownerId > 0) {
                        $allowedCandidates[] = $ownerId;
                    }
                }
            }

            $allowedCandidates = array_values(array_unique(array_filter(array_map('intval', $allowedCandidates), static fn ($id) => $id > 0)));

            if (!empty($allowedClients) && $itemClientId > 0 && !in_array($itemClientId, $allowedCandidates, true)) {
                throw new InvalidArgumentException('Cet élément appartient à un client non autorisé.');
            }

            $ownerCandidates = array_values(array_unique(array_filter(array_map('intval', array_values($resolvedOwners)), static fn ($id) => $id > 0)));
            if ($targetOwnerId !== null && $targetOwnerId > 0) {
                $ownerCandidates[] = $targetOwnerId;
            }
            $ownerCandidates = array_values(array_unique($ownerCandidates));

            if (count($ownerCandidates) > 1) {
                throw new InvalidArgumentException('Les dossiers sélectionnés appartiennent à des clients différents.');
            }

            $effectiveOwnerId = $ownerCandidates[0] ?? ($targetOwnerId && $targetOwnerId > 0 ? $targetOwnerId : $itemClientId);
            if ($effectiveOwnerId > 0 && !in_array($effectiveOwnerId, $allowedCandidates, true)) {
                $allowedCandidates[] = $effectiveOwnerId;
            }

            if ($itemRapportId !== null && $effectiveOwnerId > 0 && $itemClientId !== $effectiveOwnerId) {
                $this->reassignRapportToClient($itemRapportId, $effectiveOwnerId, $allowedCandidates);
                $itemClientId = $effectiveOwnerId;
            }

            $validIds = [];
            foreach ($dossierIds as $id) {
                if (!isset($dossiersInfo[$id])) {
                    continue;
                }
                $info = $dossiersInfo[$id];
                $ownerId = (int) ($info['client_id'] ?? 0);
                $rapportId = $info['rapport_id'] ?? null;
                if ($ownerId > 0 && !in_array($ownerId, $allowedCandidates, true)) {
                    continue;
                }
                if ($itemRapportId !== null && $rapportId !== null && $itemRapportId !== $rapportId) {
                    continue;
                }
                $validIds[] = $id;
            }

            $validIds = array_values(array_unique($validIds));
            $validLookup = array_flip($validIds);
            $orderedValid = [];
            foreach ($dossierIds as $id) {
                if (isset($validLookup[$id])) {
                    $orderedValid[] = $id;
                }
            }

            $existingStmt = $this->pdo->prepare(
                "SELECT i.dossier_id, d.client_id
                 FROM galerie_dossier_items i
                 INNER JOIN galerie_dossiers d ON d.id = i.dossier_id
                 WHERE i.media_id = :item_id AND i.media_type = :type"
            );
            $existingStmt->execute([
                ':item_id' => $itemId,
                ':type' => $type,
            ]);

            $existing = [];
            while ($row = $existingStmt->fetch(PDO::FETCH_ASSOC)) {
                $ownerId = (int) ($row['client_id'] ?? 0);
                if ($ownerId > 0 && !in_array($ownerId, $allowedCandidates, true)) {
                    continue;
                }
                $existing[] = (int) ($row['dossier_id'] ?? 0);
            }

            $existing = array_values(array_filter($existing, static fn ($id) => $id > 0));

            $toDelete = array_diff($existing, $orderedValid);
            if (!empty($toDelete)) {
                $placeholders = implode(',', array_fill(0, count($toDelete), '?'));
                $params = array_merge([$type, $itemId], array_map('intval', $toDelete));
                $deleteSql = "DELETE FROM galerie_dossier_items
                               WHERE media_type = ? AND media_id = ? AND dossier_id IN ($placeholders)";
                $deleteStmt = $this->pdo->prepare($deleteSql);
                $deleteStmt->execute($params);
            }

            $toAdd = array_diff($orderedValid, $existing);
            foreach ($toAdd as $dossierId) {
                $this->insertItem((int) $dossierId, $type, $itemId);
            }

            $this->pdo->commit();

            return $orderedValid;
        } catch (Throwable $e) {
            $this->pdo->rollBack();
            throw $e;
        }
    }

    public function assignMultipleMediaToDossier(int $dossierId, int $clientId, array $mediaIds, ?int $dossierOwnerId = null, array $allowedClientIds = []): array
    {
        $mediaIds = $this->prepareIdList($mediaIds);

        $ownerId = $dossierOwnerId !== null && $dossierOwnerId > 0 ? (int) $dossierOwnerId : $clientId;
        $allowedClients = $this->prepareIdList($allowedClientIds);
        $allowedClients = array_values(array_unique(array_filter(array_merge($allowedClients, [$clientId, $ownerId]), static fn ($id) => $id > 0)));

        $this->assertDossierClient($dossierId, $ownerId);
        $dossier = $this->getDossierById($dossierId);
        if (!$dossier) {
            throw new InvalidArgumentException('Dossier introuvable.');
        }

        if (empty($mediaIds)) {
            return [
                'processed_ids' => [],
                'dossier_media_ids' => $this->fetchExistingItems($dossierId, 'media'),
            ];
        }

        $rapportId = $dossier['rapport_id'] !== null ? (int) $dossier['rapport_id'] : null;

        $placeholders = implode(',', array_fill(0, count($mediaIds), '?'));
        $query = "SELECT m.id, m.rapport_id, r.client_id
                  FROM medias m
                  INNER JOIN rapports r ON r.id = m.rapport_id
                  WHERE m.id IN ($placeholders)";
        $stmt = $this->pdo->prepare($query);
        $stmt->execute($mediaIds);

        $validMediaIds = [];
        while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
            $mediaClientId = (int) ($row['client_id'] ?? 0);
            if ($mediaClientId > 0 && !in_array($mediaClientId, $allowedClients, true)) {
                continue;
            }
            $mediaRapportId = $row['rapport_id'] !== null ? (int) $row['rapport_id'] : null;
            if ($rapportId !== null && $mediaRapportId !== null && $mediaRapportId !== $rapportId) {
                continue;
            }
            if ($mediaRapportId !== null && $mediaClientId !== $ownerId && $ownerId > 0) {
                $this->reassignRapportToClient($mediaRapportId, $ownerId, $allowedClients);
            }
            $validMediaIds[] = (int) $row['id'];
        }

        $validMediaIds = array_values(array_unique($validMediaIds));

        if (empty($validMediaIds)) {
            return [
                'processed_ids' => [],
                'dossier_media_ids' => $this->fetchExistingItems($dossierId, 'media'),
            ];
        }

        $existing = $this->fetchExistingItems($dossierId, 'media');
        $toAdd = array_diff($validMediaIds, $existing);

        if (!empty($toAdd)) {
            $this->pdo->beginTransaction();
            try {
                foreach ($toAdd as $mediaId) {
                    $this->insertItem($dossierId, 'media', (int) $mediaId);
                }
                $this->pdo->commit();
            } catch (Throwable $e) {
                $this->pdo->rollBack();
                throw $e;
            }
        }

        $final = $this->fetchExistingItems($dossierId, 'media');

        return [
            'processed_ids' => $validMediaIds,
            'dossier_media_ids' => $final,
        ];
    }

    /**
     * Retourne la liste des dossiers associés à chaque média/photo du client.
     */
    public function getAssignmentsIndexByItem(int $clientId): array
    {
        $mediaStmt = $this->pdo->prepare(
            'SELECT i.media_id, d.id, d.titre, d.couleur, d.icone
             FROM galerie_dossier_items i
             INNER JOIN galerie_dossiers d ON d.id = i.dossier_id
             WHERE d.client_id = :client_id AND i.media_type = "media"'
        );
        $mediaStmt->execute([':client_id' => $clientId]);
        $mediaAssignments = [];
        while ($row = $mediaStmt->fetch(PDO::FETCH_ASSOC)) {
            if (!$row['media_id']) {
                continue;
            }
            $mediaId = (int) $row['media_id'];
            $mediaAssignments[$mediaId][] = [
                'id' => (int) $row['id'],
                'titre' => $row['titre'],
                'couleur' => $row['couleur'],
                'icone' => $row['icone'],
            ];
  }
        return [
            'media' => $mediaAssignments,
        ];
    }

    public function getMediaAssignmentsForClient(int $clientId, array $mediaIds): array
    {
        $mediaIds = $this->prepareIdList($mediaIds);
        if (empty($mediaIds)) {
            return [];
        }

        $placeholders = implode(',', array_fill(0, count($mediaIds), '?'));
        $sql = "SELECT i.media_id, i.dossier_id
                FROM galerie_dossier_items i
                INNER JOIN galerie_dossiers d ON d.id = i.dossier_id
                WHERE d.client_id = ? AND i.media_type = 'media' AND i.media_id IN ($placeholders)";

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute(array_merge([$clientId], $mediaIds));

        $assignments = [];
        while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
            if (empty($row['media_id'])) {
                continue;
            }
            $mediaId = (int) $row['media_id'];
            $assignments[$mediaId][] = (int) $row['dossier_id'];
        }

        foreach ($assignments as &$ids) {
            $ids = array_values(array_unique($ids));
        }
        unset($ids);

        return $assignments;
    }

    /**
     * Retourne les éléments associés à un dossier.
     */
    public function getDossierAssignments(int $dossierId): array
    {
        $mediaStmt = $this->pdo->prepare(
            'SELECT media_id
             FROM galerie_dossier_items
             WHERE dossier_id = :dossier_id AND media_type = "media"
             ORDER BY ordre ASC, created_at ASC'
        );
        $mediaStmt->execute([':dossier_id' => $dossierId]);
        $mediaIds = array_map('intval', $mediaStmt->fetchAll(PDO::FETCH_COLUMN));

        return [
            'media' => $mediaIds,
        ];
    }

    /**
     * Retourne un dossier spécifique.
     */
    public function getDossierById(int $dossierId): ?array
    {
        $stmt = $this->pdo->prepare(
            'SELECT
                d.id,
                d.client_id,
                d.rapport_id,
                d.titre,
                d.description,
                d.couleur,
                d.icone,
                d.created_at,
                d.updated_at
             FROM galerie_dossiers d
             WHERE d.id = :id'
        );
        $stmt->execute([':id' => $dossierId]);
        $dossier = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$dossier) {
            return null;
        }

        $dossier['id'] = (int) $dossier['id'];
        $dossier['client_id'] = (int) $dossier['client_id'];
        $dossier['rapport_id'] = $dossier['rapport_id'] !== null ? (int) $dossier['rapport_id'] : null;

        return $dossier;
    }

    /**
     * Vérifie qu'un dossier appartient au client donné.
     */
    public function assertDossierClient(int $dossierId, int $clientId): void
    {
        $stmt = $this->pdo->prepare('SELECT client_id FROM galerie_dossiers WHERE id = :id');
        $stmt->execute([':id' => $dossierId]);
        $ownerId = $stmt->fetchColumn();

        if ($ownerId === false || (int) $ownerId !== $clientId) {
            throw new InvalidArgumentException('Ce dossier n\'appartient pas au client spécifié.');
        }
    }

    private function insertItem(int $dossierId, string $type, int $itemId): void
    {
        if ($type !== 'media') {
            throw new InvalidArgumentException('Seuls les médias peuvent être associés à un dossier.');
        }
        $ordre = $this->getNextOrdre($dossierId, $type);
        $stmt = $this->pdo->prepare(
            'INSERT INTO galerie_dossier_items (dossier_id, media_type, media_id, photo_id, ordre, created_at, updated_at)
             VALUES (:dossier_id, :media_type, :media_id, :photo_id, :ordre, NOW(), NOW())'
        );
        $stmt->execute([
            ':dossier_id' => $dossierId,
            ':media_type' => $type,
            ':media_id' => $itemId,
            ':photo_id' => null,
            ':ordre' => $ordre,
        ]);
    }

    private function fetchExistingItems(int $dossierId, string $type): array
    {
        if ($type !== 'media') {
            throw new InvalidArgumentException('Seuls les médias peuvent être associés à un dossier.');
        }
        $stmt = $this->pdo->prepare(
            "SELECT media_id
             FROM galerie_dossier_items
             WHERE dossier_id = :dossier_id AND media_type = :media_type"
        );
        $stmt->execute([
            ':dossier_id' => $dossierId,
            ':media_type' => $type,
        ]);

        return array_map('intval', array_filter($stmt->fetchAll(PDO::FETCH_COLUMN)));
    }

    private function getNextOrdre(int $dossierId, string $type): int
    {
        if ($type !== 'media') {
            throw new InvalidArgumentException('Seuls les médias peuvent être associés à un dossier.');
        }
        $stmt = $this->pdo->prepare(
            'SELECT MAX(ordre)
             FROM galerie_dossier_items
             WHERE dossier_id = :dossier_id AND media_type = :media_type'
        );
        $stmt->execute([
            ':dossier_id' => $dossierId,
            ':media_type' => $type,
        ]);
        $max = $stmt->fetchColumn();

        return $max !== null ? ((int) $max + 1) : 1;
    }


    private function normaliseCouleur(?string $couleur): ?string
    {
        if ($couleur === null) {
            return null;
        }

        $couleur = trim($couleur);
        if ($couleur === '') {
            return null;
        }

        if (!preg_match('/^#?[0-9a-fA-F]{6}$/', $couleur)) {
            throw new InvalidArgumentException('Le format de la couleur est invalide.');
        }

        return strpos($couleur, '#') === 0 ? strtoupper($couleur) : '#' . strtoupper($couleur);
    }

    private function reassignRapportToClient(int $rapportId, int $targetClientId, array $allowedClientIds = []): void
    {
        if ($rapportId <= 0 || $targetClientId <= 0) {
            return;
        }

        $stmt = $this->pdo->prepare('SELECT client_id FROM rapports WHERE id = :id');
        $stmt->execute([':id' => $rapportId]);
        $current = $stmt->fetchColumn();

        if ($current === false) {
            throw new InvalidArgumentException('Rapport introuvable.');
        }

        $currentId = (int) $current;
        if ($currentId === $targetClientId) {
            return;
        }

        if (!empty($allowedClientIds) && !in_array($currentId, $allowedClientIds, true)) {
            throw new InvalidArgumentException('Réaffectation du rapport non autorisée.');
        }

        $update = $this->pdo->prepare('UPDATE rapports SET client_id = :client_id, updated_at = NOW() WHERE id = :id');
        $update->execute([
            ':client_id' => $targetClientId,
            ':id' => $rapportId,
        ]);

        $updateDossiers = $this->pdo->prepare('UPDATE galerie_dossiers SET client_id = :new_client_id, updated_at = NOW() WHERE rapport_id = :rapport_id AND client_id <> :current_client_id');
        $updateDossiers->execute([
            ':new_client_id' => $targetClientId,
            ':current_client_id' => $currentId,
            ':rapport_id' => $rapportId,
        ]);
    }

    private function prepareIdList(array $ids): array
    {
        $filtered = [];
        foreach ($ids as $id) {
            if ($id === null) {
                continue;
            }
            if (is_string($id) && !ctype_digit($id)) {
                continue;
            }
            if (is_numeric($id)) {
                $filtered[] = (int) $id;
            }
        }

        return array_values(array_unique($filtered));
    }

    private function getItemContext(string $type, int $itemId): ?array
    {
        if ($type === 'media') {
            $stmt = $this->pdo->prepare(
                'SELECT m.rapport_id, r.client_id
                 FROM medias m
                 INNER JOIN rapports r ON r.id = m.rapport_id
                 WHERE m.id = :id'
            );
            $stmt->execute([':id' => $itemId]);
            $row = $stmt->fetch(PDO::FETCH_ASSOC);

            if (!$row) {
                return null;
            }

            return [
                'rapport_id' => $row['rapport_id'] !== null ? (int) $row['rapport_id'] : null,
                'client_id' => (int) $row['client_id'],
            ];
        }

         throw new InvalidArgumentException('Seuls les médias peuvent être associés à un dossier.');
    }

    private function deleteMediaFiles(array $paths): void
    {
        foreach ($paths as $path) {
            $absolutePath = $this->resolveStoragePath($path);
            if ($absolutePath === null) {
                continue;
            }
            if (is_file($absolutePath)) {
                @unlink($absolutePath);
            }
        }
    }

    private function resolveStoragePath(string $path): ?string
    {
        $normalized = trim($path);
        if ($normalized === '') {
            return null;
        }

        if (preg_match('~^(?:[a-zA-Z]:\\\\|\\\\\\\\|/)~', $normalized) === 1) {
            return $normalized;
        }

        $normalized = ltrim(str_replace(['\\', '/'], DIRECTORY_SEPARATOR, $normalized), DIRECTORY_SEPARATOR);
        if ($normalized === '') {
            return null;
        }

        $baseDir = dirname(__DIR__);

        return $baseDir . DIRECTORY_SEPARATOR . $normalized;
    }
}
