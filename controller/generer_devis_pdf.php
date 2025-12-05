<?php
require_once('../config/config.php');

// Vérifier l'ID du devis passé en paramètre
$devis_id = isset($_GET['id']) ? intval($_GET['id']) : 0;

if ($devis_id <= 0) {
    die("ID de devis invalide");
}

// Démarrer la session pour vérifier le rôle de l'utilisateur
session_start();
$isBureauEtude = ($_SESSION['user']['role_id'] ?? 0) == 1; // 1 = bureau d'étude

// Récupérer les détails du devis
function recupererDetailsDevis($pdo, $devis_id) {
    try {
        // Récupérer les informations du devis avec le code projet
        $query_devis = "
            SELECT 
                d.id, 
                d.code_devis, 
                d.date_devis, 
                d.statut, 
                d.notes,
                d.total_ttc,
                d.rapport_id,
                r.code_projet,
                c.nom as client_nom, 
                c.telephone as client_telephone, 
                c.email as client_email, 
                c.localisation as client_localisation
            FROM devis d
            LEFT JOIN rapports r ON d.rapport_id = r.id
            JOIN clients1 c ON d.client_id = c.id
            WHERE d.id = :devis_id
        ";
        
        $stmt_devis = $pdo->prepare($query_devis);
        $stmt_devis->bindParam(':devis_id', $devis_id, PDO::PARAM_INT);
        $stmt_devis->execute();
        $devis = $stmt_devis->fetch(PDO::FETCH_ASSOC);
        
        if (!$devis) {
            return null;
        }
        
        // Récupérer les lignes de devis (ouvrages)
        $query_ouvrages = "
            SELECT 
                dl.id as ligne_devis_id,
                dl.ouvrage_id,
                dl.type_ouvrage,
                dl.specifications,
                dl.dimensions,
                dl.quantite, 
                dl.prix_unitaire,
                dl.total_ligne
            FROM devis_lignes dl
            WHERE dl.devis_id = :devis_id
        ";
        
        $stmt_ouvrages = $pdo->prepare($query_ouvrages);
        $stmt_ouvrages->bindParam(':devis_id', $devis_id, PDO::PARAM_INT);
        $stmt_ouvrages->execute();
        $ouvrages = $stmt_ouvrages->fetchAll(PDO::FETCH_ASSOC);
        
        // Récupérer les produits de chaque ouvrage
        foreach ($ouvrages as &$ouvrage) {
            $query_produits = "
                SELECT 
                    dlp.id,
                    dlp.product_id,
                    p.product_name as designation,
                    p.unit as unite,
                    dlp.quantite_utilisee as quantite,
                    dlp.prix_unitaire,
                    dlp.total_produit,
                    c.libelle as categorie
                FROM devis_ligne_produits dlp
                JOIN products p ON dlp.product_id = p.id
                LEFT JOIN categories c ON p.category = c.id
                WHERE dlp.devis_ligne_id = :ligne_devis_id
                ORDER BY COALESCE(c.libelle, 'ZZZ'), p.product_name
            ";
            
            $stmt_produits = $pdo->prepare($query_produits);
            $stmt_produits->bindParam(':ligne_devis_id', $ouvrage['ligne_devis_id'], PDO::PARAM_INT);
            $stmt_produits->execute();
            $produits = $stmt_produits->fetchAll(PDO::FETCH_ASSOC);
            
            // Ajouter les produits à l'ouvrage
            $ouvrage['produits'] = $produits;
        }
        
        return [
            'devis' => $devis,
            'ouvrages' => $ouvrages
        ];
        
    } catch (PDOException $e) {
        error_log("Erreur lors de la récupération des détails du devis: " . $e->getMessage());
        return null;
    }
}

// Récupérer les détails du devis
$details = recupererDetailsDevis($pdo, $devis_id);

if (!$details) {
    die("Impossible de récupérer les détails du devis");
}

// Fonction pour formater les prix selon le rôle
function formatPrix($montant, $isBureauEtude) {
    if ($isBureauEtude) {
        return '***'; // Masquer les prix pour le bureau d'étude
    }
    return number_format($montant, 0, ',', ' ') . ' F CFA';
}

// Récupérer la date au format français
$date_fr = date("d/m/Y", strtotime($details['devis']['date_devis']));

// Formater le numéro de téléphone
$tel = $details['devis']['client_telephone'];
$tel_formatte = !empty($tel) ? preg_replace('/(\d{2})(\d{2})(\d{2})(\d{2})(\d{2})/', '$1 $2 $3 $4 $5', $tel) : '';
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Devis - <?php echo htmlspecialchars($details['devis']['code_devis']); ?></title>
    <style>
        :root {
            --primary: #374151;
            --secondary: #6B7280;
            --accent: #3B82F6;
            --success: #10B981;
            --warning: #F59E0B;
            --danger: #EF4444;
            --light: #F3F4F6;
            --dark: #1F2937;
        }
        
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        
        body {
            font-family: 'Arial', sans-serif;
            line-height: 1.6;
            color: var(--dark);
            background-color: white;
            font-size: 14px;
        }
        
        .container {
            max-width: 1000px;
            margin: 0 auto;
            padding: 20px;
        }
        
        .header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 40px;
            border-bottom: 3px solid var(--accent);
            padding-bottom: 20px;
        }
        
        .logo-container {
            width: 150px;
        }
        
        .logo {
            max-width: 100%;
            height: auto;
        }
        
        .devis-info {
            text-align: right;
        }
        
        .devis-info h1 {
            font-size: 24px;
            color: var(--accent);
            margin-bottom: 10px;
        }
        
        .devis-info .badge {
            display: inline-block;
            padding: 5px 10px;
            border-radius: 4px;
            font-size: 12px;
            font-weight: bold;
            margin-bottom: 10px;
        }
        
        .badge-brouillon { background-color: #FEF3C7; color: #92400E; }
        .badge-encours { background-color: #DBEAFE; color: #1E40AF; }
        .badge-valide { background-color: #D1FAE5; color: #065F46; }
        .badge-archive { background-color: #E5E7EB; color: #4B5563; }
        
        .section {
            margin-bottom: 30px;
        }
        
        .section-title {
            font-size: 18px;
            color: var(--primary);
            margin-bottom: 15px;
            border-bottom: 1px solid var(--light);
            padding-bottom: 5px;
        }
        
        .client-grid {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 20px;
        }
        
        .client-card {
            background-color: var(--light);
            border-radius: 8px;
            padding: 15px;
        }
        
        .client-card h3 {
            font-size: 16px;
            margin-bottom: 10px;
            color: var(--accent);
        }
        
        .client-detail {
            margin-bottom: 5px;
        }
        
        .client-detail strong {
            display: inline-block;
            width: 100px;
        }
        
        table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 20px;
        }
        
        table th {
            background-color: var(--primary);
            color: white;
            text-align: left;
            padding: 10px;
            font-size: 14px;
        }
        
        table td {
            padding: 10px;
            border-bottom: 1px solid var(--light);
            font-size: 14px;
        }
        
        /* Style pour les ouvrages */
        .ouvrage-row {
            background-color: #F9FAFB;
        }
        
        .ouvrage-row td {
            font-weight: bold;
        }
        
        /* Style pour les produits */
        .produit-row td {
            padding-left: 20px;
            background-color: white;
            font-size: 13px;
        }
        
        .produit-categorie {
            background-color: #F3F4F6;
            font-weight: 600;
        }
        
        .produit-categorie td {
            padding-left: 20px;
            font-style: italic;
            color: var(--secondary);
        }
        
        .total-section {
            text-align: right;
            margin-top: 30px;
            margin-bottom: 30px;
        }
        
        .total-table {
            width: 300px;
            margin-left: auto;
            border: none;
        }
        
        .total-table td {
            padding: 5px 10px;
        }
        
        .total-table .total-label {
            font-weight: bold;
            color: var(--primary);
        }
        
        .total-table .total-value {
            font-weight: bold;
            font-size: 18px;
            color: var(--accent);
        }
        
        .notes-section {
            background-color: #F9FAFB;
            border-radius: 8px;
            padding: 15px;
            margin-bottom: 30px;
        }
        
        .footer {
            text-align: center;
            margin-top: 50px;
            padding-top: 20px;
            border-top: 1px solid var(--light);
            color: var(--secondary);
            font-size: 12px;
        }
        
        .footer p {
            margin-bottom: 5px;
        }
        
        @media print {
            body {
                font-size: 12px;
            }
            
            .container {
                padding: 10px;
            }
            
            .devis-info h1 {
                font-size: 20px;
            }
            
            .section-title {
                font-size: 16px;
            }
            
            table th, table td {
                padding: 8px;
                font-size: 12px;
            }
            
            .produit-row td {
                font-size: 11px;
            }
            
            .total-table .total-value {
                font-size: 16px;
            }
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="header">
            <div class="logo-container">
                <img src="../assets/img/logo.png" alt="Logo DYM" class="logo">
            </div>
            <div class="devis-info">
                <h1>DEVIS</h1>
                <?php
                $statut_class = '';
                switch(strtolower($details['devis']['statut'])) {
                    case 'brouillon': $statut_class = 'badge-brouillon'; break;
                    case 'en cours': $statut_class = 'badge-encours'; break;
                    case 'validé': $statut_class = 'badge-valide'; break;
                    default: $statut_class = 'badge-archive';
                }
                ?>
                <div class="badge <?php echo $statut_class; ?>"><?php echo htmlspecialchars($details['devis']['statut']); ?></div>
                <p><strong>Référence :</strong> <?php echo htmlspecialchars($details['devis']['code_devis']); ?></p>
                <p><strong>Projet :</strong> <?php echo htmlspecialchars($details['devis']['code_projet'] ?? 'N/A'); ?></p>
                <p><strong>Date :</strong> <?php echo $date_fr; ?></p>
            </div>
        </div>
        
        <div class="section">
            <div class="client-grid">
                <div class="client-card">
                    <h3>Client</h3>
                    <div class="client-detail">
                        <strong>Nom :</strong> <?php echo htmlspecialchars($details['devis']['client_nom']); ?>
                    </div>
                    <?php if (!empty($tel_formatte)) : ?>
                    <div class="client-detail">
                        <strong>Téléphone :</strong> <?php echo $tel_formatte; ?>
                    </div>
                    <?php endif; ?>
                    <?php if (!empty($details['devis']['client_email'])) : ?>
                    <div class="client-detail">
                        <strong>Email :</strong> <?php echo htmlspecialchars($details['devis']['client_email']); ?>
                    </div>
                    <?php endif; ?>
                </div>
                <div class="client-card">
                    <h3>Localisation</h3>
                    <p><?php echo nl2br(htmlspecialchars($details['devis']['client_localisation'])); ?></p>
                </div>
            </div>
        </div>
        
        <div class="section">
            <h2 class="section-title">Détails des prestations</h2>
            <table>
                <thead>
                    <tr>
                        <th width="40%">Désignation</th>
                        <th width="15%">Quantité</th>
                        <?php if (!$isBureauEtude): ?>
                            <th width="20%">Prix unitaire</th>
                            <th width="25%">Total</th>
                        <?php endif; ?>
                    </tr>
                </thead>
                <tbody>
                    <?php 
                    $total_devis = 0;
                    foreach ($details['ouvrages'] as $index => $ouvrage): 
                        $prix_unitaire = $ouvrage['prix_unitaire'];
                        $total_ouvrage = $prix_unitaire;
                        $total_devis += $total_ouvrage;
                    ?>
                        <tr class="ouvrage-row">
                            <td>
                                <strong><?php echo htmlspecialchars($ouvrage['type_ouvrage']); ?></strong>
                                <?php if (!empty($ouvrage['specifications'])): ?>
                                <br><span><?php echo htmlspecialchars($ouvrage['specifications']); ?></span>
                                <?php endif; ?>
                            </td>
                            <td><?php echo htmlspecialchars($ouvrage['quantite']); ?></td>
                            <?php if (!$isBureauEtude): ?>
                                <td><?php echo formatPrix($prix_unitaire, $isBureauEtude); ?></td>
                                <td><?php echo formatPrix($total_ouvrage, $isBureauEtude); ?></td>
                            <?php endif; ?>
                        </tr>

                        <?php if (!empty($ouvrage['produits'])): ?>
                            <?php 
                            $produits_par_categorie = [];
                            foreach ($ouvrage['produits'] as $produit) {
                                $categorie = !empty($produit['categorie']) ? $produit['categorie'] : 'Sans catégorie';
                                if (!isset($produits_par_categorie[$categorie])) {
                                    $produits_par_categorie[$categorie] = [];
                                }
                                $produits_par_categorie[$categorie][] = $produit;
                            }
                            
                            foreach ($produits_par_categorie as $categorie => $produits): 
                            ?>
                                <tr class="produit-categorie">
                                    <td colspan="<?php echo $isBureauEtude ? 2 : 4; ?>">Catégorie : <?php echo htmlspecialchars($categorie); ?></td>
                                </tr>
                                <?php foreach ($produits as $produit): ?>
                                    <tr class="produit-row">
                                        <td><?php echo htmlspecialchars($produit['designation']); ?></td>
                                        <td><?php echo htmlspecialchars($produit['quantite']); ?></td>
                                        <?php if (!$isBureauEtude): ?>
                                            <td><?php echo formatPrix($produit['prix_unitaire'], $isBureauEtude); ?></td>
                                            <td><?php echo formatPrix($produit['quantite'] * $produit['prix_unitaire'], $isBureauEtude); ?></td>
                                        <?php endif; ?>
                                    </tr>
                                <?php endforeach; ?>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        
        <?php if (!$isBureauEtude): ?>
        <div class="total-section">
            <table class="total-table">
                <tr>
                    <td class="total-label">Total :</td>
                    <td class="total-value"><?php echo formatPrix($details['devis']['total_ttc'], $isBureauEtude); ?></td>
                </tr>
            </table>
        </div>
        <?php endif; ?>

        <?php if (!empty($details['devis']['notes'])): ?>
        <div class="notes-section">
            <h2 class="section-title">Notes</h2>
            <p><?php echo nl2br(htmlspecialchars($details['devis']['notes'])); ?></p>
        </div>
        <?php endif; ?>

        <div class="footer">
            <p><strong>DYM Manufacture</strong> - Des machines et des hommes</p>
            <p>Abidjan, Côte d'Ivoire</p>
            <!-- <p>Ce devis est valable 30 jours à compter de sa date d'émission.</p> -->
        </div>
    </div>

    <script>
        // Lancer l'impression automatiquement
        window.onload = function() {
            window.print();
        }
    </script>
</body>
</html>