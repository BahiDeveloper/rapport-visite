<?php
session_start();
require_once('../config/config.php');

try {
    if (!isset($_GET['client_id'])) {
        throw new Exception('ID du client manquant');
    }

    $client_id = (int)$_GET['client_id'];

    // Récupérer les informations du client
    $query_client = "SELECT * FROM clients1 WHERE id = ?";
    $stmt_client = $pdo->prepare($query_client);
    $stmt_client->execute([$client_id]);
    $client = $stmt_client->fetch(PDO::FETCH_ASSOC);
    
    if (!$client) {
        throw new Exception('Client non trouvé');
    }

    // Récupérer tous les devis du client
    $query_devis = "
        SELECT 
            d.*,
            r.code_projet as code_rapport
        FROM devis d
        LEFT JOIN rapports r ON d.rapport_id = r.id
        WHERE d.client_id = ?
        ORDER BY d.date_devis DESC
    ";
    
    $stmt_devis = $pdo->prepare($query_devis);
    $stmt_devis->execute([$client_id]);
    $devis_list = $stmt_devis->fetchAll(PDO::FETCH_ASSOC);
    
    if (empty($devis_list)) {
        $_SESSION['error_message'] = 'Aucun devis trouvé pour ce client.';
        header('Location: ../liste_devis.php');
        exit();
    }

    // Nom du fichier
    $filename = 'Devis_Client_' . preg_replace('/[^a-zA-Z0-9]/', '_', $client['nom']) . '_' . date('Y-m-d') . '.xls';
    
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
            table { border-collapse: collapse; width: 100%; font-family: Arial, sans-serif; }
            .header { font-size: 18px; font-weight: bold; text-align: center; background-color: #000000; color: white; padding: 15px; }
            .title { font-size: 14px; font-weight: bold; text-align: center; background-color: #D0D0D0; padding: 10px; }
            .section-header { font-size: 12px; font-weight: bold; background-color: #F0F0F0; padding: 8px; }
            .table-header { font-weight: bold; background-color: #E0E0E0; text-align: center; border: 1px solid #000; padding: 8px; }
            .cell { border: 1px solid #ccc; padding: 5px; }
            .cell-center { border: 1px solid #ccc; padding: 5px; text-align: center; }
            .cell-right { border: 1px solid #ccc; padding: 5px; text-align: right; }
            .total-row { background-color: #E0E0E0; font-weight: bold; }
            .info-label { font-weight: bold; background-color: #F8F8F8; }
            .status-brouillon { background-color: #FFF3CD; }
            .status-encours { background-color: #D1ECF1; }
            .status-valide { background-color: #D4EDDA; }
            .status-archive { background-color: #F8D7DA; }
        </style>
    </head>
    <body>
        <table>
            <!-- En-tête principal -->
            <tr>
                <td colspan="7" class="header">DYM METALLURGIE - EXPORT DEVIS CLIENT</td>
            </tr>
            <tr><td colspan="7">&nbsp;</td></tr>
            
            <!-- Informations client -->
            <tr>
                <td colspan="7" class="title">INFORMATIONS CLIENT</td>
            </tr>
            <tr>
                <td class="info-label">Nom du client:</td>
                <td colspan="2"><?php echo htmlspecialchars($client['nom']); ?></td>
                <td class="info-label">Téléphone:</td>
                <td colspan="3"><?php echo htmlspecialchars($client['telephone']); ?></td>
            </tr>
            <tr>
                <td class="info-label">Email:</td>
                <td colspan="2"><?php echo htmlspecialchars($client['email']); ?></td>
                <td class="info-label">Localisation:</td>
                <td colspan="3"><?php echo htmlspecialchars($client['localisation'] ?? 'Non renseignée'); ?></td>
            </tr>
            <tr><td colspan="7">&nbsp;</td></tr>
            
            <!-- Résumé -->
            <tr>
                <td colspan="7" class="title">
                    RÉSUMÉ - <?php echo count($devis_list); ?> devis - 
                    Total: <?php echo number_format(array_sum(array_column($devis_list, 'total_ttc')), 0, ',', ' '); ?> F CFA - 
                    Export du <?php echo date('d/m/Y'); ?>
                </td>
            </tr>
            <tr><td colspan="7">&nbsp;</td></tr>
            
            <!-- En-têtes du tableau -->
            <tr>
                <td class="table-header">Code Devis</td>
                <td class="table-header">Date</td>
                <td class="table-header">Projet</td>
                <td class="table-header">Statut</td>
                <td class="table-header">Montant HT</td>
                <td class="table-header">TVA</td>
                <td class="table-header">Montant TTC</td>
            </tr>
            
            <?php 
            $total_ht = 0;
            $total_tva = 0;
            $total_ttc = 0;
            
            foreach ($devis_list as $devis):
                $total_ht += $devis['sous_total_ht'];
                $total_tva += $devis['montant_tva'];
                $total_ttc += $devis['total_ttc'];
                
                // Classe CSS selon le statut
                $status_class = '';
                switch ($devis['statut']) {
                    case 'Brouillon': $status_class = 'status-brouillon'; break;
                    case 'En cours': $status_class = 'status-encours'; break;
                    case 'Validé': $status_class = 'status-valide'; break;
                    case 'Archivé': $status_class = 'status-archive'; break;
                }
            ?>
            <tr class="<?php echo $status_class; ?>">
                <td class="cell"><?php echo htmlspecialchars($devis['code_devis']); ?></td>
                <td class="cell-center"><?php echo date('d/m/Y', strtotime($devis['date_devis'])); ?></td>
                <td class="cell"><?php echo htmlspecialchars($devis['code_rapport'] ?? 'Aucun projet'); ?></td>
                <td class="cell-center"><?php echo htmlspecialchars($devis['statut']); ?></td>
                <td class="cell-right"><?php echo number_format($devis['sous_total_ht'], 0, ',', ' '); ?> F</td>
                <td class="cell-right"><?php echo number_format($devis['montant_tva'], 0, ',', ' '); ?> F</td>
                <td class="cell-right"><?php echo number_format($devis['total_ttc'], 0, ',', ' '); ?> F</td>
            </tr>
            <?php endforeach; ?>
            
            <!-- Ligne de total -->
            <tr><td colspan="7">&nbsp;</td></tr>
            <tr class="total-row">
                <td colspan="4" class="cell-right"><strong>TOTAUX:</strong></td>
                <td class="cell-right"><strong><?php echo number_format($total_ht, 0, ',', ' '); ?> F CFA</strong></td>
                <td class="cell-right"><strong><?php echo number_format($total_tva, 0, ',', ' '); ?> F CFA</strong></td>
                <td class="cell-right"><strong><?php echo number_format($total_ttc, 0, ',', ' '); ?> F CFA</strong></td>
            </tr>
            
            <!-- Statistiques détaillées -->
            <tr><td colspan="7">&nbsp;</td></tr>
            <tr>
                <td colspan="7" class="section-header">STATISTIQUES DÉTAILLÉES</td>
            </tr>
            
            <tr>
                <td colspan="2" class="cell"><strong>Nombre total de devis:</strong></td>
                <td class="cell"><?php echo count($devis_list); ?></td>
                <td colspan="2" class="cell"><strong>Montant moyen par devis:</strong></td>
                <td colspan="2" class="cell"><?php echo number_format($total_ttc / count($devis_list), 0, ',', ' '); ?> F CFA</td>
            </tr>
            
            <tr>
                <td colspan="2" class="cell"><strong>Premier devis:</strong></td>
                <td class="cell"><?php echo date('d/m/Y', strtotime(end($devis_list)['date_devis'])); ?></td>
                <td colspan="2" class="cell"><strong>Dernier devis:</strong></td>
                <td colspan="2" class="cell"><?php echo date('d/m/Y', strtotime(reset($devis_list)['date_devis'])); ?></td>
            </tr>
            
            <?php
            // Statistiques par statut
            $stats_statut = array_count_values(array_column($devis_list, 'statut'));
            foreach ($stats_statut as $statut => $count):
            ?>
            <tr>
                <td colspan="2" class="cell"><strong>Devis "<?php echo $statut; ?>":</strong></td>
                <td class="cell"><?php echo $count; ?></td>
                <td colspan="2" class="cell"><strong>Pourcentage:</strong></td>
                <td colspan="2" class="cell"><?php echo round(($count / count($devis_list)) * 100, 1); ?>%</td>
            </tr>
            <?php endforeach; ?>
            
            <!-- Évolution mensuelle si plus de 2 devis -->
            <?php if (count($devis_list) > 2): ?>
            <tr><td colspan="7">&nbsp;</td></tr>
            <tr>
                <td colspan="7" class="section-header">ÉVOLUTION MENSUELLE</td>
            </tr>
            
            <?php
            // Grouper par mois
            $devis_by_month = [];
            foreach ($devis_list as $devis) {
                $month_key = date('Y-m', strtotime($devis['date_devis']));
                if (!isset($devis_by_month[$month_key])) {
                    $devis_by_month[$month_key] = ['count' => 0, 'total' => 0];
                }
                $devis_by_month[$month_key]['count']++;
                $devis_by_month[$month_key]['total'] += $devis['total_ttc'];
            }
            
            ksort($devis_by_month);
            
            foreach ($devis_by_month as $month => $data):
                $month_name = date('F Y', strtotime($month . '-01'));
            ?>
            <tr>
                <td colspan="2" class="cell"><strong><?php echo $month_name; ?>:</strong></td>
                <td class="cell"><?php echo $data['count']; ?> devis</td>
                <td colspan="2" class="cell"><strong>Montant:</strong></td>
                <td colspan="2" class="cell"><?php echo number_format($data['total'], 0, ',', ' '); ?> F CFA</td>
            </tr>
            <?php endforeach; ?>
            <?php endif; ?>
            
            <!-- Notes importantes -->
            <tr><td colspan="7">&nbsp;</td></tr>
            <tr>
                <td colspan="7" class="section-header">NOTES IMPORTANTES</td>
            </tr>
            <tr>
                <td colspan="7" class="cell">
                    • Ce rapport contient tous les devis émis pour le client <?php echo htmlspecialchars($client['nom']); ?><br/>
                    • Les montants sont exprimés en Francs CFA<br/>
                    • Les devis sont triés par date décroissante (plus récent en premier)<br/>
                    • Les couleurs indiquent le statut : Jaune=Brouillon, Bleu=En cours, Vert=Validé, Rouge=Archivé<br/>
                    • Pour toute question concernant ces devis, contactez DYM Métallurgie
                </td>
            </tr>
            
            <!-- Pied de page -->
            <tr><td colspan="7">&nbsp;</td></tr>
            <tr>
                <td colspan="7" style="text-align: center; font-size: 9px; font-style: italic; border: none;">
                    DYM Manufacture - Export client généré le <?php echo date('d/m/Y à H:i'); ?> - 
                    Client: <?php echo htmlspecialchars($client['nom']); ?>
                </td>
            </tr>
        </table>
    </body>
    </html>
    
    <?php
    
} catch (Exception $e) {
    $_SESSION['error_message'] = 'Erreur lors de la génération du fichier Excel client : ' . $e->getMessage();
    header('Location: ../liste_devis.php');
    exit();
}
?>