/**
 * Affiche la progression de la génération du PDF
 */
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

/**
 * Applique un style de texte au document PDF
 * @param {Object} doc - Document jsPDF
 * @param {Object} style - Style à appliquer
 */
function applyTextStyle(doc, style) {
    doc.setFontSize(style.size);
    doc.setTextColor(...style.color);
    doc.setFont(style.font, style.style);
}

/**
 * Détermine une clé d'identification stable pour un formulaire d'ouvrage
 * @param {HTMLFormElement} form - formulaire de l'ouvrage
 * @param {number} index - index du formulaire dans la collection
 * @returns {string} clé stable à utiliser pour le regroupement des données
 */
function resolveOuvrageKeyForForm(form, index) {
    if (!form) {
        return `index_${index + 1}`;
    }

    if (typeof getOuvrageKey === 'function') {
        return getOuvrageKey(form, index);
    }

    const hiddenInput = form.querySelector('input[name="ouvrage_id"]');
    const hiddenValue = hiddenInput ? hiddenInput.value.trim() : '';
    if (hiddenValue && hiddenValue !== '0') {
        return hiddenValue;
    }

    const datasetKey = form.dataset && form.dataset.ouvrageKey ? form.dataset.ouvrageKey.trim() : '';
    if (datasetKey) {
        return datasetKey;
    }

    return `index_${index + 1}`;
}

/**
 * Fonctions de génération et d'exportation de PDF
 * Version optimisée pour améliorer la performance et l'esthétique
 */

// Fonction principale de génération du PDF
function genererRapportPDF() {
    // Afficher un indicateur de chargement
    showLoadingIndicator("Génération du PDF en cours...");
    showPdfProgress("Initialisation du PDF...", 10);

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

    // IMPORTANT: Ne pas ajouter le texte placeholder "Code Projet: À GÉNÉRER" ici
    // Le vrai code projet sera ajouté seulement après réception du serveur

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

    // Mise en page en deux colonnes
    const col1X = 20;
    const col2X = doc.internal.pageSize.width / 2 + 10;
    const lineHeight = 10;

    // Première colonne (3 premiers éléments)
    for (let i = 0; i < 3; i++) {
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

    // Deuxième colonne (2 derniers éléments)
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

    // ---------------- SECTION ACTEURS ----------------
    showPdfProgress("Ajout des informations des acteurs...", 25);

    currentY = 130; // Position Y pour la section des acteurs

    // En-tête de section acteurs
    doc.setFillColor(...accentColor);
    doc.roundedRect(10, currentY - 10, doc.internal.pageSize.width - 20, 7, 1, 1, 'F');

    applyTextStyle(doc, { ...styles.subheader, color: [255, 255, 255] });
    doc.text("LISTE DES ACTEURS", 15, currentY - 5);
    currentY += 5;

    // Fond de la section acteurs
    doc.setFillColor(...backgroundColor);
    doc.roundedRect(10, currentY, doc.internal.pageSize.width - 20, 40, 1, 1, 'F');
    currentY += 10;

    // Utiliser la variable acteurRows déjà déclarée plus haut
    let acteurY = currentY;
    const acteurStartX = 20;
    const acteurLineHeight = 8;

    // Titre des colonnes
    applyTextStyle(doc, { ...styles.normal, style: 'bold' });
    doc.text("Nom", acteurStartX, acteurY);
    doc.text("Fonction", acteurStartX + 80, acteurY);
    doc.text("Entreprise", acteurStartX + 120, acteurY);

    acteurY += acteurLineHeight;

    // Parcourir chaque acteur et l'ajouter au PDF
    applyTextStyle(doc, styles.normal);
    acteurRows.forEach((row, index) => {
        const nomActeur = row.querySelector('input[name="acteur_nom[]"]');
        const fonctionActeur = row.querySelector('input[name="acteur_fonction[]"]');
        const entrepriseActeur = row.querySelector('input[name="acteur_entreprise[]"]');

        if (nomActeur) {
            const nom = nomActeur.value.trim();
            const fonction = fonctionActeur ? fonctionActeur.value.trim() : '';
            const entreprise = entrepriseActeur ? entrepriseActeur.value.trim() : '';

            if (nom) {
                doc.text(nom, acteurStartX, acteurY);
                doc.text(fonction || 'N/A', acteurStartX + 80, acteurY);
                doc.text(entreprise || 'N/A', acteurStartX + 120, acteurY);
                acteurY += acteurLineHeight;
            }
        }
    });

    // Ajuster la position Y pour la section suivante
    currentY = acteurY + 10;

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
            `${longueur} x ${largeur} x ${hauteur} mm`,
            observation
        ]);
    });

    // Configuration améliorée du tableau
    doc.autoTable({
        head: [['Type Ouvrage', 'Spécificité', 'Quantité', 'Dimensions (L x l x H)', 'Observation']],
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

// Traiter chaque ouvrage sur sa propre page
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

// Finaliser et enregistrer le PDF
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

    // Envoyer le PDF au serveur et proposer le téléchargement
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

// Upload du PDF au serveur et téléchargement
function uploadAndDownloadPDF(doc, styles) {
    // Afficher l'indicateur de chargement
    showPdfProgress("Préparation du PDF...", 90);

    // Récupérer le nom du client pour le nom du fichier
    const nomClient = (document.getElementById('nom-client').value || "ClientInconnu")
        .replace(/[^a-zA-Z0-9]/g, "_");

    // Premièrement, envoyons les données du client et des ouvrages au serveur
    // pour obtenir le code projet AVANT de finaliser le PDF
    const formDataInit = new FormData();

    // Ajouter les informations du client uniquement
    formDataInit.append('nom_client', document.getElementById('nom-client').value);
    formDataInit.append('telephone_client', document.getElementById('telephone-client').value);
    formDataInit.append('email_client', document.getElementById('email-client').value);
    formDataInit.append('localisation_client', document.getElementById('localisation-client').value);
    formDataInit.append('en_chantier', document.getElementById('en-chantier').checked ? 'Oui' : 'Non');
    formDataInit.append('habitation', document.getElementById('habitation').checked ? 'Oui' : 'Non');

    // Récupérer les données des acteurs pour les ajouter séparément
    const acteurRows = document.querySelectorAll('.acteur-row');
    if (acteurRows.length > 0) {
        acteurRows.forEach((row, index) => {
            const nomActeurInput = row.querySelector('input[name="acteur_nom[]"]');
            if (nomActeurInput && nomActeurInput.value.trim()) {
                formDataInit.append(`acteur_nom_${index}`, nomActeurInput.value.trim());
            }
        });
    }

    // formDataInit.append('nom_acteur', nomActeur);
    // formDataInit.append('telephone_client', document.getElementById('telephone-client').value);
    // formDataInit.append('email_client', document.getElementById('email-client').value);
    // formDataInit.append('localisation_client', document.getElementById('localisation-client').value);
    // formDataInit.append('en_chantier', document.getElementById('en-chantier').checked ? 'Oui' : 'Non');
    // formDataInit.append('habitation', document.getElementById('habitation').checked ? 'Oui' : 'Non');

    // Ajouter les informations "Autres" si cochées
    if (document.getElementById('autres').checked) {
        formDataInit.append('autre', 'Oui');
        formDataInit.append('autreDetails', document.getElementById('autres-text').value);
    } else {
        formDataInit.append('autre', 'Non');
    }

    // Ajouter les informations des ouvrages
    const forms = document.querySelectorAll('.form-ouvrage');
    forms.forEach((form, index) => {
        formDataInit.append(`type_ouvrage_${index + 1}`, form.querySelector(`[id^="type-ouvrage-"]`).value.trim());
        formDataInit.append(`designation_ouvrage_${index + 1}`, form.querySelector(`[id^="designation_ouvrage-"]`).value.trim());
        formDataInit.append(`nombre_${index + 1}`, form.querySelector(`[id^="nombre-"]`).value.trim());
        formDataInit.append(`longueur_${index + 1}`, form.querySelector(`[id^="longueur-"]`).value.trim());
        formDataInit.append(`largeur_${index + 1}`, form.querySelector(`[id^="largeur-"]`).value.trim());
        formDataInit.append(`hauteur_${index + 1}`, form.querySelector(`[id^="hauteur-"]`).value.trim());
        formDataInit.append(`observation_ouvrage_${index + 1}`, form.querySelector(`[id^="observation-ouvrage-"]`).value.trim());
    });

    // Ajouter un champ pour indiquer que c'est juste une initialisation
    formDataInit.append('init_only', 'true');

    // Première requête pour obtenir le code projet
    const xhrInit = new XMLHttpRequest();
    xhrInit.open('POST', 'save_pdf.php', true);

    xhrInit.onload = function () {
        if (xhrInit.status === 200) {
            try {
                const response = JSON.parse(xhrInit.responseText);
            
                // Afficher les messages de débogage dans la console
                if (response.debug && response.debug.length > 0) {
                    console.log("========== MESSAGES DE DÉBOGAGE DU SERVEUR (INIT) ==========");
                    response.debug.forEach((msg, index) => {
                        console.log(`[${index + 1}/${response.debug.length}] ${msg}`);
                    });
                    console.log("=========================================================");
                }

                if (response.success && response.code_projet) {
                    showPdfProgress("Ajout du code projet au PDF...", 92);

                    // Ajouter le code projet sur toutes les pages du PDF
                    for (let i = 1; i <= doc.internal.getNumberOfPages(); i++) {
                        doc.setPage(i);

                        // Appliquer le style pour le code projet
                        applyTextStyle(doc, { ...styles.normal, style: 'bold' });

                        // Positions différentes selon la page
                        if (i === 1) {
                            // Première page - ajout du code projet à droite
                            doc.text(`Code Projet: ${response.code_projet}`, doc.internal.pageSize.width - 15, 35, { align: 'right' });
                        } else {
                            // Pages suivantes - ajout du code projet à droite
                            doc.text(`Code Projet: ${response.code_projet}`, doc.internal.pageSize.width - 15, 12, { align: 'right' });
                        }
                    }

                    // Maintenant, générer le blob PDF final avec le code projet inclus
                    const pdfOutputFinal = doc.output('blob');
                    const formDataFinal = new FormData();

                    // Ajouter le PDF mis à jour
                    formDataFinal.append('pdf', pdfOutputFinal, `rapport_${nomClient}.pdf`);

                    // Indiquer que ce n'est pas une initialisation
                    formDataFinal.append('init_only', 'false');

                    // Ajouter l'ID client et le code projet pour mise à jour
                    formDataFinal.append('client_id', response.client_id);
                    formDataFinal.append('code_projet', response.code_projet);

                    // Ajouter les mêmes données client pour la cohérence
                    formDataFinal.append('nom_client', document.getElementById('nom-client').value);
                    // formDataFinal.append('nom_acteur', nomActeur);
                    formDataFinal.append('telephone_client', document.getElementById('telephone-client').value);
                    formDataFinal.append('email_client', document.getElementById('email-client').value);
                    formDataFinal.append('localisation_client', document.getElementById('localisation-client').value);
                    formDataFinal.append('en_chantier', document.getElementById('en-chantier').checked ? 'Oui' : 'Non');
                    formDataFinal.append('habitation', document.getElementById('habitation').checked ? 'Oui' : 'Non');

                    // Ajouter tous les acteurs - utiliser l'index dans le nom
                    const acteurInputs = document.querySelectorAll('input[name="acteur_nom[]"]');
                    acteurInputs.forEach((input, index) => {
                        if (input.value.trim()) {
                            formDataFinal.append(`acteur_nom[${index}]`, input.value.trim());
                        }
                    });

                    // Dans la fonction uploadAndDownloadPDF après avoir ajouté les acteurs
                    console.log("Données des acteurs envoyées :",
                        Array.from(formDataFinal.entries())
                            .filter(entry => entry[0].includes('acteur'))
                    );

                    // Ajouter à nouveau les informations des ouvrages dans la requête finale
                    forms.forEach((form, index) => {
                        formDataFinal.append(`type_ouvrage_${index + 1}`, form.querySelector(`[id^="type-ouvrage-"]`).value.trim());
                        formDataFinal.append(`designation_ouvrage_${index + 1}`, form.querySelector(`[id^="designation_ouvrage-"]`).value.trim());
                        formDataFinal.append(`nombre_${index + 1}`, form.querySelector(`[id^="nombre-"]`).value.trim());
                        formDataFinal.append(`longueur_${index + 1}`, form.querySelector(`[id^="longueur-"]`).value.trim());
                        formDataFinal.append(`largeur_${index + 1}`, form.querySelector(`[id^="largeur-"]`).value.trim());
                        formDataFinal.append(`hauteur_${index + 1}`, form.querySelector(`[id^="hauteur-"]`).value.trim());
                        formDataFinal.append(`observation_ouvrage_${index + 1}`, form.querySelector(`[id^="observation-ouvrage-"]`).value.trim());
                    });

                    // Traiter les photos
                    showPdfProgress("Traitement des photos...", 94);
                    forms.forEach((form, index) => {
                        const photoContainer = form.querySelector(`.form-photos div[id^="photo-container-"]`);
                        if (photoContainer) {
                            const photos = photoContainer.querySelectorAll('img');

                            // Traiter chaque photo
                            const ouvrageKey = resolveOuvrageKeyForForm(form, index);
                            Array.from(photos).forEach(photo => {
                                formDataFinal.append(`photos[${ouvrageKey}][]`, photo.src);
                            });
                        }
                    });

                    // Deuxième requête pour envoyer le PDF final
                    const xhrFinal = new XMLHttpRequest();
                    xhrFinal.open('POST', 'save_pdf.php', true);

                    // Gérer la progression de l'upload
                    xhrFinal.upload.onprogress = function (e) {
                        if (e.lengthComputable) {
                            const percentComplete = Math.round((e.loaded / e.total) * 100);
                            showPdfProgress(`Envoi du PDF: ${percentComplete}%`, 95 + (percentComplete / 20)); // De 95% à 100%
                        }
                    };

                    xhrFinal.onload = function () {
                        hideLoadingIndicator();

                        if (xhrFinal.status === 200) {
                            try {
                                const responseFinal = JSON.parse(xhrFinal.responseText);

                                // Afficher les messages de débogage dans la console
                                if (responseFinal.debug && responseFinal.debug.length > 0) {
                                    console.log("========== MESSAGES DE DÉBOGAGE DU SERVEUR ==========");
                                    responseFinal.debug.forEach((msg, index) => {
                                        console.log(`[${index + 1}/${responseFinal.debug.length}] ${msg}`);
                                    });
                                    console.log("====================================================");
                                }

                                if (responseFinal.success) {
                                    // Notification de succès
                                    showSuccessMessage("Rapport créé avec succès",
                                        `Le rapport a été généré et enregistré avec le code projet: ${response.code_projet}`,
                                        responseFinal.pdf_file_path);

                                    // Télécharger le PDF
                                    doc.save(`rapport_${nomClient}.pdf`);
                                } else {
                                    showErrorMessage("Erreur d'enregistrement", responseFinal.message || "Une erreur est survenue lors de la sauvegarde du PDF");
                                }
                            } catch (e) {
                                showErrorMessage("Erreur de traitement", "Impossible de traiter la réponse du serveur: " + e.message);
                                console.error("Erreur de parsing JSON:", e, "Réponse reçue:", xhrFinal.responseText);
                            }
                        } else {
                            showErrorMessage("Erreur de communication", `Erreur du serveur: ${xhrFinal.status}`);
                        }
                    };

                    xhrFinal.onerror = function () {
                        hideLoadingIndicator();
                        showErrorMessage("Erreur de connexion", "Impossible de communiquer avec le serveur");
                    };

                    // Débogage des données envoyées
                    console.log("DONNÉES ENVOYÉES :", {
                        client_id: response.client_id,
                        code_projet: response.code_projet,
                        form_count: forms.length,
                        acteurs_count: acteurRows.length
                    });

                    // Pour voir toutes les données des acteurs
                    acteurRows.forEach((row, index) => {
                        console.log(`Acteur ${index + 1}:`, {
                            nom: row.querySelector('input[name="acteur_nom[]"]').value.trim(),
                            email: row.querySelector('input[name="acteur_email[]"]') ? row.querySelector('input[name="acteur_email[]"]').value.trim() : '',
                            telephone: row.querySelector('input[name="acteur_telephone[]"]') ? row.querySelector('input[name="acteur_telephone[]"]').value.trim() : '',
                            fonction: row.querySelector('input[name="acteur_fonction[]"]') ? row.querySelector('input[name="acteur_fonction[]"]').value.trim() : '',
                            entreprise: row.querySelector('input[name="acteur_entreprise[]"]') ? row.querySelector('input[name="acteur_entreprise[]"]').value.trim() : ''
                        });
                    });

                    // Pour voir toutes les données des ouvrages
                    forms.forEach((form, index) => {
                        console.log(`Ouvrage ${index + 1}:`, {
                            type: form.querySelector(`[id^="type-ouvrage-"]`).value.trim(),
                            designation: form.querySelector(`[id^="designation_ouvrage-"]`).value.trim(),
                            nombre: form.querySelector(`[id^="nombre-"]`).value.trim()
                        });
                    });

                    xhrFinal.send(formDataFinal);
                } else {
                    hideLoadingIndicator();
                    showErrorMessage("Erreur d'initialisation", response.message || "Impossible d'obtenir le code projet");
                }
            } catch (e) {
                hideLoadingIndicator();
                showErrorMessage("Erreur de traitement", "Impossible de traiter la réponse du serveur: " + e.message);
                console.error("Erreur de parsing JSON:", e, "Réponse reçue:", xhrInit.responseText);
            }
        } else {
            hideLoadingIndicator();
            showErrorMessage("Erreur de communication", `Erreur du serveur: ${xhrInit.status}`);
        }
    };

    xhrInit.onerror = function () {
        hideLoadingIndicator();
        showErrorMessage("Erreur de connexion", "Impossible de communiquer avec le serveur");
    };

    xhrInit.send(formDataInit);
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
                        ${pdfPath ? `<a href="${pdfPath}" class="btn btn-primary" download>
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