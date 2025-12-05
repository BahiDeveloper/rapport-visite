<?php
include_once('../config/config.php');
require_once('../classes/NotificationManager.php');

header('Content-Type: application/json');

// Fonction pour journaliser les événements
function journaliserEvenement($message, $nomFichier = 'enregistrer_devis.log') {
    $repertoireLogs = __DIR__ . '/../logs/';
    
    if (!is_dir($repertoireLogs)) {
        mkdir($repertoireLogs, 0777, true);
    }
    
    $fichierLog = $repertoireLogs . $nomFichier;
    $horodatage = date('[Y-m-d H:i:s]');
    
    file_put_contents(
        $fichierLog, 
        $horodatage . ' ' . $message . PHP_EOL, 
        FILE_APPEND
    );
}

try {
    // Récupérer les données JSON envoyées
    $json = file_get_contents('php://input');
    $rawData = json_decode($json, true);
    $data = $rawData['details'] ?? $rawData;

    journaliserEvenement("Données reçues : " . print_r($data, true));

    // Vérifier si un devis existant est fourni
    $devis_id_existant = isset($data['devis_id_existant']) && !empty($data['devis_id_existant']) ? 
                         intval($data['devis_id_existant']) : null;
    $rapport_id = isset($data['rapport_id']) ? intval($data['rapport_id']) : null;
    
    // Déterminer le client_id
    $client_id = null;
    
    // 1. Si rapport_id est fourni, récupérer le client_id du rapport
    if ($rapport_id) {
        $stmtRapport = $pdo->prepare("SELECT client_id FROM rapports WHERE id = :rapport_id");
        $stmtRapport->execute([':rapport_id' => $rapport_id]);
        $client_id = $stmtRapport->fetchColumn();
        
        if (!$client_id) {
            throw new Exception("Impossible de trouver le client associé au rapport #" . $rapport_id);
        }
    }
    
    // 2. Si pas de client_id du rapport, utiliser celui fourni directement
    if (!$client_id && isset($data['client_id']) && !empty($data['client_id'])) {
        $client_id = $data['client_id'];
        
        // Vérifier que le client existe
        $stmtCheckClient = $pdo->prepare("SELECT id FROM clients1 WHERE id = :client_id");
        $stmtCheckClient->execute([':client_id' => $client_id]);
        if (!$stmtCheckClient->fetchColumn()) {
            throw new Exception("Client #" . $client_id . " introuvable");
        }
    }
    
    // 3. Si toujours pas de client_id, utiliser les données client pour créer ou trouver un client
    if (!$client_id && isset($data['client']) && !empty($data['client'])) {
        if (!isset($data['client']['nom']) || empty($data['client']['nom'])) {
            throw new Exception('Informations du client manquantes');
        }
        
        // Gérer le client
        $queryClient = "
            INSERT INTO clients1 (
                nom, telephone, email, localisation, 
                created_at, updated_at
            ) VALUES (
                :nom, :telephone, :email, :localisation, 
                NOW(), NOW()
            ) ON DUPLICATE KEY UPDATE 
                telephone = :telephone_upd, 
                email = :email_upd, 
                localisation = :localisation_upd,
                updated_at = NOW()
        ";

        $clientParams = [
            ':nom' => trim(html_entity_decode($data['client']['nom'] ?? '')),
            ':telephone' => trim($data['client']['telephone'] ?? ''),
            ':email' => trim($data['client']['email'] ?? ''),
            ':localisation' => trim(html_entity_decode($data['client']['localisation'] ?? '')),
            ':telephone_upd' => trim($data['client']['telephone'] ?? ''),
            ':email_upd' => trim($data['client']['email'] ?? ''),
            ':localisation_upd' => trim(html_entity_decode($data['client']['localisation'] ?? ''))
        ];

        $stmtClient = $pdo->prepare($queryClient);
        $stmtClient->execute($clientParams);

        // Récupérer l'ID du client
        $stmtClientId = $pdo->prepare("SELECT id FROM clients1 WHERE nom = :nom");
        $stmtClientId->execute([':nom' => trim(html_entity_decode($data['client']['nom']))]);
        $client_id = $stmtClientId->fetchColumn();

        if (!$client_id) {
            throw new Exception("Impossible de trouver ou de créer l'ID client");
        }
    }

    if (!$client_id) {
        throw new Exception("Aucune information client disponible");
    }

    // Début de la transaction
    $pdo->beginTransaction();
    
    // Vérifier s'il existe déjà un devis pour ce rapport
    $devis_existant = false;
    if ($rapport_id && !$devis_id_existant) {
        $stmtCheck = $pdo->prepare("SELECT id, code_devis FROM devis WHERE rapport_id = :rapport_id LIMIT 1");
        $stmtCheck->execute([':rapport_id' => $rapport_id]);
        $devisInfo = $stmtCheck->fetch(PDO::FETCH_ASSOC);
        
        if ($devisInfo) {
            $devis_id_existant = $devisInfo['id'];
            $code_devis = $devisInfo['code_devis'];
            $devis_existant = true;
        }
    }
    
    // MODE MISE À JOUR
    if ($devis_id_existant || $devis_existant) {
        journaliserEvenement("Mode MISE À JOUR - Devis ID: " . $devis_id_existant);
        
        // Récupérer les informations existantes du devis
        $stmtDevisInfo = $pdo->prepare("SELECT code_devis, statut, total_ttc FROM devis WHERE id = :id");
        $stmtDevisInfo->execute([':id' => $devis_id_existant]);
        $devisInfos = $stmtDevisInfo->fetch(PDO::FETCH_ASSOC);
        
        $initial_statut = $devisInfos['statut'];
        $initial_total_ttc = $devisInfos['total_ttc'];
        $code_devis = $devisInfos['code_devis'];
        
        // Mettre à jour le devis existant
        $queryUpdate = "
            UPDATE devis SET
                date_devis = :date_devis,
                statut = :statut,
                total_ttc = :total_ttc,
                notes = :notes,
                updated_at = NOW()
            WHERE id = :devis_id
        ";
        
        $stmtUpdate = $pdo->prepare($queryUpdate);
        $stmtUpdate->execute([
            ':devis_id' => $devis_id_existant,
            ':date_devis' => $data['devis']['date_devis'] ?? date('Y-m-d'),
            ':statut' => $data['devis']['statut'] ?? 'En cours',
            ':total_ttc' => $data['devis']['total_ttc'] ?? 0,
            ':notes' => $data['devis']['notes'] ?? ''
        ]);
        
        $devis_id = $devis_id_existant;
        
        // Récupérer les lignes existantes
        $lignesExistantes = [];
        $stmtLignes = $pdo->prepare("SELECT * FROM devis_lignes WHERE devis_id = :devis_id");
        $stmtLignes->execute([':devis_id' => $devis_id]);
        while ($ligne = $stmtLignes->fetch(PDO::FETCH_ASSOC)) {
            $lignesExistantes[$ligne['ouvrage_id']] = $ligne;
        }
        
        // Marquer toutes les lignes existantes pour suppression potentielle
        $lignesAConserver = [];
        
    } else {
        // MODE CRÉATION
        journaliserEvenement("Mode CRÉATION - Nouveau devis");
        
        $code_devis = 'DV-' . date('Ymd') . '-' . sprintf('%04d', $pdo->query('SELECT COUNT(*) FROM devis')->fetchColumn() + 1);
        
        $queryInsert = "
            INSERT INTO devis (
                rapport_id, client_id, code_devis, date_devis, 
                statut, total_ttc, notes, created_at
            ) VALUES (
                :rapport_id, :client_id, :code_devis, :date_devis,
                :statut, :total_ttc, :notes, NOW()
            )
        ";
        
        $stmtInsert = $pdo->prepare($queryInsert);
        $stmtInsert->execute([
            ':rapport_id' => $rapport_id,
            ':client_id' => $client_id,
            ':code_devis' => $code_devis,
            ':date_devis' => $data['devis']['date_devis'] ?? date('Y-m-d'),
            ':statut' => $data['devis']['statut'] ?? 'Brouillon',
            ':total_ttc' => $data['devis']['total_ttc'] ?? 0,
            ':notes' => $data['devis']['notes'] ?? ''
        ]);
        
        $devis_id = $pdo->lastInsertId();
    }
    
    // Préparer les requêtes pour les ouvrages et produits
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
    
    $stmtDeleteProduits = $pdo->prepare("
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
    
    // Préparer la requête pour créer des nouveaux ouvrages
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
    
    // Tableau pour suivre les créations/modifications
    $lignesModifiees = 0;
    $produitsModifies = false;
    $nombreProduitsTotal = 0;
    
    // Traiter chaque ouvrage
    foreach ($data['ouvrages'] as $ouvrage) {
        $ouvrage_id = intval($ouvrage['id'] ?? 0);
        $ligne_id = isset($ouvrage['ligne_id']) && !empty($ouvrage['ligne_id']) ? intval($ouvrage['ligne_id']) : null;
        
        // Gérer les groupes virtuels (IDs qui commencent par "groupe-")
        if (isset($ouvrage['id']) && is_string($ouvrage['id']) && strpos($ouvrage['id'], 'groupe-') === 0) {
            journaliserEvenement("Détection d'un groupe d'ouvrages: " . $ouvrage['id']);
            
            // Créer un nouvel ouvrage pour le groupe
            $dimensions = explode('x', $ouvrage['dimensions'] ?? '0x0x0');
            $longueur = floatval($dimensions[0] ?? 0);
            $largeur = floatval($dimensions[1] ?? 0);
            $hauteur = floatval($dimensions[2] ?? 0);
            
            $stmtInsertOuvrage->execute([
                ':rapport_id' => $rapport_id,
                ':type_ouvrage' => 'Groupe: ' . ($ouvrage['type_ouvrage'] ?? 'Ouvrages groupés'),
                ':designation_ouvrage' => $ouvrage['specifications'] ?? 'Groupe d\'ouvrages',
                ':nombre' => $ouvrage['quantite'] ?? 1,
                ':longueur' => $longueur,
                ':largeur' => $largeur,
                ':hauteur' => $hauteur,
                ':observation' => 'Groupe créé automatiquement. ID source: ' . $ouvrage['id']
            ]);
            
            $ouvrage_id = $pdo->lastInsertId();
            journaliserEvenement("Nouvel ouvrage créé pour groupe: " . $ouvrage_id);
        }
        
        // Vérifier que l'ouvrage existe
        if ($ouvrage_id > 0) {
            $stmtCheckOuvrage = $pdo->prepare("SELECT id FROM ouvrages WHERE id = :ouvrage_id");
            $stmtCheckOuvrage->execute([':ouvrage_id' => $ouvrage_id]);
            if (!$stmtCheckOuvrage->fetchColumn()) {
                journaliserEvenement("Avertissement: Ouvrage #" . $ouvrage_id . " introuvable.");
                continue;
            }
        } else {
            journaliserEvenement("Avertissement: ID d'ouvrage invalide.");
            continue;
        }
        
        // Préparer les données communes
        $quantite = isset($ouvrage['quantite']) && is_numeric($ouvrage['quantite']) ? floatval($ouvrage['quantite']) : 1;
        $prix_unitaire = isset($ouvrage['prix_unitaire']) && is_numeric($ouvrage['prix_unitaire']) ? floatval($ouvrage['prix_unitaire']) : 0;
        $total_ligne = $prix_unitaire; // Le total est égal au prix unitaire (sans multiplication)
        $type_ouvrage = $ouvrage['type_ouvrage'] ?? '';
        $specifications = $ouvrage['specifications'] ?? '';
        $dimensions = $ouvrage['dimensions'] ?? '';
        
        $ligneExiste = isset($lignesExistantes[$ouvrage_id]);
        
        if ($ligneExiste) {
            // Mettre à jour la ligne existante
            $ligne_id = $lignesExistantes[$ouvrage_id]['id'];
            $lignesAConserver[$ligne_id] = true;
            
            $stmtUpdateLigne->execute([
                ':ligne_id' => $ligne_id,
                ':devis_id' => $devis_id,
                ':quantite' => $quantite,
                ':prix_unitaire' => $prix_unitaire,
                ':total_ligne' => $total_ligne,
                ':type_ouvrage' => $type_ouvrage,
                ':specifications' => $specifications,
                ':dimensions' => $dimensions
            ]);
            
            journaliserEvenement("Ligne mise à jour: ID " . $ligne_id);
        } else {
            // Insérer une nouvelle ligne
            $stmtInsertLigne->execute([
                ':devis_id' => $devis_id,
                ':ouvrage_id' => $ouvrage_id,
                ':quantite' => $quantite,
                ':prix_unitaire' => $prix_unitaire,
                ':total_ligne' => $total_ligne,
                ':type_ouvrage' => $type_ouvrage,
                ':specifications' => $specifications,
                ':dimensions' => $dimensions
            ]);
            
            $ligne_id = $pdo->lastInsertId();
            journaliserEvenement("Nouvelle ligne créée: ID " . $ligne_id);
        }
        
        $lignesModifiees++;
        
        // Traiter les produits si présents
        if (isset($ouvrage['produits']) && is_array($ouvrage['produits']) && $ligne_id) {
            // Supprimer d'abord les anciens produits
            $stmtDeleteProduits->execute([':ligne_id' => $ligne_id]);
            
            journaliserEvenement("Produits supprimés pour la ligne " . $ligne_id . ", ajout de " . count($ouvrage['produits']) . " produits");
            
            foreach ($ouvrage['produits'] as $produit) {
                // Récupérer le product_id
                $product_id = null;
                if (!empty($produit['product_id'])) {
                    $product_id = $produit['product_id'];
                } elseif (!empty($produit['id'])) {
                    $product_id = $produit['id'];
                }
                
                // Déterminer le prix unitaire
                $prix_unitaire = 0;
                if (isset($produit['prixUnitaire']) && is_numeric($produit['prixUnitaire'])) {
                    $prix_unitaire = (float)$produit['prixUnitaire'];
                } elseif (isset($produit['prix_unitaire']) && is_numeric($produit['prix_unitaire'])) {
                    $prix_unitaire = (float)$produit['prix_unitaire'];
                }
                
                // Déterminer la quantité
                $quantite = 1;
                if (isset($produit['quantite']) && is_numeric($produit['quantite'])) {
                    $quantite = (float)$produit['quantite'];
                }
                
                $total_produit = $quantite * $prix_unitaire;
                
                // Vérifier si le produit existe
                if ($product_id) {
                    $stmtCheckProduct = $pdo->prepare("SELECT id FROM products WHERE id = :id");
                    $stmtCheckProduct->execute([':id' => $product_id]);
                    $product_exists = $stmtCheckProduct->fetchColumn();
                    if (!$product_exists) {
                        $product_id = null;
                    }
                }
                
                // Si pas de product_id, chercher par nom ou créer
                if (!$product_id && !empty($produit['designation'])) {
                    // Vérifier si le produit existe par nom
                    $stmtCheckByName = $pdo->prepare("SELECT id FROM products WHERE product_name = :designation");
                    $stmtCheckByName->execute([':designation' => html_entity_decode($produit['designation'])]);
                    $product_id = $stmtCheckByName->fetchColumn();
                    
                    if (!$product_id) {
                        // Créer le produit
                        $stmtInsertProduit = $pdo->prepare("
                            INSERT INTO products (
                                product_name, unit_price, unit, category,
                                created_at, updated_at
                            ) VALUES (
                                :designation, :prix_unitaire, :unite, :category,
                                NOW(), NOW()
                            )
                        ");
                        
                        $unite = $produit['unite'] ?? 'Pièce';
                        
                        $stmtInsertProduit->execute([
                            ':designation' => html_entity_decode($produit['designation']),
                            ':prix_unitaire' => $prix_unitaire,
                            ':unite' => $unite,
                            ':category' => 1 // Catégorie par défaut
                        ]);
                        
                        $product_id = $pdo->lastInsertId();
                    }
                }
                
                if ($product_id) {
                    // Insérer le produit dans devis_ligne_produits
                    $produitParams = [
                        ':devis_ligne_id' => $ligne_id,
                        ':product_id' => $product_id,
                        ':quantite_utilisee' => $quantite,
                        ':prix_unitaire' => $prix_unitaire,
                        ':total_produit' => $total_produit
                    ];
                    
                    $stmtInsertProduit = $pdo->prepare("
                        INSERT INTO devis_ligne_produits (
                            devis_ligne_id, product_id, 
                            quantite_utilisee, prix_unitaire, total_produit
                        ) VALUES (
                            :devis_ligne_id, :product_id, 
                            :quantite_utilisee, :prix_unitaire, :total_produit
                        )
                    ");
                    
                    $stmtInsertProduit->execute($produitParams);
                    $nombreProduitsTotal++;
                    $produitsModifies = true;
                }
            }
        }
    }
    
    // Si mode mise à jour, supprimer les lignes non conservées
    if ($devis_id_existant && isset($lignesExistantes)) {
        foreach ($lignesExistantes as $ouvrage_id => $ligne) {
            if (!isset($lignesAConserver[$ligne['id']])) {
                $stmtDeleteLigne = $pdo->prepare("DELETE FROM devis_lignes WHERE id = :id");
                $stmtDeleteLigne->execute([':id' => $ligne['id']]);
                journaliserEvenement("Ligne supprimée: ID " . $ligne['id']);
            }
        }
    }
    
    // Valider la transaction
    $pdo->commit();
    
    // Créer les notifications
    $notificationManager = new NotificationManager($pdo);
    
    // Récupérer le nom du client
    $stmtClient = $pdo->prepare("SELECT nom FROM clients1 WHERE id = :client_id");
    $stmtClient->execute([':client_id' => $client_id]);
    $clientNom = $stmtClient->fetchColumn() ?: 'Client';
    
    // Définir le rôle facturation comme destinataire
    $roleFacturation = 2; // ID du rôle facturation
    $fromUserId = $_SESSION['user']['id'] ?? null;
    
    if ($devis_existant) {
        // Notification de mise à jour
        $notificationManager->notifyDevisModified(
            $devis_id,
            $code_devis,
            $clientNom,
            $roleFacturation,
            $fromUserId
        );
        
        // Si le statut a changé et est passé à "Validé"
        if (isset($initial_statut) && $initial_statut !== $data['devis']['statut'] && $data['devis']['statut'] === 'Validé') {
            $notificationManager->notifyDevisValidated(
                $devis_id,
                $code_devis,
                $clientNom,
                $data['devis']['total_ttc'] ?? 0,
                $roleFacturation,
                $fromUserId
            );
        }
        
        // Si le montant total a changé
        if (isset($initial_total_ttc) && $initial_total_ttc != $data['devis']['total_ttc'] && $_SESSION['user']['role_id'] == 2) {
            $notificationManager->notifyPricesUpdated(
                $devis_id,
                $code_devis,
                $clientNom,
                $data['devis']['total_ttc'] ?? 0,
                $roleFacturation,
                $fromUserId
            );
        }
    } else {
        // Notification de création
        $notificationManager->notifyNewDevis(
            $devis_id,
            $code_devis,
            $clientNom,
            $roleFacturation,
            $fromUserId
        );
    }
    
    // Si des produits ont été ajoutés
    if ($produitsModifies && $nombreProduitsTotal > 0) {
        $notificationManager->notifyProductsAdded(
            $devis_id,
            $code_devis,
            $clientNom,
            $nombreProduitsTotal,
            $roleFacturation,
            $fromUserId
        );
    }
    
    journaliserEvenement("Processus terminé avec succès pour le devis #$devis_id ($code_devis)");
    
    // Réponse de succès
    echo json_encode([
        'success' => true, 
        'devis_id' => $devis_id, 
        'code_devis' => $code_devis,
        'is_update' => $devis_existant
    ]);

} catch (Exception $e) {
    // Annuler la transaction en cas d'erreur
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }

    // Log de l'erreur
    journaliserEvenement("ERREUR : " . $e->getMessage());

    // Réponse d'erreur
    echo json_encode([
        'success' => false, 
        'message' => $e->getMessage()
    ]);
}
?>