// Gestion de l'application des gabarits de produits dans le modal

document.addEventListener('DOMContentLoaded', () => {
    const gabaritSelect = document.getElementById('gabaritSelect');
    const appliquerBtn = document.getElementById('appliquerGabarit');
    const produitModalElement = document.getElementById('produitModal');
    const produitTableBody = document.getElementById('produitTableBody');
    const creerBtn = document.getElementById('creerGabarit');
    const noGabaritMessage = document.getElementById('noGabaritMessage');

    if (produitModalElement && gabaritSelect) {
        produitModalElement.addEventListener('show.bs.modal', () => {
            fetch('controller/gabarit_controller.php?action=list')
                .then(res => res.json())
                .then(data => {
                    if (data.success && Array.isArray(data.gabarits)) {
                        gabaritSelect.innerHTML = '<option value="">Sélectionnez un gabarit</option>';

                        if (data.gabarits.length === 0) {
                            if (noGabaritMessage) noGabaritMessage.classList.remove('d-none');
                            if (creerBtn) creerBtn.classList.remove('d-none');
                        } else {
                            if (noGabaritMessage) noGabaritMessage.classList.add('d-none');
                            data.gabarits.forEach(g => {
                                const opt = document.createElement('option');
                                opt.value = g.id;
                                opt.textContent = g.nom;
                                gabaritSelect.appendChild(opt);
                            });
                            // if (creerBtn) creerBtn.classList.add('d-none');
                        }
                    }
                })
                .catch(err => console.error('Erreur chargement gabarits', err));
        });
    }

    if (appliquerBtn && gabaritSelect) {
        appliquerBtn.addEventListener('click', () => {
            const gabaritId = gabaritSelect.value;
            if (!gabaritId) {
                return;
            }

            fetch(`controller/gabarit_controller.php?action=load&gabarit_id=${gabaritId}`)
                .then(res => res.json())
                .then(data => {
                    if (data.success && Array.isArray(data.produits)) {
                        const produitsGabarit = ouvrageProductsManager.applyGabarit(window.currentOuvrageId, data.produits);
                        if (produitTableBody) {
                            produitTableBody.innerHTML = '';
                            produitsGabarit.forEach(p => ajouterProduitRow(p));
                            calculerTotalProduits();
                        }
                    }
                })
                .catch(err => console.error('Erreur chargement produits gabarit', err));
        });
    }
});