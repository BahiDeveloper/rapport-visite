// assets/js/galerie.js
$(document).ready(function() {
    // Configuration
    const API_BASE = 'api/gallery.php';
    let currentFilters = {
        client_id: '',
        rapport_id: '',
        ouvrage_id: ''
    };
    
    // Initialisation
    initGallery();
    
    // Initialiser la galerie
    function initGallery() {
        loadFilters();
        loadGalleryData();
        
        // Événements
        $('#filterClient').on('change', handleFilterChange);
        $('#filterProjet').on('change', handleFilterChange);
        $('#filterOuvrage').on('change', handleFilterChange);
        $('#resetFilters').on('click', resetFilters);
        $('#expandAllBtn').on('click', toggleExpandAll);
    }
    
    // Charger les filtres
    function loadFilters() {
        $.get(API_BASE + '?action=get_filters', function(response) {
            const data = JSON.parse(response);
            
            if (data.success) {
                // Peupler les filtres
                populateClientFilter(data.clients);
                updateStats(data);
            }
        });
    }
    
    // Peupler le filtre client
    function populateClientFilter(clients) {
        const $filter = $('#filterClient');
        $filter.empty().append('<option value="">Tous les clients</option>');
        
        clients.forEach(client => {
            $filter.append(
                `<option value="${client.id}">
                    ${client.nom} (${client.nb_photos} photo${client.nb_photos > 1 ? 's' : ''})
                </option>`
            );
        });
    }
    
    // Charger les données de la galerie
    function loadGalleryData() {
        const params = new URLSearchParams(currentFilters);
        
        $('#loading').show();
        $('#gallery-content').hide();
        $('#empty-state').hide();
        
        $.get(API_BASE + '?action=get_photos&' + params.toString(), function(response) {
            $('#loading').hide();
            const data = JSON.parse(response);
            
            if (data.success && data.total > 0) {
                renderGallery(data.data);
                $('#gallery-content').show();
            } else {
                $('#empty-state').show();
            }
        });
    }
    
    // Rendre la galerie
    function renderGallery(data) {
        const $gallery = $('#gallery-content');
        $gallery.empty();
        
        // Construction de l'HTML pour la galerie
        let html = '<div class="accordion clients-accordion" id="clientsAccordion">';
        
        for (const [clientId, clientData] of Object.entries(data)) {
            html += renderClientSection(clientId, clientData);
        }
        
        html += '</div>';
        $gallery.html(html);
        
        // Initialiser lightbox
        lightbox.option({
            'resizeDuration': 200,
            'wrapAround': true,
            'albumLabel': 'Photo %1 sur %2'
        });
    }
    
    // Gérer le changement de filtre
    function handleFilterChange() {
        currentFilters.client_id = $('#filterClient').val();
        currentFilters.rapport_id = $('#filterProjet').val();
        currentFilters.ouvrage_id = $('#filterOuvrage').val();
        
        // Mettre à jour les filtres dépendants
        if (this.id === 'filterClient') {
            updateProjectFilter(currentFilters.client_id);
        } else if (this.id === 'filterProjet') {
            updateWorkFilter(currentFilters.rapport_id);
        }
        
        // Charger les nouvelles données
        loadGalleryData();
    }
    
    // Réinitialiser les filtres
    function resetFilters() {
        $('#filterClient, #filterProjet, #filterOuvrage').val('');
        currentFilters = {
            client_id: '',
            rapport_id: '',
            ouvrage_id: ''
        };
        loadGalleryData();
    }
    
    // Basculer l'expansion de tous les éléments
    function toggleExpandAll() {
        // Implémentation de la fonctionnalité d'expansion
    }
    
    // Mettre à jour les statistiques
    function updateStats(data) {
        $('#total-clients').text(data.clients.length);
        // Les autres stats seraient calculées côté serveur dans une version complète
    }
});