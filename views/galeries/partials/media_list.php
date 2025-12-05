<?php

if (!function_exists('renderGalerieMediaList')) {
    /**
     * Génère le HTML de la grille de médias pour un rapport.
     */
    function renderGalerieMediaList(array $medias, int $rapportId = 0, int $clientId = 0): string
    {
        ob_start();

        if (!empty($medias)) {
            echo '<div class="row g-3">';

            foreach ($medias as $media) {
                $mediaId = isset($media['id']) ? (int) $media['id'] : 0;
                $mediaSrc = isset($media['chemin_fichier']) ? sanitize($media['chemin_fichier']) : '';
                $mediaName = isset($media['nom_original']) ? sanitize($media['nom_original']) : '';
                $mediaMime = isset($media['type_mime']) ? sanitize($media['type_mime']) : '';
                $createdAt = isset($media['created_at']) ? date('d/m/Y H:i', strtotime($media['created_at'])) : '';
                $description = $media['description'] ?? '';

                $dossiers = is_array($media['dossiers'] ?? null) ? $media['dossiers'] : [];
                $mediaDossierIds = array_map('intval', array_column($dossiers, 'id'));
                $dossiersJson = htmlspecialchars(json_encode($mediaDossierIds), ENT_QUOTES, 'UTF-8');
                $extension = strtoupper(pathinfo($media['nom_original'] ?? '', PATHINFO_EXTENSION));
                $rapportAttr = $rapportId > 0 ? ' data-rapport-id="' . $rapportId . '"' : '';
                $clientAttr = $clientId > 0 ? ' data-client-id="' . $clientId . '"' : '';
                $cardAttributes = ' data-dossiers=\'' . $dossiersJson . '\'' . $rapportAttr . $clientAttr;

                echo '<div class="col-lg-3 col-md-4 col-sm-6 gallery-item">';
                echo '    <div class="card border-0 shadow-sm media-card"'
                    . ' data-media-src="' . $mediaSrc . '"'
                    . ' data-media-name="' . $mediaName . '"'
                    . ' data-media-type="' . $mediaMime . '"'
                    . ' data-media-date="' . $createdAt . '"'
                    . ' data-item-type="media"'
                    . ' data-item-id="' . $mediaId . '"'
                    . $cardAttributes
                    . '>';

                echo '        <div class="media-selection form-check">';
                echo '            <input class="form-check-input media-select-checkbox" type="checkbox" value="' . $mediaId . '">';
                echo '        </div>';

                echo '        <div class="position-relative overflow-hidden rounded-top">';
                if (strpos($mediaMime, 'image/') === 0) {
                    echo '            <img src="' . $mediaSrc . '" class="card-img-top media-thumbnail" alt="' . $mediaName . '" style="height: 200px; object-fit: cover;">';
                } else {
                    echo '            <div class="media-placeholder d-flex align-items-center justify-content-center" style="height: 200px; background: #f8f9fa;">';
                    echo '                <div class="text-center">';
                    echo '                    <i class="fas fa-file fa-3x text-muted mb-2"></i>';
                    echo '                    <div class="small text-muted">' . $extension . '</div>';
                    echo '                </div>';
                    echo '            </div>';
                }
                echo '            <div class="position-absolute top-0 end-0 m-2">';
                echo '                <span class="badge bg-dark bg-opacity-75">' . $extension . '</span>';
                echo '            </div>';
                echo '        </div>';

                echo '        <div class="card-body p-3">';
                echo '            <h6 class="card-title mb-1 text-truncate" title="' . $mediaName . '">' . $mediaName . '</h6>';
                if ($createdAt !== '') {
                    echo '            <small class="text-muted">' . $createdAt . '</small>';
                }
                if (!empty($description)) {
                    echo '            <p class="small text-muted mt-1 mb-0">' . sanitize($description) . '</p>';
                }
                echo '        </div>';

                echo '        <div class="card-footer bg-white border-0 pt-0">';
                echo '            <div class="d-flex align-items-start justify-content-between gap-2 flex-wrap">';
                echo '                <div class="d-flex flex-wrap gap-1 dossier-badges">';
                foreach ($dossiers as $dossier) {
                    $style = '';
                    if (!empty($dossier['couleur'])) {
                        $style = 'background-color: ' . sanitize($dossier['couleur']) . '; color: #fff;';
                    }
                    $title = isset($dossier['titre']) ? sanitize($dossier['titre']) : '';
                    echo '                    <span class="badge rounded-pill dossier-badge" style="' . $style . '">' . $title . '</span>';
                }
                echo '                </div>';
                echo '                <button type="button" class="btn btn-sm btn-outline-primary assign-to-dossier" data-item-type="media" data-item-id="' . $mediaId . '" title="Ajouter au dossier">';
                echo '                    <i class="fas fa-folder-plus"></i>';
                echo '                </button>';
                echo '                <button type="button" class="btn btn-sm btn-outline-secondary replace-media-btn" data-media-id="' . $mediaId . '" title="Remplacer le fichier">';
                echo '                    <i class="fas fa-sync-alt"></i>';
                echo '                </button>';
                echo '                <button type="button" class="btn btn-sm btn-outline-danger delete-media-btn" data-media-id="' . $mediaId . '" title="Supprimer le fichier">';
                echo '                    <i class="fas fa-trash"></i>';
                echo '                </button>';
                echo '            </div>';
                echo '        </div>';

                echo '    </div>';
                echo '</div>';
            }

            echo '</div>';
        } else {
            echo '<div class="text-center py-4 text-muted">';
            echo '    <i class="fas fa-folder-open fa-3x mb-3"></i>';
            echo '    <p class="mb-0">Aucun média n\'est disponible pour le moment.</p>';
            echo '</div>';
        }

        return ob_get_clean();
    }
}
