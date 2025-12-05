<?php
// Inclure la configuration et la connexion à la base de données
include_once('../config/config.php');

// Définir l'en-tête pour indiquer une réponse JSON
header('Content-Type: application/json');

// Désactiver l'affichage des erreurs - renvoyer des erreurs au format JSON à la place
ini_set('display_errors', 0);
error_reporting(E_ALL);

// Gérer les erreurs pour les renvoyer au format JSON
function handleError($errno, $errstr, $errfile, $errline)
{
    echo json_encode([
        'success' => false,
        'message' => "Erreur PHP: $errstr dans $errfile à la ligne $errline",
        'error_type' => $errno
    ]);
    exit;
}
set_error_handler("handleError", E_ALL);

// Fonction pour enregistrer ou mettre à jour les acteurs
function enregistrerActeurs($pdo, $rapportId, $acteursDonnees)
{
    // Log pour le débogage
    error_log("Tentative d'enregistrement de " . count($acteursDonnees) . " acteurs pour le rapport ID: " . $rapportId);

    if (empty($acteursDonnees)) {
        error_log("Aucun acteur à enregistrer.");
        return;
    }

    try {
        // Suppression des anciennes associations (pour éviter les doublons)
        $stmtDeleteAssociations = $pdo->prepare("DELETE FROM rp_rapport_acteurs WHERE rapport_id = :rapport_id");
        $stmtDeleteAssociations->execute([':rapport_id' => $rapportId]);
        error_log("Anciennes associations d'acteurs supprimées");

        foreach ($acteursDonnees as $index => $nom) {
            if (empty($nom)) {
                continue; // Ignorer les acteurs sans nom
            }

            error_log("Traitement de l'acteur: " . $nom);

            // Vérifier si l'acteur existe déjà (uniquement par nom)
            $stmtCheckActeur = $pdo->prepare("SELECT id FROM rp_acteurs WHERE nom = :nom");
            $stmtCheckActeur->execute([':nom' => $nom]);
            $existingActeur = $stmtCheckActeur->fetch();
            $acteurId = null;

            if ($existingActeur) {
                // L'acteur existe déjà
                $acteurId = $existingActeur['id'];
                error_log("Acteur existant trouvé avec ID: " . $acteurId);
            } else {
                // L'acteur n'existe pas, on l'insère
                error_log("Création d'un nouvel acteur: " . $nom);
                $stmtInsertActeur = $pdo->prepare("
                    INSERT INTO rp_acteurs (nom, prenom, created_at, updated_at)
                    VALUES (:nom, '', NOW(), NOW())
                ");

                $stmtInsertActeur->execute([':nom' => $nom]);
                $acteurId = $pdo->lastInsertId();
                error_log("Nouvel acteur créé avec ID: " . $acteurId);
            }

            if ($acteurId) {
                // Lier l'acteur au rapport
                $role = ($index === 0) ? 'Principal' : 'Secondaire';
                $stmtRapportActeur = $pdo->prepare("
                    INSERT INTO rp_rapport_acteurs (rapport_id, acteur_id, role)
                    VALUES (:rapport_id, :acteur_id, :role)
                ");

                $stmtRapportActeur->execute([
                    ':rapport_id' => $rapportId,
                    ':acteur_id' => $acteurId,
                    ':role' => $role
                ]);

                error_log("Relation rapport-acteur créée: rapport_id=$rapportId, acteur_id=$acteurId, role=$role");
            }
        }
    } catch (PDOException $e) {
        error_log("Erreur SQL lors de l'enregistrement des acteurs: " . $e->getMessage());
        throw $e;
    }
}

try {
    // Récupérer les données envoyées en JSON
    $json = file_get_contents('php://input');
    if (!$json) {
        throw new Exception("Aucune donnée reçue");
    }

    $data = json_decode($json, true);

    // Vérifier si les données sont valides
    if (!$data || !isset($data['rapport_id']) || !isset($data['client']) || !isset($data['ouvrages'])) {
        throw new Exception("Données manquantes ou invalides");
    }

    // Démarrer une transaction
    $pdo->beginTransaction();

    // Mettre à jour les informations du client
    $client = $data['client'];
    $updateClient = "
        UPDATE clients1 
        SET 
            nom = :nom,
            telephone = :telephone,
            email = :email,
            localisation = :localisation,
            en_chantier = :en_chantier,
            habitation = :habitation,
            updated_at = NOW()
        WHERE id = :client_id
    ";

    $stmtUpdateClient = $pdo->prepare($updateClient);
    $stmtUpdateClient->execute([
        ':nom' => $client['nom_client'],
        ':telephone' => $client['telephone'],
        ':email' => $client['email'],
        ':localisation' => $client['localisation'],
        ':en_chantier' => $client['en_chantier'],
        ':habitation' => $client['habitation'],
        ':client_id' => $client['id']
    ]);

    // Gestion des acteurs - récupérer les noms des acteurs
    $acteurs = [];
    if (isset($client['acteurs']) && is_array($client['acteurs'])) {
        $acteurs = $client['acteurs'];
    }

    // Si le tableau d'acteurs est vide mais qu'il y a un nom d'acteur, l'utiliser
    if (empty($acteurs) && isset($client['nom_acteur']) && !empty($client['nom_acteur'])) {
        $acteurs[] = $client['nom_acteur'];
    }

    // Traiter et enregistrer les acteurs
    if (!empty($acteurs)) {
        enregistrerActeurs($pdo, $data['rapport_id'], $acteurs);
    }

    // Gérer les ouvrages
    foreach ($data['ouvrages'] as $ouvrage) {
        // Vérifier si l'ID existe et n'est pas vide (0, null, ou chaîne vide)
        if (isset($ouvrage['id']) && !empty($ouvrage['id']) && $ouvrage['id'] > 0) {
            // Mettre à jour l'ouvrage existant
            $updateOuvrage = "
                UPDATE ouvrages 
                SET 
                    type_ouvrage = :type_ouvrage,
                    designation_ouvrage = :designation_ouvrage,
                    nombre = :nombre,
                    longueur = :longueur,
                    largeur = :largeur,
                    hauteur = :hauteur,
                    observation = :observation,
                    updated_at = NOW()
                WHERE id = :ouvrage_id
            ";

            $stmtUpdateOuvrage = $pdo->prepare($updateOuvrage);
            $stmtUpdateOuvrage->execute([
                ':type_ouvrage' => $ouvrage['type_ouvrage'],
                ':designation_ouvrage' => $ouvrage['designation_ouvrage'],
                ':nombre' => $ouvrage['nombre'],
                ':longueur' => $ouvrage['longueur'],
                ':largeur' => $ouvrage['largeur'],
                ':hauteur' => $ouvrage['hauteur'],
                ':observation' => $ouvrage['observation'],
                ':ouvrage_id' => $ouvrage['id']
            ]);
        } else {
            // Créer un nouvel ouvrage
            $insertOuvrage = "
                INSERT INTO ouvrages (
                    rapport_id, 
                    type_ouvrage, 
                    designation_ouvrage, 
                    nombre, 
                    longueur, 
                    largeur, 
                    hauteur, 
                    observation, 
                    created_at, 
                    updated_at
                ) VALUES (
                    :rapport_id,
                    :type_ouvrage,
                    :designation_ouvrage,
                    :nombre,
                    :longueur,
                    :largeur,
                    :hauteur,
                    :observation,
                    NOW(),
                    NOW()
                )
            ";

            $stmtInsertOuvrage = $pdo->prepare($insertOuvrage);
            $stmtInsertOuvrage->execute([
                ':rapport_id' => $data['rapport_id'],
                ':type_ouvrage' => $ouvrage['type_ouvrage'],
                ':designation_ouvrage' => $ouvrage['designation_ouvrage'],
                ':nombre' => $ouvrage['nombre'] ?: '0',
                ':longueur' => $ouvrage['longueur'] ?: '0',
                ':largeur' => $ouvrage['largeur'] ?: '0',
                ':hauteur' => $ouvrage['hauteur'] ?: '0',
                ':observation' => $ouvrage['observation'] ?: ''
            ]);
        }
    }

    // Mettre à jour la date de modification du rapport
    $updateRapport = "UPDATE rapports SET updated_at = NOW() WHERE id = :rapport_id";
    $stmtUpdateRapport = $pdo->prepare($updateRapport);
    $stmtUpdateRapport->execute([':rapport_id' => $data['rapport_id']]);

    // Valider la transaction
    $pdo->commit();

    echo json_encode([
        'success' => true,
        'message' => 'Rapport mis à jour avec succès'
    ]);

} catch (Exception $e) {
    // Annuler la transaction en cas d'erreur
    if (isset($pdo) && $pdo->inTransaction()) {
        $pdo->rollBack();
    }

    echo json_encode([
        'success' => false,
        'message' => 'Erreur lors de la mise à jour du rapport: ' . $e->getMessage()
    ]);
}
?>