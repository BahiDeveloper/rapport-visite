<?php
require_once __DIR__ . '/../classes/GalerieDossierService.php';
require_once __DIR__ . '/../classes/RapportService.php';
require_once __DIR__ . '/../classes/ClientIdentityHelper.php';

/**
 * Contrôleur pour la gestion des galeries
 * Module: /views/galeries/
 *
 * Gère l'affichage des galeries de photos et médias par client et projet
 */

class GalerieController
{
    private $pdo;

    /**
     * @var GalerieDossierService
     */
    private $dossierService;

    /**
     * @var RapportService
     */
    private $rapportService;

    private ?array $clientsWithGalleriesCache = null;

    public function __construct($pdo)
    {
        $this->pdo = $pdo;
        $this->dossierService = new GalerieDossierService($pdo);
        $this->rapportService = new RapportService($pdo);
    }

    /**
     * Récupère tous les clients ayant des rapports avec médias/photos
     * Pour la page index.php
     */
    public function getAllClientsWithGalleries()
    {
        try {
            $query = "
                SELECT DISTINCT
                    c.id,
                    c.nom,
                    c.telephone,
                    c.email,
                    c.localisation,
                    c.en_chantier,
                    c.habitation,
                    COUNT(DISTINCT r.id) as nb_rapports,
                    COUNT(DISTINCT m.id) as nb_medias,
                    COUNT(DISTINCT p.id) as nb_photos,
                    MAX(r.created_at) as dernier_rapport
                FROM clients1 c
                LEFT JOIN rapports r ON c.id = r.client_id
                LEFT JOIN medias m ON r.id = m.rapport_id
                LEFT JOIN ouvrages o ON r.id = o.rapport_id
                LEFT JOIN photos p ON o.id = p.ouvrage_id
                WHERE (m.id IS NOT NULL OR p.id IS NOT NULL)
                GROUP BY c.id, c.nom, c.telephone, c.email, c.localisation, c.en_chantier, c.habitation
                ORDER BY dernier_rapport DESC, c.nom ASC
            ";

            if ($this->clientsWithGalleriesCache !== null) {
                return $this->clientsWithGalleriesCache;
            }

            $stmt = $this->pdo->prepare($query);
            $stmt->execute();

            $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
            $result = $this->transformClientsWithGalleriesRows($rows);

            $this->clientsWithGalleriesCache = $result;

            return $result;

        } catch (PDOException $e) {
            error_log("Erreur lors de la récupération des clients avec galeries: " . $e->getMessage());
            return [];
        }
    }

    private function initialiseGroupedClient(array $row, string $identityKey): array
    {
        return [
            'id' => (int) $row['id'],
            'identity_key' => $identityKey,
            'client_ids' => [(int) $row['id']],
            'nom' => $row['nom'],
            'telephone' => $row['telephone'],
            'email' => $row['email'],
            'localisation' => $row['localisation'],
            'en_chantier' => (int) $row['en_chantier'],
            'habitation' => (int) $row['habitation'],
            'nb_rapports' => (int) $row['nb_rapports'],
            'nb_medias' => (int) $row['nb_medias'],
            'nb_photos' => (int) $row['nb_photos'],
            'dernier_rapport' => $row['dernier_rapport'],
        ];
    }

    private function mergeGroupedClient(array $base, array $row): array
    {
        $base['id'] = min($base['id'], (int) $row['id']);
        $base['client_ids'][] = (int) $row['id'];
        $base['nb_rapports'] += (int) $row['nb_rapports'];
        $base['nb_medias'] += (int) $row['nb_medias'];
        $base['nb_photos'] += (int) $row['nb_photos'];

        $base['dernier_rapport'] = $this->maxDate($base['dernier_rapport'], $row['dernier_rapport']);

        $base['telephone'] = $this->preferLongerValue($base['telephone'], $row['telephone']);
        $base['email'] = $this->preferLongerValue($base['email'], $row['email']);
        $base['localisation'] = $this->preferLongerValue($base['localisation'], $row['localisation']);
        $base['en_chantier'] = $base['en_chantier'] || (int) $row['en_chantier'] ? 1 : 0;
        $base['habitation'] = $base['habitation'] || (int) $row['habitation'] ? 1 : 0;

        return $base;
    }

    private function transformClientsWithGalleriesRows(array $rows): array
    {
        if (empty($rows)) {
            return [];
        }

        $grouped = [];
        foreach ($rows as $row) {
            $key = ClientIdentityHelper::buildIdentityKey((string) ($row['nom'] ?? ''), (string) ($row['telephone'] ?? ''));
            if ($key === '|') {
                $key = 'id:' . ($row['id'] ?? '');
            }

            if (!isset($grouped[$key])) {
                $grouped[$key] = $this->initialiseGroupedClient($row, $key);
                continue;
            }

            $grouped[$key] = $this->mergeGroupedClient($grouped[$key], $row);
        }

        return array_values(array_map(function (array $client): array {
            if (isset($client['client_ids'])) {
                $client['client_ids'] = array_values(array_unique(array_map('intval', $client['client_ids'])));
            }

            return $client;
        }, $grouped));
    }

    public function getPaginatedClientsWithGalleries(int $page, int $perPage, ?string $searchTerm = null): array
    {
        $page = max(1, $page);
        $perPage = max(1, min(100, $perPage));

        $whereParts = ['(m.id IS NOT NULL OR p.id IS NOT NULL)'];
        $params = [];

        if ($searchTerm !== null) {
            $searchTerm = trim($searchTerm);
        }

        if ($searchTerm !== null && $searchTerm !== '') {
            $searchValue = function_exists('mb_strtolower')
                ? mb_strtolower($searchTerm, 'UTF-8')
                : strtolower($searchTerm);
            $searchValue = '%' . $searchValue . '%';
            $searchColumns = ['nom', 'telephone', 'localisation', 'email'];
            $searchConditions = [];

            foreach ($searchColumns as $column) {
                $paramName = ":search_{$column}";
                $searchConditions[] = "LOWER(c.{$column}) LIKE {$paramName}";
                $params[$paramName] = $searchValue;
            }

            $whereParts[] = '(' . implode(' OR ', $searchConditions) . ')';
        }

        $whereClause = 'WHERE ' . implode(' AND ', $whereParts);

        $countQuery = "
            SELECT COUNT(*) AS total
            FROM (
                SELECT
                    c.id
                FROM clients1 c
                LEFT JOIN rapports r ON c.id = r.client_id
                LEFT JOIN medias m ON r.id = m.rapport_id
                LEFT JOIN ouvrages o ON r.id = o.rapport_id
                LEFT JOIN photos p ON o.id = p.ouvrage_id
                $whereClause
                GROUP BY c.id, c.nom, c.telephone, c.email, c.localisation, c.en_chantier, c.habitation
            ) AS clients_with_galleries
        ";

        $stmt = $this->pdo->prepare($countQuery);
        foreach ($params as $key => $value) {
            $stmt->bindValue($key, $value, is_int($value) ? PDO::PARAM_INT : PDO::PARAM_STR);
        }
        $stmt->execute();

        $total = (int) ($stmt->fetchColumn() ?: 0);
        $totalPages = $total > 0 ? (int) ceil($total / $perPage) : 0;

        if ($totalPages > 0 && $page > $totalPages) {
            $page = $totalPages;
        }

        $offset = ($page - 1) * $perPage;

        $dataQuery = "
            SELECT DISTINCT
                c.id,
                c.nom,
                c.telephone,
                c.email,
                c.localisation,
                c.en_chantier,
                c.habitation,
                COUNT(DISTINCT r.id) as nb_rapports,
                COUNT(DISTINCT m.id) as nb_medias,
                COUNT(DISTINCT p.id) as nb_photos,
                MAX(r.created_at) as dernier_rapport
            FROM clients1 c
            LEFT JOIN rapports r ON c.id = r.client_id
            LEFT JOIN medias m ON r.id = m.rapport_id
            LEFT JOIN ouvrages o ON r.id = o.rapport_id
            LEFT JOIN photos p ON o.id = p.ouvrage_id
            $whereClause
            GROUP BY c.id, c.nom, c.telephone, c.email, c.localisation, c.en_chantier, c.habitation
            ORDER BY dernier_rapport DESC, c.nom ASC
            LIMIT :limit OFFSET :offset
        ";

        $stmt = $this->pdo->prepare($dataQuery);
        foreach ($params as $key => $value) {
            $stmt->bindValue($key, $value, is_int($value) ? PDO::PARAM_INT : PDO::PARAM_STR);
        }
        $stmt->bindValue(':limit', $perPage, PDO::PARAM_INT);
        $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
        $stmt->execute();

        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
        $clients = $this->transformClientsWithGalleriesRows($rows);

        return [
            'clients' => $clients,
            'total' => $total,
            'page' => $totalPages > 0 ? $page : 1,
            'per_page' => $perPage,
            'total_pages' => $totalPages,
        ];
    }

    private function maxDate(?string $current, ?string $candidate): ?string
    {
        if ($current === null) {
            return $candidate;
        }

        if ($candidate === null) {
            return $current;
        }

        return $candidate > $current ? $candidate : $current;
    }

    private function preferLongerValue(?string $current, ?string $candidate): ?string
    {
        $lengthFn = function_exists('mb_strlen') ? 'mb_strlen' : 'strlen';
        $currentLength = $current !== null ? $lengthFn(trim((string) $current)) : 0;
        $candidateLength = $candidate !== null ? $lengthFn(trim((string) $candidate)) : 0;

        return $candidateLength > $currentLength ? $candidate : $current;
    }

    /**
     * Récupère tous les clients (même sans galeries)
     * Fallback pour afficher tous les clients
     */
    public function getAllClients()
    {
        try {
            $query = "
                SELECT
                    c.id,
                    c.nom,
                    c.telephone,
                    c.email,
                    c.localisation,
                    c.en_chantier,
                    c.habitation,
                    COUNT(DISTINCT r.id) as nb_rapports
                FROM clients1 c
                LEFT JOIN rapports r ON c.id = r.client_id
                GROUP BY c.id, c.nom, c.telephone, c.email, c.localisation, c.en_chantier, c.habitation
                ORDER BY c.nom ASC
            ";

            $stmt = $this->pdo->prepare($query);
            $stmt->execute();
            
            return $stmt->fetchAll(PDO::FETCH_ASSOC);

        } catch (PDOException $e) {
            error_log("Erreur lors de la récupération des clients: " . $e->getMessage());
            return [];
        }
    }

    public function getClientGroupById(int $clientId): ?array
    {
        $clientId = (int) $clientId;
        if ($clientId <= 0) {
            return null;
        }

        $clients = $this->getAllClientsWithGalleries();
        foreach ($clients as $client) {
            $candidateIds = $client['client_ids'] ?? [$client['id'] ?? null];
            $candidateIds = array_filter(array_map('intval', (array) $candidateIds), static fn (int $id): bool => $id > 0);
            if (in_array($clientId, $candidateIds, true)) {
                return $client;
            }
        }

        return null;
    }

    public function getClientGroupByKey(string $groupKey): ?array
    {
        $groupKey = trim($groupKey);
        if ($groupKey === '') {
            return null;
        }

        $clients = $this->getAllClientsWithGalleries();
        foreach ($clients as $client) {
            if (($client['identity_key'] ?? '') === $groupKey) {
                return $client;
            }
        }

        return null;
    }

    /**
     * Récupère les informations d'un client spécifique
     */
    public function getClientById($clientId)
    {
        try {
            $grouped = $this->getClientGroupById((int) $clientId);
            if ($grouped !== null) {
                return $grouped;
            }

            $query = "
                SELECT
                    c.id,
                    c.nom,
                    c.telephone,
                    c.email,
                    c.localisation,
                    c.en_chantier,
                    c.habitation,
                    COUNT(DISTINCT r.id) as nb_rapports,
                    COUNT(DISTINCT m.id) as nb_medias,
                    COUNT(DISTINCT p.id) as nb_photos
                FROM clients1 c
                LEFT JOIN rapports r ON c.id = r.client_id
                LEFT JOIN medias m ON r.id = m.rapport_id
                LEFT JOIN ouvrages o ON r.id = o.rapport_id
                LEFT JOIN photos p ON o.id = p.ouvrage_id
                WHERE c.id = ?
                GROUP BY c.id
            ";

            $stmt = $this->pdo->prepare($query);
            $stmt->execute([$clientId]);

            $client = $stmt->fetch(PDO::FETCH_ASSOC);
            if (!$client) {
                return null;
            }

            $client['id'] = (int) $client['id'];
            $client['client_ids'] = [$client['id']];
            $client['identity_key'] = ClientIdentityHelper::buildIdentityKey((string) ($client['nom'] ?? ''), (string) ($client['telephone'] ?? ''));

            return $client;

        } catch (PDOException $e) {
            error_log("Erreur lors de la récupération du client: " . $e->getMessage());
            return null;
        }
    }

    /**
     * Récupère les galeries d'un client (rapports avec médias et photos)
     * Pour la page show.php
     */
    public function getClientGalleries($clientId)
    {
        try {
            $clientIds = $this->normaliseClientIds($clientId);
            if (empty($clientIds)) {
                return [];
            }

            $placeholders = implode(',', array_fill(0, count($clientIds), '?'));

            // Récupération des rapports avec leurs statistiques
            $query = "
                SELECT
                    r.id,
                    r.client_id,
                    r.code_projet,
                    r.created_at,
                    r.updated_at,
                    r.version_visite,
                    r.niveau_projet,
                    COUNT(DISTINCT m.id) as nb_medias,
                    COUNT(DISTINCT o.id) as nb_ouvrages,
                    COUNT(DISTINCT p.id) as nb_photos
                FROM rapports r
                LEFT JOIN medias m ON r.id = m.rapport_id
                LEFT JOIN ouvrages o ON r.id = o.rapport_id
                LEFT JOIN photos p ON o.id = p.ouvrage_id
                WHERE r.client_id IN ($placeholders)
                GROUP BY r.id, r.code_projet, r.created_at, r.updated_at, r.version_visite, r.niveau_projet
                HAVING (nb_medias > 0 OR nb_photos > 0)
                ORDER BY r.created_at DESC
            ";

            $stmt = $this->pdo->prepare($query);
            $stmt->execute($clientIds);

            $rapports = $stmt->fetchAll(PDO::FETCH_ASSOC);

            // Pour chaque rapport, récupérer ses médias et photos
            foreach ($rapports as &$rapport) {
                $rapport['medias'] = $this->getReportMedias($rapport['id']);
                $rapport['photos'] = $this->getReportPhotos($rapport['id']);
            }
            unset($rapport);

            $assignments = $this->getAssignmentsIndexForClients($clientIds);

            foreach ($rapports as &$rapport) {
                foreach ($rapport['medias'] as &$media) {
                    $mediaId = (int) $media['id'];
                    $media['dossiers'] = $assignments['media'][$mediaId] ?? [];
                }
                unset($media);
            }
            unset($rapport);

            return $rapports;

        } catch (PDOException $e) {
            error_log("Erreur lors de la récupération des galeries du client: " . $e->getMessage());
            return [];
        }
    }

    /**
     * Récupère les informations complètes d'un rapport pour la galerie.
     */
    public function getReportGallery(int $rapportId): ?array
    {
        try {
            $query = "
                SELECT
                    r.id,
                    r.client_id,
                    r.code_projet,
                    r.created_at,
                    r.updated_at,
                    r.version_visite,
                    r.niveau_projet,
                    COUNT(DISTINCT m.id) AS nb_medias,
                    COUNT(DISTINCT o.id) AS nb_ouvrages,
                    COUNT(DISTINCT p.id) AS nb_photos
                FROM rapports r
                LEFT JOIN medias m ON r.id = m.rapport_id
                LEFT JOIN ouvrages o ON r.id = o.rapport_id
                LEFT JOIN photos p ON o.id = p.ouvrage_id
                WHERE r.id = ?
                GROUP BY r.id, r.client_id, r.code_projet, r.created_at, r.updated_at, r.version_visite, r.niveau_projet
            ";

            $stmt = $this->pdo->prepare($query);
            $stmt->execute([$rapportId]);

            $rapport = $stmt->fetch(PDO::FETCH_ASSOC);
            if (!$rapport) {
                return null;
            }

            $rapport['nb_medias'] = (int) ($rapport['nb_medias'] ?? 0);
            $rapport['nb_ouvrages'] = (int) ($rapport['nb_ouvrages'] ?? 0);
            $rapport['nb_photos'] = (int) ($rapport['nb_photos'] ?? 0);
            $rapport['client_id'] = (int) ($rapport['client_id'] ?? 0);

            $rapport['medias'] = $this->getReportMedias($rapportId);
            $rapport['photos'] = $this->getReportPhotos($rapportId);
            $rapport['nb_medias'] = count($rapport['medias']);

            $clientId = $rapport['client_id'];
            if ($clientId > 0) {
                $assignments = $this->dossierService->getAssignmentsIndexByItem($clientId);
                foreach ($rapport['medias'] as &$media) {
                    $mediaId = (int) ($media['id'] ?? 0);
                    $media['dossiers'] = $assignments['media'][$mediaId] ?? [];
                }
                unset($media);
            }

            return $rapport;

        } catch (PDOException $e) {
            error_log('Erreur lors de la récupération de la galerie du rapport: ' . $e->getMessage());
            return null;
        }
    }

    /**
     * Récupère les médias d'un rapport spécifique
     */
    public function getReportMedias($reportId)
    {
        try {
            $query = "
                SELECT 
                    m.id,
                    m.chemin_fichier,
                    m.type_mime,
                    m.nom_original,
                    m.description,
                    m.created_at
                FROM medias m
                WHERE m.rapport_id = ?
                ORDER BY m.created_at DESC
            ";

            $stmt = $this->pdo->prepare($query);
            $stmt->execute([$reportId]);

            $medias = $stmt->fetchAll(PDO::FETCH_ASSOC);

            foreach ($medias as &$media) {
                $media['chemin_fichier'] = $this->rapportService->normalisePublicPath($media['chemin_fichier'] ?? '');
            }
            unset($media);

            return $medias;

        } catch (PDOException $e) {
            error_log("Erreur lors de la récupération des médias: " . $e->getMessage());
            return [];
        }
    }

    /**
     * Récupère les photos des ouvrages d'un rapport
     */
    public function getReportPhotos($reportId)
    {
        try {
            $query = "
                SELECT 
                    p.id,
                    p.chemin_fichier,
                    p.description,
                    p.created_at,
                    o.id as ouvrage_id,
                    o.type_ouvrage,
                    o.designation_ouvrage
                FROM photos p
                INNER JOIN ouvrages o ON p.ouvrage_id = o.id
                WHERE o.rapport_id = ?
                ORDER BY o.type_ouvrage ASC, p.created_at DESC
            ";

            $stmt = $this->pdo->prepare($query);
            $stmt->execute([$reportId]);

            $photos = $stmt->fetchAll(PDO::FETCH_ASSOC);

            foreach ($photos as &$photo) {
                $photo['chemin_fichier'] = $this->rapportService->normalisePublicPath($photo['chemin_fichier'] ?? '');
            }
            unset($photo);

            return $photos;

        } catch (PDOException $e) {
            error_log("Erreur lors de la récupération des photos: " . $e->getMessage());
            return [];
        }
    }

    /**
     * Récupère les statistiques générales des galeries
     */
    public function getGaleriesStats()
    {
        try {
            $query = "
                SELECT 
                    COUNT(DISTINCT c.id) as nb_clients_avec_galeries,
                    COUNT(DISTINCT r.id) as nb_rapports_avec_medias,
                    COUNT(DISTINCT m.id) as nb_total_medias,
                    COUNT(DISTINCT p.id) as nb_total_photos
                FROM clients1 c
                LEFT JOIN rapports r ON c.id = r.client_id
                LEFT JOIN medias m ON r.id = m.rapport_id
                LEFT JOIN ouvrages o ON r.id = o.rapport_id
                LEFT JOIN photos p ON o.id = p.ouvrage_id
                WHERE (m.id IS NOT NULL OR p.id IS NOT NULL)
            ";

            $stmt = $this->pdo->prepare($query);
            $stmt->execute();
            
            return $stmt->fetch(PDO::FETCH_ASSOC);

        } catch (PDOException $e) {
            error_log("Erreur lors de la récupération des statistiques: " . $e->getMessage());
            return [
                'nb_clients_avec_galeries' => 0,
                'nb_rapports_avec_medias' => 0,
                'nb_total_medias' => 0,
                'nb_total_photos' => 0
            ];
        }
    }

    /**
     * Vérifie si un fichier média existe physiquement
     */
    public function checkMediaExists($cheminFichier)
    {
        return file_exists($cheminFichier);
    }

    /**
     * Récupère les types de médias disponibles
     */
    public function getMediaTypes($clientId = null)
    {
        try {
            $query = "
                SELECT DISTINCT
                    m.type_mime,
                    COUNT(*) as nb_fichiers
                FROM medias m
                INNER JOIN rapports r ON m.rapport_id = r.id
            ";

            $params = [];
            if ($clientId) {
                $query .= " WHERE r.client_id = ?";
                $params[] = $clientId;
            }

            $query .= " GROUP BY m.type_mime ORDER BY nb_fichiers DESC";

            $stmt = $this->pdo->prepare($query);
            $stmt->execute($params);
            
            return $stmt->fetchAll(PDO::FETCH_ASSOC);

        } catch (PDOException $e) {
            error_log("Erreur lors de la récupération des types de médias: " . $e->getMessage());
            return [];
        }
    }

    public function getClientDossiers($clientId)
    {
        $clientIds = $this->normaliseClientIds($clientId);
        if (empty($clientIds)) {
            return [];
        }

        $dossiers = [];
        foreach ($clientIds as $id) {
            foreach ($this->dossierService->getDossiersForClient($id) as $dossier) {
                $dossierId = (int) ($dossier['id'] ?? 0);
                if ($dossierId <= 0) {
                    continue;
                }

                $dossier['client_id'] = $id;
                $dossiers[$dossierId] = $dossier;
            }
        }

        if (empty($dossiers)) {
            return [];
        }

        $dossiers = array_values($dossiers);
        usort($dossiers, static function (array $a, array $b): int {
            $dateA = $a['created_at'] ?? '';
            $dateB = $b['created_at'] ?? '';
            if ($dateA === $dateB) {
                return ($a['id'] ?? 0) <=> ($b['id'] ?? 0);
            }

            return strcmp($dateB, $dateA);
        });

        return $dossiers;
    }

    public function createClientDossier($clientId, $rapportId, $titre, $description = null, $couleur = null, $icone = null)
    {
        return $this->dossierService->createDossier((int) $clientId, $rapportId !== null ? (int) $rapportId : null, $titre, $description, $couleur, $icone);
    }

    public function updateClientDossier($dossierId, array $data)
    {
        return $this->dossierService->updateDossier((int) $dossierId, $data);
    }

    public function deleteClientDossier($dossierId)
    {
        $result = $this->dossierService->deleteDossier((int) $dossierId);

        if (is_array($result)) {
            return $result;
        }

        return [
            'deleted' => (bool) $result,
            'media_ids' => [],
            'media_files' => [],
            'rapport_ids' => [],
        ];
    }

    public function syncClientDossierItems($dossierId, array $mediaIds)
    {
        return $this->dossierService->syncDossierItems((int) $dossierId, $mediaIds);
    }

    public function ensureDossierOwnership($dossierId, $clientId)
    {
        $this->dossierService->assertDossierClient((int) $dossierId, (int) $clientId);
    }

    public function getAssignmentsIndexByItem($clientId)
    {
        return $this->dossierService->getAssignmentsIndexByItem((int) $clientId);
    }

    public function getDossierAssignments($dossierId)
    {
        return $this->dossierService->getDossierAssignments((int) $dossierId);
    }

    public function syncItemDossiers($type, $itemId, $clientId, array $dossierIds, array $dossierClientMap = [], array $allowedClientIds = [], ?int $targetOwnerId = null)
    {
        return $this->dossierService->syncItemDossiers($type, (int) $itemId, (int) $clientId, $dossierIds, $dossierClientMap, $allowedClientIds, $targetOwnerId);
    }

    public function assignMultipleMediaToDossier($dossierId, $clientId, array $mediaIds, ?int $dossierOwnerId = null, array $allowedClientIds = [])
    {
        return $this->dossierService->assignMultipleMediaToDossier((int) $dossierId, (int) $clientId, $mediaIds, $dossierOwnerId, $allowedClientIds);
    }

    public function getMediaAssignmentsForClient($clientId, array $mediaIds)
    {
        return $this->dossierService->getMediaAssignmentsForClient((int) $clientId, $mediaIds);
    }

    public function getMediaAssignmentsForClients(array $clientIds, array $mediaIds): array
    {
        $clientIds = $this->normaliseClientIds($clientIds);
        $mediaIds = array_values(array_unique(array_map('intval', $mediaIds)));

        if (empty($clientIds) || empty($mediaIds)) {
            return [];
        }

        $assignments = [];

        foreach ($clientIds as $clientId) {
            $current = $this->dossierService->getMediaAssignmentsForClient((int) $clientId, $mediaIds);
            foreach ($current as $mediaId => $dossiers) {
                if (!isset($assignments[$mediaId])) {
                    $assignments[$mediaId] = [];
                }
                $assignments[$mediaId] = array_values(array_unique(array_merge($assignments[$mediaId], $dossiers)));
            }
        }

        return $assignments;
    }

    private function normaliseClientIds($clientIds): array
    {
        if (!is_array($clientIds)) {
            $clientIds = [$clientIds];
        }

        $clientIds = array_map('intval', $clientIds);
        $clientIds = array_filter($clientIds, static fn (int $id): bool => $id > 0);
        $clientIds = array_values(array_unique($clientIds));
        sort($clientIds);

        return $clientIds;
    }

    private function getAssignmentsIndexForClients(array $clientIds): array
    {
        if (empty($clientIds)) {
            return ['media' => []];
        }

        $assignments = ['media' => []];

        foreach ($clientIds as $clientId) {
            $current = $this->dossierService->getAssignmentsIndexByItem($clientId);
            $mediaAssignments = $current['media'] ?? [];

            foreach ($mediaAssignments as $mediaId => $dossiers) {
                if (!isset($assignments['media'][$mediaId])) {
                    $assignments['media'][$mediaId] = [];
                }

                foreach ($dossiers as $dossier) {
                    $dossierId = (int) ($dossier['id'] ?? 0);
                    if ($dossierId <= 0) {
                        continue;
                    }

                    $dossierWithClient = $dossier;
                    $dossierWithClient['client_id'] = $clientId;
                    $assignments['media'][$mediaId][$dossierId] = $dossierWithClient;
                }
            }
        }

        foreach ($assignments['media'] as &$mediaAssignments) {
            $mediaAssignments = array_values($mediaAssignments);
        }
        unset($mediaAssignments);

        return $assignments;
    }

    /**
     * Recherche dans les galeries
     */
    public function searchInGalleries($searchTerm, $clientId = null)
    {
        try {
            $query = "
                SELECT DISTINCT 
                    c.id as client_id,
                    c.nom as client_nom,
                    r.id as rapport_id,
                    r.code_projet,
                    r.created_at as rapport_date,
                    'media' as type_resultat,
                    m.id as media_id,
                    m.nom_original as nom_fichier,
                    m.description,
                    m.chemin_fichier
                FROM clients1 c
                INNER JOIN rapports r ON c.id = r.client_id
                INNER JOIN medias m ON r.id = m.rapport_id
                WHERE (
                    m.nom_original LIKE ? OR 
                    m.description LIKE ? OR 
                    r.code_projet LIKE ? OR
                    c.nom LIKE ?
                )
            ";

            $params = ["%$searchTerm%", "%$searchTerm%", "%$searchTerm%", "%$searchTerm%"];

            if ($clientId) {
                $query .= " AND c.id = ?";
                $params[] = $clientId;
            }

            $query .= "
                UNION ALL
                
                SELECT DISTINCT 
                    c.id as client_id,
                    c.nom as client_nom,
                    r.id as rapport_id,
                    r.code_projet,
                    r.created_at as rapport_date,
                    'photo' as type_resultat,
                    p.id as media_id,
                    o.designation_ouvrage as nom_fichier,
                    p.description,
                    p.chemin_fichier
                FROM clients1 c
                INNER JOIN rapports r ON c.id = r.client_id
                INNER JOIN ouvrages o ON r.id = o.rapport_id
                INNER JOIN photos p ON o.id = p.ouvrage_id
                WHERE (
                    o.designation_ouvrage LIKE ? OR 
                    o.type_ouvrage LIKE ? OR 
                    p.description LIKE ? OR 
                    r.code_projet LIKE ? OR
                    c.nom LIKE ?
                )
            ";

            $searchParams = ["%$searchTerm%", "%$searchTerm%", "%$searchTerm%", "%$searchTerm%", "%$searchTerm%"];
            $params = array_merge($params, $searchParams);

            if ($clientId) {
                $query .= " AND c.id = ?";
                $params[] = $clientId;
            }

            $query .= " ORDER BY rapport_date DESC";

            $stmt = $this->pdo->prepare($query);
            $stmt->execute($params);
            
            return $stmt->fetchAll(PDO::FETCH_ASSOC);

        } catch (PDOException $e) {
            error_log("Erreur lors de la recherche dans les galeries: " . $e->getMessage());
            return [];
        }
    }
}