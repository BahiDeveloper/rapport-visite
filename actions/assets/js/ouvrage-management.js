// Gestion des ouvrages
function ajouterOuvrage() {
    // Trouver le dernier formulaire existant
    const forms = document.querySelectorAll('.form-ouvrage');
    const lastForm = forms[forms.length - 1];

    if (!lastForm || !validateForm(lastForm)) {
        // Utiliser SweetAlert2 si disponible, sinon alert standard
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

    currentOuvrageCount++;
    const newForm = lastForm.cloneNode(true);
    newForm.id = `form-ouvrage-${currentOuvrageCount}`;

    // Réinitialiser les champs du formulaire cloné
    newForm.querySelectorAll('input, textarea, select').forEach(input => {
        if (input.type === "file") {
            input.value = '';
            const newId = `photo-${currentOuvrageCount}`;
            input.id = newId;
            input.name = newId;
            input.setAttribute('onchange', `afficherPhotosOptimisee(event, ${currentOuvrageCount})`);
        } else if (input.type === "checkbox" || input.type === "radio") {
            input.checked = false;
        } else {
            input.value = '';
        }
        // Réinitialiser la validation visuelle
        input.classList.remove('is-invalid');
    });

    // Réinitialiser le conteneur des photos
    const photoContainer = newForm.querySelector('.form-photos div[id^="photo-container"]');
    if (photoContainer) {
        photoContainer.innerHTML = '';
        photoContainer.id = `photo-container-${currentOuvrageCount}`;
    }

    // Supprimer tous les messages d'erreur du formulaire cloné
    newForm.querySelectorAll('.invalid-feedback, .photo-error-message').forEach(el => {
        el.remove();
    });

    // Mettre à jour les IDs et les labels des champs
    newForm.querySelectorAll('[id], [for]').forEach(el => {
        if (el.id) {
            // Extraire le suffixe numérique et le remplacer par le nouveau
            const baseId = el.id.replace(/-\d+$/, '');
            el.id = `${baseId}-${currentOuvrageCount}`;
        }
        if (el.hasAttribute('for')) {
            const baseFor = el.getAttribute('for').replace(/-\d+$/, '');
            el.setAttribute('for', `${baseFor}-${currentOuvrageCount}`);
        }
    });

    // Réinitialiser le label des photos
    const photoLabel = newForm.querySelector('.form-photos label');
    if (photoLabel) {
        photoLabel.setAttribute('for', `photo-${currentOuvrageCount}`);
    }

    // Assurer que le bouton de suppression est visible
    const deleteButton = newForm.querySelector('.remove-ouvrage');
    if (deleteButton) {
        deleteButton.style.display = 'block';
        deleteButton.setAttribute('onclick', 'removeOuvrage(this)');
    }

    // Animation pour l'ajout du formulaire
    newForm.style.opacity = '0';
    newForm.style.transform = 'translateY(20px)';
    newForm.style.transition = 'opacity 0.3s ease, transform 0.3s ease';

    // Ajouter le nouveau formulaire au DOM
    document.getElementById('form-ouvrages').appendChild(newForm);

    // Mettre à jour le nombre d'ouvrages
    document.getElementById('nombre-ouvrages').textContent = `Ouvrage(s) créés: ${currentOuvrageCount}`;

    // Déclencher l'animation après l'ajout
    setTimeout(() => {
        newForm.style.opacity = '1';
        newForm.style.transform = 'translateY(0)';
    }, 10);

    // Faire défiler jusqu'au nouveau formulaire
    newForm.scrollIntoView({ behavior: 'smooth', block: 'start' });
}

function removeOuvrage(button) {
    // Confirmation avant suppression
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
}

function performRemove(button) {
    const form = button.closest('.form-ouvrage');
    if (form) {
        // Animation de suppression
        form.style.opacity = '0';
        form.style.transform = 'translateY(-20px)';
        form.style.transition = 'opacity 0.3s ease, transform 0.3s ease';

        // Supprimer après l'animation
        setTimeout(() => {
            form.remove();

            // Recalculer le nombre d'ouvrages
            const forms = document.querySelectorAll('.form-ouvrage');
            currentOuvrageCount = forms.length;
            document.getElementById('nombre-ouvrages').textContent = `Ouvrage(s) créés: ${forms.length}`;
        }, 300);
    }
}

// Version améliorée de l'affichage des photos
function afficherPhotos(event, ouvrageId) {
    const files = event.target.files;
    const photoContainer = document.getElementById(`photo-container-${ouvrageId}`);

    // Vérifier si le conteneur existe
    if (!photoContainer) return;

    // Indicateur de chargement
    photoContainer.innerHTML = '<div class="text-center"><div class="spinner-border text-primary" role="status"></div><p>Traitement des images...</p></div>';

    for (const file of files) {
        if (!file.type.match('image.*')) {
            continue; // Ignorer les fichiers non-image
        }

        const reader = new FileReader();
        reader.onload = function (e) {
            // Supprimer l'indicateur de chargement au premier chargement
            if (photoContainer.querySelector('.spinner-border')) {
                photoContainer.innerHTML = '';
            }

            // Opérations de compression d'image avant affichage
            compressImage(e.target.result, 800, 800, function (compressedImage) {
                // Créer une nouvelle image et la configurer
                const img = document.createElement('img');
                img.src = compressedImage;
                img.classList.add('img-thumbnail', 'mb-2');
                img.dataset.ouvrageIndex = ouvrageId;
                img.style.maxWidth = '150px';
                img.style.maxHeight = '150px';
                img.style.objectFit = 'cover';

                // Ajouter un événement pour supprimer l'image au clic
                img.addEventListener('click', function () {
                    // Confirmation avant suppression
                    if (typeof Swal !== 'undefined') {
                        Swal.fire({
                            title: 'Supprimer cette image ?',
                            showCancelButton: true,
                            confirmButtonColor: '#d33',
                            cancelButtonColor: '#3085d6',
                            confirmButtonText: 'Supprimer',
                            cancelButtonText: 'Annuler'
                        }).then((result) => {
                            if (result.isConfirmed) {
                                photoContainer.removeChild(img);
                            }
                        });
                    } else if (confirm('Supprimer cette image ?')) {
                        photoContainer.removeChild(img);
                    }
                });

                // Ajouter une info-bulle
                img.title = "Cliquez pour supprimer";

                // Ajouter l'image au conteneur
                photoContainer.appendChild(img);

                // Supprimer la classe d'erreur du champ de fichier si au moins une photo est présente
                const fileInput = document.getElementById(`photo-${ouvrageId}`);
                if (fileInput) {
                    fileInput.classList.remove('is-invalid');
                }
                const errorMsg = fileInput.parentNode.querySelector('.photo-error-message');
                if (errorMsg) {
                    errorMsg.remove();
                }
            });
        };
        reader.readAsDataURL(file);
    }
}