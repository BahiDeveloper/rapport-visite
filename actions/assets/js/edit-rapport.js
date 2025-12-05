/**
 * Script pour sauvegarder les modifications dans edit_rapport.php
 * Version améliorée avec gestion des erreurs et validation des données
 */

// Fonction pour sauvegarder les modifications
function sauvegarderModifications() {
    // Collecter toutes les données des formulaires
    const clientData = collectClientData();
    const ouvragesData = collectOuvragesData();

    // Récupérer l'ID du rapport
    const rapportId = getParameterByName('id');

    if (!rapportId) {
        Swal.fire({
            title: 'Erreur',
            text: 'ID de rapport non trouvé',
            icon: 'error',
            confirmButtonText: 'OK'
        });
        return;
    }

    // Afficher un indicateur de chargement
    Swal.fire({
        title: 'Sauvegarde en cours...',
        html: 'Veuillez patienter pendant que nous sauvegardons vos modifications.',
        allowOutsideClick: false,
        didOpen: () => {
            Swal.showLoading();
        }
    });

    console.log('Données envoyées:', {
        rapport_id: rapportId,
        client: clientData,
        ouvrages: ouvragesData
    });

    // Envoyer les données au serveur
    fetch('actions/update_rapport.php', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json',
        },
        body: JSON.stringify({
            rapport_id: rapportId,
            client: clientData,
            ouvrages: ouvragesData
        })
    })
    .then(response => {
        if (!response.ok) {
            throw new Error(`Erreur HTTP: ${response.status}`);
        }
        return response.text();
    })
    .then(text => {
        try {
            // Essayer de parser le JSON
            const data = JSON.parse(text);
            
            if (data.success) {
                // Notification de succès
                Swal.fire({
                    title: 'Sauvegardé !',
                    text: 'Les modifications ont été enregistrées avec succès.',
                    icon: 'success',
                    confirmButtonText: 'OK'
                }).then(() => {
                    // Recharger la page pour refléter les changements
                    window.location.reload();
                });
            } else {
                // Afficher l'erreur
                Swal.fire({
                    title: 'Erreur !',
                    html: `Une erreur est survenue lors de la sauvegarde:<br>${data.message || 'Erreur inconnue'}`,
                    icon: 'error',
                    confirmButtonText: 'OK'
                });
                console.error('Erreur de sauvegarde:', data);
            }
        } catch (e) {
            console.error('Erreur de parsing JSON:', e, 'Réponse brute:', text);
            
            // Afficher une erreur plus détaillée pour aider au débogage
            Swal.fire({
                title: 'Erreur !',
                html: `Une erreur est survenue lors du traitement de la réponse.<br>
                      <small class="text-muted">Détails techniques: ${e.message}</small>`,
                icon: 'error',
                confirmButtonText: 'OK'
            });
        }
    })
    .catch(error => {
        console.error('Erreur:', error);
        Swal.fire({
            title: 'Erreur !',
            text: 'Une erreur est survenue lors de la sauvegarde : ' + error.message,
            icon: 'error',
            confirmButtonText: 'OK'
        });
    });
}

// Collecter les données du client
function collectClientData() {
    const clientIdInput = document.querySelector('input[name="client_id"]');
    
    if (!clientIdInput) {
        console.error("Élément d'ID client introuvable");
    }
    
    return {
        id: clientIdInput ? clientIdInput.value : '',
        nom_acteur: document.getElementById('nom-acteur')?.value || '',
        nom_client: document.getElementById('nom-client')?.value || '',
        telephone: document.getElementById('telephone-client')?.value || '',
        email: document.getElementById('email-client')?.value || '',
        localisation: document.getElementById('localisation-client')?.value || '',
        en_chantier: document.getElementById('en-chantier')?.checked ? 1 : 0,
        habitation: document.getElementById('habitation')?.checked ? 1 : 0,
        autre: document.getElementById('autres')?.checked ? 1 : 0,
        autreDetails: document.getElementById('autres-text')?.value || ''
    };
}

// Collecter les données des ouvrages avec validation
function collectOuvragesData() {
    const ouvrages = [];
    document.querySelectorAll('.form-ouvrage').forEach((form, index) => {
        // Récupérer l'ID de l'ouvrage s'il existe
        const ouvrageIdInput = form.querySelector('input[name="ouvrage_id"]');
        // Utiliser 0 comme valeur par défaut si l'élément n'existe pas
        const ouvrageId = ouvrageIdInput ? parseInt(ouvrageIdInput.value, 10) || 0 : 0;
        
        const typeOuvrageElement = form.querySelector(`[id^="type-ouvrage-"]`);
        const designationOuvrageElement = form.querySelector(`[id^="designation_ouvrage-"]`);
        const nombreElement = form.querySelector(`[id^="nombre-"]`);
        const longueurElement = form.querySelector(`[id^="longueur-"]`);
        const largeurElement = form.querySelector(`[id^="largeur-"]`);
        const hauteurElement = form.querySelector(`[id^="hauteur-"]`);
        const observationElement = form.querySelector(`[id^="observation-ouvrage-"]`);
        
        if (!typeOuvrageElement || !designationOuvrageElement) {
            console.error(`Ouvrage #${index + 1}: Éléments de base manquants`);
            return; // Passer à l'ouvrage suivant
        }

        // Créer l'objet ouvrage avec des valeurs par défaut sécurisées
        const ouvrage = {
            id: ouvrageId,
            type_ouvrage: typeOuvrageElement.value.trim() || '',
            designation_ouvrage: designationOuvrageElement.value.trim() || '',
            nombre: nombreElement ? (nombreElement.value.trim() || '0') : '0',
            longueur: longueurElement ? (longueurElement.value.trim() || '0') : '0',
            largeur: largeurElement ? (largeurElement.value.trim() || '0') : '0',
            hauteur: hauteurElement ? (hauteurElement.value.trim() || '0') : '0',
            observation: observationElement ? (observationElement.value.trim() || '') : ''
        };
        
        // Debug: journaliser les valeurs
        console.log(`Ouvrage #${index + 1}:`, ouvrage);
        
        ouvrages.push(ouvrage);
    });

    return ouvrages;
}

// Récupérer un paramètre de l'URL
function getParameterByName(name, url = window.location.href) {
    name = name.replace(/[\[\]]/g, '\\$&');
    const regex = new RegExp('[?&]' + name + '(=([^&#]*)|&|#|$)'),
        results = regex.exec(url);
    if (!results) return null;
    if (!results[2]) return '';
    return decodeURIComponent(results[2].replace(/\+/g, ' '));
}

// Initialisation quand le DOM est chargé
document.addEventListener('DOMContentLoaded', function() {
    // Remplacer l'événement onclick du bouton de sauvegarde
    const saveButton = document.getElementById('save-changes-btn');
    if (saveButton) {
        console.log('Bouton de sauvegarde initialisé');
        saveButton.onclick = sauvegarderModifications;
    } else {
        console.warn('Bouton de sauvegarde non trouvé');
    }
});