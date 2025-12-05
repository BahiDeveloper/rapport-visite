<?php

/**
 * Script de consolidation des clients dupliqués.
 *
 * Utilisation:
 *   php scripts/cleanup_duplicate_clients.php --dry-run   # simulation sans modification
 *   php scripts/cleanup_duplicate_clients.php              # applique les fusions
 */

declare(strict_types=1);

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../classes/ClientIdentityHelper.php';

$options = $argv ?? [];
$dryRun = in_array('--dry-run', $options, true);

$pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

$stmt = $pdo->query('SELECT id, nom, telephone, email, localisation, en_chantier, habitation, created_at, updated_at FROM clients1 ORDER BY id ASC');
$clients = $stmt->fetchAll(PDO::FETCH_ASSOC);

$groups = [];
foreach ($clients as $client) {
    $key = ClientIdentityHelper::buildIdentityKey((string) ($client['nom'] ?? ''), (string) ($client['telephone'] ?? ''));
    if ($key === '|') {
        $key = 'id:' . $client['id'];
    }

    $groups[$key]['entries'][] = $client;
}

$totalMerged = 0;
foreach ($groups as $groupKey => $groupData) {
    $entries = $groupData['entries'] ?? [];
    if (count($entries) < 2) {
        continue;
    }

    usort($entries, static function (array $a, array $b): int {
        $dateA = $a['updated_at'] ?? $a['created_at'] ?? '';
        $dateB = $b['updated_at'] ?? $b['created_at'] ?? '';
        if ($dateA === $dateB) {
            return (int) $a['id'] <=> (int) $b['id'];
        }

        return $dateA < $dateB ? 1 : -1;
    });

    $primary = array_shift($entries);
    $primaryId = (int) $primary['id'];
    $mergedData = $primary;
    $mergedData['nom'] = ClientIdentityHelper::sanitiseNameForStorage((string) ($mergedData['nom'] ?? ''));
    $mergedData['telephone'] = ClientIdentityHelper::sanitiseTelephoneForStorage((string) ($mergedData['telephone'] ?? ''));
    $mergedData['localisation'] = ClientIdentityHelper::sanitiseNameForStorage((string) ($mergedData['localisation'] ?? ''));

    foreach ($entries as $duplicate) {
        $duplicateNom = ClientIdentityHelper::sanitiseNameForStorage((string) ($duplicate['nom'] ?? ''));
        $duplicateTelephone = ClientIdentityHelper::sanitiseTelephoneForStorage((string) ($duplicate['telephone'] ?? ''));
        $duplicateLocalisation = ClientIdentityHelper::sanitiseNameForStorage((string) ($duplicate['localisation'] ?? ''));

        $mergedData['email'] = choose_longer($mergedData['email'] ?? null, $duplicate['email'] ?? null);
        $mergedData['localisation'] = choose_longer($mergedData['localisation'], $duplicateLocalisation);
        $mergedData['telephone'] = choose_best_phone($mergedData['telephone'], $duplicateTelephone);
        $mergedData['nom'] = choose_longer($mergedData['nom'], $duplicateNom);
        $mergedData['en_chantier'] = ($mergedData['en_chantier'] ?? 0) || ($duplicate['en_chantier'] ?? 0) ? 1 : 0;
        $mergedData['habitation'] = ($mergedData['habitation'] ?? 0) || ($duplicate['habitation'] ?? 0) ? 1 : 0;
    }

    echo "Groupe $groupKey -> fusion dans l'ID $primaryId\n";
    foreach ($entries as $duplicate) {
        echo "  - doublon: #{$duplicate['id']} ({$duplicate['nom']})\n";
    }

    if ($dryRun) {
        continue;
    }

    $pdo->beginTransaction();
    try {
        $updateStmt = $pdo->prepare('UPDATE clients1 SET nom = :nom, telephone = :telephone, email = :email, localisation = :localisation, en_chantier = :en_chantier, habitation = :habitation, updated_at = NOW() WHERE id = :id');
        $updateStmt->execute([
            ':nom' => ClientIdentityHelper::sanitiseNameForStorage((string) ($mergedData['nom'] ?? '')),
            ':telephone' => ClientIdentityHelper::sanitiseTelephoneForStorage((string) ($mergedData['telephone'] ?? '')),
            ':email' => !empty($mergedData['email']) ? trim((string) $mergedData['email']) : null,
            ':localisation' => ClientIdentityHelper::sanitiseNameForStorage((string) ($mergedData['localisation'] ?? '')),
            ':en_chantier' => (int) ($mergedData['en_chantier'] ?? 0),
            ':habitation' => (int) ($mergedData['habitation'] ?? 0),
            ':id' => $primaryId,
        ]);

        $assignRapportStmt = $pdo->prepare('UPDATE rapports SET client_id = :primary WHERE client_id = :duplicate');
        $deleteStmt = $pdo->prepare('DELETE FROM clients1 WHERE id = :id');

        foreach ($entries as $duplicate) {
            $duplicateId = (int) $duplicate['id'];
            $assignRapportStmt->execute([
                ':primary' => $primaryId,
                ':duplicate' => $duplicateId,
            ]);
            $deleteStmt->execute([':id' => $duplicateId]);
        }

        $pdo->commit();
        ++$totalMerged;
    } catch (Throwable $e) {
        $pdo->rollBack();
        fwrite(STDERR, "Erreur lors de la fusion du groupe $groupKey : {$e->getMessage()}\n");
    }
}

if ($dryRun) {
    echo "Mode simulation : aucune modification n'a été appliquée.\n";
} else {
    echo "Fusion terminée : $totalMerged groupe(s) consolidé(s).\n";
}

function choose_longer($current, $candidate)
{
    $lengthFn = function_exists('mb_strlen') ? 'mb_strlen' : 'strlen';
    $currentLength = $current !== null ? $lengthFn(trim((string) $current)) : 0;
    $candidateLength = $candidate !== null ? $lengthFn(trim((string) $candidate)) : 0;

    return $candidateLength > $currentLength ? $candidate : $current;
}

function choose_best_phone(?string $current, ?string $candidate): string
{
    $sanitisedCurrent = ClientIdentityHelper::sanitiseTelephoneForStorage((string) ($current ?? ''));
    $sanitisedCandidate = ClientIdentityHelper::sanitiseTelephoneForStorage((string) ($candidate ?? ''));

    if ($sanitisedCandidate === '') {
        return $sanitisedCurrent;
    }

    if ($sanitisedCurrent === '') {
        return $sanitisedCandidate;
    }

    return strlen($sanitisedCandidate) > strlen($sanitisedCurrent) ? $sanitisedCandidate : $sanitisedCurrent;
}
