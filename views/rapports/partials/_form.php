<?php
$mode = $mode ?? 'create';
$rapport = $rapport ?? [];
$acteurs = $acteurs ?? [];
$ouvrages = $ouvrages ?? [];
$photosParOuvrage = $photosParOuvrage ?? [];
$options = $options ?? [];

$showClientSearch = $options['show_client_search'] ?? ($mode === 'create');
$showActeurs = $options['show_acteurs'] ?? true;
$rapportIdValue = $options['rapport_id'] ?? ($rapport['rapport_id'] ?? null);
$clientIdValue = $rapport['client_id'] ?? ($options['client_id'] ?? null);
$codeProjetValue = $options['code_projet'] ?? ($rapport['code_projet'] ?? null);

$tailleProjet = $rapport['taille_projet'] ?? 'M';
$enChantierChecked = !empty($rapport['en_chantier']);
$habitationChecked = !empty($rapport['habitation']);
$autreChecked = !empty($rapport['autre']) || !empty($rapport['autres']) || !empty($rapport['autreDetails']) || !empty($rapport['autres-text']);
$autreDetailsValue = $rapport['autreDetails'] ?? $rapport['autres-text'] ?? '';

$telephoneAttributes = $mode === 'edit'
    ? ' maxlength="14" data-format-telephone="1"'
    : ' data-format-telephone="1"';

$acteursList = $acteurs;
if (empty($acteursList)) {
    $defaultActeurName = $rapport['nom'] ?? '';
    $acteursList[] = ['nom' => $defaultActeurName];
}
?>

<!-- Barre de progression avec icônes -->
<div class="progress my-4">
    <div class="progress-bar d-flex align-items-center bg-success progress-initial" role="progressbar" id="progress-bar"
        data-step="Étape 1/3">
        <i class="fas fa-user-check me-2"></i> Étape 1/3 : Informations Client
    </div>
</div>

<!-- Icônes des étapes -->
<div class="d-flex justify-content-between my-3">
    <div class="step-item text-center">
        <i class="fas fa-user-circle active fa-2x"></i>
        <p class="mt-2">Client</p>
    </div>
    <div class="step-item text-center">
        <i class="fas fa-clipboard-list fa-2x"></i>
        <i class="fas fa-camera fa-2x"></i>
        <p class="mt-2">Ouvrage et photo</p>
    </div>
    <div class="step-item text-center">
        <i class="fas fa-file-pdf fa-2x"></i>
        <p class="mt-2">Rapport</p>
    </div>
</div>

<!-- Étape 1: Formulaire d'informations client -->
<div class="container step active" id="step-1">
    <form id="form-client" class="needs-validation" novalidate>
        <?php if ($mode === 'edit' && $rapportIdValue !== null): ?>
            <input type="hidden" name="rapport_id" value="<?php echo htmlspecialchars($rapportIdValue); ?>">
        <?php endif; ?>
        <?php if ($mode === 'edit' && $clientIdValue !== null): ?>
            <input type="hidden" name="client_id" value="<?php echo htmlspecialchars($clientIdValue); ?>">
        <?php endif; ?>
        <?php if ($mode === 'edit' && $codeProjetValue !== null): ?>
            <input type="hidden" name="code_projet" value="<?php echo htmlspecialchars($codeProjetValue); ?>">
        <?php endif; ?>

        <div class="row">
            <div class="col-md-12">
                <?php if ($showClientSearch): ?>
                    <!-- Section de recherche client -->
                    <div class="card shadow-sm mb-4">
                        <div class="card-header bg-primary text-white">
                            <h5 class="mb-0"><i class="fas fa-search me-2"></i>Rechercher un client existant</h5>
                        </div>
                        <div class="card-body">
                            <div class="mb-3">
                                <div class="input-group">
                                    <input type="text" class="form-control" id="search-client" placeholder="Entrez le nom du client...">
                                    <button class="btn btn-outline-secondary" type="button" id="btn-search-client">
                                        <i class="fas fa-search"></i> Rechercher
                                    </button>
                                </div>
                                <!-- Résultats de recherche -->
                                <div id="search-results" class="list-group mt-2 d-none">
                                    <!-- Les résultats seront ajoutés ici dynamiquement -->
                                </div>
                                <!-- Client sélectionné -->
                                <div id="selected-client-info" class="mt-2 d-none">
                                    <div class="alert alert-info">
                                        <div class="d-flex justify-content-between align-items-center">
                                            <span><strong>Client sélectionné:</strong> <span id="selected-client-name"></span></span>
                                            <button type="button" class="btn btn-sm btn-outline-secondary" id="btn-clear-selection">
                                                <i class="fas fa-times"></i> Effacer
                                            </button>
                                        </div>
                                        <div class="mt-2" id="version-info">
                                            <span class="badge bg-secondary">Dernière version: <span id="client-last-version">V0</span></span>
                                            <input type="hidden" id="client-version-info" name="client-version-info" value="">
                                            <input type="hidden" name="selected_client_id" id="selected-client-id" value="">
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                <?php endif; ?>

                <?php if ($showActeurs): ?>
                    <!-- Section des acteurs -->
                    <div class="card shadow-sm mb-4">
                        <div class="card-header bg-primary text-white">
                            <h5 class="mb-0"><i class="fas fa-users me-2"></i>Acteurs</h5>
                        </div>
                        <div class="card-body">
                            <div id="acteurs-container">
                                <?php foreach ($acteursList as $index => $acteur): ?>
                                    <div class="row acteur-row mb-3">
                                        <div class="col">
                                            <?php if ($index === 0): ?>
                                                <label class="form-label" for="acteur-principal">Nom de l'acteur principal <span class="text-danger">*</span></label>
                                                <input type="text" class="form-control" name="acteur_nom[]" id="acteur-principal"
                                                    placeholder="Nom de l'acteur" required value="<?php echo htmlspecialchars($acteur['nom'] ?? ''); ?>">
                                                <div class="invalid-feedback">
                                                    Veuillez entrer le nom de l'acteur principal.
                                                </div>
                                            <?php else: ?>
                                                <label class="form-label">Acteur secondaire</label>
                                                <div class="input-group">
                                                    <input type="text" class="form-control" name="acteur_nom[]" placeholder="Nom de l'acteur" required value="<?php echo htmlspecialchars($acteur['nom'] ?? ''); ?>">
                                                    <button type="button" class="btn btn-danger btn-sm" data-action="remove-acteur">
                                                        <i class="fas fa-trash"></i>
                                                    </button>
                                                </div>
                                                <div class="invalid-feedback">
                                                    Veuillez entrer le nom de l'acteur.
                                                </div>
                                            <?php endif; ?>
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                            <button type="button" class="btn btn-sm btn-outline-primary<?php echo $mode === 'edit' ? ' mt-2' : ''; ?>" id="btn-add-acteur" data-action="add-acteur">
                                <i class="fas fa-plus"></i> Ajouter un acteur secondaire
                            </button>
                        </div>
                    </div>
                <?php endif; ?>

                <!-- Informations client -->
                <div class="card shadow-sm mb-4">
                    <div class="card-header bg-primary text-white">
                        <h5 class="mb-0"><i class="fas fa-user-plus me-2"></i>Informations Client</h5>
                    </div>
                    <div class="card-body">
                        <div class="row">
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label for="nom-client" class="form-label">Nom du client <span class="text-danger">*</span></label>
                                    <input type="text" class="form-control" id="nom-client" name="nom-client"
                                        value="<?php echo htmlspecialchars($rapport['nom'] ?? ''); ?>" required>
                                    <div class="invalid-feedback">
                                        Veuillez entrer le nom du client.
                                    </div>
                                </div>
                                <div class="mb-3">
                                    <label for="telephone-client" class="form-label">Téléphone <span class="text-danger">*</span></label>
                                    <input type="tel" class="form-control" id="telephone-client" name="telephone-client"<?php echo $telephoneAttributes; ?>
                                        value="<?php echo htmlspecialchars($rapport['telephone'] ?? ''); ?>" required>
                                    <div class="invalid-feedback">
                                        Veuillez entrer un numéro de téléphone valide.
                                    </div>
                                </div>
                                <div class="mb-3">
                                    <label for="email-client" class="form-label">Email</label>
                                    <input type="email" class="form-control" id="email-client" name="email-client"
                                        value="<?php echo htmlspecialchars($rapport['email'] ?? ''); ?>">
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label for="localisation-client" class="form-label">Localisation <span class="text-danger">*</span></label>
                                    <div class="input-group">
                                    <input type="text" class="form-control" id="localisation-client" name="localisation-client"
                                        value="<?php echo htmlspecialchars($rapport['localisation'] ?? ''); ?>" required>
                                        <button class="btn btn-outline-secondary" type="button" id="btn-localisation" data-action="locate-client">
                                            <i class="fas fa-map-marker-alt"></i>
                                        </button>
                                    </div>
                                    <div class="invalid-feedback">
                                        Veuillez entrer une localisation.
                                    </div>
                                </div>
                                <div class="mb-3">
                                    <label class="form-label">État du site</label>
                                    <div class="form-check">
                                        <input class="form-check-input" type="checkbox" id="en-chantier" name="en-chantier" <?php echo $enChantierChecked ? 'checked' : ''; ?>>
                                        <label class="form-check-label" for="en-chantier">En chantier</label>
                                    </div>
                                    <div class="form-check">
                                        <input class="form-check-input" type="checkbox" id="habitation" name="habitation" <?php echo $habitationChecked ? 'checked' : ''; ?>>
                                        <label class="form-check-label" for="habitation">Habitation</label>
                                    </div>
                                    <div class="form-check">
                                        <input class="form-check-input" type="checkbox" id="autres" name="autres" data-action="toggle-autres" <?php echo $autreChecked ? 'checked' : ''; ?>>
                                        <label class="form-check-label" for="autres">Autres</label>
                                    </div>
                                    <div id="autres-container" class="mt-2<?php echo $autreChecked ? '' : ' d-none'; ?>">
                                        <input type="text" class="form-control" id="autres-text" name="<?php echo $mode === 'edit' ? 'autreDetails' : 'autres-text'; ?>"
                                            placeholder="Précisez..." value="<?php echo htmlspecialchars($autreDetailsValue); ?>">
                                    </div>
                                </div>
                                <div class="mb-3">
                                    <label class="form-label">Taille du projet</label>
                                    <div class="form-check">
                                        <input class="form-check-input" type="radio" name="taille_projet" id="taille-petit" value="P" <?php echo $tailleProjet === 'P' ? 'checked' : ''; ?>>
                                        <label class="form-check-label" for="taille-petit">Petit (P)</label>
                                    </div>
                                    <div class="form-check">
                                        <input class="form-check-input" type="radio" name="taille_projet" id="taille-moyen" value="M" <?php echo $tailleProjet === 'M' ? 'checked' : ''; ?>>
                                        <label class="form-check-label" for="taille-moyen">Moyen (M)</label>
                                    </div>
                                    <div class="form-check">
                                        <input class="form-check-input" type="radio" name="taille_projet" id="taille-grand" value="G" <?php echo $tailleProjet === 'G' ? 'checked' : ''; ?>>
                                        <label class="form-check-label" for="taille-grand">Grand (G)</label>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            <div class="text-center">
                <button type="button" class="btn btn-primary" data-action="validate-step-1">
                    Étape Suivante <i class="fas fa-arrow-right"></i>
                </button>
            </div>
        </div>
    </form>
</div>

<!-- Étape 2-3: Ajout d'ouvrages et photos -->
<div class="container step" id="step-2-3">
    <div class="row">
        <div class="col-md-12 d-flex align-items-start justify-content-center mb-3">
            <div class="card my-4 ouvrage shadow bg-body rounded <?php echo $mode === 'edit' ? 'w-100' : ''; ?>">
                <div class="card-header d-flex align-items-center <?php echo $mode === 'edit' ? 'bg-primary text-white' : ''; ?>">
                    <i class="fas fa-cogs fa-lg me-2"></i>
                    <span>Informations sur l'Ouvrage</span>
                </div>
                <div class="card-body" id="form-ouvrage-container">
                    <!-- Formulaires dynamiques pour les ouvrages -->
                    <div id="form-ouvrages">
                        <?php if ($mode === 'edit' && !empty($ouvrages)): ?>
                            <?php foreach ($ouvrages as $index => $ouvrage):
                                $ouvrageIndex = $index + 1;
                                $ouvrageKey = $ouvrage['id'] ?? $ouvrageIndex;
                            ?>
                                <form class="form-ouvrage mb-3 shadow p-3 rounded" id="form-ouvrage-<?php echo $ouvrageIndex; ?>" method="POST"
                                    data-ouvrage-id="<?php echo htmlspecialchars($ouvrageKey); ?>" data-ouvrage-key="<?php echo htmlspecialchars($ouvrageKey); ?>">
                                    <input type="hidden" name="ouvrage_id" value="<?php echo htmlspecialchars($ouvrage['id'] ?? ''); ?>">
                                    <div class="mb-3">
                                        <label for="type-ouvrage-<?php echo $ouvrageIndex; ?>" class="form-label">
                                            <i class="fas fa-hammer"></i> Nom ouvrage
                                        </label>
                                        <textarea class="form-control" id="type-ouvrage-<?php echo $ouvrageIndex; ?>" name="type-ouvrage-<?php echo $ouvrageIndex; ?>" rows="3" required><?php echo htmlspecialchars($ouvrage['type_ouvrage'] ?? ''); ?></textarea>
                                    </div>
                                    <div class="mb-3">
                                        <label for="designation_ouvrage-<?php echo $ouvrageIndex; ?>" class="form-label">
                                            <i class="fas fa-tag"></i> Spécificité
                                        </label>
                                        <textarea class="form-control" id="designation_ouvrage-<?php echo $ouvrageIndex; ?>" name="designation_ouvrage-<?php echo $ouvrageIndex; ?>" rows="3" required><?php echo htmlspecialchars($ouvrage['designation_ouvrage'] ?? ''); ?></textarea>
                                    </div>
                                    <div class="mb-3">
                                        <label class="form-label">
                                            <i class="fas fa-ruler-combined"></i> Dimensions
                                        </label>
                                        <div class="row">
                                            <div class="col"><input type="number" class="form-control" id="nombre-<?php echo $ouvrageIndex; ?>" name="nombre-<?php echo $ouvrageIndex; ?>" placeholder="Nombre" value="<?php echo htmlspecialchars($ouvrage['nombre'] ?? ''); ?>"></div>
                                            <div class="col"><input type="number" class="form-control" id="longueur-<?php echo $ouvrageIndex; ?>" name="longueur-<?php echo $ouvrageIndex; ?>" placeholder="Longueur (mm)" value="<?php echo htmlspecialchars($ouvrage['longueur'] ?? ''); ?>"></div>
                                            <div class="col"><input type="number" class="form-control" id="largeur-<?php echo $ouvrageIndex; ?>" name="largeur-<?php echo $ouvrageIndex; ?>" placeholder="Largeur (mm)" value="<?php echo htmlspecialchars($ouvrage['largeur'] ?? ''); ?>"></div>
                                            <div class="col"><input type="number" class="form-control" id="hauteur-<?php echo $ouvrageIndex; ?>" name="hauteur-<?php echo $ouvrageIndex; ?>" placeholder="Hauteur (mm)" value="<?php echo htmlspecialchars($ouvrage['hauteur'] ?? ''); ?>"></div>
                                        </div>
                                    </div>
                                    <div class="mb-3">
                                        <label for="observation-ouvrage-<?php echo $ouvrageIndex; ?>" class="form-label">
                                            <i class="fas fa-eye"></i> Observation
                                        </label>
                                        <textarea class="form-control" id="observation-ouvrage-<?php echo $ouvrageIndex; ?>" name="observation-ouvrage-<?php echo $ouvrageIndex; ?>" rows="3"><?php echo htmlspecialchars($ouvrage['observation'] ?? ''); ?></textarea>
                                    </div>
                                    <div class="form-photos mt-3" id="photos-<?php echo $ouvrageIndex; ?>">
                                        <label for="photo-file-<?php echo $ouvrageIndex; ?>" class="form-label">
                                            <i class="fas fa-image"></i> Photos associées
                                        </label>
                                        <div class="d-flex flex-wrap align-items-center gap-2">
                                            <input type="file" class="form-control d-none" id="photo-file-<?php echo $ouvrageIndex; ?>" name="photo-<?php echo $ouvrageIndex; ?>" accept="image/*" multiple data-ouvrage-key="<?php echo htmlspecialchars($ouvrageKey); ?>">
                                            <label for="photo-file-<?php echo $ouvrageIndex; ?>" class="btn btn-outline-secondary">
                                                <i class="fas fa-upload me-2"></i> Télécharger des photos
                                            </label>
                                        </div>
                                        <div class="d-flex justify-content-between flex-wrap gap-2 mt-3 photo-container" id="photo-container-<?php echo $ouvrageIndex; ?>" data-ouvrage-key="<?php echo htmlspecialchars($ouvrageKey); ?>">
                                            <?php if (!empty($photosParOuvrage[$ouvrage['id'] ?? ''])):
                                                foreach ($photosParOuvrage[$ouvrage['id']] as $photo): ?>
                                                    <img src="<?php echo htmlspecialchars($photo['chemin_fichier']); ?>" class="img-thumbnail mb-2 object-fit-cover" alt="Photo" data-ouvrage-key="<?php echo htmlspecialchars($ouvrageKey); ?>" data-photo-id="<?php echo htmlspecialchars($photo['id']); ?>" data-action="confirm-photo-removal">
                                            <?php endforeach; endif; ?>
                                        </div>
                                    </div>
                                    <button type="button" class="btn btn-danger remove-ouvrage mt-3<?php echo empty($ouvrage['id']) ? ' remove-ouvrage-hidden' : ''; ?>" data-action="remove-ouvrage" data-ouvrage-id="<?php echo (int) ($ouvrage['id'] ?? 0); ?>">
                                        <i class="fas fa-trash-alt"></i> Supprimer cet ouvrage
                                    </button>
                                </form>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <form class="form-ouvrage mb-3 shadow p-3 rounded" id="form-ouvrage-1" method="POST">
                                <div class="mb-3">
                                    <label for="type-ouvrage-1" class="form-label">
                                        <i class="fas fa-hammer"></i> Nom ouvrage
                                    </label>
                                    <textarea class="form-control" id="type-ouvrage-1" name="type-ouvrage-1" rows="3" required></textarea>
                                </div>
                                <div class="mb-3">
                                    <label for="designation_ouvrage-1" class="form-label">
                                        <i class="fas fa-tag"></i> Spécificité
                                    </label>
                                    <textarea class="form-control" id="designation_ouvrage-1" name="designation_ouvrage-1" rows="3" required></textarea>
                                </div>
                                <div class="mb-3">
                                    <label class="form-label">
                                        <i class="fas fa-ruler-combined"></i> Dimensions
                                    </label>
                                    <div class="row">
                                        <div class="col"><input type="number" class="form-control" id="nombre-1" name="nombre-1" placeholder="Nombre"></div>
                                        <div class="col"><input type="number" class="form-control" id="longueur-1" name="longueur-1" placeholder="Longueur (mm)"></div>
                                        <div class="col"><input type="number" class="form-control" id="largeur-1" name="largeur-1" placeholder="Largeur (mm)"></div>
                                        <div class="col"><input type="number" class="form-control" id="hauteur-1" name="hauteur-1" placeholder="Hauteur (mm)"></div>
                                    </div>
                                </div>
                                <div class="mb-3">
                                    <label for="observation-ouvrage-1" class="form-label">
                                        <i class="fas fa-eye"></i> Observation
                                    </label>
                                    <textarea class="form-control" id="observation-ouvrage-1" name="observation-ouvrage-1" rows="3"></textarea>
                                </div>
                                <div class="form-photos mt-3" id="photos-1">
                                    <label for="photo-file-1" class="form-label"><i class="fas fa-image"></i> Photos associées</label>
                                    <div class="d-flex flex-wrap align-items-center gap-2">
                                        <input type="file" class="form-control d-none" id="photo-file-1" name="photo-1" accept="image/*" multiple>
                                        <label for="photo-file-1" class="btn btn-outline-secondary">
                                            <i class="fas fa-upload me-2"></i> Télécharger des photos
                                        </label>
                                    </div>
                                    <div class="d-flex justify-content-between flex-wrap gap-2 mt-3 photo-container" id="photo-container-1"></div>
                                </div>
                                <button type="button" class="btn btn-danger remove-ouvrage mt-3 remove-ouvrage-hidden" data-action="remove-ouvrage" data-ouvrage-id="0">
                                    <i class="fas fa-trash-alt"></i> Supprimer cet ouvrage
                                </button>
                            </form>
                        <?php endif; ?>
                    </div>

                    <!-- Bouton pour ajouter un nouvel ouvrage -->
                    <div class="d-grid gap-2 col-6 mx-auto mb-3">
                        <button type="button" class="btn btn-success" id="add_ouvrage" data-action="add-ouvrage">
                            <i class="fas fa-plus-circle"></i> Ajouter un nouvel ouvrage
                        </button>
                    </div>

                    <div id="nombre-ouvrages" class="text-center">
                        Ouvrage(s) créés: <?php echo ($mode === 'edit') ? count($ouvrages) : 1; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Navigation entre les étapes -->
    <div class="text-center mt-3">
        <button type="button" class="btn btn-secondary" data-action="prev-step">
            <i class="fas fa-arrow-left"></i> Étape Précédente
        </button>
        <button type="button" class="btn btn-primary" data-action="validate-step-2-3">
            <i class="fas fa-arrow-right"></i> Étape Suivante
        </button>
    </div>
</div>