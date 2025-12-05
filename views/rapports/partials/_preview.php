<?php
$previewOptions = $previewOptions ?? [];
$showCodeProjet = !empty($previewOptions['show_code_projet']);
$codeProjetLabel = $previewOptions['code_projet_label'] ?? 'Code Projet';
$actorsEmptyMessage = array_key_exists('actors_empty_message', $previewOptions)
    ? $previewOptions['actors_empty_message']
    : null;
$ouvragesEmptyMessage = array_key_exists('ouvrages_empty_message', $previewOptions)
    ? $previewOptions['ouvrages_empty_message']
    : null;
$photosEmptyMessage = array_key_exists('photos_empty_message', $previewOptions)
    ? $previewOptions['photos_empty_message']
    : null;
$extraCardHeaderClass = trim($previewOptions['extra_card_header_class'] ?? '');
$cardHeaderClass = trim('d-flex align-items-center bg-success ' . $extraCardHeaderClass);
?>

<div class="card step my-4 shadow" id="step-4">
    <div class="card-header <?php echo htmlspecialchars($cardHeaderClass); ?>">
        <i class="fas fa-file-alt fa-lg me-2"></i>
        <span>Aperçu du PDF</span>
    </div>
    <div class="card-body shadow p-3" id="preview-content">
        <div class="text-center mb-3">
            <img src="assets/img/logo.png" alt="Logo Entreprise" class="rapport-logo">
        </div>

        <h3 class="text-center">Rapport de Visite</h3>
        <?php if ($showCodeProjet): ?>
            <p class="text-center"><?php echo htmlspecialchars($codeProjetLabel); ?> : <span id="preview-code-projet"></span></p>
        <?php endif; ?>
        <hr>

        <div class="row" id="client-info">
            <div class="col-md-6">
                <h5><i class="fas fa-users"></i> Liste des Acteurs</h5>
                <div id="preview-acteurs" class="table-responsive">
                    <table class="table table-striped table-bordered">
                        <thead>
                            <tr>
                                <th>Nom de l'acteur</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if ($actorsEmptyMessage !== null): ?>
                                <tr>
                                    <td class="text-center text-muted"><?php echo htmlspecialchars($actorsEmptyMessage); ?></td>
                                </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
            <div class="col-md-6">
                <h5><i class="fas fa-user"></i> Information client</h5>
                <div class="info">
                    <p><strong>Nom :</strong> <span id="preview-nom"></span></p>
                    <p><strong>Téléphone :</strong> <span id="preview-telephone"></span></p>
                    <p><strong>Email :</strong> <span id="preview-email"></span></p>
                    <p><strong>Localisation :</strong> <span id="preview-localisation"></span></p>
                    <p><strong>En chantier :</strong> <span id="preview-en-chantier"></span></p>
                    <p><strong>Habitation :</strong> <span id="preview-habitation"></span></p>
                    <p><strong>Autre detail :</strong> <span id="preview-autre"></span></p>
                </div>
            </div>
        </div>

        <hr>

        <h5><i class="fas fa-briefcase"></i> Liste des Ouvrages</h5>
        <div class="table-responsive" id="ouvrages-info">
            <table id="preview-ouvrages" class="table table-bordered table-striped table-hover">
                <thead>
                    <tr>
                        <th>Type</th>
                        <th>Designation</th>
                        <th>Nombre</th>
                        <th>Longueur (mm)</th>
                        <th>Largeur (mm)</th>
                        <th>Hauteur (mm)</th>
                        <th>Observation</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if ($ouvragesEmptyMessage !== null): ?>
                        <tr>
                            <td colspan="7" class="text-center text-muted"><?php echo htmlspecialchars($ouvragesEmptyMessage); ?></td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>

        <hr>

        <h5><i class="fas fa-camera-retro"></i> Photos Associées</h5>
        <hr>
        <div class="row" id="preview-photos">
            <?php if ($photosEmptyMessage !== null): ?>
                <div class="col-12 text-center text-muted"><?php echo htmlspecialchars($photosEmptyMessage); ?></div>
            <?php endif; ?>
        </div>

        <div class="text-center mt-3">
            <button type="button" class="btn btn-secondary" data-action="prev-step">
                <i class="fas fa-arrow-left"></i> Étape Précédente
            </button>
            <button type="button" class="btn btn-success" data-action="generate-pdf">
                <i class="fas fa-file-pdf"></i> Télécharger le Rapport PDF
            </button>
        </div>
    </div>
</div>
