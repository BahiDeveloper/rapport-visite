// Validation du formulaire et navigation entre les étapes
let currentStep = 1;
const totalSteps = 3;
let currentOuvrageCount = 1;

// Initialisation
document.addEventListener('DOMContentLoaded', () => {
    updateProgressBar();

    // Mise en place des écouteurs d'événements
    const nomClientInput = document.getElementById('nom-client');
    const localisationInput = document.getElementById('localisation-client');

    // Supprimer l'écouteur pour 'nom-acteur'
    if (nomClientInput) {
        nomClientInput.addEventListener('input', function () {
            convertirEnMajuscules(this);
        });
    }

    if (localisationInput) {
        localisationInput.addEventListener('input', mettreAJourSuggestions);
    }
});

// Fonctions de navigation
function showStep(step) {
    document.querySelectorAll('.step').forEach((el, index) => {
        el.classList.toggle('active', index + 1 === step);
    });

    updateProgressBar();
    if (step === 3) {
        mettreAJourApercu();
    }
    updateIcons(step);
}

function nextStep() {
    if (currentStep < totalSteps) {
        currentStep++;
        showStep(currentStep);
    }
}

function prevStep() {
    if (currentStep > 1) {
        currentStep--;
        showStep(currentStep);
    }
}

// Mise à jour de la barre de progression
function updateProgressBar() {
    const progressBar = document.getElementById('progress-bar');
    const progress = (currentStep / totalSteps) * 100;

    // Met à jour la largeur et le texte de la barre de progression
    progressBar.style.width = `${progress}%`;
    progressBar.textContent = `Étape ${currentStep}/${totalSteps}`;

    // Met à jour l'icône et le texte pour l'étape actuelle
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

    const stepInfo = stepDetails[currentStep - 1];
    progressBar.innerHTML = `<i class="${stepInfo.icon} me-2"></i> ${stepInfo.text}`;

    // Réinitialise les classes de couleur et applique la couleur correspondante
    progressBar.className = `progress-bar d-flex align-items-center`;
    switch (currentStep) {
        case 1:
            progressBar.classList.add('bg-success'); // Vert pour l'étape 1
            break;
        case 2:
            progressBar.classList.add('bg-warning'); // Jaune pour l'étape 2
            break;
        case 3:
            progressBar.classList.add('bg-info'); // Bleu clair pour l'étape 3
            break;
        default:
            progressBar.classList.add('bg-secondary'); // Gris par défaut
            break;
    }

    // Synchronise la couleur de l'icône active
    updateIcons(currentStep);
}

// Mise à jour des icônes
function updateIcons(step) {
    // Réinitialise toutes les icônes (état inactif)
    document.querySelectorAll('.step-item i').forEach(icon => {
        icon.classList.remove('active');
        icon.style.color = '#888'; // Couleur neutre par défaut
    });

    // Active les icônes de l'étape actuelle
    const activeStepItem = document.querySelectorAll('.step-item')[step - 1];
    const activeIcons = activeStepItem.querySelectorAll('i'); // Sélectionne toutes les icônes du step-item
    const progressBar = document.getElementById('progress-bar');

    // Récupère la couleur actuelle de la barre de progression
    const activeColor = window.getComputedStyle(progressBar).backgroundColor;

    // Applique la couleur active aux icônes de l'étape
    activeIcons.forEach(icon => {
        icon.classList.add('active');
        icon.style.color = activeColor;
    });
}

// Validation des formulaires
function validerEtape1() {
    // Validation des acteurs
    if (!validerActeurs()) {
        // Utiliser SweetAlert2 si disponible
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
    const requiredFields = ['nom-client', 'telephone-client', 'localisation-client'];
    let allValid = true;

    requiredFields.forEach(field => {
        const input = document.getElementById(field);
        if (!input.value.trim()) {
            allValid = false;
            input.classList.add('is-invalid');
        } else {
            input.classList.remove('is-invalid');
        }
    });

    // Vérification spécifique pour le téléphone (10 chiffres)
    const telephone = document.getElementById('telephone-client').value.replace(/\s+/g, '');
    if (telephone.length !== 10) {
        allValid = false;
        document.getElementById('telephone-client').classList.add('is-invalid');
    }

    if (allValid) {
        nextStep();
    } else {
        // Utiliser SweetAlert2 si disponible, sinon alert standard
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
    } else {
        // Utiliser SweetAlert2 si disponible, sinon alert standard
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
}

function validateForm(form) {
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

        // Ajouter un indicateur visuel pour l'erreur de photo manquante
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
        // Supprimer l'indicateur d'erreur si des photos sont présentes
        const fileInput = form.querySelector('.form-photos input[type="file"]');
        fileInput.classList.remove('is-invalid');

        const errorMsg = form.querySelector('.photo-error-message');
        if (errorMsg) {
            errorMsg.remove();
        }
    }

    return valid;
}