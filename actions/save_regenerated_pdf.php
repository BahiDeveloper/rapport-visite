<?php
// Inclure la configuration et la connexion à la base de données
include_once('../config/config.php');

// Définir l'en-tête pour indiquer une réponse JSON
header('Content-Type: application/json');

// Vérifier si le fichier PDF a été envoyé et si l'ID du rapport a été fourni
if (!isset($_FILES['pdf']) || $_FILES['pdf']['error'] !== UPLOAD_ERR_OK || !isset($_POST['rapport_id'])) {
    echo json_encode([
        'success' => false,
        'message' => 'Données manquantes ou incorrectes'
    ]);
    exit;
}

$rapportId = intval($_POST['rapport_id']);

try {
    // Vérifier si le rapport existe
    $queryRapport = "SELECT r.*, c.id as client_id, r.code_projet FROM rapports r JOIN clients1 c ON r.client_id = c.id WHERE r.id = :rapport_id";
    $stmtRapport = $pdo->prepare($queryRapport);
    $stmtRapport->execute([':rapport_id' => $rapportId]);

    if ($stmtRapport->rowCount() === 0) {
        echo json_encode([
            'success' => false,
            'message' => 'Rapport non trouvé'
        ]);
        exit;
    }

    $rapport = $stmtRapport->fetch(PDO::FETCH_ASSOC);
    $codeProjet = $rapport['code_projet'];

    // Créer le dossier pour le PDF si nécessaire
    $uploadDir = '../uploads/pdf/' . date('Y/m/');
    if (!is_dir($uploadDir)) {
        mkdir($uploadDir, 0755, true);
    }

    // Créer un nom de fichier unique basé sur le code projet
    $pdfFileName = 'rapport_' . $codeProjet . '.pdf';
    $pdfFilePath = $uploadDir . $pdfFileName;

    // Déplacer le fichier PDF téléchargé vers son emplacement final
    if (!move_uploaded_file($_FILES['pdf']['tmp_name'], $pdfFilePath)) {
        echo json_encode([
            'success' => false,
            'message' => 'Erreur lors de l\'enregistrement du fichier PDF'
        ]);
        exit;
    }

    // Mettre à jour le chemin du PDF dans la base de données
    $pdfRelativePath = 'uploads/pdf/' . date('Y/m/') . $pdfFileName;
    $updatePdf = "UPDATE rapports SET pdf_file_path = :pdf_file_path, updated_at = NOW() WHERE id = :rapport_id";
    $stmtUpdatePdf = $pdo->prepare($updatePdf);
    $stmtUpdatePdf->execute([
        ':pdf_file_path' => $pdfRelativePath,
        ':rapport_id' => $rapportId
    ]);

    echo json_encode([
        'success' => true,
        'message' => 'PDF régénéré avec succès',
        'pdf_file_path' => $pdfRelativePath
    ]);

} catch (Exception $e) {
    // Journaliser l'erreur pour le débogage
    error_log('Erreur dans save_regenerated_pdf.php: ' . $e->getMessage());

    echo json_encode([
        'success' => false,
        'message' => 'Erreur lors du traitement: ' . $e->getMessage()
    ]);
}