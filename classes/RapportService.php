<?php

declare(strict_types=1);

require_once __DIR__ . '/ClientIdentityHelper.php';

class RapportService
{
    private const BASE_PATH = __DIR__ . '/..';
    private const UPLOAD_ROOT = self::BASE_PATH . '/uploads';
    private const PDF_UPLOAD_DIR = self::UPLOAD_ROOT . '/pdf';
    private const PHOTO_UPLOAD_DIR = self::UPLOAD_ROOT . '/photos';
    private const PUBLIC_UPLOAD_BASE = '/uploads';

    private static ?string $cachedPublicUploadBase = null;

    private PDO $pdo;

    public function __construct(PDO $pdo)
    {
        $this->pdo = $pdo;
    }

    public function getRapport(int $rapportId): array
    {
        $rapportStmt = $this->pdo->prepare(
            'SELECT r.*, c.id AS client_id, c.nom AS client_nom, c.telephone AS client_telephone, c.email AS client_email,
                    c.localisation AS client_localisation, c.en_chantier AS client_en_chantier, c.habitation AS client_habitation
             FROM rapports r
             INNER JOIN clients1 c ON c.id = r.client_id
             WHERE r.id = :id'
        );
        $rapportStmt->execute([':id' => $rapportId]);
        $rapport = $rapportStmt->fetch(PDO::FETCH_ASSOC);

        if (!$rapport) {
            throw new RuntimeException('Rapport introuvable');
        }

        $acteurs = $this->fetchActeurs($rapportId);
        $ouvrages = $this->fetchOuvrages($rapportId);

        return [
            'rapport' => [
                'id' => (int) $rapport['id'],
                'code_projet' => $rapport['code_projet'],
                'pdf_file_path' => $this->normalisePublicPath($rapport['pdf_file_path'] ?? ''),
                'niveau_projet' => $rapport['niveau_projet'],
                'created_at' => $rapport['created_at'],
                'updated_at' => $rapport['updated_at'],
            ],
            'client' => [
                'id' => (int) $rapport['client_id'],
                'nom_client' => $rapport['client_nom'],
                'telephone' => $rapport['client_telephone'],
                'email' => $rapport['client_email'],
                'localisation' => $rapport['client_localisation'],
                'en_chantier' => (int) $rapport['client_en_chantier'],
                'habitation' => (int) $rapport['client_habitation'],
            ],
            'acteurs' => $acteurs,
            'ouvrages' => $ouvrages,
        ];
    }

    public function createRapport(array $payload): array
    {
        return $this->persistRapport($payload, null);
    }

    public function updateRapport(int $rapportId, array $payload): array
    {
        return $this->persistRapport($payload, $rapportId);
    }

    public function deleteOuvrage(int $ouvrageId): void
    {
        $this->pdo->beginTransaction();
        try {
            $photoStmt = $this->pdo->prepare('SELECT id FROM photos WHERE ouvrage_id = :id');
            $photoStmt->execute([':id' => $ouvrageId]);
            $photoIds = $photoStmt->fetchAll(PDO::FETCH_COLUMN);
            foreach ($photoIds as $photoId) {
                $this->deletePhoto((int) $photoId, false);
            }

            $deleteStmt = $this->pdo->prepare('DELETE FROM ouvrages WHERE id = :id');
            $deleteStmt->execute([':id' => $ouvrageId]);
            $this->pdo->commit();
        } catch (Throwable $e) {
            $this->pdo->rollBack();
            throw $e;
        }
    }

    public function deletePhoto(int $photoId, bool $useTransaction = true): void
    {
        $photoStmt = $this->pdo->prepare('SELECT id, chemin_fichier FROM photos WHERE id = :id');
        $photoStmt->execute([':id' => $photoId]);
        $photo = $photoStmt->fetch(PDO::FETCH_ASSOC);
        if (!$photo) {
            return;
        }

        $delete = function () use ($photoId, $photo): void {
            $deleteStmt = $this->pdo->prepare('DELETE FROM photos WHERE id = :id');
            $deleteStmt->execute([':id' => $photoId]);

            $absolutePath = $this->toAbsolutePath($photo['chemin_fichier'] ?? '');
            if ($absolutePath !== '' && is_file($absolutePath)) {
                @unlink($absolutePath);
            }
        };

        if ($useTransaction) {
            $this->pdo->beginTransaction();
            try {
                $delete();
                $this->pdo->commit();
            } catch (Throwable $e) {
                $this->pdo->rollBack();
                throw $e;
            }
        } else {
            $delete();
        }
    }

    public function storePdf(int $rapportId, array $file): string
    {
        if (empty($file['tmp_name']) || $file['error'] !== UPLOAD_ERR_OK) {
            throw new InvalidArgumentException('Fichier PDF invalide');
        }

        $uploadDir = self::PDF_UPLOAD_DIR . '/' . date('Y/m');
        $this->ensureDirectory($uploadDir);

        $rapport = $this->getRapport($rapportId)['rapport'];
        $fileName = $rapport['code_projet'] ? 'rapport_' . $rapport['code_projet'] . '.pdf' : 'rapport_' . $rapportId . '.pdf';
        $filePath = $uploadDir . '/' . $fileName;

        if (!move_uploaded_file($file['tmp_name'], $filePath)) {
            throw new RuntimeException("Impossible d'enregistrer le PDF");
        }


        $publicPath = $this->normalisePublicPath($filePath);

        $stmt = $this->pdo->prepare('UPDATE rapports SET pdf_file_path = :path, updated_at = NOW() WHERE id = :id');
        $stmt->execute([
            ':path' => $publicPath,
            ':id' => $rapportId,
        ]);

        return $publicPath;
    }

    public function uploadPhoto(int $ouvrageId, array $file): array
    {
        if (empty($file['tmp_name']) || $file['error'] !== UPLOAD_ERR_OK) {
            throw new InvalidArgumentException('Fichier photo invalide');
        }

        $data = file_get_contents($file['tmp_name']);
        $base64 = 'data:' . ($file['type'] ?? 'image/jpeg') . ';base64,' . base64_encode($data);
        $photo = $this->storeBase64Photo($ouvrageId, $base64);

        return $photo;
    }

    private function persistRapport(array $payload, ?int $rapportId): array
    {
        $clientData = $payload['client'] ?? null;
        $ouvragesData = $payload['ouvrages'] ?? [];
        $taille = strtoupper($payload['taille_projet'] ?? 'M');

        if (!$clientData || empty($clientData['nom_client']) || empty($clientData['telephone']) || empty($clientData['localisation'])) {
            throw new InvalidArgumentException('Données client incomplètes');
        }

        $this->pdo->beginTransaction();
        $isNew = $rapportId === null;
        try {
            $clientId = $this->createOrUpdateClient($clientData);

            if ($rapportId === null) {
                $codeInfo = $this->generateProjectCode($clientData['nom_client'], $taille, $clientId);
                $insert = $this->pdo->prepare(
                    'INSERT INTO rapports (code_projet, client_id, created_at, updated_at, mois, annee, version_visite, niveau_projet)
                     VALUES (:code_projet, :client_id, NOW(), NOW(), :mois, :annee, :version, :niveau)'
                );
                $insert->execute([
                    ':code_projet' => $codeInfo['code_projet'],
                    ':client_id' => $clientId,
                    ':mois' => $codeInfo['mois'],
                    ':annee' => $codeInfo['annee'],
                    ':version' => $codeInfo['version'],
                    ':niveau' => $taille,
                ]);
                $rapportId = (int) $this->pdo->lastInsertId();
                $codeProjet = $codeInfo['code_projet'];
            } else {
                $rapportData = $this->getRapport($rapportId)['rapport'];
                $codeProjet = $rapportData['code_projet'];
                $update = $this->pdo->prepare(
                    'UPDATE rapports SET client_id = :client_id, niveau_projet = :niveau, updated_at = NOW() WHERE id = :id'
                );
                $update->execute([
                    ':client_id' => $clientId,
                    ':niveau' => $taille,
                    ':id' => $rapportId,
                ]);
            }

            $this->saveActeurs($rapportId, $clientData['acteurs'] ?? []);
            $ouvrages = $this->syncOuvrages($rapportId, $ouvragesData);
            $rapportSnapshot = $this->getRapport($rapportId);

            $this->pdo->commit();

            return [
                'success' => true,
                'message' => $isNew ? 'Rapport créé avec succès' : 'Rapport enregistré avec succès',
                'rapport_id' => $rapportId,
                'client_id' => $clientId,
                'code_projet' => $codeProjet,
                'data' => [
                    'rapport' => $rapportSnapshot['rapport'],
                    'client' => $rapportSnapshot['client'],
                    'acteurs' => $rapportSnapshot['acteurs'],
                    'ouvrages' => $ouvrages,
                ],
            ];
        } catch (Throwable $e) {
            $this->pdo->rollBack();
            throw $e;
        }
    }

    private function createOrUpdateClient(array $clientData): int
    {
        $clientId = isset($clientData['id']) && $clientData['id'] !== '' ? (int) $clientData['id'] : null;

        $rawNom = (string) ($clientData['nom_client'] ?? '');
        $rawTelephone = (string) ($clientData['telephone'] ?? '');
        $nom = ClientIdentityHelper::sanitiseNameForStorage($rawNom);
        $telephone = ClientIdentityHelper::sanitiseTelephoneForStorage($rawTelephone);
        if ($telephone === '' && trim($rawTelephone) !== '') {
            $telephone = trim($rawTelephone);
        }
        $email = $clientData['email'] ?? null;
        $localisation = ClientIdentityHelper::sanitiseNameForStorage((string) ($clientData['localisation'] ?? ''));
        $enChantier = !empty($clientData['en_chantier']) ? 1 : 0;
        $habitation = !empty($clientData['habitation']) ? 1 : 0;

        $nameKey = ClientIdentityHelper::normaliseNameKey($rawNom);
        $telephoneKeys = array_values(array_unique(array_merge(
            ClientIdentityHelper::normaliseTelephoneKeys($rawTelephone),
            ClientIdentityHelper::normaliseTelephoneKeys($telephone)
        )));

        if (!$clientId) {
            $clientId = $this->findExistingClientId($nameKey, $telephoneKeys);
        }

        if ($clientId) {
            $stmt = $this->pdo->prepare(
                'UPDATE clients1 SET nom = :nom, telephone = :telephone, email = :email, localisation = :localisation,
                        en_chantier = :en_chantier, habitation = :habitation, updated_at = NOW()
                 WHERE id = :id'
            );
            $stmt->execute([
                ':nom' => $nom,
                ':telephone' => $telephone,
                ':email' => $email,
                ':localisation' => $localisation,
                ':en_chantier' => $enChantier,
                ':habitation' => $habitation,
                ':id' => $clientId,
            ]);

            return $clientId;
        }

        $stmt = $this->pdo->prepare(
            'INSERT INTO clients1 (nom, telephone, email, localisation, en_chantier, habitation, created_at, updated_at)
             VALUES (:nom, :telephone, :email, :localisation, :en_chantier, :habitation, NOW(), NOW())'
        );
        $stmt->execute([
            ':nom' => $nom,
            ':telephone' => $telephone,
            ':email' => $email,
            ':localisation' => $localisation,
            ':en_chantier' => $enChantier,
            ':habitation' => $habitation,
        ]);

        return (int) $this->pdo->lastInsertId();
    }

    private function findExistingClientId(string $nameKey, array $telephoneKeys, ?int $excludeId = null): ?int
    {
        if ($nameKey === '' || empty($telephoneKeys)) {
            return null;
        }

        $candidates = [];
        $searchKeys = array_values(array_unique(array_filter($telephoneKeys, static fn (string $value): bool => $value !== '')));

        if ($nameKey !== '') {
            $stmtName = $this->pdo->prepare(
                'SELECT id, nom, telephone FROM clients1 WHERE LOWER(TRIM(nom)) = :name ORDER BY updated_at DESC, created_at DESC'
            );
            $stmtName->execute([':name' => $nameKey]);
            foreach ($stmtName->fetchAll(PDO::FETCH_ASSOC) as $row) {
                $candidates[(int) $row['id']] = $row;
            }
        }

        if (!empty($searchKeys)) {
            $expr = ClientIdentityHelper::normalizedTelephoneSqlExpression('telephone');
            $placeholders = implode(',', array_fill(0, count($searchKeys), '?'));
            $stmtPhone = $this->pdo->prepare(
                "SELECT id, nom, telephone FROM clients1 WHERE $expr IN ($placeholders) ORDER BY updated_at DESC, created_at DESC"
            );
            $stmtPhone->execute($searchKeys);
            foreach ($stmtPhone->fetchAll(PDO::FETCH_ASSOC) as $row) {
                $candidates[(int) $row['id']] = $row;
            }
        }

        foreach ($candidates as $id => $candidate) {
            if ($excludeId && $id === $excludeId) {
                continue;
            }

            $candidateNameKey = ClientIdentityHelper::normaliseNameKey((string) ($candidate['nom'] ?? ''));
            if ($candidateNameKey !== $nameKey) {
                continue;
            }

            if (!ClientIdentityHelper::telephoneMatches((string) ($candidate['telephone'] ?? ''), $telephoneKeys)) {
                continue;
            }

            return $id;
        }

        return null;
    }

    private function generateProjectCode(string $nomClient, string $taille, int $clientId): array
    {
        $taille = in_array($taille, ['G', 'M', 'P'], true) ? $taille : 'M';
        $mois = date('m');
        $annee = date('y');

        $stmtClient = $this->pdo->prepare('SELECT id FROM clients1 WHERE id = :id LIMIT 1');
        $stmtClient->execute([':id' => $clientId]);
        $clientExiste = (bool) $stmtClient->fetch(PDO::FETCH_ASSOC);

        $version = 0;
        $numeroProjet = null;

        if ($clientExiste) {
            $stmtRapport = $this->pdo->prepare(
                'SELECT code_projet, version_visite FROM rapports WHERE client_id = :client_id
                 ORDER BY version_visite DESC, created_at DESC LIMIT 1'
            );
            $stmtRapport->execute([':client_id' => $clientId]);
            $dernierRapport = $stmtRapport->fetch(PDO::FETCH_ASSOC);

            if ($dernierRapport) {
                $version = (int) $dernierRapport['version_visite'] + 1;
                if (preg_match('/P(\d+)-/', $dernierRapport['code_projet'], $matches)) {
                    $numeroProjet = (int) $matches[1];
                }
            }
        }

        if ($numeroProjet === null) {
            $stmtDernierNumero = $this->pdo->query(
                "SELECT MAX(CAST(SUBSTRING_INDEX(SUBSTRING_INDEX(code_projet, '-', 1), 'P', -1) AS UNSIGNED)) as max_numero
                 FROM rapports WHERE code_projet LIKE 'P%'"
            );
            $dernierNumero = $stmtDernierNumero->fetch(PDO::FETCH_ASSOC);
            $numeroProjet = $dernierNumero && $dernierNumero['max_numero'] ? (int) $dernierNumero['max_numero'] + 1 : 1;
        }

        $numeroProjetFormatte = str_pad((string) $numeroProjet, 3, '0', STR_PAD_LEFT);
        $codeProjet = sprintf('P%s-%s-%s-V%d-%s', $numeroProjetFormatte, $mois, $annee, $version, $taille);

        return [
            'code_projet' => $codeProjet,
            'numero' => $numeroProjet,
            'mois' => $mois,
            'annee' => $annee,
            'version' => $version,
            'taille' => $taille,
        ];
    }

    private function saveActeurs(int $rapportId, array $acteurs): void
    {
        $acteurs = array_values(array_filter(array_map(static function ($acteur) {
            return is_string($acteur) ? trim($acteur) : '';
        }, $acteurs)));

        $deleteStmt = $this->pdo->prepare('DELETE FROM rp_rapport_acteurs WHERE rapport_id = :rapport_id');
        $deleteStmt->execute([':rapport_id' => $rapportId]);

        if (empty($acteurs)) {
            return;
        }

        $acteurStmt = $this->pdo->prepare('SELECT id FROM rp_acteurs WHERE nom = :nom LIMIT 1');
        $insertActeur = $this->pdo->prepare(
            'INSERT INTO rp_acteurs (nom, prenom, created_at, updated_at) VALUES (:nom, \'\', NOW(), NOW())'
        );
        $liaisonStmt = $this->pdo->prepare(
            'INSERT INTO rp_rapport_acteurs (rapport_id, acteur_id, role) VALUES (:rapport_id, :acteur_id, :role)'
        );

        foreach ($acteurs as $index => $nomActeur) {
            if ($nomActeur === '') {
                continue;
            }

            $acteurStmt->execute([':nom' => $nomActeur]);
            $acteur = $acteurStmt->fetch(PDO::FETCH_ASSOC);
            if ($acteur) {
                $acteurId = (int) $acteur['id'];
            } else {
                $insertActeur->execute([':nom' => $nomActeur]);
                $acteurId = (int) $this->pdo->lastInsertId();
            }

            $liaisonStmt->execute([
                ':rapport_id' => $rapportId,
                ':acteur_id' => $acteurId,
                ':role' => $index === 0 ? 'Principal' : 'Secondaire',
            ]);
        }
    }

    private function syncOuvrages(int $rapportId, array $ouvragesData): array
    {
        $existingStmt = $this->pdo->prepare('SELECT id FROM ouvrages WHERE rapport_id = :rapport_id');
        $existingStmt->execute([':rapport_id' => $rapportId]);
        $existingIds = array_map('intval', $existingStmt->fetchAll(PDO::FETCH_COLUMN));

        $keptIds = [];
        $result = [];

        foreach ($ouvragesData as $ouvrage) {
            $tempKey = $ouvrage['temp_key'] ?? null;
            $ouvrageId = isset($ouvrage['id']) && $ouvrage['id'] ? (int) $ouvrage['id'] : null;
            $payload = $this->normaliseOuvragePayload($ouvrage);

            if ($ouvrageId) {
                $update = $this->pdo->prepare(
                    'UPDATE ouvrages SET type_ouvrage = :type_ouvrage, designation_ouvrage = :designation_ouvrage,
                        nombre = :nombre, longueur = :longueur, largeur = :largeur, hauteur = :hauteur,
                        observation = :observation, updated_at = NOW() WHERE id = :id AND rapport_id = :rapport_id'
                );
                $update->execute([
                    ':type_ouvrage' => $payload['type_ouvrage'],
                    ':designation_ouvrage' => $payload['designation_ouvrage'],
                    ':nombre' => $payload['nombre'],
                    ':longueur' => $payload['longueur'],
                    ':largeur' => $payload['largeur'],
                    ':hauteur' => $payload['hauteur'],
                    ':observation' => $payload['observation'],
                    ':id' => $ouvrageId,
                    ':rapport_id' => $rapportId,
                ]);
            } else {
                $insert = $this->pdo->prepare(
                    'INSERT INTO ouvrages (rapport_id, type_ouvrage, designation_ouvrage, nombre, longueur, largeur, hauteur, observation, created_at, updated_at)
                     VALUES (:rapport_id, :type_ouvrage, :designation_ouvrage, :nombre, :longueur, :largeur, :hauteur, :observation, NOW(), NOW())'
                );
                $insert->execute([
                    ':rapport_id' => $rapportId,
                    ':type_ouvrage' => $payload['type_ouvrage'],
                    ':designation_ouvrage' => $payload['designation_ouvrage'],
                    ':nombre' => $payload['nombre'],
                    ':longueur' => $payload['longueur'],
                    ':largeur' => $payload['largeur'],
                    ':hauteur' => $payload['hauteur'],
                    ':observation' => $payload['observation'],
                ]);
                $ouvrageId = (int) $this->pdo->lastInsertId();
            }

            if (!$ouvrageId) {
                continue;
            }

            $keptIds[] = $ouvrageId;
            $photos = $this->syncPhotos($rapportId, $ouvrageId, $ouvrage['photos'] ?? []);

            $result[] = [
                'id' => $ouvrageId,
                'temp_key' => $tempKey,
                'type_ouvrage' => $payload['type_ouvrage'],
                'designation_ouvrage' => $payload['designation_ouvrage'],
                'nombre' => $payload['nombre'],
                'longueur' => $payload['longueur'],
                'largeur' => $payload['largeur'],
                'hauteur' => $payload['hauteur'],
                'observation' => $payload['observation'],
                'photos' => $photos,
            ];
        }

        $toDelete = array_diff($existingIds, $keptIds);
        foreach ($toDelete as $deleteId) {
            $this->deleteOuvrage((int) $deleteId);
        }

        return $result;
    }

    private function normaliseOuvragePayload(array $ouvrage): array
    {
        return [
            'type_ouvrage' => trim((string) ($ouvrage['type_ouvrage'] ?? '')),
            'designation_ouvrage' => trim((string) ($ouvrage['designation_ouvrage'] ?? '')),
            'nombre' => isset($ouvrage['nombre']) ? (int) $ouvrage['nombre'] : 0,
            'longueur' => isset($ouvrage['longueur']) ? (float) $ouvrage['longueur'] : 0.0,
            'largeur' => isset($ouvrage['largeur']) ? (float) $ouvrage['largeur'] : 0.0,
            'hauteur' => isset($ouvrage['hauteur']) ? (float) $ouvrage['hauteur'] : 0.0,
            'observation' => trim((string) ($ouvrage['observation'] ?? '')),
        ];
    }

    private function syncPhotos(int $rapportId, int $ouvrageId, array $photosData): array
    {
        $existingStmt = $this->pdo->prepare('SELECT id, chemin_fichier FROM photos WHERE ouvrage_id = :ouvrage_id');
        $existingStmt->execute([':ouvrage_id' => $ouvrageId]);
        $existing = $existingStmt->fetchAll(PDO::FETCH_ASSOC);
        $existingById = [];
        foreach ($existing as $item) {
            $existingById[(int) $item['id']] = $item;
        }

        $keptIds = [];
        $result = [];

        foreach ($photosData as $photo) {
            $photoId = isset($photo['id']) && $photo['id'] ? (int) $photo['id'] : null;
            $tempKey = $photo['temp_key'] ?? null;
            if ($photoId && isset($existingById[$photoId])) {
                $keptIds[] = $photoId;
                $result[] = [
                    'id' => $photoId,
                    'chemin_fichier' => $this->normalisePublicPath($existingById[$photoId]['chemin_fichier'] ?? ''),
                    'temp_key' => $tempKey,
                ];
                continue;
            }

            $data = $photo['data'] ?? null;
            if (!$data) {
                continue;
            }

            $stored = $this->storeBase64Photo($ouvrageId, $data);
            $keptIds[] = $stored['id'];
            $result[] = [
                'id' => $stored['id'],
                'chemin_fichier' => $stored['chemin_fichier'],
                'temp_key' => $tempKey,
            ];
        }

        $toDelete = array_diff(array_keys($existingById), $keptIds);
        foreach ($toDelete as $deleteId) {
            $this->deletePhoto((int) $deleteId);
        }

        return $result;
    }

    private function storeBase64Photo(int $ouvrageId, string $dataUrl): array
    {
        if (strpos($dataUrl, 'data:image/') !== 0) {
            throw new InvalidArgumentException('Format de photo non supporté');
        }

        if (!preg_match('/^data:image\/(\w+);base64,/', $dataUrl, $matches)) {
            throw new InvalidArgumentException('Encodage de photo invalide');
        }

        $extension = strtolower($matches[1]);
        $base64 = substr($dataUrl, strpos($dataUrl, ',') + 1);
        $binary = base64_decode($base64, true);
        if ($binary === false) {
            throw new InvalidArgumentException('Impossible de décoder la photo');
        }

        $dir = self::PHOTO_UPLOAD_DIR . '/' . date('Y/m') . '/' . $ouvrageId;
        $this->ensureDirectory($dir);

        $fileName = uniqid('photo_', true) . '.' . $extension;
        $path = $dir . '/' . $fileName;
        if (file_put_contents($path, $binary) === false) {
            throw new RuntimeException("Impossible d'enregistrer la photo");
        }

        $publicPath = $this->normalisePublicPath($path);

        $stmt = $this->pdo->prepare(
            'INSERT INTO photos (ouvrage_id, chemin_fichier, description, created_at, updated_at)
             VALUES (:ouvrage_id, :chemin, :description, NOW(), NOW())'
        );
        $stmt->execute([
            ':ouvrage_id' => $ouvrageId,
            ':chemin' => $publicPath,
            ':description' => "Photo de l'ouvrage",
        ]);

        return [
            'id' => (int) $this->pdo->lastInsertId(),
            'chemin_fichier' => $publicPath,
        ];
    }

    private function fetchActeurs(int $rapportId): array
    {
        $stmt = $this->pdo->prepare(
            'SELECT a.id, a.nom, ra.role FROM rp_acteurs a
             INNER JOIN rp_rapport_acteurs ra ON ra.acteur_id = a.id
             WHERE ra.rapport_id = :rapport_id ORDER BY ra.role ASC, a.nom ASC'
        );
        $stmt->execute([':rapport_id' => $rapportId]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    private function fetchOuvrages(int $rapportId): array
    {
        $stmt = $this->pdo->prepare('SELECT * FROM ouvrages WHERE rapport_id = :rapport_id ORDER BY id ASC');
        $stmt->execute([':rapport_id' => $rapportId]);
        $ouvrages = $stmt->fetchAll(PDO::FETCH_ASSOC);

        if (empty($ouvrages)) {
            return [];
        }

        $ouvrageIds = array_map(static fn($item) => (int) $item['id'], $ouvrages);
        $photos = $this->fetchPhotosForOuvrages($ouvrageIds);

        $result = [];
        foreach ($ouvrages as $ouvrage) {
            $id = (int) $ouvrage['id'];
            $result[] = [
                'id' => $id,
                'type_ouvrage' => $ouvrage['type_ouvrage'],
                'designation_ouvrage' => $ouvrage['designation_ouvrage'],
                'nombre' => $ouvrage['nombre'],
                'longueur' => $ouvrage['longueur'],
                'largeur' => $ouvrage['largeur'],
                'hauteur' => $ouvrage['hauteur'],
                'observation' => $ouvrage['observation'],
                'photos' => $photos[$id] ?? [],
            ];
        }

        return $result;
    }

    private function fetchPhotosForOuvrages(array $ouvrageIds): array
    {
        if (empty($ouvrageIds)) {
            return [];
        }

        $placeholders = implode(',', array_fill(0, count($ouvrageIds), '?'));
        $stmt = $this->pdo->prepare("SELECT id, ouvrage_id, chemin_fichier FROM photos WHERE ouvrage_id IN ($placeholders)");
        $stmt->execute($ouvrageIds);
        $photos = $stmt->fetchAll(PDO::FETCH_ASSOC);

        $grouped = [];
        foreach ($photos as $photo) {
            $ouvrageId = (int) $photo['ouvrage_id'];
            if (!isset($grouped[$ouvrageId])) {
                $grouped[$ouvrageId] = [];
            }
            $grouped[$ouvrageId][] = [
                'id' => (int) $photo['id'],
                'chemin_fichier' => $this->normalisePublicPath($photo['chemin_fichier'] ?? ''),
            ];
        }

        return $grouped;
    }

    public function normalisePublicPath(?string $path): string
    {
        if ($path === null) {
            return '';
        }

        $trimmed = trim($path);
        if ($trimmed === '') {
            return '';
        }

        $normalized = str_replace('\\', '/', $trimmed);
        $uploadRoot = str_replace('\\', '/', rtrim(self::UPLOAD_ROOT, '/'));
        $resolvedUploadRoot = realpath(self::UPLOAD_ROOT);
        $resolvedUploadRoot = $resolvedUploadRoot !== false ? str_replace('\\', '/', rtrim($resolvedUploadRoot, '/')) : null;
        $publicUploadBase = $this->getPublicUploadBase();
        $publicUploadPrefix = $publicUploadBase . '/';

        if (strpos($normalized, $uploadRoot . '/') === 0) {
            $relative = substr($normalized, strlen($uploadRoot));
            $normalized = $publicUploadBase . '/' . ltrim($relative, '/');
        }

        if ($resolvedUploadRoot && strpos($normalized, $resolvedUploadRoot . '/') === 0) {
            $relative = substr($normalized, strlen($resolvedUploadRoot));
            $normalized = $publicUploadBase . '/' . ltrim($relative, '/');
        }

        if (strpos($normalized, $publicUploadPrefix) === 0) {
            return $normalized;
        }

        $fallbacks = [
            self::PUBLIC_UPLOAD_BASE . '/',
            '/uploads/',
        ];

        foreach ($fallbacks as $fallback) {
            if ($fallback === $publicUploadPrefix) {
                continue;
            }

            if (strpos($normalized, $fallback) === 0) {
                $suffix = substr($normalized, strlen($fallback));
                return $publicUploadBase . '/' . ltrim($suffix, '/');
            }
        }

        if (strpos($normalized, 'uploads/') === 0) {
            return $publicUploadBase . '/' . substr($normalized, strlen('uploads/'));
        }

        if (strpos($normalized, '/api/uploads/') === 0) {
            return $publicUploadBase . '/' . substr($normalized, strlen('/api/uploads/'));
        }

        if (strpos($normalized, 'api/uploads/') === 0) {
            return $publicUploadBase . '/' . substr($normalized, strlen('api/uploads/'));
        }

        return $normalized;
    }

    private function toAbsolutePath(?string $path): string
    {
        if ($path === null) {
            return '';
        }

        $publicPath = $this->normalisePublicPath($path);
        if ($publicPath === '') {
            return '';
        }

        $normalized = str_replace('\\', '/', $publicPath);
        $publicUploadBase = $this->getPublicUploadBase();
        $publicUploadPrefix = $publicUploadBase . '/';

        if (strpos($normalized, $publicUploadPrefix) === 0) {
            $relative = ltrim(substr($normalized, strlen($publicUploadBase)), '/');
            if ($relative === '') {
                return rtrim(self::UPLOAD_ROOT, '/');
            }

            return rtrim(self::UPLOAD_ROOT, '/') . '/' . $relative;
        }

        $fallbackPrefix = self::PUBLIC_UPLOAD_BASE . '/';
        if ($fallbackPrefix !== $publicUploadPrefix && strpos($normalized, $fallbackPrefix) === 0) {
            $relative = ltrim(substr($normalized, strlen(self::PUBLIC_UPLOAD_BASE)), '/');
            if ($relative === '') {
                return rtrim(self::UPLOAD_ROOT, '/');
            }

            return rtrim(self::UPLOAD_ROOT, '/') . '/' . $relative;
        }

        $fallback = str_replace('\\', '/', trim($path));
        if ($fallback === '') {
            return '';
        }

        if ($fallback[0] === '/' || preg_match('#^[A-Za-z]:[\\/]#', $fallback) === 1) {
            return $fallback;
        }

        return rtrim(self::BASE_PATH, '/') . '/' . ltrim($fallback, '/');
    }

    private function ensureDirectory(string $path): void
    {
        if (is_dir($path)) {
            return;
        }

        if (!mkdir($path, 0755, true) && !is_dir($path)) {
            throw new RuntimeException("Impossible de créer le répertoire: $path");
        }
    }

    private function getPublicUploadBase(): string
    {
        if (self::$cachedPublicUploadBase !== null) {
            return self::$cachedPublicUploadBase;
        }

        $documentRootBase = $this->normaliseBaseRoot($this->resolveBasePathFromDocumentRoot());
        $serverBase = $this->normaliseBaseRoot($this->resolveBasePathFromServer());

        if ($serverBase !== '') {
            $segmentsToTrim = ['views', 'controllers', 'controller', 'classes', 'actions', 'api'];
            foreach ($segmentsToTrim as $segment) {
                $needle = '/' . $segment;
                $position = strpos($serverBase, $needle);
                if ($position !== false) {
                    $serverBase = substr($serverBase, 0, $position);
                    $serverBase = $this->normaliseBaseRoot($serverBase);
                    break;
                }
            }
        }

        $baseRoot = $documentRootBase !== '' ? $documentRootBase : $serverBase;

        if ($baseRoot === '') {
            $publicBase = self::PUBLIC_UPLOAD_BASE;
        } else {
            $publicBase = $baseRoot . '/uploads';
        }

        $publicBase = preg_replace('#/+#', '/', $publicBase);
        if ($publicBase === '') {
            $publicBase = self::PUBLIC_UPLOAD_BASE;
        }

        if ($publicBase[0] !== '/') {
            $publicBase = '/' . $publicBase;
        }

        $publicBase = rtrim($publicBase, '/');
        if ($publicBase === '') {
            $publicBase = self::PUBLIC_UPLOAD_BASE;
        }

        self::$cachedPublicUploadBase = $publicBase;

        return self::$cachedPublicUploadBase;
    }

    private function normaliseBaseRoot(?string $basePath): string
    {
        if ($basePath === null) {
            return '';
        }

        $normalized = str_replace('\\', '/', trim($basePath));
        if ($normalized === '' || $normalized === '/') {
            return '';
        }

        $normalized = preg_replace('#/+#', '/', $normalized);
        if ($normalized === '/') {
            return '';
        }

        if ($normalized[0] !== '/') {
            $normalized = '/' . $normalized;
        }

        return rtrim($normalized, '/');
    }

    private function resolveBasePathFromServer(): ?string
    {
        $scriptName = $_SERVER['SCRIPT_NAME'] ?? '';
        if ($scriptName === '') {
            return null;
        }

        $scriptDirectory = str_replace('\\', '/', dirname($scriptName));
        if ($scriptDirectory === '/' || $scriptDirectory === '.') {
            $scriptDirectory = '';
        } else {
            $scriptDirectory = rtrim($scriptDirectory, '/');
        }

        if ($scriptDirectory === '') {
            return '';
        }

        if (substr($scriptDirectory, -4) === '/api') {
            $scriptDirectory = rtrim(substr($scriptDirectory, 0, -4), '/');
        }

        return $scriptDirectory;
    }

    private function resolveBasePathFromDocumentRoot(): ?string
    {
        $documentRoot = $_SERVER['DOCUMENT_ROOT'] ?? '';
        if ($documentRoot === '') {
            return null;
        }

        $realDocumentRoot = realpath($documentRoot);
        $realBasePath = realpath(self::BASE_PATH);

        if ($realDocumentRoot === false || $realBasePath === false) {
            return null;
        }

        $normalizedDocumentRoot = str_replace('\\', '/', rtrim($realDocumentRoot, '/'));
        $normalizedBasePath = str_replace('\\', '/', rtrim($realBasePath, '/'));

        if (strpos($normalizedBasePath, $normalizedDocumentRoot) !== 0) {
            return null;
        }

        $relative = substr($normalizedBasePath, strlen($normalizedDocumentRoot));
        $relative = trim($relative, '/');

        return $relative === '' ? '' : '/' . $relative;
    }
}
