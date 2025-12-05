/**
 * form-autosave.js - Sauvegarde et restauration automatique des données de formulaire
 *
 * Ce script permet de :
 * - Sauvegarder automatiquement les données du formulaire pendant la saisie
 * - Restaurer les données lors du rechargement de la page
 * - Gérer différents types de champs (texte, checkbox, radio, textarea)
 * - Effacer les données sauvegardées lorsque le formulaire est soumis avec succès
 */

document.addEventListener('DOMContentLoaded', function() {
    // Identifiant unique pour ce formulaire (peut être modifié selon vos besoins)
    const FORM_STORAGE_KEY = 'rapport_visite_form_data';
    
    // Sélectionner tous les formulaires à surveiller
    const forms = [
        document.getElementById('form-client'),
        ...Array.from(document.querySelectorAll('.form-ouvrage'))
    ];
    
    // Sélectionner tous les champs de saisie à surveiller
    const allInputElements = document.querySelectorAll('input, textarea, select');
    
    // Sélectionner les conteneurs spéciaux (liste d'acteurs, liste d'ouvrages)
    const acteursContainer = document.getElementById('acteurs-container');
    const ouvragesContainer = document.getElementById('form-ouvrages');
    
    // Fonction pour sauvegarder l'état du formulaire
    function saveFormState() {
        // Objet pour stocker toutes les données
        const formData = {
            client: {},      // Données du client
            acteurs: [],     // Liste des acteurs
            ouvrages: [],    // Liste des ouvrages
            photos: [],      // Liens vers les photos (URLs en base64)
            currentStep: getCurrentStep() // Étape actuelle du formulaire
        };
        
        // Sauvegarder les données du client
        const clientForm = document.getElementById('form-client');
        if (clientForm) {
            // Sauvegarder tous les champs du formulaire client
            const clientInputs = clientForm.querySelectorAll('input, textarea, select');
            clientInputs.forEach(input => {
                // Traitement spécial selon le type de champ
                if (input.type === 'checkbox' || input.type === 'radio') {
                    formData.client[input.id] = input.checked;
                } else if (input.type !== 'file') { // Ne pas sauvegarder les champs de type file
                    formData.client[input.id] = input.value;
                }
            });
        }
        
        // Sauvegarder les données des acteurs
        if (acteursContainer) {
            const acteurRows = acteursContainer.querySelectorAll('.acteur-row');
            acteurRows.forEach(row => {
                const inputs = row.querySelectorAll('input');
                const acteur = {};
                
                inputs.forEach(input => {
                    // Stocker le nom de l'acteur avec un identifiant basé sur sa position
                    if (input.name === 'acteur_nom[]') {
                        acteur.nom = input.value;
                    }
                });
                
                if (acteur.nom) { // Ne pas ajouter d'acteurs vides
                    formData.acteurs.push(acteur);
                }
            });
        }
        
        // Sauvegarder les données des ouvrages
        if (ouvragesContainer) {
            const ouvrageForms = ouvragesContainer.querySelectorAll('.form-ouvrage');
            ouvrageForms.forEach((form, index) => {
                const ouvrage = {
                    fields: {},
                    photos: []
                };
                
                // Récupérer tous les champs de l'ouvrage
                const ouvrageInputs = form.querySelectorAll('input, textarea');
                ouvrageInputs.forEach(input => {
                    if (input.type !== 'file') { // Exclure les champs de téléchargement
                        ouvrage.fields[input.id] = input.value;
                    }
                });
                
                // Récupérer les images déjà téléchargées
                const photoContainer = form.querySelector(`div[id^="photo-container-"]`);
                if (photoContainer) {
                    const photos = photoContainer.querySelectorAll('img');
                    photos.forEach(img => {
                        // Sauvegarder l'URL des photos (généralement en base64)
                        ouvrage.photos.push(img.src);
                    });
                }
                
                formData.ouvrages.push(ouvrage);
            });
        }
        
        // Enregistrer dans le localStorage
        localStorage.setItem(FORM_STORAGE_KEY, JSON.stringify(formData));
        console.log('Formulaire sauvegardé automatiquement', new Date());
    }
    
    // Fonction pour restaurer l'état du formulaire depuis le localStorage
    function restoreFormState() {
        // Récupérer les données sauvegardées
        const savedData = localStorage.getItem(FORM_STORAGE_KEY);
        if (!savedData) {
            console.log('Aucune donnée sauvegardée trouvée');
            return;
        }
        
        try {
            const formData = JSON.parse(savedData);
            console.log('Données de formulaire récupérées:', formData);
            
            // Afficher une notification à l'utilisateur
            showRestorationNotification();
            
            // Restauration des données client
            if (formData.client) {
                Object.keys(formData.client).forEach(id => {
                    const input = document.getElementById(id);
                    if (input) {
                        if (input.type === 'checkbox' || input.type === 'radio') {
                            input.checked = formData.client[id];
                        } else {
                            input.value = formData.client[id];
                        }
                        
                        // Déclencher un événement change pour activer les fonctions associées
                        const event = new Event('change', { bubbles: true });
                        input.dispatchEvent(event);
                    }
                });
                
                // Gestion spéciale pour le champ "autres"
                if (document.getElementById('autres') && document.getElementById('autres').checked) {
                    toggleTextField();
                }
            }
            
            // Restauration des acteurs
            if (formData.acteurs && formData.acteurs.length > 0) {
                // Supprimer les lignes d'acteurs existantes sauf la première
                const acteurRows = acteursContainer.querySelectorAll('.acteur-row');
                for (let i = 1; i < acteurRows.length; i++) {
                    acteurRows[i].remove();
                }
                
                // Remplir le premier acteur (principal)
                const premierActeurInput = document.querySelector('.acteur-row input[name="acteur_nom[]"]');
                if (premierActeurInput && formData.acteurs[0]) {
                    premierActeurInput.value = formData.acteurs[0].nom;
                }
                
                // Ajouter les acteurs secondaires
                for (let i = 1; i < formData.acteurs.length; i++) {
                    ajouterActeur();
                    const newActeurInput = acteursContainer.querySelectorAll('.acteur-row')[i].querySelector('input[name="acteur_nom[]"]');
                    if (newActeurInput) {
                        newActeurInput.value = formData.acteurs[i].nom;
                    }
                }
            }
            
            // Restauration des ouvrages
            if (formData.ouvrages && formData.ouvrages.length > 0) {
                // Supprimer tous les ouvrages sauf le premier
                const ouvrageForms = ouvragesContainer.querySelectorAll('.form-ouvrage');
                for (let i = 1; i < ouvrageForms.length; i++) {
                    ouvrageForms[i].remove();
                }
                
                // Restaurer le premier ouvrage
                restoreOuvrageData(ouvrageForms[0], formData.ouvrages[0]);
                
                // Ajouter et restaurer les ouvrages supplémentaires
                for (let i = 1; i < formData.ouvrages.length; i++) {
                    ajouterOuvrage();
                    const newOuvrageForm = ouvragesContainer.querySelectorAll('.form-ouvrage')[i];
                    restoreOuvrageData(newOuvrageForm, formData.ouvrages[i]);
                }
                
                // Mettre à jour le compteur d'ouvrages
                const counterElement = document.getElementById('nombre-ouvrages');
                if (counterElement) {
                    counterElement.textContent = `Ouvrage(s) créés: ${formData.ouvrages.length}`;
                }
            }
            
            // Restaurer l'étape du formulaire
            if (formData.currentStep) {
                goToStep(formData.currentStep);
            }
            
        } catch (error) {
            console.error('Erreur lors de la restauration du formulaire:', error);
        }
    }
    
    // Fonction pour restaurer les données d'un ouvrage spécifique
    function restoreOuvrageData(ouvrageForm, ouvrageData) {
        if (!ouvrageForm || !ouvrageData) return;
        
        // Restaurer les champs texte
        if (ouvrageData.fields) {
            Object.keys(ouvrageData.fields).forEach(id => {
                const input = ouvrageForm.querySelector(`#${id}`) || document.getElementById(id);
                if (input) {
                    input.value = ouvrageData.fields[id];
                }
            });
        }
        
        // Restaurer les photos
        if (ouvrageData.photos && ouvrageData.photos.length > 0) {
            const photoContainerId = ouvrageForm.querySelector('div[id^="photo-container-"]').id;
            const photoContainer = document.getElementById(photoContainerId);
            
            ouvrageData.photos.forEach((photoSrc, index) => {
                // Créer un wrapper pour la photo et son bouton de suppression
                const photoWrapper = document.createElement('div');
                photoWrapper.className = 'position-relative photo-wrapper mb-2';
                photoWrapper.style.display = 'inline-block';
                photoWrapper.style.margin = '5px';
                
                // Créer l'élément image
                const img = document.createElement('img');
                img.src = photoSrc;
                img.className = 'img-thumbnail';
                img.style.width = '100px';
                img.style.height = '100px';
                img.style.objectFit = 'cover';
                img.dataset.index = index;
                
                // Créer le bouton de suppression
                const deleteBtn = document.createElement('button');
                deleteBtn.type = 'button';
                deleteBtn.className = 'btn btn-danger btn-sm position-absolute';
                deleteBtn.style.top = '0';
                deleteBtn.style.right = '0';
                deleteBtn.innerHTML = '<i class="fas fa-times"></i>';
                deleteBtn.onclick = function() {
                    photoContainer.removeChild(photoWrapper);
                };
                
                // Assembler les éléments
                photoWrapper.appendChild(img);
                photoWrapper.appendChild(deleteBtn);
                photoContainer.appendChild(photoWrapper);
            });
        }
    }
    
    // Fonction pour obtenir l'étape actuelle du formulaire
    function getCurrentStep() {
        const activeStep = document.querySelector('.step.active');
        return activeStep ? activeStep.id : 'step-1';
    }
    
    // Fonction pour aller à une étape spécifique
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
    
    // Fonction pour mettre à jour la barre de progression
    function updateProgressBar(stepId) {
        const progressBar = document.getElementById('progress-bar');
        if (!progressBar) return;
        
        // Définir la largeur et le texte en fonction de l'étape
        switch(stepId) {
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
    
    // Fonction pour mettre à jour les icônes des étapes
    function updateStepIcons(stepId) {
        const stepItems = document.querySelectorAll('.step-item');
        stepItems.forEach((item, index) => {
            const icon = item.querySelector('i');
            
            // Réinitialiser toutes les icônes
            item.classList.remove('active');
            if (icon) icon.classList.remove('active');
            
            // Activer l'icône correspondant à l'étape actuelle
            if ((stepId === 'step-1' && index === 0) || 
                (stepId === 'step-2-3' && index === 1) || 
                (stepId === 'step-4' && index === 2)) {
                item.classList.add('active');
                if (icon) icon.classList.add('active');
            }
        });
    }
    
    // Fonction pour afficher une notification de restauration
    function showRestorationNotification() {
        // Vérifier si SweetAlert2 est disponible
        if (typeof Swal !== 'undefined') {
            Swal.fire({
                title: 'Données récupérées',
                text: 'Vos données précédemment saisies ont été restaurées',
                icon: 'info',
                toast: true,
                position: 'top-end',
                showConfirmButton: false,
                timer: 3000
            });
        } else {
            // Alternative simple si SweetAlert n'est pas disponible
            const notification = document.createElement('div');
            notification.style.position = 'fixed';
            notification.style.top = '20px';
            notification.style.right = '20px';
            notification.style.backgroundColor = '#d4edda';
            notification.style.borderColor = '#c3e6cb';
            notification.style.color = '#155724';
            notification.style.padding = '15px';
            notification.style.borderRadius = '5px';
            notification.style.zIndex = '9999';
            notification.innerHTML = '<strong>Données récupérées!</strong> Vos données précédemment saisies ont été restaurées.';
            
            document.body.appendChild(notification);
            
            // Supprimer la notification après quelques secondes
            setTimeout(() => {
                document.body.removeChild(notification);
            }, 3000);
        }
    }
    
    // Fonction pour effacer les données sauvegardées
    function clearSavedData() {
        localStorage.removeItem(FORM_STORAGE_KEY);
        console.log('Données de formulaire effacées');
    }
    
    // Configuration des événements pour la sauvegarde automatique
    
    // 1. Événement de saisie sur tous les champs
    allInputElements.forEach(input => {
        if (input.type !== 'file') { // Exclure les champs de téléchargement
            input.addEventListener('input', debounce(saveFormState, 500));
            input.addEventListener('change', saveFormState);
        }
    });
    
    // 2. Événement pour les changements dans la structure du formulaire
    const formStructureObserver = new MutationObserver(mutations => {
        mutations.forEach(mutation => {
            if (mutation.type === 'childList') {
                saveFormState();
            }
        });
    });
    
    // Observer les conteneurs d'acteurs et d'ouvrages pour détecter les ajouts/suppressions
    if (acteursContainer) {
        formStructureObserver.observe(acteursContainer, { childList: true, subtree: true });
    }
    
    if (ouvragesContainer) {
        formStructureObserver.observe(ouvragesContainer, { childList: true, subtree: true });
    }
    
    // 3. Écouteur pour la soumission réussie du formulaire
    const pdfButton = document.querySelector('button[onclick="genererRapportPDF()"]');
    if (pdfButton) {
        // Créer une version modifiée de la fonction genererRapportPDF
        const originalGenererRapportPDF = window.genererRapportPDF;
        window.genererRapportPDF = function() {
            // Appeler la fonction originale
            originalGenererRapportPDF();
            
            // Ajouter un écouteur pour détecter la fin de génération
            const checkPdfSuccess = setInterval(() => {
                const successModal = document.getElementById('successModal');
                if (successModal) {
                    clearSavedData();
                    clearInterval(checkPdfSuccess);
                }
            }, 1000);
            
            // Arrêter la vérification après un certain temps
            setTimeout(() => {
                clearInterval(checkPdfSuccess);
            }, 30000); // 30 secondes maximum
        };
    }
    
    // Restaurer les données lors du chargement de la page
    restoreFormState();
});

// Fonction utilitaire pour limiter les appels fréquents (debounce)
function debounce(func, wait) {
    let timeout;
    return function executedFunction(...args) {
        const later = () => {
            clearTimeout(timeout);
            func(...args);
        };
        clearTimeout(timeout);
        timeout = setTimeout(later, wait);
    };
}