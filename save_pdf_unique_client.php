<?php
/**
 * save_pdf.php - Version optimisée
 * 
 * Gère l'enregistrement du PDF et des données associées en base de données.
 * Optimisations :
 * - Support pour l'initialisation et la mise à jour des données
 * - Traitement des images par lots
 * - Gestion de la mémoire améliorée
 * - Validation des données
 * - Transactions SQL pour l'intégrité des données
 */

// Configuration et optimisation des ressources
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
ini_set('memory_limit', '512M'); // Augmentation de la mémoire allouée
ini_set('max_execution_time', 300); // 5 minutes
error_reporting(E_ALL);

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

try {
    // Vérifier si c'est une initialisation ou une mise à jour
    $isInit = isset($_POST['init_only']) && $_POST['init_only'] === 'true';
    $isUpdate = isset($_POST['init_only']) && $_POST['init_only'] === 'false';

    // Valider les données reçues
    $errors = validateInput($_POST);
    if (!empty($errors)) {
        throw new Exception("Erreurs de validation: " . implode(", ", $errors));
    }

    // Nettoyer les données
    $sanitizedData = sanitizeInput($_POST);

    // Connexion à la base de données avec PDO
    include_once 'config/config.php';

    // Démarrer une transaction pour garantir l'intégrité des données
    $pdo->beginTransaction();

    // Variables pour l'ID client et le code projet
    $clientId = null;
    $rapportId = null;
    $codeProjet = null;
    $pdfFilePath = null;

    // Si c'est une mise à jour, utiliser les IDs fournis
    if ($isUpdate && isset($sanitizedData['client_id']) && isset($sanitizedData['code_projet'])) {
        $clientId = $sanitizedData['client_id'];
        $codeProjet = $sanitizedData['code_projet'];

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
            
            // On supprime les ouvrages existants pour ce rapport (pour éviter les duplications)
            $stmtDeleteOuvrages = $pdo->prepare("DELETE FROM ouvrages WHERE rapport_id = :rapport_id");
            $stmtDeleteOuvrages->execute([':rapport_id' => $rapportId]);
        } else {
            // Le rapport n'existe pas encore, on le crée
            $stmtCreateRapport = $pdo->prepare("
                INSERT INTO rapports (code_projet, client_id, created_at, updated_at)
                VALUES (:code_projet, :client_id, NOW(), NOW())
            ");
            $stmtCreateRapport->execute([
                ':code_projet' => $codeProjet,
                ':client_id' => $clientId
            ]);
            $rapportId = $pdo->lastInsertId();
        }
        
        // Traitement des données d'ouvrages (maintenant hors du bloc else)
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
            
            $ouvrageIndex++;
        }
    } else {
        // Extraction des données client pour la création
        $nomClient = $sanitizedData['nom_client'];
        $telephoneClient = $sanitizedData['telephone_client'];
        $emailClient = $sanitizedData['email_client'] ?? null;
        $localisationClient = $sanitizedData['localisation_client'];
        $enChantier = ($sanitizedData['en_chantier'] === 'Oui') ? 1 : 0;
        $habitation = ($sanitizedData['habitation'] === 'Oui') ? 1 : 0;

        // Vérifier si le client existe déjà (sur la base du nom et du téléphone)
        $stmtCheckClient = $pdo->prepare("
            SELECT id FROM clients1 
            WHERE nom = :nom AND telephone = :telephone
            LIMIT 1
        ");
        $stmtCheckClient->execute([
            ':nom' => $nomClient,
            ':telephone' => $telephoneClient
        ]);
        $existingClient = $stmtCheckClient->fetch();

        if ($existingClient) {
            // Utiliser l'ID du client existant
            $clientId = $existingClient['id'];
            
            // Mettre à jour les informations du client
            $stmtUpdateClient = $pdo->prepare("
                UPDATE clients1 
                SET email = :email, localisation = :localisation, 
                    en_chantier = :en_chantier, habitation = :habitation, 
                    updated_at = NOW()
                WHERE id = :client_id
            ");
            $stmtUpdateClient->execute([
                ':email' => $emailClient,
                ':localisation' => $localisationClient,
                ':en_chantier' => $enChantier,
                ':habitation' => $habitation,
                ':client_id' => $clientId
            ]);
        } else {
            // Insertion d'un nouveau client
            $stmtClient = $pdo->prepare("
                INSERT INTO clients1 (nom, telephone, email, localisation, en_chantier, habitation, created_at, updated_at)
                VALUES (:nom, :telephone, :email, :localisation, :en_chantier, :habitation, NOW(), NOW())
            ");

            $stmtClient->execute([
                ':nom' => $nomClient,
                ':telephone' => $telephoneClient,
                ':email' => $emailClient,
                ':localisation' => $localisationClient,
                ':en_chantier' => $enChantier,
                ':habitation' => $habitation
            ]);

            $clientId = $pdo->lastInsertId();
        }

        // Création d'un code projet unique avec date et ID formaté
        $datePrefix = date('Ym');
        $codeProjet = $datePrefix . '-' . str_pad($clientId, 4, '0', STR_PAD_LEFT);

        // Si c'est une initialisation, on n'a pas besoin d'aller plus loin
        if ($isInit) {
            // Commit la transaction
            $pdo->commit();

            // Retourner seulement les informations nécessaires
            echo json_encode([
                'success' => true,
                'message' => 'Initialisation du rapport réussie',
                'client_id' => $clientId,
                'code_projet' => $codeProjet
            ]);
            exit;
        }

        // Créer l'entrée dans la table rapports
        $stmtRapport = $pdo->prepare("
            INSERT INTO rapports (code_projet, client_id, created_at, updated_at)
            VALUES (:code_projet, :client_id, NOW(), NOW())
        ");

        $stmtRapport->execute([
            ':code_projet' => $codeProjet,
            ':client_id' => $clientId
        ]);

        $rapportId = $pdo->lastInsertId();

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

            $ouvrageIndex++;
        }
    }

    // Gestion du fichier PDF (commun à la création et mise à jour)
    if (isset($_FILES['pdf']) && $_FILES['pdf']['error'] === UPLOAD_ERR_OK) {
        // Création des dossiers de destination si nécessaires
        $uploadDir = 'uploads/pdf/' . date('Y/m/');
        if (!is_dir($uploadDir)) {
            mkdir($uploadDir, 0755, true);
        }

        // Créer un nom de fichier unique basé sur le code projet
        $pdfFileName = 'rapport_' . $codeProjet . '.pdf';
        $pdfFilePath = $uploadDir . $pdfFileName;

        // Déplacer le fichier téléchargé
        if (!move_uploaded_file($_FILES['pdf']['tmp_name'], $pdfFilePath)) {
            throw new Exception("Échec du déplacement du fichier PDF.");
        }

        // Mettre à jour le chemin du PDF dans la base de données
        $stmtUpdatePdf = $pdo->prepare("UPDATE rapports SET pdf_file_path = :pdf_file_path WHERE id = :rapport_id");
        $stmtUpdatePdf->execute([
            ':pdf_file_path' => $pdfFilePath,
            ':rapport_id' => $rapportId
        ]);
    } else if (!$isInit) {
        // Seulement lever une exception si ce n'est pas une initialisation
        throw new Exception("Aucun fichier PDF reçu ou erreur lors du téléchargement.");
    }

    // Préparation de la requête pour les photos (pour la mise à jour)
    $stmtPhoto = $pdo->prepare("
        INSERT INTO photos (ouvrage_id, chemin_fichier, description, created_at, updated_at)
        VALUES (:ouvrage_id, :chemin_fichier, :description, NOW(), NOW())
    ");

    // Traitement des photos (seulement pour la mise à jour complète)
    if (!$isInit && $rapportId) {
        // Récupérer les ouvrages associés au rapport
        $stmtGetOuvrages = $pdo->prepare("SELECT id, type_ouvrage FROM ouvrages WHERE rapport_id = :rapport_id");
        $stmtGetOuvrages->execute([':rapport_id' => $rapportId]);
        $ouvrages = $stmtGetOuvrages->fetchAll();

        if (count($ouvrages) > 0) {
            foreach ($ouvrages as $index => $ouvrage) {
                $ouvrageId = $ouvrage['id'];
                $typeOuvrage = $ouvrage['type_ouvrage'];
                $ouvrageIndex = $index + 1;

                $photoIndex = 0;
                while (isset($_POST["photo_{$ouvrageIndex}_{$photoIndex}"])) {
                    // Dossier des photos avec structure année/mois
                    $photoDir = "uploads/photos/" . date('Y/m/') . $ouvrageId . '/';
                    if (!is_dir($photoDir)) {
                        mkdir($photoDir, 0755, true);
                    }

                    try {
                        // Récupérer et optimiser l'image
                        $photoData = $_POST["photo_{$ouvrageIndex}_{$photoIndex}"];
                        $optimizedPhotoData = optimizeImage($photoData);

                        // Générer un nom de fichier unique
                        $photoFileName = uniqid('photo_', true) . '.jpg';
                        $photoFilePath = $photoDir . $photoFileName;

                        // Enregistrer l'image optimisée
                        if (file_put_contents($photoFilePath, $optimizedPhotoData)) {
                            // Enregistrer le chemin dans la base de données
                            $stmtPhoto->execute([
                                ':ouvrage_id' => $ouvrageId,
                                ':chemin_fichier' => $photoFilePath,
                                ':description' => "Photo de l'ouvrage: {$typeOuvrage}"
                            ]);
                        } else {
                            // En cas d'échec, enregistrer l'erreur mais continuer
                            error_log("Erreur lors de l'enregistrement de la photo {$photoIndex} pour l'ouvrage {$ouvrageIndex}");
                        }
                    } catch (Exception $e) {
                        // Logger l'erreur mais continuer le traitement
                        error_log("Erreur de traitement d'image: " . $e->getMessage());
                    }

                    $photoIndex++;
                }
            }
        } else {
            error_log("Aucun ouvrage trouvé pour le rapport ID: {$rapportId}");
        }
    }

    // Valider la transaction
    $pdo->commit();

    // Réponse JSON en cas de succès
    echo json_encode([
        'success' => true,
        'message' => $isInit ? 'Initialisation réussie' : 'Rapport enregistré avec succès',
        'rapport_id' => $rapportId,
        'client_id' => $clientId,
        'code_projet' => $codeProjet,
        'pdf_file_path' => $pdfFilePath
    ]);

} catch (PDOException $e) {
    // Annuler la transaction en cas d'erreur
    if (isset($pdo) && $pdo->inTransaction()) {
        $pdo->rollBack();
    }

    error_log("Erreur PDO: " . $e->getMessage());

    echo json_encode([
        'success' => false,
        'message' => 'Erreur de base de données: ' . $e->getMessage(),
        'error_code' => $e->getCode()
    ]);

} catch (Exception $e) {
    // Annuler la transaction en cas d'erreur
    if (isset($pdo) && $pdo->inTransaction()) {
        $pdo->rollBack();
    }

    error_log("Erreur: " . $e->getMessage());

    echo json_encode([
        'success' => false,
        'message' => $e->getMessage()
    ]);
}