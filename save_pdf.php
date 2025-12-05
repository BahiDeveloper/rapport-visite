<?php

/**
 * save_pdf.php - Version optimisée avec nouveau système de code projet
 * 
 * Gère l'enregistrement du PDF et des données associées en base de données.
 * Nouvelle gestion du code projet:
 * Format: P[numéro]-MM-YY-V[version]/[taille]
 * Exemple: P027-03-25-V0/M
 */

// Tableau pour stocker les messages de débogage
$debug_messages = [];

// Fonction pour ajouter un message de débogage
function debug_log($message)
{
    global $debug_messages;
    $debug_messages[] = $message;
}

// Configuration et optimisation des ressources
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
ini_set('memory_limit', '512M'); // Augmentation de la mémoire allouée
ini_set('max_execution_time', 300); // 5 minutes
error_reporting(E_ALL);


/**
 * Fonction pour générer un nouveau code projet
 * Format: P[numéro]-MM-YY-V[version]/[taille]
 * @param PDO $pdo Instance PDO de connexion
 * @param string $nomClient Nom du client
 * @param string $taille Taille du projet (G: grand, P: petit, M: moyen par défaut)
 * @return array Informations sur le code projet généré
 */
function genererCodeProjet($pdo, $nomClient, $taille = 'M')
{
    // Valider la taille du projet
    if (!in_array($taille, ['G', 'P', 'M'])) {
        $taille = 'M'; // Par défaut: Moyen
    }

    // Récupérer la date actuelle
    $mois = date('m');
    $annee = date('y');

    debug_log("Début de génération de code projet", [
        'Client' => $nomClient,
        'Taille' => $taille,
        'Mois' => $mois,
        'Année' => $annee
    ]);

    // Vérifier si ce client existe
    $stmtClient = $pdo->prepare("
        SELECT id FROM clients1 
        WHERE LOWER(nom) = LOWER(:nom)
        LIMIT 1
    ");
    $stmtClient->execute([':nom' => $nomClient]);
    $clientExiste = $stmtClient->fetch(PDO::FETCH_ASSOC);

    $version = 0;
    $numeroProjet = null;

    if ($clientExiste) {
        debug_log("Client existant trouvé", ['ID' => $clientExiste['id']]);

        // Rechercher le dernier rapport pour ce client avec la version la plus élevée
        $stmtRapport = $pdo->prepare("
            SELECT code_projet, version_visite, id
            FROM rapports 
            WHERE client_id = :client_id 
            ORDER BY CAST(version_visite AS UNSIGNED) DESC, created_at DESC
            LIMIT 1
        ");
        $stmtRapport->execute([':client_id' => $clientExiste['id']]);
        $dernierRapport = $stmtRapport->fetch(PDO::FETCH_ASSOC);

        if ($dernierRapport) {
            // Extraire et incrémenter la version
            $versionActuelle = isset($dernierRapport['version_visite'])
                ? intval($dernierRapport['version_visite'])
                : 0;

            $version = $versionActuelle + 1;

            debug_log("Version calculée pour le client", [
                'Version actuelle' => $versionActuelle,
                'Nouvelle version' => $version
            ]);

            // Extraire le numéro de projet si possible
            if (preg_match('/P(\d+)\-/', $dernierRapport['code_projet'], $matches)) {
                $numeroProjet = $matches[1];
                debug_log("Numéro de projet extrait", ['Numéro' => $numeroProjet]);
            }
        } else {
            debug_log("Aucun rapport précédent trouvé pour ce client");
        }
    } else {
        debug_log("Nouveau client, version initialisée à 0");
    }

    // Si pas de numéro de projet, en générer un nouveau
    if ($numeroProjet === null) {
        // Trouver le dernier numéro séquentiel utilisé globalement
        $stmtDernierNumero = $pdo->prepare("
SELECT MAX(CAST(SUBSTRING_INDEX(SUBSTRING_INDEX(code_projet, '-', 1), 'P', -1) AS UNSIGNED)) as max_numero
FROM rapports
WHERE code_projet LIKE 'P%'
");
        $stmtDernierNumero->execute();
        $dernierNumero = $stmtDernierNumero->fetch(PDO::FETCH_ASSOC);

        if ($dernierNumero['max_numero']) {
            $numeroProjet = $dernierNumero['max_numero'] + 1;
            debug_log("Nouveau numéro de projet généré à partir du dernier rapport", ['Numéro' => $numeroProjet]);
        } else {
            $numeroProjet = 1; // Premier projet
            debug_log("Premier projet, numéro initialisé à 1");
        }
    }

    // Formater le numéro avec des zéros devant (format: 027)
    $numeroProjetFormatte = str_pad($numeroProjet, 3, '0', STR_PAD_LEFT);

    // Générer le code projet final 
    // Format: P[numéro]-MM-YY-V[version]-[taille]
    $codeProjet = "P{$numeroProjetFormatte}-{$mois}-{$annee}-V{$version}-{$taille}";


    $result = [
        'code_projet' => $codeProjet,
        'numero' => $numeroProjet,
        'mois' => $mois,
        'annee' => $annee,
        'version' => $version,
        'taille' => $taille,
        'client_existe' => $clientExiste ? true : false,
        'client_id' => $clientExiste ? $clientExiste['id'] : null
    ];

    return $result;
}


// Fonction de nettoyage des paramètres
function cleanParams($params)
{
    return array_filter(array_map(function ($value) {
        if (is_bool($value)) {
            return $value ? 1 : 0;
        }
        return ($value === null || $value === '') ? null : trim($value);
    }, $params));
}

// Fonction de débogage
function debugLog($message, $data = null)
{
    $logMessage = date('[Y-m-d H:i:s] ') . $message;
    if ($data !== null) {
        $logMessage .= " - " . print_r($data, true);
    }
    error_log($logMessage, 3, "debug_save_pdf.log");
}

// Fonction de validation des données
function validateClientData($data)
{
    $errors = [];

    if (empty($data['nom_client'])) {
        $errors[] = "Le nom du client est obligatoire";
    }

    if (empty($data['telephone_client']) || !preg_match('/^[0-9]{10}$/', $data['telephone_client'] ?? '')) {
        $errors[] = "Numéro de téléphone invalide";
    }

    if (!empty($data['email_client']) && !filter_var($data['email_client'], FILTER_VALIDATE_EMAIL)) {
        $errors[] = "Format d'email invalide";
    }

    return $errors;
}

// Fonction pour créer ou mettre à jour un client
function createOrUpdateClient($pdo, $clientData, $selectedClientId = null)
{
    debug_log("Création ou mise à jour du client");

    // Si un ID client est fourni, vérifier s'il existe
    if ($selectedClientId) {
        $stmtCheckClient = $pdo->prepare("SELECT id FROM clients1 WHERE id = :client_id");
        $stmtCheckClient->execute([':client_id' => $selectedClientId]);
        $existingClient = $stmtCheckClient->fetch(PDO::FETCH_ASSOC);

        if ($existingClient) {
            debug_log("Client existant trouvé avec ID: $selectedClientId");

            // Mettre à jour le client
            $stmtUpdateClient = $pdo->prepare("
                UPDATE clients1 
                SET nom = :nom,
                    telephone = :telephone,
                    email = :email,
                    localisation = :localisation,
                    en_chantier = :en_chantier,
                    habitation = :habitation,
                    updated_at = NOW()
                WHERE id = :client_id
            ");

            $params = [
                ':nom' => $clientData['nom'],
                ':telephone' => $clientData['telephone'],
                ':email' => $clientData['email'],
                ':localisation' => $clientData['localisation'],
                ':en_chantier' => $clientData['en_chantier'] ? 1 : 0,
                ':habitation' => $clientData['habitation'] ? 1 : 0,
                ':client_id' => $selectedClientId
            ];

            $stmtUpdateClient->execute($params);
            debug_log("Client mis à jour avec succès");

            return $selectedClientId;
        }
    }

    // Vérifier si un client similaire existe déjà
    $stmtCheckExisting = $pdo->prepare("
        SELECT id FROM clients1 
        WHERE LOWER(nom) = LOWER(:nom) 
        AND telephone = :telephone
        LIMIT 1
    ");

    $stmtCheckExisting->execute([
        ':nom' => $clientData['nom'],
        ':telephone' => $clientData['telephone']
    ]);

    $existingClient = $stmtCheckExisting->fetch(PDO::FETCH_ASSOC);

    if ($existingClient) {
        debug_log("Client similaire trouvé avec ID: " . $existingClient['id']);

        // Mettre à jour le client existant
        $stmtUpdateClient = $pdo->prepare("
            UPDATE clients1 
            SET email = COALESCE(:email, email),
                localisation = COALESCE(:localisation, localisation),
                en_chantier = :en_chantier,
                habitation = :habitation,
                updated_at = NOW()
            WHERE id = :client_id
        ");

        $stmtUpdateClient->execute([
            ':email' => $clientData['email'] ?: null,
            ':localisation' => $clientData['localisation'],
            ':en_chantier' => $clientData['en_chantier'] ? 1 : 0,
            ':habitation' => $clientData['habitation'] ? 1 : 0,
            ':client_id' => $existingClient['id']
        ]);

        debug_log("Client existant mis à jour");
        return $existingClient['id'];
    }

    // Créer un nouveau client
    debug_log("Création d'un nouveau client");
    $stmtCreateClient = $pdo->prepare("
        INSERT INTO clients1 (
            nom, 
            telephone, 
            email, 
            localisation, 
            en_chantier, 
            habitation, 
            created_at, 
            updated_at
        )
        VALUES (
            :nom, 
            :telephone, 
            :email, 
            :localisation, 
            :en_chantier, 
            :habitation, 
            NOW(), 
            NOW()
        )
    ");

    $stmtCreateClient->execute([
        ':nom' => $clientData['nom'],
        ':telephone' => $clientData['telephone'],
        ':email' => $clientData['email'] ?: null,
        ':localisation' => $clientData['localisation'],
        ':en_chantier' => $clientData['en_chantier'] ? 1 : 0,
        ':habitation' => $clientData['habitation'] ? 1 : 0
    ]);

    $newClientId = $pdo->lastInsertId();
    debug_log("Nouveau client créé avec ID: $newClientId");

    return $newClientId;
}

// Fonction pour valider les données entrantes
function validateInput($data)
{
    $errors = [];

    // En mode mise à jour, on n'a pas besoin de toutes les validations
    if (isset($data['init_only']) && $data['init_only'] === 'false' && isset($data['client_id']) && isset($data['code_projet'])) {
        return $errors; // Pas de validation nécessaire pour la mise à jour
    }

    // Valider les champs requis
    if (empty($data['nom_client'])) {
        $errors[] = "Le nom du client est requis";
    }

    if (empty($data['telephone_client'])) {
        $errors[] = "Le numéro de téléphone est requis";
    }

    if (empty($data['localisation_client'])) {
        $errors[] = "La localisation est requise";
    }

    // Vérifier la présence d'au moins un ouvrage
    $ouvrageFound = false;
    foreach ($data as $key => $value) {
        if (strpos($key, 'type_ouvrage_') === 0 && !empty($value)) {
            $ouvrageFound = true;
            break;
        }
    }

    if (!$ouvrageFound && !isset($data['init_only'])) {
        $errors[] = "Au moins un ouvrage est requis";
    }

    return $errors;
}

// Fonction pour nettoyer et sécuriser les données entrantes
function sanitizeInput($data)
{
    $sanitized = [];

    foreach ($data as $key => $value) {
        if (is_string($value)) {
            // Nettoyer la chaîne de caractères
            $sanitized[$key] = htmlspecialchars(trim($value), ENT_QUOTES, 'UTF-8');
        } else {
            $sanitized[$key] = $value;
        }
    }

    return $sanitized;
}

// Fonction pour optimiser une image (redimensionner et compresser)
function optimizeImage($imageData, $maxWidth = 1200, $maxHeight = 1200, $quality = 80)
{
    // Extraction de l'image depuis la data URL
    if (preg_match('/^data:image\/(\w+);base64,/', $imageData, $matches)) {
        $imageType = $matches[1];
        $imageData = substr($imageData, strpos($imageData, ',') + 1);
        $imageData = base64_decode($imageData);

        if ($imageData === false) {
            throw new Exception("Échec du décodage de l'image");
        }
    } else {
        throw new Exception("Format d'image non reconnu");
    }

    // Création d'une image à partir des données
    $image = imagecreatefromstring($imageData);
    if (!$image) {
        throw new Exception("Impossible de créer l'image");
    }

    // Récupération des dimensions originales
    $width = imagesx($image);
    $height = imagesy($image);

    // Calcul des nouvelles dimensions en conservant le ratio
    if ($width > $maxWidth || $height > $maxHeight) {
        $ratio = min($maxWidth / $width, $maxHeight / $height);
        $newWidth = floor($width * $ratio);
        $newHeight = floor($height * $ratio);

        // Création d'une nouvelle image redimensionnée
        $newImage = imagecreatetruecolor($newWidth, $newHeight);

        // Préserver la transparence si nécessaire
        if ($imageType === 'png' || $imageType === 'gif') {
            imagecolortransparent($newImage, imagecolorallocate($newImage, 0, 0, 0));
            imagealphablending($newImage, false);
            imagesavealpha($newImage, true);
        } else {
            // Fond blanc pour les JPEG
            $white = imagecolorallocate($newImage, 255, 255, 255);
            imagefilledrectangle($newImage, 0, 0, $newWidth, $newHeight, $white);
        }

        // Redimensionnement avec interpolation de haute qualité
        imagecopyresampled($newImage, $image, 0, 0, 0, 0, $newWidth, $newHeight, $width, $height);

        // Libérer la mémoire de l'image originale
        imagedestroy($image);
        $image = $newImage;
    }

    // Début de la capture de la sortie
    ob_start();

    // Enregistrer l'image au format approprié
    if ($imageType === 'jpeg' || $imageType === 'jpg') {
        imagejpeg($image, null, $quality);
    } elseif ($imageType === 'png') {
        // Compression PNG (0-9)
        $pngQuality = floor((100 - $quality) / 11.11);
        imagepng($image, null, $pngQuality);
    } elseif ($imageType === 'gif') {
        imagegif($image);
    } else {
        ob_end_clean();
        imagedestroy($image);
        throw new Exception("Type d'image non pris en charge");
    }

    // Récupération des données de l'image
    $imageData = ob_get_clean();

    // Libération de la mémoire
    imagedestroy($image);

    return $imageData;
}

// Fonction pour enregistrer les acteurs (déplacée en dehors pour être accessible partout)
function enregistrerActeurs($pdo, $rapportId, $acteursDonnees)
{
    debug_log("Tentative d'enregistrement de " . count($acteursDonnees) . " acteurs pour le rapport ID: " . $rapportId);

    if (empty($acteursDonnees)) {
        debug_log("Aucun acteur à enregistrer.");
        return;
    }

    try {
        // Suppression des anciennes associations
        $stmtDeleteAssociations = $pdo->prepare("DELETE FROM rp_rapport_acteurs WHERE rapport_id = :rapport_id");
        $stmtDeleteAssociations->execute([':rapport_id' => $rapportId]);
        debug_log("Anciennes associations d'acteurs supprimées");

        foreach ($acteursDonnees as $index => $acteur) {
            $nom = $acteur['nom'];
            if (empty($nom))
                continue; // Ignorer les acteurs sans nom

            debug_log("Traitement de l'acteur: " . $nom);

            // Vérifier si l'acteur existe déjà (uniquement par nom)
            $stmtCheckActeur = $pdo->prepare("SELECT id FROM rp_acteurs WHERE nom = :nom");
            $stmtCheckActeur->execute([':nom' => $nom]);
            $existingActeur = $stmtCheckActeur->fetch();
            $acteurId = null;

            if ($existingActeur) {
                // L'acteur existe déjà
                $acteurId = $existingActeur['id'];
                debug_log("Acteur existant trouvé avec ID: " . $acteurId);
            } else {
                // L'acteur n'existe pas, on l'insère
                debug_log("Création d'un nouvel acteur: " . $nom);
                $stmtInsertActeur = $pdo->prepare("
                    INSERT INTO rp_acteurs (nom, prenom, created_at, updated_at)
                    VALUES (:nom, '', NOW(), NOW())
                ");

                $stmtInsertActeur->execute([':nom' => $nom]);
                $acteurId = $pdo->lastInsertId();
                debug_log("Nouvel acteur créé avec ID: " . $acteurId);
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

                debug_log("Relation rapport-acteur créée: rapport_id=$rapportId, acteur_id=$acteurId, role=$role");
            }
        }
    } catch (PDOException $e) {
        debug_log("Erreur SQL lors de l'enregistrement des acteurs: " . $e->getMessage());
        throw $e;
    }
}

// Fonction pour collecter les acteurs depuis les données POST
function collecterActeurs($postData)
{
    $acteursDonnees = [];
    debug_log("Collecte des acteurs depuis les données POST");
    debug_log("Liste des clés POST: " . implode(", ", array_keys($postData)));

    // Format acteur_nom[X]
    foreach ($postData as $key => $value) {
        if (preg_match('/^acteur_nom\[(\d+)\]$/', $key, $matches)) {
            if (!empty($value)) {
                debug_log("Acteur trouvé au format acteur_nom[X]: " . $value);
                $acteursDonnees[] = [
                    'nom' => $value,
                    'prenom' => '',
                    'email' => null,
                    'telephone' => null,
                    'fonction' => null,
                    'entreprise' => null
                ];
            }
        }
        // Format acteur_nom_X
        else if (preg_match('/^acteur_nom_(\d+)$/', $key, $matches)) {
            if (!empty($value)) {
                debug_log("Acteur trouvé au format acteur_nom_X: " . $value);
                $acteursDonnees[] = [
                    'nom' => $value,
                    'prenom' => '',
                    'email' => null,
                    'telephone' => null,
                    'fonction' => null,
                    'entreprise' => null
                ];
            }
        }
    }

    // Format tableau acteur_nom[]
    if (isset($postData['acteur_nom']) && is_array($postData['acteur_nom'])) {
        debug_log("Acteurs trouvés au format tableau acteur_nom[]");
        foreach ($postData['acteur_nom'] as $index => $nom) {
            if (!empty($nom)) {
                debug_log("Acteur trouvé en position $index: $nom");
                $acteursDonnees[] = [
                    'nom' => $nom,
                    'prenom' => '',
                    'email' => null,
                    'telephone' => null,
                    'fonction' => null,
                    'entreprise' => null
                ];
            }
        }
    }

    debug_log("Nombre total d'acteurs collectés: " . count($acteursDonnees));
    foreach ($acteursDonnees as $index => $acteur) {
        debug_log("Acteur " . ($index + 1) . ": " . $acteur['nom']);
    }

    return $acteursDonnees;
}

// Fonction pour traiter les photos 
function traiterPhotos($pdo, $rapportId, $postData)
{
    debug_log("Traitement des photos pour le rapport ID: $rapportId");

    if (!$rapportId) {
        debug_log("ERREUR: ID de rapport invalide pour le traitement des photos");
        return false;
    }

    try {
        // Récupérer les ouvrages associés au rapport
        $stmtGetOuvrages = $pdo->prepare("SELECT id, type_ouvrage FROM ouvrages WHERE rapport_id = :rapport_id");
        $stmtGetOuvrages->execute([':rapport_id' => $rapportId]);
        $ouvrages = $stmtGetOuvrages->fetchAll();
        debug_log("Nombre d'ouvrages trouvés: " . count($ouvrages));

        if (empty($ouvrages)) {
            debug_log("ATTENTION: Aucun ouvrage trouvé pour le rapport ID: {$rapportId}");
            return false;
        }

        // Préparation de la requête pour les photos
        $stmtPhoto = $pdo->prepare("
            INSERT INTO photos (ouvrage_id, chemin_fichier, description, created_at, updated_at)
            VALUES (:ouvrage_id, :chemin_fichier, :description, NOW(), NOW())
        ");

        $totalPhotosAdded = 0;

        // Préparer les photos groupées par clé si disponibles dans la requête
        $photosGroupes = [];
        if (isset($postData['photos']) && is_array($postData['photos'])) {
            foreach ($postData['photos'] as $key => $values) {
                if (is_array($values)) {
                    $photosGroupes[(string)$key] = $values;
                } else {
                    $photosGroupes[(string)$key] = [$values];
                }
            }
        }

        // Parcourir chaque ouvrage
        foreach ($ouvrages as $index => $ouvrage) {
            $ouvrageId = $ouvrage['id'];
            $typeOuvrage = $ouvrage['type_ouvrage'];
            $ouvrageIndex = $index + 1;
            debug_log("Traitement des photos pour l'ouvrage $ouvrageIndex (ID: $ouvrageId): $typeOuvrage");

            $photoIndex = 0;
            $photosForThisOuvrage = 0;

            // Mapper les nouvelles clés basées sur l'identifiant vers l'ancien format
            if (!empty($photosGroupes)) {
                $clesPossibles = [
                    (string)$ouvrageId,
                    $ouvrageId,
                    "index_{$ouvrageIndex}"
                ];

                foreach ($clesPossibles as $cle) {
                    $cleTexte = (string)$cle;
                    if (isset($photosGroupes[$cleTexte])) {
                        $valeursPhotos = array_values($photosGroupes[$cleTexte]);
                        foreach ($valeursPhotos as $nouvelIndex => $valeurPhoto) {
                            $postData["photo_{$ouvrageIndex}_{$nouvelIndex}"] = $valeurPhoto;
                        }
                        unset($photosGroupes[$cleTexte]);
                        break;
                    }
                }
            }

            // Chercher explicitement toutes les photos potentielles
            while (true) {
                $photoKey = "photo_{$ouvrageIndex}_{$photoIndex}";
                $alternateKey = "photo-{$ouvrageIndex}-{$photoIndex}";

                $photoData = null;

                // Vérifier plusieurs formats possibles
                if (isset($postData[$photoKey])) {
                    $photoData = $postData[$photoKey];
                    debug_log("Photo trouvée dans le format: $photoKey");
                } else if (isset($postData[$alternateKey])) {
                    $photoData = $postData[$alternateKey];
                    debug_log("Photo trouvée dans le format alternatif: $alternateKey");
                } else if (isset($_FILES[$photoKey]) && $_FILES[$photoKey]['error'] === UPLOAD_ERR_OK) {
                    $photoData = file_get_contents($_FILES[$photoKey]['tmp_name']);
                    debug_log("Photo trouvée dans les fichiers uploadés: $photoKey");
                } else {
                    // Si on ne trouve pas de photo à cet index, on arrête la boucle pour cet ouvrage
                    debug_log("Aucune photo trouvée à l'index $photoIndex pour l'ouvrage $ouvrageIndex");
                    break;
                }

                if ($photoData) {
                    // Créer le répertoire de destination si nécessaire
                    $photoDir = "uploads/photos/" . date('Y/m/') . $ouvrageId . '/';
                    if (!is_dir($photoDir)) {
                        if (!file_exists($photoDir)) {
                            mkdir($photoDir, 0755, true);
                            debug_log("Création du répertoire de photos: $photoDir");
                        } else {
                            debug_log("Le chemin existe mais n'est pas un répertoire: $photoDir");
                        }
                    }

                    try {
                        // Détecter si c'est une data URL base64 ou un binaire direct
                        if (is_string($photoData) && strpos($photoData, 'data:image/') === 0) {
                            // Extraction de l'image depuis la data URL
                            if (preg_match('/^data:image\/(\w+);base64,/', $photoData, $matches)) {
                                $imageType = $matches[1];
                                $photoData = substr($photoData, strpos($photoData, ',') + 1);
                                $photoData = base64_decode($photoData);
                                debug_log("Photo en format base64 décodée, type: $imageType");

                                if ($photoData === false) {
                                    debug_log("ERREUR: Échec du décodage base64 pour la photo $photoIndex");
                                    $photoIndex++;
                                    continue;
                                }
                            } else {
                                debug_log("ERREUR: Format d'image non reconnu pour la photo $photoIndex");
                                $photoIndex++;
                                continue;
                            }
                        }

                        // Générer un nom de fichier unique
                        $photoFileName = uniqid('photo_', true) . '.jpg';
                        $photoFilePath = $photoDir . $photoFileName;
                        debug_log("Chemin de la photo: $photoFilePath");

                        // Enregistrer l'image
                        if (file_put_contents($photoFilePath, $photoData)) {
                            debug_log("Fichier photo sauvegardé avec succès");

                            // Enregistrer le chemin dans la base de données
                            $stmtPhoto->execute([
                                ':ouvrage_id' => $ouvrageId,
                                ':chemin_fichier' => $photoFilePath,
                                ':description' => "Photo de l'ouvrage: {$typeOuvrage}"
                            ]);

                            debug_log("Photo enregistrée dans la base de données avec ID: " . $pdo->lastInsertId());
                            $photosForThisOuvrage++;
                            $totalPhotosAdded++;
                        } else {
                            debug_log("ERREUR lors de l'enregistrement de la photo {$photoIndex} pour l'ouvrage {$ouvrageIndex}");
                        }
                    } catch (Exception $e) {
                        debug_log("ERREUR de traitement d'image: " . $e->getMessage());
                    }
                }

                $photoIndex++;

                // Limiter le nombre de photos à rechercher pour éviter une boucle infinie
                if ($photoIndex > 50) {
                    debug_log("Limite de 50 photos atteinte pour l'ouvrage {$ouvrageIndex}, arrêt de la recherche");
                    break;
                }
            }

            debug_log("Nombre de photos ajoutées pour l'ouvrage $ouvrageIndex: $photosForThisOuvrage");
        }

        debug_log("Nombre total de photos ajoutées: $totalPhotosAdded");
        return $totalPhotosAdded > 0;
    } catch (Exception $e) {
        debug_log("ERREUR lors du traitement des photos: " . $e->getMessage());
        return false;
    }
}

try {
    // Vérifier si c'est une initialisation ou une mise à jour
    $isInit = isset($_POST['init_only']) && $_POST['init_only'] === 'true';
    $isUpdate = isset($_POST['init_only']) && $_POST['init_only'] === 'false';

    debug_log("Mode: " . ($isInit ? "Initialisation" : ($isUpdate ? "Mise à jour" : "Inconnu")));

    // Valider les données reçues
    $errors = validateInput($_POST);
    if (!empty($errors)) {
        throw new Exception("Erreurs de validation: " . implode(", ", $errors));
    }

    // Nettoyer les données
    $sanitizedData = sanitizeInput($_POST);

    // Connexion à la base de données avec PDO
    include_once 'config/config.php';

    debug_log("Connexion à la base de données réussie");

    // Démarrer une transaction pour garantir l'intégrité des données
    $pdo->beginTransaction();
    debug_log("Transaction démarrée");

    // Variables pour l'ID client et le code projet
    $clientId = null;
    $rapportId = null;
    $codeProjet = null;
    $pdfFilePath = null;

    // Obtenir la taille du projet si spécifiée
    $taille = isset($sanitizedData['taille_projet']) ? $sanitizedData['taille_projet'] : 'M';

    // Si c'est une mise à jour, utiliser les IDs fournis
    if ($isUpdate && isset($sanitizedData['client_id']) && isset($sanitizedData['code_projet'])) {
        $clientId = $sanitizedData['client_id'];
        $codeProjet = $sanitizedData['code_projet'];
        debug_log("Mise à jour avec client_id=$clientId et code_projet=$codeProjet");

        // Vérifier si le rapport existe déjà
        $stmtCheckRapport = $pdo->prepare("SELECT id FROM rapports WHERE code_projet = :code_projet AND client_id = :client_id");
        $stmtCheckRapport->execute([
            ':code_projet' => $codeProjet,
            ':client_id' => $clientId
        ]);
        $existingRapport = $stmtCheckRapport->fetch();

        if ($existingRapport) {
            // Le rapport existe déjà, on utilise son ID
            $rapportId = $existingRapport['id'];
            debug_log("Rapport existant trouvé avec ID: $rapportId");

            // On supprime les ouvrages existants pour ce rapport (pour éviter les duplications)
            $stmtDeleteOuvrages = $pdo->prepare("DELETE FROM ouvrages WHERE rapport_id = :rapport_id");
            $stmtDeleteOuvrages->execute([':rapport_id' => $rapportId]);
            debug_log("Anciens ouvrages supprimés");
        } else {
            // Le rapport n'existe pas encore, on le crée
            debug_log("Rapport non trouvé, création d'un nouveau rapport");
            $stmtCreateRapport = $pdo->prepare("
                INSERT INTO rapports (code_projet, client_id, created_at, updated_at)
                VALUES (:code_projet, :client_id, NOW(), NOW())
            ");
            $stmtCreateRapport->execute([
                ':code_projet' => $codeProjet,
                ':client_id' => $clientId
            ]);
            $rapportId = $pdo->lastInsertId();
            debug_log("Nouveau rapport créé avec ID: $rapportId");
        }

        // Collecte et traitement des acteurs en mode mise à jour
        $acteursDonnees = collecterActeurs($_POST);

        if (!empty($acteursDonnees)) {
            debug_log("Enregistrement des acteurs pour le rapport en mode mise à jour");
            enregistrerActeurs($pdo, $rapportId, $acteursDonnees);
        } else {
            debug_log("ATTENTION: Aucun acteur à enregistrer en mode mise à jour");
        }

        // Traitement des données d'ouvrages
        $stmtOuvrage = $pdo->prepare("
            INSERT INTO ouvrages (
                rapport_id, type_ouvrage, designation_ouvrage, 
                nombre, longueur, largeur, hauteur, 
                observation, created_at, updated_at
            ) VALUES (
                :rapport_id, :type_ouvrage, :designation_ouvrage, 
                :nombre, :longueur, :largeur, :hauteur, 
                :observation, NOW(), NOW()
            )
        ");

        $ouvrageIndex = 1;
        $ouvrageCount = 0;
        while (isset($sanitizedData["type_ouvrage_{$ouvrageIndex}"])) {
            $typeOuvrage = $sanitizedData["type_ouvrage_{$ouvrageIndex}"];
            $designation = $sanitizedData["designation_ouvrage_{$ouvrageIndex}"];
            $nombre = $sanitizedData["nombre_{$ouvrageIndex}"] ?? 0;
            $longueur = $sanitizedData["longueur_{$ouvrageIndex}"] ?? 0;
            $largeur = $sanitizedData["largeur_{$ouvrageIndex}"] ?? 0;
            $hauteur = $sanitizedData["hauteur_{$ouvrageIndex}"] ?? 0;
            $observation = $sanitizedData["observation_ouvrage_{$ouvrageIndex}"] ?? '';

            $stmtOuvrage->execute([
                ':rapport_id' => $rapportId,
                ':type_ouvrage' => $typeOuvrage,
                ':designation_ouvrage' => $designation,
                ':nombre' => $nombre,
                ':longueur' => $longueur,
                ':largeur' => $largeur,
                ':hauteur' => $hauteur,
                ':observation' => $observation
            ]);

            $ouvrageCount++;
            debug_log("Ouvrage $ouvrageIndex ajouté: $typeOuvrage");
            $ouvrageIndex++;
        }
        debug_log("Total d'ouvrages ajoutés: $ouvrageCount");
    } else {
        // Extraction des données client pour la création
        $nomClient = $sanitizedData['nom_client'];
        $telephoneClient = $sanitizedData['telephone_client'];
        $emailClient = $sanitizedData['email_client'] ?? null;
        $localisationClient = $sanitizedData['localisation_client'];
        $enChantier = ($sanitizedData['en_chantier'] === 'Oui') ? 1 : 0;
        $habitation = ($sanitizedData['habitation'] === 'Oui') ? 1 : 0;

        debug_log("Recherche ou création d'un client: $nomClient");

        // Extraction des données client
        $clientData = [
            'nom' => $sanitizedData['nom_client'],
            'telephone' => $sanitizedData['telephone_client'],
            'email' => $sanitizedData['email_client'] ?? null,
            'localisation' => $sanitizedData['localisation_client'],
            'en_chantier' => ($sanitizedData['en_chantier'] === 'Oui') ? 1 : 0,
            'habitation' => ($sanitizedData['habitation'] === 'Oui') ? 1 : 0
        ];

        // ID client sélectionné si disponible
        $selectedClientId = $sanitizedData['selected_client_id'] ?? null;

        // Créer ou mettre à jour le client
        $clientId = createOrUpdateClient($pdo, $clientData, $selectedClientId);
        debug_log("ID client utilisé: $clientId");

        // Génération du code projet avec le nouveau format
        $codeProjetInfo = genererCodeProjet($pdo, $clientData['nom'], $taille);
        $codeProjet = $codeProjetInfo['code_projet'];
        debug_log("Code projet généré: $codeProjet (format: P[numéro]-MM-YY-V[version]-[taille])");

        // Si c'est une initialisation, on n'a pas besoin d'aller plus loin
        if ($isInit) {
            // Commit la transaction
            $pdo->commit();
            debug_log("Transaction validée pour l'initialisation");

            // Retourner seulement les informations nécessaires
            echo json_encode([
                'success' => true,
                'message' => 'Initialisation du rapport réussie',
                'client_id' => $clientId,
                'code_projet' => $codeProjet,
                'debug' => $debug_messages
            ]);
            exit;
        }

        // Créer l'entrée dans la table rapports avec la version de visite
        $stmtRapport = $pdo->prepare("
        INSERT INTO rapports (
            code_projet, 
            client_id, 
            created_at, 
            updated_at, 
            mois,
            annee,
            version_visite,
            niveau_projet
        )
        VALUES (
            :code_projet, 
            :client_id, 
            NOW(), 
            NOW(),
            :mois,
            :annee,
            :version_visite,
            :niveau_projet
        )
        ");

        $stmtRapport->execute([
            ':code_projet' => $codeProjet,
            ':client_id' => $clientId,
            ':mois' => $codeProjetInfo['mois'],
            ':annee' => $codeProjetInfo['annee'],
            ':version_visite' => $codeProjetInfo['version'],
            ':niveau_projet' => $codeProjetInfo['taille']
        ]);

        $rapportId = $pdo->lastInsertId();
        debug_log("Nouveau rapport créé avec ID: $rapportId");

        // Collecter et traiter les acteurs
        $acteursDonnees = collecterActeurs($_POST);

        if (!empty($acteursDonnees)) {
            debug_log("Enregistrement des acteurs pour le nouveau rapport");
            enregistrerActeurs($pdo, $rapportId, $acteursDonnees);
        } else {
            debug_log("ATTENTION: Aucun acteur à enregistrer pour le nouveau rapport");
        }

        // Traitement des ouvrages
        $stmtOuvrage = $pdo->prepare("
            INSERT INTO ouvrages (
                rapport_id, type_ouvrage, designation_ouvrage, 
                nombre, longueur, largeur, hauteur, 
                observation, created_at, updated_at
            ) VALUES (
                :rapport_id, :type_ouvrage, :designation_ouvrage, 
                :nombre, :longueur, :largeur, :hauteur, 
                :observation, NOW(), NOW()
            )
        ");

        $ouvrageIndex = 1;
        $ouvrageCount = 0;
        while (isset($sanitizedData["type_ouvrage_{$ouvrageIndex}"])) {
            $typeOuvrage = $sanitizedData["type_ouvrage_{$ouvrageIndex}"];
            $designation = $sanitizedData["designation_ouvrage_{$ouvrageIndex}"];
            $nombre = $sanitizedData["nombre_{$ouvrageIndex}"] ?? 0;
            $longueur = $sanitizedData["longueur_{$ouvrageIndex}"] ?? 0;
            $largeur = $sanitizedData["largeur_{$ouvrageIndex}"] ?? 0;
            $hauteur = $sanitizedData["hauteur_{$ouvrageIndex}"] ?? 0;
            $observation = $sanitizedData["observation_ouvrage_{$ouvrageIndex}"] ?? '';

            $stmtOuvrage->execute([
                ':rapport_id' => $rapportId,
                ':type_ouvrage' => $typeOuvrage,
                ':designation_ouvrage' => $designation,
                ':nombre' => $nombre,
                ':longueur' => $longueur,
                ':largeur' => $largeur,
                ':hauteur' => $hauteur,
                ':observation' => $observation
            ]);

            $ouvrageCount++;
            debug_log("Ouvrage $ouvrageIndex ajouté: $typeOuvrage");
            $ouvrageIndex++;
        }
        debug_log("Total d'ouvrages ajoutés: $ouvrageCount");
    }

    // Gestion du fichier PDF (commun à la création et mise à jour)
    if (isset($_FILES['pdf']) && $_FILES['pdf']['error'] === UPLOAD_ERR_OK) {
        debug_log("Fichier PDF reçu, préparation du traitement");

        // Création des dossiers de destination si nécessaires
        $uploadDir = 'uploads/pdf/' . date('Y/m/');
        if (!is_dir($uploadDir)) {
            // Créer le répertoire récursivement avec vérification
            if (!mkdir($uploadDir, 0755, true)) {
                debug_log("ERREUR: Impossible de créer le répertoire: $uploadDir");
                throw new Exception("Impossible de créer le répertoire de destination pour le PDF.");
            } else {
                debug_log("Création du répertoire: $uploadDir");
            }
        }

        // Générer un nom de fichier basé sur le code projet
        $pdfFileName = isset($codeProjet) ? 'rapport_' . $codeProjet . '.pdf' : 'rapport_' . uniqid() . '.pdf';

        // Ajouter cette ligne pour créer le répertoire parent si nécessaire
        $dirPath = pathinfo($uploadDir . $pdfFileName, PATHINFO_DIRNAME);
        if (!is_dir($dirPath)) {
            if (!mkdir($dirPath, 0755, true)) {
                debug_log("ERREUR: Impossible de créer le répertoire pour le fichier PDF: $dirPath");
                throw new Exception("Impossible de créer le répertoire pour le fichier PDF.");
            } else {
                debug_log("Création du répertoire pour le fichier PDF: $dirPath");
            }
        }

        $pdfFilePath = $uploadDir . $pdfFileName;

        debug_log("Chemin du fichier PDF généré: $pdfFilePath");

        $pdfFilePath = $uploadDir . $pdfFileName;

        debug_log("Chemin du fichier PDF généré: $pdfFilePath");

        // Déplacer le fichier téléchargé avec vérification supplémentaire
        if (!move_uploaded_file($_FILES['pdf']['tmp_name'], $pdfFilePath)) {
            debug_log("ERREUR: Échec du déplacement du fichier PDF de {$_FILES['pdf']['tmp_name']} vers $pdfFilePath");
            debug_log("Vérification des permissions: " . (is_writable($uploadDir) ? "Répertoire accessible en écriture" : "Répertoire NON accessible en écriture"));
            throw new Exception("Échec du déplacement du fichier PDF.");
        }
        debug_log("Fichier PDF déplacé avec succès");

        // Mettre à jour le chemin du PDF dans la base de données
        $stmtUpdatePdf = $pdo->prepare("UPDATE rapports SET pdf_file_path = :pdf_file_path WHERE id = :rapport_id");
        $stmtUpdatePdf->execute([
            ':pdf_file_path' => $pdfFilePath,
            ':rapport_id' => $rapportId
        ]);
        debug_log("Chemin du PDF mis à jour dans la base de données: $pdfFilePath");
    } else if (!$isInit) {
        // Seulement lever une exception si ce n'est pas une initialisation
        debug_log("ERREUR: Aucun fichier PDF reçu ou erreur lors du téléchargement");
        throw new Exception("Aucun fichier PDF reçu ou erreur lors du téléchargement.");
    }

    // Traitement des photos
    if (!$isInit && $rapportId) {
        // Appel à la fonction de traitement des photos
        $photosProcessed = traiterPhotos($pdo, $rapportId, $_POST);

        if ($photosProcessed) {
            debug_log("Traitement des photos réussi");
        } else {
            debug_log("ATTENTION: Aucune photo n'a été traitée ou une erreur est survenue");
        }
    }

    // Valider la transaction
    $pdo->commit();
    debug_log("Transaction validée avec succès");

    // Réponse JSON en cas de succès
    echo json_encode([
        'success' => true,
        'message' => $isInit ? 'Initialisation réussie' : 'Rapport enregistré avec succès',
        'rapport_id' => $rapportId,
        'client_id' => $clientId,
        'code_projet' => $codeProjet,
        'pdf_file_path' => $pdfFilePath,
        'debug' => $debug_messages  // Inclure les messages de débogage dans la réponse
    ]);
} catch (PDOException $e) {
    // Annuler la transaction en cas d'erreur
    if (isset($pdo) && $pdo->inTransaction()) {
        $pdo->rollBack();
        debug_log("Transaction annulée suite à une erreur PDO");
    }

    debug_log("Erreur PDO: " . $e->getMessage());

    error_log("PDO Error: " . $e->getMessage());
    error_log("SQL Error Code: " . $e->getCode());
    error_log("SQL Error Info: " . print_r($e->errorInfo, true));

    echo json_encode([
        'success' => false,
        'message' => 'Erreur de base de données: ' . $e->getMessage(),
        'error_code' => $e->getCode(),
        'error_details' => $e->errorInfo
    ]);
} catch (Exception $e) {

    error_log("General Error: " . $e->getMessage());
    error_log("Trace: " . $e->getTraceAsString());

    // Annuler la transaction en cas d'erreur
    if (isset($pdo) && $pdo->inTransaction()) {
        $pdo->rollBack();
        debug_log("Transaction annulée suite à une erreur");
    }

    debug_log("Erreur: " . $e->getMessage());

    echo json_encode([
        'success' => false,
        'message' => $e->getMessage(),
        'debug' => $debug_messages  // Inclure les messages de débogage dans la réponse
    ]);
}
