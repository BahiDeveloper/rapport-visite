/**
 * Gestion de la recherche des clients existants et des versions de rapport
 */
document.addEventListener('DOMContentLoaded', function() {
    // Éléments DOM pour la recherche de clients
    const searchInput = document.getElementById('search-client');
    const searchBtn = document.getElementById('btn-search-client');
    const searchResults = document.getElementById('search-results');
    const selectedClientInfo = document.getElementById('selected-client-info');
    const selectedClientName = document.getElementById('selected-client-name');
    const selectedClientId = document.getElementById('selected-client-id');
    const clientVersionInfo = document.getElementById('client-version-info');
    const lastVersionSpan = document.getElementById('client-last-version');
    const clearSelectionBtn = document.getElementById('btn-clear-selection');
    
    // Éléments du formulaire client
    const nomClientInput = document.getElementById('nom-client');
    const telephoneInput = document.getElementById('telephone-client');
    const emailInput = document.getElementById('email-client');
    const localisationInput = document.getElementById('localisation-client');
    const enChantierCheckbox = document.getElementById('en-chantier');
    const habitationCheckbox = document.getElementById('habitation');
    const autresCheckbox = document.getElementById('autres');
    
    // Initialisation des événements
    if (searchBtn) {
        searchBtn.addEventListener('click', searchClients);
    }
    
    if (searchInput) {
        searchInput.addEventListener('keyup', function(e) {
            if (e.key === 'Enter') {
                searchClients();
            }
        });
    }
    
    if (clearSelectionBtn) {
        clearSelectionBtn.addEventListener('click', clearClientSelection);
    }
    
    if (autresCheckbox) {
        autresCheckbox.addEventListener('change', function() {
            const autresContainer = document.getElementById('autres-container');
            if (autresContainer) {
                autresContainer.classList.toggle('d-none', !this.checked);
            }
        });
    }

    // SUPPRIMÉ: L'écouteur pour le bouton d'ajout d'acteur est maintenant géré dans rapport-form.js
    // via la délégation d'événements (data-action="add-acteur")

    /**
     * Affiche les résultats de recherche
     */
    function displaySearchResults(clients) {
        if (!searchResults) return;
        
        searchResults.innerHTML = '';
        
        if (clients.length === 0) {
            searchResults.innerHTML = '<div class="alert alert-info">Aucun client trouvé.</div>';
            return;
        }
        
        clients.forEach(client => {
            const clientItem = document.createElement('button');
            clientItem.type = 'button';
            clientItem.className = 'list-group-item list-group-item-action';
            clientItem.innerHTML = `
                <div class="d-flex w-100 justify-content-between">
                    <h6 class="mb-1">${client.nom}</h6>
                    <small>${client.localisation || ''}</small>
                </div>
                <p class="mb-1">Tél: ${client.telephone || 'Non spécifié'}</p>
                ${client.email ? `<small>Email: ${client.email}</small>` : ''}
            `;
            
            // Événement au clic pour sélectionner ce client
            clientItem.addEventListener('click', () => selectClient(client));
            
            searchResults.appendChild(clientItem);
        });
        
        // Afficher la liste des résultats
        searchResults.classList.remove('d-none');
    }
    
    /**
     * Recherche les clients correspondant au terme saisi
     */
    function searchClients() {
        // Vérifier que l'input de recherche existe
        if (!searchInput || !searchResults) return;
        
        const searchTerm = searchInput.value.trim();
        
        // Vérifier la longueur du terme de recherche
        if (searchTerm.length < 2) {
            searchResults.innerHTML = '<div class="alert alert-warning">Veuillez saisir au moins 2 caractères.</div>';
            return;
        }
        
        // Afficher un indicateur de chargement
        searchResults.innerHTML = '<div class="text-center"><div class="spinner-border spinner-border-sm text-primary" role="status"></div> Recherche en cours...</div>';
        searchResults.classList.remove('d-none');
        
        // Effectuer la requête AJAX
        const searchUrl = 'api/search_clients.php?term=' + encodeURIComponent(searchTerm);
        
        console.group('Client Search Debug');
        console.log('Search URL:', searchUrl);
        
        fetch(searchUrl)
            .then(response => {
                console.log('Response Status:', response.status);
                console.log('Response Headers:', Object.fromEntries(response.headers.entries()));
                
                // Vérification du type de contenu
                const contentType = response.headers.get('content-type');
                console.log('Content Type:', contentType);
                
                // Lire le texte brut pour débogage
                return response.text().then(text => {
                    console.log('Raw Response Text:', text);
                    
                    // Vérifier le contenu avant de parser
                    if (!contentType || !contentType.includes('application/json')) {
                        throw new Error(`Invalid content type. Received: ${text}`);
                    }
                    
                    // Tenter de parser le JSON
                    try {
                        return JSON.parse(text);
                    } catch (jsonError) {
                        console.error('JSON Parsing Error:', jsonError);
                        throw new Error(`JSON parsing failed: ${jsonError.message}\nResponse: ${text}`);
                    }
                });
            })
            .then(data => {
                console.log('Parsed Data:', data);
                console.groupEnd();
                
                if (data.success) {
                    if (data.clients.length === 0) {
                        searchResults.innerHTML = '<div class="alert alert-info">Aucun client trouvé.</div>';
                    } else {
                        displaySearchResults(data.clients);
                    }
                } else {
                    console.error('Search Error:', data);
                    searchResults.innerHTML = `<div class="alert alert-warning">Erreur: ${data.message || 'Erreur inconnue'}</div>`;
                }
            })
            .catch(error => {
                console.groupEnd();
                console.error('Complete Error:', error);
                
                searchResults.innerHTML = `
                    <div class="alert alert-danger">
                        Erreur de connexion au serveur: 
                        <pre>${error.message}</pre>
                    </div>
                `;
                
                // Optionnel : Toast d'erreur avec SweetAlert
                if (typeof Swal !== 'undefined') {
                    Swal.fire({
                        icon: 'error',
                        title: 'Erreur de recherche',
                        text: error.message,
                        toast: true,
                        position: 'top-end',
                        showConfirmButton: false,
                        timer: 3000
                    });
                }
            });
    }
    
    /**
     * Sélectionne un client parmi les résultats
     */
    function selectClient(client) {
        if (!selectedClientInfo || !selectedClientName || !selectedClientId) return;
        
        // Remplir les champs du formulaire
        if (nomClientInput) nomClientInput.value = client.nom;
        if (telephoneInput) telephoneInput.value = client.telephone || '';
        if (emailInput) emailInput.value = client.email || '';
        if (localisationInput) localisationInput.value = client.localisation || '';
        if (enChantierCheckbox) enChantierCheckbox.checked = client.en_chantier == 1;
        if (habitationCheckbox) habitationCheckbox.checked = client.habitation == 1;
        
        // Afficher les informations de sélection
        selectedClientName.textContent = client.nom;
        selectedClientId.value = client.id;
        selectedClientInfo.classList.remove('d-none');
        
        // Masquer les résultats de recherche
        searchResults.classList.add('d-none');
        
        // Récupérer les rapports de ce client pour déterminer la version
        const reportsUrl = 'api/client_reports.php?client_id=' + client.id;

        fetch(reportsUrl)
            .then(response => {
                console.group('Client Reports Debug');
                console.log('Full response:', response);
                console.log('Response status:', response.status);
                console.log('Response headers:', Object.fromEntries(response.headers.entries()));
                
                const contentType = response.headers.get('content-type');
                console.log('Content Type:', contentType);
                
                if (!contentType || !contentType.includes('application/json')) {
                    return response.text().then(text => {
                        console.error('Non-JSON response:', text);
                        throw new Error(`Expected JSON, got ${contentType}: ${text}`);
                    });
                }
                
                return response.json(); // Utiliser directement json() ici
            })
            .then(data => {
                console.log('Parsed data:', data);
                console.groupEnd();
                
                if (data.success && data.reports && data.reports.length > 0) {
                    // Analyser le dernier rapport pour extraire la version
                    const lastReport = data.reports[0]; // Le premier est le plus récent
                    const codeProjet = lastReport.code_projet;
                    
                    // Extraire la version du code projet (format P027-03-25-V0/M)
                    const versionMatch = codeProjet.match(/V(\d+)/);
                    if (versionMatch && lastVersionSpan && clientVersionInfo) {
                        const lastVersion = parseInt(versionMatch[1]);
                        const newVersion = lastVersion + 1;
                        
                        // Mettre à jour l'affichage
                        lastVersionSpan.textContent = 'V' + lastVersion;
                        
                        // Extraire la taille du projet
                        const tailleMatch = codeProjet.match(/\/([GPM])$/);
                        const taille = tailleMatch ? tailleMatch[1] : 'M';
                        
                        // Stocker les informations de version pour le formulaire
                        clientVersionInfo.value = JSON.stringify({
                            lastVersion: lastVersion,
                            newVersion: newVersion,
                            codeProjet: codeProjet,
                            taille: taille
                        });
                        
                        // Sélectionner la taille du projet correspondante
                        const tailleRadios = document.querySelectorAll('input[name="taille_projet"]');
                        tailleRadios.forEach(radio => {
                            if (radio.value === taille) {
                                radio.checked = true;
                            }
                        });
                    }
                } else {
                    console.log('Aucun rapport trouvé pour ce client');
                    
                    // Réinitialiser les valeurs par défaut si aucun rapport
                    if (lastVersionSpan) lastVersionSpan.textContent = 'V0';
                    if (clientVersionInfo) clientVersionInfo.value = JSON.stringify({
                        lastVersion: 0,
                        newVersion: 1,
                        codeProjet: '',
                        taille: 'M'
                    });
                }
            })
            .catch(error => {
                console.groupEnd();
                console.error('Erreur lors de la récupération des rapports:', error);
                
                // Afficher l'erreur de manière conviviale
                if (typeof Swal !== 'undefined') {
                    Swal.fire({
                        icon: 'error',
                        title: 'Erreur',
                        text: `Impossible de récupérer les rapports du client: ${error.message}`,
                        toast: true,
                        position: 'top-end',
                        showConfirmButton: false,
                        timer: 3000
                    });
                } else {
                    alert(`Erreur: ${error.message}`);
                }
            });
    }
    
    /**
     * Efface la sélection du client
     */
    function clearClientSelection() {
        if (!selectedClientInfo || !selectedClientId || !clientVersionInfo) return;
        
        // Masquer l'information du client sélectionné
        selectedClientInfo.classList.add('d-none');
        
        // Réinitialiser les valeurs stockées
        selectedClientId.value = '';
        clientVersionInfo.value = '';
        
        // Réinitialiser les champs du formulaire
        if (nomClientInput) nomClientInput.value = '';
        if (telephoneInput) telephoneInput.value = '';
        if (emailInput) emailInput.value = '';
        if (localisationInput) localisationInput.value = '';
        if (enChantierCheckbox) enChantierCheckbox.checked = false;
        if (habitationCheckbox) habitationCheckbox.checked = false;
    }

    // Fonction d'ajout d'acteur (à adapter selon votre implémentation existante)
    // SUPPRIMÉ: La fonction ajouterActeur() est maintenant gérée uniquement dans rapport-form.js
    // pour éviter les duplications et les conflits
});