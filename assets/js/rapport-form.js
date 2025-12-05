(function (window, document) {
    'use strict';

    const global = window;
    const DYM = global.DYM = global.DYM || {};
    const apiGetUrl = (global.ApiUtils && typeof global.ApiUtils.getApiUrl === 'function')
        ? global.ApiUtils.getApiUrl
        : (path) => path;

    const RapportForm = (function () {
        let currentStep = 1;
        let totalSteps = 0;
        let steps = [];
        let currentOuvrageCount = 0;
        let mode = 'create';
        let eventsBound = false;
        let suggestionsTimeout = null;
        let initialOuvrageTemplate = null;

        function init(options = {}) {
            mode = options.mode || 'create';
            steps = Array.from(document.querySelectorAll('.step'));
            totalSteps = steps.length || 0;
            currentStep = Math.min(Math.max(options.initialStep || 1, 1), totalSteps || 1);
            currentOuvrageCount = document.querySelectorAll('.form-ouvrage').length || 0;

            if (!initialOuvrageTemplate) {
                const firstForm = document.querySelector('.form-ouvrage');
                if (firstForm) {
                    initialOuvrageTemplate = firstForm.cloneNode(true);
                }
            }

            bindEvents();
            initialiserInputsPhotos();
            syncAutresField();
            updateProgressBar();
            showStep(currentStep);

            // Exposer certaines fonctions globalement pour compatibilité descendante
            global.convertirEnMajuscules = convertirEnMajuscules;
            global.formatTelephone = formatTelephone;
            global.recupererPosition = recupererPosition;
        }

        function bindEvents() {
            if (eventsBound) {
                return;
            }
            eventsBound = true;

            document.addEventListener('click', handleClick);
            document.addEventListener('change', handleChange, true);
            document.addEventListener('input', handleInput, true);
        }

        function handleClick(event) {
            const actionElement = event.target.closest('[data-action]');
            if (!actionElement) {
                return;
            }

            const action = actionElement.dataset.action;
            switch (action) {
                case 'add-acteur':
                    event.preventDefault();
                    ajouterActeur();
                    break;
                case 'remove-acteur':
                    event.preventDefault();
                    removeActeur(actionElement);
                    break;
                case 'validate-step-1':
                    event.preventDefault();
                    validerEtape1();
                    break;
                case 'validate-step-2-3':
                    event.preventDefault();
                    validerEtape2Et3();
                    break;
                case 'prev-step':
                    event.preventDefault();
                    prevStep();
                    break;
                case 'next-step':
                    event.preventDefault();
                    nextStep();
                    break;
                case 'add-ouvrage':
                    event.preventDefault();
                    ajouterOuvrage();
                    break;
                case 'remove-ouvrage':
                    event.preventDefault();
                    confirmerSuppressionOuvrage(parseInt(actionElement.dataset.ouvrageId || '0', 10) || 0, actionElement);
                    break;
                case 'confirm-photo-removal':
                    event.preventDefault();
                    confirmerSuppressionPhoto(actionElement, parseInt(actionElement.dataset.photoId || '0', 10) || 0);
                    break;
                case 'locate-client':
                    event.preventDefault();
                    recupererPosition();
                    break;
                case 'generate-pdf':
                    event.preventDefault();
                    genererRapportPDF();
                    break;
                default:
                    break;
            }
        }

        function handleChange(event) {
            const target = event.target;
            if (!target) {
                return;
            }

            if (target.matches('[data-action="toggle-autres"]')) {
                toggleTextField();
            }

            // Les inputs photo sont gérés directement via connecterInputPhoto
        }

        function handleInput(event) {
            const target = event.target;
            if (!target) {
                return;
            }

            if (target.dataset.formatTelephone !== undefined) {
                formatTelephone(target);
            }

            if (target.id === 'localisation-client') {
                if (suggestionsTimeout) {
                    global.clearTimeout(suggestionsTimeout);
                }
                suggestionsTimeout = global.setTimeout(mettreAJourSuggestions, 300);
            }
        }

        function showStep(step) {
            if (!steps.length) {
                return;
            }
            const boundedStep = Math.min(Math.max(step, 1), totalSteps || 1);
            steps.forEach((el, index) => {
                el.classList.toggle('active', index === boundedStep - 1);
            });
            currentStep = boundedStep;
            updateProgressBar();
            updateIcons(currentStep);

            if (currentStep === Math.min(3, totalSteps)) {
                mettreAJourApercu();
            }
        }

        function nextStep() {
            if (currentStep < totalSteps) {
                showStep(currentStep + 1);
            }
        }

        function prevStep() {
            if (currentStep > 1) {
                showStep(currentStep - 1);
            }
        }

        function updateProgressBar() {
            const progressBar = document.getElementById('progress-bar');
            if (!progressBar || totalSteps === 0) {
                return;
            }

            const progress = (currentStep / totalSteps) * 100;
            progressBar.style.width = `${progress}%`;

            const stepDetails = [
                {
                    icon: 'fas fa-user-check',
                    text: 'Étape 1/3 : Informations Client',
                    className: 'bg-success'
                },
                {
                    icon: 'fas fa-clipboard-list',
                    text: 'Étape 2/3 : Informations Ouvrage et Photos',
                    className: 'bg-warning'
                },
                {
                    icon: 'fas fa-file-pdf',
                    text: 'Étape 3/3 : Aperçu Rapport',
                    className: 'bg-info'
                }
            ];

            const stepInfo = stepDetails[currentStep - 1] || stepDetails[0];
            progressBar.innerHTML = `<i class="${stepInfo.icon} me-2"></i> ${stepInfo.text}`;
            progressBar.className = `progress-bar d-flex align-items-center ${stepInfo.className}`;
        }

        function updateIcons(step) {
            const stepItems = document.querySelectorAll('.step-item');
            if (!stepItems.length) {
                return;
            }

            stepItems.forEach(item => {
                item.querySelectorAll('i').forEach(icon => {
                    icon.classList.remove('active');
                    icon.style.color = '#888';
                });
            });

            const activeItem = stepItems[step - 1];
            const progressBar = document.getElementById('progress-bar');
            if (!activeItem || !progressBar) {
                return;
            }

            const activeColor = global.getComputedStyle(progressBar).backgroundColor;
            activeItem.querySelectorAll('i').forEach(icon => {
                icon.classList.add('active');
                icon.style.color = activeColor;
            });
        }

        function validerEtape1() {
            const form = document.getElementById('form-client');
            if (!form) {
                return;
            }

            let allValid = true;
            const acteurInputs = form.querySelectorAll('input[name="acteur_nom[]"]');
            let acteurValide = false;

            acteurInputs.forEach(input => {
                if (input.value.trim()) {
                    acteurValide = true;
                    input.classList.remove('is-invalid');
                } else {
                    input.classList.add('is-invalid');
                }
            });

            if (!acteurValide) {
                allValid = false;
            }

            const nomClient = document.getElementById('nom-client');
            if (nomClient && !nomClient.value.trim()) {
                allValid = false;
                nomClient.classList.add('is-invalid');
            } else if (nomClient) {
                nomClient.classList.remove('is-invalid');
            }

            const telephone = document.getElementById('telephone-client');
            if (telephone) {
                const telValue = telephone.value.replace(/\s+/g, '');
                if (telValue.length !== 10) {
                    allValid = false;
                    telephone.classList.add('is-invalid');
                } else {
                    telephone.classList.remove('is-invalid');
                }
            }

            const localisation = document.getElementById('localisation-client');
            if (localisation && !localisation.value.trim()) {
                allValid = false;
                localisation.classList.add('is-invalid');
            } else if (localisation) {
                localisation.classList.remove('is-invalid');
            }

            if (allValid) {
                nextStep();
            } else if (global.Swal) {
                global.Swal.fire({
                    title: 'Attention',
                    text: 'Veuillez remplir tous les champs requis correctement.',
                    icon: 'warning',
                    confirmButtonText: 'Ok'
                });
            }
        }

        function validerEtape2Et3() {
            const forms = document.querySelectorAll('.form-ouvrage');
            let allValid = true;

            forms.forEach(form => {
                if (!validateForm(form)) {
                    allValid = false;
                }
            });

            if (allValid) {
                nextStep();
            } else if (global.Swal) {
                global.Swal.fire({
                    title: 'Attention',
                    text: 'Veuillez compléter tous les champs requis et ajouter des photos.',
                    icon: 'warning',
                    confirmButtonText: 'Ok'
                });
            }
        }

        function validateForm(form) {
            if (!form) {
                return false;
            }

            let valid = true;
            form.querySelectorAll('[required]').forEach(field => {
                if (!String(field.value || '').trim()) {
                    field.classList.add('is-invalid');
                    valid = false;
                } else {
                    field.classList.remove('is-invalid');
                }
            });

            const photoContainer = form.querySelector('.form-photos .photo-container');
            if (photoContainer) {
                const photos = photoContainer.querySelectorAll('img');
                if (!photos.length) {
                    valid = false;
                    const fileInput = form.querySelector('.form-photos input[type="file"]');
                    if (fileInput) {
                        fileInput.classList.add('is-invalid');
                    }

                    let errorMsg = form.querySelector('.photo-error-message');
                    if (!errorMsg) {
                        errorMsg = document.createElement('div');
                        errorMsg.className = 'invalid-feedback photo-error-message';
                        errorMsg.textContent = 'Veuillez ajouter au moins une photo.';
                        if (fileInput && fileInput.parentNode) {
                            fileInput.parentNode.appendChild(errorMsg);
                        }
                    }
                } else {
                    const fileInput = form.querySelector('.form-photos input[type="file"]');
                    if (fileInput) {
                        fileInput.classList.remove('is-invalid');
                    }
                    const errorMsg = form.querySelector('.photo-error-message');
                    if (errorMsg) {
                        errorMsg.remove();
                    }
                }
            }

            return valid;
        }

        function ajouterOuvrage() {
            const forms = document.querySelectorAll('.form-ouvrage');
            const lastForm = forms[forms.length - 1];

            if (lastForm && !validateForm(lastForm)) {
                if (global.Swal) {
                    global.Swal.fire({
                        title: 'Attention',
                        text: "Veuillez compléter les informations et ajouter une photo avant d'ajouter un nouvel ouvrage.",
                        icon: 'warning',
                        confirmButtonText: 'Ok'
                    });
                }
                return;
            }

            currentOuvrageCount += 1;
            const newForm = lastForm ? lastForm.cloneNode(true) : null;
            if (!newForm) {
                return;
            }

            newForm.id = `form-ouvrage-${currentOuvrageCount}`;

            let hiddenOuvrageInput = newForm.querySelector('input[name="ouvrage_id"]');
            if (hiddenOuvrageInput) {
                hiddenOuvrageInput.value = '';
            } else {
                hiddenOuvrageInput = document.createElement('input');
                hiddenOuvrageInput.type = 'hidden';
                hiddenOuvrageInput.name = 'ouvrage_id';
                hiddenOuvrageInput.value = '';
                newForm.prepend(hiddenOuvrageInput);
            }

            newForm.dataset.ouvrageId = '';
            newForm.dataset.ouvrageKey = `index_${currentOuvrageCount}`;

            newForm.querySelectorAll('input, textarea, select').forEach(input => {
                if (input.type === 'file') {
                    input.value = '';
                    const newId = `photo-file-${currentOuvrageCount}`;
                    input.id = newId;
                    input.name = `photo-${currentOuvrageCount}`;
                    input.dataset.ouvrageKey = `index_${currentOuvrageCount}`;
                    connecterInputPhoto(input);
                } else if (input.type === 'checkbox' || input.type === 'radio') {
                    input.checked = false;
                } else {
                    input.value = '';
                }
                input.classList.remove('is-invalid');
            });

            const photoContainer = newForm.querySelector('.form-photos .photo-container');
            if (photoContainer) {
                photoContainer.innerHTML = '';
                photoContainer.id = `photo-container-${currentOuvrageCount}`;
                photoContainer.dataset.ouvrageKey = `index_${currentOuvrageCount}`;
            }

            newForm.querySelectorAll('[id], [for]').forEach(el => {
                if (el.id) {
                    const baseId = el.id.replace(/-\d+$/, '');
                    el.id = `${baseId}-${currentOuvrageCount}`;
                }
                if (el.hasAttribute('for')) {
                    const baseFor = el.getAttribute('for').replace(/-\d+$/, '');
                    el.setAttribute('for', `${baseFor}-${currentOuvrageCount}`);
                }
            });

            const deleteButton = newForm.querySelector('.remove-ouvrage');
            if (deleteButton) {
                deleteButton.classList.remove('remove-ouvrage-hidden');
                deleteButton.dataset.action = 'remove-ouvrage';
                deleteButton.dataset.ouvrageId = '0';
                deleteButton.style.removeProperty('display');
            }

            newForm.style.opacity = '0';
            newForm.style.transform = 'translateY(20px)';
            newForm.style.transition = 'opacity 0.3s ease, transform 0.3s ease';

            const container = document.getElementById('form-ouvrages');
            if (!container) {
                return;
            }
            container.appendChild(newForm);
            initialiserInputsPhotos();

            global.setTimeout(() => {
                newForm.style.opacity = '1';
                newForm.style.transform = 'translateY(0)';
            }, 10);

            const counter = document.getElementById('nombre-ouvrages');
            if (counter) {
                updateOuvrageCounter();
            }

            newForm.scrollIntoView({ behavior: 'smooth', block: 'start' });
                        return newForm;
        }

        function confirmerSuppressionOuvrage(ouvrageId, button) {
            if (!global.Swal) {
                if (ouvrageId > 0) {
                    supprimerOuvrage(ouvrageId, button);
                } else {
                    removeOuvrageForm(button);
                }
                return;
            }

            global.Swal.fire({
                title: 'Êtes-vous sûr ?',
                text: "Voulez-vous vraiment supprimer cet ouvrage ?",
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#d33',
                cancelButtonColor: '#3085d6',
                confirmButtonText: 'Oui, supprimer',
                cancelButtonText: 'Annuler'
            }).then(result => {
                if (result.isConfirmed) {
                    if (ouvrageId > 0) {
                        supprimerOuvrage(ouvrageId, button);
                    } else {
                        removeOuvrageForm(button);
                    }
                }
            });
        }

        function supprimerOuvrage(ouvrageId, button) {
            fetch(apiGetUrl(`rapportController.php?resource=ouvrage&id=${ouvrageId}`), {
                method: 'DELETE'
            })
                .then(response => {
                    if (!response.ok) {
                        throw new Error(`HTTP ${response.status}`);
                    }
                    return response.json();
                })
                .then(data => {
                    if (data.success) {
                        if (global.Swal) {
                            global.Swal.fire('Supprimé !', "L'ouvrage a été supprimé avec succès.", 'success');
                        }
                        removeOuvrageForm(button);
                    } else if (global.Swal) {
                        global.Swal.fire('Erreur !', data.error || 'Une erreur est survenue lors de la suppression.', 'error');
                    }
                })
                .catch(error => {
                    console.error('Erreur:', error);
                    if (global.Swal) {
                        global.Swal.fire('Erreur !', 'Une erreur est survenue lors de la suppression.', 'error');
                    }
                });
        }

        function removeOuvrageForm(button) {
            const form = button ? button.closest('.form-ouvrage') : null;
            if (!form) {
                return;
            }

            form.style.opacity = '0';
            form.style.transform = 'translateY(-20px)';
            form.style.transition = 'opacity 0.3s ease, transform 0.3s ease';

            global.setTimeout(() => {
                form.remove();
                const forms = document.querySelectorAll('.form-ouvrage');
                currentOuvrageCount = forms.length;
                updateOuvrageCounter();
                if (currentStep === Math.min(3, totalSteps)) {
                    mettreAJourApercu();
                }
            }, 300);
            return true;
        }


        function confirmerSuppressionPhoto(img, photoId) {
            const removePhoto = () => {
                if (img) {
                    img.remove();
                    if (currentStep === Math.min(3, totalSteps)) {
                        mettreAJourApercu();
                    }
                }
            };

            if (photoId <= 0) {
                removePhoto();
                return;
            }

            if (!global.Swal) {
                supprimerPhoto(photoId, img);
                return;
            }

            global.Swal.fire({
                title: 'Supprimer cette photo ?',
                text: 'Voulez-vous vraiment supprimer cette photo ?',
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#d33',
                cancelButtonColor: '#3085d6',
                confirmButtonText: 'Oui, supprimer',
                cancelButtonText: 'Annuler'
            }).then(result => {
                if (result.isConfirmed) {
                    supprimerPhoto(photoId, img);
                }
            });
        }

        function supprimerPhoto(photoId, img) {
            fetch(apiGetUrl(`rapportController.php?resource=photo&id=${photoId}`), {
                method: 'DELETE'
            })
                .then(response => {
                    if (!response.ok) {
                        throw new Error(`HTTP ${response.status}`);
                    }
                    return response.json();
                })
                .then(data => {
                    if (data.success) {
                        if (global.Swal) {
                            global.Swal.fire('Supprimée !', 'La photo a été supprimée avec succès.', 'success');
                        }
                        if (img) {
                            img.remove();
                            if (currentStep === Math.min(3, totalSteps)) {
                                mettreAJourApercu();
                            }
                        }
                    } else if (global.Swal) {
                        global.Swal.fire('Erreur !', data.error || 'Une erreur est survenue lors de la suppression.', 'error');
                    }
                })
                .catch(error => {
                    console.error('Erreur:', error);
                    if (global.Swal) {
                        global.Swal.fire('Erreur !', 'Une erreur est survenue lors de la suppression.', 'error');
                    }
                });
        }

        function initialiserInputsPhotos() {
            document.querySelectorAll('.form-ouvrage input[type="file"][id^="photo-file-"]').forEach(connecterInputPhoto);
        }

        function getPhotoOuvrageIdentifier(input) {
            if (!input) {
                return '';
            }

            if (input.dataset.ouvrageKey) {
                return input.dataset.ouvrageKey;
            }

            if (input.id) {
                const directMatch = input.id.match(/photo-file-(.+)$/);
                if (directMatch && directMatch[1]) {
                    return directMatch[1];
                }
            }

            const form = input.closest('.form-ouvrage');
            if (!form) {
                return '';
            }

            if (form.dataset.ouvrageKey) {
                return form.dataset.ouvrageKey;
            }

            const container = form.querySelector('.photo-container');
            if (container) {
                if (container.dataset.ouvrageKey) {
                    form.dataset.ouvrageKey = container.dataset.ouvrageKey;
                    return container.dataset.ouvrageKey;
                }
                if (container.id) {
                    const containerMatch = container.id.match(/photo-container-(.+)$/);
                    if (containerMatch && containerMatch[1]) {
                        container.dataset.ouvrageKey = containerMatch[1];
                        form.dataset.ouvrageKey = containerMatch[1];
                        return containerMatch[1];
                    }
                }
            }

            return '';
        }

        function connecterInputPhoto(input) {
            if (!input) {
                return;
            }

            if (input._photoChangeHandler) {
                input.removeEventListener('change', input._photoChangeHandler);
            }

            const handler = event => {
                const cible = event.currentTarget || input;
                const ouvrageId = getPhotoOuvrageIdentifier(cible);
                if (!ouvrageId) {
                    console.warn('Identifiant de conteneur photo introuvable pour', cible);
                }
                afficherPhotosOptimisee(event);
            };

            input._photoChangeHandler = handler;
            input.addEventListener('change', handler);
        }

        function afficherPhotosOptimisee(event) {
            const input = event.target;
            if (!input) {
                return;
            }

            const form = input.closest('.form-ouvrage');
            const files = Array.from(input.files || []);
            const photoContainer = form ? form.querySelector('.photo-container') : null;

            if (!photoContainer) {
                return;
            }

            const ouvrageKey = getOuvrageKey(form);
            if (ouvrageKey) {
                photoContainer.dataset.ouvrageKey = ouvrageKey;
            }

            const loadingIndicator = document.createElement('div');
            loadingIndicator.className = 'text-center my-3';
            loadingIndicator.innerHTML = `
                <div class="spinner-border text-primary" role="status"></div>
                <p>Optimisation des images...</p>
            `;
            photoContainer.appendChild(loadingIndicator);

            const imagePromises = files.map(file => new Promise(resolve => {
                const reader = new FileReader();
                reader.onload = e => {
                    compressImage(e.target.result, {
                        maxWidth: 800,
                        maxHeight: 800,
                        quality: 0.6
                    })
                        .then(compressedImage => {
                            const img = document.createElement('img');
                            img.src = compressedImage;
                            img.classList.add('img-thumbnail', 'mb-2', 'object-fit-cover');
                            img.dataset.ouvrageKey = form ? form.dataset.ouvrageKey || '' : '';
                            img.dataset.action = 'confirm-photo-removal';
                            img.title = 'Cliquez pour supprimer';
                            resolve(img);
                        })
                        .catch(error => {
                            console.error("Erreur lors de la compression de l'image:", error);
                            resolve(null);
                        });
                };
                reader.readAsDataURL(file);
            }));

            Promise.all(imagePromises).then(images => {
                photoContainer.removeChild(loadingIndicator);

                images.filter(Boolean).forEach(img => {
                    photoContainer.appendChild(img);
                });

                if (images.filter(Boolean).length > 0) {
                    input.classList.remove('is-invalid');
                    const errorMsg = form ? form.querySelector('.photo-error-message') : null;
                    if (errorMsg) {
                        errorMsg.remove();
                    }
                }

                if (currentStep === Math.min(3, totalSteps)) {
                    mettreAJourApercu();
                }
            });
        }

        function compressImage(src, options = {}) {
            const maxWidth = options.maxWidth || 800;
            const maxHeight = options.maxHeight || 800;
            const quality = options.quality || 0.7;
            const backgroundColor = options.backgroundColor || '#FFFFFF';

            return new Promise((resolve, reject) => {
                const img = new Image();
                img.onload = function () {
                    try {
                        let width = img.width;
                        let height = img.height;
                        if (width > maxWidth || height > maxHeight) {
                            const ratio = Math.min(maxWidth / width, maxHeight / height);
                            width = Math.floor(width * ratio);
                            height = Math.floor(height * ratio);
                        }

                        const canvas = document.createElement('canvas');
                        canvas.width = width;
                        canvas.height = height;
                        const ctx = canvas.getContext('2d');
                        ctx.fillStyle = backgroundColor;
                        ctx.fillRect(0, 0, width, height);
                        ctx.drawImage(img, 0, 0, width, height);
                        resolve(canvas.toDataURL('image/jpeg', quality));
                    } catch (error) {
                        reject(error);
                    }
                };
                img.onerror = reject;
                img.src = src;
            });
        }

        function convertirEnMajuscules(input) {
            if (input) {
                input.value = input.value.toUpperCase();
            }
        }

        function toggleTextField(forceState) {
            const checkbox = document.getElementById('autres');
            const container = document.getElementById('autres-container');
            if (!checkbox || !container) {
                return;
            }

            const shouldShow = typeof forceState === 'boolean' ? forceState : checkbox.checked;
            container.classList.toggle('d-none', !shouldShow);
        }

        function syncAutresField() {
            const checkbox = document.getElementById('autres');
            if (!checkbox) {
                return;
            }
            toggleTextField(checkbox.checked);
        }

        function mettreAJourApercuActeurs() {
            const previewActeurs = document.querySelector('#preview-acteurs tbody');
            if (!previewActeurs) {
                return;
            }

            previewActeurs.innerHTML = '';
            const acteurRows = document.querySelectorAll('.acteur-row');
            acteurRows.forEach(row => {
                const nomInput = row.querySelector('input[name="acteur_nom[]"]');
                if (nomInput && nomInput.value.trim()) {
                    const tr = document.createElement('tr');
                    tr.innerHTML = `<td>${nomInput.value.trim()}</td>`;
                    previewActeurs.appendChild(tr);
                }
            });

            if (!previewActeurs.children.length) {
                const tr = document.createElement('tr');
                tr.innerHTML = '<td class="text-center">Aucun acteur ajouté</td>';
                previewActeurs.appendChild(tr);
            }
        }

        function mettreAJourApercu() {
            mettreAJourApercuActeurs();

            const nom = document.getElementById('nom-client');
            const telephone = document.getElementById('telephone-client');
            const email = document.getElementById('email-client');
            const localisation = document.getElementById('localisation-client');

            const previewNom = document.getElementById('preview-nom');
            const previewTelephone = document.getElementById('preview-telephone');
            const previewEmail = document.getElementById('preview-email');
            const previewLocalisation = document.getElementById('preview-localisation');
            const previewEnChantier = document.getElementById('preview-en-chantier');
            const previewHabitation = document.getElementById('preview-habitation');
            const previewAutre = document.getElementById('preview-autre');

            if (previewNom && nom) {
                previewNom.textContent = nom.value;
            }
            if (previewTelephone && telephone) {
                previewTelephone.textContent = telephone.value;
            }
            if (previewEmail && email) {
                previewEmail.textContent = email.value || 'Non spécifié';
            }
            if (previewLocalisation && localisation) {
                previewLocalisation.textContent = localisation.value;
            }

            const enChantier = document.getElementById('en-chantier');
            const habitation = document.getElementById('habitation');
            const autres = document.getElementById('autres');
            const autresText = document.getElementById('autres-text');

            if (previewEnChantier && enChantier) {
                previewEnChantier.textContent = enChantier.checked ? 'Oui' : 'Non';
            }
            if (previewHabitation && habitation) {
                previewHabitation.textContent = habitation.checked ? 'Oui' : 'Non';
            }
            if (previewAutre) {
                if (autres && autres.checked) {
                    previewAutre.textContent = (autresText && autresText.value) ? autresText.value : 'Oui';
                } else {
                    previewAutre.textContent = 'Non';
                }
            }

            const tbody = document.querySelector('#preview-ouvrages tbody');
            if (tbody) {
                tbody.innerHTML = '';
                document.querySelectorAll('.form-ouvrage').forEach(form => {
                    const typeOuvrage = form.querySelector('[id^="type-ouvrage-"]');
                    const designation = form.querySelector('[id^="designation_ouvrage-"]');
                    const nombre = form.querySelector('[id^="nombre-"]');
                    const longueur = form.querySelector('[id^="longueur-"]');
                    const largeur = form.querySelector('[id^="largeur-"]');
                    const hauteur = form.querySelector('[id^="hauteur-"]');
                    const observation = form.querySelector('[id^="observation-ouvrage-"]');

                    const row = document.createElement('tr');
                    row.innerHTML = `
                        <td>${typeOuvrage ? (typeOuvrage.value.trim() || 'N/A') : 'N/A'}</td>
                        <td>${designation ? (designation.value.trim() || 'N/A') : 'N/A'}</td>
                        <td>${nombre ? (nombre.value.trim() || 'N/A') : 'N/A'}</td>
                        <td>${longueur ? (longueur.value.trim() || 'N/A') : 'N/A'}</td>
                        <td>${largeur ? (largeur.value.trim() || 'N/A') : 'N/A'}</td>
                        <td>${hauteur ? (hauteur.value.trim() || 'N/A') : 'N/A'}</td>
                        <td>${observation ? (observation.value.trim() || 'N/A') : 'N/A'}</td>
                    `;
                    tbody.appendChild(row);
                });
            }

            const photoPreview = document.getElementById('preview-photos');
            if (photoPreview) {
                photoPreview.innerHTML = '';
                document.querySelectorAll('.form-ouvrage').forEach(form => {
                    const photoContainer = form.querySelector('.photo-container');
                    const designation = form.querySelector('[id^="designation_ouvrage-"]');
                    if (!photoContainer) {
                        return;
                    }
                    const photos = photoContainer.querySelectorAll('img');
                    photos.forEach(photo => {
                        const col = document.createElement('div');
                        col.className = 'col-md-3 col-6 text-center mb-4';
                        col.innerHTML = `
                            <div class="card h-100 shadow-sm">
                                <img src="${photo.src}" class="card-img-top img-fluid" alt="Photo associée" style="width: 150px; height: 150px; object-fit: cover;">
                                <div class="card-body p-2">
                                    <p class="card-text small text-muted">${designation ? (designation.value.trim() || 'N/A') : 'N/A'}</p>
                                </div>
                            </div>
                        `;
                        photoPreview.appendChild(col);
                    });
                });

                if (!photoPreview.innerHTML.trim()) {
                    photoPreview.innerHTML = `
                        <div class="col-12 text-center">
                            <div class="alert alert-info">
                                <i class="fas fa-info-circle me-2"></i>
                                <em>Aucune photo disponible pour ce rapport.</em>
                            </div>
                        </div>
                    `;
                }
            }
        }

        function ajouterActeur() {
            const container = document.getElementById('acteurs-container');
            if (!container) {
                return;
            }

            const nouveauRow = document.createElement('div');
            nouveauRow.className = 'row acteur-row mb-3';
            nouveauRow.innerHTML = `
                <div class="col">
                    <label class="form-label">Acteur secondaire</label>
                    <div class="input-group">
                        <input type="text" name="acteur_nom[]" class="form-control" placeholder="Nom de l'acteur" required>
                        <button type="button" class="btn btn-danger btn-sm" data-action="remove-acteur">
                            <i class="fas fa-trash"></i>
                        </button>
                    </div>
                    <div class="invalid-feedback">
                        Veuillez entrer le nom de l'acteur.
                    </div>
                </div>
            `;

            nouveauRow.style.opacity = '0';
            nouveauRow.style.transform = 'translateY(10px)';
            nouveauRow.style.transition = 'opacity 0.3s, transform 0.3s';

            container.appendChild(nouveauRow);

            global.setTimeout(() => {
                nouveauRow.style.opacity = '1';
                nouveauRow.style.transform = 'translateY(0)';
            }, 10);
        }

        function removeActeur(button) {
            const row = button.closest('.acteur-row');
            if (row) {
                row.remove();
                if (currentStep === Math.min(3, totalSteps)) {
                    mettreAJourApercu();
                }
            }
        }

        function formatTelephone(input) {
            if (!input) {
                return;
            }

            let value = String(input.value || '').replace(/\D/g, '');
            if (value.length > 10) {
                value = value.substring(0, 10);
            }

            value = value.replace(/(\d{2})(?=\d)/g, '$1 ');
            input.value = value.trim();
        }

        function recupererPosition() {
            const localisationInput = document.getElementById('localisation-client');
            if (!localisationInput || !navigator.geolocation) {
                if (global.Swal) {
                    global.Swal.fire('Non supporté', "La géolocalisation n'est pas supportée par votre navigateur.", 'warning');
                }
                return;
            }

            if (global.Swal) {
                global.Swal.fire({
                    title: 'Localisation',
                    text: 'Récupération de votre position...',
                    allowOutsideClick: false,
                    didOpen: () => {
                        global.Swal.showLoading();
                    }
                });
            }

            navigator.geolocation.getCurrentPosition(position => {
                const lat = position.coords.latitude;
                const lng = position.coords.longitude;

                fetch(`https://nominatim.openstreetmap.org/reverse?format=json&lat=${lat}&lon=${lng}&zoom=18&addressdetails=1`)
                    .then(response => response.json())
                    .then(data => {
                        localisationInput.value = data.display_name || `${lat}, ${lng}`;
                        if (global.Swal) {
                            global.Swal.close();
                        }
                        mettreAJourApercu();
                    })
                    .catch(error => {
                        console.error('Erreur de géocodage:', error);
                        localisationInput.value = `${lat}, ${lng}`;
                        if (global.Swal) {
                            global.Swal.close();
                        }
                        mettreAJourApercu();
                    });
            }, error => {
                if (global.Swal) {
                    global.Swal.fire('Erreur', `Impossible de récupérer votre position: ${error.message}`, 'error');
                }
            });
        }

        function rechercherLocalisations(query) {
            return fetch(`https://nominatim.openstreetmap.org/search?format=json&q=${encodeURIComponent(query)}&countrycodes=CI&limit=5`)
                .then(response => response.json())
                .then(data => data.map(result => result.display_name))
                .catch(error => {
                    console.error('Erreur lors de la recherche de localisations :', error);
                    return [];
                });
        }

        function mettreAJourSuggestions() {
            const localisationInput = document.getElementById('localisation-client');
            const localisationsList = document.getElementById('localisations-list');

            if (!localisationInput || !localisationsList) {
                return;
            }

            const query = localisationInput.value.trim();
            if (query.length < 3) {
                localisationsList.innerHTML = '';
                return;
            }

            rechercherLocalisations(query).then(suggestions => {
                localisationsList.innerHTML = '';
                suggestions.forEach(suggestion => {
                    const option = document.createElement('option');
                    option.value = suggestion;
                    localisationsList.appendChild(option);
                });
            });
        }

        function ensureHiddenField(name, value) {
            let input = document.querySelector(`input[name="${name}"]`);
            if (!input) {
                const formClient = document.getElementById('form-client');
                if (!formClient) {
                    return null;
                }
                input = document.createElement('input');
                input.type = 'hidden';
                input.name = name;
                formClient.appendChild(input);
            }
            input.value = value != null ? value : '';
            return input;
        }

        function createOuvrageFormFromTemplate() {
            if (!initialOuvrageTemplate) {
                const firstForm = document.querySelector('.form-ouvrage');
                if (firstForm) {
                    initialOuvrageTemplate = firstForm.cloneNode(true);
                }
            }

            if (!initialOuvrageTemplate) {
                return null;
            }

            const form = initialOuvrageTemplate.cloneNode(true);
            form.querySelectorAll('.photo-container').forEach(container => {
                container.innerHTML = '';
            });
            form.querySelectorAll('img').forEach(img => img.remove());
            form.querySelectorAll('input, textarea').forEach(input => {
                if (input.type === 'file') {
                    input.value = '';
                } else if (input.type === 'checkbox' || input.type === 'radio') {
                    input.checked = false;
                } else {
                    input.value = '';
                }
                input.classList.remove('is-invalid');
            });

            return form;
        }

        function configureOuvrageForm(form, index, ouvrageData = {}) {
            const formIndex = index + 1;
            const ouvrageId = ouvrageData.id || '';
            const ouvrageKey = ouvrageId ? String(ouvrageId) : (ouvrageData.temp_key || `index_${formIndex}`);

            form.id = `form-ouvrage-${formIndex}`;
            form.dataset.ouvrageId = ouvrageId;
            form.dataset.ouvrageKey = ouvrageKey;

            let hiddenInput = form.querySelector('input[name="ouvrage_id"]');
            if (!hiddenInput) {
                hiddenInput = document.createElement('input');
                hiddenInput.type = 'hidden';
                hiddenInput.name = 'ouvrage_id';
                form.prepend(hiddenInput);
            }
            hiddenInput.value = ouvrageId;

            form.querySelectorAll('[id]').forEach(el => {
                const baseId = el.id.replace(/-\d+$/, '');
                el.id = `${baseId}-${formIndex}`;
            });
            form.querySelectorAll('[for]').forEach(label => {
                const currentFor = label.getAttribute('for');
                if (!currentFor) {
                    return;
                }
                const baseFor = currentFor.replace(/-\d+$/, '');
                label.setAttribute('for', `${baseFor}-${formIndex}`);
            });

            const typeField = form.querySelector('[id^="type-ouvrage-"]');
            if (typeField) {
                typeField.value = ouvrageData.type_ouvrage || '';
            }

            const designationField = form.querySelector('[id^="designation_ouvrage-"]');
            if (designationField) {
                designationField.value = ouvrageData.designation_ouvrage || '';
            }

            const nombreField = form.querySelector('[id^="nombre-"]');
            if (nombreField) {
                nombreField.value = ouvrageData.nombre != null ? ouvrageData.nombre : '';
            }

            const longueurField = form.querySelector('[id^="longueur-"]');
            if (longueurField) {
                longueurField.value = ouvrageData.longueur != null ? ouvrageData.longueur : '';
            }

            const largeurField = form.querySelector('[id^="largeur-"]');
            if (largeurField) {
                largeurField.value = ouvrageData.largeur != null ? ouvrageData.largeur : '';
            }

            const hauteurField = form.querySelector('[id^="hauteur-"]');
            if (hauteurField) {
                hauteurField.value = ouvrageData.hauteur != null ? ouvrageData.hauteur : '';
            }

            const observationField = form.querySelector('[id^="observation-ouvrage-"]');
            if (observationField) {
                observationField.value = ouvrageData.observation || '';
            }

            const fileInput = form.querySelector('.form-photos input[type="file"]');
            if (fileInput) {
                fileInput.id = `photo-file-${formIndex}`;
                fileInput.name = `photo-${formIndex}`;
                fileInput.dataset.ouvrageKey = ouvrageKey;
                fileInput.value = '';
                connecterInputPhoto(fileInput);
            }

            const photoContainer = form.querySelector('.photo-container');
            if (photoContainer) {
                photoContainer.id = `photo-container-${formIndex}`;
                photoContainer.dataset.ouvrageKey = ouvrageKey;
                photoContainer.innerHTML = '';
                (ouvrageData.photos || []).forEach((photo, photoIndex) => {
                    const img = document.createElement('img');
                    img.src = photo.chemin_fichier;
                    img.classList.add('img-thumbnail', 'mb-2', 'object-fit-cover');
                    img.dataset.photoId = photo.id || '';
                    img.dataset.photoKey = photo.temp_key || `${ouvrageKey}_photo_${photoIndex}`;
                    img.dataset.ouvrageKey = ouvrageKey;
                    img.dataset.action = 'confirm-photo-removal';
                    photoContainer.appendChild(img);
                });
            }

            const deleteButton = form.querySelector('[data-action="remove-ouvrage"]');
            if (deleteButton) {
                deleteButton.dataset.ouvrageId = ouvrageId || 0;
                const shouldHide = !ouvrageId && formIndex === 1;
                deleteButton.classList.toggle('remove-ouvrage-hidden', shouldHide);
                deleteButton.style.removeProperty('display');
            }
        }

        function updateOuvrageCounter() {
            const count = document.querySelectorAll('.form-ouvrage').length;
            const counter = document.getElementById('nombre-ouvrages');
            if (counter) {
                counter.textContent = `Ouvrage(s) créés: ${count}`;
            }
            dispatchOuvragesUpdated(count);
        }

        function dispatchOuvragesUpdated(count) {
            if (!document) {
                return;
            }
            try {
                const event = new CustomEvent('dym:rapport-form:ouvrages-updated', {
                    detail: { count }
                });
                document.dispatchEvent(event);
            } catch (error) {
                console.error('Erreur lors de la diffusion de l\'événement ouvrages mis à jour:', error);
            }
        }

        function renderOuvrages(ouvragesData) {
            const container = document.getElementById('form-ouvrages');
            if (!container) {
                return;
            }

            container.innerHTML = '';

            if (!Array.isArray(ouvragesData) || ouvragesData.length === 0) {
                const form = createOuvrageFormFromTemplate();
                if (form) {
                    configureOuvrageForm(form, 0, {});
                    container.appendChild(form);
                    currentOuvrageCount = 1;
                }
                initialiserInputsPhotos();
                updateOuvrageCounter();
                return;
            }

            ouvragesData.forEach((ouvrage, index) => {
                const form = createOuvrageFormFromTemplate();
                if (!form) {
                    return;
                }
                configureOuvrageForm(form, index, ouvrage);
                container.appendChild(form);
            });

            currentOuvrageCount = ouvragesData.length;
            initialiserInputsPhotos();
            updateOuvrageCounter();
        }

        function renderActeurs(acteursData, fallbackName = '') {
            const container = document.getElementById('acteurs-container');
            if (!container) {
                return;
            }

            const rows = Array.from(container.querySelectorAll('.acteur-row'));
            const principalRow = rows.shift();
            rows.forEach(row => row.remove());

            const acteurs = Array.isArray(acteursData) && acteursData.length > 0
                ? acteursData
                : [{ nom: fallbackName }];

            if (principalRow) {
                const principalInput = principalRow.querySelector('input[name="acteur_nom[]"]');
                if (principalInput) {
                    principalInput.value = acteurs[0] && (acteurs[0].nom || acteurs[0]) || fallbackName || '';
                }
            }

            for (let i = 1; i < acteurs.length; i += 1) {
                ajouterActeur();
                const allRows = container.querySelectorAll('.acteur-row');
                const currentRow = allRows[allRows.length - 1];
                const input = currentRow ? currentRow.querySelector('input[name="acteur_nom[]"]') : null;
                if (input) {
                    input.value = acteurs[i].nom || acteurs[i];
                }
            }
        }

        function applyPersistedData(payload, options = {}) {
            if (!payload) {
                return;
            }

            const { overwriteFields = false } = options;
            const rapport = payload.rapport || {};
            const client = payload.client || {};
            const ouvrages = Array.isArray(payload.ouvrages) ? payload.ouvrages : [];

            if (rapport.id) {
                ensureHiddenField('rapport_id', rapport.id);
            }
            if (rapport.code_projet) {
                ensureHiddenField('code_projet', rapport.code_projet);
            }
            if (client.id) {
                ensureHiddenField('client_id', client.id);
            }

            const codeProjetPreview = document.getElementById('preview-code-projet');
            if (codeProjetPreview) {
                codeProjetPreview.textContent = rapport.code_projet || '';
            }

            renderOuvrages(ouvrages);

            if (overwriteFields) {
                const nomInput = document.getElementById('nom-client');
                if (nomInput) {
                    nomInput.value = client.nom_client || '';
                }

                const telInput = document.getElementById('telephone-client');
                if (telInput) {
                    telInput.value = client.telephone || '';
                }

                const emailInput = document.getElementById('email-client');
                if (emailInput) {
                    emailInput.value = client.email || '';
                }

                const localisationInput = document.getElementById('localisation-client');
                if (localisationInput) {
                    localisationInput.value = client.localisation || '';
                }

                const enChantierCheckbox = document.getElementById('en-chantier');
                if (enChantierCheckbox) {
                    enChantierCheckbox.checked = !!client.en_chantier;
                }

                const habitationCheckbox = document.getElementById('habitation');
                if (habitationCheckbox) {
                    habitationCheckbox.checked = !!client.habitation;
                }

                if (rapport.niveau_projet) {
                    const tailleRadio = document.querySelector(`input[name="taille_projet"][value="${rapport.niveau_projet}"]`);
                    if (tailleRadio) {
                        tailleRadio.checked = true;
                    }
                }

                renderActeurs(payload.acteurs || [], client.nom_client || '');
            }

            mettreAJourApercu();
        }

        function populateFromData(payload) {
            applyPersistedData(payload, { overwriteFields: true });
        }

        function collectClientData() {
            const clientIdInput = document.querySelector('input[name="client_id"]');
            const acteurs = [];
            document.querySelectorAll('input[name="acteur_nom[]"]').forEach(input => {
                if (input.value.trim()) {
                    acteurs.push(input.value.trim());
                }
            });

            return {
                id: clientIdInput ? clientIdInput.value : '',
                nom_acteur: acteurs.length > 0 ? acteurs[0] : '',
                nom_client: document.getElementById('nom-client')?.value || '',
                telephone: document.getElementById('telephone-client')?.value || '',
                email: document.getElementById('email-client')?.value || '',
                localisation: document.getElementById('localisation-client')?.value || '',
                en_chantier: document.getElementById('en-chantier')?.checked ? 1 : 0,
                habitation: document.getElementById('habitation')?.checked ? 1 : 0,
                autre: document.getElementById('autres')?.checked ? 1 : 0,
                autreDetails: document.getElementById('autres-text')?.value || '',
                acteurs
            };
        }

        function collectOuvragesData() {
            const ouvrages = [];
            document.querySelectorAll('.form-ouvrage').forEach((form, index) => {
                const ouvrageIdInput = form.querySelector('input[name="ouvrage_id"]');
                const ouvrageId = ouvrageIdInput ? parseInt(ouvrageIdInput.value, 10) || 0 : 0;

                const typeOuvrageElement = form.querySelector('[id^="type-ouvrage-"]');
                const designationOuvrageElement = form.querySelector('[id^="designation_ouvrage-"]');
                const nombreElement = form.querySelector('[id^="nombre-"]');
                const longueurElement = form.querySelector('[id^="longueur-"]');
                const largeurElement = form.querySelector('[id^="largeur-"]');
                const hauteurElement = form.querySelector('[id^="hauteur-"]');
                const observationElement = form.querySelector('[id^="observation-ouvrage-"]');

                if (!typeOuvrageElement || !designationOuvrageElement) {
                    console.error(`Ouvrage #${index + 1}: Éléments de base manquants`);
                    return;
                }

                const ouvrageKey = getOuvrageKey(form) || `index_${index + 1}`;
                form.dataset.ouvrageKey = ouvrageKey;

                const photos = [];
                const photoContainer = form.querySelector('.photo-container');
                if (photoContainer) {
                    Array.from(photoContainer.querySelectorAll('img')).forEach((img, photoIndex) => {
                        if (!img.dataset.photoKey) {
                            img.dataset.photoKey = `${ouvrageKey}_photo_${photoIndex}`;
                        }
                        const photoId = parseInt(img.dataset.photoId || '0', 10) || 0;
                        const source = img.src || '';
                        photos.push({
                            id: photoId,
                            temp_key: img.dataset.photoKey,
                            data: !photoId && source.startsWith('data:image') ? source : null
                        });
                    });
                }

                ouvrages.push({
                    id: ouvrageId,
                    temp_key: ouvrageKey,
                    type_ouvrage: typeOuvrageElement.value.trim() || '',
                    designation_ouvrage: designationOuvrageElement.value.trim() || '',
                    nombre: nombreElement ? (nombreElement.value.trim() || '0') : '0',
                    longueur: longueurElement ? (longueurElement.value.trim() || '0') : '0',
                    largeur: largeurElement ? (largeurElement.value.trim() || '0') : '0',
                    hauteur: hauteurElement ? (hauteurElement.value.trim() || '0') : '0',
                    observation: observationElement ? (observationElement.value.trim() || '') : '',
                    photos
                });
            });
            return ouvrages;
        }

        function getParameterByName(name, url = global.location ? global.location.href : '') {
            name = name.replace(/[\[\]]/g, '\\$&');
            const regex = new RegExp('[?&]' + name + '(=([^&#]*)|&|#|$)');
            const results = regex.exec(url);
            if (!results) {
                return null;
            }
            if (!results[2]) {
                return '';
            }
            return decodeURIComponent(results[2].replace(/\+/g, ' '));
        }

        function getOuvrageKey(form) {
            if (!form) {
                return '';
            }
            if (form.dataset.ouvrageKey) {
                return form.dataset.ouvrageKey;
            }
            const hidden = form.querySelector('input[name="ouvrage_id"]');
            if (hidden && hidden.value) {
                form.dataset.ouvrageKey = hidden.value;
                return hidden.value;
            }
            const match = form.id && form.id.match(/form-ouvrage-(.+)$/);
            if (match && match[1]) {
                form.dataset.ouvrageKey = match[1];
                return match[1];
            }
            return '';
        }

        function genererRapportPDF() {
            if (typeof global.genererRapportPDF === 'function') {
                global.genererRapportPDF();
                return;
            }

            if (global.Swal) {
                global.Swal.fire({
                    title: 'Information',
                    text: 'La fonctionnalité de génération de PDF est momentanément indisponible.',
                    icon: 'info'
                });
            }
        }

        return {
            init,
            nextStep,
            prevStep,
            validerEtape1,
            validerEtape2Et3,
            mettreAJourApercu,
            collectClientData,
            collectOuvragesData,
            applyPersistedData,
            populateFromData,
            getParameterByName,
            convertirEnMajuscules,
            formatTelephone,
            recupererPosition,
            genererRapportPDF,
            ajouterOuvrage,
            ajouterOuvrageForm: ajouterOuvrage,
            connecterInputPhoto,
            initialiserInputsPhotos,
            handlePhotoInputChange: afficherPhotosOptimisee,
            previewPhotos: afficherPhotosOptimisee,
            confirmerSuppressionOuvrage,
            removeOuvrageForm,
            updateOuvrageCounter
        };
    })();

    DYM.RapportForm = RapportForm;
})(window, document);