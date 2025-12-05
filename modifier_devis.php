<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Vérifier si l'utilisateur est connecté
if (!isset($_SESSION['user']) || empty($_SESSION['user'])) {
    // Rediriger vers la page de connexion
    header('Location: login.php');
    exit;
}
require_once __DIR__ . '/config/config.php';

// Récupérer l'ID du devis
$devis_id = isset($_GET['id']) ? intval($_GET['id']) : 0;

if ($devis_id <= 0) {
    // Rediriger vers la liste des devis si aucun ID valide n'est fourni
    header('Location: liste_devis.php');
    exit;
}

// Récupérer les données du devis
$devis = null;
$client_info = null;
$ouvrages = [];

try {
    // 1. Récupérer les informations du devis et du client
    $query = "
        SELECT 
            d.id,
            d.code_devis,
            d.rapport_id,
            d.client_id,
            d.date_devis,
            d.statut,
            d.total_ttc,
            d.notes,
            c.nom as nom_client,
            c.telephone,
            c.email,
            c.localisation,
            r.code_projet
        FROM devis d
        JOIN clients1 c ON d.client_id = c.id
        LEFT JOIN rapports r ON d.rapport_id = r.id
        WHERE d.id = :devis_id
    ";

    $stmt = $pdo->prepare($query);
    $stmt->bindParam(':devis_id', $devis_id, PDO::PARAM_INT);
    $stmt->execute();
    $devis = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$devis) {
        // Si le devis n'existe pas, rediriger
        header('Location: liste_devis.php');
        exit;
    }

    // Informations du client
    $client_info = [
        'id' => $devis['client_id'],
        'nom' => $devis['nom_client'],
        'telephone' => $devis['telephone'],
        'email' => $devis['email'],
        'localisation' => $devis['localisation']
    ];

    // 2. Récupérer les lignes de devis (ouvrages)
    $query_lignes = "
        SELECT 
            dl.id,
            dl.ouvrage_id,
            dl.quantite,
            dl.prix_unitaire,
            dl.total_ligne,
            o.type_ouvrage,
            o.designation_ouvrage as specifications,
            CONCAT(o.longueur, 'x', o.largeur, 'x', o.hauteur) as dimensions
        FROM devis_lignes dl
        LEFT JOIN ouvrages o ON dl.ouvrage_id = o.id
        WHERE dl.devis_id = :devis_id
    ";

    $stmt_lignes = $pdo->prepare($query_lignes);
    $stmt_lignes->bindParam(':devis_id', $devis_id, PDO::PARAM_INT);
    $stmt_lignes->execute();
    $lignes_devis = $stmt_lignes->fetchAll(PDO::FETCH_ASSOC);

    // 3. Pour chaque ligne, récupérer les produits associés
    foreach ($lignes_devis as $ligne) {
        $ligne_id = $ligne['id'];

        $query_produits = "
            SELECT 
                dlp.id,
                dlp.product_id,
                dlp.quantite_utilisee as quantite,
                dlp.prix_unitaire,
                dlp.total_produit,
                p.product_name as designation,
                p.unit as unite
            FROM devis_ligne_produits dlp
            JOIN products p ON dlp.product_id = p.id
            WHERE dlp.devis_ligne_id = :ligne_id
        ";

        $stmt_produits = $pdo->prepare($query_produits);
        $stmt_produits->bindParam(':ligne_id', $ligne_id, PDO::PARAM_INT);
        $stmt_produits->execute();
        $produits = $stmt_produits->fetchAll(PDO::FETCH_ASSOC);

        // Ajouter les produits à la ligne de devis
        $ligne['produits'] = $produits;
        $ouvrages[] = $ligne;
    }
} catch (PDOException $e) {
    // En cas d'erreur, rediriger
    error_log("Erreur lors de la récupération du devis #$devis_id: " . $e->getMessage());
    header('Location: liste_devis.php');
    exit;
}
?>
<?php
$pageTitle = 'Modification de Devis - DYM';
$sessionRole = $_SESSION['user']['role'] ?? '';
$normalizedRole = $sessionRole !== '' ? strtolower(preg_replace('/[^a-z0-9_]/i', '', $sessionRole)) : '';
$roleId = $_SESSION['user']['role_id'] ?? 0;
$resolvedRole = $normalizedRole !== '' ? $normalizedRole : ($roleId == 1 ? 'bureau_etude' : ($roleId == 2 ? 'facturation' : 'admin'));
$bodyClass = 'role-' . $resolvedRole;
$extraCss = [
    'https://code.jquery.com/ui/1.13.2/themes/base/jquery-ui.css',
];
$extraHeadContent = <<<HTML
<!-- Bootstrap CSS -->
    <!-- Bootstrap Icons -->
    <!-- Font Awesome -->
    
    <script src="https://code.jquery.com/jquery-3.6.4.min.js"></script>
    <script src="https://code.jquery.com/ui/1.13.2/jquery-ui.min.js"></script>

    <style>
        :root {
            --primary: #000000;           /* Noir principal */
            --secondary: #333333;         /* Gris foncé */
            --accent: #666666;            /* Gris moyen */
            --light: #f5f5f5;             /* Blanc cassé */
            --dark: #121212;              /* Noir profond */
            --success: #28a745;           /* Vert */
            --danger: #dc3545;            /* Rouge */
            --warning: #ffc107;           /* Jaune */
            --info: #17a2b8;              /* Bleu */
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
        
        .form-control, .form-select {
            border-radius: 8px;
            padding: 10px 15px;
            border: 1px solid #e0e0e0;
            transition: all 0.3s;
        }
        
        .form-control:focus, .form-select:focus {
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
            text-shadow: 0 0 8px rgba(0,0,0,0.5);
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

        /* Styles additionnels pour la page de modification */
        .badge-devis-existant {
            background-color: var(--warning);
            color: var(--dark);
            padding: 0.5rem 1rem;
            border-radius: 25px;
            font-weight: 500;
        }
    </style>

HTML;
include 'includes/header.php';
?>

<div class="container-fluid py-4">
    <div class="row">
        <div class="col-12">
            <div class="card shadow-sm">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <h5 class="mb-0">
                        <i class="fas fa-pencil-square me-2"></i>Modification du Devis
                        <span class="badge bg-warning text-dark"><?php echo htmlspecialchars($devis['code_devis']); ?></span>
                        <?php if ($devis['rapport_id']): ?>
                            <span class="badge bg-light text-dark">Rapport #<?php echo $devis['rapport_id']; ?></span>
                        <?php endif; ?>
                    </h5>
                    <div>
                        <button class="btn btn-light btn-sm" data-bs-toggle="modal" data-bs-target="#clientModal">
                            <i class="fas fa-person me-1"></i>Détails Client
                        </button>
                        <a href="controller/generer_devis_pdf.php?id=<?php echo $devis_id; ?>" target="_blank" class="btn btn-info btn-sm">
                            <i class="fas fa-file-pdf me-1"></i>Voir PDF
                        </a>
                        <button class="btn btn-success btn-sm" id="enregistrerDevis">
                            <i class="fas fa-save me-1"></i>Enregistrer les Modifications
                        </button>
                    </div>
                </div>
                <div class="card-body">
                    <!-- Informations du Projet -->
                    <div class="row mb-3">
                        <div class="col-md-4">
                            <label class="form-label">Code Projet</label>
                            <input type="text" class="form-control" id="codeProjet" value="<?php echo htmlspecialchars($devis['code_projet'] ?? $devis['code_devis']); ?>" readonly>
                            <!-- champs cachés -->
                            <input type="hidden" id="rapportId" value="<?php echo htmlspecialchars($devis['rapport_id'] ?? ''); ?>">
                            <input type="hidden" id="devisId" value="<?php echo $devis_id; ?>">
                            <input type="hidden" id="clientId" value="<?php echo htmlspecialchars($client_info['id'] ?? ''); ?>">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">Date</label>
                            <input type="date" class="form-control" id="dateDevis" value="<?php echo htmlspecialchars($devis['date_devis']); ?>">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">Statut</label>
                            <select class="form-select" id="statutDevis">
                                <option <?php echo ($devis['statut'] == 'En cours') ? 'selected' : ''; ?>>En cours</option>
                                <option <?php echo ($devis['statut'] == 'Brouillon') ? 'selected' : ''; ?>>Brouillon</option>
                                <option <?php echo ($devis['statut'] == 'Validé') ? 'selected' : ''; ?>>Validé</option>
                                <option <?php echo ($devis['statut'] == 'Archivé') ? 'selected' : ''; ?>>Archivé</option>
                            </select>
                        </div>
                    </div>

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

                    <!-- Tableau des Ouvrages -->
                    <div class="table-responsive">
                        <table class="table table-hover table-bordered" id="ouvragesTable">
                            <thead class="table-light">
                                <tr>
                                    <th>Type Ouvrage</th>
                                    <th>Spécificité</th>
                                    <th>Quantité</th>
                                    <th>Dimensions</th>
                                    <th>Prix Unitaire</th>
                                    <th>Total</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody id="ouvragesTableBody">
                                <?php if (!empty($ouvrages)): ?>
                                    <?php foreach ($ouvrages as $ouvrage): ?>
                                        <tr data-ligne-id="<?php echo $ouvrage['id']; ?>" data-ouvrage-id="<?php echo $ouvrage['ouvrage_id']; ?>">
                                            <td>
                                                <select class="form-select form-select-sm type-ouvrage" onchange="toggleAutreTypeInput(this)">
                                                    <option value="Pergola" <?php echo ($ouvrage['type_ouvrage'] == 'Pergola') ? 'selected' : ''; ?>>Pergola</option>
                                                    <option value="Auvent" <?php echo ($ouvrage['type_ouvrage'] == 'Auvent') ? 'selected' : ''; ?>>Auvent</option>
                                                    <option value="Portillon" <?php echo ($ouvrage['type_ouvrage'] == 'Portillon') ? 'selected' : ''; ?>>Portillon</option>
                                                    <option value="Autre" <?php echo (!in_array($ouvrage['type_ouvrage'], ['Pergola', 'Auvent', 'Portillon'])) ? 'selected' : ''; ?>>Autre</option>
                                                </select>
                                                <input type="text" class="form-control form-control-sm autre-type-input mt-1" style="display:<?php echo (!in_array($ouvrage['type_ouvrage'], ['Pergola', 'Auvent', 'Portillon'])) ? 'block' : 'none'; ?>;" value="<?php echo (!in_array($ouvrage['type_ouvrage'], ['Pergola', 'Auvent', 'Portillon'])) ? htmlspecialchars($ouvrage['type_ouvrage']) : ''; ?>" placeholder="Précisez le type d'ouvrage">
                                            </td>
                                            <td>
                                                <input type="text" class="form-control form-control-sm specifications"
                                                    value="<?php echo htmlspecialchars($ouvrage['specifications']); ?>">
                                            </td>
                                            <td>
                                                <input type="number" class="form-control form-control-sm quantite"
                                                    value="<?php echo htmlspecialchars($ouvrage['quantite']); ?>" min="1">
                                            </td>
                                            <td>
                                                <input type="text" class="form-control form-control-sm dimensions"
                                                    value="<?php echo htmlspecialchars($ouvrage['dimensions']); ?>">
                                            </td>
                                            <td>
                                                <input type="<?php echo ($_SESSION['user']['role'] === 'facturation' || !isset($_SESSION['user']['role'])) ? 'number' : 'text'; ?>" class="form-control form-control-sm prix-unitaire prix-grise"
                                                    value="<?php echo ($_SESSION['user']['role'] === 'facturation' || !isset($_SESSION['user']['role'])) ? number_format($ouvrage['prix_unitaire'], 2, '.', '') : '***'; ?>" readonly>
                                            </td>
                                            <td class="total-ligne">
                                                <?php echo ($_SESSION['user']['role'] === 'facturation' || !isset($_SESSION['user']['role'])) ? number_format($ouvrage['total_ligne'], 2, '.', '') . ' F CFA' : '***'; ?>
                                            </td>
                                            <td>
                                                <button class="btn btn-primary btn-sm btn-action btn-details-produits"
                                                    data-ligne-id="<?php echo $ouvrage['id']; ?>">
                                                    <i class="fas fa-list"></i> Produits
                                                </button>
                                                <button class="btn btn-danger btn-sm btn-action btn-supprimer-ouvrage">
                                                    <i class="fas fa-trash"></i>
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
                                            <input type="number" class="form-control form-control-sm prix-unitaire prix-grise" value="0" min="0" step="0.01" readonly>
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
                                    <textarea class="form-control" rows="4" id="notesDevis" placeholder="Ajouter des notes ou commentaires"><?php echo htmlspecialchars($devis['notes'] ?? ''); ?></textarea>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="card">
                                <div class="card-body">
                                    <hr>
                                    <div class="d-flex justify-content-between">
                                        <h6>Total</h6>
                                        <h5 id="totalTTC" class="text-primary"><?php echo number_format($devis['total_ttc'], 2, '.', ' '); ?> F CFA</h5>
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
                <div class="row mb-3">
                    <div class="col-4"><strong>Nom:</strong></div>
                    <div class="col-8"><?php echo htmlspecialchars($client_info['nom']); ?></div>
                </div>
                <div class="row mb-3">
                    <div class="col-4"><strong>Téléphone:</strong></div>
                    <div class="col-8"><?php echo htmlspecialchars($client_info['telephone']); ?></div>
                </div>
                <div class="row mb-3">
                    <div class="col-4"><strong>Email:</strong></div>
                    <div class="col-8"><?php echo htmlspecialchars($client_info['email']); ?></div>
                </div>
                <div class="row mb-3">
                    <div class="col-4"><strong>Localisation:</strong></div>
                    <div class="col-8"><?php echo htmlspecialchars($client_info['localisation']); ?></div>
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
                            <th>Prix Unitaire</th>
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

<!-- Bootstrap JS et dépendances -->
<script src="https://cdn.jsdelivr.net/npm/@popperjs/core@2.11.6/dist/umd/popper.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<script src="assets/js/products_autocomplete.js"></script>
<script src="assets/js/ouvrage-products-manager.js"></script>
<script src="assets/js/produit-helpers.js"></script>

<!-- Script personnalisé -->
<script>
    // Variables globales
    let currentOuvrageRow = null;
    let currentLigneId = null;
    let currentOuvrageId = null;

    document.addEventListener('DOMContentLoaded', function() {

        const devis_id = <?php echo $devis_id; ?>;
        const clientModal = new bootstrap.Modal(document.getElementById('clientModal'));
        const produitModal = new bootstrap.Modal(document.getElementById('produitModal'));

        // Fonction pour mettre à jour les totaux
        function updateTotaux() {
            let totalTTC = 0;

            document.querySelectorAll('#ouvragesTableBody tr').forEach(row => {
                // Récupérer directement le prix unitaire sans multiplier par la quantité
                const prixUnitaire = parseFloat(row.querySelector('.prix-unitaire').value) || 0;
                const totalLigne = prixUnitaire; // Utiliser directement le prix unitaire comme total

                // Mettre à jour le total de la ligne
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

        // Fonction pour gérer l'affichage du champ "Autre" dans le type d'ouvrage
        window.toggleAutreTypeInput = function(selectElement) {
            const autreTypeInput = selectElement.parentNode.querySelector('.autre-type-input');
            if (selectElement.value === 'Autre') {
                autreTypeInput.style.display = 'block';
            } else {
                autreTypeInput.style.display = 'none';
                autreTypeInput.value = '';
            }
        };

        // Gestion des détails de produits
        function chargerProduitsPourLigne(ligneId) {
            currentLigneId = ligneId;

            // Vérifier d'abord si des produits sont stockés localement
            const localStoredProduits = ouvrageProductsManager && ouvrageProductsManager.getProduits(ligneId);

            if (localStoredProduits && localStoredProduits.length > 0) {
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

            fetch(`controller/get_ligne_products.php?ligne_id=${ligneId}`)
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        const produits = data.products;
                        const produitTableBody = document.getElementById('produitTableBody');
                        produitTableBody.innerHTML = ''; // Vider le tableau

                        let totalProduits = 0;
                        if (produits && produits.length > 0) {
                            produits.forEach(produit => {
                                const totalProduit = produit.quantite * produit.prix_unitaire;
                                totalProduits += totalProduit;

                                const row = document.createElement('tr');
                                row.dataset.productId = produit.product_id;
                                row.dataset.id = produit.id;
                                row.innerHTML = `
                                    <td>
                                        <input type="text" class="form-control form-control-sm produit-autocomplete" value="${produit.designation}">
                                        <input type="hidden" class="produit-id" value="${produit.product_id}">
                                    </td>
                                    <td>
                                        <input type="number" class="form-control form-control-sm quantite-produit" value="${produit.quantite}" min="1">
                                    </td>
                                    <td class="unite-produit">${produit.unite}</td>
                                    <td>
                                        <input type="number" class="form-control form-control-sm prix-unitaire-produit" value="${produit.prix_unitaire}" min="0" step="0.01">
                                    </td>
                                    <td class="total-produit">${totalProduit.toLocaleString('fr-FR', { style: 'currency', currency: 'XOF', minimumFractionDigits: 0 })}</td>
                                    <td>
                                        <button class="btn btn-sm btn-danger btn-supprimer-produit">
                                            <i class="fas fa-trash"></i>
                                        </button>
                                    </td>
                                `;
                                produitTableBody.appendChild(row);

                                // Initialiser l'autocomplétion sur les inputs existants
                                if (typeof initProductAutocomplete === 'function') {
                                    initProductAutocomplete(row.querySelector('.produit-autocomplete'));
                                }

                                attacherEvenementsProduit(row);
                            });
                        } else {
                            // Si aucun produit, ajouter une ligne vide
                            ajouterProduitRow();
                        }

                        // Mettre à jour le total des produits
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
        }

        // Fonction pour ajouter une ligne de produit
        function ajouterProduitRow(produitData = null) {
            const produitTableBody = document.getElementById('produitTableBody');
            const nouvelleRow = document.createElement('tr');

            if (produitData) {
                nouvelleRow.dataset.productId = produitData.id || '';
                nouvelleRow.dataset.id = produitData.id || '';
                nouvelleRow.innerHTML = `
                    <td>
                        <input type="text" class="form-control form-control-sm produit-autocomplete" value="${produitData.designation || ''}">
                        <input type="hidden" class="produit-id" value="${produitData.id || ''}">
                    </td>
                    <td>
                        <input type="number" class="form-control form-control-sm quantite-produit" value="${produitData.quantite || 1}" min="1">
                    </td>
                    <td class="unite-produit">${produitData.unite || '-'}</td>
                    <td>
                        <input type="number" class="form-control form-control-sm prix-unitaire-produit" value="${produitData.prixUnitaire || 0}" min="0" step="0.01">
                    </td>
                    <td class="total-produit">${((produitData.quantite || 1) * (produitData.prixUnitaire || 0)).toLocaleString('fr-FR', { style: 'currency', currency: 'XOF', minimumFractionDigits: 0 })}</td>
                    <td>
                        <button class="btn btn-danger btn-sm btn-supprimer-produit">
                            <i class="fas fa-trash"></i>
                        </button>
                    </td>
                `;
            } else {
                nouvelleRow.innerHTML = `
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
                        <button class="btn btn-danger btn-sm btn-supprimer-produit">
                            <i class="fas fa-trash"></i>
                        </button>
                    </td>
                `;
            }

            produitTableBody.appendChild(nouvelleRow);

            // Initialiser l'autocomplétion
            if (typeof initProductAutocomplete === 'function') {
                initProductAutocomplete(nouvelleRow.querySelector('.produit-autocomplete'));
            }

            // Attacher les événements de calcul
            attacherEvenementsProduit(nouvelleRow);
        }

        // Rendre la fonction accessible globalement
        window.ajouterProduitRow = ajouterProduitRow;

        // Attacher les événements aux produits
        function attacherEvenementsProduit(row) {
            // Calculer le total du produit lors de la modification de la quantité ou du prix
            const quantiteInput = row.querySelector('.quantite-produit');
            if (quantiteInput) {
                quantiteInput.addEventListener('input', function() {
                    calculerTotalProduit(row);
                });
            }

            const prixInput = row.querySelector('.prix-unitaire-produit');
            if (prixInput) {
                prixInput.addEventListener('input', function() {
                    calculerTotalProduit(row);
                });
            }

            // Supprimer un produit
            const btnSupprimer = row.querySelector('.btn-supprimer-produit');
            if (btnSupprimer) {
                btnSupprimer.addEventListener('click', function() {
                    const tbody = row.closest('tbody');
                    if (tbody.rows.length > 1) {
                        row.remove();
                    } else {
                        // Si c'est la dernière ligne, juste vider les champs
                        const autoComplete = row.querySelector('.produit-autocomplete');
                        if (autoComplete) autoComplete.value = '';

                        const hiddenInput = row.querySelector('.produit-id');
                        if (hiddenInput) hiddenInput.value = '';

                        if (quantiteInput) quantiteInput.value = '1';
                        if (prixInput) prixInput.value = '0';

                        row.querySelector('.unite-produit').textContent = '-';
                        row.querySelector('.total-produit').textContent = '0 F CFA';
                    }
                    calculerTotalProduits();
                });
            }
        }

        // Calculer le total d'un produit
        function calculerTotalProduit(row) {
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

        // Calculer le total de tous les produits
        function calculerTotalProduits() {
            const produitRows = document.querySelectorAll('#produitTableBody tr');
            let totalProduits = 0;

            produitRows.forEach(row => {
                const quantite = parseFloat(row.querySelector('.quantite-produit').value) || 0;
                const prixUnitaire = parseFloat(row.querySelector('.prix-unitaire-produit').value) || 0;
                totalProduits += quantite * prixUnitaire;
            });

            document.getElementById('totalProduits').textContent =
                totalProduits.toLocaleString('fr-FR', {
                    style: 'currency',
                    currency: 'XOF',
                    minimumFractionDigits: 0
                });

            return totalProduits;
        }

        // Attacher les événements aux boutons de détails de produits
        document.getElementById('ouvragesTableBody').addEventListener('click', function(e) {
            const btnDetailsProduits = e.target.closest('.btn-details-produits');
            if (btnDetailsProduits) {
                // Stocker la ligne courante de l'ouvrage
                currentOuvrageRow = btnDetailsProduits.closest('tr');

                // Récupérer l'ID de la ligne
                const ligneId = btnDetailsProduits.dataset.ligneId || currentOuvrageRow.dataset.ligneId || 0;
                currentOuvrageId = currentOuvrageRow.dataset.ouvrageId || 0;

                // Charger les produits pour cette ligne
                chargerProduitsPourLigne(ligneId);

                // Afficher le modal
                produitModal.show();
            }
        });

        // Validation des produits
        document.getElementById('validerProduits').addEventListener('click', function() {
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
                            id: row.dataset.id || null, // ID de la ligne de produit existante
                            product_id: productId,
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
                                    ligne_id: currentLigneId,
                                    ouvrage_id: currentOuvrageId,
                                    produits: produitsData,
                                    update_ouvrage_price: true
                                })
                            })
                            .then(response => response.json())
                            .then(result => {
                                if (result.success) {
                                    // Sauvegarder dans le localStorage si disponible
                                    if (ouvrageProductsManager) {
                                        ouvrageProductsManager.mergeProduits(currentLigneId, produitsData);
                                    }

                                    const totalProduits = calculerTotalProduits();

                                    // Mettre à jour le prix unitaire de l'ouvrage
                                    currentOuvrageRow.querySelector('.prix-unitaire').value = totalProduits.toFixed(2);

                                    // Mettre à jour le total de l'ouvrage
                                    currentOuvrageRow.querySelector('.prix-unitaire').value = totalProduits.toFixed(2);
                                    currentOuvrageRow.querySelector('.total-ligne').textContent =
                                        totalProduits.toLocaleString('fr-FR', {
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
                    <input type="number" class="form-control form-control-sm prix-unitaire prix-grise" value="0" min="0" step="0.01" readonly>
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

        // Enregistrement du devis modifié
        document.getElementById('enregistrerDevis').addEventListener('click', function() {
            const rapport_id = document.getElementById('rapportId').value || null;
            const client_id = document.getElementById('clientId').value || 0;

            // Collecter toutes les données du devis
            const devisData = {
                devis_id: devis_id,
                rapport_id: rapport_id,
                client_id: client_id,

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
                title: 'Mise à jour du devis',
                html: 'Veuillez patienter...',
                allowOutsideClick: false,
                didOpen: () => {
                    Swal.showLoading();
                }
            });

            // Envoyer les données au serveur
            fetch('controller/mettre_a_jour_devis.php', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json'
                    },
                    body: JSON.stringify(devisData)
                })
                .then(response => response.json())
                .then(result => {
                    if (result.success) {
                        Swal.fire({
                            title: 'Devis mis à jour',
                            text: `Le devis a été mis à jour avec succès.`,
                            icon: 'success',
                            confirmButtonText: 'Générer PDF',
                            showCancelButton: true,
                            cancelButtonText: 'Retour à la liste'
                        }).then((action) => {
                            if (action.isConfirmed) {
                                // Rediriger vers la page de génération de PDF
                                window.open(`controller/generer_devis_pdf.php?id=${devis_id}`, '_blank');
                                window.location.href = 'liste_devis.php';
                            } else {
                                // Rediriger vers la liste des devis
                                window.location.href = 'liste_devis.php';
                            }
                        });
                    } else {
                        Swal.fire({
                            title: 'Erreur',
                            text: result.message || 'Une erreur est survenue lors de la mise à jour du devis',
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

        // Fermer le modal des produits
        document.getElementById('fermerProduitModal').addEventListener('click', function() {
            // Fermer explicitement le modal
            const produitModal = bootstrap.Modal.getInstance(document.getElementById('produitModal'));
            if (produitModal) {
                produitModal.hide();
            }
        });

        // Initialiser les totaux
        updateTotaux();
    });

    // Fonction pour activer/désactiver le mode édition
    document.addEventListener('DOMContentLoaded', function() {
        // Par défaut, tous les champs sont en lecture seule
        setReadOnlyMode(true);

        // Ajouter un bouton "Modifier" dans l'en-tête de la carte
        const cardHeader = document.querySelector('.card-header div');
        const modifierBtn = document.createElement('button');
        modifierBtn.className = 'btn btn-warning btn-sm me-2';
        modifierBtn.innerHTML = '<i class="fas fa-pencil me-1"></i>Activer la modification';
        modifierBtn.id = 'toggleEditMode';

        // Insérer le bouton avant le bouton Détails Client
        cardHeader.insertBefore(modifierBtn, cardHeader.firstChild);

        // Gérer le clic sur le bouton Modifier
        document.getElementById('toggleEditMode').addEventListener('click', function() {
            const isReadOnly = !this.classList.contains('active');

            if (isReadOnly) {
                // Activer le mode édition
                setReadOnlyMode(false);
                this.classList.add('active');
                this.innerHTML = '<i class="fas fa-eye me-1"></i>Retour au mode lecture';
                this.className = 'btn btn-info btn-sm me-2 active';
            } else {
                // Revenir au mode lecture
                setReadOnlyMode(true);
                this.classList.remove('active');
                this.innerHTML = '<i class="fas fa-pencil me-1"></i>Activer la modification';
                this.className = 'btn btn-warning btn-sm me-2';
            }
        });

        // Fonction pour activer/désactiver le mode lecture seule
        function setReadOnlyMode(readonly) {
            // Désactiver/activer le bouton d'enregistrement
            document.getElementById('enregistrerDevis').disabled = readonly;

            // Champs date et statut
            document.getElementById('dateDevis').readOnly = readonly;
            document.getElementById('statutDevis').disabled = readonly;

            // Champs des ouvrages
            const ouvragesInputs = document.querySelectorAll('#ouvragesTableBody select, #ouvragesTableBody input:not(.prix-unitaire)');
            ouvragesInputs.forEach(input => {
                input.disabled = readonly;
            });

            // Boutons d'action
            const actionButtons = document.querySelectorAll('.btn-details-produits, .btn-supprimer-ouvrage, #ajouterOuvrage');
            actionButtons.forEach(button => {
                button.disabled = readonly;
            });

            // Notes
            document.getElementById('notesDevis').readOnly = readonly;
        }
    });

    // Fonction pour sauvegarder instantanément les produits
    function sauvegarderProduitsInstantanes(ouvrageId, ligneId, produits) {
        return fetch('controller/sauvegarder_produits_instantanes.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json'
                },
                body: JSON.stringify({
                    ouvrage_id: ouvrageId,
                    ligne_id: ligneId,
                    produits: produits,
                    update_ouvrage_price: true
                })
            })
            .then(response => response.json())
            .then(result => {
                if (result.success) {
                    Swal.fire({
                        icon: 'success',
                        title: 'Produits sauvegardés',
                        text: 'Les produits ont été sauvegardés avec succès.',
                        toast: true,
                        position: 'top-end',
                        showConfirmButton: false,
                        timer: 2000
                    });
                    return true;
                } else {
                    Swal.fire({
                        icon: 'error',
                        title: 'Erreur',
                        text: result.message || 'Impossible de sauvegarder les produits.',
                        toast: true,
                        position: 'top-end',
                        showConfirmButton: false,
                        timer: 3000
                    });
                    return false;
                }
            })
            .catch(error => {
                console.error('Erreur de sauvegarde:', error);
                Swal.fire({
                    icon: 'error',
                    title: 'Erreur de réseau',
                    text: 'Impossible de sauvegarder les produits.',
                    toast: true,
                    position: 'top-end',
                    showConfirmButton: false,
                    timer: 3000
                });
                return false;
            });
    }

    // Fonction pour générer un PDF du devis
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
                        <th>Prix Unitaire</th>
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

    document.getElementById('btnGroupOuvrages').addEventListener('click', function() {
        const selectedOptions = document.getElementById('selectMultiOuvrages').selectedOptions;
        const selectedIds = Array.from(selectedOptions).map(option => option.value);

        if (selectedIds.length < 2) {
            Swal.fire('Information', 'Sélectionnez au moins 2 ouvrages à grouper', 'info');
            return;
        }

        // Récupérer les données des ouvrages sélectionnés
        const ouvragesSelectionnes = selectedIds.map(id => {
            // Chercher par data-ligne-id au lieu de data-ouvrage-id
            const row = document.querySelector(`tr[data-ligne-id="${id}"]`);

            // Vérification que la ligne existe
            if (!row) {
                console.error(`Ligne avec ID ${id} non trouvée`);
                return null;
            }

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
        }).filter(item => item !== null); // Filtrer les lignes non trouvées

        // Vérifier qu'il reste au moins 2 ouvrages valides
        if (ouvragesSelectionnes.length < 2) {
            Swal.fire('Erreur', 'Certains ouvrages sélectionnés n\'ont pas été trouvés dans le tableau', 'error');
            return;
        }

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
        <td>
            <input type="number" class="form-control form-control-sm prix-unitaire prix-grise" 
                   value="${totalPrix.toFixed(2)}" readonly>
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
            <button class="btn btn-danger btn-sm btn-action btn-supprimer-ouvrage">
                <i class="fas fa-trash"></i>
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
</script>

</body>

</html>