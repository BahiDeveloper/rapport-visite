/**
 * ouvrage-manager.js - Gestion des ouvrages dans le formulaire de rapport
 */

// Variable globale pour suivre le nombre d'ouvrages
let currentOuvrageCount = 1;

// Initialisation
document.addEventListener('DOMContentLoaded', function() {
    console.log("Initialisation du gestionnaire d'ouvrages");
    
    // Configurer le bouton d'ajout d'ouvrage
    const addButton = document.getElementById('add_ouvrage');
    if (addButton) {
        addButton.addEventListener('click', function() {
            console.log("Bouton d'ajout d'ouvrage cliqué");
            ajouterOuvrage();
        });
    }
    
    // Mettre à jour le compteur d'ouvrages affiché
    updateOuvrageCounter();
});

// Fonction pour ajouter dynamiquement un nouvel ouvrage au formulaire
function ajouterOuvrage() {
    console.log("Fonction ajouterOuvrage() appelée");
    
    const container = document.getElementById('form-ouvrages');
    if (!container) {
        console.error("Container form-ouvrages non trouvé");
        return;
    }
    
    // Incrémenter le compteur d'ouvrages
    currentOuvrageCount++;
    console.log("Nouvel ouvrage #" + currentOuvrageCount);
    
    // Cloner le premier formulaire d'ouvrage
    const firstForm = document.querySelector('.form-ouvrage');
    if (!firstForm) {
        console.error("Premier formulaire d'ouvrage non trouvé");
        return;
    }
    
    const newForm = firstForm.cloneNode(true);
    
    // Mettre à jour les IDs et noms pour le nouvel ouvrage
    const newId = currentOuvrageCount;
    
    // Mettre à jour l'ID du formulaire
    newForm.id = `form-ouvrage-${newId}`;
    
    // Mettre à jour les attributs des champs
    updateFormFields(newForm, newId);
    
    // Réinitialiser toutes les valeurs
    newForm.querySelectorAll('input, textarea').forEach(field => {
        field.value = '';
    });
    
    // Vider le conteneur de photos
    const photoContainer = newForm.querySelector(`div[id^="photo-container-"]`);
    if (photoContainer) {
        photoContainer.innerHTML = '';
        photoContainer.id = `photo-container-${newId}`;
    }
    
    // Assurer que le bouton de suppression est visible
    const removeBtn = newForm.querySelector('.remove-ouvrage');
    if (removeBtn) {
        removeBtn.style.display = 'block';
    }
    
    // Mise à jour des labels pour les photos
    const photoLabels = newForm.querySelectorAll('label[for^="photo-"]');
    photoLabels.forEach(label => {
        const oldFor = label.getAttribute('for');
        // Créer un ID unique pour éviter les doublons
        const newFor = `photo-file-${newId}`;
        label.setAttribute('for', newFor);
        console.log(`Mise à jour du label: ${oldFor} -> ${newFor}`);
    });
    
    // Mise à jour de l'input de fichier avec un ID unique
    const fileInput = newForm.querySelector('input[type="file"]');
    if (fileInput) {
        // Utiliser un ID différent du name pour éviter les doublons
        fileInput.id = `photo-file-${newId}`;
        fileInput.name = `photo-${newId}`;
        
        // Supprimer les anciens écouteurs d'événements
        const newFileInput = fileInput.cloneNode(true);
        fileInput.parentNode.replaceChild(newFileInput, fileInput);
        
        // Ajouter un nouvel écouteur d'événements
        newFileInput.addEventListener('change', function(event) {
            console.log(`Événement change pour ouvrage ${newId}`);
            afficherPhotosOptimisee(event, newId);
        });
        
        console.log(`Input de fichier mis à jour: ID = ${newFileInput.id}, Name = ${newFileInput.name}`);
    }
    
    // Ajouter le nouvel ouvrage au container
    container.appendChild(newForm);
    
    // Mettre à jour le compteur affiché
    updateOuvrageCounter();
    
    console.log(`Nouvel ouvrage ${newId} ajouté avec succès`);
}

// Fonction pour mettre à jour les champs d'un formulaire d'ouvrage cloné
function updateFormFields(form, newId) {
    // Mettre à jour l'ID du formulaire
    form.id = `form-ouvrage-${newId}`;
    
    // Mettre à jour tous les éléments qui contiennent un index dans leur ID ou name
    form.querySelectorAll('[id], [name]').forEach(element => {
        // Mettre à jour l'ID
        if (element.id) {
            const oldId = element.id;
            const newIdStr = element.id.replace(/-\d+/, `-${newId}`);
            element.id = newIdStr;
            console.log(`Mise à jour de l'ID: ${oldId} -> ${newIdStr}`);
        }
        
        // Mettre à jour le name
        if (element.name) {
            const oldName = element.name;
            const newNameStr = element.name.replace(/-\d+/, `-${newId}`);
            element.name = newNameStr;
            console.log(`Mise à jour du name: ${oldName} -> ${newNameStr}`);
        }
    });
    
    // Mettre à jour spécifiquement l'input de fichier et son conteneur
    const fileInput = form.querySelector(`input[type="file"][id^="photo-"]`);
    const photoContainer = form.querySelector(`div[id^="photo-container-"]`);
    
    if (fileInput) {
        fileInput.id = `photo-${newId}`;
        fileInput.name = `photo-${newId}`;
        
        // Supprimer les anciens écouteurs et ajouter un nouveau
        const newFileInput = fileInput.cloneNode(true);
        fileInput.parentNode.replaceChild(newFileInput, fileInput);
        
        newFileInput.addEventListener('change', function(event) {
            console.log(`Événement change déclenché pour ${newFileInput.id} avec index ${newId}`);
            afficherPhotosOptimisee(event, newId);
        });
        
        console.log(`Input de fichier mis à jour: ID = ${fileInput.id}, Name = ${fileInput.name}`);
    }
    
    if (photoContainer) {
        photoContainer.id = `photo-container-${newId}`;
        console.log(`Conteneur de photos mis à jour: ID = ${photoContainer.id}`);
    }
    
    // Mettre à jour le onclick du bouton de suppression
    const removeBtn = form.querySelector('.remove-ouvrage');
    if (removeBtn) {
        removeBtn.onclick = function() { 
            removeOuvrage(this); 
        };
    }
}

// Fonction pour supprimer un ouvrage
function removeOuvrage(button) {
    console.log("Fonction removeOuvrage() appelée");
    
    const form = button.closest('.form-ouvrage');
    if (!form) {
        console.error("Formulaire parent non trouvé");
        return;
    }
    
    // Confirmation avant suppression
    if (typeof Swal !== 'undefined') {
        Swal.fire({
            title: 'Confirmation',
            text: 'Êtes-vous sûr de vouloir supprimer cet ouvrage?',
            icon: 'warning',
            showCancelButton: true,
            confirmButtonText: 'Oui, supprimer',
            cancelButtonText: 'Annuler'
        }).then((result) => {
            if (result.isConfirmed) {
                actuallyRemoveOuvrage(form);
            }
        });
    } else {
        if (confirm('Êtes-vous sûr de vouloir supprimer cet ouvrage?')) {
            actuallyRemoveOuvrage(form);
        }
    }
}

// Fonction interne pour effectuer la suppression d'un ouvrage
function actuallyRemoveOuvrage(form) {
    console.log("Suppression de l'ouvrage: " + form.id);
    
    const container = document.getElementById('form-ouvrages');
    if (!container) {
        console.error("Container non trouvé");
        return;
    }
    
    // Ne pas supprimer s'il ne reste qu'un seul ouvrage
    if (container.children.length <= 1) {
        if (typeof Swal !== 'undefined') {
            Swal.fire({
                title: 'Information',
                text: 'Vous devez conserver au moins un ouvrage.',
                icon: 'info'
            });
        } else {
            alert('Vous devez conserver au moins un ouvrage.');
        }
        return;
    }
    
    // Supprimer l'ouvrage
    container.removeChild(form);
    
    // Décrementer le compteur
    currentOuvrageCount--;
    
    // Mettre à jour le compteur affiché
    updateOuvrageCounter();
    
    console.log(`Ouvrage supprimé, nombre restant: ${currentOuvrageCount}`);
}

// Fonction pour mettre à jour le compteur d'ouvrages affiché
function updateOuvrageCounter() {
    const counterElement = document.getElementById('nombre-ouvrages');
    if (counterElement) {
        counterElement.textContent = `Ouvrage(s) créés: ${currentOuvrageCount}`;
        console.log("Compteur d'ouvrages mis à jour: " + currentOuvrageCount);
    }
}

// Fonction pour ajouter un acteur
function ajouterActeur() {
    console.log("Fonction ajouterActeur() appelée");
    
    const container = document.getElementById('acteurs-container');
    if (!container) {
        console.error("Container acteurs-container non trouvé");
        return;
    }
    
    // Créer une nouvelle ligne d'acteur
    const newRow = document.createElement('div');
    newRow.className = 'row acteur-row mb-3';
    
    // Ajouter le contenu de la ligne
    newRow.innerHTML = `
        <div class="col">
            <div class="input-group">
                <input type="text" class="form-control" name="acteur_nom[]" placeholder="Nom de l'acteur">
                <button type="button" class="btn btn-danger remove-acteur" onclick="removeActeur(this)">
                    <i class="fas fa-trash-alt"></i>
                </button>
            </div>
        </div>
    `;
    
    // Ajouter la nouvelle ligne au container
    container.appendChild(newRow);
    console.log("Nouvel acteur ajouté");
}

// Fonction pour supprimer un acteur
function removeActeur(button) {
    console.log("Fonction removeActeur() appelée");
    
    const row = button.closest('.acteur-row');
    if (!row) {
        console.error("Ligne d'acteur non trouvée");
        return;
    }
    
    // Supprimer la ligne
    row.parentNode.removeChild(row);
    console.log("Acteur supprimé");
}