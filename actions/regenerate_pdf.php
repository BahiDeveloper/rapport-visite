<?php
// Inclure la configuration et la connexion à la base de données
include_once('../config/config.php');

// Vérifier si l'ID du rapport a été fourni
if (!isset($_GET['id']) || empty($_GET['id'])) {
    // Redirection vers la page d'accueil si aucun ID n'est fourni
    header('Location: ../index.php');
    exit;
}

$rapportId = intval($_GET['id']);

try {
    // Récupérer les informations du rapport
    $queryRapport = "
        SELECT r.*, c.* 
        FROM rapports r
        JOIN clients1 c ON r.client_id = c.id
        WHERE r.id = :rapport_id
    ";
    $stmtRapport = $pdo->prepare($queryRapport);
    $stmtRapport->execute([':rapport_id' => $rapportId]);

    if ($stmtRapport->rowCount() === 0) {
        // Le rapport n'existe pas
        header('Location: ../index.php');
        exit;
    }

    $rapport = $stmtRapport->fetch(PDO::FETCH_ASSOC);
    
    // Récupérer les ouvrages associés au rapport
    $queryOuvrages = "
        SELECT * FROM ouvrages 
        WHERE rapport_id = :rapport_id
        ORDER BY id ASC
    ";
    $stmtOuvrages = $pdo->prepare($queryOuvrages);
    $stmtOuvrages->execute([':rapport_id' => $rapportId]);
    $ouvrages = $stmtOuvrages->fetchAll(PDO::FETCH_ASSOC);
    
    // Récupérer les photos associées à chaque ouvrage
    $photosParOuvrage = [];
    foreach ($ouvrages as $ouvrage) {
        $queryPhotos = "
            SELECT * FROM photos 
            WHERE ouvrage_id = :ouvrage_id
        ";
        $stmtPhotos = $pdo->prepare($queryPhotos);
        $stmtPhotos->execute([':ouvrage_id' => $ouvrage['id']]);
        $photosParOuvrage[$ouvrage['id']] = $stmtPhotos->fetchAll(PDO::FETCH_ASSOC);
    }
    
    // Récupérer les acteurs associés au rapport
    $queryActeurs = "
        SELECT a.* 
        FROM rp_acteurs a
        JOIN rp_rapport_acteurs ra ON a.id = ra.acteur_id
        WHERE ra.rapport_id = :rapport_id
        ORDER BY CASE WHEN ra.role = 'Principal' THEN 0 ELSE 1 END, a.nom
    ";
    $stmtActeurs = $pdo->prepare($queryActeurs);
    $stmtActeurs->execute([':rapport_id' => $rapportId]);
    $acteurs = $stmtActeurs->fetchAll(PDO::FETCH_ASSOC);
    
    // Inclure la bibliothèque TCPDF pour générer le PDF
    require_once('../lib/tcpdf/tcpdf.php');
    
    // Définir le chemin absolu de base pour éviter les problèmes de chemins relatifs
    $baseDir = dirname(dirname(__FILE__));
    
    // Créer les dossiers pour le PDF si nécessaires
    $pdfDir = $baseDir . '/uploads/pdf/' . date('Y/m/');
    if (!is_dir($pdfDir)) {
        mkdir($pdfDir, 0777, true);
    }
    
    // Créer un nouveau document PDF
    $pdf = new TCPDF(PDF_PAGE_ORIENTATION, PDF_UNIT, PDF_PAGE_FORMAT, true, 'UTF-8', false);
    
    // Définir les informations du document
    $pdf->SetCreator('DYM Rapport');
    $pdf->SetAuthor('DYM Rapport');
    $pdf->SetTitle('Rapport de visite - ' . $rapport['code_projet']);
    $pdf->SetSubject('Rapport de visite');
    
    // Supprimer les en-têtes et pieds de page par défaut
    $pdf->setPrintHeader(false);
    $pdf->setPrintFooter(false);
    
    // Définir les marges
    $pdf->SetMargins(15, 15, 15);
    
    // Ajouter une page
    $pdf->AddPage();
    
    // Logo et en-tête
    $logoPath = $baseDir . '/assets/img/logo.png';
    if (file_exists($logoPath)) {
        $pdf->Image($logoPath, 15, 15, 30, 0, 'PNG', '', 'T', false, 300, '', false, false, 0, false, false, false);
    }
    
    // Titre et code projet
    $pdf->SetFont('helvetica', 'B', 20);
    $pdf->Cell(0, 10, 'RAPPORT DE VISITE', 0, 1, 'C');
    
    $pdf->SetFont('helvetica', 'B', 12);
    $pdf->Cell(0, 10, 'Code Projet: ' . $rapport['code_projet'], 0, 1, 'R');
    
    // Date de génération
    $pdf->SetFont('helvetica', '', 10);
    $pdf->Cell(0, 5, 'Généré le: ' . date('d/m/Y H:i'), 0, 1, 'C');
    
    $pdf->Ln(10);
    
    // Informations client
    $pdf->SetFont('helvetica', 'B', 14);
    $pdf->Cell(0, 10, 'INFORMATIONS CLIENT', 0, 1, 'L');
    $pdf->SetDrawColor(200, 200, 200);
    $pdf->Line(15, $pdf->getY(), 195, $pdf->getY());
    $pdf->Ln(5);
    
    // Tableau des informations client
    $pdf->SetFont('helvetica', 'B', 10);
    if (!empty($acteurs)) {
        $acteurPrincipal = $acteurs[0]; // Supposons que le premier acteur est le principal
        $pdf->Cell(40, 7, 'Nom de l\'acteur:', 0, 0);
        $pdf->SetFont('helvetica', '', 10);
        $pdf->Cell(60, 7, $acteurPrincipal['nom'], 0, 0);
    } else {
        $pdf->Cell(40, 7, 'Nom de l\'acteur:', 0, 0);
        $pdf->SetFont('helvetica', '', 10);
        $pdf->Cell(60, 7, 'Non spécifié', 0, 0);
    }
    
    $pdf->SetFont('helvetica', 'B', 10);
    $pdf->Cell(30, 7, 'Email:', 0, 0);
    $pdf->SetFont('helvetica', '', 10);
    $pdf->Cell(60, 7, $rapport['email'] ?: 'Non spécifié', 0, 1);
    
    $pdf->SetFont('helvetica', 'B', 10);
    $pdf->Cell(40, 7, 'Nom du client:', 0, 0);
    $pdf->SetFont('helvetica', '', 10);
    $pdf->Cell(60, 7, $rapport['nom'], 0, 0);
    
    $pdf->SetFont('helvetica', 'B', 10);
    $pdf->Cell(30, 7, 'Localisation:', 0, 0);
    $pdf->SetFont('helvetica', '', 10);
    $pdf->Cell(60, 7, $rapport['localisation'], 0, 1);
    
    $pdf->SetFont('helvetica', 'B', 10);
    $pdf->Cell(40, 7, 'Téléphone:', 0, 0);
    $pdf->SetFont('helvetica', '', 10);
    $pdf->Cell(60, 7, $rapport['telephone'], 0, 0);
    
    $pdf->SetFont('helvetica', 'B', 10);
    $pdf->Cell(30, 7, 'En chantier:', 0, 0);
    $pdf->SetFont('helvetica', '', 10);
    $pdf->Cell(60, 7, $rapport['en_chantier'] ? 'Oui' : 'Non', 0, 1);
    
    $pdf->SetFont('helvetica', 'B', 10);
    $pdf->Cell(40, 7, '', 0, 0);
    $pdf->Cell(60, 7, '', 0, 0);
    
    $pdf->SetFont('helvetica', 'B', 10);
    $pdf->Cell(30, 7, 'Habitation:', 0, 0);
    $pdf->SetFont('helvetica', '', 10);
    $pdf->Cell(60, 7, $rapport['habitation'] ? 'Oui' : 'Non', 0, 1);
    
    $pdf->Ln(10);
    
    // Si d'autres acteurs sont disponibles, les ajouter
    if (count($acteurs) > 1) {
        $pdf->SetFont('helvetica', 'B', 14);
        $pdf->Cell(0, 10, 'AUTRES ACTEURS', 0, 1, 'L');
        $pdf->SetDrawColor(200, 200, 200);
        $pdf->Line(15, $pdf->getY(), 195, $pdf->getY());
        $pdf->Ln(5);
        
        // En-têtes du tableau
        $pdf->SetFont('helvetica', 'B', 10);
        $pdf->Cell(60, 7, 'Nom', 1, 0, 'C');
        $pdf->Cell(40, 7, 'Rôle', 1, 0, 'C');
        $pdf->Cell(80, 7, 'Entreprise', 1, 1, 'C');
        
        // Liste des acteurs secondaires
        $pdf->SetFont('helvetica', '', 10);
        for ($i = 1; $i < count($acteurs); $i++) {
            $pdf->Cell(60, 7, $acteurs[$i]['nom'], 1, 0, 'L');
            $pdf->Cell(40, 7, 'Secondaire', 1, 0, 'C');
            $pdf->Cell(80, 7, $acteurs[$i]['entreprise'] ?: 'N/A', 1, 1, 'L');
        }
        
        $pdf->Ln(10);
    }
    
    // Informations sur les ouvrages
    $pdf->SetFont('helvetica', 'B', 14);
    $pdf->Cell(0, 10, 'INFORMATIONS SUR LES OUVRAGES', 0, 1, 'L');
    $pdf->SetDrawColor(200, 200, 200);
    $pdf->Line(15, $pdf->getY(), 195, $pdf->getY());
    $pdf->Ln(5);
    
    // Tableaux des ouvrages
    $pdf->SetFont('helvetica', 'B', 10);
    
    // En-têtes du tableau
    $header = array('Type', 'Désignation', 'Nombre', 'Dimensions (L x l x H)', 'Observation');
    
    // Largeurs des colonnes
    $w = array(30, 45, 20, 45, 45);
    
    // En-tête
    for($i=0; $i<count($header); $i++) {
        $pdf->Cell($w[$i], 7, $header[$i], 1, 0, 'C');
    }
    $pdf->Ln();
    
    // Données
    $pdf->SetFont('helvetica', '', 9);
    
    foreach($ouvrages as $ouvrage) {
        $dimensions = $ouvrage['longueur'] . ' x ' . $ouvrage['largeur'] . ' x ' . $ouvrage['hauteur'] . ' m';
        
        $pdf->Cell($w[0], 6, $ouvrage['type_ouvrage'], 'LR', 0, 'L');
        $pdf->Cell($w[1], 6, $ouvrage['designation_ouvrage'], 'LR', 0, 'L');
        $pdf->Cell($w[2], 6, $ouvrage['nombre'], 'LR', 0, 'C');
        $pdf->Cell($w[3], 6, $dimensions, 'LR', 0, 'C');
        
        // Vérifier si l'observation est trop longue
        if (strlen($ouvrage['observation']) > 30) {
            $pdf->MultiCell($w[4], 6, $ouvrage['observation'], 'LR', 'L', 0, 1);
        } else {
            $pdf->Cell($w[4], 6, $ouvrage['observation'], 'LR', 1, 'L');
        }
    }
    
    // Trait de terminaison
    $pdf->Cell(array_sum($w), 0, '', 'T');
    
    // Photos
    $pdf->AddPage();
    
    $pdf->SetFont('helvetica', 'B', 14);
    $pdf->Cell(0, 10, 'PHOTOS ET DOCUMENTATION VISUELLE', 0, 1, 'L');
    $pdf->SetDrawColor(200, 200, 200);
    $pdf->Line(15, $pdf->getY(), 195, $pdf->getY());
    $pdf->Ln(5);
    
    // Parcourir les ouvrages pour afficher les photos
    foreach ($ouvrages as $ouvrage) {
        if (isset($photosParOuvrage[$ouvrage['id']]) && count($photosParOuvrage[$ouvrage['id']]) > 0) {
            $pdf->SetFont('helvetica', 'B', 12);
            $pdf->Cell(0, 10, $ouvrage['type_ouvrage'] . ' - ' . $ouvrage['designation_ouvrage'], 0, 1, 'L');
            $pdf->Ln(2);
            
            $photos = $photosParOuvrage[$ouvrage['id']];
            $photoCount = count($photos);
            $photosPerRow = 2;
            $photoWidth = 85;
            $photoHeight = 70;
            
            for ($i = 0; $i < $photoCount; $i++) {
                if ($i % $photosPerRow == 0 && $i > 0) {
                    $pdf->Ln($photoHeight + 10);
                }
                
                $x = $pdf->GetX();
                $y = $pdf->GetY();
                
                // Utiliser le chemin absolu pour l'image
                $photoPath = $baseDir . '/' . $photos[$i]['chemin_fichier'];
                if (file_exists($photoPath)) {
                    $pdf->Image($photoPath, $x, $y, $photoWidth, $photoHeight, '', '', 'T', false, 300, '', false, false, 1, false, false, false);
                } else {
                    $pdf->MultiCell($photoWidth, $photoHeight, 'Image non disponible', 1, 'C', 0, 0);
                }
                
                if (($i + 1) % $photosPerRow != 0 && $i < $photoCount - 1) {
                    $pdf->SetX($x + $photoWidth + 5);
                }
            }
            
            $pdf->Ln($photoHeight + 10);
        }
    }
    
    // Pied de page
    $pdf->SetFont('helvetica', 'I', 8);
    $pdf->Cell(0, 10, 'DYM Rapport - Document généré le ' . date('d/m/Y H:i'), 0, 0, 'L');
    $pdf->Cell(0, 10, 'Page ' . $pdf->getAliasNumPage() . ' / ' . $pdf->getAliasNbPages(), 0, 0, 'R');
    
    // Extraire le format du nom du fichier à partir du code projet (sans modifier le code projet)
    $pdfRelativePath = 'uploads/pdf/' . date('Y/m/') . 'rapport_' . $rapport['code_projet'] . '.pdf';
    $pdfAbsolutePath = $baseDir . '/' . $pdfRelativePath;
    
    // Enregistrer le PDF sur le serveur
    $pdf->Output($pdfAbsolutePath, 'F');
    
    // Mettre à jour le chemin du PDF dans la base de données
    $updatePdf = "UPDATE rapports SET pdf_file_path = :pdf_file_path WHERE id = :rapport_id";
    $stmtUpdatePdf = $pdo->prepare($updatePdf);
    $stmtUpdatePdf->execute([
        ':pdf_file_path' => $pdfRelativePath,
        ':rapport_id' => $rapportId
    ]);
    
    // Rediriger vers la page d'édition avec un message de succès
    header('Location: ../edit_rapport.php?id=' . $rapportId . '&message=pdf_regenerated');
    exit;
    
} catch (Exception $e) {
    // Rediriger vers la page d'édition avec un message d'erreur
    header('Location: ../edit_rapport.php?id=' . $rapportId . '&error=' . urlencode('Erreur: ' . $e->getMessage()));
    exit;
}