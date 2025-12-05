<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require_once __DIR__ . '/config/config.php';

// Récupérer l'ID du rapport si présent dans l'URL
$rapport_id = isset($_GET['rapport_id']) ? intval($_GET['rapport_id']) : 0;
$client_info = null;
$ouvrages = [];
$code_projet = date('P') . '-' . date('m-y') . '-V0/M'; // Code par défaut si aucun rapport n'est sélectionné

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
                'nom' => $rapport_data['nom_client'],
                'telephone' => $rapport_data['telephone'],
                'email' => $rapport_data['email'],
                'localisation' => $rapport_data['localisation']
            ];

            $code_projet = $rapport_data['code_projet'];

            // Récupérer les ouvrages du rapport
            $query_ouvrages = "
                SELECT 
                    id,
                    type_ouvrage,
                    specifications,
                    dimensions,
                    quantite
                FROM ouvrages
                WHERE rapport_id = :rapport_id
            ";

            $stmt_ouvrages = $pdo->prepare($query_ouvrages);
            $stmt_ouvrages->bindParam(':rapport_id', $rapport_id, PDO::PARAM_INT);
            $stmt_ouvrages->execute();
            $ouvrages = $stmt_ouvrages->fetchAll(PDO::FETCH_ASSOC);
        }
    } catch (PDOException $e) {
        // En cas d'erreur, on continue sans pré-remplir
        error_log("Erreur lors de la récupération des données du rapport: " . $e->getMessage());
    }
}
?>
<?php
$pageTitle = 'Création de Devis - DYM';
$extraCss = [];
$extraHeadContent = <<<HTML
<!-- Bootstrap CSS -->
    <!-- Bootstrap Icons -->
    <!-- Font Awesome -->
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
                        <i class="fas fa-file-earmark-text me-2"></i>Création de Devis
                        <?php if ($rapport_id > 0): ?>
                            <span class="badge bg-light text-dark">Basé sur le rapport #<?php echo $rapport_id; ?></span>
                        <?php endif; ?>
                    </h5>
                    <div>
                        <button class="btn btn-light btn-sm" data-bs-toggle="modal" data-bs-target="#clientModal">
                            <i class="fas fa-person me-1"></i>Détails Client
                        </button>
                        <button class="btn btn-success btn-sm" id="enregistrerDevis">
                            <i class="fas fa-save me-1"></i>Enregistrer le Devis
                        </button>
                    </div>
                </div>
                <div class="card-body">
                    <!-- Informations du Projet -->
                    <div class="row mb-3">
                        <div class="col-md-4">
                            <label class="form-label">Code Projet</label>
                            <input type="text" class="form-control" id="codeProjet" value="<?php echo htmlspecialchars($code_projet); ?>" readonly>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">Date</label>
                            <input type="date" class="form-control" id="dateDevis">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">Statut</label>
                            <select class="form-select" id="statutDevis">
                                <option>En cours</option>
                                <option>Brouillon</option>
                                <option>Validé</option>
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
                                    <th>Prix Unitaire</th>
                                    <th>Total</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody id="ouvragesTableBody">
                                <?php if (empty($ouvrages)): ?>
                                    <!-- Ligne par défaut si aucun ouvrage n'est récupéré -->
                                    <tr>
                                        <td>
                                            <select class="form-select form-select-sm type-ouvrage">
                                                <option>Cache climatisation</option>
                                                <option>Habillage murale</option>
                                                <option>Autre</option>
                                            </select>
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
                                <?php else: ?>
                                    <!-- Générer une ligne pour chaque ouvrage récupéré -->
                                    <?php foreach ($ouvrages as $ouvrage): ?>
                                        <tr>
                                            <td>
                                                <select class="form-select form-select-sm type-ouvrage">
                                                    <option <?php echo ($ouvrage['type_ouvrage'] == 'Cache climatisation') ? 'selected' : ''; ?>>Cache climatisation</option>
                                                    <option <?php echo ($ouvrage['type_ouvrage'] == 'Habillage murale') ? 'selected' : ''; ?>>Habillage murale</option>
                                                    <option <?php echo (!in_array($ouvrage['type_ouvrage'], ['Cache climatisation', 'Habillage murale'])) ? 'selected' : ''; ?>>Autre</option>
                                                </select>
                                            </td>
                                            <td>
                                                <input type="text" class="form-control form-control-sm specifications" placeholder="Spécificités" value="<?php echo htmlspecialchars($ouvrage['specifications']); ?>">
                                            </td>
                                            <td>
                                                <input type="number" class="form-control form-control-sm quantite" value="<?php echo htmlspecialchars($ouvrage['quantite']); ?>" min="1">
                                            </td>
                                            <td>
                                                <input type="text" class="form-control form-control-sm dimensions" placeholder="L x l x H" value="<?php echo htmlspecialchars($ouvrage['dimensions']); ?>">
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
                                    <?php endforeach; ?>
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
                                    <textarea class="form-control" rows="4" id="notesDevis" placeholder="Ajouter des notes ou commentaires"></textarea>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="card">
                                <div class="card-body">
                                    <div class="d-flex justify-content-between mb-2">
                                        <span>Sous-total HT</span>
                                        <strong id="sousTotalHT">0 F CFA</strong>
                                    </div>
                                    <div class="d-flex justify-content-between mb-2">
                                        <span>TVA (20%)</span>
                                        <strong id="montantTVA">0 F CFA</strong>
                                    </div>
                                    <hr>
                                    <div class="d-flex justify-content-between">
                                        <h6>Total TTC</h6>
                                        <h5 id="totalTTC" class="text-primary">0 F CFA</h5>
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

<!-- Bootstrap JS et dépendances -->
<script src="https://cdn.jsdelivr.net/npm/@popperjs/core@2.11.6/dist/umd/popper.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.min.js"></script>
<script src="https://code.jquery.com/jquery-3.6.4.min.js"></script>
<!-- SweetAlert2 JS -->
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

<!-- Script personnalisé -->
<script>
    // Script complet de gestion de devis
    document.addEventListener('DOMContentLoaded', function() {
        // Variables globales
        let currentOuvrageRow = null;
        const clientModal = new bootstrap.Modal(document.getElementById('clientModal'));
        const produitModal = new bootstrap.Modal(document.getElementById('produitModal'));
        const rapport_id = <?php echo $rapport_id; ?>; // ID du rapport récupéré de l'URL

        // Initialisation de la date
        const dateInput = document.getElementById('dateDevis');
        dateInput.valueAsDate = new Date();

        // Gestion des ouvrages
        const ouvragesTableBody = document.getElementById('ouvragesTableBody');
        const ajouterOuvrageBtn = document.getElementById('ajouterOuvrage');

        // Mise à jour des totaux
        function updateTotaux() {
            let sousTotalHT = 0;
            const lignes = document.querySelectorAll('#ouvragesTableBody tr');

            lignes.forEach(ligne => {
                const quantite = parseFloat(ligne.querySelector('.quantite').value) || 0;
                const prixUnitaire = parseFloat(ligne.querySelector('.prix-unitaire').value) || 0;
                const totalLigne = quantite * prixUnitaire;

                // Mettre à jour le total de la ligne
                const totalLigneElement = ligne.querySelector('.total-ligne');
                totalLigneElement.textContent = totalLigne.toLocaleString('fr-FR', {
                    style: 'currency',
                    currency: 'XOF',
                    minimumFractionDigits: 0,
                    maximumFractionDigits: 0
                });

                sousTotalHT += totalLigne;
            });

            // Calculer TVA et total TTC
            const tauxTVA = 0.20;
            const montantTVA = sousTotalHT * tauxTVA;
            const totalTTC = sousTotalHT * (1 + tauxTVA);

            // Mettre à jour les éléments de résumé
            document.getElementById('sousTotalHT').textContent = sousTotalHT.toLocaleString('fr-FR', {
                style: 'currency',
                currency: 'XOF',
                minimumFractionDigits: 0,
                maximumFractionDigits: 0
            });

            document.getElementById('montantTVA').textContent = montantTVA.toLocaleString('fr-FR', {
                style: 'currency',
                currency: 'XOF',
                minimumFractionDigits: 0,
                maximumFractionDigits: 0
            });

            document.getElementById('totalTTC').textContent = totalTTC.toLocaleString('fr-FR', {
                style: 'currency',
                currency: 'XOF',
                minimumFractionDigits: 0,
                maximumFractionDigits: 0
            });
        }

        // Ajouter un nouvel ouvrage
        ajouterOuvrageBtn.addEventListener('click', function() {
            const nouvelleRow = document.createElement('tr');
            nouvelleRow.innerHTML = `
                <td>
                    <select class="form-select form-select-sm type-ouvrage">
                        <option>Cache climatisation</option>
                        <option>Habillage murale</option>
                        <option>Autre</option>
                    </select>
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
            `;

            // Ajouter des écouteurs d'événements pour les nouveaux éléments
            attachOuvrageEventListeners(nouvelleRow);

            ouvragesTableBody.appendChild(nouvelleRow);
            updateTotaux();
        });

        // Attacher les écouteurs d'événements aux ouvrages
        function attachOuvrageEventListeners(row) {
            // Écouteurs pour les calculs
            row.querySelectorAll('.quantite, .prix-unitaire').forEach(input => {
                input.addEventListener('input', updateTotaux);
            });

            // Bouton de suppression
            row.querySelector('.btn-supprimer-ouvrage').addEventListener('click', function() {
                if (ouvragesTableBody.rows.length > 1) {
                    row.remove();
                    updateTotaux();
                } else {
                    // Afficher une alerte si c'est la dernière ligne
                    Swal.fire({
                        title: "Information",
                        text: "Vous ne pouvez pas supprimer la dernière ligne d'ouvrage.",
                        icon: "info",
                        confirmButtonColor: "#000000"
                    });
                }
            });

            // Ouverture du modal des produits
            row.querySelector('.btn-details-produits').addEventListener('click', function() {
                currentOuvrageRow = row;

                // Réinitialiser la table des produits
                const produitTableBody = document.getElementById('produitTableBody');

                // Récupérer les produits déjà définis pour cet ouvrage
                const produitsExistants = currentOuvrageRow.dataset.produits ? JSON.parse(currentOuvrageRow.dataset.produits) : [];

                // Vider le contenu existant
                produitTableBody.innerHTML = '';

                if (produitsExistants.length > 0) {
                    // Ajouter chaque produit existant
                    produitsExistants.forEach(produit => {
                        const produitRow = document.createElement('tr');
                        produitRow.innerHTML = `
                            <td>
                                <input type="text" class="form-control form-control-sm designation-produit" placeholder="Nom du produit" value="${produit.designation}">
                            </td>
                            <td>
                                <input type="number" class="form-control form-control-sm quantite-produit" value="${produit.quantite}" min="1">
                            </td>
                            <td>
                                <select class="form-select form-select-sm unite-produit">
                                    <option ${produit.unite === 'm²' ? 'selected' : ''}>m²</option>
                                    <option ${produit.unite === 'ml' ? 'selected' : ''}>ml</option>
                                    <option ${produit.unite === 'Pièce' ? 'selected' : ''}>Pièce</option>
                                    <option ${produit.unite === 'kg' ? 'selected' : ''}>kg</option>
                                </select>
                            </td>
                            <td>
                                <input type="number" class="form-control form-control-sm prix-unitaire-produit" value="${produit.prixUnitaire}" min="0" step="0.01">
                            </td>
                            <td class="total-produit"></td>
                            <td>
                                <button class="btn btn-danger btn-sm btn-supprimer-produit">
                                    <i class="fas fa-trash"></i>
                                </button>
                            </td>
                        `;
                        attachProduitEventListeners(produitRow);
                        produitTableBody.appendChild(produitRow);
                    });
                } else {
                    // Ajouter une première ligne de produit vide
                    ajouterProduitRow();
                }

                calculerTotalProduits();
                produitModal.show();
            });
        }

        // Initialiser les écouteurs pour les lignes d'ouvrages existantes
        document.querySelectorAll('#ouvragesTableBody tr').forEach(row => {
            attachOuvrageEventListeners(row);
        });

        // Gestion des produits
        const ajouterProduitBtn = document.getElementById('ajouterProduit');
        const produitTableBody = document.getElementById('produitTableBody');

        // Ajouter une ligne de produit
        function ajouterProduitRow() {
            const nouvelleRow = document.createElement('tr');
            nouvelleRow.innerHTML = `
                <td>
                    <input type="text" class="form-control form-control-sm designation-produit" placeholder="Nom du produit">
                </td>
                <td>
                    <input type="number" class="form-control form-control-sm quantite-produit" value="1" min="1">
                </td>
                <td>
                    <select class="form-select form-select-sm unite-produit">
                        <option>m²</option>
                        <option>ml</option>
                        <option>Pièce</option>
                        <option>kg</option>
                    </select>
                </td>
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

            // Attacher les écouteurs d'événements
            attachProduitEventListeners(nouvelleRow);

            produitTableBody.appendChild(nouvelleRow);
            calculerTotalProduits();
        }

        // Événement pour ajouter un produit
        ajouterProduitBtn.addEventListener('click', ajouterProduitRow);

        // Calculer le total des produits
        function calculerTotalProduits() {
            let totalProduits = 0;
            const produitRows = document.querySelectorAll('#produitTableBody tr');

            produitRows.forEach(row => {
                const quantite = parseFloat(row.querySelector('.quantite-produit').value) || 0;
                const prixUnitaire = parseFloat(row.querySelector('.prix-unitaire-produit').value) || 0;
                const totalProduit = quantite * prixUnitaire;

                // Mettre à jour le total du produit
                const totalProduitElement = row.querySelector('.total-produit');
                totalProduitElement.textContent = totalProduit.toLocaleString('fr-FR', {
                    style: 'currency',
                    currency: 'XOF',
                    minimumFractionDigits: 0,
                    maximumFractionDigits: 0
                });

                totalProduits += totalProduit;
            });

            // Mettre à jour le total des produits
            document.getElementById('totalProduits').textContent = totalProduits.toLocaleString('fr-FR', {
                style: 'currency',
                currency: 'XOF',
                minimumFractionDigits: 0,
                maximumFractionDigits: 0
            });
        }

        // Attacher les écouteurs d'événements aux produits
        function attachProduitEventListeners(row) {
            // Écouteurs pour les calculs
            row.querySelectorAll('.quantite-produit, .prix-unitaire-produit').forEach(input => {
                input.addEventListener('input', calculerTotalProduits);
            });

            // Bouton de suppression
            row.querySelector('.btn-supprimer-produit').addEventListener('click', function() {
                if (produitTableBody.rows.length > 1) {
                    row.remove();
                    calculerTotalProduits();
                } else {
                    // Si c'est la dernière ligne, juste vider les champs
                    row.querySelector('.designation-produit').value = '';
                    row.querySelector('.quantite-produit').value = '1';
                    row.querySelector('.prix-unitaire-produit').value = '0';
                    calculerTotalProduits();
                }
            });
        }

        // Validation des produits
        const validerProduitsBtn = document.getElementById('validerProduits');
        validerProduitsBtn.addEventListener('click', function() {
            if (currentOuvrageRow) {
                // Collecter les informations des produits
                const produitsData = [];
                const produitRows = document.querySelectorAll('#produitTableBody tr');

                produitRows.forEach(row => {
                    const designation = row.querySelector('.designation-produit').value.trim();
                    const quantite = parseFloat(row.querySelector('.quantite-produit').value) || 0;
                    const unite = row.querySelector('.unite-produit').value;
                    const prixUnitaire = parseFloat(row.querySelector('.prix-unitaire-produit').value) || 0;

                    if (designation && quantite > 0) {
                        produitsData.push({
                            designation,
                            quantite,
                            unite,
                            prixUnitaire
                        });
                    }
                });

                // Stocker les produits comme attribut de données sur la ligne d'ouvrage
                currentOuvrageRow.dataset.produits = JSON.stringify(produitsData);

                // Mise à jour du prix unitaire de l'ouvrage si non défini et que des produits ont été ajoutés
                if (parseFloat(currentOuvrageRow.querySelector('.prix-unitaire').value) === 0 && produitsData.length > 0) {
                    let totalProduits = 0;
                    produitsData.forEach(produit => {
                        totalProduits += produit.quantite * produit.prixUnitaire;
                    });
                    // Diviser par la quantité de l'ouvrage pour obtenir le prix unitaire
                    const quantiteOuvrage = parseFloat(currentOuvrageRow.querySelector('.quantite').value) || 1;
                    currentOuvrageRow.querySelector('.prix-unitaire').value = (totalProduits / quantiteOuvrage).toFixed(2);
                    updateTotaux();
                }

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
            }
        });

        // Enregistrement du devis
        const enregistrerDevisBtn = document.getElementById('enregistrerDevis');
        enregistrerDevisBtn.addEventListener('click', function() {
            // Vérification des données obligatoires
            const clientNom = document.getElementById('clientNom').value.trim();
            if (!clientNom) {
                Swal.fire({
                    title: "Information manquante",
                    text: "Veuillez renseigner les informations du client avant d'enregistrer le devis.",
                    icon: "warning",
                    confirmButtonColor: "#000000"
                });
                return;
            }

            // Vérification des ouvrages
            const ouvrageRows = document.querySelectorAll('#ouvragesTableBody tr');
            let ouvrageValide = false;

            ouvrageRows.forEach(row => {
                const specifications = row.querySelector('.specifications').value.trim();
                const prixUnitaire = parseFloat(row.querySelector('.prix-unitaire').value) || 0;

                if (specifications && prixUnitaire > 0) {
                    ouvrageValide = true;
                }
            });

            if (!ouvrageValide) {
                Swal.fire({
                    title: "Information manquante",
                    text: "Veuillez renseigner au moins un ouvrage avec des spécifications et un prix unitaire.",
                    icon: "warning",
                    confirmButtonColor: "#000000"
                });
                return;
            }

            // Collecter les informations du client
            const clientData = {
                nom: document.getElementById('clientNom').value.trim(),
                telephone: document.getElementById('clientTelephone').value.trim(),
                email: document.getElementById('clientEmail').value.trim(),
                localisation: document.getElementById('clientLocalisation').value.trim()
            };

            // Collecter les informations des ouvrages
            const ouvragesData = [];

            ouvrageRows.forEach(row => {
                const ouvrage = {
                    type: row.querySelector('.type-ouvrage').value,
                    specifications: row.querySelector('.specifications').value.trim(),
                    quantite: parseFloat(row.querySelector('.quantite').value) || 0,
                    dimensions: row.querySelector('.dimensions').value.trim(),
                    prixUnitaire: parseFloat(row.querySelector('.prix-unitaire').value) || 0,
                    produits: row.dataset.produits ? JSON.parse(row.dataset.produits) : []
                };

                ouvragesData.push(ouvrage);
            });

            // Autres informations du devis
            const devisData = {
                date: document.getElementById('dateDevis').value,
                statut: document.getElementById('statutDevis').value,
                codeProjet: document.getElementById('codeProjet').value,
                notes: document.getElementById('notesDevis').value.trim(),
                totalHT: parseFloat(document.getElementById('sousTotalHT').textContent.replace(/[^\d.-]/g, '')),
                tva: parseFloat(document.getElementById('montantTVA').textContent.replace(/[^\d.-]/g, '')),
                totalTTC: parseFloat(document.getElementById('totalTTC').textContent.replace(/[^\d.-]/g, ''))
            };

            // Préparer les données pour l'envoi
            const donneesCompletesDevis = {
                client: clientData,
                ouvrages: ouvragesData,
                devis: devisData,
                rapport_id: rapport_id // Ajouter l'ID du rapport pour la référence
            };

            // Animation de chargement
            Swal.fire({
                title: 'Enregistrement en cours',
                html: 'Veuillez patienter pendant l\'enregistrement du devis...',
                allowOutsideClick: false,
                didOpen: () => {
                    Swal.showLoading();
                }
            });

            // Envoyer les données au serveur
            fetch('controller/enregistrer_devis.php', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                    },
                    body: JSON.stringify(donneesCompletesDevis)
                })
                .then(response => response.json())
                .then(resultat => {
                    if (resultat.success) {
                        // Afficher un message de succès
                        Swal.fire({
                            title: "Devis enregistré",
                            text: `Devis enregistré avec succès. Numéro de devis : ${resultat.devisId}`,
                            icon: "success",
                            confirmButtonColor: "#000000",
                            confirmButtonText: "Retour aux rapports",
                            showCancelButton: true,
                            cancelButtonText: "Rester sur cette page"
                        }).then((result) => {
                            if (result.isConfirmed) {
                                window.location.href = 'index.php';
                            }
                        });
                    } else {
                        // Afficher un message d'erreur
                        Swal.fire({
                            title: "Erreur",
                            text: `Erreur lors de l'enregistrement : ${resultat.message}`,
                            icon: "error",
                            confirmButtonColor: "#000000"
                        });
                    }
                })
                .catch(erreur => {
                    console.error('Erreur:', erreur);
                    Swal.fire({
                        title: "Erreur",
                        text: "Une erreur est survenue lors de l'enregistrement du devis.",
                        icon: "error",
                        confirmButtonColor: "#000000"
                    });
                });
        });

        // Initialiser les totaux
        updateTotaux();
        // Si un rapport est chargé, mettre à jour le modal client avec les informations du client
        if (rapport_id > 0) {
            // Afficher une notification
            Swal.fire({
                title: "Rapport chargé",
                text: "Les données du rapport ont été chargées avec succès. Vous pouvez maintenant ajouter les prix et produits pour générer le devis.",
                icon: "info",
                timer: 3000,
                showConfirmButton: false
            });
        }
    });
</script>
</body>

</html>


<!-- Modal Détails Client -->
<div class="modal fade" id="clientModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Détails du Client</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div class="mb-3">
                    <label class="form-label">Nom</label>
                    <input type="text" class="form-control" id="clientNom" placeholder="Nom du client" value="<?php echo ($client_info) ? htmlspecialchars($client_info['nom']) : ''; ?>">
                </div>
                <div class="mb-3">
                    <label class="form-label">Téléphone</label>
                    <input type="tel" class="form-control" id="clientTelephone" placeholder="Numéro de téléphone" value="<?php echo ($client_info) ? htmlspecialchars($client_info['telephone']) : ''; ?>">
                </div>
                <div class="mb-3">
                    <label class="form-label">Email</label>
                    <input type="email" class="form-control" id="clientEmail" placeholder="Adresse email" value="<?php echo ($client_info) ? htmlspecialchars($client_info['email']) : ''; ?>">
                </div>
                <div class="mb-3">
                    <label class="form-label">Localisation</label>
                    <input type="text" class="form-control" id="clientLocalisation" placeholder="Adresse du client" value="<?php echo ($client_info) ? htmlspecialchars($client_info['localisation']) : ''; ?>">
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Fermer</button>
                <button type="button" class="btn btn-primary" id="enregistrerClient">Enregistrer</button>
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
                        <tr>
                            <td>
                                <input type="text" class="form-control form-control-sm designation-produit" placeholder="Nom du produit">
                            </td>
                            <td>
                                <input type="number" class="form-control form-control-sm quantite-produit" value="1" min="1">
                            </td>
                            <td>
                                <select class="form-select form-select-sm unite-produit">
                                    <option>m²</option>
                                    <option>ml</option>
                                    <option>Pièce</option>
                                    <option>kg</option>
                                </select>
                            </td>
                            <td>
                                <input type="number" class="form-control form-control-sm prix-unitaire-produit" value="0" min="0" step="0.01">
                            </td>
                            <td class="total-produit">0 F CFA</td>
                            <td>
                                <button class="btn btn-danger btn-sm btn-supprimer-produit">
                                    <i class="fas fa-trash"></i>
                                </button>
                            </td>
                        </tr>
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
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Fermer</button>
                <button type="button" class="btn btn-primary" id="validerProduits">Valider</button>
            </div>
        </div>
    </div>
</div>