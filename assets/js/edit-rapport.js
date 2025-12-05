(function (window, document) {
    'use strict';

    const global = window;
    const apiGetUrl = (global.ApiUtils && typeof global.ApiUtils.getApiUrl === 'function')
        ? global.ApiUtils.getApiUrl
        : (path) => path;

    function getRapportModule() {
        return global.DYM && global.DYM.RapportForm ? global.DYM.RapportForm : null;
    }

    async function parseJsonResponse(response, { context = 'la requête' } = {}) {
        const contentType = (response.headers.get('content-type') || '').toLowerCase();
        const rawText = await response.text();
        const details = {
            status: response.status,
            redirected: response.redirected,
            responseUrl: response.url,
            responseBody: rawText
        };

        if (!contentType.includes('application/json')) {
            if (rawText.trim() === '') {
                return {};
            }

            const error = new Error(`Réponse inattendue lors de ${context} : format non JSON.`);
            throw Object.assign(error, details);
        }

        if (rawText.trim() === '') {
            return {};
        }

        try {
            return JSON.parse(rawText);
        } catch (parseError) {
            const error = new Error(`Impossible d'analyser la réponse JSON lors de ${context}.`);
            error.cause = parseError;
            throw Object.assign(error, details);
        }
    }

    function buildErrorMessage(error, baseMessage) {
        if (!error) {
            return baseMessage;
        }

        if (error.status === 401) {
            return 'Votre session a expiré. Veuillez vous reconnecter pour continuer.';
        }

        if (error.redirected) {
            return 'La requête a été redirigée vers une autre page. Veuillez actualiser ou vous reconnecter.';
        }

        if (error.responseBody && /<!DOCTYPE/i.test(error.responseBody)) {
            return `${baseMessage} Le serveur a renvoyé une page HTML inattendue.`;
        }

        if (error.message) {
            return `${baseMessage} ${error.message}`;
        }

        return baseMessage;
    }

    function sauvegarderModifications() {
        const module = getRapportModule();
        if (!module) {
            console.error('Module RapportForm indisponible.');
            return;
        }

        const clientData = module.collectClientData();
        const ouvragesData = module.collectOuvragesData();
        const rapportId = module.getParameterByName ? module.getParameterByName('id') : null;

        if (!rapportId) {
            if (global.Swal) {
                global.Swal.fire({
                    title: 'Erreur',
                    text: 'ID de rapport non trouvé',
                    icon: 'error',
                    confirmButtonText: 'OK'
                });
            }
            return;
        }

        if (global.Swal) {
            global.Swal.fire({
                title: 'Sauvegarde en cours...',
                html: 'Veuillez patienter pendant que nous sauvegardons vos modifications.',
                allowOutsideClick: false,
                didOpen: () => {
                    global.Swal.showLoading();
                }
            });
        }

        const tailleProjet = document.querySelector('input[name="taille_projet"]:checked');
        const payload = {
            client: clientData,
            ouvrages: ouvragesData,
            taille_projet: tailleProjet ? tailleProjet.value : 'M'
        };

        fetch(apiGetUrl(`rapportController.php?id=${rapportId}`), {
            method: 'PUT',
            headers: {
                'Content-Type': 'application/json'
            },
            body: JSON.stringify(payload)
        })
            .then(response => {
                const status = response.status;
                const ok = response.ok;

                return parseJsonResponse(response, { context: 'la sauvegarde' })
                    .then(data => {
                        if (!ok) {
                            const error = new Error(data.error || data.message || `Erreur HTTP: ${status}`);
                            error.status = status;
                            error.payload = data;
                            throw error;
                        }

                        return data;
                    });
            })
            .then(data => {
                if (data.success) {
                    if (module.applyPersistedData) {
                        module.applyPersistedData(data.data || {}, { overwriteFields: true });
                    }

                    if (global.Swal) {
                        global.Swal.fire({
                            title: 'Sauvegardé !',
                            text: 'Les modifications ont été enregistrées avec succès.',
                            icon: 'success',
                            confirmButtonText: 'OK'
                        });
                    }
                } else if (global.Swal) {
                    global.Swal.fire({
                        title: 'Erreur !',
                        html: `Une erreur est survenue lors de la sauvegarde:<br>${data.message || data.error || 'Erreur inconnue'}`,
                        icon: 'error',
                        confirmButtonText: 'OK'
                    });
                    console.error('Erreur de sauvegarde:', data);
                }
            })
            .catch(error => {
                console.error('Erreur lors de la sauvegarde du rapport:', error);
                if (error && error.responseBody) {
                    console.debug('Réponse du serveur:', error.responseBody);
                }
                if (global.Swal) {
                    global.Swal.fire({
                        title: 'Erreur !',
                        text: buildErrorMessage(error, 'Une erreur est survenue lors de la sauvegarde.'),
                        icon: 'error',
                        confirmButtonText: 'OK'
                    });
                }
            });
    }

    document.addEventListener('DOMContentLoaded', function () {
        const module = getRapportModule();
        if (module) {
            module.init({ mode: 'edit' });
        }

        const saveButton = document.getElementById('save-changes-btn');
        if (saveButton) {
            saveButton.addEventListener('click', sauvegarderModifications);
        }

        const rapportField = document.querySelector('input[name="rapport_id"]');
        const fallbackId = module && module.getParameterByName ? module.getParameterByName('id') : null;
        const rapportId = rapportField ? parseInt(rapportField.value, 10) : (fallbackId ? parseInt(fallbackId, 10) : null);
        if (rapportId && module && module.populateFromData) {
            fetch(apiGetUrl(`rapportController.php?id=${rapportId}`))
                .then(response => {
                    const status = response.status;
                    const ok = response.ok;

                    return parseJsonResponse(response, { context: 'le chargement du rapport' })
                        .then(data => {
                            if (!ok) {
                                const error = new Error(data.error || data.message || `Erreur HTTP: ${status}`);
                                error.status = status;
                                error.payload = data;
                                throw error;
                            }

                            return data;
                        });
                })
                .then(data => {
                    if (data.success) {
                        module.populateFromData(data.data);
                    } else {
                        throw new Error(data.error || data.message || 'Impossible de charger le rapport');
                    }
                })
                .catch(error => {
                    console.error('Erreur lors du chargement du rapport:', error);
                    if (error && error.responseBody) {
                        console.debug('Réponse du serveur:', error.responseBody);
                    }
                    if (global.Swal) {
                        global.Swal.fire({
                            title: 'Erreur',
                            text: buildErrorMessage(error, 'Impossible de charger le rapport.'),
                            icon: 'error'
                        });
                    }
                });
        }
       void rapportId; // la variable est utilisée pour les appels existants
    });
})(window, document);