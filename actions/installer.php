<?php
/**
 * Script d'installation pour corriger les problèmes du projet DYM Rapport
 * 
 * Ce script va:
 * 1. Créer/mettre à jour les fichiers JavaScript manquants
 * 2. Vérifier les permissions des dossiers d'upload
 * 3. Corriger le fichier save_regenerated_pdf.php
 * 4. Mettre à jour les références dans les fichiers principaux
 */

// Définir le chemin de base
$base_path = __DIR__;

// En-tête
echo "====================================================\n";
echo "      Installation des correctifs DYM Rapport       \n";
echo "====================================================\n\n";

// 1. Vérifier/créer les dossiers nécessaires
echo "[1/4] Vérification des dossiers...\n";

$folders = [
    'actions',
    'assets/js',
    'uploads/pdf',
    'uploads/photos'
];

foreach ($folders as $folder) {
    $path = $base_path . '/' . $folder;
    if (!is_dir($path)) {
        echo "  - Création du dossier: $folder\n";
        mkdir($path, 0755, true);
    } else {
        echo "  - Dossier existant: $folder\n";
    }
}
echo "Terminé.\n\n";

// 2. Vérifier les permissions des dossiers d'upload
echo "[2/4] Vérification des permissions des dossiers d'upload...\n";
$upload_folders = [
    'uploads',
    'uploads/pdf',
    'uploads/photos'
];

foreach ($upload_folders as $folder) {
    $path = $base_path . '/' . $folder;
    if (is_dir($path)) {
        if (!is_writable($path)) {
            echo "  - Mise à jour des permissions: $folder\n";
            chmod($path, 0777);
        } else {
            echo "  - Permissions correctes: $folder\n";
        }
    }
}
echo "Terminé.\n\n";

// 3. Créer/mettre à jour les fichiers JavaScript
echo "[3/4] Installation des fichiers JavaScript...\n";

// Contenu pour location-suggestions.js
$location_suggestions_js = <<<'EOD'
/**
 * Gestion des suggestions de localisation
 */

// Liste des localisations fréquentes (peut être chargée depuis une API ou un fichier JSON)
const localisationsFrequentes = [
    "Abobo, Abidjan, Côte d'Ivoire",
    "Adjamé, Abidjan, Côte d'Ivoire",
    "Anyama, Abidjan, Côte d'Ivoire",
    "Attécoubé, Abidjan, Côte d'Ivoire",
    "Bingerville, Abidjan, Côte d'Ivoire",
    "Cocody, Abidjan, Côte d'Ivoire",
    "Koumassi, Abidjan, Côte d'Ivoire",
    "Marcory, Abidjan, Côte d'Ivoire",
    "Plateau, Abidjan, Côte d'Ivoire",
    "Port-Bouët, Abidjan, Côte d'Ivoire",
    "Treichville, Abidjan, Côte d'Ivoire",
    "Yopougon, Abidjan, Côte d'Ivoire"
];

/**
 * Met à jour les suggestions de localisation basées sur la saisie de l'utilisateur
 */
function mettreAJourSuggestions() {
    const input = this.value.toLowerCase();
    const datalist = document.getElementById('localisations-list');
    
    // Vider la liste actuelle
    datalist.innerHTML = '';
    
    // Aucune suggestion si le champ est vide
    if (!input) return;
    
    // Filtrer les suggestions correspondantes
    const suggestions = localisationsFrequentes.filter(localisation => 
        localisation.toLowerCase().includes(input)
    );
    
    // Ajouter les suggestions au datalist
    suggestions.forEach(localisation => {
        const option = document.createElement('option');
        option.value = localisation;
        datalist.appendChild(option);
    });
}

/**
 * Récupère la position géographique de l'utilisateur
 */
function recupererPosition() {
    if (navigator.geolocation) {
        // Afficher un indicateur de chargement
        const localisationInput = document.getElementById('localisation-client');
        const originalValue = localisationInput.value;
        localisationInput.value = "Récupération de la position...";
        localisationInput.disabled = true;
        
        // Récupérer la position
        navigator.geolocation.getCurrentPosition(
            // Succès
            (position) => {
                const latitude = position.coords.latitude;
                const longitude = position.coords.longitude;
                
                // Utiliser l'API de géocodage inverse pour obtenir l'adresse
                fetch(`https://nominatim.openstreetmap.org/reverse?format=json&lat=${latitude}&lon=${longitude}&zoom=18&addressdetails=1`)
                    .then(response => response.json())
                    .then(data => {
                        // Format : "Quartier, Ville, Pays"
                        const quartier = data.address.suburb || data.address.neighbourhood || data.address.road || '';
                        const ville = data.address.city || data.address.town || data.address.village || '';
                        const pays = data.address.country || '';
                        
                        let localisation = '';
                        if (quartier) localisation += quartier;
                        if (ville) localisation += (localisation ? ', ' : '') + ville;
                        if (pays) localisation += (localisation ? ', ' : '') + pays;
                        
                        localisationInput.value = localisation;
                    })
                    .catch(error => {
                        console.error("Erreur lors de la récupération de l'adresse:", error);
                        // Rétablir la valeur originale en cas d'erreur
                        localisationInput.value = originalValue;
                        
                        // Afficher une alerte
                        if (typeof Swal !== 'undefined') {
                            Swal.fire({
                                title: 'Erreur',
                                text: "Impossible de récupérer l'adresse. Veuillez saisir la localisation manuellement.",
                                icon: 'error'
                            });
                        } else {
                            alert("Impossible de récupérer l'adresse. Veuillez saisir la localisation manuellement.");
                        }
                    })
                    .finally(() => {
                        localisationInput.disabled = false;
                    });
            },
            // Erreur
            (error) => {
                console.error("Erreur de géolocalisation:", error);
                localisationInput.value = originalValue;
                localisationInput.disabled = false;
                
                // Message d'erreur selon le type
                let message = "Impossible de récupérer votre position.";
                switch(error.code) {
                    case error.PERMISSION_DENIED:
                        message = "Vous avez refusé l'accès à votre position.";
                        break;
                    case error.POSITION_UNAVAILABLE:
                        message = "Les informations de position ne sont pas disponibles.";
                        break;
                    case error.TIMEOUT:
                        message = "La demande de position a expiré.";
                        break;
                }
                
                // Afficher l'erreur
                if (typeof Swal !== 'undefined') {
                    Swal.fire({
                        title: 'Erreur de géolocalisation',
                        text: message,
                        icon: 'error'
                    });
                } else {
                    alert(message);
                }
            }
        );
    } else {
        if (typeof Swal !== 'undefined') {
            Swal.fire({
                title: 'Non supporté',
                text: "La géolocalisation n'est pas supportée par votre navigateur.",
                icon: 'warning'
            });
        } else {
            alert("La géolocalisation n'est pas supportée par votre navigateur.");
        }
    }
}

// Formater automatiquement le numéro de téléphone
function formatTelephone(input) {
    // Supprimer tous les caractères non numériques
    let value = input.value.replace(/\D/g, '');
    
    // Limiter à 10 chiffres
    value = value.substring(0, 10);
    
    // Formater XX XX XX XX XX
    if (value.length > 0) {
        value = value.match(/.{1,2}/g).join(' ');
    }
    
    // Mettre à jour la valeur
    input.value = value;
}

// Activer/désactiver le champ "autres détails"
function toggleTextField() {
    const checkbox = document.getElementById('autres');
    const container = document.getElementById('autres-container');
    
    if (checkbox.checked) {
        container.classList.remove('hidden');
        container.classList.add('visible');
    } else {
        container.classList.remove('visible');
        container.classList.add('hidden');
    }
}

// Convertir en majuscules
function convertirEnMajuscules(input) {
    input.value = input.value.toUpperCase();
}

// Mise à jour de l'aperçu
function mettreAJourApercu() {
    // Informations client
    const previewActeur = document.getElementById('preview-acteur');
    if (previewActeur) {
        previewActeur.textContent = document.getElementById('nom-acteur').value.trim();
    }
    
    const previewElements = [
        { id: 'preview-nom', sourceId: 'nom-client' },
        { id: 'preview-telephone', sourceId: 'telephone-client' },
        { id: 'preview-email', sourceId: 'email-client', defaultValue: 'Non spécifié' },
        { id: 'preview-localisation', sourceId: 'localisation-client' }
    ];
    
    previewElements.forEach(element => {
        const previewEl = document.getElementById(element.id);
        if (previewEl) {
            const sourceEl = document.getElementById(element.sourceId);
            previewEl.textContent = sourceEl && sourceEl.value.trim() ? 
                sourceEl.value.trim() : 
                (element.defaultValue || '');
        }
    });
    
    // Checkboxes
    updateCheckboxPreview('preview-en-chantier', 'en-chantier');
    updateCheckboxPreview('preview-habitation', 'habitation');
    
    // Autres détails
    const previewAutre = document.getElementById('preview-autre');
    if (previewAutre) {
        const autres = document.getElementById('autres');
        if (autres && autres.checked) {
            const autresText = document.getElementById('autres-text');
            previewAutre.textContent = autresText && autresText.value.trim() ? 
                autresText.value.trim() : 'Autre';
        } else {
            previewAutre.textContent = 'Non';
        }
    }
}

// Mettre à jour l'aperçu d'une case à cocher
function updateCheckboxPreview(previewId, checkboxId) {
    const previewEl = document.getElementById(previewId);
    if (previewEl) {
        const checkbox = document.getElementById(checkboxId);
        previewEl.textContent = checkbox && checkbox.checked ? 'Oui' : 'Non';
    }
}
EOD;

// Contenu pour save_regenerated_pdf.php
$save_regenerated_pdf_php = <<<'EOD'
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
EOD;

// Contenu pour regenerate-pdf.js
$regenerate_pdf_js = <<<'EOD'
/**
 * Script côté client pour la régénération de PDF depuis la page edit_rapport.php
 * Version corrigée avec gestion des erreurs améliorée
 */

// Fonction principale pour régénérer le PDF
function regenererPDF(rapportId) {
    // Vérifier que rapportId est un entier valide
    if (!rapportId || isNaN(parseInt(rapportId))) {
        Swal.fire({
            title: 'Erreur',
            text: 'ID de rapport invalide',
            icon: 'error'
        });
        return;
    }

    // Afficher un indicateur de chargement
    showLoadingIndicator("Génération du PDF en cours...");
    showPdfProgress("Initialisation du PDF...", 10);

    // Récupérer le code projet depuis l'interface
    const codeProjet = document.querySelector('p.text-center')?.textContent.includes('Code Projet:')
        ? document.querySelector('p.text-center').textContent.split('Code Projet:')[1].trim()
        : 'XXXXX';  // Valeur par défaut si non trouvé

    // Extraction des données du formulaire
    const clientData = collectClientData();
    const ouvragesData = collectOuvragesData();

    try {
        // Créer l'objet jsPDF
        const { jsPDF } = window.jspdf;
        if (!jsPDF) {
            throw new Error("La bibliothèque jsPDF n'est pas chargée.");
        }
        
        const doc = new jsPDF();

        // Définition des couleurs et styles
        const primaryColor = [118, 111, 103]; // Gris foncé
        const secondaryColor = [217, 210, 197]; // Beige
        const accentColor = [153, 102, 51]; // Marron/caramel
        const backgroundColor = [250, 250, 250]; // Blanc cassé

        // Configuration des styles de texte
        const styles = {
            header: { size: 22, color: [40, 40, 40], font: 'helvetica', style: 'bold' },
            subheader: { size: 16, color: [60, 60, 60], font: 'helvetica', style: 'bold' },
            normal: { size: 10, color: [80, 80, 80], font: 'helvetica', style: 'normal' },
            small: { size: 8, color: [100, 100, 100], font: 'helvetica', style: 'normal' }
        };

        // ---------------- EN-TÊTE DU DOCUMENT ----------------
        showPdfProgress("Création de l'en-tête...", 15);

        // En-tête avec design moderne
        doc.setFillColor(...secondaryColor);
        doc.rect(0, 0, doc.internal.pageSize.width, 40, 'F');

        // Double ligne de soulignement pour un design élégant
        doc.setDrawColor(...primaryColor);
        doc.setLineWidth(2);
        doc.line(10, 42, doc.internal.pageSize.width - 10, 42);
        doc.setDrawColor(...accentColor);
        doc.setLineWidth(1);
        doc.line(10, 45, doc.internal.pageSize.width - 10, 45);

        // Logo avec respect des proportions
        try {
            const logoImg = document.querySelector('img.logo-site');
            if (logoImg) {
                // Calculer les dimensions en préservant le ratio
                const maxWidth = 30;
                const maxHeight = 30;

                // Obtenir les dimensions de l'image originale
                const imgWidth = logoImg.naturalWidth || 100;
                const imgHeight = logoImg.naturalHeight || 100;

                // Calculer le ratio pour maintenir les proportions
                const ratio = Math.min(maxWidth / imgWidth, maxHeight / imgHeight);
                const width = Math.floor(imgWidth * ratio);
                const height = Math.floor(imgHeight * ratio);

                // Centrer verticalement dans l'espace disponible
                const yPosition = 5 + ((maxHeight - height) / 2);

                // Ajouter l'image avec les bonnes proportions
                doc.addImage(logoImg.src, 'PNG', 15, yPosition, width, height);
            }
        } catch (e) {
            console.warn("Impossible de charger le logo:", e);
            // Continuer sans le logo
        }

        // Titre du rapport - centré
        applyTextStyle(doc, styles.header);
        doc.text("RAPPORT DE VISITE", doc.internal.pageSize.width / 2, 25, { align: 'center' });

        // Date - également centrée sous le titre
        applyTextStyle(doc, styles.normal);
        const dateFormatOptions = { day: '2-digit', month: '2-digit', year: 'numeric', hour: '2-digit', minute: '2-digit' };
        const dateStr = new Date().toLocaleDateString('fr-FR', dateFormatOptions);
        doc.text(`Généré le: ${dateStr}`, doc.internal.pageSize.width / 2, 35, { align: 'center' });

        // Code Projet à droite
        applyTextStyle(doc, { ...styles.normal, style: 'bold' });
        doc.text(`Code Projet: ${codeProjet}`, doc.internal.pageSize.width - 15, 35, { align: 'right' });

        // ---------------- SECTION CLIENT ----------------
        showPdfProgress("Ajout des informations client...", 20);

        let currentY = 60;

        // En-tête de section client
        doc.setFillColor(...accentColor);
        doc.roundedRect(10, currentY - 10, doc.internal.pageSize.width - 20, 7, 1, 1, 'F');

        applyTextStyle(doc, { ...styles.subheader, color: [255, 255, 255] });
        doc.text("INFORMATIONS CLIENT", 15, currentY - 5);
        currentY += 5;

        // Fond de la section client
        doc.setFillColor(...backgroundColor);
        doc.roundedRect(10, currentY, doc.internal.pageSize.width - 20, 60, 1, 1, 'F');
        currentY += 10;

        // Données client en deux colonnes
        const nomActeur = document.getElementById('nom-acteur')?.value || '';
        const nomClient = document.getElementById('nom-client')?.value || '';
        const telephone = document.getElementById('telephone-client')?.value || '';
        const email = document.getElementById('email-client')?.value || "Non spécifié";
        const localisation = document.getElementById('localisation-client')?.value || '';
        
        // Construire le statut à partir des cases à cocher
        let statut = '';
        if (document.getElementById('en-chantier')?.checked) statut += "En chantier, ";
        if (document.getElementById('habitation')?.checked) statut += "Habitation, ";
        if (document.getElementById('autres')?.checked) {
            const autreDetail = document.getElementById('autres-text')?.value || '';
            statut += autreDetail ? autreDetail : "Autre";
        }
        statut = statut.endsWith(', ') ? statut.slice(0, -2) : statut;
        if (!statut) statut = "Aucun statut spécifié";

        const clientData2 = [
            { label: "Nom de l'acteur", value: nomActeur },
            { label: "Nom du client", value: nomClient },
            { label: "Téléphone", value: telephone },
            { label: "Email", value: email },
            { label: "Localisation", value: localisation },
            { label: "Statut", value: statut }
        ];

        // Mise en page en deux colonnes
        const col1X = 20;
        const col2X = doc.internal.pageSize.width / 2 + 10;
        const lineHeight = 10;

        // Première colonne
        for (let i = 0; i < 3; i++) {
            applyTextStyle(doc, { ...styles.normal, style: 'bold' });
            doc.text(`${clientData2[i].label}:`, col1X, currentY);
            applyTextStyle(doc, styles.normal);

            // Gestion du texte long avec retour à la ligne
            const maxWidth = doc.internal.pageSize.width / 2 - 35;
            const textLines = doc.splitTextToSize(clientData2[i].value || "Non spécifié", maxWidth);
            doc.text(textLines, col1X + 35, currentY);

            currentY += lineHeight + (textLines.length - 1) * 5;
        }

        // Réinitialiser Y pour la deuxième colonne
        currentY = 75;

        // Deuxième colonne
        for (let i = 3; i < clientData2.length; i++) {
            applyTextStyle(doc, { ...styles.normal, style: 'bold' });
            doc.text(`${clientData2[i].label}:`, col2X, currentY);
            applyTextStyle(doc, styles.normal);

            // Gestion du texte long avec retour à la ligne
            const maxWidth = doc.internal.pageSize.width / 2 - 35;
            const textLines = doc.splitTextToSize(clientData2[i].value || "Non spécifié", maxWidth);
            doc.text(textLines, col2X + 30, currentY);

            currentY += lineHeight + (textLines.length - 1) * 5;
        }

        // ---------------- SECTION OUVRAGES ----------------
        showPdfProgress("Création du tableau des ouvrages...", 30);

        currentY = 130;

        // En-tête de section ouvrages
        doc.setFillColor(...accentColor);
        doc.roundedRect(10, currentY - 10, doc.internal.pageSize.width - 20, 7, 1, 1, 'F');

        applyTextStyle(doc, { ...styles.subheader, color: [255, 255, 255] });
        doc.text("INFORMATIONS SUR LES OUVRAGES", 15, currentY - 5);
        currentY += 5;

        // Tableau des ouvrages avec design amélioré
        const ouvrages = document.querySelectorAll('.form-ouvrage');
        const ouvragesData2 = [];

        ouvrages.forEach(form => {
            const typeOuvrage = form.querySelector(`[id^="type-ouvrage-"]`)?.value?.trim() || "N/A";
            const designation = form.querySelector(`[id^="designation_ouvrage-"]`)?.value?.trim() || "N/A";
            const nombre = form.querySelector(`[id^="nombre-"]`)?.value?.trim() || "N/A";
            const longueur = form.querySelector(`[id^="longueur-"]`)?.value?.trim() || "N/A";
            const largeur = form.querySelector(`[id^="largeur-"]`)?.value?.trim() || "N/A";
            const hauteur = form.querySelector(`[id^="hauteur-"]`)?.value?.trim() || "N/A";
            const observation = form.querySelector(`[id^="observation-ouvrage-"]`)?.value?.trim() || "N/A";

            ouvragesData2.push([
                typeOuvrage,
                designation,
                nombre,
                `${longueur} x ${largeur} x ${hauteur} m`,
                observation
            ]);
        });

        // Configuration améliorée du tableau
        doc.autoTable({
            head: [['Type Ouvrage', 'Spécificité', 'Quantité', 'Dimensions (L x l x H)', 'Observation']],
            body: ouvragesData2,
            startY: currentY,
            styles: {
                font: 'helvetica',
                fontSize: 9,
                cellPadding: 3,
                lineColor: [200, 200, 200],
                lineWidth: 0.1
            },
            headStyles: {
                fillColor: primaryColor,
                textColor: [255, 255, 255],
                fontStyle: 'bold'
            },
            alternateRowStyles: {
                fillColor: [245, 245, 245]
            },
            columnStyles: {
                0: { fontStyle: 'bold' },
                3: { halign: 'center' }
            },
            didDrawPage: function (data) {
                // En-tête sur chaque page
                if (data.pageNumber > 1) {
                    doc.setFillColor(...secondaryColor);
                    doc.rect(0, 0, doc.internal.pageSize.width, 20, 'F');

                    // Double ligne sous l'en-tête
                    doc.setDrawColor(...primaryColor);
                    doc.setLineWidth(1);
                    doc.line(10, 22, doc.internal.pageSize.width - 10, 22);
                    doc.setDrawColor(...accentColor);
                    doc.setLineWidth(0.5);
                    doc.line(10, 24, doc.internal.pageSize.width - 10, 24);

                    // Titre avec nom du client - à gauche
                    applyTextStyle(doc, { ...styles.normal, style: 'bold' });
                    doc.text("RAPPORT DE VISITE - " + nomClient, 15, 12);

                    // Date au milieu
                    applyTextStyle(doc, styles.small);
                    doc.text(`Généré le: ${dateStr}`, doc.internal.pageSize.width / 2, 12, { align: 'center' });

                    // Code projet à droite
                    applyTextStyle(doc, { ...styles.normal, style: 'bold' });
                    doc.text(`Code Projet: ${codeProjet}`, doc.internal.pageSize.width - 15, 12, { align: 'right' });
                }
            }
        });

        // Ajouter une nouvelle page après le tableau des ouvrages
        doc.addPage();
        currentY = 30; // Réinitialiser la position Y pour la nouvelle page

        // En-tête de section photos avec une nouvelle page
        doc.setFillColor(...accentColor);
        doc.roundedRect(10, currentY - 10, doc.internal.pageSize.width - 20, 7, 1, 1, 'F');

        applyTextStyle(doc, { ...styles.subheader, color: [255, 255, 255] });
        doc.text("PHOTOS ET DOCUMENTATION VISUELLE", 15, currentY - 5);
        currentY += 5;

        // Collecter toutes les photos
        showPdfProgress("Collecte des photos...", 40);

        // Créer un map pour organiser les photos par ouvrage
        const photosByOuvrage = new Map();

        ouvrages.forEach(form => {
            const photoContainer = form.querySelector('.form-photos div[id^="photo-container-"]');
            const typeOuvrage = form.querySelector(`[id^="type-ouvrage-"]`)?.value?.trim() || "Ouvrage sans nom";
            const designation = form.querySelector(`[id^="designation_ouvrage-"]`)?.value?.trim() || "";

            if (photoContainer) {
                const photos = photoContainer.querySelectorAll('img');
                if (photos.length > 0) {
                    // Créer une clé unique pour cet ouvrage
                    const ouvrageKey = `${typeOuvrage}${designation ? ` - ${designation}` : ''}`;

                    if (!photosByOuvrage.has(ouvrageKey)) {
                        photosByOuvrage.set(ouvrageKey, []);
                    }

                    Array.from(photos).forEach(photo => {
                        photosByOuvrage.get(ouvrageKey).push({
                            photo: photo,
                            typeOuvrage: typeOuvrage,
                            designation: designation
                        });
                    });
                }
            }
        });

        // Traiter chaque ouvrage sur sa propre page
        if (photosByOuvrage.size > 0) {
            showPdfProgress("Disposition des photos par ouvrage...", 50);

            // Convertir la Map en tableau pour pouvoir le traiter plus facilement
            const ouvragesWithPhotos = Array.from(photosByOuvrage.entries());

            // Traiter chaque ouvrage séquentiellement
            processOuvragesWithPhotos(doc, styles, ouvragesWithPhotos, accentColor)
                .then(() => {
                    // Finaliser le PDF
                    showPdfProgress("Finalisation du PDF...", 90);
                    finalizePDF(doc, primaryColor, secondaryColor, styles, dateStr, rapportId, codeProjet);
                })
                .catch(error => {
                    console.error("Erreur lors du traitement des photos:", error);
                    // Finaliser quand même
                    showPdfProgress("Finalisation du PDF malgré des erreurs...", 90);
                    finalizePDF(doc, primaryColor, secondaryColor, styles, dateStr, rapportId, codeProjet);
                });
        } else {
            // Aucune photo à traiter
            doc.setTextColor(100, 100, 100);
            doc.setFontSize(12);
            doc.setFont('helvetica', 'italic');
            doc.text("Aucune photo disponible pour ce rapport.", doc.internal.pageSize.width / 2, currentY + 20, {
                align: 'center'
            });

            // Finaliser le PDF
            showPdfProgress("Finalisation du PDF...", 90);
            finalizePDF(doc, primaryColor, secondaryColor, styles, dateStr, rapportId, codeProjet);
        }
    } catch (error) {
        hideLoadingIndicator();
        console.error("Erreur lors de la génération du PDF:", error);
        Swal.fire({
            title: 'Erreur',
            text: `Impossible de générer le PDF: ${error.message}`,
            icon: 'error'
        });
    }
}

// Fonction pour appliquer des styles de texte
function applyTextStyle(doc, style) {
    doc.setFontSize(style.size);
    doc.setTextColor(...style.color);
    doc.setFont(style.font, style.style);
}

// Traiter les photos des ouvrages
async function processOuvragesWithPhotos(doc, styles, ouvragesWithPhotos, accentColor) {
    const totalOuvrages = ouvragesWithPhotos.length;

    for (let ouvrageIndex = 0; ouvrageIndex < totalOuvrages; ouvrageIndex++) {
        const [ouvrageKey, photos] = ouvragesWithPhotos[ouvrageIndex];

        // Ajouter une nouvelle page pour chaque ouvrage (sauf pour le premier ouvrage qui est déjà sur une nouvelle page)
        if (ouvrageIndex > 0) {
            doc.addPage();
        }

        let currentY = 30;

        // En-tête pour cet ouvrage
        doc.setFillColor(...accentColor, 0.7);
        doc.roundedRect(10, currentY, doc.internal.pageSize.width - 20, 15, 2, 2, 'F');

        doc.setTextColor(255, 255, 255);
        doc.setFontSize(11);
        doc.setFont('helvetica', 'bold');
        doc.text(ouvrageKey, doc.internal.pageSize.width / 2, currentY + 10, { align: 'center' });

        currentY += 25;

        // Configuration pour afficher les photos en grille
        const pageWidth = doc.internal.pageSize.width;
        const margin = 15;
        const contentWidth = pageWidth - (2 * margin);
        const photoSize = 50;
        const photosPerRow = 3;
        const photoContainerWidth = contentWidth / photosPerRow;

        // Traiter les photos de cet ouvrage
        let columnIndex = 0;
        const totalPhotos = photos.length;

        // Mettre à jour l'indicateur de progression
        const progressPercent = 50 + ((ouvrageIndex / totalOuvrages) * 40);
        showPdfProgress(`Traitement de l'ouvrage ${ouvrageIndex + 1}/${totalOuvrages}`, progressPercent);

        for (let photoIndex = 0; photoIndex < totalPhotos; photoIndex++) {
            const { photo } = photos[photoIndex];

            // Vérifier si nous devons passer à la ligne suivante
            if (columnIndex >= photosPerRow) {
                columnIndex = 0;
                currentY += photoSize + 20;
            }

            // Vérifier si nous avons besoin d'une nouvelle page dans le même ouvrage
            if (currentY + photoSize + 15 > doc.internal.pageSize.height - 20) {
                doc.addPage();
                currentY = 30;

                // Répéter l'en-tête de l'ouvrage sur la nouvelle page
                doc.setFillColor(...accentColor, 0.7);
                doc.roundedRect(10, currentY, doc.internal.pageSize.width - 20, 15, 2, 2, 'F');

                doc.setTextColor(255, 255, 255);
                doc.setFontSize(11);
                doc.setFont('helvetica', 'bold');
                doc.text(ouvrageKey + " (suite)", doc.internal.pageSize.width / 2, currentY + 10, { align: 'center' });

                currentY += 25;
                columnIndex = 0;
            }

            // Calculer la position X de la photo
            const xPosition = margin + (columnIndex * photoContainerWidth);

            try {
                // Compresser l'image avant de l'ajouter au PDF
                const compressedImage = await compressImage(photo.src, {
                    maxWidth: 600,
                    maxHeight: 600,
                    quality: 0.4
                });

                // Fond blanc pour la photo
                doc.setFillColor(255, 255, 255);
                doc.roundedRect(xPosition, currentY, photoSize, photoSize, 1, 1, 'F');

                // Bordure autour de la photo
                doc.setDrawColor(200, 200, 200);
                doc.setLineWidth(0.5);
                doc.roundedRect(xPosition, currentY, photoSize, photoSize, 1, 1, 'S');

                // Ajouter l'image avec padding
                doc.addImage(compressedImage, 'JPEG', xPosition + 2, currentY + 2, photoSize - 4, photoSize - 4);

                // Légende
                doc.setTextColor(80, 80, 80);
                doc.setFontSize(8);
                doc.setFont('helvetica', 'normal');
                doc.text(`Photo ${photoIndex + 1}`, xPosition + (photoSize / 2), currentY + photoSize + 5, {
                    align: 'center'
                });

                columnIndex++;
            } catch (error) {
                console.error("Erreur lors du traitement de l'image:", error);
                continue;
            }
        }

        // Petite pause entre les ouvrages pour ne pas bloquer le navigateur
        await new Promise(resolve => setTimeout(resolve, 50));
    }

    // Traitement terminé
    showPdfProgress("Traitement des photos terminé", 90);
    return true;
}

// Fonction pour compresser les images
function compressImage(src, options = {}) {
    const maxWidth = options.maxWidth || 800;
    const maxHeight = options.maxHeight || 800;
    const quality = options.quality || 0.7;
    const backgroundColor = options.backgroundColor || '#FFFFFF';

    return new Promise((resolve, reject) => {
        const img = new Image();
        img.onload = function () {
            try {
                const canvas = document.createElement('canvas');
                let width = img.width;
                let height = img.height;

                // Redimensionner si nécessaire
                if (width > maxWidth || height > maxHeight) {
                    const ratio = Math.min(maxWidth / width, maxHeight / height);
                    width = Math.floor(width * ratio);
                    height = Math.floor(height * ratio);
                }

                canvas.width = width;
                canvas.height = height;
                const ctx = canvas.getContext('2d');

                // Appliquer le fond
                ctx.fillStyle = backgroundColor;
                ctx.fillRect(0, 0, width, height);

                // Dessiner l'image
                ctx.drawImage(img, 0, 0, width, height);

                // Retourner l'image compressée
                resolve(canvas.toDataURL('image/jpeg', quality));
            } catch (error) {
                console.error("Erreur de traitement de l'image:", error);
                reject(error);
            }
        };

        img.onerror = function (error) {
            console.error("Erreur de chargement de l'image:", error);
            reject(error);
        };

        img.src = src;
    });
}

// Finalisation du PDF
function finalizePDF(doc, primaryColor, secondaryColor, styles, dateStr, rapportId, codeProjet) {
    // Ajouter les pieds de page sur toutes les pages
    const totalPages = doc.internal.getNumberOfPages();

    for (let i = 1; i <= totalPages; i++) {
        doc.setPage(i);

        // Fond de pied de page
        doc.setFillColor(...secondaryColor);
        doc.rect(0, doc.internal.pageSize.height - 15, doc.internal.pageSize.width, 15, 'F');

        // Texte pied de page
        doc.setFontSize(8);
        doc.setTextColor(60, 60, 60);
        doc.text(`DYM Rapport - Document généré le ${dateStr}`, 15, doc.internal.pageSize.height - 7);
        doc.text(`Page ${i} / ${totalPages}`, doc.internal.pageSize.width - 25, doc.internal.pageSize.height - 7);
    }

    // Générer le PDF et l'envoyer au serveur
    uploadPdf(doc, rapportId, codeProjet);
}

// Fonction pour envoyer le PDF au serveur
function uploadPdf(doc, rapportId, codeProjet) {
    // Convertir le PDF en blob
    const pdfBlob = doc.output('blob');

    // Créer un FormData pour l'envoi
    const formData = new FormData();
    formData.append('pdf', pdfBlob, `rapport_${codeProjet}.pdf`);
    formData.append('rapport_id', rapportId);

    // Afficher message de chargement
    showPdfProgress("Envoi du PDF au serveur...", 95);

    // Envoyer au serveur via fetch
    fetch('actions/save_regenerated_pdf.php', {
        method: 'POST',
        body: formData
    })
    .then(response => {
        if (!response.ok) {
            throw new Error(`Erreur HTTP: ${response.status}`);
        }
        return response.text();
    })
    .then(text => {
        hideLoadingIndicator();
        
        try {
            // Essayer de parser le JSON
            const data = JSON.parse(text);
            
            if (data.success) {
                // Notification de succès
                Swal.fire({
                    title: 'Succès!',
                    text: 'Le PDF a été régénéré avec succès',
                    icon: 'success',
                    confirmButtonText: 'OK'
                }).then(() => {
                    // Recharger la page ou rediriger
                    window.location.reload();
                });

                // Télécharger le PDF
                const pdfDataUri = URL.createObjectURL(pdfBlob);
                const downloadLink = document.createElement('a');
                downloadLink.href = pdfDataUri;
                downloadLink.download = `rapport_${codeProjet}.pdf`;
                downloadLink.click();
            } else {
                // Afficher l'erreur
                Swal.fire({
                    title: 'Erreur',
                    text: data.message || 'Une erreur est survenue lors de la génération du PDF',
                    icon: 'error',
                    confirmButtonText: 'OK'
                });
            }
        } catch (e) {
            console.error('Erreur de parsing JSON:', e, 'Réponse brute:', text);
            
            // Afficher une erreur plus détaillée pour aider au débogage
            Swal.fire({
                title: 'Erreur',
                html: `Une erreur est survenue lors du traitement de la réponse.<br>
                      <small class="text-muted">Détails techniques: ${e.message}</small>`,
                icon: 'error',
                confirmButtonText: 'OK'
            });
        }
    })
    .catch(error => {
        hideLoadingIndicator();
        console.error('Erreur lors de l\'envoi du PDF:', error);
        
        Swal.fire({
            title: 'Erreur',
            text: 'Erreur de connexion au serveur: ' + error.message,
            icon: 'error',
            confirmButtonText: 'OK'
        });
    });
}

// Collecter les données du client pour le PDF
function collectClientData() {
    return {
        nom_acteur: document.getElementById('nom-acteur')?.value || '',
        nom_client: document.getElementById('nom-client')?.value || '',
        telephone: document.getElementById('telephone-client')?.value || '',
        email: document.getElementById('email-client')?.value || 'Non spécifié',
        localisation: document.getElementById('localisation-client')?.value || '',
        en_chantier: document.getElementById('en-chantier')?.checked || false,
        habitation: document.getElementById('habitation')?.checked || false,
        autres: document.getElementById('autres')?.checked || false,
        autresDetail: document.getElementById('autres-text')?.value || ''
    };
}

// Collecter les données des ouvrages pour le PDF
function collectOuvragesData() {
    const ouvragesData = [];
    document.querySelectorAll('.form-ouvrage').forEach(form => {
        const ouvrageData = {
            type: form.querySelector('[id^="type-ouvrage-"]')?.value?.trim() || '',
            designation: form.querySelector('[id^="designation_ouvrage-"]')?.value?.trim() || '',
            nombre: form.querySelector('[id^="nombre-"]')?.value?.trim() || '',
            longueur: form.querySelector('[id^="longueur-"]')?.value?.trim() || '',
            largeur: form.querySelector('[id^="largeur-"]')?.value?.trim() || '',
            hauteur: form.querySelector('[id^="hauteur-"]')?.value?.trim() || '',
            observation: form.querySelector('[id^="observation-ouvrage-"]')?.value?.trim() || '',
            photos: []
        };

        // Collecter les photos
        const photoContainer = form.querySelector('.form-photos div[id^="photo-container-"]');
        if (photoContainer) {
            const photos = photoContainer.querySelectorAll('img');
            Array.from(photos).forEach(img => {
                if (img.src) {
                    ouvrageData.photos.push(img.src);
                }
            });
        }

        ouvragesData.push(ouvrageData);
    });

    return ouvragesData;
}

// Fonctions d'interface pour l'indicateur de chargement
function showLoadingIndicator(message) {
    // Supprimer tout indicateur existant
    hideLoadingIndicator();

    const loadingIndicator = document.createElement('div');
    loadingIndicator.id = 'loading-indicator';
    loadingIndicator.innerHTML = `
        <div class="position-fixed top-0 start-0 w-100 h-100 d-flex justify-content-center align-items-center" 
             style="background-color: rgba(0,0,0,0.5); z-index: 9999;">
            <div class="card p-4">
                <div class="text-center">
                    <div class="spinner-border text-primary mb-3" role="status"></div>
                    <p id="loading-message">${message}</p>
                </div>
            </div>
        </div>
    `;
    document.body.appendChild(loadingIndicator);
}

function showPdfProgress(message, percent = null) {
    const loadingMsg = document.getElementById('loading-message');

    if (loadingMsg) {
        loadingMsg.textContent = message;

        // Ajouter une barre de progression si elle n'existe pas déjà
        let progressBar = document.getElementById('pdf-progress-bar');
        if (!progressBar && percent !== null) {
            const container = loadingMsg.parentNode;
            progressBar = document.createElement('div');
            progressBar.id = 'pdf-progress-bar';
            progressBar.className = 'progress mt-2';
            progressBar.innerHTML = `<div class="progress-bar" role="progressbar" style="width: ${percent}%"></div>`;
            container.appendChild(progressBar);
        }

        // Mettre à jour la barre de progression
        if (progressBar && percent !== null) {
            const bar = progressBar.querySelector('.progress-bar');
            bar.style.width = `${percent}%`;
            bar.setAttribute('aria-valuenow', percent);
        }
    }
}

function hideLoadingIndicator() {
    const loadingIndicator = document.getElementById('loading-indicator');
    if (loadingIndicator) {
        document.body.removeChild(loadingIndicator);
    }
}

// Fonction auxiliaire pour récupérer l'ID du rapport depuis l'URL
function getParameterByName(name, url = window.location.href) {
    name = name.replace(/[\[\]]/g, '\\            if (photoContainer) {
                const photos = photo');
    const regex = new RegExp('[?&]' + name + '(=([^&#]*)|&|#|$)'),
        results = regex.exec(url);
    if (!results) return null;
    if (!results[2]) return '';
    return decodeURIComponent(results[2].replace(/\+/g, ' '));
}

// Initialiser l'écouteur d'événement lorsque le DOM est chargé
document.addEventListener('DOMContentLoaded', function () {
    // Remplacer la fonction existante de génération PDF par notre fonction corrigée
    const regeneratePdfBtn = document.querySelector('button[onclick*="genererRapportPDF"]');
    if (regeneratePdfBtn) {
        const rapportId = getParameterByName('id');
        if (rapportId) {
            regeneratePdfBtn.setAttribute('onclick', `regenererPDF(${rapportId})`);
            console.log('Fonction de régénération PDF initialisée avec succès');
        } else {
            console.error('ID de rapport non trouvé dans l\'URL');
        }
    } else {
        console.warn('Bouton de régénération PDF non trouvé');
    }
});
EOD;

// Écrire les fichiers
$files = [
    'assets/js/location-suggestions.js' => $location_suggestions_js,
    'actions/save_regenerated_pdf.php' => $save_regenerated_pdf_php,
    'assets/js/regenerate-pdf.js' => $regenerate_pdf_js
];

foreach ($files as $file => $content) {
    $path = $base_path . '/' . $file;
    echo "  - Installation du fichier: $file\n";
    
    // Créer le dossier parent si nécessaire
    $dir = dirname($path);
    if (!is_dir($dir)) {
        mkdir($dir, 0755, true);
    }
    
    // Écrire le fichier
    file_put_contents($path, $content);
}
echo "Terminé.\n\n";

// 4. Mettre à jour les fichiers principaux pour inclure les scripts
echo "[4/4] Mise à jour des fichiers principaux pour inclure les scripts...\n";

// Rechercher les fichiers edit_rapport.php et create_rapport.php
$edit_rapport_path = $base_path . '/edit_rapport.php';
$create_rapport_path = $base_path . '/create_rapport.php';

if (file_exists($edit_rapport_path)) {
    echo "  - Mise à jour de edit_rapport.php\n";
    
    // Lire le fichier
    $edit_rapport_content = file_get_contents($edit_rapport_path);
    
    // Rechercher la section des scripts
    if (strpos($edit_rapport_content, '<script src="assets/js/location-suggestions.js"></script>') === false) {
        $script_pattern = '/<script src="[^"]*jquery[^"]*"><\/script>/';
        
        // Ajouter nos scripts après jQuery
        $additional_scripts = <<<'EOD'
<script src="https://code.jquery.com/jquery-3.6.4.min.js"></script>
    <script src="assets/js/location-suggestions.js"></script>
    <script src="assets/js/regenerate-pdf.js"></script>
EOD;
        
        // Remplacer dans le fichier
        $edit_rapport_content = preg_replace($script_pattern, $additional_scripts, $edit_rapport_content);
        
        // Écrire le fichier mis à jour
        file_put_contents($edit_rapport_path, $edit_rapport_content);
        echo "    Scripts ajoutés avec succès\n";
    } else {
        echo "    Les scripts sont déjà inclus\n";
    }
}

// Vérifier aussi le fichier create_rapport.php
if (file_exists($create_rapport_path)) {
    echo "  - Mise à jour de create_rapport.php\n";
    
    // Lire le fichier
    $create_rapport_content = file_get_contents($create_rapport_path);
    
    // Rechercher la section des scripts
    if (strpos($create_rapport_content, '<script src="assets/js/location-suggestions.js"></script>') === false) {
        $script_pattern = '/<script src="[^"]*jquery[^"]*"><\/script>/';
        
        // Ajouter nos scripts après jQuery
        $additional_scripts = <<<'EOD'
<script src="https://code.jquery.com/jquery-3.6.4.min.js"></script>
    <script src="assets/js/location-suggestions.js"></script>
EOD;
        
        // Remplacer dans le fichier
        $create_rapport_content = preg_replace($script_pattern, $additional_scripts, $create_rapport_content);
        
        // Écrire le fichier mis à jour
        file_put_contents($create_rapport_path, $create_rapport_content);
        echo "    Scripts ajoutés avec succès\n";
    } else {
        echo "    Les scripts sont déjà inclus\n";
    }
}

echo "Terminé.\n\n";

// Résumé de l'installation
echo "====================================================\n";
echo "    Installation des correctifs terminée avec succès    \n";
echo "====================================================\n\n";
echo "Les fichiers suivants ont été créés ou mis à jour :\n";
echo "  - assets/js/location-suggestions.js\n";
echo "  - assets/js/regenerate-pdf.js\n";
echo "  - actions/save_regenerated_pdf.php\n";

if (file_exists($edit_rapport_path)) {
    echo "  - edit_rapport.php (mis à jour)\n";
}
if (file_exists($create_rapport_path)) {
    echo "  - create_rapport.php (mis à jour)\n";
}

echo "\nLes permissions des dossiers d'upload ont été vérifiées.\n";
echo "\nPour appliquer les correctifs, assurez-vous que :\n";
echo "1. La bibliothèque jsPDF est bien incluse dans vos fichiers\n";
echo "2. Les références aux nouveaux scripts sont correctes\n";
echo "3. Les dossiers d'upload ont les permissions d'écriture adéquates\n\n";
echo "Après l'installation, vous pouvez supprimer ce fichier pour des raisons de sécurité.\n";
echo "====================================================\n";