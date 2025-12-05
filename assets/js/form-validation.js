/**
 * form-validation.js - Validation du formulaire et navigation entre les étapes
 * Version modifiée pour éviter les conflits avec ouvrage-management.js
 */

(function (window) {
    window.DYM = window.DYM || {};
    const DYM = window.DYM;

    DYM.FormValidation = {
        // État de la navigation
        currentStep: 1,
        totalSteps: 3,

        // Initialisation
        init: function () {
            console.log("Initialisation de la validation de formulaire");

            this.updateProgressBar();
            this.setupEventListeners();
        },

        // Configuration des écouteurs d'événements
        setupEventListeners: function () {
            // Champ Nom Client
            const nomClientInput = document.getElementById('nom-client');
            if (nomClientInput) {
                nomClientInput.addEventListener('input', function () {
                    DYM.FormValidation.convertirEnMajuscules(this);
                });
            }

            // Champ Localisation
            const localisationInput = document.getElementById('localisation-client');
            if (localisationInput) {
                localisationInput.addEventListener('input', DYM.FormValidation.mettreAJourSuggestions);
            }

            // Checkbox "Autres"
            const autresCheckbox = document.getElementById('autres');
            const autresContainer = document.getElementById('autres-container');
            if (autresCheckbox && autresContainer) {
                autresCheckbox.addEventListener('change', function () {
                    autresContainer.classList.toggle('d-none', !this.checked);
                });
            }

            // Bouton de géolocalisation
            const btnLocalisation = document.getElementById('btn-localisation');
            if (btnLocalisation) {
                btnLocalisation.addEventListener('click', DYM.FormValidation.recupererPosition);
            }

            // SUPPRIMÉ: Le bouton d'ajout d'acteur est maintenant géré dans rapport-form.js
            // via la délégation d'événements (data-action="add-acteur")

            // Supprimer les classes d'invalidité
            document.querySelectorAll('.is-invalid').forEach(el => {
                el.classList.remove('is-invalid');
            });

            // Masquer les messages d'erreur
            document.querySelectorAll('.invalid-feedback').forEach(el => {
                el.style.display = 'none';
            });
        },

        // Fonctions de navigation
        showStep: function (step) {
            document.querySelectorAll('.step').forEach((el, index) => {
                el.classList.toggle('active', index + 1 === step);
            });

            this.updateProgressBar();

            if (step === 3) {
                this.mettreAJourApercu();
            }

            this.updateIcons(step);
        },

        nextStep: function () {
            if (this.currentStep < this.totalSteps) {
                this.currentStep++;
                this.showStep(this.currentStep);
            }
        },

        prevStep: function () {
            if (this.currentStep > 1) {
                this.currentStep--;
                this.showStep(this.currentStep);
            }
        },

        // Mise à jour de la barre de progression
        updateProgressBar: function () {
            const progressBar = document.getElementById('progress-bar');
            if (!progressBar) return;

            const progress = (this.currentStep / this.totalSteps) * 100;

            // Mise à jour de la largeur et du texte
            progressBar.style.width = `${progress}%`;

            // Mise à jour de l'icône et du texte
            const stepDetails = [
                {
                    icon: 'fas fa-user-check',
                    text: 'Étape 1/3 : Informations Client'
                },
                {
                    icon: 'fas fa-clipboard-list',
                    text: 'Étape 2/3 : Informations Ouvrage et Photos'
                },
                {
                    icon: 'fas fa-file-pdf',
                    text: 'Étape 3/3 : Aperçu Rapport'
                }
            ];

            const stepInfo = stepDetails[this.currentStep - 1];
            progressBar.innerHTML = `<i class="${stepInfo.icon} me-2"></i> ${stepInfo.text}`;

            // Mise à jour de la couleur
            progressBar.className = `progress-bar d-flex align-items-center`;
            switch (this.currentStep) {
                case 1:
                    progressBar.classList.add('bg-success');
                    break;
                case 2:
                    progressBar.classList.add('bg-warning');
                    break;
                case 3:
                    progressBar.classList.add('bg-info');
                    break;
                default:
                    progressBar.classList.add('bg-secondary');
                    break;
            }

            // Mise à jour des icônes
            this.updateIcons(this.currentStep);
        },

        // Mise à jour des icônes
        updateIcons: function (step) {
            // Réinitialiser toutes les icônes
            document.querySelectorAll('.step-item i').forEach(icon => {
                icon.classList.remove('active');
                icon.style.color = '#888';
            });

            // Activer les icônes de l'étape actuelle
            const stepItems = document.querySelectorAll('.step-item');
            if (stepItems.length >= step) {
                const activeStepItem = stepItems[step - 1];
                const activeIcons = activeStepItem.querySelectorAll('i');
                const progressBar = document.getElementById('progress-bar');

                if (progressBar) {
                    const activeColor = window.getComputedStyle(progressBar).backgroundColor;

                    activeIcons.forEach(icon => {
                        icon.classList.add('active');
                        icon.style.color = activeColor;
                    });
                }
            }
        },

        // Validation des formulaires
        validerEtape1: function () {
            // Validation des acteurs
            if (!this.validerActeurs()) {
                if (typeof Swal !== 'undefined') {
                    Swal.fire({
                        title: 'Attention',
                        text: 'Veuillez remplir correctement les informations des acteurs.',
                        icon: 'warning',
                        confirmButtonText: 'Ok'
                    });
                } else {
                    alert('Veuillez remplir correctement les informations des acteurs.');
                }
                return false;
            }

            const form = document.getElementById('form-client');
            if (!form) return false;

            const requiredFields = ['nom-client', 'telephone-client', 'localisation-client'];
            let allValid = true;

            requiredFields.forEach(field => {
                const input = document.getElementById(field);
                if (input && !input.value.trim()) {
                    allValid = false;
                    input.classList.add('is-invalid');
                } else if (input) {
                    input.classList.remove('is-invalid');
                }
            });

            // Vérification du téléphone
            const telephoneInput = document.getElementById('telephone-client');
            if (telephoneInput) {
                const telephone = telephoneInput.value.replace(/\s+/g, '');
                if (telephone.length !== 10) {
                    allValid = false;
                    telephoneInput.classList.add('is-invalid');
                }
            }

            // Vérification du champ "autres"
            const autresCheckbox = document.getElementById('autres');
            const autresText = document.getElementById('autres-text');
            if (autresCheckbox && autresText && autresCheckbox.checked && !autresText.value.trim()) {
                allValid = false;
                autresText.classList.add('is-invalid');
            }

            if (allValid) {
                this.nextStep();
            } else {
                if (typeof Swal !== 'undefined') {
                    Swal.fire({
                        title: 'Attention',
                        text: 'Veuillez remplir tous les champs requis correctement.',
                        icon: 'warning',
                        confirmButtonText: 'Ok'
                    });
                } else {
                    alert('Veuillez remplir tous les champs requis correctement.');
                }
            }
        },

        validerEtape2Et3: function () {
            const forms = document.querySelectorAll('.form-ouvrage');
            let allValid = true;

            forms.forEach(form => {
                if (!this.validateForm(form)) {
                    allValid = false;
                }
            });

            if (allValid) {
                this.nextStep();
            } else {
                if (typeof Swal !== 'undefined') {
                    Swal.fire({
                        title: 'Attention',
                        text: 'Veuillez compléter tous les champs requis et ajouter des photos.',
                        icon: 'warning',
                        confirmButtonText: 'Ok'
                    });
                } else {
                    alert('Veuillez compléter tous les champs requis et ajouter des photos.');
                }
            }
        },

        validateForm: function (form) {
            let valid = true;

            // Vérifier les champs requis
            form.querySelectorAll('[required]').forEach(field => {
                if (!field.value.trim()) {
                    field.classList.add('is-invalid');
                    valid = false;
                } else {
                    field.classList.remove('is-invalid');
                }
            });

            // Vérifier les photos
            const photoContainer = form.querySelector('.form-photos div[id^="photo-container-"]');
            if (photoContainer) {
                const photos = photoContainer.querySelectorAll('img');
                if (photos.length === 0) {
                    valid = false;

                    // Ajouter un indicateur d'erreur
                    const fileInput = form.querySelector('.form-photos input[type="file"]');
                    if (fileInput) {
                        fileInput.classList.add('is-invalid');

                        // Ajouter un message d'erreur
                        let errorMsg = form.querySelector('.photo-error-message');
                        if (!errorMsg) {
                            errorMsg = document.createElement('div');
                            errorMsg.className = 'invalid-feedback photo-error-message';
                            errorMsg.textContent = 'Veuillez ajouter au moins une photo.';
                            fileInput.parentNode.appendChild(errorMsg);
                        }
                    }
                } else {
                    // Supprimer l'indicateur d'erreur
                    const fileInput = form.querySelector('.form-photos input[type="file"]');
                    if (fileInput) {
                        fileInput.classList.remove('is-invalid');

                        const errorMsg = form.querySelector('.photo-error-message');
                        if (errorMsg) {
                            errorMsg.remove();
                        }
                    }
                }
            }

            return valid;
        },

        // Fonction pour ajouter un acteur
        ajouterActeur: function () {
            console.log("Ajout d'un nouvel acteur");

            // Récupérer le conteneur
            const container = document.getElementById('acteurs-container');
            if (!container) return;

            // Cloner le premier acteur
            const nouveauRow = container.querySelector('.acteur-row').cloneNode(true);

            // Réinitialiser les valeurs
            nouveauRow.querySelectorAll('input').forEach(input => {
                input.value = '';
                input.classList.remove('is-invalid');

                // Animation
                input.style.opacity = '0';
                input.style.transform = 'translateY(10px)';
                input.style.transition = 'opacity 0.3s, transform 0.3s';
            });

            // Modifier le label
            const label = nouveauRow.querySelector('label');
            if (label) {
                label.textContent = "Nom de l'acteur secondaire";

                // Supprimer l'étoile obligatoire
                const spanRequired = label.querySelector('.text-danger');
                if (spanRequired) {
                    spanRequired.remove();
                }
            }

            // Supprimer le required
            const input = nouveauRow.querySelector('input');
            if (input) {
                input.removeAttribute('required');
                input.classList.remove('is-invalid');
            }

            // Supprimer les messages d'erreur
            const feedback = nouveauRow.querySelector('.invalid-feedback');
            if (feedback) {
                feedback.textContent = "Ce champ est facultatif mais recommandé.";
            }

            // Ajouter un bouton de suppression
            const supprimerBtn = document.createElement('button');
            supprimerBtn.type = 'button';
            supprimerBtn.className = 'btn btn-danger btn-sm mt-2';
            supprimerBtn.innerHTML = '<i class="fas fa-trash"></i> Supprimer';
            supprimerBtn.onclick = function () {
                // Animation de suppression
                nouveauRow.style.opacity = '0';
                nouveauRow.style.transform = 'translateY(-10px)';
                // Supprimer après l'animation
                setTimeout(() => {
                    container.removeChild(nouveauRow);
                }, 300);
            };

            // Supprimer les boutons de suppression existants
            const existingSupprBtn = nouveauRow.querySelector('.btn-danger');
            if (existingSupprBtn) {
                existingSupprBtn.remove();
            }

            // Ajouter le bouton de suppression
            nouveauRow.appendChild(supprimerBtn);

            // Ajouter la nouvelle ligne
            container.appendChild(nouveauRow);

            // Animation d'apparition
            setTimeout(() => {
                nouveauRow.querySelectorAll('input').forEach(input => {
                    input.style.opacity = '1';
                    input.style.transform = 'translateY(0)';
                });
            }, 10);

            console.log("Nouvel acteur ajouté");
        },

        // Validation des acteurs
        validerActeurs: function () {
            const acteurRows = document.querySelectorAll('.acteur-row');
            let valide = true;

            // Vérifier seulement l'acteur principal (premier)
            const acteurPrincipal = acteurRows[0];
            if (acteurPrincipal) {
                const nomInput = acteurPrincipal.querySelector('input[name="acteur_nom[]"]');

                if (nomInput && !nomInput.value.trim()) {
                    nomInput.classList.add('is-invalid');
                    valide = false;
                } else if (nomInput) {
                    nomInput.classList.remove('is-invalid');
                }
            }

            // Pas de validation pour les acteurs secondaires
            for (let i = 1; i < acteurRows.length; i++) {
                const nomInput = acteurRows[i].querySelector('input[name="acteur_nom[]"]');
                if (nomInput) {
                    nomInput.classList.remove('is-invalid');
                }
            }

            return valide;
        },

        // Fonction pour mettre le texte en majuscules
        convertirEnMajuscules: function (input) {
            input.value = input.value.toUpperCase();
        },

        // Géolocalisation
        recupererPosition: function () {
            if (navigator.geolocation) {
                navigator.geolocation.getCurrentPosition(
                    function (position) {
                        // Récupérer les coordonnées
                        const latitude = position.coords.latitude;
                        const longitude = position.coords.longitude;

                        // Géocodage inverse avec Nominatim
                        fetch(`https://nominatim.openstreetmap.org/reverse?format=json&lat=${latitude}&lon=${longitude}`)
                            .then(response => response.json())
                            .then(data => {
                                // Extraire les informations d'adresse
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
                    function (error) {
                        console.error('Erreur de géolocalisation:', error);

                        // Messages d'erreur spécifiques
                        switch (error.code) {
                            case error.PERMISSION_DENIED:
                                alert("L'accès à la géolocalisation a été refusé. Veuillez entrer manuellement.");
                                break;
                            case error.POSITION_UNAVAILABLE:
                                alert("La localisation n'a pas pu être déterminée. Veuillez entrer manuellement.");
                                break;
                            case error.TIMEOUT:
                                alert("La requête de géolocalisation a expiré. Veuillez réessayer.");
                                break;
                            default:
                                alert("Une erreur inconnue s'est produite. Veuillez entrer manuellement.");
                                break;
                        }
                    }
                );
            } else {
                alert("La géolocalisation n'est pas prise en charge par ce navigateur.");
            }
        },

        // Mise à jour des suggestions de localisation
        mettreAJourSuggestions: function () {
            // Cette fonction peut être développée pour ajouter des suggestions
            console.log("Mise à jour des suggestions de localisation");
        },

        // Activation/désactivation du champ "autres"
        toggleTextField: function () {
            const autresCheckbox = document.getElementById('autres');
            const autresContainer = document.getElementById('autres-container');

            if (autresCheckbox && autresContainer) {
                autresContainer.classList.toggle('d-none', !autresCheckbox.checked);
            }
        },

        // Mise à jour de l'aperçu du rapport
        mettreAJourApercu: function () {
            console.log("Mise à jour de l'aperçu du rapport");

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
                    const photoContainer = form.querySelector('div[id^="photo-container-"]');

                    if (photoContainer) {
                        const photos = photoContainer.querySelectorAll('img');
                        if (photos.length > 0) {
                            // Titre de la section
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

                // Message si aucune photo
                if (previewPhotosContainer.childElementCount === 0) {
                    previewPhotosContainer.innerHTML = '<div class="col-12 text-center"><p class="text-muted">Aucune photo disponible</p></div>';
                }
            }

            console.log("Aperçu mis à jour avec succès");
        }
    };

    // Exposer les fonctions pour une utilisation globale
    window.validerEtape1 = function () {
        return DYM.FormValidation.validerEtape1();
    };
    window.validerEtape2Et3 = function () {
        return DYM.FormValidation.validerEtape2Et3();
    };
    window.prevStep = function () {
        return DYM.FormValidation.prevStep();
    };
    window.goToStep = function (stepId) {
        DYM.FormValidation.currentStep = stepId === 'step-1' ? 1 : stepId === 'step-2-3' ? 2 : 3;
        DYM.FormValidation.showStep(DYM.FormValidation.currentStep);
    };
    window.ajouterActeur = function () {
        return DYM.FormValidation.ajouterActeur();
    };
    window.toggleTextField = function () {
        return DYM.FormValidation.toggleTextField();
    };
    window.recupererPosition = function () {
        return DYM.FormValidation.recupererPosition();
    };
    window.mettreAJourSuggestions = function () {
        return DYM.FormValidation.mettreAJourSuggestions();
    };
    window.convertirEnMajuscules = function (input) {
        return DYM.FormValidation.convertirEnMajuscules(input);
    };
    window.mettreAJourApercu = function () {
        return DYM.FormValidation.mettreAJourApercu();
    };
    window.validerActeurs = function () {
        return DYM.FormValidation.validerActeurs();
    };

    // Initialisation au chargement de la page
    document.addEventListener('DOMContentLoaded', function () {
        DYM.FormValidation.init();
    });
})(window);
