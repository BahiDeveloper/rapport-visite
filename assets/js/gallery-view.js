/**
 * Gestion du changement de mode d'affichage de la galerie.
 * Les boutons portant l'attribut data-view appliquent une classe
 * au conteneur #gallery pour basculer entre les différentes vues
 * (grid, list, masonry, timeline, table).
 */
document.addEventListener('DOMContentLoaded', function () {
    const gallery = document.getElementById('gallery');
    const buttons = document.querySelectorAll('.view-selector [data-view]');
    if (!gallery || buttons.length === 0) return;

    const views = ['grid-view', 'list-view', 'masonry-view', 'timeline-view', 'table-view'];

    buttons.forEach(btn => {
        btn.addEventListener('click', () => {
            buttons.forEach(b => b.classList.remove('active'));
            btn.classList.add('active');
            views.forEach(v => gallery.classList.remove(v));
            gallery.classList.add(btn.getAttribute('data-view'));
        });
    });
});