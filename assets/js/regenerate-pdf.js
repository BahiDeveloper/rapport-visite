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
    name = name.replace(/[\[\]]/g, '\\$&');
    const regex = new RegExp('[?&]' + name + '(=([^&#]*)|&|#|$)'),
        results = regex.exec(url);
    if (!results) return null;
    if (!results[2]) return '';
    return decodeURIComponent(results[2].replace(/\+/g, ' '));
}

// Initialiser l'écouteur d'événement lorsque le DOM est chargé
document.addEventListener('DOMContentLoaded', function () {
    const modernBtn = document.querySelector('[data-action="generate-pdf"]');
    if (modernBtn) {
        // La nouvelle implémentation gère l'appel via le module central.
        return;
    }

    // Compatibilité avec l'ancienne implémentation basée sur onclick
    const legacyBtn = document.querySelector('button[onclick*="genererRapportPDF"]');
    if (legacyBtn) {
        const rapportId = getParameterByName('id');
        if (rapportId) {
            legacyBtn.setAttribute('onclick', `regenererPDF(${rapportId})`);
            console.log('Fonction de régénération PDF initialisée avec succès (mode legacy)');
        } else {
            console.error('ID de rapport non trouvé dans l\'URL');
        }
    }
});

// Fonctions utilitaires pour SweetAlert
function showWarning(title, message) {
    return Swal.fire({
        title: title,
        text: message,
        icon: 'warning',
        confirmButtonText: 'OK',
        confirmButtonColor: '#f0ad4e'
    });
}

function showError(title, message) {
    return Swal.fire({
        title: title,
        text: message,
        icon: 'error',
        confirmButtonText: 'OK',
        confirmButtonColor: '#d33'
    });
}

function showConfirmation(title, message, confirmText = 'Oui', cancelText = 'Annuler') {
    return Swal.fire({
        title: title,
        text: message,
        icon: 'question',
        showCancelButton: true,
        confirmButtonColor: '#3085d6',
        cancelButtonColor: '#d33',
        confirmButtonText: confirmText,
        cancelButtonText: cancelText
    });
}

function showSuccess(title, message) {
    return Swal.fire({
        title: title,
        text: message,
        icon: 'success',
        confirmButtonText: 'OK',
        confirmButtonColor: '#28a745'
    });
}