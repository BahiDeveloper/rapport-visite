/**
 * navigation.js - Gestion de la navigation du formulaire et intégration des modules
 * Version complètement refondue pour assurer une stabilité optimale avec tous les modules
 */

// Utiliser le namespace DYM global pour éviter les conflits
window.DYM = window.DYM || {};

// Déclaration du module de navigation
DYM.Navigation = {
    // État interne
    initialized: false,
    dependenciesLoaded: false,

    // Initialisation au chargement de la page
    init: function () {
        // Éviter l'initialisation multiple
        if (this.initialized) {
            console.log("Module de navigation déjà initialisé");
            return;
        }

        console.log("Initialisation du module de navigation");

        // Vérifier que toutes les dépendances sont chargées
        this.checkDependencies();

        if (!this.dependenciesLoaded) {
            console.warn("Navigation: Certaines dépendances ne sont pas chargées. Tentative d'initialisation limitée.");
        }

        // Configurer la navigation principale
        this.setupMainNavigation();

        // Configuration des écouteurs d'événements supplémentaires
        this.setupAdditionalEventListeners();

        // Corriger les éventuels conflits avec d'autres scripts
        this.fixScriptConflicts();

        // Marquer comme initialisé
        this.initialized = true;
        console.log("Module de navigation initialisé avec succès");
    },

    // Vérifier que toutes les dépendances sont chargées
    checkDependencies: function () {
        this.dependenciesLoaded = true;

        // Vérifier FormValidation (dépendance critique)
        if (!DYM.FormValidation) {
            console.error("ERREUR CRITIQUE: DYM.FormValidation n'est pas disponible");
            this.dependenciesLoaded = false;
        } else {
            console.log("DYM.FormValidation trouvé ✓");
        }

        // Vérifier les autres modules (dépendances optionnelles)
        if (!DYM.ImageTools) {
            console.warn("ATTENTION: DYM.ImageTools n'est pas disponible");
        } else {
            console.log("DYM.ImageTools trouvé ✓");
        }

        if (!DYM.Ouvrages) {
            console.warn("ATTENTION: DYM.Ouvrages n'est pas disponible");
        } else {
            console.log("DYM.Ouvrages trouvé ✓");
        }

        return this.dependenciesLoaded;
    },

    // Configuration de la navigation principale
    setupMainNavigation: function () {
        // Configurer les boutons de navigation entre étapes
        this.setupNavigationButtons();

        // Configuration des liens de navigation directe
        this.setupDirectNavigationLinks();

        // Configuration du fil d'Ariane si présent
        this.setupBreadcrumb();
    },

    // Configuration des boutons de navigation
    setupNavigationButtons: function () {
        const nextBtns = document.querySelectorAll('.btn-next-step, [data-action="next-step"]');
        const prevBtns = document.querySelectorAll('.btn-prev-step, [data-action="prev-step"]');

        // Dans la fonction setupNavigationButtons de DYM.Navigation
        const actionButtons = document.querySelectorAll('[data-action="next-step"]');
        actionButtons.forEach(btn => {
            btn.addEventListener('click', function () {
                DYM.Navigation.nextStep();
            });
        });

        // Boutons "Suivant"
        nextBtns.forEach(btn => {
            // Supprimer les écouteurs existants
            const newBtn = btn.cloneNode(true);
            btn.parentNode.replaceChild(newBtn, btn);

            // Ajouter un nouvel écouteur
            newBtn.addEventListener('click', (e) => {
                e.preventDefault();
                const targetStep = newBtn.dataset.target;

                if (targetStep) {
                    // Naviguer vers une étape spécifique
                    this.goToStep(targetStep);
                } else {
                    // Valider l'étape courante et passer à la suivante
                    this.nextStep();
                }
            });
        });

        // Boutons "Précédent"
        prevBtns.forEach(btn => {
            // Supprimer les écouteurs existants
            const newBtn = btn.cloneNode(true);
            btn.parentNode.replaceChild(newBtn, btn);

            // Ajouter un nouvel écouteur
            newBtn.addEventListener('click', (e) => {
                e.preventDefault();
                this.prevStep();
            });
        });

        console.log(`Configuration des boutons de navigation: ${nextBtns.length} boutons "suivant" et ${prevBtns.length} boutons "précédent"`);
    },

    // Configuration des liens de navigation directe
    setupDirectNavigationLinks: function () {
        const navLinks = document.querySelectorAll('.step-nav-link, [data-step]');

        navLinks.forEach(link => {
            // Supprimer les écouteurs existants
            const newLink = link.cloneNode(true);
            link.parentNode.replaceChild(newLink, link);

            // Ajouter un nouvel écouteur
            newLink.addEventListener('click', (e) => {
                e.preventDefault();
                const targetStep = newLink.dataset.step;
                if (targetStep) {
                    this.goToStep(targetStep);
                }
            });
        });

        console.log(`Configuration des liens de navigation directe: ${navLinks.length} liens`);
    },

    // Configuration du fil d'Ariane
    setupBreadcrumb: function () {
        const breadcrumbItems = document.querySelectorAll('.breadcrumb-item');

        if (breadcrumbItems.length > 0) {
            const hasStepIndicator = (element) => {
                if (!element) {
                    return false;
                }

                const dataset = element.dataset || {};
                const hasDatasetStep = Object.keys(dataset).some(key => key.toLowerCase().includes('step') && dataset[key] !== undefined);
                const hasStepAttribute = typeof element.hasAttribute === 'function' && (
                    element.hasAttribute('data-step') ||
                    element.hasAttribute('data-step-target') ||
                    element.hasAttribute('data-nav-step')
                );
                const multiStepClasses = ['breadcrumb-step', 'js-step-breadcrumb', 'multi-step-breadcrumb'];
                const hasStepClass = element.classList && multiStepClasses.some(cls => element.classList.contains(cls));

                return hasDatasetStep || hasStepAttribute || hasStepClass;
            };

            breadcrumbItems.forEach((item, index) => {
                const link = item.querySelector('a');
                const shouldHandleStepNavigation = hasStepIndicator(item) || hasStepIndicator(link);

                if (link && shouldHandleStepNavigation) {
                    // Supprimer les écouteurs existants
                    const newLink = link.cloneNode(true);
                    link.parentNode.replaceChild(newLink, link);

                    // Ajouter un nouvel écouteur
                    newLink.addEventListener('click', (e) => {
                        e.preventDefault();
                        const explicitStep = newLink.dataset.step ||
                            item.dataset.step ||
                            newLink.getAttribute('data-step') ||
                            item.getAttribute('data-step');
                        const targetStep = explicitStep && explicitStep.trim() !== '' ? explicitStep : index + 1;
                        this.goToStep(targetStep);
                    });
                }
            });

            console.log(`Configuration du fil d'Ariane: ${breadcrumbItems.length} éléments`);
        }
    },

    // Configuration des écouteurs d'événements supplémentaires
    setupAdditionalEventListeners: function () {
        // Gestion du menu mobile si présent
        this.setupMobileMenu();

        // Gestion du scroll
        window.addEventListener('scroll', this.handleScroll);

        // Gestion du retour à l'accueil avec confirmation
        this.setupHomeLink();

        console.log("Configuration des écouteurs d'événements supplémentaires terminée");
    },

    // Configuration du menu mobile
    setupMobileMenu: function () {
        const mobileMenuToggle = document.getElementById('mobile-menu-toggle');
        if (mobileMenuToggle) {
            // Supprimer les écouteurs existants
            const newToggle = mobileMenuToggle.cloneNode(true);
            mobileMenuToggle.parentNode.replaceChild(newToggle, mobileMenuToggle);

            // Ajouter un nouvel écouteur
            newToggle.addEventListener('click', function () {
                const navMenu = document.getElementById('nav-menu');
                if (navMenu) {
                    navMenu.classList.toggle('show');
                }
            });

            console.log("Configuration du menu mobile terminée");
        }
    },

    // Configuration du lien d'accueil
    setupHomeLink: function () {
        const homeLink = document.getElementById('home-link');
        if (homeLink) {
            // Supprimer les écouteurs existants
            const newLink = homeLink.cloneNode(true);
            homeLink.parentNode.replaceChild(newLink, homeLink);

            // Ajouter un nouvel écouteur
            newLink.addEventListener('click', (e) => {
                // Vérifier si le formulaire a été modifié (si la fonction est disponible)
                const hasUnsavedChanges = typeof DYM.FormAutosave !== 'undefined' &&
                    typeof DYM.FormAutosave.hasUnsavedChanges === 'function' &&
                    DYM.FormAutosave.hasUnsavedChanges();

                if (hasUnsavedChanges) {
                    e.preventDefault();
                    this.showConfirmation(
                        "Des modifications non enregistrées seront perdues. Voulez-vous vraiment quitter cette page?",
                        function () {
                            window.location.href = newLink.href;
                        }
                    );
                }
            });

            console.log("Configuration du lien d'accueil terminée");
        }
    },

    // Gestion du défilement de la page
    handleScroll: function () {
        const header = document.querySelector('header');
        if (header) {
            if (window.scrollY > 50) {
                header.classList.add('scrolled');
            } else {
                header.classList.remove('scrolled');
            }
        }
    },

    // Navigation vers l'étape suivante
    nextStep: function () {
        if (!DYM.FormValidation) {
            console.error("Impossible de naviguer vers l'étape suivante: FormValidation non disponible");
            return false;
        }

        const currentStep = DYM.FormValidation.currentStep;

        // Valider l'étape courante
        let isValid = this.validateCurrentStep(currentStep);

        if (isValid) {
            DYM.FormValidation.nextStep();
            this.updateBreadcrumb();

            // Faire défiler vers le haut de la page
            window.scrollTo({
                top: 0,
                behavior: 'smooth'
            });

            return true;
        }

        return false;
    },

    // Navigation vers l'étape précédente
    prevStep: function () {
        if (!DYM.FormValidation) {
            console.error("Impossible de naviguer vers l'étape précédente: FormValidation non disponible");
            return false;
        }

        DYM.FormValidation.prevStep();
        this.updateBreadcrumb();

        // Faire défiler vers le haut de la page
        window.scrollTo({
            top: 0,
            behavior: 'smooth'
        });

        return true;
    },

    // Aller directement à une étape
    goToStep: function (stepId) {
        if (!DYM.FormValidation) {
            console.error("Impossible de naviguer vers l'étape spécifiée: FormValidation non disponible");
            return false;
        }

        // Convertir l'ID en numéro d'étape
        let stepNumber;

        if (typeof stepId === 'string') {
            // Format possible: "step-1", "step-2-3", etc.
            if (stepId === 'step-1') {
                stepNumber = 1;
            } else if (stepId === 'step-2-3') {
                stepNumber = 2;
            } else if (stepId === 'step-4') {
                stepNumber = 3;
            } else {
                const parts = stepId.split('-');
                if (parts.length > 1) {
                    stepNumber = parseInt(parts[1], 10);
                }
            }
        } else if (typeof stepId === 'number') {
            stepNumber = stepId;
        }

        if (!stepNumber || isNaN(stepNumber) || stepNumber < 1 || stepNumber > DYM.FormValidation.totalSteps) {
            console.error(`Étape invalide: ${stepId}`);
            return false;
        }

        // Valider les étapes précédentes
        let canProceed = true;
        for (let i = 1; i < stepNumber; i++) {
            if (!this.validateCurrentStep(i)) {
                DYM.FormValidation.currentStep = i;
                DYM.FormValidation.showStep(i);
                this.updateBreadcrumb();
                canProceed = false;
                break;
            }
        }

        if (canProceed) {
            DYM.FormValidation.currentStep = stepNumber;
            DYM.FormValidation.showStep(stepNumber);
            this.updateBreadcrumb();

            // Faire défiler vers le haut de la page
            window.scrollTo({
                top: 0,
                behavior: 'smooth'
            });

            return true;
        }

        return false;
    },

    // Validation de l'étape courante
    validateCurrentStep: function (step) {
        // Utiliser les fonctions globales exposées par FormValidation
        switch (step) {
            case 1:
                return typeof window.validerEtape1 === 'function' ? window.validerEtape1() : true;
            case 2:
                return typeof window.validerEtape2Et3 === 'function' ? window.validerEtape2Et3() : true;
            case 3:
                // L'étape d'aperçu n'a généralement pas de validation
                return true;
            default:
                return true;
        }
    },

    // Mise à jour du fil d'Ariane
    updateBreadcrumb: function () {
        if (!DYM.FormValidation) return;

        const currentStep = DYM.FormValidation.currentStep;
        const breadcrumbItems = document.querySelectorAll('.breadcrumb-item');

        if (breadcrumbItems.length > 0) {
            breadcrumbItems.forEach((item, index) => {
                if (index + 1 <= currentStep) {
                    item.classList.add('active');
                } else {
                    item.classList.remove('active');
                }
            });
        }
    },

    // Correction des conflits potentiels avec d'autres scripts
    fixScriptConflicts: function () {
        // Redéfinir les fonctions globales pour assurer qu'elles appellent les bonnes méthodes

        // 1. Vérifier et corriger les fonctions de navigation
        if (typeof window.goToStep !== 'function' || window.goToStep.toString().indexOf('DYM.FormValidation') === -1) {
            window.goToStep = function (stepId) {
                return DYM.Navigation.goToStep(stepId);
            };
        }

        if (typeof window.nextStep !== 'function' || window.nextStep.toString().indexOf('DYM.FormValidation') === -1) {
            window.nextStep = function () {
                return DYM.Navigation.nextStep();
            };
        }

        if (typeof window.prevStep !== 'function' || window.prevStep.toString().indexOf('DYM.FormValidation') === -1) {
            window.prevStep = function () {
                return DYM.Navigation.prevStep();
            };
        }

        // 2. Vérifier les fonctions de validation
        if (typeof window.validerActeurs !== 'function') {
            window.validerActeurs = function () {
                return DYM.FormValidation && typeof DYM.FormValidation.validerActeurs === 'function' ?
                    DYM.FormValidation.validerActeurs() : true;
            };
        }

        // 3. Exposer d'autres fonctions de navigation utiles
        window.showValidationError = function (message) {
            return DYM.Navigation.showError(message);
        };

        console.log("Correction des conflits potentiels terminée");
    },

    // Afficher un message d'erreur
    showError: function (message, title = 'Attention') {
        if (typeof Swal !== 'undefined') {
            Swal.fire({
                title: title,
                text: message,
                icon: 'warning',
                confirmButtonText: 'Ok'
            });
        } else {
            alert(`${title}: ${message}`);
        }
    },

    // Afficher un message de succès
    showSuccess: function (message, title = 'Succès') {
        if (typeof Swal !== 'undefined') {
            Swal.fire({
                title: title,
                text: message,
                icon: 'success',
                confirmButtonText: 'Ok'
            });
        } else {
            alert(`${title}: ${message}`);
        }
    },

    // Afficher une confirmation
    showConfirmation: function (message, confirmCallback, cancelCallback) {
        if (typeof Swal !== 'undefined') {
            Swal.fire({
                title: 'Confirmation',
                text: message,
                icon: 'question',
                showCancelButton: true,
                confirmButtonText: 'Oui',
                cancelButtonText: 'Non'
            }).then((result) => {
                if (result.isConfirmed) {
                    if (confirmCallback) confirmCallback();
                } else {
                    if (cancelCallback) cancelCallback();
                }
            });
        } else {
            const confirmed = confirm(message);
            if (confirmed) {
                if (confirmCallback) confirmCallback();
            } else {
                if (cancelCallback) cancelCallback();
            }
        }
    },

    // Vérifier si tous les scripts nécessaires sont chargés
    verifyScriptsLoaded: function () {
        const requiredNamespaces = [
            { name: 'DYM.FormValidation', description: 'Validation de formulaire' },
            { name: 'DYM.ImageTools', description: 'Outils d\'image', optional: true },
            { name: 'DYM.Ouvrages', description: 'Gestion des ouvrages', optional: true }
        ];

        let allRequired = true;
        let loadStatus = [];

        requiredNamespaces.forEach(ns => {
            const parts = ns.name.split('.');
            let obj = window;
            let loaded = true;

            for (const part of parts) {
                if (!obj[part]) {
                    loaded = false;
                    break;
                }
                obj = obj[part];
            }

            if (!loaded && !ns.optional) {
                allRequired = false;
            }

            loadStatus.push({
                name: ns.name,
                loaded: loaded,
                optional: !!ns.optional,
                description: ns.description
            });
        });

        return {
            allRequiredLoaded: allRequired,
            status: loadStatus
        };
    }
};

// Initialisation au chargement de la page
document.addEventListener('DOMContentLoaded', function () {
    // Retarder légèrement l'initialisation pour assurer le chargement de tous les scripts
    setTimeout(function () {
        // Initialiser le module de navigation
        DYM.Navigation.init();

        // Afficher un message de diagnostic si demandé
        if (window.location.search.includes('debug=true')) {
            const scriptStatus = DYM.Navigation.verifyScriptsLoaded();

            console.group("État de chargement des scripts");
            console.table(scriptStatus.status);
            console.groupEnd();

            if (!scriptStatus.allRequiredLoaded) {
                console.warn("ATTENTION: Certains scripts requis ne sont pas chargés!");
            }
        }
    }, 100);
});