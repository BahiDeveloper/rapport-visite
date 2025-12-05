<?php
session_start();
require_once('../config/config.php');

try {
    if (!isset($_GET['id'])) {
        throw new Exception('ID du devis manquant');
    }

    $devis_id = (int)$_GET['id'];

    // Récupérer les informations du devis
    $query_devis = "
        SELECT 
            d.*,
            c.nom as nom_client,
            c.telephone as telephone_client,
            c.email as email_client,
            c.localisation as localisation_client,
            c.en_chantier as client_en_chantier,
            c.habitation as client_habitation,
            c.created_at as client_created_at,
            r.code_projet as code_rapport,
            r.niveau_projet as niveau_projet,
            r.version_visite as version_visite
        FROM devis d
        LEFT JOIN clients1 c ON d.client_id = c.id
        LEFT JOIN rapports r ON d.rapport_id = r.id
        WHERE d.id = ?
    ";
    
    $stmt = $pdo->prepare($query_devis);
    $stmt->execute([$devis_id]);
    $devis = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$devis) {
        throw new Exception('Devis non trouvé');
    }

    // Récupérer les lignes du devis avec les ouvrages
    $query_lignes = "
        SELECT 
            dl.*,
            o.designation_ouvrage,
            o.type_ouvrage,
            o.nombre as nombre_ouvrage,
            o.longueur,
            o.largeur,
            o.hauteur,
            o.observation as observation_ouvrage
        FROM devis_lignes dl
        LEFT JOIN ouvrages o ON dl.ouvrage_id = o.id
        WHERE dl.devis_id = ?
        ORDER BY dl.id
    ";
    
    $stmt_lignes = $pdo->prepare($query_lignes);
    $stmt_lignes->execute([$devis_id]);
    $lignes = $stmt_lignes->fetchAll(PDO::FETCH_ASSOC);

    // Récupérer les produits pour chaque ligne
    $query_produits = "
        SELECT 
            dlp.*,
            p.product_name as nom_produit,
            p.unit as unite_produit
        FROM devis_ligne_produits dlp
        LEFT JOIN products p ON dlp.product_id = p.id
        WHERE dlp.devis_ligne_id = ?
        ORDER BY dlp.id
    ";
    
    $stmt_produits = $pdo->prepare($query_produits);

    // Nom du fichier
    $filename = 'Devis_' . $devis['code_devis'] . '_' . date('Y-m-d') . '.xls';
    
    // Headers pour forcer le téléchargement Excel
    header('Content-Type: application/vnd.ms-excel; charset=UTF-8');
    header('Content-Disposition: attachment;filename="' . $filename . '"');
    header('Cache-Control: max-age=0');
    header('Expires: 0');
    header('Pragma: public');
    
    // Commencer la sortie Excel
    echo "\xEF\xBB\xBF"; // BOM UTF-8 pour Excel
    
    ?>
    <html>
    <head>
        <meta charset="UTF-8">
        <style>
            table { 
                border-collapse: collapse; 
                width: 100%; 
                font-family: 'Times New Roman', serif; 
                font-size: 12px;
            }
            .header { 
                font-size: 18px; 
                font-weight: bold; 
                text-align: center; 
                background-color: #000000; 
                color: white; 
                padding: 12px;
                border: 2px solid #000000;
            }
            .title { 
                font-size: 16px; 
                font-weight: bold; 
                text-align: center; 
                background-color: #C0C0C0; 
                padding: 10px;
                border: 1px solid #000000;
            }
            .section-header { 
                font-size: 13px; 
                font-weight: bold; 
                background-color: #E0E0E0; 
                padding: 8px; 
                border: 1px solid #000000; 
                text-align: center;
            }
            .table-header { 
                font-weight: bold; 
                background-color: #D0D0D0; 
                text-align: center; 
                border: 2px solid #000000; 
                padding: 10px; 
                font-size: 12px;
            }
            .cell { 
                border: 1px solid #000000; 
                padding: 8px; 
                font-size: 11px; 
                vertical-align: top;
            }
            .cell-center { 
                border: 1px solid #000000; 
                padding: 8px; 
                text-align: center; 
                font-size: 11px; 
                vertical-align: top;
            }
            .cell-right { 
                border: 1px solid #000000; 
                padding: 8px; 
                text-align: right; 
                font-size: 11px; 
                vertical-align: top;
            }
            .ouvrage-row { 
                background-color: #F0F0F0; 
                font-weight: bold; 
            }
            .detail-row { 
                background-color: #F8F8F8; 
                font-size: 10px; 
                font-style: italic; 
            }
            .produit-row { 
                background-color: #FAFAFA; 
                font-size: 10px; 
            }
            .total-row { 
                background-color: #D0D0D0; 
                font-weight: bold; 
                font-size: 13px; 
                border: 2px solid #000000; 
            }
            .info-label { 
                font-weight: bold; 
                background-color: #F0F0F0; 
                padding: 6px; 
                border: 1px solid #000000;
                width: 120px;
            }
            .info-value { 
                padding: 6px; 
                border: 1px solid #000000;
            }
            .grand-total {
                background-color: #E0E0E0;
                font-size: 14px;
                font-weight: bold;
                border: 3px solid #000000;
            }
        </style>
    </head>
    <body>
        <table>
            <!-- En-tête principal -->
            <tr>
                <td colspan="6" class="header">DYM METALLURGIE</td>
            </tr>
            <tr>
                <td colspan="6" style="height: 10px; border: none;">&nbsp;</td>
            </tr>
            
            <!-- Titre du devis -->
            <tr>
                <td colspan="6" class="title">DEVIS N° <?php echo htmlspecialchars($devis['code_devis']); ?></td>
            </tr>
            <tr>
                <td colspan="6" style="height: 10px; border: none;">&nbsp;</td>
            </tr>
            
            <!-- Informations client et devis -->
            <tr>
                <td colspan="3" class="section-header">INFORMATIONS CLIENT</td>
                <td colspan="3" class="section-header">INFORMATIONS DEVIS</td>
            </tr>
            <tr>
                <td class="info-label">Nom du client :</td>
                <td class="info-value" colspan="2"><?php echo htmlspecialchars($devis['nom_client']); ?></td>
                <td class="info-label">Date :</td>
                <td class="info-value" colspan="2"><?php echo date('d/m/Y', strtotime($devis['date_devis'])); ?></td>
            </tr>
            <tr>
                <td class="info-label">Telephone :</td>
                <td class="info-value" colspan="2"><?php echo htmlspecialchars($devis['telephone_client']); ?></td>
                <td class="info-label">Statut :</td>
                <td class="info-value" colspan="2"><?php echo htmlspecialchars($devis['statut']); ?></td>
            </tr>
            <tr>
                <td class="info-label">Email :</td>
                <td class="info-value" colspan="2"><?php echo htmlspecialchars($devis['email_client'] ?: 'Non renseigné'); ?></td>
                <?php if ($devis['code_rapport']): ?>
                <td class="info-label">Code projet :</td>
                <td class="info-value" colspan="2"><?php echo htmlspecialchars($devis['code_rapport']); ?></td>
                <?php else: ?>
                <td class="info-label">Référence :</td>
                <td class="info-value" colspan="2"><?php echo htmlspecialchars($devis['code_devis']); ?></td>
                <?php endif; ?>
            </tr>
            
            <?php if (!empty($devis['localisation_client'])): ?>
            <tr>
                <td class="info-label">Localisation :</td>
                <td class="info-value" colspan="5"><?php echo htmlspecialchars($devis['localisation_client']); ?></td>
            </tr>
            <?php endif; ?>
            
            <?php if ($devis['client_en_chantier'] || $devis['client_habitation']): ?>
            <tr>
                <td class="info-label">Type de client :</td>
                <td class="info-value" colspan="5">
                    <?php 
                    $types = [];
                    if ($devis['client_en_chantier']) $types[] = 'En chantier';
                    if ($devis['client_habitation']) $types[] = 'Habitation';
                    echo !empty($types) ? implode(' et ', $types) : 'Client standard';
                    ?>
                </td>
            </tr>
            <?php endif; ?>
            
            <?php if ($devis['code_rapport'] && $devis['niveau_projet']): ?>
            <tr>
                <td class="info-label">Niveau projet :</td>
                <td class="info-value" colspan="2">
                    <?php 
                    switch($devis['niveau_projet']) {
                        case 'M': echo 'Moyen'; break;
                        case 'P': echo 'Petit'; break;
                        case 'G': echo 'Grand'; break;
                        default: echo htmlspecialchars($devis['niveau_projet']);
                    }
                    ?>
                </td>
                <td class="info-label">Version visite :</td>
                <td class="info-value" colspan="2">Version <?php echo $devis['version_visite']; ?></td>
            </tr>
            <?php endif; ?>
            
            <tr>
                <td colspan="6" style="height: 15px; border: none;">&nbsp;</td>
            </tr>
            
            <!-- En-têtes du tableau -->
            <tr>
                <td class="table-header" style="width: 50px;">N°</td>
                <td class="table-header" style="width: 250px;">DESIGNATION</td>
                <td class="table-header" style="width: 80px;">QUANTITE</td>
                <td class="table-header" style="width: 100px;">PRIX UNITAIRE</td>
                <td class="table-header" style="width: 120px;">MONTANT TOTAL</td>
                <td class="table-header" style="width: 150px;">OBSERVATIONS</td>
            </tr>
            
            <?php
            $numero_ligne = 1;
            $total_general = 0;
            
            foreach ($lignes as $ligne):
                $total_general += $ligne['total_ligne'];
            ?>
            
            <!-- Ligne principale de l'ouvrage -->
            <tr class="ouvrage-row">
                <td class="cell-center"><?php echo $numero_ligne; ?></td>
                <td class="cell">
                    <strong><?php echo htmlspecialchars($ligne['designation_ouvrage']); ?></strong>
                    <?php if (!empty($ligne['type_ouvrage'])): ?>
                        <br/>Type: <?php echo htmlspecialchars($ligne['type_ouvrage']); ?>
                    <?php endif; ?>
                </td>
                <td class="cell-center"><?php echo $ligne['quantite']; ?> unité(s)</td>
                <td class="cell-right"><?php echo number_format($ligne['prix_unitaire'], 0, ',', ' '); ?> F CFA</td>
                <td class="cell-right"><strong><?php echo number_format($ligne['total_ligne'], 0, ',', ' '); ?> F CFA</strong></td>
                <td class="cell"><?php echo htmlspecialchars($ligne['specifications'] ?? ''); ?></td>
            </tr>
            
            <!-- Dimensions du devis_lignes -->
            <?php if (!empty($ligne['dimensions'])): ?>
            <tr class="detail-row">
                <td class="cell">&nbsp;</td>
                <td class="cell" colspan="5">
                    Dimensions spécifiées: <?php echo htmlspecialchars($ligne['dimensions']); ?>
                </td>
            </tr>
            <?php endif; ?>
            
            <!-- Mesures de l'ouvrage original -->
            <?php if ($ligne['longueur'] > 0 || $ligne['largeur'] > 0 || $ligne['hauteur'] > 0): ?>
            <tr class="detail-row">
                <td class="cell">&nbsp;</td>
                <td class="cell" colspan="5">
                    Mesures de l'ouvrage: 
                    <?php 
                    $mesures = [];
                    if ($ligne['longueur'] > 0) $mesures[] = 'Longueur: ' . number_format($ligne['longueur'], 2) . ' cm';
                    if ($ligne['largeur'] > 0) $mesures[] = 'Largeur: ' . number_format($ligne['largeur'], 2) . ' cm';
                    if ($ligne['hauteur'] > 0) $mesures[] = 'Hauteur: ' . number_format($ligne['hauteur'], 2) . ' cm';
                    echo implode(' - ', $mesures);
                    ?>
                </td>
            </tr>
            <?php endif; ?>
            
            <!-- Observations de l'ouvrage -->
            <?php if (!empty($ligne['observation_ouvrage'])): ?>
            <tr class="detail-row">
                <td class="cell">&nbsp;</td>
                <td class="cell" colspan="5">
                    Observation: <?php echo htmlspecialchars($ligne['observation_ouvrage']); ?>
                </td>
            </tr>
            <?php endif; ?>
            
            <?php
            // Récupérer et afficher les produits pour cette ligne
            $stmt_produits->execute([$ligne['id']]);
            $produits = $stmt_produits->fetchAll(PDO::FETCH_ASSOC);
            
            if (!empty($produits)):
            ?>
            <tr class="detail-row">
                <td class="cell">&nbsp;</td>
                <td class="cell" colspan="5"><strong>Détail des produits et matériaux:</strong></td>
            </tr>
            
            <?php foreach ($produits as $produit): ?>
            <tr class="produit-row">
                <td class="cell">&nbsp;</td>
                <td class="cell">&nbsp;&nbsp;- <?php echo htmlspecialchars($produit['nom_produit']); ?></td>
                <td class="cell-center"><?php echo $produit['quantite_utilisee']; ?> <?php echo htmlspecialchars($produit['unite_produit'] ?? 'unité'); ?></td>
                <td class="cell-right"><?php echo number_format($produit['prix_unitaire'], 0, ',', ' '); ?> F CFA</td>
                <td class="cell-right"><?php echo number_format($produit['total_produit'], 0, ',', ' '); ?> F CFA</td>
                <td class="cell">&nbsp;</td>
            </tr>
            <?php endforeach; ?>
            <?php endif; ?>
            
            <!-- Ligne vide entre les ouvrages -->
            <tr>
                <td colspan="6" style="height: 8px; border: none; background-color: #ffffff;">&nbsp;</td>
            </tr>
            
            <?php
            $numero_ligne++;
            endforeach;
            ?>
            
            <!-- Ligne de séparation avant totaux -->
            <tr>
                <td colspan="6" style="height: 15px; border-top: 3px solid #000000; background-color: #ffffff;">&nbsp;</td>
            </tr>
            
            <!-- Totaux -->
            <tr>
                <td colspan="4" class="cell-right" style="font-size: 13px; font-weight: bold; background-color: #F0F0F0;">
                    SOUS-TOTAL HORS TAXES:
                </td>
                <td class="cell-right total-row"><?php echo number_format($devis['sous_total_ht'], 0, ',', ' '); ?> F CFA</td>
                <td class="cell">&nbsp;</td>
            </tr>
            
            <?php if ($devis['montant_tva'] > 0): ?>
            <tr>
                <td colspan="4" class="cell-right" style="font-size: 13px; font-weight: bold; background-color: #F0F0F0;">
                    T.V.A. (<?php echo $devis['tva_taux']; ?>%):
                </td>
                <td class="cell-right total-row"><?php echo number_format($devis['montant_tva'], 0, ',', ' '); ?> F CFA</td>
                <td class="cell">&nbsp;</td>
            </tr>
            <?php endif; ?>
            
            <tr>
                <td colspan="4" class="cell-right" style="font-size: 15px; font-weight: bold; background-color: #E0E0E0;">
                    MONTANT TOTAL T.T.C.:
                </td>
                <td class="cell-right grand-total">
                    <?php echo number_format($devis['total_ttc'], 0, ',', ' '); ?> F CFA
                </td>
                <td class="cell">&nbsp;</td>
            </tr>
            
            <?php if (!empty($devis['notes'])): ?>
            <!-- Notes -->
            <tr>
                <td colspan="6" style="height: 15px; border: none;">&nbsp;</td>
            </tr>
            <tr>
                <td colspan="6" class="section-header">NOTES ET OBSERVATIONS PARTICULIERES</td>
            </tr>
            <tr>
                <td colspan="6" class="cell" style="background-color: #FFFEF0;">
                    <?php echo nl2br(htmlspecialchars($devis['notes'])); ?>
                </td>
            </tr>
            <?php endif; ?>
            
            <!-- Conditions générales -->
            <tr>
                <td colspan="6" style="height: 15px; border: none;">&nbsp;</td>
            </tr>
            <tr>
                <td colspan="6" class="section-header">CONDITIONS GENERALES DE VENTE</td>
            </tr>
            <tr>
                <td colspan="6" class="cell">
                    <strong>MODALITES DE PAIEMENT ET EXECUTION:</strong><br/>
                    - Prix exprimés en Francs CFA (XOF), T.V.A. comprise si applicable<br/>
                    - Devis valable trente (30) jours calendaires à compter de la date d'émission<br/>
                    - Acompte de cinquante pour cent (50%) exigé à la signature du bon de commande<br/>
                    - Solde payable à la livraison et réception définitive des travaux<br/>
                    - Garantie: deux (2) ans sur la fabrication, une (1) année sur la pose<br/>
                    - Délai de livraison: à définir selon la complexité et l'ampleur des travaux<br/>
                    - Transport et installation inclus dans les prix mentionnés
                </td>
            </tr>
            
            <!-- Signature -->
            <tr>
                <td colspan="6" style="height: 20px; border: none;">&nbsp;</td>
            </tr>
            <tr>
                <td colspan="3" class="cell" style="text-align: center; background-color: #F8F8F8;">
                    <strong>LE CLIENT</strong><br/>
                    (Signature précédée de la mention "Bon pour accord")<br/><br/><br/>
                    Date: _______________<br/>
                    Signature:
                </td>
                <td colspan="3" class="cell" style="text-align: center; background-color: #F8F8F8;">
                    <strong>DYM METALLURGIE</strong><br/>
                    (Signature et cachet de l'entreprise)<br/><br/><br/>
                    Date: <?php echo date('d/m/Y'); ?><br/>
                    Signature:
                </td>
            </tr>
            
            <!-- Pied de page -->
            <tr>
                <td colspan="6" style="height: 15px; border: none;">&nbsp;</td>
            </tr>
            <tr>
                <td colspan="6" style="text-align: center; font-size: 10px; border: 1px solid #000000; background-color: #F0F0F0; padding: 8px;">
                    <strong>DYM MANUFACTURE</strong> - Spécialiste en métallurgie et ménuiserie métallique<br/>
                    Devis généré le <?php echo date('d/m/Y à H:i'); ?> - 
                    Client: <?php echo htmlspecialchars($devis['nom_client']); ?><br/>
                    Abidjan, Côte d'Ivoire - Contact: DYM Manufacture
                </td>
            </tr>
        </table>
    </body>
    </html>
    
    <?php
    
} catch (Exception $e) {
    $_SESSION['error_message'] = 'Erreur lors de la génération du fichier Excel : ' . $e->getMessage();
    header('Location: ../liste_devis.php');
    exit();
}
?>