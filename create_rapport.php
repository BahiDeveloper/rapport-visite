<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/config/config.php';

$pageTitle = "Création d'un Nouveau Rapport - DYM Rapport";
$extraCss = [
    'assets/css/rapport-form.css',
];
include 'includes/header.php';

$mode = 'create';
$rapport = [
    'nom' => '',
    'telephone' => '',
    'email' => '',
    'localisation' => '',
    'en_chantier' => 0,
    'habitation' => 0,
    'autre' => 0,
    'autreDetails' => '',
    'taille_projet' => 'M',
];
$acteurs = [];
$ouvrages = [];
$photosParOuvrage = [];
$options = [
    'show_client_search' => true,
    'show_acteurs' => true,
];
?>

<div class="container mt-4">
    <h1 class="text-center">Création d'un Nouveau Rapport</h1>

    <?php include 'views/rapports/partials/_form.php'; ?>

    <?php
    $previewOptions = [
        'show_code_projet' => false,
    ];
    include 'views/rapports/partials/_preview.php';
    unset($previewOptions);
    ?>

</div>

<script src="assets/js/api-utils.js"></script>
<script src="assets/js/rapport-form.js"></script>
<script>
document.addEventListener('DOMContentLoaded', function () {
    if (window.DYM && window.DYM.RapportForm) {
        window.DYM.RapportForm.init({ mode: 'create' });
    }
});
</script>

<?php $includeApiUtils = false; ?>
<?php include 'includes/footer.php'; ?>