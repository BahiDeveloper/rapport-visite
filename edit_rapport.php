<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/config/config.php';

if (!isset($_GET['id']) || empty($_GET['id'])) {
    header('Location: index.php');
    exit;
}

$rapportId = (int) $_GET['id'];

$pageTitle = "Édition du Rapport - DYM Rapport";
$extraCss = [
    'assets/css/rapport-form.css',
];
include 'includes/header.php';

$mode = 'edit';
$rapport = [];
$acteurs = [];
$ouvrages = [];
$photosParOuvrage = [];
$options = [
    'show_client_search' => false,
    'show_acteurs' => true,
    'rapport_id' => $rapportId,
];
?>

<div class="container mt-4">
    <h1 class="text-center">Édition du Rapport</h1>

    <?php include 'views/rapports/partials/_form.php'; ?>

    <?php
    $previewOptions = [
        'show_code_projet' => true,
        'extra_card_header_class' => 'text-white',
        'actors_empty_message' => 'Aucun acteur ajouté',
        'ouvrages_empty_message' => 'Aucun ouvrage enregistré',
        'photos_empty_message' => 'Aucune photo disponible pour ce rapport.',
    ];
    include 'views/rapports/partials/_preview.php';
    unset($previewOptions);
    ?>

</div>

<script src="assets/js/api-utils.js"></script>
<script src="assets/js/rapport-form.js"></script>
<script src="assets/js/edit-rapport.js"></script>

<?php $includeApiUtils = false; ?>
<?php include 'includes/footer.php'; ?>
