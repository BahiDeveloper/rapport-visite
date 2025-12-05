// Fichier: assets/js/notifications.js

/**
 * Module de gestion des notifications
 */
const NotificationsManager = (function() {
    // Variables privées
    let checkInterval = null;
    const checkTime = 60000; // Vérifier toutes les 60 secondes
    
    // Méthodes privées
    
    /**
     * Met à jour le compteur de notifications dans la navbar
     */
    const updateNotificationCounter = function() {
        $.ajax({
            url: 'controller/notifications_ajax.php',
            method: 'POST',
            data: {
                action: 'get_count'
            },
            dataType: 'json',
            success: function(response) {
                if (response.success) {
                    const count = response.count;
                    const notificationsDropdown = $('#notificationsDropdown');
                    
                    // Supprimer le badge existant
                    notificationsDropdown.find('.badge').remove();
                    
                    // Ajouter un badge s'il y a des notifications non lues
                    if (count > 0) {
                        const badge = $('<span class="position-absolute top-0 start-100 translate-middle badge rounded-pill bg-danger"></span>');
                        badge.text(count > 99 ? '99+' : count);
                        badge.append('<span class="visually-hidden">notifications non lues</span>');
                        notificationsDropdown.append(badge);
                    }
                }
            }
        });
    };
    
    /**
     * Met à jour le contenu du dropdown de notifications
     */
    const updateNotificationDropdown = function() {
        $.ajax({
            url: 'controller/notifications_ajax.php',
            method: 'POST',
            data: {
                action: 'get_recent',
                limit: 5
            },
            dataType: 'json',
            success: function(response) {
                if (response.success) {
                    const notifications = response.notifications;
                    const dropdownContent = $('.notification-dropdown');
                    
                    // Vider le contenu actuel sauf l'en-tête
                    dropdownContent.find('.dropdown-item, .text-center:not(:last-child)').remove();
                    
                    if (notifications.length === 0) {
                        // Afficher un message si pas de notifications
                        const emptyState = $('<div class="text-center py-3"></div>');
                        emptyState.html('<i class="fas fa-bell-slash text-muted"></i><p class="mb-0 text-muted">Aucune notification</p>');
                        dropdownContent.append(emptyState);
                    } else {
                        // Ajouter les notifications
                        for (let i = 0; i < notifications.length; i++) {
                            const notif = notifications[i];
                            
                            // Calculer le temps relatif
                            const date = new Date(notif.created_at);
                            const now = new Date();
                            const diffMs = now - date;
                            const diffDays = Math.floor(diffMs / (1000 * 60 * 60 * 24));
                            const diffHours = Math.floor(diffMs / (1000 * 60 * 60));
                            const diffMinutes = Math.floor(diffMs / (1000 * 60));
                            
                            let timeAgo;
                            if (diffDays > 0) {
                                timeAgo = `Il y a ${diffDays}j`;
                            } else if (diffHours > 0) {
                                timeAgo = `Il y a ${diffHours}h`;
                            } else if (diffMinutes > 0) {
                                timeAgo = `Il y a ${diffMinutes}m`;
                            } else {
                                timeAgo = `À l'instant`;
                            }
                            
                            // Créer l'élément de notification
                            const item = $('<a class="dropdown-item py-2 border-bottom"></a>');
                            item.attr('href', `notification_detail.php?id=${notif.id}`);
                            
                            if (!parseInt(notif.is_read)) {
                                item.addClass('bg-light');
                            }
                            
                            const header = $('<div class="d-flex justify-content-between align-items-center"></div>');
                            const title = $('<span class="notification-title"></span>').text(notif.titre);
                            const time = $('<small class="text-muted notification-time"></small>').text(timeAgo);
                            
                            header.append(title).append(time);
                            
                            const message = $('<div class="notification-message"></div>').text(notif.message);
                            
                            item.append(header).append(message);
                            
                            // Ajouter un lien vers le devis si disponible
                            if (notif.devis_id) {
                                const devisInfo = $('<div class="text-primary small mt-1"></div>');
                                devisInfo.html(`<i class="fas fa-file-invoice-dollar"></i> Devis: ${notif.code_devis || 'N/A'}`);
                                item.append(devisInfo);
                            }
                            
                            // Ajouter au dropdown
                            dropdownContent.prepend(item);
                        }
                        
                        // Ajouter bouton "Tout marquer comme lu" s'il y a des notifications non lues
                        const unreadCount = notifications.filter(n => !parseInt(n.is_read)).length;
                        
                        if (unreadCount > 0) {
                            const markAllBtn = $('<button class="btn btn-sm btn-link text-decoration-none mark-all-read">Tout marquer comme lu</button>');
                            dropdownContent.find('.d-flex.justify-content-between').append(markAllBtn);
                            
                            // Attacher l'événement
                            markAllBtn.on('click', function(e) {
                                e.preventDefault();
                                e.stopPropagation();
                                
                                $.ajax({
                                    url: 'controller/notifications_ajax.php',
                                    method: 'POST',
                                    data: {
                                        action: 'mark_all_read'
                                    },
                                    dataType: 'json',
                                    success: function(response) {
                                        if (response.success) {
                                            // Mettre à jour l'interface
                                            updateNotificationCounter();
                                            updateNotificationDropdown();
                                        }
                                    }
                                });
                            });
                        }
                    }
                }
            }
        });
    };
    
    // Méthodes publiques
    return {
        /**
         * Initialise le gestionnaire de notifications
         */
        init: function() {
            // Mettre à jour les notifications au chargement
            updateNotificationCounter();
            
            // Mettre à jour le dropdown lors de l'ouverture
            $(document).on('click', '#notificationsDropdown', function() {
                updateNotificationDropdown();
            });
            
            // Marquer une notification comme lue au clic
            $(document).on('click', '.dropdown-item', function() {
                const notificationId = $(this).data('notification-id');
                
                if (notificationId) {
                    $.ajax({
                        url: 'controller/notifications_ajax.php',
                        method: 'POST',
                        data: {
                            action: 'mark_read',
                            notification_id: notificationId
                        },
                        dataType: 'json'
                    });
                }
            });
            
            // Configurer la vérification périodique des notifications
            this.startPeriodicCheck();
        },
        
        /**
         * Démarre la vérification périodique des notifications
         */
        startPeriodicCheck: function() {
            if (checkInterval !== null) {
                clearInterval(checkInterval);
            }
            
            checkInterval = setInterval(function() {
                updateNotificationCounter();
                
                // Mettre à jour le dropdown s'il est ouvert
                if ($('.notification-dropdown').is(':visible')) {
                    updateNotificationDropdown();
                }
            }, checkTime);
        },
        
        /**
         * Arrête la vérification périodique des notifications
         */
        stopPeriodicCheck: function() {
            if (checkInterval !== null) {
                clearInterval(checkInterval);
                checkInterval = null;
            }
        }
    };
})();

// Initialiser le gestionnaire de notifications au chargement de la page
$(document).ready(function() {
    NotificationsManager.init();
});