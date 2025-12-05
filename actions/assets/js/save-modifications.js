/**
 * Script pour sauvegarder les modifications dans edit_rapport.php
 * Version améliorée avec gestion des erreurs
 */

// Fonction pour sauvegarder les modifications
function sauvegarderModifications() {
    // Collecter toutes les données des formulaires
    const clientData = collectClientData();
    const ouvragesData = collectOuvragesData();

    // Récupérer l'ID du rapport
    const rapportId = getParameterByName('id');

    if (!rapportId) {
        showError('Erreur', 'ID de rapport non trouvé');
        return;
    }

    // Afficher un indicateur de chargement
    showLoading('Sauvegarde en cours...', 'Veuillez patienter pendant que nous sauvegardons vos modifications.');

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
            // Vérifier si la réponse est OK
            if (!response.ok) {
                throw new Error(`Erreur HTTP: ${response.status}`);
            }
            return response.text();
        })
        .then(text => {
            // Fermer l'indicateur de chargement
            closeAlert();

            try {
                // Essayer de parser le JSON
                const data = JSON.parse(text);

                if (data.success) {
                    showSuccess(
                        'Sauvegardé !',
                        'Les modifications ont été enregistrées avec succès.'
                    ).then(() => {
                        // Recharger la page pour refléter les changements
                        window.location.reload();
                    });
                } else {
                    showError(
                        'Erreur !',
                        'Une erreur est survenue lors de la sauvegarde : ' + (data.message || 'Erreur inconnue')
                    );
                }
            } catch (e) {
                console.error('Erreur de parsing JSON:', e, 'Réponse brute:', text);

                // Afficher une erreur avec les détails techniques
                showError(
                    'Erreur !',
                    `Une erreur est survenue lors du traitement de la réponse du serveur. Vérifiez la console pour plus de détails.`
                );
            }
        })
        .catch(error => {
            // Fermer l'indicateur de chargement
            closeAlert();

            console.error('Erreur:', error);
            showError(
                'Erreur de communication',
                `Une erreur est survenue lors de la communication avec le serveur: ${error.message}`
            );
        });
}

// Collecter les données du client
function collectClientData() {
    return {
        id: document.querySelector('input[name="client_id"]')?.value || '',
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

// Collecter les données des ouvrages
function collectOuvragesData() {
    const ouvrages = [];
    document.querySelectorAll('.form-ouvrage').forEach((form, index) => {
        // Récupérer l'ID de l'ouvrage s'il existe
        const ouvrageIdInput = form.querySelector('input[name="ouvrage_id"]');
        const ouvrageId = ouvrageIdInput ? ouvrageIdInput.value : 0;

        const ouvrage = {
            id: ouvrageId,
            type_ouvrage: form.querySelector(`[id^="type-ouvrage-"]`)?.value || '',
            designation_ouvrage: form.querySelector(`[id^="designation_ouvrage-"]`)?.value || '',
            nombre: form.querySelector(`[id^="nombre-"]`)?.value || '0',
            longueur: form.querySelector(`[id^="longueur-"]`)?.value || '0',
            largeur: form.querySelector(`[id^="largeur-"]`)?.value || '0',
            hauteur: form.querySelector(`[id^="hauteur-"]`)?.value || '0',
            observation: form.querySelector(`[id^="observation-ouvrage-"]`)?.value || ''
        };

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

// Fonctions SweetAlert simplifiées
function showLoading(title = 'Chargement...', message = 'Veuillez patienter...') {
    return Swal.fire({
        title: title,
        html: message,
        allowOutsideClick: false,
        didOpen: () => {
            Swal.showLoading();
        }
    });
}

function closeAlert() {
    Swal.close();
}

function showSuccess(title, message) {
    return Swal.fire({
        title: title,
        text: message,
        icon: 'success',
        confirmButtonText: 'OK'
    });
}

function showError(title, message) {
    return Swal.fire({
        title: title,
        text: message,
        icon: 'error',
        confirmButtonText: 'OK'
    });
}

// Initialisation au chargement de la page
document.addEventListener('DOMContentLoaded', function () {
    // Attacher la fonction de sauvegarde au bouton
    const saveButton = document.getElementById('save-changes-btn');
    if (saveButton) {
        saveButton.setAttribute('onclick', 'sauvegarderModifications()');
    }
});