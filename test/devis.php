<?php
session_start();

include_once('config/config.php');

if (!isset($_SESSION['user'])) {
    header('Location: login.php');
    exit;
}

$isFacturation = ($_SESSION['user']['role_id'] ?? 0) == 2;
$isBureauEtude = ($_SESSION['user']['role_id'] ?? 0) == 1;
$roleClass = $isBureauEtude ? 'bureau_etude' : ($isFacturation ? 'facturation' : 'admin');

// Récupérer l'ID du rapport si présent dans l'URL
$rapport_id = isset($_GET['rapport_id']) ? intval($_GET['rapport_id']) : 0;
$client_info = null;
$ouvrages = [];
$code_projet = date('P') . '-' . date('m-y') . '-V0-M'; // Code par défaut si aucun rapport n'est sélectionné

// Variables pour le devis existant
$devis_existant_rapport = null;
$devis_id_existant = null;

// Si un rapport_id est fourni, récupérer les informations du rapport et du client
if ($rapport_id > 0) {
    try {
        // Récupérer les informations du rapport et du client
        $query = "
            SELECT 
                r.id,
                r.code_projet,
                r.client_id,
                c.nom as nom_client,
                c.telephone,
                c.email,
                c.localisation
            FROM rapports r
            JOIN clients1 c ON r.client_id = c.id
            WHERE r.id = :rapport_id
        ";

        $stmt = $pdo->prepare($query);
        $stmt->bindParam(':rapport_id', $rapport_id, PDO::PARAM_INT);
        $stmt->execute();
        $rapport_data = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($rapport_data) {
            $client_info = [
                'id' => $rapport_data['client_id'],
                'nom' => $rapport_data['nom_client'],
                'telephone' => $rapport_data['telephone'],
                'email' => $rapport_data['email'],
                'localisation' => $rapport_data['localisation']
            ];

            $code_projet = $rapport_data['code_projet'];

            // Vérifier s'il existe déjà un devis pour ce rapport
            $query_devis_existant = "
                SELECT d.*, 
                       COUNT(dl.id) as nombre_lignes,
                       COUNT(DISTINCT dlp.id) as nombre_produits
                FROM devis d
                LEFT JOIN devis_lignes dl ON dl.devis_id = d.id
                LEFT JOIN devis_ligne_produits dlp ON dlp.devis_ligne_id = dl.id
                WHERE d.rapport_id = :rapport_id
                GROUP BY d.id
                LIMIT 1
            ";

            $stmt_devis = $pdo->prepare($query_devis_existant);
            $stmt_devis->bindParam(':rapport_id', $rapport_id, PDO::PARAM_INT);
            $stmt_devis->execute();
            $devis_existant_rapport = $stmt_devis->fetch(PDO::FETCH_ASSOC);

            if ($devis_existant_rapport) {
                $devis_id_existant = $devis_existant_rapport['id'];

                // Charger les lignes de devis existantes avec leurs ouvrages et produits
                $query_lignes = "
                    SELECT 
                        dl.id as ligne_id,
                        dl.quantite,
                        dl.prix_unitaire,
                        dl.total_ligne,
                        dl.type_ouvrage,
                        dl.specifications,
                        dl.dimensions,
                        o.id as ouvrage_id,
                        o.designation_ouvrage,
                        o.nombre,
                        o.longueur,
                        o.largeur,
                        o.hauteur
                    FROM devis_lignes dl
                    JOIN ouvrages o ON dl.ouvrage_id = o.id
                    WHERE dl.devis_id = :devis_id
                ";

                $stmt_lignes = $pdo->prepare($query_lignes);
                $stmt_lignes->bindParam(':devis_id', $devis_id_existant, PDO::PARAM_INT);
                $stmt_lignes->execute();
                $lignes_existantes = $stmt_lignes->fetchAll(PDO::FETCH_ASSOC);

                // Convertir les lignes en format ouvrages
                if (!empty($lignes_existantes)) {
                    $ouvrages = [];
                    foreach ($lignes_existantes as $ligne) {
                        $ouvrage = [
                            'id' => $ligne['ouvrage_id'],
                            'ligne_id' => $ligne['ligne_id'],
                            'type_ouvrage' => $ligne['type_ouvrage'],
                            'specifications' => $ligne['specifications'],
                            'quantite' => $ligne['quantite'],
                            'dimensions' => $ligne['dimensions'],
                            'prix_total' => $ligne['prix_unitaire']
                        ];
                        $ouvrages[] = $ouvrage;
                    }
                }

                // Utiliser les données du devis existant
                $code_projet = $devis_existant_rapport['code_devis'];
            } else {
                // Si pas de devis existant, charger les ouvrages du rapport
                $query_ouvrages = "
                    SELECT 
                        o.id,
                        o.type_ouvrage,
                        o.designation_ouvrage as specifications,
                        o.nombre as quantite,
                        CONCAT(o.longueur, 'x', o.largeur, 'x', o.hauteur) as dimensions,
                        COALESCE(SUM(p.unit_price * dlp.quantite_utilisee), 0) as prix_total
                    FROM ouvrages o
                    LEFT JOIN devis_ligne_produits dlp ON dlp.devis_ligne_id IN (
                        SELECT id FROM devis_lignes WHERE ouvrage_id = o.id
                    )
                    LEFT JOIN products p ON p.id = dlp.product_id
                    WHERE o.rapport_id = :rapport_id
                    GROUP BY o.id, o.type_ouvrage, o.designation_ouvrage, o.nombre, o.longueur, o.largeur, o.hauteur
                ";

                $stmt_ouvrages = $pdo->prepare($query_ouvrages);
                $stmt_ouvrages->bindParam(':rapport_id', $rapport_id, PDO::PARAM_INT);
                $stmt_ouvrages->execute();
                $ouvrages = $stmt_ouvrages->fetchAll(PDO::FETCH_ASSOC);
            }
        }
    } catch (PDOException $e) {
        error_log("Erreur lors de la récupération des données du rapport: " . $e->getMessage());
    }
}

// Notifications
require_once('classes/NotificationManager.php');
$notificationManager = new NotificationManager($pdo);

// Récupérer le rôle de l'utilisateur
$userRole = $_SESSION['user']['role_id'] ?? 0;
$userId = $_SESSION['user']['id'] ?? 0;

// Compter les notifications non lues
$unreadCount = $notificationManager->countUnreadNotifications($userRole, $userId);

// Récupérer les 5 dernières notifications
$recentNotifications = $notificationManager->getNotificationsForRole($userRole, $userId, 5, 0, false);
?>

<!DOCTYPE html>
<html lang="fr">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Création de Devis - DYM</title>
    <!-- Bootstrap CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Bootstrap Icons -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css" rel="stylesheet">
    <!-- Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">

    <script src="https://code.jquery.com/jquery-3.6.4.min.js"></script>
    <script src="https://code.jquery.com/ui/1.13.2/jquery-ui.min.js"></script>
    <link rel="stylesheet" href="https://code.jquery.com/ui/1.13.2/themes/base/jquery-ui.css">

    <style>
        :root {
            --primary: #000000;
            /* Noir principal */
            --secondary: #333333;
            /* Gris foncé */
            --accent: #666666;
            /* Gris moyen */
            --light: #f5f5f5;
            /* Blanc cassé */
            --dark: #121212;
            /* Noir profond */
            --success: #28a745;
            /* Vert */
            --danger: #dc3545;
            /* Rouge */
            --warning: #ffc107;
            /* Jaune */
            --info: #17a2b8;
            /* Bleu */
        }

        body {
            background-color: #ffffff;
            font-family: 'Poppins', sans-serif;
            color: var(--dark);
        }

        .navbar {
            background: linear-gradient(to right, #000000, #333333);
            box-shadow: 0 4px 20px rgba(0, 0, 0, 0.15);
            padding: 0.8rem 1.5rem;
        }

        .navbar-brand {
            display: flex;
            align-items: center;
            font-weight: 600;
            font-size: 1.4rem;
            color: white !important;
        }

        .logo-site {
            max-width: 100px;
            margin-right: 15px;
        }

        .card-header {
            background: linear-gradient(135deg, var(--primary), var(--secondary));
            color: white;
        }

        .table-hover tbody tr:hover {
            background-color: #f1f4f7;
            cursor: pointer;
        }

        .btn-action {
            margin-right: 5px;
        }

        .modal-lg {
            max-width: 90%;
        }

        .btn {
            border-radius: 50px;
            padding: 0.6rem 1.5rem;
            font-weight: 500;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            transition: all 0.3s ease;
            box-shadow: 0 4px 10px rgba(0, 0, 0, 0.1);
        }

        .btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 6px 15px rgba(0, 0, 0, 0.15);
        }

        .btn-primary {
            background: linear-gradient(135deg, var(--primary), var(--secondary));
            border: none;
        }

        .btn-success {
            background: linear-gradient(135deg, var(--success), #34ce57);
            border: none;
        }

        .btn-danger {
            background: linear-gradient(135deg, var(--danger), #f56c6c);
            border: none;
        }

        .card {
            border: none;
            border-radius: 15px;
            overflow: hidden;
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.08);
            transition: transform 0.3s ease, box-shadow 0.3s ease;
            margin-bottom: 20px;
        }

        .form-control,
        .form-select {
            border-radius: 8px;
            padding: 10px 15px;
            border: 1px solid #e0e0e0;
            transition: all 0.3s;
        }

        .form-control:focus,
        .form-select:focus {
            box-shadow: 0 0 0 0.2rem rgba(0, 0, 0, 0.1);
            border-color: var(--secondary);
        }

        .table {
            border-radius: 10px;
            overflow: hidden;
            box-shadow: 0 0 15px rgba(0, 0, 0, 0.05);
        }

        .table thead th {
            background-color: var(--light);
            color: var(--dark);
            font-weight: 600;
        }

        /* Style pour les champs grisés et non modifiables */
        .prix-grise {
            background-color: #f0f0f0 !important;
            cursor: not-allowed;
        }

        /* Ajouter à la section style */
        body.role-bureau-etude .prix-unitaire,
        body.role-bureau-etude .total-ligne,
        body.role-bureau-etude #totalTTC {
            filter: blur(5px);
            user-select: none;
            color: transparent !important;
            text-shadow: 0 0 8px rgba(0, 0, 0, 0.5);
        }

        body.modal-open {
            overflow: visible !important;
            padding-right: 0 !important;
        }

        .modal-backdrop {
            display: none !important;
        }

        .is-invalid {
            border-color: red;
            box-shadow: 0 0 0 0.2rem rgba(255, 0, 0, 0.25);
        }

        /* Remplacer les sélecteurs existants par : */
        body.role-bureau_etude .prix-unitaire,
        body.role-bureau_etude .total-ligne,
        body.role-bureau_etude #totalTTC,
        body.role-bureau_etude .prix-unitaire-produit,
        body.role-bureau_etude .total-produit,
        body.role-bureau_etude #totalProduits {
            filter: blur(5px);
            user-select: none;
            color: transparent !important;
            text-shadow: 0 0 8px rgba(0, 0, 0, 0.5);
        }

        /* Alternative plus radicale : remplacer par des astérisques */
        body.role-bureau_etude .prix-unitaire::before,
        body.role-bureau_etude .total-ligne::before,
        body.role-bureau_etude .prix-unitaire-produit::before,
        body.role-bureau_etude .total-produit::before {
            content: "***";
            display: inline-block;
            color: #888;
        }

        .badge-devis-existant {
            background-color: var(--warning);
            color: var(--dark);
            padding: 0.5rem 1rem;
            border-radius: 25px;
            font-weight: 500;
        }

        /* style mobile */
    </style>

    <script>
        document.addEventListener('DOMContentLoaded', function() {
            // Vérifier si l'élément body existe avant d'accéder à ses propriétés
            if (document.body) {
                const userRole = '<?php echo $_SESSION["user"]["role_id"] == 1 ? "bureau_etude" : ($_SESSION["user"]["role_id"] == 2 ? "facturation" : "admin"); ?>';
                document.body.classList.add('role-' + userRole);
            }
        });
    </script>
</head>

<body>
    <!-- Navbar -->
    <?php include('includes/navbar.php'); ?>

    <div class="container-fluid py-4">
        <div class="row">
            <div class="col-12">
                <div class="card shadow-sm">
                    <div class="card-header d-flex justify-content-between align-items-center">
                        <h5 class="mb-0">
                            <i class="fas fa-file-earmark-text me-2"></i>
                            <?php if ($devis_existant_rapport): ?>
                                Modification du Devis #<?php echo $devis_existant_rapport['code_devis']; ?>
                            <?php else: ?>
                                Création de Devis
                            <?php endif; ?>
                            <?php if ($rapport_id > 0): ?>
                                <span class="badge bg-light text-dark">Basé sur le rapport #<?php echo $rapport_id; ?></span>
                            <?php endif; ?>
                        </h5>
                        <div>
                            <button class="btn btn-light btn-sm" data-bs-toggle="modal" data-bs-target="#clientModal">
                                <i class="fas fa-person me-1"></i>Détails Client
                            </button>
                            <?php if ($devis_existant_rapport): ?>
                                <a href="controller/generer_devis_pdf.php?id=<?php echo $devis_id_existant; ?>" target="_blank" class="btn btn-info btn-sm">
                                    <i class="fas fa-file-pdf me-1"></i>Voir PDF
                                </a>
                            <?php endif; ?>
                            <button class="btn btn-success btn-sm" id="enregistrerDevis">
                                <i class="fas fa-save me-1"></i>
                                <?php echo $devis_existant_rapport ? 'Enregistrer les modifications' : 'Enregistrer le Devis'; ?>
                            </button>
                        </div>
                    </div>
                    <div class="card-body">
                        <?php if ($devis_existant_rapport): ?>
                            <div class="alert alert-info alert-dismissible fade show" role="alert">
                                <strong>Information :</strong> Un devis existe déjà pour ce rapport. Les modifications seront appliquées au devis existant.
                                <br><small>Dernière modification : <?php echo date('d/m/Y H:i', strtotime($devis_existant_rapport['updated_at'])); ?></small>
                                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                            </div>
                        <?php endif; ?>

                        <!-- Champ caché pour l'ID du devis existant -->
                        <input type="hidden" id="devisIdExistant" value="<?php echo $devis_id_existant ?? ''; ?>">

                        <?php if (!empty($ouvrages)): ?>
                            <div class="card mb-3">
                                <div class="card-header bg-secondary text-white">
                                    <h5><i class="fas fa-collection"></i> Sélection multiple d'ouvrages</h5>
                                </div>
                                <div class="card-body">
                                    <div class="row">
                                        <div class="col-md-8">
                                            <select class="form-select" id="selectMultiOuvrages" multiple size="5">
                                                <?php foreach ($ouvrages as $ouvrage): ?>
                                                    <option value="<?php echo $ouvrage['id']; ?>">
                                                        <?php echo htmlspecialchars($ouvrage['type_ouvrage'] . ' - ' . $ouvrage['specifications']); ?>
                                                    </option>
                                                <?php endforeach; ?>
                                            </select>
                                        </div>
                                        <div class="col-md-4 d-flex align-items-center">
                                            <button class="btn btn-primary" id="btnGroupOuvrages">
                                                <i class="fas fa-collection"></i> Grouper les ouvrages
                                            </button>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        <?php endif; ?>

                        <!-- Informations du Projet -->
                        <div class="row mb-3">
                            <div class="col-md-4">
                                <label class="form-label">Code Projet</label>
                                <input type="text" class="form-control" id="codeProjet" value="<?php echo htmlspecialchars($code_projet); ?>" readonly>
                            </div>
                            <div class="col-md-4">
                                <label class="form-label">Date</label>
                                <input type="date" class="form-control" id="dateDevis" value="<?php echo $devis_existant_rapport ? $devis_existant_rapport['date_devis'] : date('Y-m-d'); ?>">
                            </div>
                            <div class="col-md-4">
                                <label class="form-label">Statut</label>
                                <select class="form-select" id="statutDevis">
                                    <option <?php echo ($devis_existant_rapport && $devis_existant_rapport['statut'] == 'En cours') ? 'selected' : ''; ?>>En cours</option>
                                    <option <?php echo ($devis_existant_rapport && $devis_existant_rapport['statut'] == 'Brouillon') ? 'selected' : ''; ?>>Brouillon</option>
                                    <option <?php echo ($devis_existant_rapport && $devis_existant_rapport['statut'] == 'Validé') ? 'selected' : ''; ?>>Validé</option>
                                    <option <?php echo ($devis_existant_rapport && $devis_existant_rapport['statut'] == 'Archivé') ? 'selected' : ''; ?>>Archivé</option>
                                </select>
                            </div>
                        </div>

                        <!-- Tableau des Ouvrages -->
                        <div class="table-responsive">
                            <table class="table table-hover table-bordered" id="ouvragesTable">
                                <thead class="table-light">
                                    <tr>
                                        <th>Type Ouvrage</th>
                                        <th>Spécificité</th>
                                        <th>Quantité</th>
                                        <th>Dimensions</th>
                                        <th>Prix Moyen</th>
                                        <th>Total</th>
                                        <th>Actions</th>
                                    </tr>
                                </thead>
                                <tbody id="ouvragesTableBody">
                                    <?php if (!empty($ouvrages)): ?>
                                        <?php foreach ($ouvrages as $ouvrage): ?>
                                            <tr data-ouvrage-id="<?php echo $ouvrage['id']; ?>" <?php echo isset($ouvrage['ligne_id']) ? 'data-ligne-id="' . $ouvrage['ligne_id'] . '"' : ''; ?>>
                                                <td>
                                                    <select class="form-select form-select-sm type-ouvrage" disabled>
                                                        <option selected><?php echo htmlspecialchars($ouvrage['type_ouvrage']); ?></option>
                                                    </select>
                                                </td>
                                                <td>
                                                    <input type="text" class="form-control form-control-sm specifications"
                                                        value="<?php echo htmlspecialchars($ouvrage['specifications']); ?>" readonly>
                                                </td>
                                                <td>
                                                    <input type="number" class="form-control form-control-sm quantite"
                                                        value="<?php echo htmlspecialchars($ouvrage['quantite']); ?>" readonly>
                                                </td>
                                                <td>
                                                    <input type="text" class="form-control form-control-sm dimensions"
                                                        value="<?php echo htmlspecialchars($ouvrage['dimensions']); ?>" readonly>
                                                </td>
                                                <td>
                                                    <input type="<?php echo $isFacturation ? 'number' : 'text'; ?>" class="form-control form-control-sm prix-unitaire prix-grise"
                                                        value="<?php echo $isFacturation ? number_format($ouvrage['prix_total'], 2, '.', '') : '***'; ?>"
                                                        readonly>
                                                </td>
                                                <td class="total-ligne">
                                                    <?php echo $isFacturation ? number_format($ouvrage['prix_total'] * $ouvrage['quantite'], 2, '.', '') . ' F CFA' : '***'; ?>
                                                </td>
                                                <td>
                                                    <button class="btn btn-primary btn-sm btn-action btn-details-produits"
                                                        data-ouvrage-id="<?php echo $ouvrage['id']; ?>"
                                                        <?php echo isset($ouvrage['ligne_id']) ? 'data-ligne-id="' . $ouvrage['ligne_id'] . '"' : ''; ?>>
                                                        <i class="fas fa-list"></i> Détails Produits
                                                    </button>
                                                </td>
                                            </tr>
                                        <?php endforeach; ?>
                                    <?php else: ?>
                                        <!-- Ligne par défaut si aucun ouvrage n'est récupéré -->
                                        <tr>
                                            <td>
                                                <select class="form-select form-select-sm type-ouvrage" onchange="toggleAutreTypeInput(this)">
                                                    <option>Pergola</option>
                                                    <option>Auvent</option>
                                                    <option>Portillon</option>
                                                    <option>Autre</option>
                                                </select>
                                                <input type="text" class="form-control form-control-sm autre-type-input mt-1" style="display:none;" placeholder="Précisez le type d'ouvrage">
                                            </td>
                                            <td>
                                                <input type="text" class="form-control form-control-sm specifications" placeholder="Spécificités">
                                            </td>
                                            <td>
                                                <input type="number" class="form-control form-control-sm quantite" value="1" min="1">
                                            </td>
                                            <td>
                                                <input type="text" class="form-control form-control-sm dimensions" placeholder="L x l x H">
                                            </td>
                                            <td>
                                                <input type="number" class="form-control form-control-sm prix-unitaire" value="0" min="0" step="0.01">
                                            </td>
                                            <td class="total-ligne">0 F CFA</td>
                                            <td>
                                                <button class="btn btn-primary btn-sm btn-action btn-details-produits">
                                                    <i class="fas fa-list"></i>
                                                </button>
                                                <button class="btn btn-danger btn-sm btn-action btn-supprimer-ouvrage">
                                                    <i class="fas fa-trash"></i>
                                                </button>
                                            </td>
                                        </tr>
                                    <?php endif; ?>
                                </tbody>
                                <tfoot>
                                    <tr>
                                        <td colspan="7">
                                            <button class="btn btn-outline-primary" id="ajouterOuvrage">
                                                <i class="fas fa-plus"></i> Ajouter un Ouvrage
                                            </button>
                                        </td>
                                    </tr>
                                </tfoot>
                            </table>
                        </div>

                        <!-- Résumé du Devis -->
                        <div class="row mt-3">
                            <div class="col-md-6">
                                <div class="card">
                                    <div class="card-body">
                                        <h6 class="card-title">Notes</h6>
                                        <textarea class="form-control" rows="4" id="notesDevis" placeholder="Ajouter des notes ou commentaires"><?php echo $devis_existant_rapport ? htmlspecialchars($devis_existant_rapport['notes']) : ''; ?></textarea>
                                    </div>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="card">
                                    <div class="card-body">
                                        <hr>
                                        <div class="d-flex justify-content-between">
                                            <h6>Total </h6>
                                            <h5 id="totalTTC" class="text-primary">
                                                <?php echo $devis_existant_rapport ? number_format($devis_existant_rapport['total_ttc'], 2, '.', ' ') . ' F CFA' : '0 F CFA'; ?>
                                            </h5>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Modal Détails Client -->
    <div class="modal fade" id="clientModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Détails du Client</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <input type="hidden" id="clientId" value="<?php echo htmlspecialchars($client_info['id'] ?? ''); ?>">
                    <div class="row mb-3">
                        <div class="col-4"><strong>Nom:</strong></div>
                        <div class="col-8"><?php echo htmlspecialchars($client_info['nom'] ?? ''); ?></div>
                    </div>
                    <div class="row mb-3">
                        <div class="col-4"><strong>Téléphone:</strong></div>
                        <div class="col-8"><?php echo htmlspecialchars($client_info['telephone'] ?? ''); ?></div>
                    </div>
                    <div class="row mb-3">
                        <div class="col-4"><strong>Email:</strong></div>
                        <div class="col-8"><?php echo htmlspecialchars($client_info['email'] ?? ''); ?></div>
                    </div>
                    <div class="row mb-3">
                        <div class="col-4"><strong>Localisation:</strong></div>
                        <div class="col-8"><?php echo htmlspecialchars($client_info['localisation'] ?? ''); ?></div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Fermer</button>
                </div>
            </div>
        </div>
    </div>

    <!-- Modal Détails Produits -->
    <div class="modal fade" id="produitModal" tabindex="-1">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Détails des Produits pour l'Ouvrage</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <table class="table table-bordered table-striped" id="produitTable">
                        <thead>
                            <tr>
                                <th>Désignation</th>
                                <th>Quantité</th>
                                <th>Unité</th>
                                <th>Prix Moyen</th>
                                <th>Total</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody id="produitTableBody">
                            <!-- Les produits seront chargés dynamiquement ici -->
                        </tbody>
                        <tfoot>
                            <tr>
                                <td colspan="6">
                                    <button class="btn btn-outline-primary btn-sm" id="ajouterProduit">
                                        <i class="fas fa-plus"></i> Ajouter un Produit
                                    </button>
                                </td>
                            </tr>
                        </tfoot>
                    </table>
                    <div class="d-flex justify-content-between mt-3">
                        <strong>Total Produits :</strong>
                        <span id="totalProduits">0 F CFA</span>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" id="fermerProduitModal" data-bs-dismiss="modal">Fermer</button>
                    <button type="button" class="btn btn-primary" id="validerProduits">Valider</button>
                </div>
            </div>
        </div>
    </div>


    <script src="https://cdn.jsdelivr.net/npm/@popperjs/core@2.11.6/dist/umd/popper.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.min.js"></script>
    <script src="https://code.jquery.com/jquery-3.6.4.min.js"></script>
    <script src="https://code.jquery.com/ui/1.13.2/jquery-ui.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <!-- script personnalisé -->
    <script src="assets/js/products_autocomplete.js"></script>
    <script src="assets/js/ouvrage-products-manager.js"></script>
    <script src="assets/js/produit-helpers.js"></script>

    <!-- Script personnalisé -->
    <script>
        // Ajoutez ce code au début de votre section script, en dehors de tout autre bloc
        function updateTotaux() {
            let totalTTC = 0;

            document.querySelectorAll('#ouvragesTableBody tr').forEach(row => {
                const quantite = parseFloat(row.querySelector('.quantite').value) || 0;
                const prixUnitaire = parseFloat(row.querySelector('.prix-unitaire').value) || 0;
                const totalLigne = quantite * prixUnitaire;

                const totalLigneElement = row.querySelector('.total-ligne');
                if (totalLigneElement) {
                    totalLigneElement.textContent = totalLigne.toLocaleString('fr-FR', {
                        style: 'currency',
                        currency: 'XOF',
                        minimumFractionDigits: 0
                    });
                }

                totalTTC += totalLigne;
            });

            // Mettre à jour le total global
            const totalTTCElement = document.getElementById('totalTTC');
            if (totalTTCElement) {
                totalTTCElement.textContent = totalTTC.toLocaleString('fr-FR', {
                    style: 'currency',
                    currency: 'XOF',
                    minimumFractionDigits: 0
                });
            }
        }

        document.addEventListener('DOMContentLoaded', function() {
            // Variables globales
            let currentOuvrageRow = null;
            let currentOuvrageId = null;
            let currentLigneId = null;
            const clientModal = new bootstrap.Modal(document.getElementById('clientModal'));
            const produitModal = new bootstrap.Modal(document.getElementById('produitModal'));
            const rapport_id = <?php echo $rapport_id; ?>; // ID du rapport récupéré de l'URL
            const devisIdExistant = document.getElementById('devisIdExistant').value;
            let produitsList = []; // Liste des produits pour le select

            // Grouper les ouvrages
            const btnGroupOuvrages = document.getElementById('btnGroupOuvrages');
            if (btnGroupOuvrages) {
                btnGroupOuvrages.addEventListener('click', function() {
                    const selectedOptions = document.getElementById('selectMultiOuvrages').selectedOptions;
                    const selectedIds = Array.from(selectedOptions).map(option => option.value);

                    if (selectedIds.length < 2) {
                        Swal.fire('Information', 'Sélectionnez au moins 2 ouvrages à grouper', 'info');
                        return;
                    }

                    // Récupérer les données des ouvrages sélectionnés sans vérifier si similaires
                    const ouvragesSelectionnes = selectedIds.map(id => {
                        const row = document.querySelector(`tr[data-ouvrage-id="${id}"]`);
                        return {
                            row: row,
                            data: {
                                id: id,
                                type: row.querySelector('.type-ouvrage').value,
                                specs: row.querySelector('.specifications').value,
                                quantite: parseInt(row.querySelector('.quantite').value) || 1,
                                dimensions: row.querySelector('.dimensions').value,
                                prix: parseFloat(row.querySelector('.prix-unitaire').value) || 0,
                                produits: row.dataset.produits ? JSON.parse(row.dataset.produits) : []
                            }
                        };
                    });

                    // Calcul des valeurs pour le groupe
                    const totalQuantite = ouvragesSelectionnes.reduce((sum, item) => sum + item.data.quantite, 0);
                    const totalPrix = ouvragesSelectionnes.reduce((sum, item) => sum + parseFloat(item.data.prix), 0);

                    // Créer la description du groupe
                    const typeLabel = ouvragesSelectionnes.map(item => item.data.type).join(', ');
                    const specsLabel = ouvragesSelectionnes.map(item => item.data.specs).join(' + ');
                    const dimensionsLabel = ouvragesSelectionnes.map(item => item.data.dimensions).join(' / ');

                    // Créer la ligne groupée
                    const nouvelleRow = document.createElement('tr');
                    nouvelleRow.dataset.ouvrageId = 'groupe-' + Date.now();
                    nouvelleRow.dataset.ouvragesGroupes = JSON.stringify(selectedIds);

                    nouvelleRow.innerHTML = `
                    <td>
                        <select class="form-select form-select-sm type-ouvrage" disabled>
                            <option selected>Groupe: ${typeLabel}</option>
                        </select>
                    </td>
                    <td>
                        <input type="text" class="form-control form-control-sm specifications" 
                               value="${specsLabel}" readonly>
                    </td>
                    <td>
                        <input type="number" class="form-control form-control-sm quantite" 
                               value="${totalQuantite}" readonly>
                    </td>
                    <td>
                        <input type="text" class="form-control form-control-sm dimensions" 
                               value="${dimensionsLabel}" readonly>
                    </td>
                        <input type="<?php echo $isFacturation ? 'number' : 'text'; ?>" class="form-control form-control-sm prix-unitaire prix-grise"
                            value="<?php echo $isFacturation ? '${totalPrix.toFixed(2)}' : '***'; ?>"
                            readonly>
                    </td>
                    <td class="total-ligne">
                        ${(totalPrix).toLocaleString('fr-FR', {
                            style: 'currency', 
                            currency: 'XOF',
                            minimumFractionDigits: 0
                        })}
                    </td>
                    <td>
                        <button class="btn btn-primary btn-sm btn-action btn-details-produits">
                            <i class="fas fa-list"></i> Détails
                        </button>
                    </td>
                `;

                    // Combiner les produits de tous les ouvrages
                    const produitsCombines = [];
                    const produitsMap = new Map();

                    // Fusionner les produits avec le même ID
                    ouvragesSelectionnes.forEach(item => {
                        if (item.data.produits && item.data.produits.length > 0) {
                            item.data.produits.forEach(produit => {
                                const key = produit.id || produit.designation;
                                if (produitsMap.has(key)) {
                                    // Si le produit existe déjà, additionner les quantités
                                    const existingProduit = produitsMap.get(key);
                                    existingProduit.quantite += parseFloat(produit.quantite) || 0;
                                } else {
                                    // Sinon, ajouter le produit
                                    produitsMap.set(key, {
                                        ...produit
                                    });
                                }
                            });
                        }
                    });

                    // Convertir la Map en tableau
                    produitsMap.forEach(produit => {
                        produitsCombines.push(produit);
                    });

                    nouvelleRow.dataset.produits = JSON.stringify(produitsCombines);

                    // Ajouter la ligne et supprimer les anciennes si demandé
                    document.getElementById('ouvragesTableBody').prepend(nouvelleRow);

                    // Demander à l'utilisateur s'il veut supprimer les anciennes lignes
                    Swal.fire({
                        title: 'Groupement créé',
                        text: 'Voulez-vous supprimer les ouvrages individuels ?',
                        icon: 'question',
                        showCancelButton: true,
                        confirmButtonText: 'Oui, supprimer',
                        cancelButtonText: 'Non, conserver'
                    }).then((result) => {
                        if (result.isConfirmed) {
                            // Supprimer les lignes d'origine
                            ouvragesSelectionnes.forEach(item => item.row.remove());
                        }
                        updateTotaux();
                    });

                    updateTotaux();
                });
            }

            // Charger la liste des produits au chargement de la page
            function chargerListeProduits() {
                fetch('controller/get_product_list.php')
                    .then(response => {
                        if (!response.ok) {
                            throw new Error(`Erreur HTTP: ${response.status}`);
                        }
                        return response.json();
                    })
                    .then(data => {
                        if (data.success) {
                            produitsList = data.products;
                        } else {
                            console.error('Erreur lors du chargement des produits:', data.message);
                        }
                    })
                    .catch(error => {
                        console.error('Erreur:', error);
                    });
            }

            // Appeler cette fonction au chargement
            chargerListeProduits();

            // Gestion des détails de produits
            function chargerProduitsPourOuvrage(ouvrageId, ligneId = null) {
                currentOuvrageId = ouvrageId;
                currentLigneId = ligneId;

                // Vérifier d'abord si des produits sont stockés localement
                const localStoredProduits = ouvrageProductsManager.getProduits(ouvrageId);

                if (localStoredProduits.length > 0) {
                    // Utiliser les produits du localStorage
                    const produitTableBody = document.getElementById('produitTableBody');
                    produitTableBody.innerHTML = ''; // Vider le tableau

                    let totalProduits = 0;
                    localStoredProduits.forEach(produit => {
                        const totalProduit = produit.quantite * produit.prixUnitaire;
                        totalProduits += totalProduit;

                        ajouterProduitRow(produit);
                    });

                    document.getElementById('totalProduits').textContent =
                        totalProduits.toLocaleString('fr-FR', {
                            style: 'currency',
                            currency: 'XOF',
                            minimumFractionDigits: 0
                        });

                    return; // Sortir après avoir chargé les produits locaux
                }

                // Si on a une ligne_id, charger les produits de la ligne de devis
                if (ligneId) {
                    fetch(`controller/get_ligne_products.php?ligne_id=${ligneId}`)
                        .then(response => response.json())
                        .then(data => {
                            if (data.success) {
                                const produits = data.products;
                                const produitTableBody = document.getElementById('produitTableBody');
                                produitTableBody.innerHTML = '';

                                let totalProduits = 0;
                                if (produits && produits.length > 0) {
                                    produits.forEach(produit => {
                                        const totalProduit = produit.quantite * produit.prix_unitaire;
                                        totalProduits += totalProduit;

                                        ajouterProduitRow({
                                            id: produit.product_id || produit.id,
                                            designation: produit.designation,
                                            quantite: produit.quantite,
                                            unite: produit.unite,
                                            prixUnitaire: produit.prix_unitaire
                                        });
                                    });
                                } else {
                                    ajouterProduitRow();
                                }

                                document.getElementById('totalProduits').textContent =
                                    totalProduits.toLocaleString('fr-FR', {
                                        style: 'currency',
                                        currency: 'XOF',
                                        minimumFractionDigits: 0
                                    });
                            } else {
                                console.error("Erreur lors du chargement des produits:", data.message);
                                ajouterProduitRow();
                            }
                        })
                        .catch(error => {
                            console.error('Erreur lors du chargement des produits:', error);
                            ajouterProduitRow();
                        });
                } else {
                    // Si pas de ligne_id, charger depuis get_ouvrage_products
                    fetch(`controller/get_ouvrage_products.php?ouvrage_id=${ouvrageId}`)
                        .then(response => response.json())
                        .then(produits => {
                            const produitTableBody = document.getElementById('produitTableBody');
                            produitTableBody.innerHTML = '';

                            if (produits && produits.length > 0) {
                                let totalProduits = 0;

                                produits.forEach(produit => {
                                    const totalProduit = produit.quantite * produit.prix_unitaire;
                                    totalProduits += totalProduit;

                                    ajouterProduitRow({
                                        id: produit.id,
                                        designation: produit.designation,
                                        quantite: produit.quantite,
                                        unite: produit.unite,
                                        prixUnitaire: produit.prix_unitaire
                                    });
                                });

                                document.getElementById('totalProduits').textContent =
                                    totalProduits.toLocaleString('fr-FR', {
                                        style: 'currency',
                                        currency: 'XOF',
                                        minimumFractionDigits: 0
                                    });
                            } else {
                                ajouterProduitRow();
                            }
                        })
                        .catch(error => {
                            console.error('Erreur lors du chargement des produits:', error);
                            ajouterProduitRow();
                        });
                }
            }

            // Attacher les événements aux boutons de détails de produits
            document.getElementById('ouvragesTableBody').addEventListener('click', function(e) {
                const btnDetailsProduits = e.target.closest('.btn-details-produits');
                if (btnDetailsProduits) {
                    // Stocker la ligne courante de l'ouvrage
                    currentOuvrageRow = btnDetailsProduits.closest('tr');

                    // Récupérer l'ID de l'ouvrage et de la ligne
                    const ouvrageId = btnDetailsProduits.dataset.ouvrageId || currentOuvrageRow.dataset.ouvrageId || 0;
                    const ligneId = btnDetailsProduits.dataset.ligneId || currentOuvrageRow.dataset.ligneId || null;

                    // Charger les produits pour cet ouvrage
                    chargerProduitsPourOuvrage(ouvrageId, ligneId);

                    // Afficher le modal
                    produitModal.show();
                }
            });

            // Fonction pour attacher les événements aux produits
            function attacherEvenementsProduit(row) {
                const quantiteInput = row.querySelector('.quantite-produit');
                const prixInput = row.querySelector('.prix-unitaire-produit');
                const btnSupprimer = row.querySelector('.btn-supprimer-produit');

                quantiteInput.addEventListener('input', calculerTotalProduit);
                prixInput.addEventListener('input', calculerTotalProduit);

                btnSupprimer.addEventListener('click', function() {
                    const tbody = row.closest('tbody');
                    if (tbody.rows.length > 1) {
                        row.remove();
                    } else {
                        // Réinitialiser la ligne
                        quantiteInput.value = '1';
                        prixInput.value = '0';
                        prixInput.disabled = false;
                        row.querySelector('.produit-autocomplete').value = '';
                        row.querySelector('.produit-id').value = '';
                        row.querySelector('.unite-produit').textContent = '-';
                        row.querySelector('.total-produit').textContent = '0 F CFA';
                    }
                    calculerTotalProduits();
                });
            }

            // Calcul du total d'un produit
            function calculerTotalProduit(event) {
                const row = event.target.closest('tr');
                const quantite = parseFloat(row.querySelector('.quantite-produit').value) || 0;
                const prixUnitaire = parseFloat(row.querySelector('.prix-unitaire-produit').value) || 0;
                const totalProduit = quantite * prixUnitaire;

                row.querySelector('.total-produit').textContent =
                    totalProduit.toLocaleString('fr-FR', {
                        style: 'currency',
                        currency: 'XOF',
                        minimumFractionDigits: 0
                    });

                calculerTotalProduits();
            }

            // Calcul du total des produits
            function calculerTotalProduits() {
                const produitRows = document.querySelectorAll('#produitTableBody tr');
                let total = 0;

                produitRows.forEach(row => {
                    const quantite = parseFloat(row.querySelector('.quantite-produit').value) || 0;
                    const prixUnitaire = parseFloat(row.querySelector('.prix-unitaire-produit').value) || 0;
                    total += quantite * prixUnitaire;
                });

                document.getElementById('totalProduits').textContent =
                    total.toLocaleString('fr-FR', {
                        style: 'currency',
                        currency: 'XOF',
                        minimumFractionDigits: 0
                    });

                return total;
            }

            function ajouterProduitRow(produitData = null) {
                const produitTableBody = document.getElementById('produitTableBody');
                const row = document.createElement('tr');

                if (produitData) {
                    const designation = produitData.designation || '';
                    const id = produitData.id || '';
                    const quantite = (produitData.quantite !== undefined && produitData.quantite !== null) ? produitData.quantite : 1;
                    const unite = produitData.unite || '-';
                    const prixUnitaire = (produitData.prixUnitaire !== undefined && produitData.prixUnitaire !== null) ? produitData.prixUnitaire : 0;
                    const totalProduit = (quantite * prixUnitaire).toLocaleString('fr-FR', {
                        style: 'currency',
                        currency: 'XOF',
                        minimumFractionDigits: 0
                    });

                    const disabledAttr = prixUnitaire > 0 ? 'disabled' : '';

                    row.innerHTML = `
                        <td>
                            <input type="text" class="form-control form-control-sm produit-autocomplete" value="${designation}" placeholder="Saisissez un nom de produit">
                            <input type="hidden" class="produit-id" value="${id}">
                        </td>
                        <td>
                            <input type="number" class="form-control form-control-sm quantite-produit" value="${quantite}" min="1">
                        </td>
                        <td class="unite-produit">${unite}</td>
                        <td>
                            <input type="number" class="form-control form-control-sm prix-unitaire-produit" value="${prixUnitaire}" min="0" step="0.01" ${disabledAttr}>
                        </td>
                        <td class="total-produit">${totalProduit}</td>
                        <td>
                            <button class="btn btn-sm btn-danger btn-supprimer-produit">
                                <i class="fas fa-trash"></i>
                            </button>
                        </td>
                    `;
                } else {
                    row.innerHTML = `
                        <td>
                            <input type="text" class="form-control form-control-sm produit-autocomplete" placeholder="Saisissez un nom de produit">
                            <input type="hidden" class="produit-id">
                        </td>
                        <td>
                            <input type="number" class="form-control form-control-sm quantite-produit" value="1" min="1">
                        </td>
                        <td class="unite-produit">-</td>
                        <td>
                            <input type="number" class="form-control form-control-sm prix-unitaire-produit" value="0" min="0" step="0.01">
                        </td>
                        <td class="total-produit">0 F CFA</td>
                        <td>
                            <button class="btn btn-sm btn-danger btn-supprimer-produit">
                                <i class="fas fa-trash"></i>
                            </button>
                        </td>
                    `;
                }

                produitTableBody.appendChild(row);
                attacherEvenementsProduit(row);

                // Initialiser l'autocomplétion si disponible
                if (typeof initProductAutocomplete === 'function') {
                    initProductAutocomplete(row.querySelector('.produit-autocomplete'));
                }
            }

            // Rendre la fonction accessible globalement
            window.ajouterProduitRow = ajouterProduitRow;

            // Valider les produits
            document.getElementById('validerProduits').addEventListener('click', function() {
                if (!currentOuvrageRow) {
                    console.error("Erreur: currentOuvrageRow n'est pas défini");
                    Swal.fire({
                        icon: 'error',
                        title: 'Erreur',
                        text: "Impossible d'identifier l'ouvrage en cours. Veuillez réessayer.",
                        toast: true,
                        position: 'top-end',
                        showConfirmButton: false,
                        timer: 3000
                    });
                    return;
                }

                if (currentOuvrageRow) {
                    const produitRows = document.querySelectorAll('#produitTableBody tr');
                    const produitsData = [];
                    let isValid = true;

                    // Vérification et préparation des données
                    produitRows.forEach(row => {
                        const inputProduit = row.querySelector('.produit-autocomplete');
                        const hiddenInput = row.querySelector('.produit-id');
                        const quantiteInput = row.querySelector('.quantite-produit');
                        const prixInput = row.querySelector('.prix-unitaire-produit');

                        if (inputProduit && inputProduit.value) {
                            const productId = hiddenInput ? hiddenInput.value : null;
                            const productName = inputProduit.value;
                            const quantite = parseFloat(quantiteInput.value) || 0;
                            const unite = row.querySelector('.unite-produit').textContent;
                            const prixUnitaire = parseFloat(prixInput.value) || 0;

                            // Validation des données
                            if (!productName) {
                                inputProduit.classList.add('is-invalid');
                                isValid = false;
                            } else {
                                inputProduit.classList.remove('is-invalid');
                            }

                            if (quantite <= 0) {
                                quantiteInput.classList.add('is-invalid');
                                isValid = false;
                            } else {
                                quantiteInput.classList.remove('is-invalid');
                            }

                            if (prixUnitaire < 0) {
                                prixInput.classList.add('is-invalid');
                                isValid = false;
                            } else {
                                prixInput.classList.remove('is-invalid');
                            }

                            produitsData.push({
                                id: productId,
                                designation: productName,
                                quantite: quantite,
                                unite: unite,
                                prixUnitaire: prixUnitaire
                            });
                        }
                    });

                    // Si les données ne sont pas valides, afficher un message d'erreur
                    if (!isValid) {
                        Swal.fire({
                            icon: 'error',
                            title: 'Données invalides',
                            text: 'Veuillez corriger les champs en rouge avant de valider.',
                            toast: true,
                            position: 'top-end',
                            showConfirmButton: false,
                            timer: 3000
                        });
                        return;
                    }

                    // Confirmation avant sauvegarde
                    Swal.fire({
                        title: 'Confirmation',
                        text: `Voulez-vous sauvegarder ${produitsData.length} produit(s) pour cet ouvrage ?`,
                        icon: 'question',
                        showCancelButton: true,
                        confirmButtonText: 'Oui, sauvegarder',
                        cancelButtonText: 'Annuler'
                    }).then((result) => {
                        if (result.isConfirmed) {
                            // Début de la sauvegarde
                            Swal.fire({
                                title: 'Sauvegarde en cours...',
                                allowOutsideClick: false,
                                didOpen: () => {
                                    Swal.showLoading();
                                }
                            });

                            // Sauvegarde côté serveur
                            fetch('controller/sauvegarder_produits_instantanes.php', {
                                    method: 'POST',
                                    headers: {
                                        'Content-Type': 'application/json'
                                    },
                                    body: JSON.stringify({
                                        ouvrage_id: currentOuvrageId,
                                        ligne_id: currentLigneId,
                                        produits: produitsData,
                                        update_ouvrage_price: true
                                    })
                                })
                                .then(response => response.json())
                                .then(result => {
                                    if (result.success) {
                                        // Sauvegarder dans le localStorage
                                        ouvrageProductsManager.mergeProduits(currentOuvrageId, produitsData);

                                        const totalProduits = calculerTotalProduits();

                                        // Mettre à jour le prix unitaire de l'ouvrage
                                        currentOuvrageRow.querySelector('.prix-unitaire').value = totalProduits.toFixed(2);

                                        // Mettre à jour le total de l'ouvrage
                                        const quantite = parseFloat(currentOuvrageRow.querySelector('.quantite').value) || 1;
                                        const totalOuvrage = totalProduits * quantite;
                                        currentOuvrageRow.querySelector('.total-ligne').textContent =
                                            totalOuvrage.toLocaleString('fr-FR', {
                                                style: 'currency',
                                                currency: 'XOF',
                                                minimumFractionDigits: 0
                                            });

                                        // Stocker les produits comme attribut de données
                                        currentOuvrageRow.dataset.produits = JSON.stringify(produitsData);

                                        // Mettre à jour les totaux globaux
                                        updateTotaux();

                                        // Fermer le modal
                                        produitModal.hide();

                                        // Message de succès
                                        Swal.fire({
                                            icon: 'success',
                                            title: 'Produits sauvegardés',
                                            text: `${result.count} produit(s) ont été ajoutés à l'ouvrage`,
                                            toast: true,
                                            position: 'top-end',
                                            showConfirmButton: false,
                                            timer: 3000
                                        });
                                    } else {
                                        // Erreur côté serveur
                                        Swal.fire({
                                            icon: 'error',
                                            title: 'Erreur de sauvegarde',
                                            text: result.message || 'Impossible de sauvegarder les produits',
                                            toast: true,
                                            position: 'top-end',
                                            showConfirmButton: false,
                                            timer: 3000
                                        });
                                    }
                                })
                                .catch(error => {
                                    console.error('Erreur:', error);
                                    Swal.fire({
                                        icon: 'error',
                                        title: 'Erreur de réseau',
                                        text: 'Impossible de sauvegarder les produits',
                                        toast: true,
                                        position: 'top-end',
                                        showConfirmButton: false,
                                        timer: 3000
                                    });
                                });
                        }
                    });
                }
            });

            // Ajouter un nouvel ouvrage
            document.getElementById('ajouterOuvrage').addEventListener('click', function() {
                const nouvelleRow = document.createElement('tr');
                nouvelleRow.innerHTML = `
                    <td>
                        <select class="form-select form-select-sm type-ouvrage" onchange="toggleAutreTypeInput(this)">
                            <option>Pergola</option>
                            <option>Auvent</option>
                            <option>Portillon</option>
                            <option>Autre</option>
                        </select>
                        <input type="text" class="form-control form-control-sm autre-type-input mt-1" style="display:none;" placeholder="Précisez le type d'ouvrage">
                    </td>
                    <td>
                        <input type="text" class="form-control form-control-sm specifications" placeholder="Spécificités">
                    </td>
                    <td>
                        <input type="number" class="form-control form-control-sm quantite" value="1" min="1">
                    </td>
                    <td>
                        <input type="text" class="form-control form-control-sm dimensions" placeholder="L x l x H">
                    </td>
                    <td>
                        <input type="number" class="form-control form-control-sm prix-unitaire" value="0" min="0" step="0.01" readonly>
                    </td>
                    <td class="total-ligne">0 F CFA</td>
                    <td>
                        <button class="btn btn-primary btn-sm btn-action btn-details-produits">
                            <i class="fas fa-list"></i> Produits
                        </button>
                        <button class="btn btn-danger btn-sm btn-action btn-supprimer-ouvrage">
                            <i class="fas fa-trash"></i>
                        </button>
                    </td>
                `;

                // Ajouter des écouteurs d'événements
                attacherEvenementOuvrage(nouvelleRow);

                // Ajouter la ligne au tableau
                document.getElementById('ouvragesTableBody').appendChild(nouvelleRow);

                // Mettre à jour les totaux
                updateTotaux();
            });

            // Attacher les événements aux ouvrages
            function attacherEvenementOuvrage(row) {
                // Événements pour mettre à jour les totaux
                row.querySelectorAll('.quantite').forEach(input => {
                    input.addEventListener('input', function() {
                        // Ne pas multiplier, utiliser directement le prix unitaire
                        const prixUnitaire = parseFloat(row.querySelector('.prix-unitaire').value) || 0;

                        row.querySelector('.total-ligne').textContent = prixUnitaire.toLocaleString('fr-FR', {
                            style: 'currency',
                            currency: 'XOF',
                            minimumFractionDigits: 0,
                            maximumFractionDigits: 0
                        });

                        updateTotaux();
                    });
                });

                // Bouton de suppression
                const btnSupprimer = row.querySelector('.btn-supprimer-ouvrage');
                if (btnSupprimer) {
                    btnSupprimer.addEventListener('click', function() {
                        const tbody = row.closest('tbody');
                        if (tbody.rows.length > 1) {
                            row.remove();
                            updateTotaux();
                        } else {
                            Swal.fire({
                                title: 'Information',
                                text: 'Vous ne pouvez pas supprimer la dernière ligne.',
                                icon: 'info'
                            });
                        }
                    });
                }
            }

            // Initialiser les événements pour les ouvrages existants
            document.querySelectorAll('#ouvragesTableBody tr').forEach(attacherEvenementOuvrage);

            // Enregistrement du devis
            document.getElementById('enregistrerDevis').addEventListener('click', function() {
                // Collecter toutes les données du devis
                const devisData = {
                    devis_id_existant: devisIdExistant || null,
                    rapport_id: rapport_id,
                    client_id: <?php echo $client_info ? $client_info['id'] ?? 0 : 0; ?>,

                    devis: {
                        code_projet: document.getElementById('codeProjet').value,
                        date_devis: document.getElementById('dateDevis').value,
                        statut: document.getElementById('statutDevis').value,
                        notes: document.getElementById('notesDevis').value,
                        total_ttc: parseFloat(document.getElementById('totalTTC').textContent.replace(/[^\d.-]/g, ''))
                    },
                    ouvrages: []
                };

                // Collecter les informations des ouvrages
                const ouvrageRows = document.querySelectorAll('#ouvragesTableBody tr');
                ouvrageRows.forEach(row => {
                    // Gérer le cas du type d'ouvrage personnalisé
                    let typeOuvrage = row.querySelector('.type-ouvrage').value;
                    const autreTypeInput = row.querySelector('.autre-type-input');
                    if (typeOuvrage === 'Autre' && autreTypeInput && autreTypeInput.value.trim() !== '') {
                        typeOuvrage = autreTypeInput.value.trim();
                    }

                    const ouvrage = {
                        id: row.dataset.ouvrageId || null,
                        ligne_id: row.dataset.ligneId || null,
                        type_ouvrage: typeOuvrage,
                        specifications: row.querySelector('.specifications').value,
                        quantite: parseFloat(row.querySelector('.quantite').value) || 1,
                        dimensions: row.querySelector('.dimensions').value,
                        prix_unitaire: parseFloat(row.querySelector('.prix-unitaire').value) || 0,
                        produits: row.dataset.produits ? JSON.parse(row.dataset.produits) : []
                    };

                    devisData.ouvrages.push(ouvrage);
                });

                // Afficher un indicateur de chargement
                Swal.fire({
                    title: devisIdExistant ? 'Mise à jour du devis' : 'Enregistrement du devis',
                    html: 'Veuillez patienter...',
                    allowOutsideClick: false,
                    didOpen: () => {
                        Swal.showLoading();
                    }
                });

                // Envoyer les données au serveur
                fetch('controller/enregistrer_devis.php', {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json'
                        },
                        body: JSON.stringify(devisData)
                    })
                    .then(response => response.json())
                    .then(result => {
                        if (result.success) {
                            const action = result.is_update ? 'mis à jour' : 'enregistré';

                            Swal.fire({
                                title: `Devis ${action}`,
                                text: `Le devis a été ${action} avec succès. Numéro de devis : ${result.code_devis}`,
                                icon: 'success',
                                confirmButtonText: 'Générer PDF',
                                showCancelButton: true,
                                cancelButtonText: result.is_update ? 'Continuer les modifications' : 'Retour à la liste'
                            }).then((action) => {
                                if (action.isConfirmed) {
                                    // Rediriger vers la page de génération de PDF
                                    window.open(`controller/generer_devis_pdf.php?id=${result.devis_id}`, '_blank');
                                    if (!result.is_update) {
                                        window.location.href = 'liste_devis.php';
                                    }
                                } else {
                                    if (result.is_update) {
                                        // Rester sur la page
                                    } else {
                                        // Rediriger vers la liste des devis ou recharger la page avec le bon ID
                                        window.location.href = `devis.php?rapport_id=${rapport_id}`;
                                    }
                                }
                            });

                            // Mettre à jour l'ID du devis existant pour les prochaines modifications
                            if (!result.is_update) {
                                document.getElementById('devisIdExistant').value = result.devis_id;
                            }
                        } else {
                            Swal.fire({
                                title: 'Erreur',
                                text: result.message || 'Une erreur est survenue lors de l\'enregistrement du devis',
                                icon: 'error'
                            });
                        }
                    })
                    .catch(error => {
                        console.error('Erreur:', error);
                        Swal.fire({
                            title: 'Erreur',
                            text: 'Une erreur réseau est survenue',
                            icon: 'error'
                        });
                    });
            });

            // Initialiser les totaux
            updateTotaux();

            // Si des ouvrages sont chargés depuis un rapport ou un devis existant, mettre à jour les prix
            if (rapport_id > 0 || devisIdExistant) {
                // Pour chaque ouvrage, vérifier s'il a déjà des produits associés
                document.querySelectorAll('#ouvragesTableBody tr[data-ouvrage-id]').forEach(row => {
                    const ouvrageId = row.dataset.ouvrageId;
                    const ligneId = row.dataset.ligneId;

                    if (ligneId) {
                        // Si on a une ligne_id, charger les produits de la ligne
                        fetch(`controller/get_ligne_products.php?ligne_id=${ligneId}`)
                            .then(response => response.json())
                            .then(data => {
                                if (data.success && data.products && data.products.length > 0) {
                                    let totalProduits = 0;
                                    data.products.forEach(produit => {
                                        totalProduits += produit.quantite * produit.prix_unitaire;
                                    });

                                    // Stocker les produits comme attribut de données
                                    row.dataset.produits = JSON.stringify(data.products);

                                    // Mettre à jour le prix de l'ouvrage
                                    row.querySelector('.prix-unitaire').value = totalProduits.toFixed(2);

                                    // Mettre à jour le total de la ligne
                                    const quantite = parseFloat(row.querySelector('.quantite').value) || 1;
                                    const totalLigne = totalProduits * quantite;
                                    row.querySelector('.total-ligne').textContent =
                                        totalLigne.toLocaleString('fr-FR', {
                                            style: 'currency',
                                            currency: 'XOF',
                                            minimumFractionDigits: 0,
                                            maximumFractionDigits: 0
                                        });
                                }

                                // Mettre à jour les totaux globaux
                                updateTotaux();
                            })
                            .catch(error => {
                                console.error('Erreur lors du chargement des produits pour la ligne', ligneId, ':', error);
                            });
                    } else if (ouvrageId) {
                        // Si pas de ligne_id, charger depuis l'ouvrage
                        fetch(`controller/get_ouvrage_products.php?ouvrage_id=${ouvrageId}`)
                            .then(response => response.json())
                            .then(produits => {
                                if (produits && produits.length > 0) {
                                    let totalProduits = 0;
                                    produits.forEach(produit => {
                                        totalProduits += produit.quantite * produit.prix_unitaire;
                                    });

                                    // Stocker les produits comme attribut de données
                                    row.dataset.produits = JSON.stringify(produits);

                                    // Mettre à jour le prix de l'ouvrage
                                    row.querySelector('.prix-unitaire').value = totalProduits.toFixed(2);

                                    // Mettre à jour le total de la ligne
                                    const quantite = parseFloat(row.querySelector('.quantite').value) || 1;
                                    const totalLigne = totalProduits * quantite;
                                    row.querySelector('.total-ligne').textContent =
                                        totalLigne.toLocaleString('fr-FR', {
                                            style: 'currency',
                                            currency: 'XOF',
                                            minimumFractionDigits: 0,
                                            maximumFractionDigits: 0
                                        });
                                }

                                // Mettre à jour les totaux globaux après avoir traité tous les ouvrages
                                updateTotaux();
                            })
                            .catch(error => {
                                console.error('Erreur lors du chargement des produits pour l\'ouvrage', ouvrageId, ':', error);
                            });
                    }
                });

                // Afficher une notification appropriée
                if (devisIdExistant) {
                    Swal.fire({
                        title: "Devis chargé",
                        text: "Les données du devis existant ont été chargées. Vous pouvez modifier et enregistrer vos changements.",
                        icon: "info",
                        timer: 3000,
                        showConfirmButton: false
                    });
                } else {
                    Swal.fire({
                        title: "Rapport chargé",
                        text: "Les données du rapport ont été chargées. Ajoutez les produits nécessaires pour chaque ouvrage.",
                        icon: "info",
                        timer: 3000,
                        showConfirmButton: false
                    });
                }
            }

            // Fonction pour gérer l'affichage du champ "Autre" dans le type d'ouvrage
            window.toggleAutreTypeInput = function(selectElement) {
                const autreTypeInput = selectElement.parentNode.querySelector('.autre-type-input');
                if (selectElement.value === 'Autre') {
                    autreTypeInput.style.display = 'block';
                } else {
                    autreTypeInput.style.display = 'none';
                    autreTypeInput.value = '';
                }
            }
        });
    </script>

    <script>
        function generatePDF(devisData) {
            // Créer un nouvel élément iframe pour le PDF
            const printWindow = window.open('', '_blank', 'width=800,height=600');

            // HTML du PDF
            const htmlContent = `
            <!DOCTYPE html>
            <html lang="fr">
            <head>
                <meta charset="UTF-8">
                <title>Devis - ${devisData.code_devis}</title>
                <style>
                    body {
                        font-family: 'Arial', sans-serif;
                        line-height: 1.6;
                        color: #333;
                        max-width: 800px;
                        margin: 0 auto;
                        padding: 20px;
                    }
                    .header {
                        display: flex;
                        justify-content: space-between;
                        align-items: center;
                        border-bottom: 2px solid #000;
                        padding-bottom: 10px;
                        margin-bottom: 20px;
                    }
                    .logo {
                        max-width: 150px;
                    }
                    .client-info, .company-info {
                        margin-bottom: 20px;
                    }
                    .devis-details {
                        background-color: #f4f4f4;
                        padding: 10px;
                        margin-bottom: 20px;
                    }
                    .table {
                        width: 100%;
                        border-collapse: collapse;
                        margin-bottom: 20px;
                    }
                    .table th, .table td {
                        border: 1px solid #ddd;
                        padding: 8px;
                        text-align: left;
                    }
                    .table th {
                        background-color: #f2f2f2;
                    }
                    .total {
                        text-align: right;
                        font-weight: bold;
                        font-size: 1.2em;
                    }
                    .footer {
                        text-align: center;
                        color: #777;
                        font-size: 0.8em;
                        margin-top: 50px;
                    }
                    @media print {
                        body {
                            margin: 0;
                            padding: 0;
                        }
                    }
                </style>
            </head>
            <body>
                <div class="header">
                    <img src="assets/img/logo.png" alt="Logo DYM" class="logo">
                    <div>
                        <h1>DEVIS</h1>
                        <p>
                            <strong>Numéro :</strong> ${devisData.code_devis}<br>
                            <strong>Date :</strong> ${devisData.date_devis}<br>
                            <strong>Statut :</strong> ${devisData.statut}
                        </p>
                    </div>
                </div>

                <div class="client-info">
                    <h3>Informations Client</h3>
                    <p>
                        <strong>${devisData.client.nom}</strong><br>
                        ${devisData.client.telephone}<br>
                        ${devisData.client.email}<br>
                        ${devisData.client.localisation}
                    </p>
                </div>

                <table class="table">
                    <thead>
                        <tr>
                            <th>Type d'Ouvrage</th>
                            <th>Spécifications</th>
                            <th>Quantité</th>
                            <th>Prix Moyen</th>
                            <th>Total</th>
                        </tr>
                    </thead>
                    <tbody>
                        ${devisData.ouvrages.map(ouvrage => `
                            <tr>
                                <td>${ouvrage.type_ouvrage}</td>
                                <td>${ouvrage.specifications}</td>
                                <td>${ouvrage.quantite}</td>
                                <td>${ouvrage.prix_unitaire.toLocaleString('fr-FR', { style: 'currency', currency: 'XOF', minimumFractionDigits: 0 })}</td>
                                <td>${(ouvrage.quantite * ouvrage.prix_unitaire).toLocaleString('fr-FR', { style: 'currency', currency: 'XOF', minimumFractionDigits: 0 })}</td>
                            </tr>
                            ${ouvrage.produits ? ouvrage.produits.map(produit => `
                                <tr>
                                    <td colspan="2"><small>- ${produit.designation}</small></td>
                                    <td><small>${produit.quantite}</small></td>
                                    <td><small>${produit.prixUnitaire.toLocaleString('fr-FR', { style: 'currency', currency: 'XOF', minimumFractionDigits: 0 })}</small></td>
                                    <td><small>${(produit.quantite * produit.prixUnitaire).toLocaleString('fr-FR', { style: 'currency', currency: 'XOF', minimumFractionDigits: 0 })}</small></td>
                                </tr>
                            `).join('') : ''}
                        `).join('')}
                    </tbody>
                </table>

                <div class="total">
                    <p>Total : ${devisData.total_ttc.toLocaleString('fr-FR', { style: 'currency', currency: 'XOF', minimumFractionDigits: 0 })}</p>
                </div>

                ${devisData.notes ? `
                <div class="notes">
                    <h3>Notes</h3>
                    <p>${devisData.notes}</p>
                </div>
                ` : ''}

                <div class="footer">
                    <p>DYM Manufacture<br>
                            Des machines et des hommes<br>
                            Abidjan, Côte d'Ivoire</p>
                </div>
            </body>
            </html>
            `;

            // Écrire le contenu HTML dans la nouvelle fenêtre
            printWindow.document.write(htmlContent);
            printWindow.document.close();

            // Demander l'impression
            printWindow.onload = function() {
                printWindow.print();
            };
        }
    </script>



</body>

</html>