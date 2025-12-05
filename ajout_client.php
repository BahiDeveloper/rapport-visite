<?php
// Inclusion du fichier de configuration
require_once 'config.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Récupération des données du formulaire
    $nom = $_POST['nom'] ?? null;
    $telephone = $_POST['telephone'] ?? null;
    $email = $_POST['email'] ?? null;
    $localisation = $_POST['localisation'] ?? null;

    // Validation des données obligatoires
    if (!$nom || !$telephone) {
        echo "Le nom et le numéro de téléphone sont obligatoires.";
        exit;
    }

    try {
        // Insertion des données dans la base
        $stmt = $db->prepare("
            INSERT INTO clients (nom, telephone, email, localisation, created_at) 
            VALUES (:nom, :telephone, :email, :localisation, NOW())
        ");

        $stmt->execute([
            ':nom' => $nom,
            ':telephone' => $telephone,
            ':email' => $email,
            ':localisation' => $localisation
        ]);

        echo "Client ajouté avec succès.";
    } catch (PDOException $e) {
        echo "Erreur lors de l'ajout du client : " . $e->getMessage();
    }
}
?>
