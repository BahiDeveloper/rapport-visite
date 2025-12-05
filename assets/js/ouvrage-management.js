(function (window, document) {
    'use strict';

    const global = window;
    const DYM = global.DYM = global.DYM || {};

    function getRapportForm() {
        return DYM.RapportForm || null;
    }

    const Ouvrages = {
        count: 0,

        init() {
            this.updateCounter();
            const rapportForm = getRapportForm();
            if (rapportForm && typeof rapportForm.initialiserInputsPhotos === 'function') {
                rapportForm.initialiserInputsPhotos();
            }

            document.addEventListener('dym:rapport-form:ouvrages-updated', event => {
                if (event && event.detail && typeof event.detail.count === 'number') {
                    this.count = event.detail.count;
                } else {
                    this.count = this.refreshCount();
                }
            });
        },

        refreshCount() {
            this.count = document.querySelectorAll('.form-ouvrage').length;
            return this.count;
        },

        updateCounter() {
            const rapportForm = getRapportForm();
            if (rapportForm && typeof rapportForm.updateOuvrageCounter === 'function') {
                rapportForm.updateOuvrageCounter();
            }
            this.refreshCount();
        },

        ajouterOuvrage() {
            const rapportForm = getRapportForm();
            if (rapportForm && typeof rapportForm.ajouterOuvrageForm === 'function') {
                return rapportForm.ajouterOuvrageForm();
            }
            return null;
        },

        removeOuvrage(button) {
            const rapportForm = getRapportForm();
            if (rapportForm && typeof rapportForm.removeOuvrageForm === 'function') {
                return rapportForm.removeOuvrageForm(button);
            }
            if (button) {
                const form = button.closest('.form-ouvrage');
                if (form) {
                    form.remove();
                    this.refreshCount();
                }
            }
            return null;
        },

        confirmerSuppression(ouvrageId, button) {
            const rapportForm = getRapportForm();
            if (rapportForm && typeof rapportForm.confirmerSuppressionOuvrage === 'function') {
                rapportForm.confirmerSuppressionOuvrage(ouvrageId, button);
            } else {
                this.removeOuvrage(button);
            }
        },

        connectPhotoInput(input) {
            const rapportForm = getRapportForm();
            if (rapportForm && typeof rapportForm.connecterInputPhoto === 'function') {
                rapportForm.connecterInputPhoto(input);
            }
        },

        afficherPhotos(event) {
            const rapportForm = getRapportForm();
            if (rapportForm && typeof rapportForm.handlePhotoInputChange === 'function') {
                return rapportForm.handlePhotoInputChange(event);
            }
            return null;
        }
    };

    DYM.Ouvrages = Ouvrages;

    global.ajouterOuvrage = function () {
        return Ouvrages.ajouterOuvrage();
    };

    global.removeOuvrage = function (button) {
        return Ouvrages.removeOuvrage(button);
    };

    if (document.readyState !== 'loading') {
        Ouvrages.init();
    } else {
        document.addEventListener('DOMContentLoaded', () => Ouvrages.init());
    }
})(window, document);