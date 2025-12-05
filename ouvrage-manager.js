/**
 * Gestionnaire amélioré des formulaires d'ouvrages
 */
class OuvrageManager {
    constructor() {
        this.ouvrageCount = 1;
    }

    addOuvrage() {
        // Valider le dernier formulaire
        const forms = document.querySelectorAll('.form-ouvrage');
        const lastForm = forms[forms.length - 1];

        if (!lastForm || !this.validateForm(lastForm)) {
            if (typeof Swal !== 'undefined') {
                Swal.fire({
                    title: 'Attention',
                    text: "Veuillez compléter les informations et ajouter une photo avant d'ajouter un nouvel ouvrage.",
                    icon: 'warning',
                    confirmButtonText: 'Ok'
                });
            } else {
                alert("Veuillez compléter les informations et ajouter une photo avant d'ajouter un nouvel ouvrage.");
            }
            return;
        }

        // Créer un nouveau formulaire
        this.ouvrageCount++;
        this.createNewForm(lastForm);
    }

    createNewForm(lastForm) {
        const newForm = lastForm.cloneNode(true);
        newForm.id = `form-ouvrage-${this.ouvrageCount}`;

        // Réinitialiser les champs
        newForm.querySelectorAll('input, textarea, select').forEach(input => {
            if (input.type === "file") {
                input.value = '';
                const newId = `photo-${this.ouvrageCount}`;
                input.id = newId;
                input.name = newId;
                input.setAttribute('onchange', `afficherPhotosOptimisee(event, ${this.ouvrageCount})`);
            } else if (input.type === "checkbox" || input.type === "radio") {
                input.checked = false;
            } else {
                input.value = '';
            }
            input.classList.remove('is-invalid');
        });

        // Réinitialiser le conteneur des photos
        const photoContainer = newForm.querySelector('.form-photos div[id^="photo-container"]');
        if (photoContainer) {
            photoContainer.innerHTML = '';
            photoContainer.id = `photo-container-${this.ouvrageCount}`;
        }

        // Supprimer les messages d'erreur
        newForm.querySelectorAll('.invalid-feedback, .photo-error-message').forEach(el => {
            el.remove();
        });

        // Mettre à jour les IDs et labels
        this.updateIds(newForm);

        // Configurer le bouton de suppression
        const deleteButton = newForm.querySelector('.remove-ouvrage');
        if (deleteButton) {
            deleteButton.style.display = 'block';
            deleteButton.setAttribute('onclick', 'ouvrageManager.removeOuvrage(this)');
        }

        // Animation d'ajout
        newForm.style.opacity = '0';
        newForm.style.transform = 'translateY(20px)';
        newForm.style.transition = 'opacity 0.3s ease, transform 0.3s ease';

        // Ajouter au DOM
        document.getElementById('form-ouvrages').appendChild(newForm);

        // Mettre à jour le compteur
        document.getElementById('nombre-ouvrages').textContent = `Ouvrage(s) créés: ${this.ouvrageCount}`;

        // Animer l'apparition
        setTimeout(() => {
            newForm.style.opacity = '1';
            newForm.style.transform = 'translateY(0)';
        }, 10);

        // Faire défiler jusqu'au nouveau formulaire
        newForm.scrollIntoView({ behavior: 'smooth', block: 'start' });
    }

    updateIds(form) {
        form.querySelectorAll('[id], [for]').forEach(el => {
            if (el.id) {
                const baseId = el.id.replace(/-\d+$/, '');
                el.id = `${baseId}-${this.ouvrageCount}`;
            }
            if (el.hasAttribute('for')) {
                const baseFor = el.getAttribute('for').replace(/-\d+$/, '');
                el.setAttribute('for', `${baseFor}-${this.ouvrageCount}`);
            }
        });

        // Mettre à jour le label des photos
        const photoLabel = form.querySelector('.form-photos label');
        if (photoLabel) {
            photoLabel.setAttribute('for', `photo-${this.ouvrageCount}`);
        }
    }

    removeOuvrage(button) {
        // Confirmation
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
                    this.performRemove(button);
                }
            });
        } else if (confirm('Êtes-vous sûr de vouloir supprimer cet ouvrage ?')) {
            this.performRemove(button);
        }
    }

    performRemove(button) {
        const form = button.closest('.form-ouvrage');
        if (form) {
            // Animation
            form.style.opacity = '0';
            form.style.transform = 'translateY(-20px)';
            form.style.transition = 'opacity 0.3s ease, transform 0.3s ease';

            // Supprimer après l'animation
            setTimeout(() => {
                form.remove();

                // Recalculer le nombre d'ouvrages
                const forms = document.querySelectorAll('.form-ouvrage');
                this.ouvrageCount = forms.length;
                document.getElementById('nombre-ouvrages').textContent = `Ouvrage(s) créés: ${forms.length}`;
            }, 300);
        }
    }

    validateForm(form) {
        let valid = true;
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
        const photos = photoContainer.querySelectorAll('img');
        if (photos.length === 0) {
            valid = false;

            // Ajouter un indicateur visuel pour l'erreur
            const fileInput = form.querySelector('.form-photos input[type="file"]');
            fileInput.classList.add('is-invalid');

            // Ajouter un message d'erreur si absent
            let errorMsg = form.querySelector('.photo-error-message');
            if (!errorMsg) {
                errorMsg = document.createElement('div');
                errorMsg.className = 'invalid-feedback photo-error-message';
                errorMsg.textContent = 'Veuillez ajouter au moins une photo.';
                fileInput.parentNode.appendChild(errorMsg);
            }
        } else {
            // Supprimer l'indicateur d'erreur
            const fileInput = form.querySelector('.form-photos input[type="file"]');
            fileInput.classList.remove('is-invalid');

            const errorMsg = form.querySelector('.photo-error-message');
            if (errorMsg) {
                errorMsg.remove();
            }
        }

        return valid;
    }
}

// Créer l'instance globale
const ouvrageManager = new OuvrageManager();

// Fonction pour compatibilité avec le code existant
function ajouterOuvrage() {
    ouvrageManager.addOuvrage();
}

function removeOuvrage(button) {
    ouvrageManager.removeOuvrage(button);
}