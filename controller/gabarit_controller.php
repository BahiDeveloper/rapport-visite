<?php
// controller/gabarit_controller.php
session_start();
require_once('../config/config.php');
header('Content-Type: application/json');

// Vérifier l'authentification
if (!isset($_SESSION['user'])) {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'Non autorisé']);
    exit;
}

$action = $_GET['action'] ?? '';

switch ($action) {
    case 'list':
        getGabarits();
        break;
        
    case 'get':
        getGabarit();
        break;
        
    case 'create':
        createGabarit();
        break;
        
    case 'update':
        updateGabarit();
        break;
        
    case 'delete':
        deleteGabarit();
        break;
        
    case 'load':
        loadGabaritProduits();
        break;
        
    default:
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'Action non valide']);
}

function getGabarits() {
    global $pdo;
    
    try {
        $search = $_GET['search'] ?? '';
        $type = $_GET['type'] ?? '';
        
        $query = "
            SELECT 
                g.*,
                u.name as created_by_name,
                COUNT(DISTINCT gp.id) as nombre_produits
            FROM gabarits g
            LEFT JOIN users u ON g.created_by = u.id
            LEFT JOIN gabarit_produits gp ON g.id = gp.gabarit_id
            WHERE 1=1
        ";
        
        $params = [];
        
        if (!empty($search)) {
            $query .= " AND (g.nom LIKE :search OR g.description LIKE :search OR g.specifications LIKE :search)";
            $params[':search'] = '%' . $search . '%';
        }
        
        if (!empty($type)) {
            $query .= " AND g.type_ouvrage = :type";
            $params[':type'] = $type;
        }
        
        $query .= " GROUP BY g.id ORDER BY g.created_at DESC";
        
        $stmt = $pdo->prepare($query);
        foreach ($params as $key => $value) {
            $stmt->bindValue($key, $value);
        }
        $stmt->execute();
        
        $gabarits = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        echo json_encode(['success' => true, 'gabarits' => $gabarits]);
        
    } catch (Exception $e) {
        error_log("Erreur getGabarits: " . $e->getMessage());
        echo json_encode(['success' => false, 'message' => 'Erreur lors de la récupération des gabarits']);
    }
}

function getGabarit() {
    global $pdo;

    $id = isset($_GET['id']) ? intval($_GET['id']) : 0;

    if ($id <= 0) {
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'ID de gabarit invalide']);
        return;
    }

    try {
        // Récupérer le gabarit
        $query = "SELECT * FROM gabarits WHERE id = :id";
        $stmt = $pdo->prepare($query);
        $stmt->bindParam(':id', $id, PDO::PARAM_INT);
        $stmt->execute();
        $gabarit = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$gabarit) {
            http_response_code(404);
            echo json_encode(['success' => false, 'message' => 'Gabarit non trouvé']);
            return;
        }
        
        // Récupérer les produits du gabarit
        $query = "
            SELECT
                gp.*,
                p.product_name as designation,
                p.unit as unite,
                COALESCE(p.prix_moyen, p.unit_price) as prix_moyen_actuel
            FROM gabarit_produits gp
            JOIN products p ON gp.product_id = p.id
            WHERE gp.gabarit_id = :gabarit_id
            ORDER BY gp.ordre, gp.id
        ";
        
        $stmt = $pdo->prepare($query);
        $stmt->bindParam(':gabarit_id', $id, PDO::PARAM_INT);
        $stmt->execute();
        $produits = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        echo json_encode([
            'success' => true,
            'gabarit' => $gabarit,
            'produits' => $produits
        ]);
        
    } catch (Exception $e) {
        error_log("Erreur getGabarit: " . $e->getMessage());
        http_response_code(500);
        echo json_encode(['success' => false, 'message' => 'Erreur lors de la récupération du gabarit']);
    }
}

function createGabarit() {
    global $pdo;
    
    try {
        $data = json_decode(file_get_contents('php://input'), true);
        
        // Validation
        if (empty($data['nom']) || empty($data['type_ouvrage'])) {
            echo json_encode(['success' => false, 'message' => 'Nom et type d\'ouvrage requis']);
            return;
        }
        
        $pdo->beginTransaction();
        
        // Créer le gabarit
        $query = "
            INSERT INTO gabarits (nom, type_ouvrage, specifications, dimensions, description, created_by)
            VALUES (:nom, :type_ouvrage, :specifications, :dimensions, :description, :created_by)
        ";
        
        $stmt = $pdo->prepare($query);
        $stmt->execute([
            ':nom' => $data['nom'],
            ':type_ouvrage' => $data['type_ouvrage'],
            ':specifications' => $data['specifications'] ?? '',
            ':dimensions' => $data['dimensions'] ?? '',
            ':description' => $data['description'] ?? '',
            ':created_by' => $_SESSION['user']['id']
        ]);
        
        $gabarit_id = $pdo->lastInsertId();
        
        // Ajouter les produits
        if (!empty($data['produits'])) {
            $query = "
                INSERT INTO gabarit_produits (gabarit_id, product_id, quantite_defaut, prix_moyen, ordre)
                VALUES (:gabarit_id, :product_id, :quantite_defaut, :prix_moyen, :ordre)
            ";
            
            $stmt = $pdo->prepare($query);
            
            foreach ($data['produits'] as $index => $produit) {
                if (!empty($produit['product_id'])) {
                    $prix = $produit['prix_moyen'] ?? $produit['prixUnitaire'] ?? 0;
                    $stmt->execute([
                        ':gabarit_id' => $gabarit_id,
                        ':product_id' => $produit['product_id'],
                        ':quantite_defaut' => $produit['quantite_defaut'] ?? 1,
                        ':prix_moyen' => $prix,
                        ':ordre' => $index
                    ]);
                }
            }
        }
        
        $pdo->commit();
        
        echo json_encode([
            'success' => true,
            'message' => 'Gabarit créé avec succès',
            'gabarit_id' => $gabarit_id
        ]);
        
    } catch (Exception $e) {
        $pdo->rollBack();
        error_log("Erreur createGabarit: " . $e->getMessage() . "\n" . $e->getTraceAsString());
        echo json_encode(['success' => false, 'message' => 'Erreur lors de la création du gabarit: ' . $e->getMessage()]);
    }
}

function updateGabarit() {
    global $pdo;
    
    try {
        $data = json_decode(file_get_contents('php://input'), true);
        $gabarit_id = $data['id'] ?? 0;
        
        if (!$gabarit_id) {
            echo json_encode(['success' => false, 'message' => 'ID du gabarit requis']);
            return;
        }
        
        $pdo->beginTransaction();
        
        // Mettre à jour le gabarit
        $query = "
            UPDATE gabarits 
            SET nom = :nom,
                type_ouvrage = :type_ouvrage,
                specifications = :specifications,
                dimensions = :dimensions,
                description = :description
            WHERE id = :id
        ";
        
        $stmt = $pdo->prepare($query);
        $stmt->execute([
            ':nom' => $data['nom'],
            ':type_ouvrage' => $data['type_ouvrage'],
            ':specifications' => $data['specifications'] ?? '',
            ':dimensions' => $data['dimensions'] ?? '',
            ':description' => $data['description'] ?? '',
            ':id' => $gabarit_id
        ]);
        
        // Supprimer les anciens produits
        $query = "DELETE FROM gabarit_produits WHERE gabarit_id = :gabarit_id";
        $stmt = $pdo->prepare($query);
        $stmt->execute([':gabarit_id' => $gabarit_id]);
        
        // Ajouter les nouveaux produits
        if (!empty($data['produits'])) {
            $query = "
                INSERT INTO gabarit_produits (gabarit_id, product_id, quantite_defaut, prix_moyen, ordre)
                VALUES (:gabarit_id, :product_id, :quantite_defaut, :prix_moyen, :ordre)
            ";
            
            $stmt = $pdo->prepare($query);
            
            foreach ($data['produits'] as $index => $produit) {
                if (!empty($produit['product_id'])) {
                    $prix = $produit['prix_moyen'] ?? $produit['prixUnitaire'] ?? 0;
                    $stmt->execute([
                        ':gabarit_id' => $gabarit_id,
                        ':product_id' => $produit['product_id'],
                        ':quantite_defaut' => $produit['quantite_defaut'] ?? 1,
                        ':prix_moyen' => $prix,
                        ':ordre' => $index
                    ]);
                }
            }
        }
        
        $pdo->commit();
        
        echo json_encode([
            'success' => true,
            'message' => 'Gabarit mis à jour avec succès'
        ]);
        
    } catch (Exception $e) {
        $pdo->rollBack();
        error_log("Erreur updateGabarit: " . $e->getMessage());
        echo json_encode(['success' => false, 'message' => 'Erreur lors de la mise à jour du gabarit']);
    }
}

function deleteGabarit() {
    global $pdo;
    
    $id = $_GET['id'] ?? 0;
    
    try {
        $query = "DELETE FROM gabarits WHERE id = :id";
        $stmt = $pdo->prepare($query);
        $stmt->execute([':id' => $id]);
        
        echo json_encode([
            'success' => true,
            'message' => 'Gabarit supprimé avec succès'
        ]);
        
    } catch (Exception $e) {
        error_log("Erreur deleteGabarit: " . $e->getMessage());
        echo json_encode(['success' => false, 'message' => 'Erreur lors de la suppression du gabarit']);
    }
}

function loadGabaritProduits() {
    global $pdo;
    
    $gabarit_id = $_GET['gabarit_id'] ?? 0;
    
    try {
        $query = "
            SELECT
                gp.*,
                p.product_name as designation,
                p.unit as unite,
                COALESCE(p.prix_moyen, p.unit_price) as prix_moyen
            FROM gabarit_produits gp
            JOIN products p ON gp.product_id = p.id
            WHERE gp.gabarit_id = :gabarit_id
            ORDER BY gp.ordre, gp.id
        ";
        
        $stmt = $pdo->prepare($query);
        $stmt->bindParam(':gabarit_id', $gabarit_id, PDO::PARAM_INT);
        $stmt->execute();
        $produits = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        // Formatter les produits pour correspondre au format attendu
        $produits_formattes = [];
        foreach ($produits as $produit) {
            $produits_formattes[] = [
                'id' => $produit['product_id'],
                'designation' => $produit['designation'],
                'quantite' => $produit['quantite_defaut'],
                'unite' => $produit['unite'],
                'prixUnitaire' => $produit['prix_moyen']
            ];
        }
        
        echo json_encode([
            'success' => true,
            'produits' => $produits_formattes
        ]);
        
    } catch (Exception $e) {
        error_log("Erreur loadGabaritProduits: " . $e->getMessage());
        echo json_encode(['success' => false, 'message' => 'Erreur lors du chargement des produits du gabarit']);
    }
}
?>