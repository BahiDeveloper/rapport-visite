<?php
include_once('config/config.php');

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
<!DOCTYPE html>
<html lang="fr">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Modification de Devis - DYM</title>
    <!-- Bootstrap CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Bootstrap Icons -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css" rel="stylesheet">
    <!-- Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <!-- Google Fonts -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <!-- jQuery UI CSS -->
    <link rel="stylesheet" href="https://code.jquery.com/ui/1.13.2/themes/base/jquery-ui.css">
    <!-- Styles personnalisés -->
    <link rel="stylesheet" href="assets/css/styles.css">
</head>

<body>
    <!-- Navbar -->
    <nav class="navbar navbar-expand-lg navbar-dark sticky-top">
        <div class="container-fluid">
            <a class="navbar-brand" href="index.php">
                <img src="assets/img/logo.png" alt="Logo" class="logo-site"> DYM Manufacture
            </a>
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse"
                data-bs-target="#navbarSupportedContent" aria-controls="navbarSupportedContent" aria-expanded="false"
                aria-label="Toggle navigation">
                <span class="navbar-toggler-icon"></span>
            </button>
            <div class="collapse navbar-collapse" id="navbarSupportedContent">
                <ul class="navbar-nav ms-auto">
                    <li class="nav-item">
                        <a class="nav-link" href="index.php"><i class="fas fa-home"></i> Accueil</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="liste_devis.php"><i class="fas fa-list"></i> Liste des Devis</a>
                    </li>
                </ul>
            </div>
        </div>
    </nav>

    <div class="container-fluid py-4">
        <div class="row">
            <div class="col-12">
                <div class="card shadow">
                    <div class="card-header d-flex justify-content-between align-items-center">
                        <div>
                            <h5 class="mb-0 d-flex align-items-center">
                                <i class="fas fa-pencil-square me-2"></i>Modification du Devis
                                <span class="badge bg-warning text-dark ms-2"><?php echo htmlspecialchars($devis['code_devis']); ?></span>
                                <?php if ($devis['rapport_id']): ?>
                                    <span class="badge bg-light text-dark ms-2">Rapport #<?php echo $devis['rapport_id']; ?></span>
                                <?php endif; ?>
                            </h5>
                        </div>
                        <div class="d-flex gap-2">
                            <button id="toggleEditMode" class="btn btn-warning btn-sm">
                                <i class="fas fa-pencil me-1"></i>Activer la modification
                            </button>
                            <button class="btn btn-info btn-sm" data-bs-toggle="modal" data-bs-target="#clientModal">
                                <i class="fas fa-person me-1"></i>Détails Client
                            </button>
                            <a href="controller/generer_devis_pdf.php?id=<?php echo $devis_id; ?>" target="_blank" class="btn btn-primary btn-sm">
                                <i class="fas fa-file-pdf me-1"></i>Voir PDF
                            </a>
                            <button class="btn btn-success btn-sm" id="enregistrerDevis" disabled>
                                <i class="fas fa-save me-1"></i>Enregistrer
                            </button>
                        </div>
                    </div>
                    <div class="card-body">
                        <!-- Informations du Projet -->
                        <div class="row mb-4">
                            <div class="col-md-4 mb-3 mb-md-0">
                                <label class="form-label">Code Projet</label>
                                <div class="input-group">
                                    <span class="input-group-text">
                                        <i class="fas fa-hash"></i>
                                    </span>
                                    <input type="text" class="form-control" id="codeProjet" value="<?php echo htmlspecialchars($devis['code_projet'] ?? $devis['code_devis']); ?>" readonly>
                                    <!-- champs cachés -->
                                    <input type="hidden" id="rapportId" value="<?php echo htmlspecialchars($devis['rapport_id'] ?? ''); ?>">
                                    <input type="hidden" id="devisId" value="<?php echo $devis_id; ?>">
                                </div>
                            </div>
                            <div class="col-md-4 mb-3 mb-md-0">
                                <label class="form-label">Date</label>
                                <div class="input-group">
                                    <span class="input-group-text">
                                        <i class="fas fa-calendar-date"></i>
                                    </span>
                                    <input type="date" class="form-control" id="dateDevis" value="<?php echo htmlspecialchars($devis['date_devis']); ?>" readonly>
                                </div>
                            </div>
                            <div class="col-md-4">
                                <label class="form-label">Statut</label>
                                <div class="input-group">
                                    <span class="input-group-text">
                                        <i class="fas fa-tag"></i>
                                    </span>
                                    <select class="form-select" id="statutDevis" disabled>
                                        <option <?php echo ($devis['statut'] == 'En cours') ? 'selected' : ''; ?>>En cours</option>
                                        <option <?php echo ($devis['statut'] == 'Brouillon') ? 'selected' : ''; ?>>Brouillon</option>
                                        <option <?php echo ($devis['statut'] == 'Validé') ? 'selected' : ''; ?>>Validé</option>
                                        <option <?php echo ($devis['statut'] == 'Archivé') ? 'selected' : ''; ?>>Archivé</option>
                                    </select>
                                </div>
                            </div>
                        </div>

                        <!-- Tableau des Ouvrages -->
                        <div class="card mb-4">
                            <div class="card-header bg-white">
                                <h6 class="mb-0 text-primary"><i class="fas fa-house me-2"></i>Ouvrages</h6>
                            </div>
                            <div class="card-body p-0">
                                <div class="table-responsive">
                                    <table class="table table-hover mb-0" id="ouvragesTable">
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
                                                            <select class="form-select form-select-sm type-ouvrage" onchange="toggleAutreTypeInput(this)" disabled>
                                                                <option value="Pergola" <?php echo ($ouvrage['type_ouvrage'] == 'Pergola') ? 'selected' : ''; ?>>Pergola</option>
                                                                <option value="Auvent" <?php echo ($ouvrage['type_ouvrage'] == 'Auvent') ? 'selected' : ''; ?>>Auvent</option>
                                                                <option value="Portillon" <?php echo ($ouvrage['type_ouvrage'] == 'Portillon') ? 'selected' : ''; ?>>Portillon</option>
                                                                <option value="Autre" <?php echo (!in_array($ouvrage['type_ouvrage'], ['Pergola', 'Auvent', 'Portillon'])) ? 'selected' : ''; ?>>Autre</option>
                                                            </select>
                                                            <input type="text" class="form-control form-control-sm autre-type-input mt-1"
                                                                style="display:<?php echo (!in_array($ouvrage['type_ouvrage'], ['Pergola', 'Auvent', 'Portillon'])) ? 'block' : 'none'; ?>;"
                                                                value="<?php echo (!in_array($ouvrage['type_ouvrage'], ['Pergola', 'Auvent', 'Portillon'])) ? htmlspecialchars($ouvrage['type_ouvrage']) : ''; ?>"
                                                                placeholder="Précisez" disabled>
                                                        </td>
                                                        <td>
                                                            <input type="text" class="form-control form-control-sm specifications"
                                                                value="<?php echo htmlspecialchars($ouvrage['specifications']); ?>" disabled>
                                                        </td>
                                                        <td>
                                                            <input type="number" class="form-control form-control-sm quantite"
                                                                value="<?php echo htmlspecialchars($ouvrage['quantite']); ?>" min="1" disabled>
                                                        </td>
                                                        <td>
                                                            <input type="text" class="form-control form-control-sm dimensions"
                                                                value="<?php echo htmlspecialchars($ouvrage['dimensions']); ?>" disabled>
                                                        </td>
                                                        <td>
                                                            <div class="input-group input-group-sm">
                                                                <input type="number" class="form-control form-control-sm prix-unitaire"
                                                                    value="<?php echo number_format($ouvrage['prix_unitaire'], 2, '.', ''); ?>" readonly>
                                                                <span class="input-group-text">F CFA</span>
                                                            </div>
                                                        </td>
                                                        <td class="total-ligne fw-bold text-primary">
                                                            <?php echo number_format($ouvrage['total_ligne'], 2, '.', ''); ?> F CFA
                                                        </td>
                                                        <td>
                                                            <div class="btn-group">
                                                                <button class="btn btn-primary btn-sm rounded-pill btn-action btn-details-produits"
                                                                    data-ligne-id="<?php echo $ouvrage['id']; ?>" title="Détails des produits" disabled>
                                                                    <i class="fas fa-list"></i> Produits
                                                                </button>
                                                                <button class="btn btn-danger btn-sm rounded-pill btn-action btn-supprimer-ouvrage"
                                                                    title="Supprimer" disabled>
                                                                    <i class="fas fa-trash"></i>
                                                                </button>
                                                            </div>
                                                        </td>
                                                    </tr>
                                                <?php endforeach; ?>
                                            <?php else: ?>
                                                <!-- Ligne par défaut si aucun ouvrage n'est récupéré -->
                                                <tr>
                                                    <td>
                                                        <select class="form-select form-select-sm type-ouvrage" onchange="toggleAutreTypeInput(this)" disabled>
                                                            <option value="Pergola">Pergola</option>
                                                            <option value="Auvent">Auvent</option>
                                                            <option value="Portillon">Portillon</option>
                                                            <option value="Autre">Autre</option>
                                                        </select>
                                                        <input type="text" class="form-control form-control-sm autre-type-input mt-1"
                                                            style="display:none;" placeholder="Précisez" disabled>
                                                    </td>
                                                    <td>
                                                        <input type="text" class="form-control form-control-sm specifications" placeholder="Spécificités" disabled>
                                                    </td>
                                                    <td>
                                                        <input type="number" class="form-control form-control-sm quantite" value="1" min="1" disabled>
                                                    </td>
                                                    <td>
                                                        <input type="text" class="form-control form-control-sm dimensions" placeholder="L x l x H" disabled>
                                                    </td>
                                                    <td>
                                                        <div class="input-group input-group-sm">
                                                            <input type="number" class="form-control form-control-sm prix-unitaire" value="0" min="0" step="0.01" readonly>
                                                            <span class="input-group-text">F CFA</span>
                                                        </div>
                                                    </td>
                                                    <td class="total-ligne fw-bold text-primary">0 F CFA</td>
                                                    <td>
                                                        <div class="btn-group">
                                                            <button class="btn btn-primary btn-sm rounded-pill btn-action btn-details-produits"
                                                                title="Détails des produits" disabled>
                                                                <i class="fas fa-list"></i>
                                                            </button>
                                                            <button class="btn btn-danger btn-sm rounded-pill btn-action btn-supprimer-ouvrage"
                                                                title="Supprimer" disabled>
                                                                <i class="fas fa-trash"></i>
                                                            </button>
                                                        </div>
                                                    </td>
                                                </tr>
                                            <?php endif; ?>
                                        </tbody>
                                        <tfoot>
                                            <tr>
                                                <td colspan="7" class="p-3">
                                                    <button class="btn btn-outline-primary" id="ajouterOuvrage" disabled>
                                                        <i class="fas fa-plus-lg"></i> Ajouter un Ouvrage
                                                    </button>
                                                </td>
                                            </tr>
                                        </tfoot>
                                    </table>
                                </div>
                            </div>
                        </div>

                        <!-- Résumé du Devis -->
                        <div class="row">
                            <div class="col-md-7 mb-4 mb-md-0">
                                <div class="card h-100">
                                    <div class="card-header bg-white">
                                        <h6 class="mb-0 text-primary"><i class="fas fa-pencil me-2"></i>Notes</h6>
                                    </div>
                                    <div class="card-body">
                                        <textarea class="form-control" rows="4" id="notesDevis" placeholder="Ajouter des notes ou commentaires pour le client" readonly><?php echo htmlspecialchars($devis['notes'] ?? ''); ?></textarea>
                                    </div>
                                </div>
                            </div>
                            <div class="col-md-5">
                                <div class="card bg-gradient-light h-100">
                                    <div class="card-header bg-white">
                                        <h6 class="mb-0 text-primary"><i class="fas fa-calculator me-2"></i>Totaux</h6>
                                    </div>
                                    <div class="card-body">
                                        <div class="d-flex flex-column">
                                            <div class="d-flex justify-content-between mb-2">
                                                <span class="text-muted">Total HT</span>
                                                <span id="totalHT" class="fw-bold"><?php echo number_format($devis['total_ttc'], 2, '.', ' '); ?> F CFA</span>
                                            </div>
                                            <div class="d-flex justify-content-between mb-2">
                                                <span class="text-muted">TVA (0%)</span>
                                                <span id="totalTVA" class="fw-bold">0 F CFA</span>
                                            </div>
                                            <hr>
                                            <div class="d-flex justify-content-between">
                                                <h6>Total TTC</h6>
                                                <h5 id="totalTTC" class="text-primary fw-bold"><?php echo number_format($devis['total_ttc'], 2, '.', ' '); ?> F CFA</h5>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="card-footer d-flex justify-content-end">
                        <a href="liste_devis.php" class="btn btn-light me-2">
                            <i class="fas fa-arrow-left me-1"></i> Retour
                        </a>
                        <button class="btn btn-success" id="enregistrerDevisFooter" disabled>
                            <i class="fas fa-save me-1"></i> Enregistrer les Modifications
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Modal Détails Client -->
    <div class="modal fade" id="clientModal" tabindex="-1">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content border-0 shadow">
                <div class="modal-header">
                    <h5 class="modal-title"><i class="fas fa-person-circle me-2"></i>Détails du Client</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <input type="hidden" id="clientId" value="<?php echo htmlspecialchars($client_info['id'] ?? ''); ?>">

                    <?php if ($client_info): ?>
                        <div class="client-card">
                            <div class="d-flex align-items-center mb-3">
                                <div class="rounded-circle bg-primary text-white p-3 me-3 d-flex align-items-center justify-content-center" style="width: 60px; height: 60px;">
                                    <i class="fas fa-person fs-4"></i>
                                </div>
                                <h5 class="mb-0"><?php echo htmlspecialchars($client_info['nom']); ?></h5>
                            </div>

                            <div class="row mb-3">
                                <div class="col-4"><i class="fas fa-telephone me-2 text-primary"></i><strong>Téléphone:</strong></div>
                                <div class="col-8"><?php echo htmlspecialchars($client_info['telephone']); ?></div>
                            </div>
                            <div class="row mb-3">
                                <div class="col-4"><i class="fas fa-envelope me-2 text-primary"></i><strong>Email:</strong></div>
                                <div class="col-8"><?php echo htmlspecialchars($client_info['email']); ?></div>
                            </div>
                            <div class="row">
                                <div class="col-4"><i class="fas fa-geo-alt me-2 text-primary"></i><strong>Localisation:</strong></div>
                                <div class="col-8"><?php echo htmlspecialchars($client_info['localisation']); ?></div>
                            </div>
                        </div>
                    <?php else: ?>
                        <div class="alert alert-warning">
                            <i class="fas fa-exclamation-triangle me-2"></i>Aucun client n'est associé à ce devis.
                        </div>
                    <?php endif; ?>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Fermer</button>
                </div>
            </div>
        </div>
    </div>

    <!-- Modal Détails Produits -->
    <div class="modal fade" id="produitModal" tabindex="-1">
        <div class="modal-dialog modal-lg modal-dialog-centered">
            <div class="modal-content border-0 shadow">
                <div class="modal-header">
                    <h5 class="modal-title"><i class="fas fa-tools me-2"></i>Détails des Produits</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div class="table-responsive">
                        <table class="table table-hover table-borderless" id="produitTable">
                            <thead class="bg-light">
                                <tr>
                                    <th>Désignation</th>
                                    <th width="15%">Quantité</th>
                                    <th width="15%">Unité</th>
                                    <th width="20%">Prix Unitaire</th>
                                    <th width="20%">Total</th>
                                    <th width="10%">Actions</th>
                                </tr>
                            </thead>
                            <tbody id="produitTableBody">
                                <!-- Les produits seront chargés dynamiquement ici -->
                            </tbody>
                            <tfoot>
                                <tr>
                                    <td colspan="6" class="text-center py-3">
                                        <button class="btn btn-outline-primary btn-sm rounded-pill" id="ajouterProduit">
                                            <i class="fas fa-plus-lg"></i> Ajouter un Produit
                                        </button>
                                    </td>
                                </tr>
                            </tfoot>
                        </table>
                    </div>
                    <div class="d-flex justify-content-between mt-3 bg-light p-3 rounded">
                        <strong><i class="fas fa-cash-coin me-2"></i>Total Produits :</strong>
                        <span id="totalProduits" class="fs-5 fw-bold text-primary">0 F CFA</span>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Annuler</button>
                    <button type="button" class="btn btn-primary" id="validerProduits">
                        <i class="fas fa-check-lg me-1"></i> Valider
                    </button>
                </div>
            </div>
        </div>
    </div>

    <!-- Template pour nouvelle ligne de produit -->
    <template id="templateNouveauProduit">
        <tr>
            <td>
                <input type="text" class="form-control form-control-sm produit-autocomplete" placeholder="Saisissez un nom de produit">
                <input type="hidden" class="produit-id">
            </td>
            <td>
                <input type="number" class="form-control form-control-sm quantite-produit" value="1" min="1">
            </td>
            <td class="unite-produit">Pièce</td>
            <td>
                <div class="input-group input-group-sm">
                    <input type="number" class="form-control form-control-sm prix-unitaire-produit" value="0" min="0" step="0.01">
                    <span class="input-group-text">F CFA</span>
                </div>
            </td>
            <td class="total-produit fw-bold">0 F CFA</td>
            <td>
                <button class="btn btn-danger btn-sm rounded-circle btn-supprimer-produit">
                    <i class="fas fa-trash"></i>
                </button>
            </td>
        </tr>
    </template>

    <!-- Template pour nouvelle ligne d'ouvrage -->
    <template id="templateNouvelOuvrage">
        <tr>
            <td>
                <select class="form-select form-select-sm type-ouvrage" onchange="toggleAutreTypeInput(this)">
                    <option value="Pergola">Pergola</option>
                    <option value="Auvent">Auvent</option>
                    <option value="Portillon">Portillon</option>
                    <option value="Autre">Autre</option>
                </select>
                <input type="text" class="form-control form-control-sm autre-type-input mt-1" style="display:none;" placeholder="Précisez">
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
                <div class="input-group input-group-sm">
                    <input type="number" class="form-control form-control-sm prix-unitaire" value="0" min="0" step="0.01" readonly>
                    <span class="input-group-text">F CFA</span>
                </div>
            </td>
            <td class="total-ligne fw-bold text-primary">0 F CFA</td>
            <td>
                <div class="btn-group">
                    <button class="btn btn-primary btn-sm rounded-pill btn-action btn-details-produits" title="Détails des produits">
                        <i class="fas fa-list"></i>
                    </button>
                    <button class="btn btn-danger btn-sm rounded-pill btn-action btn-supprimer-ouvrage" title="Supprimer">
                        <i class="fas fa-trash"></i>
                    </button>
                </div>
            </td>
        </tr>
    </template>

    <!-- Loading indicator -->
    <div class="loading-overlay d-none" id="loadingIndicator">
        <div class="spinner-container">
            <div class="spinner-border text-primary" role="status">
                <span class="visually-hidden">Chargement...</span>
            </div>
            <p class="mt-2 text-white">Traitement en cours...</p>
        </div>
    </div>

    <!-- Bootstrap JS et dépendances -->
    <script src="https://cdn.jsdelivr.net/npm/@popperjs/core@2.11.6/dist/umd/popper.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.min.js"></script>
    <script src="https://code.jquery.com/jquery-3.6.4.min.js"></script>
    <!-- jQuery UI pour l'autocomplete -->
    <script src="https://code.jquery.com/ui/1.13.2/jquery-ui.min.js"></script>
    <!-- SweetAlert2 JS -->
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <script src="assets/js/products_autocomplete.js"></script>

    <script>
        document.addEventListener('DOMContentLoaded', function() {
            // Variables globales
            let currentOuvrageRow = null;
            let currentLigneId = null;
            const devis_id = <?php echo $devis_id; ?>;
            const clientModal = new bootstrap.Modal(document.getElementById('clientModal'));
            const produitModal = new bootstrap.Modal(document.getElementById('produitModal'));
            let editMode = false;

            // Fonctions pour afficher/masquer le loader
            function showLoading() {
                document.getElementById('loadingIndicator').classList.remove('d-none');
            }

            function hideLoading() {
                document.getElementById('loadingIndicator').classList.add('d-none');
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

            // Fonction pour activer/désactiver le mode édition
            function toggleEditMode(enable) {
                editMode = enable;

                // Activer/désactiver le bouton d'enregistrement
                document.getElementById('enregistrerDevis').disabled = !enable;
                document.getElementById('enregistrerDevisFooter').disabled = !enable;

                // Champs date et statut
                document.getElementById('dateDevis').readOnly = !enable;
                document.getElementById('statutDevis').disabled = !enable;

                // Champs des ouvrages
                const ouvragesInputs = document.querySelectorAll('#ouvragesTableBody select, #ouvragesTableBody input:not(.prix-unitaire)');
                ouvragesInputs.forEach(input => {
                    input.disabled = !enable;
                });

                // Boutons d'action
                const actionButtons = document.querySelectorAll('.btn-details-produits, .btn-supprimer-ouvrage, #ajouterOuvrage');
                actionButtons.forEach(button => {
                    button.disabled = !enable;
                });

                // Notes
                document.getElementById('notesDevis').readOnly = !enable;

                // Changer le texte et l'apparence du bouton
                const toggleBtn = document.getElementById('toggleEditMode');
                if (enable) {
                    toggleBtn.innerHTML = '<i class="fas fa-eye me-1"></i>Retour au mode lecture';
                    toggleBtn.className = 'btn btn-info btn-sm';
                } else {
                    toggleBtn.innerHTML = '<i class="fas fa-pencil me-1"></i>Activer la modification';
                    toggleBtn.className = 'btn btn-warning btn-sm';
                }
            }

            // Gestionnaire pour le bouton de basculement du mode édition
            document.getElementById('toggleEditMode').addEventListener('click', function() {
                toggleEditMode(!editMode);
            });

            // Fonction pour formater les montants en FCFA
            function formatMoneyFCFA(montant) {
                return montant.toLocaleString('fr-FR', {
                    style: 'currency',
                    currency: 'XOF',
                    minimumFractionDigits: 0,
                    maximumFractionDigits: 0
                });
            }

            // Gestion des détails de produits
            function chargerProduitsPourLigne(ligneId) {
                showLoading();
                currentLigneId = ligneId;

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

                                    // Créer une nouvelle ligne pour ce produit
                                    const template = document.getElementById('templateNouveauProduit');
                                    const clone = document.importNode(template.content, true);
                                    const row = clone.querySelector('tr');

                                    // Ajouter les données pour le produit
                                    row.dataset.productId = produit.product_id;
                                    row.dataset.id = produit.id;

                                    // Remplir les champs du produit
                                    const autocompleteInput = row.querySelector('.produit-autocomplete');
                                    autocompleteInput.value = produit.designation;

                                    const hiddenInput = row.querySelector('.produit-id');
                                    hiddenInput.value = produit.product_id;

                                    row.querySelector('.quantite-produit').value = produit.quantite;
                                    row.querySelector('.unite-produit').textContent = produit.unite;
                                    row.querySelector('.prix-unitaire-produit').value = produit.prix_unitaire;
                                    row.querySelector('.total-produit').textContent = formatMoneyFCFA(totalProduit);

                                    produitTableBody.appendChild(row);

                                    // Initialiser l'autocomplétion
                                    initProductAutocomplete(autocompleteInput);

                                    // Attacher les événements de calcul
                                    attacherEvenementsProduit(row);
                                });
                            } else {
                                // Si aucun produit, ajouter une ligne vide
                                ajouterProduitRow();
                            }

                            // Mettre à jour le total des produits
                            document.getElementById('totalProduits').textContent = formatMoneyFCFA(totalProduits);
                        } else {
                            console.error("Erreur lors du chargement des produits:", data.message);
                            ajouterProduitRow();
                        }
                        hideLoading();
                    })
                    .catch(error => {
                        console.error('Erreur lors du chargement des produits:', error);
                        ajouterProduitRow();
                        hideLoading();
                    });
            }

            // Fonction pour initialiser l'autocomplétion des produits
            function initProductAutocomplete(input) {
                $(input).autocomplete({
                    source: function(request, response) {
                        fetch(`controller/search_products.php?term=${request.term}`)
                            .then(res => res.json())
                            .then(data => {
                                if (data.success) {
                                    response(data.products.map(p => ({
                                        label: p.product_name,
                                        value: p.product_name,
                                        id: p.id,
                                        unit: p.unit,
                                        price: p.unit_price
                                    })));
                                } else {
                                    response([]);
                                }
                            })
                            .catch(err => {
                                console.error(err);
                                response([]);
                            });
                    },
                    minLength: 2,
                    select: function(event, ui) {
                        const row = $(input).closest('tr')[0];
                        const idInput = row.querySelector('.produit-id');
                        idInput.value = ui.item.id;

                        row.querySelector('.unite-produit').textContent = ui.item.unit || 'Pièce';
                        row.querySelector('.prix-unitaire-produit').value = ui.item.price || 0;

                        // Mettre à jour le total
                        setTimeout(() => calculerTotalProduit(row), 50);
                        return true;
                    }
                }).autocomplete("instance")._renderItem = function(ul, item) {
                    // Personnalisation de l'affichage des suggestions
                    return $("<li>")
                        .append(`<div class='autocomplete-item'>
                        <div class='item-name'>${item.label}</div>
                        <div class='item-price'>${formatMoneyFCFA(item.price)}</div>
                    </div>`)
                        .appendTo(ul);
                };
            }

            // Fonction pour ajouter une nouvelle ligne de produit
            function ajouterProduitRow() {
                const produitTableBody = document.getElementById('produitTableBody');
                const template = document.getElementById('templateNouveauProduit');
                const clone = document.importNode(template.content, true);
                const row = clone.querySelector('tr');

                produitTableBody.appendChild(row);

                // Initialiser l'autocomplétion sur le nouveau champ
                const autocompleteInput = row.querySelector('.produit-autocomplete');
                initProductAutocomplete(autocompleteInput);

                // Attacher les événements pour le calcul des totaux
                attacherEvenementsProduit(row);

                // Ajouter une classe pour l'animation
                row.classList.add('fadein-element');
            }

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
                            // Animation de suppression
                            row.style.opacity = '0';
                            row.style.transform = 'translateX(20px)';
                            row.style.transition = 'all 0.3s ease';

                            setTimeout(() => {
                                row.remove();
                                calculerTotalProduits();
                            }, 300);
                        } else {
                            // Si c'est la dernière ligne, juste vider les champs
                            const autocompleteInput = row.querySelector('.produit-autocomplete');
                            if (autocompleteInput) autocompleteInput.value = '';

                            const hiddenInput = row.querySelector('.produit-id');
                            if (hiddenInput) hiddenInput.value = '';

                            if (quantiteInput) quantiteInput.value = '1';
                            if (prixInput) prixInput.value = '0';

                            row.querySelector('.unite-produit').textContent = 'Pièce';
                            row.querySelector('.total-produit').textContent = '0 F CFA';
                            calculerTotalProduits();
                        }
                    });
                }
            }

            // Calculer le total d'un produit
            function calculerTotalProduit(row) {
                const quantite = parseFloat(row.querySelector('.quantite-produit').value) || 0;
                const prixUnitaire = parseFloat(row.querySelector('.prix-unitaire-produit').value) || 0;
                const totalProduit = quantite * prixUnitaire;

                row.querySelector('.total-produit').textContent = formatMoneyFCFA(totalProduit);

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

                document.getElementById('totalProduits').textContent = formatMoneyFCFA(totalProduits);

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

                    // Charger les produits pour cette ligne
                    chargerProduitsPourLigne(ligneId);

                    // Afficher le modal
                    produitModal.show();
                }
            });

            // Ajouter un produit
            document.getElementById('ajouterProduit').addEventListener('click', function() {
                ajouterProduitRow();
            });

            // Validation des produits
            document.getElementById('validerProduits').addEventListener('click', function() {
                if (currentOuvrageRow) {
                    showLoading();
                    const totalProduits = calculerTotalProduits();

                    // Mettre à jour le prix unitaire de l'ouvrage
                    currentOuvrageRow.querySelector('.prix-unitaire').value = totalProduits.toFixed(2);

                    // Mettre à jour le total de l'ouvrage
                    const quantite = parseFloat(currentOuvrageRow.querySelector('.quantite').value) || 1;
                    const totalOuvrage = totalProduits * quantite;
                    currentOuvrageRow.querySelector('.total-ligne').textContent = formatMoneyFCFA(totalOuvrage);

                    // Collecter les produits pour stocker dans l'attribut de données
                    const produitRows = document.querySelectorAll('#produitTableBody tr');
                    const produitsData = [];

                    produitRows.forEach(row => {
                        const inputProduit = row.querySelector('.produit-autocomplete');
                        const hiddenInput = row.querySelector('.produit-id');

                        if (inputProduit && inputProduit.value.trim() !== '') {
                            const productId = hiddenInput ? hiddenInput.value : null;
                            const productName = inputProduit.value.trim();
                            const quantite = parseFloat(row.querySelector('.quantite-produit').value) || 0;
                            const unite = row.querySelector('.unite-produit').textContent;
                            const prixUnitaire = parseFloat(row.querySelector('.prix-unitaire-produit').value) || 0;

                            if (productName && quantite > 0) {
                                produitsData.push({
                                    id: row.dataset.id || null, // ID de la ligne de produit existante
                                    product_id: productId,
                                    designation: productName,
                                    quantite: quantite,
                                    unite: unite,
                                    prixUnitaire: prixUnitaire
                                });
                            }
                        }
                    });

                    // Stocker les produits comme attribut de données
                    currentOuvrageRow.dataset.produits = JSON.stringify(produitsData);

                    // Mettre à jour les totaux globaux
                    updateTotaux();

                    // Fermer le modal
                    produitModal.hide();

                    // Afficher un message de confirmation
                    if (produitsData.length > 0) {
                        Swal.fire({
                            title: "Produits ajoutés",
                            text: `${produitsData.length} produit(s) ont été ajoutés à cet ouvrage`,
                            icon: "success",
                            timer: 2000,
                            showConfirmButton: false
                        });
                    }

                    hideLoading();
                }
            });

            // Fonction pour mettre à jour les totaux
            function updateTotaux() {
                let totalTTC = 0;
                const lignes = document.querySelectorAll('#ouvragesTableBody tr');

                lignes.forEach(ligne => {
                    const quantite = parseFloat(ligne.querySelector('.quantite').value) || 0;
                    const prixUnitaire = parseFloat(ligne.querySelector('.prix-unitaire').value) || 0;
                    const totalLigne = quantite * prixUnitaire;

                    // Mettre à jour le total de la ligne
                    const totalLigneElement = ligne.querySelector('.total-ligne');
                    totalLigneElement.textContent = formatMoneyFCFA(totalLigne);

                    totalTTC += totalLigne;
                });

                // Mettre à jour les totaux
                document.getElementById('totalHT').textContent = formatMoneyFCFA(totalTTC);
                document.getElementById('totalTVA').textContent = formatMoneyFCFA(0); // TVA à 0%
                document.getElementById('totalTTC').textContent = formatMoneyFCFA(totalTTC);
            }

            // Ajouter un nouvel ouvrage
            document.getElementById('ajouterOuvrage').addEventListener('click', function() {
                const template = document.getElementById('templateNouvelOuvrage');
                const clone = document.importNode(template.content, true);
                const nouvelleRow = clone.querySelector('tr');

                // Ajouter des écouteurs d'événements
                attacherEvenementOuvrage(nouvelleRow);

                // Ajouter la ligne au tableau avec animation
                const tbody = document.getElementById('ouvragesTableBody');
                tbody.appendChild(nouvelleRow);
                nouvelleRow.classList.add('fadein-element');

                // Mettre à jour les totaux
                updateTotaux();
            });

            // Attacher les événements aux ouvrages
            function attacherEvenementOuvrage(row) {
                // Événements pour mettre à jour les totaux
                row.querySelectorAll('.quantite').forEach(input => {
                    input.addEventListener('input', function() {
                        // Recalculer le total de la ligne en fonction du prix unitaire
                        const quantite = parseFloat(this.value) || 0;
                        const prixUnitaire = parseFloat(row.querySelector('.prix-unitaire').value) || 0;
                        const totalLigne = quantite * prixUnitaire;

                        row.querySelector('.total-ligne').textContent = formatMoneyFCFA(totalLigne);

                        updateTotaux();
                    });
                });

                // Bouton de suppression
                const btnSupprimer = row.querySelector('.btn-supprimer-ouvrage');
                if (btnSupprimer) {
                    btnSupprimer.addEventListener('click', function() {
                        const tbody = row.closest('tbody');
                        if (tbody.rows.length > 1) {
                            // Animation de suppression
                            row.style.opacity = '0';
                            row.style.height = '0';
                            row.style.overflow = 'hidden';
                            row.style.transition = 'all 0.5s ease';

                            setTimeout(() => {
                                row.remove();
                                updateTotaux();
                            }, 500);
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

            // Enregistrement des modifications du devis
            const saveDevisHandler = function() {
                // Collecter toutes les données du devis
                const devisData = {
                    devis_id: devis_id,
                    rapport_id: <?php echo isset($devis['rapport_id']) ? $devis['rapport_id'] : 'null'; ?>,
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
                showLoading();

                // Envoyer les données au serveur
                fetch('controller/modifier_devis.php', {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json'
                        },
                        body: JSON.stringify(devisData)
                    })
                    .then(response => response.json())
                    .then(result => {
                        hideLoading();

                        if (result.success) {
                            Swal.fire({
                                title: 'Devis modifié',
                                text: `Le devis a été modifié avec succès.`,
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
                                text: result.message || 'Une erreur est survenue lors de la modification du devis',
                                icon: 'error'
                            });
                        }
                    })
                    .catch(error => {
                        hideLoading();
                        console.error('Erreur:', error);
                        Swal.fire({
                            title: 'Erreur',
                            text: 'Une erreur réseau est survenue',
                            icon: 'error'
                        });
                    });
            };

            // Attacher les handlers pour les boutons d'enregistrement
            document.getElementById('enregistrerDevis').addEventListener('click', saveDevisHandler);
            document.getElementById('enregistrerDevisFooter').addEventListener('click', saveDevisHandler);

            // Initialiser les totaux
            updateTotaux();
        });
    </script>

    <script>
        // Fonction pour gérer l'affichage du champ "Autre" dans le type d'ouvrage
        window.toggleAutreTypeInput = function(selectElement) {
            const autreTypeInput = selectElement.parentNode.querySelector('.autre-type-input');
            if (selectElement.value === 'Autre') {
                autreTypeInput.style.display = 'block';
                autreTypeInput.disabled = false; // Important : réactiver le champ pour qu'il soit utilisable
            } else {
                autreTypeInput.style.display = 'none';
                autreTypeInput.value = ''; // Effacer la valeur si on change pour un autre type
                autreTypeInput.disabled = true; // Désactiver le champ pour éviter qu'il soit soumis
            }
        };

        // Cette fonction doit être appelée au chargement de la page pour initialiser l'état des champs
        function initializeAutreTypeInputs() {
            const typeSelects = document.querySelectorAll('.type-ouvrage');
            typeSelects.forEach(select => {
                const autreTypeInput = select.parentNode.querySelector('.autre-type-input');
                if (select.value === 'Autre') {
                    autreTypeInput.style.display = 'block';
                    autreTypeInput.disabled = false;
                } else {
                    autreTypeInput.style.display = 'none';
                    autreTypeInput.disabled = true;
                }
            });
        }

        // Appel de la fonction d'initialisation au chargement de la page
        document.addEventListener('DOMContentLoaded', function() {
            initializeAutreTypeInputs();
        });

        // Modification de la fonction qui collecte les données de l'ouvrage
        // Cette partie doit être intégrée au code qui gère l'enregistrement du devis
        function collectOuvrageData(row) {
            // Gérer le cas du type d'ouvrage personnalisé
            let typeOuvrage = row.querySelector('.type-ouvrage').value;
            const autreTypeInput = row.querySelector('.autre-type-input');

            if (typeOuvrage === 'Autre' && autreTypeInput && autreTypeInput.value.trim() !== '') {
                typeOuvrage = autreTypeInput.value.trim();
            }

            // Création de l'objet ouvrage avec le type correct
            const ouvrage = {
                id: row.dataset.ouvrageId || null,
                type_ouvrage: typeOuvrage,
                specifications: row.querySelector('.specifications').value,
                quantite: parseFloat(row.querySelector('.quantite').value) || 1,
                dimensions: row.querySelector('.dimensions').value,
                prix_unitaire: parseFloat(row.querySelector('.prix-unitaire').value) || 0,
                produits: row.dataset.produits ? JSON.parse(row.dataset.produits) : []
            };

            return ouvrage;
        }
    </script>

    <script>
        // Cette fonction doit être intégrée au fichier JavaScript pour réparer l'autocomplétion
        function initProductAutocomplete(input) {
            $(input).autocomplete({
                source: function(request, response) {
                    fetch(`controller/search_products.php?term=${request.term}`)
                        .then(res => res.json())
                        .then(data => {
                            if (data.success) {
                                response(data.products.map(p => ({
                                    label: p.product_name,
                                    value: p.product_name,
                                    id: p.id,
                                    unit: p.unit,
                                    price: p.unit_price
                                })));
                            } else {
                                response([]);
                            }
                        })
                        .catch(err => {
                            console.error("Erreur lors de la recherche de produits:", err);
                            response([]);
                        });
                },
                minLength: 2,
                select: function(event, ui) {
                    const row = $(input).closest('tr')[0];

                    // Mettre à jour l'ID du produit dans le champ caché
                    const idInput = row.querySelector('.produit-id');
                    if (idInput) {
                        idInput.value = ui.item.id;
                    }

                    // Mettre à jour l'unité
                    const uniteElement = row.querySelector('.unite-produit');
                    if (uniteElement) {
                        uniteElement.textContent = ui.item.unit || 'Pièce';
                    }

                    // Mettre à jour le prix unitaire
                    const prixInput = row.querySelector('.prix-unitaire-produit');
                    if (prixInput) {
                        prixInput.value = ui.item.price || 0;
                    }

                    // Recalculer le total
                    setTimeout(() => {
                        calculerTotalProduit(row);
                    }, 50);

                    return true;
                }
            }).autocomplete("instance")._renderItem = function(ul, item) {
                // Personnalisation de l'affichage des suggestions
                return $("<li>")
                    .append(`<div class='autocomplete-item'>
                <div class='item-name'>${item.label}</div>
                <div class='item-price'>${formatMoneyFCFA(item.price)}</div>
            </div>`)
                    .appendTo(ul);
            };
        }

        // Fonction pour calculer le total d'un produit
        function calculerTotalProduit(row) {
            const quantite = parseFloat(row.querySelector('.quantite-produit').value) || 0;
            const prixUnitaire = parseFloat(row.querySelector('.prix-unitaire-produit').value) || 0;
            const totalProduit = quantite * prixUnitaire;

            // Mettre à jour l'affichage du total de la ligne
            const totalElement = row.querySelector('.total-produit');
            if (totalElement) {
                totalElement.textContent = formatMoneyFCFA(totalProduit);
            }

            // Recalculer le total global
            calculerTotalProduits();
        }

        // Fonction pour calculer le total de tous les produits
        function calculerTotalProduits() {
            const produitRows = document.querySelectorAll('#produitTableBody tr');
            let totalProduits = 0;

            produitRows.forEach(row => {
                const quantite = parseFloat(row.querySelector('.quantite-produit').value) || 0;
                const prixUnitaire = parseFloat(row.querySelector('.prix-unitaire-produit').value) || 0;
                totalProduits += quantite * prixUnitaire;
            });

            // Mettre à jour l'affichage du total global
            const totalElement = document.getElementById('totalProduits');
            if (totalElement) {
                totalElement.textContent = formatMoneyFCFA(totalProduits);
            }

            return totalProduits;
        }

        // Fonction pour formater les montants en FCFA
        function formatMoneyFCFA(montant) {
            return montant.toLocaleString('fr-FR', {
                style: 'currency',
                currency: 'XOF',
                minimumFractionDigits: 0,
                maximumFractionDigits: 0
            });
        }

        // Gestionnaire pour ajouter des produits
        function ajouterProduitRow() {
            const produitTableBody = document.getElementById('produitTableBody');
            const template = document.getElementById('templateNouveauProduit');
            const clone = document.importNode(template.content, true);
            const row = clone.querySelector('tr');

            produitTableBody.appendChild(row);

            // Initialiser l'autocomplétion sur le nouveau champ
            const autocompleteInput = row.querySelector('.produit-autocomplete');
            if (autocompleteInput) {
                initProductAutocomplete(autocompleteInput);
            }

            // Attacher les événements pour le calcul des totaux
            attacherEvenementsProduit(row);

            // Ajouter une classe pour l'animation
            row.classList.add('fadein-element');
        }

        // Fonction pour charger les produits d'un ouvrage
        function chargerProduitsPourOuvrage(ouvrageId) {
            showLoading();
            currentOuvrageId = ouvrageId;

            fetch(`controller/get_ouvrage_products.php?ouvrage_id=${ouvrageId}`)
                .then(response => response.json())
                .then(produits => {
                    const produitTableBody = document.getElementById('produitTableBody');
                    produitTableBody.innerHTML = ''; // Vider le tableau

                    let totalProduits = 0;
                    if (produits && produits.length > 0) {
                        produits.forEach(produit => {
                            const totalProduit = produit.quantite * produit.prix_unitaire;
                            totalProduits += totalProduit;

                            // Créer une nouvelle ligne de produit
                            const template = document.getElementById('templateNouveauProduit');
                            const clone = document.importNode(template.content, true);
                            const row = clone.querySelector('tr');

                            // Ajouter les attributs de données
                            row.dataset.productId = produit.id;

                            // Remplir les champs
                            const autocompleteInput = row.querySelector('.produit-autocomplete');
                            if (autocompleteInput) {
                                autocompleteInput.value = produit.designation;
                            }

                            const hiddenInput = row.querySelector('.produit-id');
                            if (hiddenInput) {
                                hiddenInput.value = produit.id;
                            }

                            const quantiteInput = row.querySelector('.quantite-produit');
                            if (quantiteInput) {
                                quantiteInput.value = produit.quantite;
                            }

                            const uniteElement = row.querySelector('.unite-produit');
                            if (uniteElement) {
                                uniteElement.textContent = produit.unite || 'Pièce';
                            }

                            const prixInput = row.querySelector('.prix-unitaire-produit');
                            if (prixInput) {
                                prixInput.value = produit.prix_unitaire;
                            }

                            const totalElement = row.querySelector('.total-produit');
                            if (totalElement) {
                                totalElement.textContent = formatMoneyFCFA(totalProduit);
                            }

                            produitTableBody.appendChild(row);

                            // Initialiser l'autocomplétion
                            if (autocompleteInput) {
                                initProductAutocomplete(autocompleteInput);
                            }

                            // Attacher les événements
                            attacherEvenementsProduit(row);
                        });
                    } else {
                        // Si aucun produit, ajouter une ligne vide
                        ajouterProduitRow();
                    }

                    // Mettre à jour le total des produits
                    document.getElementById('totalProduits').textContent = formatMoneyFCFA(totalProduits);

                    // Mettre à jour le prix de l'ouvrage
                    if (currentOuvrageRow) {
                        currentOuvrageRow.querySelector('.prix-unitaire').value = totalProduits.toFixed(2);

                        // Mettre à jour le total de la ligne
                        const quantite = parseFloat(currentOuvrageRow.querySelector('.quantite').value) || 1;
                        const totalLigne = totalProduits * quantite;
                        currentOuvrageRow.querySelector('.total-ligne').textContent = formatMoneyFCFA(totalLigne);

                        // Mettre à jour les totaux globaux
                        updateTotaux();
                    }

                    hideLoading();
                })
                .catch(error => {
                    console.error('Erreur lors du chargement des produits:', error);
                    // Même en cas d'erreur, afficher une ligne vide
                    const produitTableBody = document.getElementById('produitTableBody');
                    produitTableBody.innerHTML = '';
                    ajouterProduitRow();
                    hideLoading();
                });
        }
    </script>
</body>

</html>