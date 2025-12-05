<?php
include_once('../config/config.php');
// Inclure le gestionnaire de notifications
require_once('../classes/NotificationManager.php');

// Réponse JSON
header('Content-Type: application/json');

// Fonction pour journaliser les événements
function journaliserEvenement($message, $nomFichier = 'update_devis.log') {
    $repertoireLogs = __DIR__ . '/../logs/';
    
    // Créer le répertoire des logs s'il n'existe pas
    if (!is_dir($repertoireLogs)) {
        mkdir($repertoireLogs, 0777, true);
    }
    
    $fichierLog = $repertoireLogs . $nomFichier;
    $horodatage = date('[Y-m-d H:i:s]');
    
    // Ajouter le message au fichier log
    file_put_contents(
        $fichierLog, 
        $horodatage . ' ' . $message . PHP_EOL, 
        FILE_APPEND
    );
}

try {
    // Récupérer les données JSON envoyées
    $json = file_get_contents('php://input');
    $data = json_decode($json, true);

    // Journaliser les données reçues
    journaliserEvenement("Données reçues pour mise à jour : devis_id=" . ($data['devis_id'] ?? 'non défini') . 
                          ", nombre d'ouvrages=" . (isset($data['ouvrages']) ? count($data['ouvrages']) : 0));

    // Validation de base
    if (!isset($data['devis_id']) || empty($data['devis_id'])) {
        throw new Exception('ID du devis manquant');
    }

    $devis_id = $data['devis_id'];

    // Vérifier si le devis existe
    $stmtCheckDevis = $pdo->prepare("SELECT id, client_id, rapport_id, code_devis, total_ttc, statut FROM devis WHERE id = :devis_id");
    $stmtCheckDevis->execute([':devis_id' => $devis_id]);
    $devisInfo = $stmtCheckDevis->fetch(PDO::FETCH_ASSOC);
    
    if (!$devisInfo) {
        throw new Exception("Le devis #$devis_id n'existe pas");
    }
    
    $client_id = $devisInfo['client_id'];
    $rapport_id = $devisInfo['rapport_id'];
    $code_devis = $devisInfo['code_devis'];
    $initial_total_ttc = $devisInfo['total_ttc'];
    $initial_statut = $devisInfo['statut'];

    // Récupérer le nom du client pour les notifications
    $stmtClient = $pdo->prepare("SELECT nom FROM clients1 WHERE id = :client_id");
    $stmtClient->execute([':client_id' => $client_id]);
    $clientNom = $stmtClient->fetchColumn() ?: 'Client';

    // Début de la transaction
    $pdo->beginTransaction();

    // 1. Mettre à jour les informations du client si fournies
    if (isset($data['client']) && !empty($data['client'])) {
        // Validation de la présence du nom du client
        if (!isset($data['client']['nom']) || empty($data['client']['nom'])) {
            journaliserEvenement("Avertissement: Informations du client incomplètes - mise à jour client ignorée");
        } else {
            $queryClient = "
                UPDATE clients1 SET
                    nom = :nom,
                    telephone = :telephone,
                    email = :email,
                    localisation = :localisation,
                    updated_at = NOW()
                WHERE id = :client_id
            ";

            $stmtClient = $pdo->prepare($queryClient);
            $clientResult = $stmtClient->execute([
                ':client_id' => $client_id,
                ':nom' => $data['client']['nom'],
                ':telephone' => $data['client']['telephone'] ?? '',
                ':email' => $data['client']['email'] ?? '',
                ':localisation' => $data['client']['localisation'] ?? ''
            ]);
            
            if (!$clientResult) {
                throw new Exception("Erreur lors de la mise à jour du client: " . implode(", ", $stmtClient->errorInfo()));
            }
        }
    }

    // 2. Mettre à jour les informations du devis
    $total_ttc = $initial_total_ttc;
    $statut = $initial_statut;
    $statut_changed = false;
    
    if (isset($data['devis'])) {
        $queryDevis = "
            UPDATE devis SET
                date_devis = :date_devis,
                statut = :statut,
                total_ttc = :total_ttc,
                notes = :notes,
                updated_at = NOW()
            WHERE id = :devis_id
        ";

        // Déterminer les valeurs à mettre à jour
        $date_devis = $data['devis']['date_devis'] ?? date('Y-m-d');
        $statut = $data['devis']['statut'] ?? 'En cours';
        $total_ttc = $data['devis']['total_ttc'] ?? 0;
        $notes = $data['devis']['notes'] ?? '';
        
        // Vérifier si le statut a changé
        $statut_changed = ($statut !== $initial_statut);

        $stmtDevis = $pdo->prepare($queryDevis);
        $devisResult = $stmtDevis->execute([
            ':devis_id' => $devis_id,
            ':date_devis' => $date_devis,
            ':statut' => $statut,
            ':total_ttc' => $total_ttc,
            ':notes' => $notes
        ]);
        
        if (!$devisResult) {
            throw new Exception("Erreur lors de la mise à jour du devis: " . implode(", ", $stmtDevis->errorInfo()));
        }
    }

    // 3. Gérer les lignes de devis si fournies
    $produits_modifies = false;
    $nombre_produits = 0;
    
    if (isset($data['ouvrages']) && is_array($data['ouvrages'])) {
        // Préparer la requête pour créer des nouveaux ouvrages pour les groupes
        $stmtInsertOuvrage = $pdo->prepare("
            INSERT INTO ouvrages (
                rapport_id, type_ouvrage, designation_ouvrage, 
                nombre, longueur, largeur, hauteur, observation, 
                created_at, updated_at
            ) VALUES (
                :rapport_id, :type_ouvrage, :designation_ouvrage,
                :nombre, :longueur, :largeur, :hauteur, :observation,
                NOW(), NOW()
            )
        ");
        
        // Traiter chaque groupe d'ouvrages
        foreach ($data['ouvrages'] as $key => $ouvrage) {
            // Vérifier si l'ID est un groupe virtuel
            if (isset($ouvrage['ouvrage_id']) && is_string($ouvrage['ouvrage_id']) && strpos($ouvrage['ouvrage_id'], 'groupe-') === 0) {
                journaliserEvenement("Détection d'un groupe d'ouvrages: " . $ouvrage['ouvrage_id']);
                
                // Extraire les dimensions si disponibles
                $dimensions = explode('x', $ouvrage['dimensions'] ?? '0x0x0');
                $longueur = floatval($dimensions[0] ?? 0);
                $largeur = floatval($dimensions[1] ?? 0);
                $hauteur = floatval($dimensions[2] ?? 0);
                
                // Créer un nouvel ouvrage pour ce groupe
                $stmtInsertOuvrage->execute([
                    ':rapport_id' => $rapport_id,
                    ':type_ouvrage' => 'Groupe: ' . ($ouvrage['type_ouvrage'] ?? 'Ouvrages groupés'),
                    ':designation_ouvrage' => $ouvrage['specifications'] ?? 'Groupe d\'ouvrages',
                    ':nombre' => $ouvrage['quantite'] ?? 1,
                    ':longueur' => $longueur,
                    ':largeur' => $largeur,
                    ':hauteur' => $hauteur,
                    ':observation' => 'Groupe créé automatiquement lors de la mise à jour. ID source: ' . $ouvrage['ouvrage_id']
                ]);
                
                // Utiliser l'ID du nouvel ouvrage
                $nouvelOuvrageId = $pdo->lastInsertId();
                $data['ouvrages'][$key]['ouvrage_id'] = $nouvelOuvrageId;
                
                journaliserEvenement("Nouvel ouvrage créé pour le groupe: " . $nouvelOuvrageId);
            }
        }

        // Préparer les requêtes pour les lignes et produits
        $stmtUpdateLigne = $pdo->prepare("
            UPDATE devis_lignes SET
                quantite = :quantite,
                prix_unitaire = :prix_unitaire,
                total_ligne = :total_ligne,
                type_ouvrage = :type_ouvrage,
                specifications = :specifications,
                dimensions = :dimensions
            WHERE id = :ligne_id AND devis_id = :devis_id
        ");

        $stmtInsertLigne = $pdo->prepare("
            INSERT INTO devis_lignes (
                devis_id, ouvrage_id, quantite, 
                prix_unitaire, total_ligne, type_ouvrage, 
                specifications, dimensions
            ) VALUES (
                :devis_id, :ouvrage_id, :quantite, 
                :prix_unitaire, :total_ligne, :type_ouvrage,
                :specifications, :dimensions
            )
        ");

        $stmtClearProduits = $pdo->prepare("
            DELETE FROM devis_ligne_produits 
            WHERE devis_ligne_id = :ligne_id
        ");

        $stmtInsertProduit = $pdo->prepare("
            INSERT INTO devis_ligne_produits (
                devis_ligne_id, product_id, 
                quantite_utilisee, prix_unitaire, total_produit
            ) VALUES (
                :devis_ligne_id, :product_id, 
                :quantite_utilisee, :prix_unitaire, :total_produit
            )
        ");

        // Traiter chaque ouvrage
        foreach ($data['ouvrages'] as $ouvrage) {
            $ligne_id = isset($ouvrage['ligne_id']) && !empty($ouvrage['ligne_id']) ? intval($ouvrage['ligne_id']) : null;
            $ouvrage_id = isset($ouvrage['ouvrage_id']) && !empty($ouvrage['ouvrage_id']) ? intval($ouvrage['ouvrage_id']) : null;
            
            // Vérifier que l'ouvrage existe
            if ($ouvrage_id > 0) {
                $stmtCheckOuvrage = $pdo->prepare("SELECT id FROM ouvrages WHERE id = :ouvrage_id");
                $stmtCheckOuvrage->execute([':ouvrage_id' => $ouvrage_id]);
                if (!$stmtCheckOuvrage->fetchColumn()) {
                    journaliserEvenement("Avertissement: Ouvrage #" . $ouvrage_id . " introuvable. Création d'un nouvel ouvrage.");
                    
                    // Si l'ouvrage n'existe pas, en créer un nouveau
                    $dimensions = explode('x', $ouvrage['dimensions'] ?? '0x0x0');
                    $longueur = floatval($dimensions[0] ?? 0);
                    $largeur = floatval($dimensions[1] ?? 0);
                    $hauteur = floatval($dimensions[2] ?? 0);
                    
                    $stmtInsertOuvrage->execute([
                        ':rapport_id' => $rapport_id,
                        ':type_ouvrage' => $ouvrage['type_ouvrage'] ?? 'Ouvrage ajouté',
                        ':designation_ouvrage' => $ouvrage['specifications'] ?? 'Ouvrage créé lors de la mise à jour',
                        ':nombre' => $ouvrage['quantite'] ?? 1,
                        ':longueur' => $longueur,
                        ':largeur' => $largeur,
                        ':hauteur' => $hauteur,
                        ':observation' => 'Créé automatiquement car référencé mais non trouvé'
                    ]);
                    
                    $ouvrage_id = $pdo->lastInsertId();
                    journaliserEvenement("Nouvel ouvrage créé avec ID: " . $ouvrage_id);
                }
            } else {
                journaliserEvenement("Avertissement: ID d'ouvrage non valide ou manquant");
                continue; // Passer à l'ouvrage suivant
            }
            
            // Préparer les données communes
            $quantite = isset($ouvrage['quantite']) && is_numeric($ouvrage['quantite']) ? floatval($ouvrage['quantite']) : 1;
            
            // MODIFICATION IMPORTANTE: Le prix unitaire EST le total, pas besoin de multiplier
            $prix_unitaire = isset($ouvrage['prix_unitaire']) && is_numeric($ouvrage['prix_unitaire']) ? floatval($ouvrage['prix_unitaire']) : 0;
            $total_ligne = $prix_unitaire; // Le total est égal au prix unitaire
            
            $type_ouvrage = $ouvrage['type_ouvrage'] ?? '';
            $specifications = $ouvrage['specifications'] ?? '';
            $dimensions = $ouvrage['dimensions'] ?? '';

            journaliserEvenement("Traitement ouvrage: ligne_id=$ligne_id, ouvrage_id=$ouvrage_id, type=$type_ouvrage, prix=$prix_unitaire");

            if ($ligne_id) {
                // Mettre à jour une ligne existante
                $resultUpdateLigne = $stmtUpdateLigne->execute([
                    ':ligne_id' => $ligne_id,
                    ':devis_id' => $devis_id,
                    ':quantite' => $quantite,
                    ':prix_unitaire' => $prix_unitaire,
                    ':total_ligne' => $total_ligne,
                    ':type_ouvrage' => $type_ouvrage,
                    ':specifications' => $specifications,
                    ':dimensions' => $dimensions
                ]);

                if (!$resultUpdateLigne) {
                    throw new Exception("Erreur lors de la mise à jour d'une ligne de devis: " . implode(", ", $stmtUpdateLigne->errorInfo()));
                }
            } else {
                // Insérer une nouvelle ligne
                $resultInsertLigne = $stmtInsertLigne->execute([
                    ':devis_id' => $devis_id,
                    ':ouvrage_id' => $ouvrage_id,
                    ':quantite' => $quantite,
                    ':prix_unitaire' => $prix_unitaire,
                    ':total_ligne' => $total_ligne,
                    ':type_ouvrage' => $type_ouvrage,
                    ':specifications' => $specifications,
                    ':dimensions' => $dimensions
                ]);

                if (!$resultInsertLigne) {
                    throw new Exception("Erreur lors de l'insertion d'une ligne de devis: " . implode(", ", $stmtInsertLigne->errorInfo()));
                }

                $ligne_id = $pdo->lastInsertId();
                journaliserEvenement("Nouvelle ligne créée avec ID: $ligne_id");
            }

            // Traiter les produits si présents
            if (isset($ouvrage['produits']) && is_array($ouvrage['produits']) && $ligne_id) {
                // Comptabiliser les produits ajoutés
                $nombre_produits += count($ouvrage['produits']);
                $produits_modifies = true;
                
                // Supprimer d'abord tous les produits existants pour cette ligne
                $resultClearProduits = $stmtClearProduits->execute([':ligne_id' => $ligne_id]);
                
                if (!$resultClearProduits) {
                    throw new Exception("Erreur lors de la suppression des produits existants: " . implode(", ", $stmtClearProduits->errorInfo()));
                }
                
                journaliserEvenement("Produits supprimés pour la ligne $ligne_id avant insertion de " . count($ouvrage['produits']) . " produits");

                // Insérer les nouveaux produits
                foreach ($ouvrage['produits'] as $produit) {
                    // Récupérer le product_id correctement
                    $product_id = null;
                    if (!empty($produit['product_id'])) {
                        $product_id = $produit['product_id'];
                    } elseif (!empty($produit['id'])) {
                        $product_id = $produit['id'];
                    }

                    // Valider et récupérer les données du produit
                    $prod_quantite = isset($produit['quantite']) && is_numeric($produit['quantite']) ? floatval($produit['quantite']) : 1;
                    
                    $prod_prix_unitaire = 0;
                    if (isset($produit['prixUnitaire']) && is_numeric($produit['prixUnitaire'])) {
                        $prod_prix_unitaire = floatval($produit['prixUnitaire']);
                    } elseif (isset($produit['prix_unitaire']) && is_numeric($produit['prix_unitaire'])) {
                        $prod_prix_unitaire = floatval($produit['prix_unitaire']);
                    }
                    
                    $prod_total = $prod_quantite * $prod_prix_unitaire;

                    // Si product_id est valide, insérer le produit
                    if ($product_id) {
                        $resultInsertProduit = $stmtInsertProduit->execute([
                            ':devis_ligne_id' => $ligne_id,
                            ':product_id' => $product_id,
                            ':quantite_utilisee' => $prod_quantite,
                            ':prix_unitaire' => $prod_prix_unitaire,
                            ':total_produit' => $prod_total
                        ]);

                        if (!$resultInsertProduit) {
                            throw new Exception("Erreur lors de l'insertion d'un produit: " . implode(", ", $stmtInsertProduit->errorInfo()));
                        }
                    }
                }
            }
        }
    }

    // Valider la transaction
    $pdo->commit();
    
    // Créer les notifications après la transaction réussie
    $notificationManager = new NotificationManager($pdo);
    
    // Récupérer le rôle et l'ID de l'utilisateur depuis la session
    $fromRoleId = $_SESSION['user']['role_id'] ?? 3; // 3 = admin par défaut
    $fromUserId = $_SESSION['user']['id'] ?? null;
    
    // Créer une notification pour la modification du devis
    $notificationManager->notifyDevisModified(
        $devis_id,
        $code_devis,
        $clientNom,
        $fromRoleId,
        $fromUserId
    );
    
    // Si le statut a changé et est passé à "Validé"
    if ($statut_changed && $statut === 'Validé') {
        $notificationManager->notifyDevisValidated(
            $devis_id,
            $code_devis,
            $clientNom,
            $total_ttc,
            $fromRoleId,
            $fromUserId
        );
    }
    
    // Si le montant total a changé et que l'utilisateur est du service facturation
    if ($fromRoleId == 2 && $total_ttc != $initial_total_ttc) { // 2 = Facturation
        $notificationManager->notifyPricesUpdated(
            $devis_id,
            $code_devis,
            $clientNom,
            $total_ttc,
            $fromRoleId,
            $fromUserId
        );
    }
    
    // Si des produits ont été modifiés et que l'utilisateur est du bureau d'étude
    if ($produits_modifies && $fromRoleId == 1 && $nombre_produits > 0) { // 1 = Bureau d'étude
        $notificationManager->notifyProductsAdded(
            $devis_id,
            $code_devis,
            $clientNom,
            $nombre_produits,
            $fromRoleId,
            $fromUserId
        );
    }

    journaliserEvenement("Mise à jour réussie du devis #$devis_id ($code_devis)");

    // Réponse de succès
    echo json_encode([
        'success' => true, 
        'devis_id' => $devis_id, 
        'code_devis' => $code_devis,
        'message' => 'Devis mis à jour avec succès'
    ]);

} catch (Exception $e) {
    // Annuler la transaction en cas d'erreur
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }

    // Log de l'erreur
    journaliserEvenement("ERREUR lors de la mise à jour du devis : " . $e->getMessage());

    // Réponse d'erreur
    echo json_encode([
        'success' => false, 
        'message' => $e->getMessage()
    ]);
}