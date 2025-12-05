/**
 * pdf-generation.js - Version modifiée pour le nouveau système de code projet
 * Format du code projet: P[numéro]-MM-YY-V[version]/[taille]
 * Exemple: P027-03-25-V0/M
 */

const apiGetUrl = (window.ApiUtils && typeof window.ApiUtils.getApiUrl === 'function')
    ? window.ApiUtils.getApiUrl
    : (path) => path;

// Fonction pour afficher la progression de la génération du PDF
// let currentOuvrageCount = 1; // Initialisé à 1 car il y a déjà un ouvrage par défaut

function showPdfProgress(message, percent = null) {
    const loadingMsg = document.getElementById('loading-message');

    if (loadingMsg) {
        loadingMsg.textContent = message;

        let progressBar = document.getElementById('pdf-progress-bar');
        if (!progressBar && percent !== null) {
            const container = loadingMsg.parentNode;
            progressBar = document.createElement('div');
            progressBar.id = 'pdf-progress-bar';
            progressBar.className = 'progress mt-2';
            progressBar.innerHTML = `<div class="progress-bar" role="progressbar" style="width: ${percent}%"></div>`;
            container.appendChild(progressBar);
        }

        if (progressBar && percent !== null) {
            const bar = progressBar.querySelector('.progress-bar');
            bar.style.width = `${percent}%`;
            bar.setAttribute('aria-valuenow', percent);
        }
    }
}

// Applique un style de texte au document PDF
function applyTextStyle(doc, style) {
    doc.setFontSize(style.size);
    doc.setTextColor(...style.color);
    doc.setFont(style.font, style.style);
}

// Fonction principale de génération du PDF
async function genererRapportPDF() {
    // Afficher un indicateur de chargement
    showLoadingIndicator("Génération du PDF en cours...");
    showPdfProgress("Initialisation du PDF...", 10);
    console.log("Génération du PDF démarrée");


    const { jsPDF } = window.jspdf;
    const doc = new jsPDF();

    // Couleurs et style améliorés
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
            const imgWidth = logoImg.naturalWidth;
            const imgHeight = logoImg.naturalHeight;

            // Calculer le ratio pour maintenir les proportions
            const ratio = Math.min(maxWidth / imgWidth, maxHeight / imgHeight);
            const width = imgWidth * ratio;
            const height = imgHeight * ratio;

            // Centrer verticalement dans l'espace disponible
            const yPosition = 5 + ((maxHeight - height) / 2);

            // Ajouter l'image avec les bonnes proportions
            doc.addImage(logoImg.src, 'PNG', 15, yPosition, width, height);
        }
    } catch (e) {
        console.warn("Impossible de charger le logo:", e);
    }

    // Titre du rapport - centré
    applyTextStyle(doc, styles.header);
    doc.text("RAPPORT DE VISITE", doc.internal.pageSize.width / 2, 25, { align: 'center' });

    // Date - également centrée sous le titre
    applyTextStyle(doc, styles.normal);
    const dateFormatOptions = { day: '2-digit', month: '2-digit', year: 'numeric', hour: '2-digit', minute: '2-digit' };
    const dateStr = new Date().toLocaleDateString('fr-FR', dateFormatOptions);
    doc.text(`Généré le: ${dateStr}`, doc.internal.pageSize.width / 2, 35, { align: 'center' });

    // Le code projet sera ajouté après réception du serveur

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

    // Données client uniquement (pas d'acteur mélangé ici)
    const clientData = [
        { label: "Nom du client", value: document.getElementById('nom-client').value },
        { label: "Téléphone", value: document.getElementById('telephone-client').value },
        { label: "Email", value: document.getElementById('email-client').value || "Non spécifié" },
        { label: "Localisation", value: document.getElementById('localisation-client').value },
        { label: "Statut", value: getClientStatus() }
    ];

    // Trouver l'acteur principal
    const acteurPrincipal = getActeurPrincipal();
    
    if (acteurPrincipal) {
        clientData.unshift({ label: "Nom de l'acteur", value: acteurPrincipal });
    }

    // Mise en page en deux colonnes
    const col1X = 20;
    const col2X = doc.internal.pageSize.width / 2 + 10;
    const lineHeight = 10;

    // Première colonne (3 premiers éléments)
    for (let i = 0; i < Math.min(3, clientData.length); i++) {
        applyTextStyle(doc, { ...styles.normal, style: 'bold' });
        doc.text(`${clientData[i].label}:`, col1X, currentY);
        applyTextStyle(doc, styles.normal);

        // Gestion du texte long avec retour à la ligne
        const maxWidth = doc.internal.pageSize.width / 2 - 35;
        const textLines = doc.splitTextToSize(clientData[i].value || "Non spécifié", maxWidth);
        doc.text(textLines, col1X + 35, currentY);

        currentY += lineHeight + (textLines.length - 1) * 5;
    }

    // Réinitialiser Y pour la deuxième colonne
    currentY = 75;

    // Deuxième colonne (éléments restants)
    for (let i = 3; i < clientData.length; i++) {
        applyTextStyle(doc, { ...styles.normal, style: 'bold' });
        doc.text(`${clientData[i].label}:`, col2X, currentY);
        applyTextStyle(doc, styles.normal);

        // Gestion du texte long avec retour à la ligne
        const maxWidth = doc.internal.pageSize.width / 2 - 35;
        const textLines = doc.splitTextToSize(clientData[i].value || "Non spécifié", maxWidth);
        doc.text(textLines, col2X + 30, currentY);

        currentY += lineHeight + (textLines.length - 1) * 5;
    }

    const acteurRows = document.querySelectorAll('.acteur-row');

    // ---------------- SECTION ACTEURS SECONDAIRES ----------------
    if (acteurRows.length > 1) { // S'il y a plus d'un acteur
        showPdfProgress("Ajout des informations des acteurs...", 25);

        currentY = 130; // Position Y pour la section des acteurs

        // En-tête de section acteurs
        doc.setFillColor(...accentColor);
        doc.roundedRect(10, currentY - 10, doc.internal.pageSize.width - 20, 7, 1, 1, 'F');

        applyTextStyle(doc, { ...styles.subheader, color: [255, 255, 255] });
        doc.text("AUTRES ACTEURS", 15, currentY - 5);
        currentY += 5;

        // Fond de la section acteurs
        doc.setFillColor(...backgroundColor);
        doc.roundedRect(10, currentY, doc.internal.pageSize.width - 20, 40, 1, 1, 'F');
        currentY += 10;

        // Titre des colonnes
        applyTextStyle(doc, { ...styles.normal, style: 'bold' });
        doc.text("Nom", 20, currentY);
        doc.text("Fonction", 100, currentY);
        doc.text("Entreprise", 160, currentY);

        currentY += lineHeight;

        // Parcourir chaque acteur secondaire et l'ajouter au PDF
        applyTextStyle(doc, styles.normal);
        let acteurCount = 0;
        
        acteurRows.forEach((row, index) => {
            // Sauter le premier acteur car c'est le principal
            if (index === 0) return;
            
            const nomActeur = row.querySelector('input[name="acteur_nom[]"]');
            const fonctionActeur = row.querySelector('input[name="acteur_fonction[]"]');
            const entrepriseActeur = row.querySelector('input[name="acteur_entreprise[]"]');

            if (nomActeur && nomActeur.value.trim()) {
                const nom = nomActeur.value.trim();
                const fonction = fonctionActeur ? fonctionActeur.value.trim() : '';
                const entreprise = entrepriseActeur ? entrepriseActeur.value.trim() : '';

                doc.text(nom, 20, currentY);
                doc.text(fonction || 'N/A', 100, currentY);
                doc.text(entreprise || 'N/A', 160, currentY);
                currentY += lineHeight;
                acteurCount++;
            }
        });

        // Si aucun acteur secondaire n'a été ajouté, indiquer qu'il n'y en a pas
        if (acteurCount === 0) {
            doc.text("Aucun acteur secondaire", 20, currentY);
        }
    }

    // Ajuster la position Y pour la section suivante
    currentY = acteurRows.length > 1 ? currentY + 20 : 130;

    // ---------------- SECTION OUVRAGES ----------------
    showPdfProgress("Création du tableau des ouvrages...", 30);

    // En-tête de section ouvrages
    doc.setFillColor(...accentColor);
    doc.roundedRect(10, currentY - 10, doc.internal.pageSize.width - 20, 7, 1, 1, 'F');

    applyTextStyle(doc, { ...styles.subheader, color: [255, 255, 255] });
    doc.text("INFORMATIONS SUR LES OUVRAGES", 15, currentY - 5);
    currentY += 5;

    // Tableau des ouvrages avec design amélioré
    const ouvrages = document.querySelectorAll('.form-ouvrage');
    const ouvragesData = [];

    ouvrages.forEach(form => {
        const typeOuvrage = form.querySelector(`[id^="type-ouvrage-"]`).value.trim() || "N/A";
        const designation = form.querySelector(`[id^="designation_ouvrage-"]`).value.trim() || "N/A";
        const nombre = form.querySelector(`[id^="nombre-"]`).value.trim() || "N/A";
        const longueur = form.querySelector(`[id^="longueur-"]`).value.trim() || "N/A";
        const largeur = form.querySelector(`[id^="largeur-"]`).value.trim() || "N/A";
        const hauteur = form.querySelector(`[id^="hauteur-"]`).value.trim() || "N/A";
        const observation = form.querySelector(`[id^="observation-ouvrage-"]`).value.trim() || "N/A";

        ouvragesData.push([
            typeOuvrage,
            designation,
            nombre,
            `${longueur} x ${largeur} x ${hauteur} m`,
            observation
        ]);
    });

    // Configuration améliorée du tableau
    doc.autoTable({
        head: [['Type Ouvrage', 'Désignation', 'Quantité', 'Dimensions (L x l x H)', 'Observation']],
        body: ouvragesData,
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
                doc.text("RAPPORT DE VISITE - " + document.getElementById('nom-client').value, 15, 12);

                // Date au milieu
                applyTextStyle(doc, styles.small);
                doc.text(`Généré le: ${dateStr}`, doc.internal.pageSize.width / 2, 12, { align: 'center' });

                // Ne pas ajouter de code projet temporaire sur les pages suivantes
                // Le vrai code sera ajouté après réception du serveur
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
        const typeOuvrage = form.querySelector(`[id^="type-ouvrage-"]`).value.trim() || "Ouvrage sans nom";
        const designation = form.querySelector(`[id^="designation_ouvrage-"]`).value.trim() || "";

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
                finalizePDF(doc, primaryColor, secondaryColor, styles, dateStr);
            })
            .catch(error => {
                console.error("Erreur lors du traitement des photos:", error);
                // Finaliser quand même
                showPdfProgress("Finalisation du PDF...", 90);
                finalizePDF(doc, primaryColor, secondaryColor, styles, dateStr);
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
        finalizePDF(doc, primaryColor, secondaryColor, styles, dateStr);
    }
}

// Récupérer l'acteur principal (le premier dans la liste)
function getActeurPrincipal() {
    const acteurRows = document.querySelectorAll('.acteur-row');
    if (acteurRows.length > 0) {
        const premierActeur = acteurRows[0].querySelector('input[name="acteur_nom[]"]');
        if (premierActeur && premierActeur.value.trim()) {
            return premierActeur.value.trim();
        }
    }
    return null;
}

// Traiter chaque ouvrage sur sa propre page
function processOuvragesWithPhotos(doc, styles, ouvragesWithPhotos, accentColor) {
    return new Promise(async (resolve, reject) => {
        const totalOuvrages = ouvragesWithPhotos.length;
        console.log(`Traitement de ${totalOuvrages} ouvrages avec photos`);

        try {
            for (let ouvrageIndex = 0; ouvrageIndex < totalOuvrages; ouvrageIndex++) {
                const [ouvrageKey, photos] = ouvragesWithPhotos[ouvrageIndex];
                console.log(`Traitement de l'ouvrage ${ouvrageIndex + 1}/${totalOuvrages} : ${ouvrageKey}`);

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
                console.log(`Nombre de photos pour cet ouvrage : ${totalPhotos}`);

                // Mettre à jour l'indicateur de progression
                const progressPercent = 50 + ((ouvrageIndex / totalOuvrages) * 40);
                showPdfProgress(`Traitement de l'ouvrage ${ouvrageIndex + 1}/${totalOuvrages}`, progressPercent);

                for (let photoIndex = 0; photoIndex < totalPhotos; photoIndex++) {
                    const { photo } = photos[photoIndex];
                    console.log(`Traitement de la photo ${photoIndex + 1}/${totalPhotos}`);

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
                        console.log(`Image compressée avec succès`);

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
                        console.error(`Erreur lors du traitement de l'image ${photoIndex}:`, error);
                        continue;
                    }
                }

                // Petite pause entre les ouvrages pour ne pas bloquer le navigateur
                await new Promise(resolve => setTimeout(resolve, 50));
            }

            // Traitement terminé
            showPdfProgress("Traitement des photos terminé", 90);
            resolve(true);
        } catch (error) {
            console.error("Erreur globale lors du traitement des photos:", error);
            reject(error);
        }
    });
}

// Fonction pour compresser les images
function compressImage(src, options = {}) {
    const maxWidth = options.maxWidth || 800;
    const maxHeight = options.maxHeight || 800;
    const quality = options.quality || 0.7;

    console.log(`Compression d'image avec dimensions max: ${maxWidth}x${maxHeight}, qualité: ${quality}`);

    return new Promise((resolve, reject) => {
        const img = new Image();
        img.onload = function () {
            console.log(`Image chargée, dimensions originales: ${img.width}x${img.height}`);
            
            const canvas = document.createElement('canvas');
            let width = img.width;
            let height = img.height;

            // Redimensionner si nécessaire
            if (width > maxWidth || height > maxHeight) {
                const ratio = Math.min(maxWidth / width, maxHeight / height);
                width = Math.floor(width * ratio);
                height = Math.floor(height * ratio);
                console.log(`Image redimensionnée à: ${width}x${height}`);
            }

            canvas.width = width;
            canvas.height = height;
            const ctx = canvas.getContext('2d');
            
            // Fond blanc
            ctx.fillStyle = '#FFFFFF';
            ctx.fillRect(0, 0, width, height);
            
            // Dessiner l'image
            ctx.drawImage(img, 0, 0, width, height);
            
            // Convertir en JPEG avec compression
            const compressedImage = canvas.toDataURL('image/jpeg', quality);
            console.log(`Image compressée générée`);
            resolve(compressedImage);
        };
        
        img.onerror = function(error) {
            console.error(`Erreur de chargement de l'image:`, error);
            reject(error);
        };
        
        // Gestion des erreurs potentielles avec le src
        try {
            if (!src || typeof src !== 'string') {
                throw new Error(`Source d'image invalide: ${typeof src}`);
            }
            img.src = src;
        } catch (error) {
            console.error(`Erreur lors de l'attribution de la source:`, error);
            reject(error);
        }
    });
}

function finalizePDF(doc, primaryColor, secondaryColor, styles, dateStr) {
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

    uploadAndDownloadPDF(doc, styles);
}

// Récupérer le statut du client (combinaison des cases cochées)
function getClientStatus() {
    const statuts = [];
    if (document.getElementById('en-chantier').checked) statuts.push("En chantier");
    if (document.getElementById('habitation').checked) statuts.push("Habitation");
    if (document.getElementById('autres').checked) {
        const autreDetail = document.getElementById('autres-text').value;
        statuts.push(autreDetail ? autreDetail : "Autre");
    }
    return statuts.length > 0 ? statuts.join(", ") : "Aucun statut spécifié";
}

// Collecte et préparation des photos pour l'envoi
function preparePhotoData(form, ouvrageIndex) {
    console.log(`Préparation des photos pour l'ouvrage ${ouvrageIndex}`);
    const photoContainer = form.querySelector(`.form-photos div[id^="photo-container-"]`);
    const photos = [];
    
    if (photoContainer) {
        const photoElements = photoContainer.querySelectorAll('img');
        
        // Traiter chaque photo
        Array.from(photoElements).forEach((photo, photoIndex) => {
            console.log(`Photo ${photoIndex} trouvée pour l'ouvrage ${ouvrageIndex}`);
            photos.push({
                index: photoIndex,
                src: photo.src
            });
        });
    }
    
    return photos;
}

// Upload du PDF au serveur et téléchargement
async function uploadAndDownloadPDF(doc, styles) {
    try {
        const rapportModule = window.DYM && window.DYM.RapportForm ? window.DYM.RapportForm : null;
        if (!rapportModule) {
            throw new Error('Module de formulaire indisponible');
        }

        showPdfProgress('Préparation du PDF...', 90);

        const clientData = rapportModule.collectClientData ? rapportModule.collectClientData() : null;
        const ouvragesData = rapportModule.collectOuvragesData ? rapportModule.collectOuvragesData() : [];
        if (!clientData) {
            throw new Error('Impossible de collecter les données du client');
        }

        const tailleProjet = document.querySelector('input[name="taille_projet"]:checked')?.value || 'M';
        const rapportIdInput = document.querySelector('input[name="rapport_id"]');
        const rapportId = rapportIdInput ? parseInt(rapportIdInput.value, 10) || 0 : 0;
        const payload = {
            client: clientData,
            ouvrages: ouvragesData,
            taille_projet: tailleProjet
        };

        const method = rapportId ? 'PUT' : 'POST';
        const endpoint = rapportId ? `rapportController.php?id=${rapportId}` : 'rapportController.php';
        const url = apiGetUrl(endpoint);

        showPdfProgress('Sauvegarde des données...', 92);
        const saveResponse = await fetch(url, {
            method,
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify(payload)
        });

        const saveText = await saveResponse.text().catch(() => '');
        let saveData = {};
        if (saveText) {
            try {
                saveData = JSON.parse(saveText);
            } catch (parseError) {
                console.warn('Réponse non JSON lors de la sauvegarde du rapport:', parseError);
            }
        }

        if (!saveResponse.ok) {
            const errorMessage = saveData.error || saveData.message || saveText || `Erreur ${saveResponse.status}`;
            throw new Error(errorMessage);
        }

        if (!saveData.success) {
            throw new Error(saveData.error || saveData.message || 'Erreur lors de la sauvegarde du rapport');
        }

        const finalRapportId = saveData.rapport_id;
        const codeProjet = saveData.code_projet || '';

        if (rapportModule.applyPersistedData && saveData.data) {
            rapportModule.applyPersistedData(saveData.data, { overwriteFields: true });
        }

        showPdfProgress("Ajout du code projet au PDF...", 94);
        if (codeProjet) {
            for (let i = 1; i <= doc.internal.getNumberOfPages(); i += 1) {
                doc.setPage(i);
                applyTextStyle(doc, { ...styles.normal, style: 'bold' });
                const positionY = i === 1 ? 35 : 12;
                doc.text(`Code Projet: ${codeProjet}`, doc.internal.pageSize.width - 15, positionY, { align: 'right' });
            }
        }

        const fileName = codeProjet ? `rapport_${codeProjet}.pdf` : `rapport_${finalRapportId || 'rapport'}.pdf`;
        const pdfBlob = doc.output('blob');
        const pdfFormData = new FormData();
        pdfFormData.append('pdf', pdfBlob, fileName);

        showPdfProgress('Transfert du PDF...', 97);
        const pdfUrl = apiGetUrl(`rapportController.php?resource=pdf&id=${finalRapportId}`);
        const pdfResponse = await fetch(pdfUrl, {
            method: 'POST',
            body: pdfFormData
        });

        const pdfText = await pdfResponse.text().catch(() => '');
        let pdfResult = {};
        if (pdfText) {
            try {
                pdfResult = JSON.parse(pdfText);
            } catch (parseError) {
                console.warn("Réponse non JSON lors de l'enregistrement du PDF:", parseError);
            }
        }

        if (!pdfResponse.ok) {
            const errorMessage = pdfResult.error || pdfResult.message || pdfText || `Erreur ${pdfResponse.status} lors de l'enregistrement du PDF`;
            throw new Error(errorMessage);
        }

        if (!pdfResult.success) {
            throw new Error(pdfResult.error || pdfResult.message || 'Échec de l\'enregistrement du PDF');
        }

        hideLoadingIndicator();
        showSuccessMessage('Rapport créé avec succès', 'Le rapport a été généré et enregistré avec succès.');
        if (pdfResult.pdf_url) {
            window.open(pdfResult.pdf_url, '_blank');
        } else {
            doc.save(fileName);
        }
    } catch (error) {
        hideLoadingIndicator();
        console.error('Erreur lors de la finalisation du PDF:', error);
        showErrorMessage('Erreur', error.message || 'Une erreur est survenue lors de la génération du rapport.');
    }
}


// Fonctions utilitaires pour l'interface utilisateur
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

function updateLoadingIndicator(message) {
    const messageElement = document.getElementById('loading-message');
    if (messageElement) {
        messageElement.textContent = message;
    }
}

function hideLoadingIndicator() {
    const loadingIndicator = document.getElementById('loading-indicator');
    if (loadingIndicator) {
        document.body.removeChild(loadingIndicator);
    }
}

function showSuccessMessage(title, message, pdfPath) {
    const modal = document.createElement('div');
    
    // Formater le chemin du PDF pour l'URL de téléchargement
    const downloadLink = pdfPath ? pdfPath.replace(/\\/g, '/') : '';
    
    modal.innerHTML = `
        <div class="modal fade" id="successModal" tabindex="-1" aria-hidden="true">
            <div class="modal-dialog">
                <div class="modal-content">
                    <div class="modal-header bg-success text-white">
                        <h5 class="modal-title"><i class="fas fa-check-circle me-2"></i>${title}</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                    </div>
                    <div class="modal-body">
                        <div class="text-center mb-4">
                            <i class="fas fa-file-pdf text-success fa-4x mb-3"></i>
                            <p>${message}</p>
                        </div>
                    </div>
                    <div class="modal-footer justify-content-center">
                        <a href="index.php" class="btn btn-secondary">
                            <i class="fas fa-home me-2"></i>Retour à l'accueil
                        </a>
                        ${downloadLink ? `<a href="${downloadLink}" class="btn btn-primary" download>
                            <i class="fas fa-download me-2"></i>Télécharger
                        </a>` : ''}
                    </div>
                </div>
            </div>
        </div>
    `;
    document.body.appendChild(modal);

    // Afficher la modal
    const modalInstance = new bootstrap.Modal(document.getElementById('successModal'));
    modalInstance.show();
    
    // Ajouter un message de confirmation dans la console
    console.log("Lien de téléchargement PDF:", downloadLink);
}

function showErrorMessage(title, message) {
    const modal = document.createElement('div');
    modal.innerHTML = `
        <div class="modal fade" id="errorModal" tabindex="-1" aria-hidden="true">
            <div class="modal-dialog">
                <div class="modal-content">
                    <div class="modal-header bg-danger text-white">
                        <h5 class="modal-title"><i class="fas fa-exclamation-triangle me-2"></i>${title}</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                    </div>
                    <div class="modal-body">
                        <div class="text-center mb-4">
                            <i class="fas fa-times-circle text-danger fa-4x mb-3"></i>
                            <p>${message}</p>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Fermer</button>
                        <button type="button" class="btn btn-primary" onclick="genererRapportPDF()">Réessayer</button>
                    </div>
                </div>
            </div>
        </div>
    `;
    document.body.appendChild(modal);

    // Afficher la modal
    const modalInstance = new bootstrap.Modal(document.getElementById('errorModal'));
    modalInstance.show();
}

// Fonction pour capturer les photos des formulaires d'ouvrage
function afficherPhotosOptimisee(event, indexOuvrage) {
    const fileInput = event.target;
    const files = fileInput.files;
    const form = fileInput.closest('.form-ouvrage');
    
    if (!files || files.length === 0) return;
    const container = form.querySelector(`div[id^="photo-container-"]`);
    if (!container) return;
    
    Array.from(files).forEach((file, index) => {
        if (!file.type.match('image.*')) return;
        const reader = new FileReader();
        reader.onload = function(e) {
            const photoWrapper = document.createElement('div');
            photoWrapper.className = 'position-relative photo-wrapper mb-2';
            photoWrapper.style.display = 'inline-block';
            photoWrapper.style.margin = '5px';

            const img = document.createElement('img');
            img.src = e.target.result;
            img.className = 'img-thumbnail';
            img.style.width = '100px';
            img.style.height = '100px';
            img.style.objectFit = 'cover';
            img.dataset.index = index;

            const deleteBtn = document.createElement('button');
            deleteBtn.type = 'button';
            deleteBtn.className = 'btn btn-danger btn-sm position-absolute';
            deleteBtn.style.top = '0';
            deleteBtn.style.right = '0';
            deleteBtn.innerHTML = '<i class="fas fa-times"></i>';
            deleteBtn.onclick = function() {
                container.removeChild(photoWrapper);
            };

            photoWrapper.appendChild(img);
            photoWrapper.appendChild(deleteBtn);
            container.appendChild(photoWrapper);
        };
        reader.readAsDataURL(file);
    });
    fileInput.value = '';
}

function afficherPhotos(event, indexOuvrage) {
    // Vérifie si la fonction principale existe
    if (typeof window.DYM !== 'undefined' &&
        typeof window.DYM.ImageTools !== 'undefined' &&
        typeof window.DYM.ImageTools.afficherPhotos === 'function') {
        // Utilise la fonction principale
        return window.DYM.ImageTools.afficherPhotos(event, indexOuvrage);
    } else {
        console.warn("DYM.ImageTools.afficherPhotos n'est pas disponible, utilisation de l'implémentation de secours");
        // Utilise la fonction de secours
        return afficherPhotosOptimisee(event, indexOuvrage);
    }
}


// Replace the existing ajouterOuvrage function in pdf-generation.js with this version:
function ajouterOuvrage() {
    // Check if the DYM namespace exists
    if (typeof window.DYM !== 'undefined' && 
        typeof window.DYM.Ouvrages !== 'undefined' && 
        typeof window.DYM.Ouvrages.ajouterOuvrage === 'function') {
        // Use the function from the DYM namespace
        return window.DYM.Ouvrages.ajouterOuvrage();
    } else {
        console.warn("DYM.Ouvrages.ajouterOuvrage n'est pas disponible, utilisation de l'implémentation de secours");
        
        // Backup implementation if the primary one isn't available
        // This is a simplified version similar to what's in ouvrage-management.js
        const forms = document.querySelectorAll('.form-ouvrage');
        const lastForm = forms[forms.length - 1];
        
        if (!lastForm) {
            console.error("Aucun formulaire d'ouvrage trouvé");
            return false;
        }
        
        // Clone the form
        const newForm = lastForm.cloneNode(true);
        
        // Get the current count
        let currentCount = forms.length + 1;
        newForm.id = `form-ouvrage-${currentCount}`;
        
        // Reset the form fields
        newForm.querySelectorAll('input, textarea, select').forEach(input => {
            if (input.type === "file") {
                input.value = '';
                const newId = `photo-file-${currentCount}`;
                input.id = newId;
                input.name = `photo-${currentCount}`;
                
                // Clean up event listeners
                const newInput = input.cloneNode(false);
                newInput.id = newId;
                newInput.name = `photo-${currentCount}`;
                input.parentNode.replaceChild(newInput, input);
                
                // Add new event listener
                newInput.addEventListener('change', function(event) {
                    console.log(`Événement change pour l'input ${newId}`);
                    // Call the global function if available
                    if (typeof window.afficherPhotosOptimisee === 'function') {
                        window.afficherPhotosOptimisee(event, currentCount);
                    }
                });
            } else if (input.type === "checkbox" || input.type === "radio") {
                input.checked = false;
            } else {
                input.value = '';
            }
            
            // Reset visual validation
            input.classList.remove('is-invalid');
        });
        
        // Reset photo container
        const photoContainer = newForm.querySelector('div[id^="photo-container-"]');
        if (photoContainer) {
            photoContainer.innerHTML = '';
            photoContainer.id = `photo-container-${currentCount}`;
        }
        
        // Update all IDs and for attributes
        newForm.querySelectorAll('[id], [for]').forEach(el => {
            if (el.id) {
                const baseId = el.id.replace(/-\d+$/, '');
                el.id = `${baseId}-${currentCount}`;
            }
            
            if (el.hasAttribute('for')) {
                const baseFor = el.getAttribute('for').replace(/-\d+$/, '');
                el.setAttribute('for', `${baseFor}-${currentCount}`);
            }
        });
        
        // Configure delete button
        const deleteButton = newForm.querySelector('.remove-ouvrage');
        if (deleteButton) {
            deleteButton.style.display = 'block';
            
            // Replace button to avoid duplicate events
            const newButton = document.createElement('button');
            newButton.type = 'button';
            newButton.className = deleteButton.className;
            newButton.innerHTML = deleteButton.innerHTML;
            
            newButton.addEventListener('click', function() {
                // Use the global function if available
                if (typeof window.removeOuvrage === 'function') {
                    window.removeOuvrage(this);
                }
            });
            
            deleteButton.parentNode.replaceChild(newButton, deleteButton);
        }
        
        // Add the new form to the DOM
        const container = document.getElementById('form-ouvrages');
        container.appendChild(newForm);
        
        // Update the counter display
        const counterElement = document.getElementById('nombre-ouvrages');
        if (counterElement) {
            counterElement.textContent = `Ouvrage(s) créés: ${currentCount}`;
        }
        
        // Scroll to the new form
        newForm.scrollIntoView({ behavior: 'smooth', block: 'start' });
        
        console.log(`Nouvel ouvrage créé avec ID: ${currentCount}`);
        return true;
    }
}

// Fonction pour mettre à jour les champs d'un formulaire d'ouvrage cloné
function updateFormFields(form, newId) {
    // Mettre à jour l'ID du formulaire
    form.id = `form-ouvrage-${newId}`;
    
    // Mettre à jour tous les éléments qui contiennent un index dans leur ID ou name
    form.querySelectorAll('[id], [name]').forEach(element => {
        // Mettre à jour l'ID
        if (element.id) {
            const oldId = element.id;
            const newIdStr = element.id.replace(/-\d+/, `-${newId}`);
            element.id = newIdStr;
            console.log(`Mise à jour de l'ID: ${oldId} -> ${newIdStr}`);
        }
        
        // Mettre à jour le name
        if (element.name) {
            const oldName = element.name;
            const newNameStr = element.name.replace(/-\d+/, `-${newId}`);
            element.name = newNameStr;
            console.log(`Mise à jour du name: ${oldName} -> ${newNameStr}`);
        }
    });
    
    // Mettre à jour spécifiquement l'input de fichier et son conteneur
    const fileInput = form.querySelector(`input[type="file"][id^="photo-"]`);
    const photoContainer = form.querySelector(`div[id^="photo-container-"]`);
    
    if (fileInput) {
        fileInput.id = `photo-${newId}`;
        fileInput.name = `photo-${newId}`;
        
        // Supprimer les anciens écouteurs et ajouter un nouveau
        fileInput.removeEventListener('change', window.lastPhotoChangeHandler);
        
        const newHandler = function(event) {
            console.log(`Événement change déclenché pour ${fileInput.id} avec index ${newId}`);
            afficherPhotosOptimisee(event, newId);
        };
        
        fileInput.addEventListener('change', newHandler);
        window.lastPhotoChangeHandler = newHandler;
        
        console.log(`Input de fichier mis à jour: ID = ${fileInput.id}, Name = ${fileInput.name}`);
    }
    
    if (photoContainer) {
        photoContainer.id = `photo-container-${newId}`;
        console.log(`Conteneur de photos mis à jour: ID = ${photoContainer.id}`);
    }
    
    // Mettre à jour le onclick du bouton de suppression
    const removeBtn = form.querySelector('.remove-ouvrage');
    if (removeBtn) {
        removeBtn.onclick = function() { 
            removeOuvrage(this); 
        };
    }
}

// Fonction pour supprimer un ouvrage
function removeOuvrage(button) {
    // Check if the DYM namespace exists
    if (typeof window.DYM !== 'undefined' && 
        typeof window.DYM.Ouvrages !== 'undefined' && 
        typeof window.DYM.Ouvrages.removeOuvrage === 'function') {
        // Use the function from the DYM namespace
        return window.DYM.Ouvrages.removeOuvrage(button);
    } else {
        console.warn("DYM.Ouvrages.removeOuvrage n'est pas disponible, utilisation de l'implémentation de secours");
        
        // Backup implementation if the primary one isn't available
        console.log("Fonction removeOuvrage() appelée (implémentation de secours)");
        
        // Vérifier s'il ne reste qu'un seul ouvrage
        const forms = document.querySelectorAll('.form-ouvrage');
        if (forms.length <= 1) {
            if (typeof Swal !== 'undefined') {
                Swal.fire({
                    title: 'Attention',
                    text: "Vous devez conserver au moins un ouvrage.",
                    icon: 'info',
                    confirmButtonText: 'Ok'
                });
            } else {
                alert("Vous devez conserver au moins un ouvrage.");
            }
            return;
        }
        
        // Confirmation avant suppression
        const performRemove = (button) => {
            const formToRemove = button.closest('.form-ouvrage');
            if (formToRemove) {
                formToRemove.remove();
                
                // Update the counter display
                const remainingForms = document.querySelectorAll('.form-ouvrage').length;
                const counterElement = document.getElementById('nombre-ouvrages');
                if (counterElement) {
                    counterElement.textContent = `Ouvrage(s) créés: ${remainingForms}`;
                }
                
                console.log(`Ouvrage supprimé. Il reste ${remainingForms} ouvrage(s).`);
            }
        };
        
        if (typeof Swal !== 'undefined') {
            Swal.fire({
                title: 'Êtes-vous sûr ?',
                text: "Voulez-vous vraiment supprimer cet ouvrage ?",
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#3085d6',
                cancelButtonColor: '#d33',
                confirmButtonText: 'Oui, supprimer',
                cancelButtonText: 'Annuler'
            }).then((result) => {
                if (result.isConfirmed) {
                    performRemove(button);
                }
            });
        } else if (confirm('Êtes-vous sûr de vouloir supprimer cet ouvrage ?')) {
            performRemove(button);
        }
        
        return true;
    }
}

// Fonction interne pour effectuer la suppression d'un ouvrage
function actuallyRemoveOuvrage(form) {
    const container = document.getElementById('form-ouvrages');
    if (!container) return;
    
    // Ne pas supprimer s'il ne reste qu'un seul ouvrage
    if (container.children.length <= 1) {
        if (typeof Swal !== 'undefined') {
            Swal.fire({
                title: 'Information',
                text: 'Vous devez conserver au moins un ouvrage.',
                icon: 'info'
            });
        } else {
            alert('Vous devez conserver au moins un ouvrage.');
        }
        return;
    }
    
    // Supprimer l'ouvrage
    container.removeChild(form);
    
    // Décrementer le compteur
    currentOuvrageCount--;
    
    // Mettre à jour le compteur affiché
    const counterElement = document.getElementById('nombre-ouvrages');
    if (counterElement) {
        counterElement.textContent = `Ouvrage(s) créés: ${currentOuvrageCount}`;
    }
    
    console.log(`Ouvrage supprimé, nombre restant: ${currentOuvrageCount}`);
}

// Fonction pour basculer l'affichage du champ "autres"
function toggleTextField() {
    const autresCheckbox = document.getElementById('autres');
    const autresContainer = document.getElementById('autres-container');
    
    if (autresCheckbox && autresContainer) {
        autresContainer.classList.toggle('d-none', !autresCheckbox.checked);
    }
}

// Fonction pour convertir le texte en majuscules
function convertirEnMajuscules(input) {
    input.value = input.value.toUpperCase();
}

// Fonction pour récupérer la géolocalisation
function recupererPosition() {
    if (navigator.geolocation) {
        navigator.geolocation.getCurrentPosition(
            function(position) {
                // Récupérer les coordonnées
                const latitude = position.coords.latitude;
                const longitude = position.coords.longitude;
                
                // Utiliser l'API de géocodage inverse pour obtenir l'adresse
                fetch(`https://nominatim.openstreetmap.org/reverse?format=json&lat=${latitude}&lon=${longitude}`)
                    .then(response => response.json())
                    .then(data => {
                        // Extraire les informations pertinentes de l'adresse
                        const address = data.address;
                        const parts = [];
                        
                        if (address.suburb) parts.push(address.suburb);
                        if (address.city) parts.push(address.city);
                        if (address.country) parts.push(address.country);
                        
                        const formattedAddress = parts.join(', ');
                        
                        // Mettre à jour le champ de localisation
                        const localisationField = document.getElementById('localisation-client');
                        if (localisationField) {
                            localisationField.value = formattedAddress;
                        }
                    })
                    .catch(error => {
                        console.error('Erreur lors de la récupération de l\'adresse:', error);
                        alert('Impossible de récupérer l\'adresse. Veuillez l\'entrer manuellement.');
                    });
            },
            function(error) {
                console.error('Erreur de géolocalisation:', error);
                alert('Impossible d\'obtenir votre position. Veuillez entrer la localisation manuellement.');
            }
        );
    } else {
        alert('La géolocalisation n\'est pas prise en charge par votre navigateur.');
    }
}

// Fonction pour mettre à jour les suggestions de localisation
function mettreAJourSuggestions() {
    // À implémenter si nécessaire
}

// Fonction pour mettre à jour l'aperçu du rapport
function mettreAJourApercu() {
    // Informations client
    document.getElementById('preview-nom').textContent = document.getElementById('nom-client').value;
    document.getElementById('preview-telephone').textContent = document.getElementById('telephone-client').value;
    document.getElementById('preview-email').textContent = document.getElementById('email-client').value || "Non spécifié";
    document.getElementById('preview-localisation').textContent = document.getElementById('localisation-client').value;
    document.getElementById('preview-en-chantier').textContent = document.getElementById('en-chantier').checked ? "Oui" : "Non";
    document.getElementById('preview-habitation').textContent = document.getElementById('habitation').checked ? "Oui" : "Non";
    
    // Informations "Autres"
    const autresCheckbox = document.getElementById('autres');
    const autresText = document.getElementById('autres-text');
    document.getElementById('preview-autre').textContent = (autresCheckbox && autresCheckbox.checked && autresText) ? 
        autresText.value : "Non spécifié";
    
    // Acteurs
    const previewActeursTable = document.querySelector('#preview-acteurs tbody');
    if (previewActeursTable) {
        previewActeursTable.innerHTML = '';
        
        const acteurRows = document.querySelectorAll('.acteur-row');
        acteurRows.forEach(row => {
            const nomActeurInput = row.querySelector('input[name="acteur_nom[]"]');
            if (nomActeurInput && nomActeurInput.value.trim()) {
                const newRow = document.createElement('tr');
                newRow.innerHTML = `<td>${nomActeurInput.value.trim()}</td>`;
                previewActeursTable.appendChild(newRow);
            }
        });
    }
    
    // Ouvrages
    const previewOuvragesTable = document.querySelector('#preview-ouvrages tbody');
    if (previewOuvragesTable) {
        previewOuvragesTable.innerHTML = '';
        
        const forms = document.querySelectorAll('.form-ouvrage');
        forms.forEach(form => {
            const typeOuvrage = form.querySelector(`[id^="type-ouvrage-"]`).value.trim() || "N/A";
            const designation = form.querySelector(`[id^="designation_ouvrage-"]`).value.trim() || "N/A";
            const nombre = form.querySelector(`[id^="nombre-"]`).value.trim() || "N/A";
            const longueur = form.querySelector(`[id^="longueur-"]`).value.trim() || "N/A";
            const largeur = form.querySelector(`[id^="largeur-"]`).value.trim() || "N/A";
            const hauteur = form.querySelector(`[id^="hauteur-"]`).value.trim() || "N/A";
            const observation = form.querySelector(`[id^="observation-ouvrage-"]`).value.trim() || "N/A";
            
            const newRow = document.createElement('tr');
            newRow.innerHTML = `
                <td>${typeOuvrage}</td>
                <td>${designation}</td>
                <td>${nombre}</td>
                <td>${longueur}</td>
                <td>${largeur}</td>
                <td>${hauteur}</td>
                <td>${observation}</td>
            `;
            previewOuvragesTable.appendChild(newRow);
        });
    }
    
    // Photos
    const previewPhotosContainer = document.getElementById('preview-photos');
    if (previewPhotosContainer) {
        previewPhotosContainer.innerHTML = '';
        
        const forms = document.querySelectorAll('.form-ouvrage');
        forms.forEach((form, formIndex) => {
            const typeOuvrage = form.querySelector(`[id^="type-ouvrage-"]`).value.trim() || "Ouvrage sans nom";
            const photoContainer = form.querySelector('.form-photos div[id^="photo-container-"]');
            
            if (photoContainer) {
                const photos = photoContainer.querySelectorAll('img');
                if (photos.length > 0) {
                    // Titre de la section pour cet ouvrage
                    const ouvrageTitle = document.createElement('div');
                    ouvrageTitle.className = 'col-12';
                    ouvrageTitle.innerHTML = `<h6 class="mt-3">${typeOuvrage}</h6><hr>`;
                    previewPhotosContainer.appendChild(ouvrageTitle);
                    
                    // Ajouter chaque photo
                    photos.forEach(photo => {
                        const photoCol = document.createElement('div');
                        photoCol.className = 'col-md-3 mb-3';
                        
                        const photoCard = document.createElement('div');
                        photoCard.className = 'card';
                        
                        const img = document.createElement('img');
                        img.src = photo.src;
                        img.className = 'card-img-top';
                        img.style.height = '150px';
                        img.style.objectFit = 'cover';
                        
                        photoCard.appendChild(img);
                        photoCol.appendChild(photoCard);
                        previewPhotosContainer.appendChild(photoCol);
                    });
                }
            }
        });
        
        // Si aucune photo n'a été ajoutée
        if (previewPhotosContainer.childElementCount === 0) {
            previewPhotosContainer.innerHTML = '<div class="col-12 text-center"><p class="text-muted">Aucune photo disponible</p></div>';
        }
    }
}