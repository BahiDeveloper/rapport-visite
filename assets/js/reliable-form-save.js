/**
 * reliable-form-save.js - Système de sauvegarde fiable pour formulaires
 * 
 * Conçu pour fonctionner même avec des connexions internet instables
 * et éviter les conflits entre différents rapports
 */

document.addEventListener('DOMContentLoaded', function () {
    // Générer un identifiant unique pour chaque session de rapport
    let currentSessionId = sessionStorage.getItem('current_rapport_session');
    if (!currentSessionId) {
        currentSessionId = 'rapport_' + Date.now() + '_' + Math.random().toString(36).substr(2, 9);
        sessionStorage.setItem('current_rapport_session', currentSessionId);
    }
    const storageKey = `form_data_${currentSessionId}`;
    // Créer un bouton de récupération de données visible en cas de rechargement
    const recoveryBanner = document.createElement('div');
    recoveryBanner.className = 'alert alert-warning alert-dismissible fade';
    recoveryBanner.innerHTML = `
        <strong><i class="fas fa-exclamation-triangle"></i> Données non sauvegardées détectées</strong> 
        <p>Voulez-vous récupérer vos données du formulaire précédent?</p>
        <button id="recover-data-btn" class="btn btn-success me-2">
            <i class="fas fa-undo"></i> Récupérer mes données
        </button>
        <button id="discard-data-btn" class="btn btn-outline-danger">
            <i class="fas fa-trash"></i> Ignorer
        </button>
        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
    `;

    // Vérifier s'il y a des données à récupérer
    const rawSavedData = localStorage.getItem(storageKey);
    let savedSnapshotHasData = false;

    if (rawSavedData) {
        try {
            const parsedSnapshot = JSON.parse(rawSavedData);
            savedSnapshotHasData = hasMeaningfulData(parsedSnapshot);
        } catch (error) {
            console.error('Données de formulaire sauvegardées invalides détectées et ignorées :', error);
        }
    }

    if (savedSnapshotHasData) {
        document.querySelector('.container').prepend(recoveryBanner);
        recoveryBanner.classList.add('show');

        // Bouton pour récupérer les données
        document.getElementById('recover-data-btn').addEventListener('click', function () {
            restoreFormData();
            recoveryBanner.classList.remove('show');
        });

        // Bouton pour ignorer les données
        document.getElementById('discard-data-btn').addEventListener('click', function () {
            if (confirm('Êtes-vous sûr de vouloir ignorer les données non sauvegardées?')) {
                localStorage.removeItem(storageKey);
                recoveryBanner.classList.remove('show');
            }
        });
    } else if (rawSavedData) {
        localStorage.removeItem(storageKey);
    }

    const offlineStore = window.OfflinePhotoStore;
    const photoStoreEnabled = !!(offlineStore && typeof offlineStore.isSupported === 'function' && offlineStore.isSupported());
    const STORAGE_THRESHOLD_BYTES = 4 * 1024 * 1024; // 4 Mo, marge de sécurité
    let photoWarningShown = false;
    let photoRestoreWarningShown = false;

    function isValueMeaningful(value) {
        if (value === null || value === undefined) {
            return false;
        }

        if (typeof value === 'string') {
            return value.trim() !== '';
        }

        if (typeof value === 'boolean') {
            return value === true;
        }

        if (typeof value === 'number') {
            return !isNaN(value);
        }

        if (Array.isArray(value)) {
            return value.some(item => isValueMeaningful(item));
        }

        if (typeof value === 'object') {
            return Object.values(value).some(innerValue => isValueMeaningful(innerValue));
        }

        return false;
    }

    function hasMeaningfulData(snapshot) {
        if (!snapshot || typeof snapshot !== 'object') {
            return false;
        }

        const clientHasData = snapshot.client && typeof snapshot.client === 'object' &&
            Object.values(snapshot.client).some(value => isValueMeaningful(value));

        const acteursHaveData = Array.isArray(snapshot.acteurs) &&
            snapshot.acteurs.some(acteur => acteur && typeof acteur === 'object' &&
                Object.values(acteur).some(value => isValueMeaningful(value)));

        const ouvragesHaveData = Array.isArray(snapshot.ouvrages) &&
            snapshot.ouvrages.some(ouvrage => {
                if (!ouvrage || typeof ouvrage !== 'object') {
                    return false;
                }

                const champsHasData = ouvrage.champs && typeof ouvrage.champs === 'object' &&
                    Object.values(ouvrage.champs).some(value => isValueMeaningful(value));

                const photosPresent = Array.isArray(ouvrage.photos) && ouvrage.photos.length > 0;
                const ouvragePhotosOmitted = Boolean(ouvrage.photosOmitted);

                return champsHasData || photosPresent || ouvragePhotosOmitted;
            });

        return clientHasData || acteursHaveData || ouvragesHaveData || Boolean(snapshot.photosOmitted);
    }

    if (!photoStoreEnabled) {
        console.warn('Stockage hors-ligne des photos indisponible : les images seront sauvegardées uniquement si la place le permet.');
    }

    // Configurer la sauvegarde automatique
    setupAutoSave();

    // Bouton explicite pour forcer la sauvegarde (optionnel)
    const actionButtons = document.querySelectorAll('button[data-action="next-step"]');
    actionButtons.forEach(button => {
        button.addEventListener('click', function () {
            saveFormData(true); // true = afficher confirmation
        });
    });

    // Fonction principale pour sauvegarder les données du formulaire
    function saveFormData(showConfirmation = false) {
        try {
            // Récupérer les données du formulaire
            const ouvragesData = getOuvragesData();
            const formData = {
                timestamp: new Date().toISOString(),
                step: getCurrentStep(),
                client: getClientData(),
                acteurs: getActeursData(),
                ouvrages: ouvragesData.ouvrages
            };

            if (!hasMeaningfulData(formData)) {
                localStorage.removeItem(storageKey);

                if (photoStoreEnabled && offlineStore && typeof offlineStore.pruneSession === 'function') {
                    offlineStore.pruneSession(currentSessionId, []).catch(error => {
                        console.error('Erreur lors du nettoyage du stockage photo :', error);
                    });
                }

                return false;
            }

            const snapshot = prepareStoragePayload(formData);

            // Sauvegarder dans localStorage avec l'ID de session unique
            localStorage.setItem(storageKey, snapshot.payload);

            if (snapshot.photosOmitted && !photoWarningShown) {
                showToast('Sauvegarde partielle : les photos devront être réimportées en cas de rechargement.', 'warning');
                photoWarningShown = true;
            } else if (!photoStoreEnabled && !photoWarningShown && ouvragesData.inlineFallbackUsed) {
                showToast('Les photos ne peuvent pas être mémorisées durablement sur ce navigateur. Pensez à finaliser rapidement le rapport.', 'warning');
                photoWarningShown = true;
            }

            if (photoStoreEnabled) {
                const keysToKeep = snapshot.photosOmitted ? [] : ouvragesData.photoKeys;
                offlineStore.pruneSession(currentSessionId, keysToKeep).catch(error => {
                    console.error('Erreur lors du nettoyage du stockage photo :', error);
                });
            }

            // Log de débogage
            console.log('Données sauvegardées :', formData);

            // Afficher une confirmation si demandé
            if (showConfirmation) {
                showSaveConfirmation();
            }

            return true;
        } catch (error) {
            console.error('Erreur de sauvegarde :', error);
            return false;
        }
    }

    function prepareStoragePayload(formData) {
        let payloadObject = formData;
        let photosOmitted = false;

        const estimateSize = value => {
            if (typeof Blob === 'function') {
                try {
                    return new Blob([value]).size;
                } catch (error) {
                    console.warn('Impossible d\'estimer la taille via Blob, utilisation d\'une estimation approximative.', error);
                }
            }
            return value ? value.length : 0;
        };

        let payloadJson = JSON.stringify(payloadObject);
        let payloadSize = estimateSize(payloadJson);

        if (payloadSize > STORAGE_THRESHOLD_BYTES && Array.isArray(formData.ouvrages)) {
            const trimmedData = JSON.parse(JSON.stringify(formData));
            trimmedData.ouvrages = trimmedData.ouvrages.map(ouvrage => {
                if (Array.isArray(ouvrage.photos) && ouvrage.photos.length > 0) {
                    ouvrage.photos = [];
                    ouvrage.photosOmitted = true;
                }
                return ouvrage;
            });
            trimmedData.photosOmitted = true;
            payloadObject = trimmedData;
            payloadJson = JSON.stringify(payloadObject);
            photosOmitted = true;
            payloadSize = estimateSize(payloadJson);
        }

        if (payloadSize > STORAGE_THRESHOLD_BYTES) {
            console.warn('Le contenu du formulaire reste volumineux malgré la suppression des photos.');
        }

        return {
            payload: payloadJson,
            photosOmitted
        };
    }


    // Récupérer les données du client
    function getClientData() {
        const clientData = {};
        const clientForm = document.getElementById('form-client');

        if (clientForm) {
            // Récupérer tous les champs du formulaire client
            clientForm.querySelectorAll('input, textarea, select').forEach(input => {
                if (input.id) {
                    if (input.type === 'checkbox' || input.type === 'radio') {
                        clientData[input.id] = input.checked;
                    } else if (input.type !== 'file') {
                        clientData[input.id] = input.value;
                    }
                }
            });
        }

        return clientData;
    }

    // Récupérer la liste des acteurs
    function getActeursData() {
        const acteurs = [];
        const acteursContainer = document.getElementById('acteurs-container');

        if (acteursContainer) {
            const acteurRows = acteursContainer.querySelectorAll('.acteur-row');
            acteurRows.forEach(row => {
                const acteurInput = row.querySelector('input[name="acteur_nom[]"]');
                if (acteurInput && acteurInput.value.trim() !== '') {
                    acteurs.push({
                        nom: acteurInput.value
                    });
                }
            });
        }

        return acteurs;
    }

    // Récupérer la liste des ouvrages
    function getOuvragesData() {
        const ouvrages = [];
        const usedPhotoKeys = new Set();
        let inlineFallbackUsed = false;
        const ouvragesContainer = document.getElementById('form-ouvrages');

        if (ouvragesContainer) {
            const ouvrageForms = ouvragesContainer.querySelectorAll('.form-ouvrage');
            ouvrageForms.forEach((form, index) => {
                const ouvrage = {
                    id: index + 1,
                    champs: {},
                    photos: []
                };

                form.querySelectorAll('input:not([type="file"]), textarea').forEach(input => {
                    if (input.id) {
                        ouvrage.champs[input.id] = input.value;
                    }
                });

                const photoContainer = form.querySelector(`div[id^="photo-container-"]`);
                if (photoContainer) {
                    const images = photoContainer.querySelectorAll('img');
                    images.forEach((img, photoIndex) => {
                        const photoName = img.dataset.photoName || img.getAttribute('data-filename') || img.alt || `photo-${photoIndex + 1}`;

                        if (photoStoreEnabled && offlineStore && typeof offlineStore.generateKey === 'function') {
                            let photoKey = img.dataset.photoKey;

                            if (photoKey) {
                                usedPhotoKeys.add(photoKey);
                                ouvrage.photos.push({ key: photoKey, name: photoName });
                            } else if (img.src && img.src.startsWith('data:image')) {
                                photoKey = offlineStore.generateKey(currentSessionId, ouvrage.id);
                                img.dataset.photoKey = photoKey;
                                img.dataset.photoName = photoName;
                                usedPhotoKeys.add(photoKey);
                                ouvrage.photos.push({ key: photoKey, name: photoName });
                                offlineStore.savePhoto(photoKey, currentSessionId, ouvrage.id, img.src, { name: photoName }).catch(error => {
                                    console.error('Erreur lors de la sauvegarde d\'une photo hors-ligne :', error);
                                });
                            }
                        } else if (img.src && img.src.startsWith('data:image')) {
                            inlineFallbackUsed = true;
                            ouvrage.photos.push({ inline: img.src, name: photoName });
                        }
                    });
                }

                ouvrages.push(ouvrage);
            });
        }

        return {
            ouvrages,
            photoKeys: Array.from(usedPhotoKeys),
            inlineFallbackUsed
        };
    }

    // Obtenir l'étape actuelle du formulaire
    function getCurrentStep() {
        const activeStep = document.querySelector('.step.active');
        return activeStep ? activeStep.id : 'step-1';
    }

    // Restaurer les données du formulaire
    function restoreFormData() {
        const savedData = localStorage.getItem(storageKey);
        if (!savedData) return false;

        let formData;

        try {
            formData = JSON.parse(savedData);
        } catch (error) {
            console.error('Données sauvegardées invalides détectées lors de la restauration :', error);
            localStorage.removeItem(storageKey);
            return false;
        }

        if (!hasMeaningfulData(formData)) {
            localStorage.removeItem(storageKey);
            return false;
        }

        try {
            console.log('Restauration des données :', formData);

            if (formData.photosOmitted) {
                notifyPhotoRestoreIssue();
            }

            // Restaurer les données client
            if (formData.client) {
                restoreClientData(formData.client);
            }

            // Restaurer les acteurs
            if (formData.acteurs && formData.acteurs.length > 0) {
                restoreActeursData(formData.acteurs);
            }

            // Restaurer les ouvrages
            if (formData.ouvrages && formData.ouvrages.length > 0) {
                restoreOuvragesData(formData.ouvrages);
            }

            // Aller à l'étape sauvegardée
            if (formData.step) {
                goToStep(formData.step);
            }

            // Afficher une confirmation
            showToast('Données restaurées avec succès', 'success');

            return true;
        } catch (error) {
            console.error('Erreur lors de la restauration des données :', error);
            showToast('Erreur lors de la restauration', 'error');
            return false;
        }
    }

    // Restaurer les données client
    function restoreClientData(clientData) {
        Object.keys(clientData).forEach(id => {
            const input = document.getElementById(id);
            if (input) {
                if (input.type === 'checkbox' || input.type === 'radio') {
                    input.checked = clientData[id];
                } else {
                    input.value = clientData[id];
                }

                // Déclencher l'événement change pour activer les dépendances
                input.dispatchEvent(new Event('change', { bubbles: true }));
            }
        });

        // Gérer le cas spécial du champ "autres"
        if (document.getElementById('autres') && document.getElementById('autres').checked) {
            if (typeof toggleTextField === 'function') {
                toggleTextField();
            }
        }
    }

    // Restaurer les acteurs
    function restoreActeursData(acteursData) {
        const acteursContainer = document.getElementById('acteurs-container');
        if (!acteursContainer) return;

        // Supprimer tous les acteurs sauf le premier
        const acteurRows = acteursContainer.querySelectorAll('.acteur-row');
        for (let i = 1; i < acteurRows.length; i++) {
            acteurRows[i].remove();
        }

        // Remplir le premier acteur
        const premierActeurInput = acteursContainer.querySelector('input[id="acteur-principal"]');
        if (premierActeurInput && acteursData[0]) {
            premierActeurInput.value = acteursData[0].nom;
        }

        // Ajouter les acteurs supplémentaires
        for (let i = 1; i < acteursData.length; i++) {
            // Vérifier si la fonction existe
            if (typeof ajouterActeur === 'function') {
                ajouterActeur();

                // Remplir le nouvel acteur
                const newActeurRow = acteursContainer.querySelectorAll('.acteur-row')[i];
                if (newActeurRow) {
                    const input = newActeurRow.querySelector('input[name="acteur_nom[]"]');
                    if (input) {
                        input.value = acteursData[i].nom;
                    }
                }
            }
        }
    }

    // Restaurer les ouvrages
    function restoreOuvragesData(ouvragesData) {
        const ouvragesContainer = document.getElementById('form-ouvrages');
        if (!ouvragesContainer) return;

        // Supprimer tous les ouvrages sauf le premier
        const ouvrageForms = ouvragesContainer.querySelectorAll('.form-ouvrage');
        for (let i = 1; i < ouvrageForms.length; i++) {
            ouvrageForms[i].remove();
        }

        // Restaurer le premier ouvrage
        if (ouvrageForms[0] && ouvragesData[0]) {
            restoreOuvrageData(ouvrageForms[0], ouvragesData[0]);
        }

        // Ajouter et restaurer les ouvrages supplémentaires
        for (let i = 1; i < ouvragesData.length; i++) {
            // Vérifier si la fonction existe
            if (typeof ajouterOuvrage === 'function') {
                ajouterOuvrage();

                // Restaurer l'ouvrage nouvellement créé
                const newOuvrageForm = ouvragesContainer.querySelectorAll('.form-ouvrage')[i];
                if (newOuvrageForm) {
                    restoreOuvrageData(newOuvrageForm, ouvragesData[i]);
                }
            }
        }

        // Mettre à jour le compteur d'ouvrages
        const compteur = document.getElementById('nombre-ouvrages');
        if (compteur) {
            compteur.textContent = `Ouvrage(s) créés: ${ouvragesData.length}`;
        }
    }

    function appendPhotoToContainer(photoContainer, dataUrl, metadata = {}) {
        const photoWrapper = document.createElement('div');
        photoWrapper.className = 'position-relative photo-wrapper mb-2';
        photoWrapper.style.display = 'inline-block';
        photoWrapper.style.margin = '5px';

        const img = document.createElement('img');
        img.src = dataUrl;
        img.className = 'img-thumbnail';
        img.style.width = '100px';
        img.style.height = '100px';
        img.style.objectFit = 'cover';

        if (metadata.key) {
            img.dataset.photoKey = metadata.key;
        }
        if (metadata.name) {
            img.dataset.photoName = metadata.name;
        }

        const deleteBtn = document.createElement('button');
        deleteBtn.type = 'button';
        deleteBtn.className = 'btn btn-danger btn-sm position-absolute';
        deleteBtn.style.top = '0';
        deleteBtn.style.right = '0';
        deleteBtn.innerHTML = '<i class="fas fa-times"></i>';
        deleteBtn.onclick = function () {
            if (metadata.key && window.OfflinePhotoStore) {
                window.OfflinePhotoStore.removePhoto(metadata.key);
            }
            photoContainer.removeChild(photoWrapper);
        };

        photoWrapper.appendChild(img);
        photoWrapper.appendChild(deleteBtn);
        photoContainer.appendChild(photoWrapper);
    }

    function notifyPhotoRestoreIssue() {
        if (!photoRestoreWarningShown) {
            showToast('Certaines photos n\'ont pas pu être restaurées automatiquement. Merci de les réimporter.', 'warning');
            photoRestoreWarningShown = true;
        }
    }

    // Restaurer un ouvrage individuel
    function restoreOuvrageData(formElement, ouvrageData) {
        if (!formElement || !ouvrageData || !ouvrageData.champs) return;

        // Restaurer les champs texte
        Object.keys(ouvrageData.champs).forEach(id => {
            const input = document.getElementById(id);
            if (input) {
                input.value = ouvrageData.champs[id];
            }
        });

        const photoContainer = formElement.querySelector('div[id^="photo-container-"]');
        if (photoContainer) {
            photoContainer.innerHTML = '';

            if (Array.isArray(ouvrageData.photos) && ouvrageData.photos.length > 0) {
                const restorePromises = ouvrageData.photos.map((photoInfo, index) => {
                    if (typeof photoInfo === 'string') {
                        return Promise.resolve({ dataUrl: photoInfo, metadata: { name: `photo-${index + 1}` } });
                    }

                    if (photoInfo && typeof photoInfo === 'object') {
                        const photoName = photoInfo.name || `photo-${index + 1}`;

                        if (photoInfo.inline) {
                            return Promise.resolve({ dataUrl: photoInfo.inline, metadata: { key: photoInfo.key, name: photoName } });
                        }

                        if (photoInfo.key && photoStoreEnabled && offlineStore && typeof offlineStore.getPhoto === 'function') {
                            return offlineStore.getPhoto(photoInfo.key).then(dataUrl => {
                                if (dataUrl) {
                                    return { dataUrl, metadata: { key: photoInfo.key, name: photoName } };
                                }
                                return null;
                            });
                        }
                    }

                    return Promise.resolve(null);
                });

                Promise.all(restorePromises).then(results => {
                    let missing = false;

                    results.forEach(result => {
                        if (result && result.dataUrl) {
                            appendPhotoToContainer(photoContainer, result.dataUrl, result.metadata || {});
                        } else {
                            missing = true;
                        }
                    });

                    if (missing) {
                        notifyPhotoRestoreIssue();
                    }
                });
            } else if (ouvrageData.photosOmitted) {
                notifyPhotoRestoreIssue();
            }
        } else if (ouvrageData.photosOmitted) {
            notifyPhotoRestoreIssue();
        }
    }

    // Configuration de la sauvegarde automatique périodique
    function setupAutoSave() {
        // Sauvegarde toutes les 30 secondes
        const autoSaveInterval = setInterval(function () {
            saveFormData();
        }, 30000);

        // Sauvegarder quand l'utilisateur change de champ
        document.addEventListener('change', function (event) {
            // Sauvegarder uniquement pour les champs de formulaire pertinents
            if (event.target.tagName === 'INPUT' ||
                event.target.tagName === 'TEXTAREA' ||
                event.target.tagName === 'SELECT') {
                saveFormData();
            }
        });

        // Sauvegarder en cas de fermeture de page
        window.addEventListener('beforeunload', function () {
            saveFormData();
        });

        // Effacer les données quand le rapport est généré avec succès
        const pdfButton = document.querySelector('button[onclick="genererRapportPDF()"]');
        if (pdfButton) {
            pdfButton.addEventListener('click', function () {
                // Marquer que le rapport est en cours de génération
                sessionStorage.setItem('rapport_generation', 'true');

                // Vérifier si le rapport a été généré avec succès
                const checkInterval = setInterval(function () {
                    // Méthode 1: vérifier si une boîte de confirmation est affichée
                    const successModal = document.getElementById('successModal');

                    // Si le rapport a été généré avec succès, effacer les données
                    if (successModal && successModal.classList.contains('show')) {
                        localStorage.removeItem(storageKey);
                        sessionStorage.removeItem('current_rapport_session');
                        clearInterval(checkInterval);
                    }
                }, 1000);

                // Arrêter la vérification après 30 secondes
                setTimeout(function () {
                    clearInterval(checkInterval);
                }, 30000);
            });
        }
    }

    // Afficher une confirmation de sauvegarde
    function showSaveConfirmation() {
        showToast('Données sauvegardées', 'info');
    }

    // Fonction utilitaire pour afficher des notifications toast
    function showToast(message, type = 'info') {
        // Vérifier si SweetAlert2 est disponible
        if (typeof Swal !== 'undefined') {
            Swal.fire({
                title: message,
                icon: type,
                toast: true,
                position: 'top-end',
                showConfirmButton: false,
                timer: 3000
            });
        } else {
            // Alternative simple
            const toast = document.createElement('div');
            toast.style.position = 'fixed';
            toast.style.top = '20px';
            toast.style.right = '20px';
            toast.style.zIndex = '9999';
            toast.style.padding = '10px 20px';
            toast.style.borderRadius = '4px';
            toast.style.fontWeight = 'bold';

            // Couleur selon le type
            switch (type) {
                case 'success':
                    toast.style.backgroundColor = '#d4edda';
                    toast.style.color = '#155724';
                    break;
                case 'error':
                    toast.style.backgroundColor = '#f8d7da';
                    toast.style.color = '#721c24';
                    break;
                default:
                    toast.style.backgroundColor = '#d1ecf1';
                    toast.style.color = '#0c5460';
            }

            toast.textContent = message;
            document.body.appendChild(toast);

            setTimeout(function () {
                document.body.removeChild(toast);
            }, 3000);
        }
    }

    // Fonction pour naviguer entre les étapes
    function goToStep(stepId) {
        // Masquer toutes les étapes
        document.querySelectorAll('.step').forEach(step => {
            step.classList.remove('active');
        });

        // Afficher l'étape demandée
        const targetStep = document.getElementById(stepId);
        if (targetStep) {
            targetStep.classList.add('active');

            // Mettre à jour la barre de progression
            updateProgressBar(stepId);

            // Mettre à jour les icônes des étapes
            updateStepIcons(stepId);
        }
    }

    // Mise à jour de la barre de progression
    function updateProgressBar(stepId) {
        const progressBar = document.getElementById('progress-bar');
        if (!progressBar) return;

        switch (stepId) {
            case 'step-1':
                progressBar.style.width = '33%';
                progressBar.setAttribute('data-step', 'Étape 1/3');
                break;
            case 'step-2-3':
                progressBar.style.width = '66%';
                progressBar.setAttribute('data-step', 'Étape 2/3');
                break;
            case 'step-4':
                progressBar.style.width = '100%';
                progressBar.setAttribute('data-step', 'Étape 3/3');
                break;
        }
    }

    // Mise à jour des icônes d'étape
    function updateStepIcons(stepId) {
        const stepItems = document.querySelectorAll('.step-item');

        stepItems.forEach((item, index) => {
            const icon = item.querySelector('i');

            // Réinitialiser
            item.classList.remove('active');
            if (icon) icon.classList.remove('active');

            // Activer l'icône correspondante
            if ((stepId === 'step-1' && index === 0) ||
                (stepId === 'step-2-3' && index === 1) ||
                (stepId === 'step-4' && index === 2)) {
                item.classList.add('active');
                if (icon) icon.classList.add('active');
            }
        });
    }
});