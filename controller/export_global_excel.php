<?php
session_start();
require_once('../config/config.php');

try {
    // Récupérer tous les devis avec informations client (structure correcte)
    $query = "
        SELECT 
            d.*,
            c.nom as nom_client,
            c.telephone as telephone_client,
            c.email as email_client,
            c.localisation as localisation_client,
            c.en_chantier as client_en_chantier,
            c.habitation as client_habitation,
            r.code_projet as code_rapport
        FROM devis d
        LEFT JOIN clients1 c ON d.client_id = c.id
        LEFT JOIN rapports r ON d.rapport_id = r.id
        ORDER BY d.date_devis DESC
    ";
    
    $stmt = $pdo->query($query);
    $all_devis = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    if (empty($all_devis)) {
        $_SESSION['error_message'] = 'Aucun devis trouvé pour l\'export.';
        header('Location: ../liste_devis.php');
        exit();
    }

    // Nom du fichier
    $filename = 'Export_Global_Devis_' . date('Y-m-d') . '.xls';
    
    // Headers pour forcer le téléchargement Excel
    header('Content-Type: application/vnd.ms-excel; charset=UTF-8');
    header('Content-Disposition: attachment;filename="' . $filename . '"');
    header('Cache-Control: max-age=0');
    header('Expires: 0');
    header('Pragma: public');
    
    // Commencer la sortie Excel
    echo "\xEF\xBB\xBF"; // BOM UTF-8
    
    ?>
    <html>
    <head>
        <meta charset="UTF-8">
        <style>
            table { border-collapse: collapse; width: 100%; font-family: 'Times New Roman', serif; font-size: 11px; }
            .header { font-size: 16px; font-weight: bold; text-align: center; background-color: #000000; color: white; padding: 12px; border: 2px solid #000000; }
            .title { font-size: 14px; font-weight: bold; text-align: center; background-color: #C0C0C0; padding: 10px; border: 1px solid #000000; }
            .table-header { font-weight: bold; background-color: #D0D0D0; text-align: center; border: 1px solid #000; padding: 8px; font-size: 10px; }
            .cell { border: 1px solid #000; padding: 5px; font-size: 10px; }
            .cell-center { border: 1px solid #000; padding: 5px; text-align: center; font-size: 10px; }
            .cell-right { border: 1px solid #000; padding: 5px; text-align: right; font-size: 10px; }
            .total-row { background-color: #E0E0E0; font-weight: bold; }
            .client-row { background-color: #F0F0F0; font-weight: bold; }
            .status-brouillon { background-color: #FFF8DC; }
            .status-encours { background-color: #E0F6FF; }
            .status-valide { background-color: #F0FFF0; }
            .status-archive { background-color: #FFE4E1; }
        </style>
    </head>
    <body>
        <table>
            <!-- En-tête principal -->
            <tr>
                <td colspan="11" class="header">DYM METALLURGIE - EXPORT GLOBAL DES DEVIS</td>
            </tr>
            <tr><td colspan="11" style="height: 10px; border: none;">&nbsp;</td></tr>
            
            <!-- Informations générales -->
            <tr>
                <td colspan="11" class="title">
                    Export généré le <?php echo date('d/m/Y à H:i'); ?> - 
                    Total: <?php echo count($all_devis); ?> devis - 
                    Montant global: <?php echo number_format(array_sum(array_column($all_devis, 'total_ttc')), 0, ',', ' '); ?> F CFA
                </td>
            </tr>
            <tr><td colspan="11" style="height: 10px; border: none;">&nbsp;</td></tr>
            
            <!-- En-têtes du tableau -->
            <tr>
                <td class="table-header">Code Devis</td>
                <td class="table-header">Date</td>
                <td class="table-header">Client</td>
                <td class="table-header">Téléphone</td>
                <td class="table-header">Email</td>
                <td class="table-header">Localisation</td>
                <td class="table-header">Type</td>
                <td class="table-header">Projet</td>
                <td class="table-header">Statut</td>
                <td class="table-header">Montant HT</td>
                <td class="table-header">Montant TTC</td>
            </tr>
            
            <?php 
            $total_ht = 0;
            $total_ttc = 0;
            $current_client = '';
            
            foreach ($all_devis as $devis):
                $total_ht += $devis['sous_total_ht'];
                $total_ttc += $devis['total_ttc'];
                
                // Classe CSS selon le statut
                $status_class = '';
                switch ($devis['statut']) {
                    case 'Brouillon': $status_class = 'status-brouillon'; break;
                    case 'En cours': $status_class = 'status-encours'; break;
                    case 'Validé': $status_class = 'status-valide'; break;
                    case 'Archivé': $status_class = 'status-archive'; break;
                }
                
                // Ligne client si changement
                if ($current_client !== $devis['nom_client']):
                    $current_client = $devis['nom_client'];
            ?>
            <tr class="client-row">
                <td colspan="9" style="font-weight: bold; background-color: #E8E8E8; padding: 5px;">
                    <i>📁 <?php echo htmlspecialchars($current_client); ?></i>
                </td>
            </tr>
            <?php endif; ?>
            
            <tr class="<?php echo $status_class; ?>">
                <td class="cell"><?php echo htmlspecialchars($devis['code_devis']); ?></td>
                <td class="cell-center"><?php echo date('d/m/Y', strtotime($devis['date_devis'])); ?></td>
                <td class="cell"><?php echo htmlspecialchars($devis['nom_client']); ?></td>
                <td class="cell"><?php echo htmlspecialchars($devis['telephone_client']); ?></td>
                <td class="cell"><?php echo htmlspecialchars($devis['email_client']); ?></td>
                <td class="cell"><?php echo htmlspecialchars($devis['code_rapport'] ?? 'Aucun'); ?></td>
                <td class="cell-center"><?php echo htmlspecialchars($devis['statut']); ?></td>
                <td class="cell-right"><?php echo number_format($devis['sous_total_ht'], 0, ',', ' '); ?> F</td>
                <td class="cell-right"><?php echo number_format($devis['total_ttc'], 0, ',', ' '); ?> F</td>
            </tr>
            <?php endforeach; ?>
            
            <!-- Ligne de total -->
            <tr><td colspan="11">&nbsp;</td></tr>
            <tr class="total-row">
                <td colspan="9" class="cell-right"><strong>TOTAUX GÉNÉRAUX:</strong></td>
                <td class="cell-right"><strong><?php echo number_format($total_ht, 0, ',', ' '); ?> F CFA</strong></td>
                <td class="cell-right"><strong><?php echo number_format($total_ttc, 0, ',', ' '); ?> F CFA</strong></td>
            </tr>
            
            <!-- Statistiques -->
            <tr><td colspan="11">&nbsp;</td></tr>
            <tr>
                <td colspan="11" class="title">STATISTIQUES</td>
            </tr>
            <tr>
                <td colspan="4" class="cell"><strong>Nombre total de devis:</strong></td>
                <td class="cell"><?php echo count($all_devis); ?></td>
                <td colspan="3" class="cell"><strong>Montant moyen par devis:</strong></td>
                <td colspan="3" class="cell"><?php echo number_format($total_ttc / count($all_devis), 0, ',', ' '); ?> F CFA</td>
            </tr>
            
            <?php
            // Statistiques par statut
            $stats_statut = array_count_values(array_column($all_devis, 'statut'));
            foreach ($stats_statut as $statut => $count):
            ?>
            <tr>
                <td colspan="4" class="cell"><strong>Devis "<?php echo $statut; ?>":</strong></td>
                <td class="cell"><?php echo $count; ?></td>
                <td colspan="3" class="cell"><strong>Pourcentage:</strong></td>
                <td colspan="3" class="cell"><?php echo round(($count / count($all_devis)) * 100, 1); ?>%</td>
            </tr>
            <?php endforeach; ?>
            
            <!-- Statistiques par type de client -->
            <tr><td colspan="11">&nbsp;</td></tr>
            <tr>
                <td colspan="11" class="title">RÉPARTITION PAR TYPE DE CLIENT</td>
            </tr>
            <?php
            $stats_types = [
                'Chantier' => 0,
                'Habitation' => 0,
                'Standard' => 0,
                'Mixte' => 0
            ];
            
            foreach ($all_devis as $devis) {
                if ($devis['client_en_chantier'] && $devis['client_habitation']) {
                    $stats_types['Mixte']++;
                } elseif ($devis['client_en_chantier']) {
                    $stats_types['Chantier']++;
                } elseif ($devis['client_habitation']) {
                    $stats_types['Habitation']++;
                } else {
                    $stats_types['Standard']++;
                }
            }
            
            foreach ($stats_types as $type => $count):
                if ($count > 0):
            ?>
            <tr>
                <td colspan="4" class="cell"><strong>Clients "<?php echo $type; ?>":</strong></td>
                <td class="cell"><?php echo $count; ?> devis</td>
                <td colspan="3" class="cell"><strong>Pourcentage:</strong></td>
                <td colspan="3" class="cell"><?php echo round(($count / count($all_devis)) * 100, 1); ?>%</td>
            </tr>
            <?php 
                endif;
            endforeach; ?>
            
            <!-- Pied de page -->
            <tr><td colspan="11">&nbsp;</td></tr>
            <tr>
                <td colspan="11" style="text-align: center; font-size: 9px; font-style: italic; border: none;">
                    🏗️ DYM Manufacture - Export global généré le <?php echo date('d/m/Y à H:i'); ?> - 
                    📊 <?php echo count($all_devis); ?> devis analysés
                </td>
            </tr>
        </table>
    </body>
    </html>
    
    <?php
    
} catch (Exception $e) {
    $_SESSION['error_message'] = 'Erreur lors de la génération du fichier Excel global : ' . $e->getMessage();
    header('Location: ../liste_devis.php');
    exit();
}
?>