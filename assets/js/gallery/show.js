document.addEventListener('DOMContentLoaded', function() {
        const mediaModal = document.getElementById('mediaModal');
        const mediaModalInstance = mediaModal ? bootstrap.Modal.getOrCreateInstance(mediaModal) : null;
        const mediaModalLabel = document.getElementById('mediaModalLabel');
        const mediaContent = document.getElementById('mediaContent');
        const mediaInfo = document.getElementById('mediaInfo');
        const downloadMedia = document.getElementById('downloadMedia');
        const selectionState = new Map();
        const globalSelection = new Set();
        const globalSelectionContainer = document.querySelector('[data-global-selection-container]');
        const globalSelectionToolbar = document.querySelector('[data-global-selection-toolbar]');
        const globalSelectAllInput = document.querySelector('[data-global-select-all]');
        const globalSelectionCountLabel = document.querySelector('[data-global-selection-count]');
        const globalAssignSelectedBtn = document.querySelector('[data-global-assign-selected]');
        const globalDeleteSelectedBtn = document.querySelector('[data-global-delete-selected]');
        const rapportToggleButtons = document.querySelectorAll('[data-rapport-toggle]');

        const RAPPORT_COLLAPSE_STORAGE_KEY = 'galerie-rapport-collapsed';
        let rapportCollapsedState = {};

        try {
            const storedState = localStorage.getItem(RAPPORT_COLLAPSE_STORAGE_KEY);
            if (storedState) {
                const parsedState = JSON.parse(storedState);
                if (parsedState && typeof parsedState === 'object') {
                    rapportCollapsedState = parsedState;
                }
            }
        } catch (error) {
            rapportCollapsedState = {};
        }

        const saveRapportCollapsedState = () => {
            try {
                localStorage.setItem(RAPPORT_COLLAPSE_STORAGE_KEY, JSON.stringify(rapportCollapsedState));
            } catch (error) {
                // Silently ignore storage errors (e.g., storage quota exceeded)
            }
        };

        const updateRapportToggleButton = (button, isExpanded) => {
            const icon = button.querySelector('[data-rapport-toggle-icon]');
            const text = button.querySelector('[data-rapport-toggle-text]');
            const openLabel = button.dataset.labelOpen || 'Replier';
            const closedLabel = button.dataset.labelClosed || 'Déplier';

            button.setAttribute('aria-expanded', String(isExpanded));

            if (icon) {
                icon.classList.toggle('fa-chevron-up', isExpanded);
                icon.classList.toggle('fa-chevron-down', !isExpanded);
            }

            if (text) {
                text.textContent = isExpanded ? openLabel : closedLabel;
            }
        };

        const toggleRapportBodyVisibility = (button, forceExpanded = null) => {
            const targetSelector = button.dataset.target || button.getAttribute('data-target');
            if (!targetSelector) {
                return;
            }

            const target = document.querySelector(targetSelector);
            if (!target) {
                return;
            }

            const rapportId = button.dataset.rapportId || target.id || '';
            const isCurrentlyExpanded = button.getAttribute('aria-expanded') === 'true';
            const shouldExpand = typeof forceExpanded === 'boolean' ? forceExpanded : !isCurrentlyExpanded;

            target.classList.toggle('d-none', !shouldExpand);
            updateRapportToggleButton(button, shouldExpand);

            if (rapportId) {
                rapportCollapsedState[rapportId] = !shouldExpand;
                saveRapportCollapsedState();
            }
        };

        rapportToggleButtons.forEach(button => {
            const targetSelector = button.dataset.target || button.getAttribute('data-target');
            const target = targetSelector ? document.querySelector(targetSelector) : null;
            if (!target) {
                return;
            }

            const rapportId = button.dataset.rapportId || target.id || '';
            const isCollapsed = rapportId ? Boolean(rapportCollapsedState[rapportId]) : false;

            target.classList.toggle('d-none', isCollapsed);
            updateRapportToggleButton(button, !isCollapsed);

            button.addEventListener('click', () => {
                toggleRapportBodyVisibility(button);
            });
        });

        const showErrorAlert = (message, options = {}) => {
            const text = typeof message === 'string' && message.trim() !== '' ?
                message :
                'Une erreur est survenue.';

            if (typeof Swal === 'undefined') {
                window.alert(text);
                return Promise.resolve();
            }

            return Swal.fire({
                icon: options.icon || 'error',
                title: options.title || 'Erreur',
                text,
                confirmButtonText: options.confirmButtonText || 'OK',
                ...options,
            });
        };

        const showSuccessAlert = (message, options = {}) => {
            const text = typeof message === 'string' && message.trim() !== '' ?
                message :
                'Opération effectuée avec succès.';

            if (typeof Swal === 'undefined') {
                window.alert(text);
                return Promise.resolve();
            }

            return Swal.fire({
                icon: options.icon || 'success',
                title: options.title || 'Succès',
                text,
                confirmButtonText: options.confirmButtonText || 'OK',
                ...options,
            });
        };

        const confirmDeletion = (text, options = {}) => {
            const message = typeof text === 'string' && text.trim() !== '' ?
                text :
                'Voulez-vous continuer ?';

            if (typeof Swal === 'undefined') {
                const isConfirmed = window.confirm(message);
                return Promise.resolve({
                    isConfirmed,
                    isDismissed: !isConfirmed,
                });
            }

            return Swal.fire({
                icon: 'warning',
                title: options.title || 'Confirmation',
                text: message,
                showCancelButton: true,
                confirmButtonText: options.confirmButtonText || 'Supprimer',
                cancelButtonText: options.cancelButtonText || 'Annuler',
                reverseButtons: true,
                focusCancel: true,
                ...options,
            });
        };

        function openMediaModal(card) {
            if (!card) {
                return;
            }

            const mediaSrc = card.getAttribute('data-media-src');
            const mediaName = card.getAttribute('data-media-name');
            const mediaType = card.getAttribute('data-media-type');
            const mediaDate = card.getAttribute('data-media-date');
            const mediaOuvrage = card.getAttribute('data-media-ouvrage');

            if (mediaModalLabel) {
                mediaModalLabel.textContent = mediaName || '';
            }

            if (mediaType && mediaType.startsWith('image/')) {
                mediaContent.innerHTML = `
                    <img src="${mediaSrc}"
                         class="img-fluid rounded"
                         alt="${mediaName}"
                         style="max-height: 70vh;">
                `;
            } else {
                mediaContent.innerHTML = `
                    <div class="p-5 text-center">
                        <i class="fas fa-file fa-5x text-muted mb-3"></i>
                        <h4>${mediaName}</h4>
                        <p class="text-muted">Type: ${mediaType || 'Inconnu'}</p>
                        <a href="${mediaSrc}" class="btn btn-primary" target="_blank">
                            <i class="fas fa-external-link-alt me-2"></i>Ouvrir le fichier
                        </a>
                    </div>
                `;
            }

            let infoHtml = mediaDate ? `<small class="text-muted">Date: ${mediaDate}</small>` : '';
            if (mediaOuvrage) {
                infoHtml += `<br><small class="text-muted">Ouvrage: ${mediaOuvrage}</small>`;
            }
            if (mediaInfo) {
                mediaInfo.innerHTML = infoHtml;
            }

            if (downloadMedia) {
                downloadMedia.href = mediaSrc || '#';
                downloadMedia.download = mediaName || '';
            }

            if (mediaModalInstance) {
                mediaModalInstance.show();
            }
        }

        document.addEventListener('click', event => {
            const card = event.target.closest('.media-card');
            if (
                !card ||
                event.target.closest('.assign-to-dossier') ||
                event.target.closest('.media-selection') ||
                event.target.closest('.media-select-checkbox') ||
                event.target.closest('.delete-media-btn') ||
                event.target.closest('.replace-media-btn')
            ) {
                return;
            }
            openMediaModal(card);
        });

        const mediaCards = document.querySelectorAll('.media-card');
        mediaCards.forEach((card, index) => {
            card.style.opacity = '0';
            card.style.transform = 'translateY(30px)';

            setTimeout(() => {
                card.style.transition = 'all 0.5s ease';
                card.style.opacity = '1';
                card.style.transform = 'translateY(0)';
            }, index * 50);
        });

        const galleriesContainer = document.querySelector('[data-client-id]');
        const dossierListEl = document.getElementById('dossierList');
        const dossierModalEl = document.getElementById('dossierModal');
        const dossierForm = document.getElementById('dossierForm');
        const assignModalEl = document.getElementById('assignModal');
        const assignForm = document.getElementById('assignForm');
        const assignDossierList = document.getElementById('assignDossierList');
        const assignEmptyMessage = document.getElementById('assignEmptyMessage');
        const assignBulkInfo = document.getElementById('assignBulkInfo');
        const dossierTitre = document.getElementById('dossierTitre');
        const dossierDescription = document.getElementById('dossierDescription');
        const dossierCouleur = document.getElementById('dossierCouleur');
        const dossierIcone = document.getElementById('dossierIcone');
        const dossierIdField = document.getElementById('dossierId');
        const dossierClientId = document.getElementById('dossierClientId');
        const assignItemId = document.getElementById('assignItemId');
        const assignItemType = document.getElementById('assignItemType');
        const assignClientId = document.getElementById('assignClientId');
        const newDossierButton = document.querySelector('[data-bs-target="#dossierModal"]');
        const rawInitialDossiers = galleriesContainer?.dataset.initialDossiers || '[]';
        const initialDossiers = (() => {
            try {
                const parsed = JSON.parse(rawInitialDossiers);
                return Array.isArray(parsed) ? parsed : [];
            } catch (error) {
                return [];
            }
        })();
        const uploadModalEl = document.getElementById('uploadMediaModal');
        const uploadForm = document.getElementById('uploadMediaForm');
        const uploadRapportIdInput = document.getElementById('uploadMediaRapportId');
        const uploadMediaInput = document.getElementById('uploadMediaInput');
        const uploadFeedback = document.getElementById('uploadMediaFeedback');
        const uploadProgressWrapper = document.getElementById('uploadMediaProgressWrapper');
        const uploadProgressBar = document.getElementById('uploadMediaProgressBar');
        const uploadModal = uploadModalEl ? new bootstrap.Modal(uploadModalEl) : null;
        const uploadSubmitButton = uploadForm ? uploadForm.querySelector('button[type="submit"]') : null;
        const uploadDefaultLabel = uploadSubmitButton ? uploadSubmitButton.querySelector('.default-label') : null;
        const uploadLoadingLabel = uploadSubmitButton ? uploadSubmitButton.querySelector('.loading-label') : null;
        const uploadModalTitle = uploadModalEl ? uploadModalEl.querySelector('.modal-title') : null;
        const uploadFileLabel = uploadModalEl ? uploadModalEl.querySelector('label[for="uploadMediaInput"]') : null;
        const uploadMediaHelpText = document.getElementById('uploadMediaHelpText');
        const uploadReplaceInfo = document.getElementById('uploadReplaceInfo');
        const uploadReplaceMediaIdInput = document.getElementById('uploadReplaceMediaId');
        const uploadDossierGroup = document.getElementById('uploadDossierGroup');
        const uploadDossierSelect = document.getElementById('uploadDossierSelect');
        const uploadDossierOwnerInput = document.getElementById('uploadDossierOwnerId');
        const uploadDossierEmptyMessage = document.getElementById('uploadDossierEmptyMessage');
        const uploadDefaultLabelTemplates = {
            add: '<i class="fas fa-upload me-1"></i>Importer',
            replace: '<i class="fas fa-sync-alt me-1"></i>Remplacer',
        };
        const uploadLoadingLabelTemplates = {
            add: '<span class="spinner-border spinner-border-sm me-2" role="status" aria-hidden="true"></span>Importation...',
            replace: '<span class="spinner-border spinner-border-sm me-2" role="status" aria-hidden="true"></span>Remplacement...',
        };
        const parseJsonArray = (value) => {
            if (!value) {
                return [];
            }
            try {
                const parsed = JSON.parse(value);
                if (!Array.isArray(parsed)) {
                    return [];
                }
                return parsed
                    .map(id => Number(id))
                    .filter(id => Number.isInteger(id) && id > 0);
            } catch (error) {
                return [];
            }
        };

        const rawClientIds = galleriesContainer?.dataset.clientIds || dossierListEl?.dataset.clientIds || '[]';
        const allClientIds = Array.from(new Set(parseJsonArray(rawClientIds)));
        const primaryClientId = Number(galleriesContainer?.dataset.clientId || dossierListEl?.dataset.clientId || 0);
        const rapportClientMap = new Map();

        let dossiersData = Array.isArray(initialDossiers) ? initialDossiers : [];
        let activeDossierId = 'all';
        let editingDossierId = null;
        let currentAssignContext = null;
        let isAssignSubmitting = false;
        let currentUploadMode = 'add';
        let replaceContext = null;
        let currentUploadRapportId = null;
        let shouldAutoSelectUploadDossier = false;

        const clientLabelCache = new Map();

        function buildClientLabel(clientId) {
            const numericId = Number(clientId);
            if (!Number.isInteger(numericId) || numericId <= 0) {
                return 'Client inconnu';
            }
            if (clientLabelCache.has(numericId)) {
                return clientLabelCache.get(numericId);
            }

            let label = `Client #${numericId}`;
            if (numericId === primaryClientId) {
                label += ' (principal)';
            }
            clientLabelCache.set(numericId, label);
            return label;
        }

        function getDossierOwnerId(dossierId) {
            const dossier = dossiersData.find(item => Number(item.id) === Number(dossierId));
            if (!dossier) {
                return 0;
            }
            return Number(dossier.client_id || 0);
        }

        function createOwnerBadge(ownerId) {
            const numericId = Number(ownerId);
            if (!Number.isInteger(numericId) || numericId <= 0) {
                return null;
            }
            const badge = document.createElement('span');
            badge.className = 'badge rounded-pill dossier-owner-badge ms-auto';
            badge.textContent = buildClientLabel(numericId);
            return badge;
        }

        const dossierModal = dossierModalEl ? new bootstrap.Modal(dossierModalEl) : null;
        const assignModal = assignModalEl ? new bootstrap.Modal(assignModalEl) : null;

        function resetAssignModalState() {
            currentAssignContext = null;
            assignForm?.reset();
            if (assignBulkInfo) {
                assignBulkInfo.textContent = '';
                assignBulkInfo.classList.add('d-none');
            }
            if (assignDossierList) {
                assignDossierList.innerHTML = '';
            }
        }

        function updateRapportClientMapping(rapportId, clientId = null) {
            const numericRapportId = Number(rapportId);
            if (!numericRapportId) {
                return;
            }

            let resolvedClientId = Number(clientId || 0);
            if (!resolvedClientId) {
                const wrapper = document.querySelector(`[data-rapport-medias-wrapper="${numericRapportId}"]`);
                resolvedClientId = wrapper
                    ? Number(wrapper.dataset.rapportClientId || wrapper.getAttribute('data-rapport-client-id') || 0)
                    : 0;
            }

            if (resolvedClientId) {
                rapportClientMap.set(numericRapportId, resolvedClientId);
            }
        }

        function initialiseRapportClientMap() {
            document.querySelectorAll('[data-rapport-medias-wrapper]').forEach(wrapper => {
                const rapportId = Number(wrapper.dataset.rapportMediasWrapper || wrapper.getAttribute('data-rapport-medias-wrapper') || 0);
                const clientId = Number(wrapper.dataset.rapportClientId || wrapper.getAttribute('data-rapport-client-id') || 0);
                if (rapportId && clientId) {
                    rapportClientMap.set(rapportId, clientId);
                }
            });
        }

        function getRapportClientId(rapportId) {
            const numericRapportId = Number(rapportId);
            if (!numericRapportId) {
                return 0;
            }
            if (!rapportClientMap.has(numericRapportId)) {
                updateRapportClientMapping(numericRapportId);
            }
            return rapportClientMap.get(numericRapportId) || 0;
        }

        initialiseRapportClientMap();

        function hideUploadFeedback() {
            if (!uploadFeedback) {
                return;
            }
            uploadFeedback.className = 'alert alert-danger d-none';
            uploadFeedback.textContent = '';
        }

        function showUploadFeedback(message, type = 'danger') {
            if (!uploadFeedback) {
                return;
            }
            uploadFeedback.className = `alert alert-${type} mb-0`;
            uploadFeedback.textContent = message;
            uploadFeedback.classList.remove('d-none');
        }

        function setUploadLoading(isLoading) {
            if (uploadSubmitButton) {
                uploadSubmitButton.disabled = isLoading;
            }
            if (uploadDefaultLabel) {
                uploadDefaultLabel.classList.toggle('d-none', isLoading);
            }
            if (uploadLoadingLabel) {
                uploadLoadingLabel.classList.toggle('d-none', !isLoading);
            }
        }

        function updateUploadDossierOwnerValue(ownerId) {
            if (!uploadDossierOwnerInput) {
                return;
            }
            const numericOwner = Number(ownerId);
            if (Number.isInteger(numericOwner) && numericOwner > 0) {
                uploadDossierOwnerInput.value = String(numericOwner);
            } else {
                uploadDossierOwnerInput.value = '';
            }
        }

        function getSelectedUploadDossierId() {
            if (!uploadDossierSelect) {
                return 0;
            }
            const value = uploadDossierSelect.value || '';
            const numeric = Number(value);
            return Number.isInteger(numeric) && numeric > 0 ? numeric : 0;
        }

        function getSelectedUploadDossierOwnerId() {
            if (uploadDossierSelect && uploadDossierSelect.selectedOptions && uploadDossierSelect.selectedOptions.length) {
                const option = uploadDossierSelect.selectedOptions[0];
                const owner = Number(option.dataset.ownerId || 0);
                if (Number.isInteger(owner) && owner > 0) {
                    return owner;
                }
            }
            if (uploadDossierOwnerInput && uploadDossierOwnerInput.value) {
                const stored = Number(uploadDossierOwnerInput.value);
                if (Number.isInteger(stored) && stored > 0) {
                    return stored;
                }
            }
            return 0;
        }

        function populateUploadDossierOptions(rapportId = null) {
            if (!uploadDossierSelect) {
                return;
            }

            const allowedOwners = new Set((Array.isArray(allClientIds) ? allClientIds : [])
                .map(id => Number(id))
                .filter(id => Number.isInteger(id) && id > 0));

            const rapportOwnerId = rapportId ? getRapportClientId(rapportId) : 0;
            const allowedOwnersArray = Array.from(allowedOwners);
            const fallbackOwnerId = rapportOwnerId
                || (allowedOwnersArray.length === 1 ? allowedOwnersArray[0] : (primaryClientId || 0));

            const available = Array.isArray(dossiersData) ? dossiersData.filter(dossier => {
                const ownerId = Number(dossier.client_id ?? dossier.clientId ?? 0);
                if (!ownerId) {
                    return false;
                }
                if (allowedOwners.size && !allowedOwners.has(ownerId)) {
                    return false;
                }
                if (rapportOwnerId) {
                    return ownerId === rapportOwnerId;
                }
                if (fallbackOwnerId) {
                    return ownerId === fallbackOwnerId;
                }
                return true;
            }) : [];

            const sorted = available.slice().sort((a, b) => {
                const labelA = String(a.titre || '').trim();
                const labelB = String(b.titre || '').trim();
                if (labelA === labelB) {
                    return Number(a.id || 0) - Number(b.id || 0);
                }
                return labelA.localeCompare(labelB, undefined, { sensitivity: 'base' });
            });

            const previousValue = uploadDossierSelect.value || '';
            uploadDossierSelect.innerHTML = '';

            const defaultOption = document.createElement('option');
            defaultOption.value = '';
            defaultOption.textContent = 'Ne pas associer';
            uploadDossierSelect.appendChild(defaultOption);

            const multipleOwners = allowedOwners.size > 1;
            let selectionRestored = false;

            sorted.forEach(dossier => {
                const option = document.createElement('option');
                option.value = String(dossier.id);
                const ownerId = Number(dossier.client_id ?? dossier.clientId ?? 0);
                if (ownerId) {
                    option.dataset.ownerId = String(ownerId);
                }
                if (dossier.rapport_id) {
                    option.dataset.rapportId = String(dossier.rapport_id);
                }

                const parts = [];
                const baseTitle = dossier.titre && dossier.titre.trim() !== ''
                    ? dossier.titre
                    : `Dossier #${dossier.id}`;
                parts.push(baseTitle);

                const count = Number(dossier.nb_medias || 0);
                if (Number.isInteger(count) && count > 0) {
                    parts.push(`(${count})`);
                }

                if (!rapportOwnerId && multipleOwners && ownerId) {
                    parts.push(`- ${buildClientLabel(ownerId)}`);
                }

                option.textContent = parts.join(' ');

                if (previousValue && previousValue === option.value) {
                    option.selected = true;
                    selectionRestored = true;
                }

                uploadDossierSelect.appendChild(option);
            });

            if (!selectionRestored && shouldAutoSelectUploadDossier) {
                const desiredId = typeof activeDossierId === 'number'
                    ? Number(activeDossierId)
                    : (activeDossierId === 'all' ? 0 : Number(activeDossierId));
                if (Number.isInteger(desiredId) && desiredId > 0) {
                    const targetOption = uploadDossierSelect.querySelector(`option[value="${desiredId}"]`);
                    if (targetOption) {
                        targetOption.selected = true;
                        selectionRestored = true;
                    }
                }
            }

            shouldAutoSelectUploadDossier = false;

            if (!selectionRestored) {
                uploadDossierSelect.value = '';
            }

            const selectedOwnerId = getSelectedUploadDossierOwnerId();
            updateUploadDossierOwnerValue(selectedOwnerId);

            const hasOptions = sorted.length > 0;
            uploadDossierSelect.disabled = !hasOptions;
            if (!hasOptions) {
                uploadDossierSelect.value = '';
                updateUploadDossierOwnerValue(0);
            }

            if (uploadDossierEmptyMessage) {
                uploadDossierEmptyMessage.classList.toggle('d-none', hasOptions);
            }
        }

        function updateUploadProgress(value) {
            if (!uploadProgressBar || !uploadProgressWrapper) {
                return;
            }
            const progress = Math.max(0, Math.min(100, Number(value) || 0));
            uploadProgressWrapper.classList.toggle('d-none', progress <= 0);
            uploadProgressBar.style.width = `${progress}%`;
            uploadProgressBar.setAttribute('aria-valuenow', String(progress));
        }

        function applyUploadMode(mode, context = null) {
            currentUploadMode = mode === 'replace' ? 'replace' : 'add';
            replaceContext = currentUploadMode === 'replace' ? (context || null) : null;

            if (currentUploadMode !== 'add') {
                shouldAutoSelectUploadDossier = false;
            }

            if (uploadReplaceMediaIdInput) {
                const mediaId = currentUploadMode === 'replace' && replaceContext && replaceContext.mediaId
                    ? String(replaceContext.mediaId)
                    : '';
                uploadReplaceMediaIdInput.value = mediaId;
            }

            let resolvedRapportId = null;
            if (context && typeof context.rapportId !== 'undefined') {
                const parsed = Number(context.rapportId);
                if (Number.isInteger(parsed) && parsed > 0) {
                    resolvedRapportId = parsed;
                }
            } else if (currentUploadMode === 'replace' && replaceContext && typeof replaceContext.rapportId !== 'undefined') {
                const parsed = Number(replaceContext.rapportId);
                if (Number.isInteger(parsed) && parsed > 0) {
                    resolvedRapportId = parsed;
                }
            }

            if (resolvedRapportId) {
                currentUploadRapportId = resolvedRapportId;
                if (uploadRapportIdInput) {
                    uploadRapportIdInput.value = String(resolvedRapportId);
                }
            } else if (currentUploadMode === 'replace' && uploadRapportIdInput && uploadRapportIdInput.value) {
                const parsed = Number(uploadRapportIdInput.value);
                if (Number.isInteger(parsed) && parsed > 0) {
                    currentUploadRapportId = parsed;
                }
            } else if (currentUploadMode === 'add' && uploadRapportIdInput) {
                uploadRapportIdInput.value = '';
            }

            if (uploadMediaInput) {
                if (currentUploadMode === 'replace') {
                    uploadMediaInput.multiple = false;
                    uploadMediaInput.removeAttribute('multiple');
                } else {
                    uploadMediaInput.multiple = true;
                    uploadMediaInput.setAttribute('multiple', 'multiple');
                }
                uploadMediaInput.value = '';
            }

            if (uploadModalTitle) {
                uploadModalTitle.textContent = currentUploadMode === 'replace'
                    ? 'Remplacer un média'
                    : 'Ajouter des médias';
            }

            if (uploadFileLabel) {
                uploadFileLabel.textContent = currentUploadMode === 'replace'
                    ? 'Sélectionner un fichier'
                    : 'Sélectionner des fichiers';
            }

            if (uploadMediaHelpText) {
                uploadMediaHelpText.textContent = currentUploadMode === 'replace'
                    ? 'Un seul fichier remplacera le média sélectionné.'
                    : 'Tous les formats de fichiers sont acceptés.';
            }

            if (uploadDefaultLabel && uploadDefaultLabelTemplates[currentUploadMode]) {
                uploadDefaultLabel.innerHTML = uploadDefaultLabelTemplates[currentUploadMode];
            }

            if (uploadLoadingLabel && uploadLoadingLabelTemplates[currentUploadMode]) {
                uploadLoadingLabel.innerHTML = uploadLoadingLabelTemplates[currentUploadMode];
            }

            if (uploadReplaceInfo) {
                if (currentUploadMode === 'replace') {
                    uploadReplaceInfo.classList.remove('d-none');
                    uploadReplaceInfo.innerHTML = '';
                    const icon = document.createElement('i');
                    icon.className = 'fas fa-info-circle me-1';
                    uploadReplaceInfo.appendChild(icon);
                    if (replaceContext && replaceContext.mediaName) {
                        uploadReplaceInfo.appendChild(document.createTextNode('Le fichier sélectionné remplacera '));
                        const strong = document.createElement('strong');
                        strong.textContent = replaceContext.mediaName;
                        uploadReplaceInfo.appendChild(strong);
                        uploadReplaceInfo.appendChild(document.createTextNode('.'));
                    } else {
                        uploadReplaceInfo.appendChild(document.createTextNode('Le fichier sélectionné remplacera le média actuel.'));
                    }
                } else {
                    uploadReplaceInfo.classList.add('d-none');
                    uploadReplaceInfo.innerHTML = '';
                }
            }

            const hideDossierGroup = currentUploadMode === 'replace';
            if (uploadDossierGroup) {
                uploadDossierGroup.classList.toggle('d-none', hideDossierGroup);
            }

            if (hideDossierGroup) {
                if (uploadDossierSelect) {
                    uploadDossierSelect.value = '';
                }
                updateUploadDossierOwnerValue(0);
            } else {
                updateUploadDossierOwnerValue(0);
                const targetRapportId = resolvedRapportId || currentUploadRapportId;
                populateUploadDossierOptions(targetRapportId || null);
            }

            hideUploadFeedback();
            updateUploadProgress(0);
            uploadProgressWrapper?.classList.add('d-none');
            setUploadLoading(false);
        }

        function handleUploadError(message, type = 'danger') {
            showUploadFeedback(message, type);
            updateUploadProgress(0);
        }

        function resetUploadModal() {
            uploadForm?.reset();
            currentUploadRapportId = null;
            shouldAutoSelectUploadDossier = false;
            updateUploadDossierOwnerValue(0);
            if (uploadDossierSelect) {
                uploadDossierSelect.value = '';
            }
            applyUploadMode('add');
        }

        async function refreshReportGallery(rapportId) {
            const targetId = Number(rapportId);
            if (!targetId) {
                return;
            }

            const params = new URLSearchParams({
                rapport_id: String(targetId)
            });
            const targetClientId = getRapportClientId(targetId);
            if (targetClientId) {
                params.append('client_id', String(targetClientId));
            }

            params.append('_', Date.now().toString());

            const response = await fetch(`../../controller/galerie_medias.php?${params.toString()}`, {
                headers: {
                    'Accept': 'application/json'
                },
                cache: 'no-store'
            });
            const result = await response.json();

            if (!response.ok || !result.success) {
                throw new Error(result.message || 'Impossible de rafraîchir les médias.');
            }

            if (typeof result.medias_html === 'string') {
                const wrapper = document.querySelector(`[data-rapport-medias-wrapper="${targetId}"]`);
                if (wrapper) {
                    const listContainer = wrapper.querySelector(`[data-rapport-medias-list="${targetId}"]`);
                    if (listContainer) {
                        listContainer.innerHTML = result.medias_html;
                    } else {
                        wrapper.innerHTML = result.medias_html;
                    }
                    if (result.rapport && result.rapport.client_id) {
                        wrapper.dataset.rapportClientId = String(result.rapport.client_id);
                    }
                }
                clearSelectionForRapport(targetId);
                updateSelectionUI(targetId);
            }

            if (result.rapport && typeof result.rapport.nb_medias !== 'undefined') {
                const badge = document.querySelector(`[data-rapport-medias-count="${targetId}"]`);
                if (badge) {
                    badge.textContent = `${result.rapport.nb_medias} média(s)`;
                }
                const tabCount = document.querySelector(`[data-rapport-medias-count-text="${targetId}"]`);
                if (tabCount) {
                    tabCount.textContent = result.rapport.nb_medias;
                }
                if (result.rapport.client_id) {
                    updateRapportClientMapping(targetId, result.rapport.client_id);
                }
            }

            if (result.client && typeof result.client.nb_medias !== 'undefined') {
                const clientCount = document.querySelector('[data-client-medias-count]');
                if (clientCount) {
                    clientCount.textContent = result.client.nb_medias;
                }
            }

            filterMediaCards();
            updatePhotosTabVisibility();
        }

        function syncGlobalSelectionFromState() {
            globalSelection.clear();
            selectionState.forEach(selection => {
                if (!(selection instanceof Set)) {
                    return;
                }
                selection.forEach(id => {
                    const numericId = Number(id);
                    if (Number.isInteger(numericId) && numericId > 0) {
                        globalSelection.add(numericId);
                    }
                });
            });
        }

        function updateGlobalSelectionUI() {
            const totalCheckboxes = document.querySelectorAll('.media-select-checkbox').length;
            const selectedCount = globalSelection.size;

            if (globalSelectionContainer) {
                globalSelectionContainer.classList.toggle('d-none', totalCheckboxes === 0);
            }

            if (globalSelectionToolbar) {
                globalSelectionToolbar.classList.toggle('d-none', totalCheckboxes === 0);
            }

            if (globalSelectAllInput) {
                globalSelectAllInput.disabled = totalCheckboxes === 0;
                if (totalCheckboxes === 0) {
                    globalSelectAllInput.indeterminate = false;
                    globalSelectAllInput.checked = false;
                } else {
                    globalSelectAllInput.indeterminate = selectedCount > 0 && selectedCount < totalCheckboxes;
                    globalSelectAllInput.checked = selectedCount === totalCheckboxes;
                }
            }

            if (globalSelectionCountLabel) {
                if (selectedCount > 0) {
                    globalSelectionCountLabel.textContent = selectedCount === 1 ?
                        '1 média sélectionné' :
                        `${selectedCount} médias sélectionnés`;
                    globalSelectionCountLabel.classList.remove('d-none');
                } else {
                    globalSelectionCountLabel.textContent = '';
                    globalSelectionCountLabel.classList.add('d-none');
                }
            }

            const toggleActionButton = (button) => {
                if (!button) {
                    return;
                }
                button.classList.toggle('d-none', selectedCount === 0);
                button.disabled = selectedCount === 0;
            };

            toggleActionButton(globalAssignSelectedBtn);
            toggleActionButton(globalDeleteSelectedBtn);
        }

        function collectAllSelectedIds() {
            return Array.from(globalSelection);
        }

        function collectAllSelectedIdsByRapport() {
            const map = new Map();
            selectionState.forEach((selection, rapportId) => {
                if (!(selection instanceof Set)) {
                    return;
                }
                const ids = Array.from(selection)
                    .map(id => Number(id))
                    .filter(id => Number.isInteger(id) && id > 0);
                if (ids.length) {
                    const numericRapportId = Number(rapportId);
                    if (Number.isInteger(numericRapportId) && numericRapportId > 0) {
                        map.set(numericRapportId, ids);
                    }
                }
            });
            return map;
        }

        function getSelectionSet(rapportId) {
            const targetId = Number(rapportId);
            if (!targetId) {
                return new Set();
            }
            if (!selectionState.has(targetId)) {
                selectionState.set(targetId, new Set());
            }
            return selectionState.get(targetId);
        }

        function clearSelectionForRapport(rapportId) {
            const targetId = Number(rapportId);
            if (!targetId) {
                return;
            }
            const selection = getSelectionSet(targetId);
            selection.clear();
            const wrapper = document.querySelector(`[data-rapport-medias-wrapper="${targetId}"]`);
            if (wrapper) {
                wrapper.querySelectorAll('.media-select-checkbox').forEach(checkbox => {
                    checkbox.checked = false;
                });
                wrapper.querySelectorAll('.media-card').forEach(card => {
                    card.classList.remove('selected');
                });
            }

            syncGlobalSelectionFromState();
            updateGlobalSelectionUI();
        }

        function updateSelectionUI(rapportId) {
            const targetId = Number(rapportId);
            if (!targetId) {
                return;
            }

            const toolbar = document.querySelector(`[data-rapport-selection-toolbar="${targetId}"]`);
            const wrapper = document.querySelector(`[data-rapport-medias-wrapper="${targetId}"]`);
            const selection = getSelectionSet(targetId);

            const checkboxes = wrapper ? Array.from(wrapper.querySelectorAll('.media-select-checkbox')) : [];
            const availableIds = new Set(checkboxes.map(checkbox => {
                const card = checkbox.closest('.media-card');
                return card ? Number(card.dataset.itemId || checkbox.value || 0) : 0;
            }).filter(id => Number.isInteger(id) && id > 0));

            Array.from(selection).forEach(id => {
                if (!availableIds.has(id)) {
                    selection.delete(id);
                }
            });

            checkboxes.forEach(checkbox => {
                const card = checkbox.closest('.media-card');
                const mediaId = card ? Number(card.dataset.itemId || checkbox.value || 0) : 0;
                const isSelected = selection.has(mediaId);
                checkbox.checked = isSelected;
                if (card) {
                    card.classList.toggle('selected', isSelected);
                }
            });

            const total = checkboxes.length;
            const count = selection.size;

            if (!toolbar) {
                return;
            }

            if (total === 0) {
                toolbar.classList.add('d-none');
            } else {
                toolbar.classList.remove('d-none');
            }

            const selectAll = toolbar.querySelector(`[data-rapport-select-all="${targetId}"]`);
            if (selectAll) {
                selectAll.indeterminate = count > 0 && count < total;
                selectAll.checked = total > 0 && count === total;
            }

            const countLabel = toolbar.querySelector(`[data-rapport-selection-count="${targetId}"]`);
            if (countLabel) {
                if (count > 0) {
                    countLabel.textContent = count === 1 ?
                        '1 média sélectionné' :
                        `${count} médias sélectionnés`;
                    countLabel.classList.remove('d-none');
                } else {
                    countLabel.textContent = '';
                    countLabel.classList.add('d-none');
                }
            }

            const assignSelectedBtn = toolbar.querySelector(`[data-rapport-assign-selected="${targetId}"]`);
            if (assignSelectedBtn) {
                assignSelectedBtn.classList.toggle('d-none', count === 0);
                assignSelectedBtn.disabled = count === 0;
            }

            const deleteBtn = toolbar.querySelector(`[data-rapport-delete-selected="${targetId}"]`);
            if (deleteBtn) {
                deleteBtn.classList.toggle('d-none', count === 0);
                deleteBtn.disabled = count === 0;
            }

            syncGlobalSelectionFromState();
            updateGlobalSelectionUI();
        }

        function collectSelectedIds(rapportId) {
            return Array.from(getSelectionSet(rapportId));
        }

        async function performMediaDeletion(mediaIds, rapportId = null, options = {}) {
            const targetId = Number(rapportId || 0);
            const refreshRapportIds = Array.isArray(options.refreshRapportIds) ?
                options.refreshRapportIds
                    .map(id => Number(id))
                    .filter(id => Number.isInteger(id) && id > 0) :
                [];

            if (!targetId && refreshRapportIds.length === 0) {
                throw new Error('Rapport introuvable.');
            }

            const ids = Array.from(new Set((mediaIds || [])
                .map(id => Number(id))
                .filter(id => Number.isInteger(id) && id > 0)));
            if (!ids.length) {
                throw new Error('Aucun média sélectionné.');
            }

            const formData = new FormData();
            formData.append('media_ids', ids.join(','));

            const response = await fetch('../../actions/delete_media.php', {
                method: 'POST',
                body: formData,
                headers: {
                    'X-Requested-With': 'XMLHttpRequest',
                    'Accept': 'application/json'
                }
            });

            let result = null;
            try {
                result = await response.json();
            } catch (error) {
                result = null;
            }

            if (!response.ok || !result || !result.success) {
                const message = result && result.message ?
                    result.message :
                    'Impossible de supprimer les médias sélectionnés.';
                throw new Error(message);
            }

            const refreshTargets = refreshRapportIds.length ?
                Array.from(new Set(refreshRapportIds)) :
                (targetId ? [targetId] : []);
            for (const id of refreshTargets) {
                await refreshReportGallery(id);
            }

            await loadDossiers(activeDossierId);

            const deletedCount = ids.length;
            const isSingleDeletion = deletedCount === 1;
            const successTitle = isSingleDeletion ? 'Média supprimé' : 'Médias supprimés';
            const successMessage = isSingleDeletion ?
                'Le média a été supprimé avec succès.' :
                `${deletedCount} médias ont été supprimés avec succès.`;

            if (typeof Swal !== 'undefined' && typeof Swal.fire === 'function') {
                Swal.fire({
                    icon: 'success',
                    title: successTitle,
                    text: successMessage,
                    timer: 2000,
                    timerProgressBar: true,
                    showConfirmButton: false,
                });
            } else {
                window.alert(successMessage);
            }
        }

        document.addEventListener('change', event => {
            const globalSelectAll = event.target.closest('[data-global-select-all]');
            if (globalSelectAll) {
                event.stopPropagation();
                const shouldSelectAll = Boolean(globalSelectAll.checked);
                const affectedRapports = new Set();

                document.querySelectorAll('.media-select-checkbox').forEach(checkbox => {
                    const card = checkbox.closest('.media-card');
                    const wrapper = card ? card.closest('[data-rapport-medias-wrapper]') : null;
                    const rapportId = wrapper ?
                        Number(wrapper.dataset.rapportMediasWrapper || wrapper.getAttribute('data-rapport-medias-wrapper') || 0) :
                        0;
                    const mediaId = card ? Number(card.dataset.itemId || checkbox.value || 0) : 0;

                    checkbox.checked = shouldSelectAll && rapportId > 0 && mediaId > 0;
                    if (card) {
                        card.classList.toggle('selected', checkbox.checked);
                    }

                    if (!rapportId || !mediaId) {
                        return;
                    }

                    const selection = getSelectionSet(rapportId);
                    if (shouldSelectAll) {
                        selection.add(mediaId);
                    } else {
                        selection.delete(mediaId);
                    }
                    affectedRapports.add(rapportId);
                });

                if (affectedRapports.size > 0) {
                    affectedRapports.forEach(id => updateSelectionUI(id));
                } else {
                    syncGlobalSelectionFromState();
                    updateGlobalSelectionUI();
                }
                return;
            }

            const selectAllInput = event.target.closest('[data-rapport-select-all]');
            if (selectAllInput) {
                event.stopPropagation();
                const rapportId = Number(selectAllInput.dataset.rapportSelectAll || 0);
                if (!rapportId) {
                    updateSelectionUI(rapportId);
                    return;
                }
                const wrapper = document.querySelector(`[data-rapport-medias-wrapper="${rapportId}"]`);
                const selection = getSelectionSet(rapportId);
                selection.clear();
                if (wrapper) {
                    wrapper.querySelectorAll('.media-select-checkbox').forEach(checkbox => {
                        const card = checkbox.closest('.media-card');
                        const mediaId = card ? Number(card.dataset.itemId || checkbox.value || 0) : 0;
                        checkbox.checked = Boolean(selectAllInput.checked);
                        if (card) {
                            card.classList.toggle('selected', Boolean(selectAllInput.checked));
                        }
                        if (selectAllInput.checked && mediaId) {
                            selection.add(mediaId);
                        }
                    });
                }
                updateSelectionUI(rapportId);
                return;
            }

            const checkbox = event.target.closest('.media-select-checkbox');
            if (checkbox) {
                event.stopPropagation();
                const card = checkbox.closest('.media-card');
                if (!card) {
                    checkbox.checked = false;
                    return;
                }
                const wrapper = card.closest('[data-rapport-medias-wrapper]');
                const rapportId = wrapper ?
                    Number(wrapper.dataset.rapportMediasWrapper || wrapper.getAttribute('data-rapport-medias-wrapper') || 0) :
                    0;
                if (!rapportId) {
                    checkbox.checked = false;
                    return;
                }
                const mediaId = Number(card.dataset.itemId || checkbox.value || 0);
                const selection = getSelectionSet(rapportId);
                if (checkbox.checked && mediaId) {
                    selection.add(mediaId);
                } else {
                    selection.delete(mediaId);
                }
                card.classList.toggle('selected', checkbox.checked);
                updateSelectionUI(rapportId);
            }
        });

        document.addEventListener('click', async event => {
            const replaceBtn = event.target.closest('.replace-media-btn');
            if (replaceBtn) {
                event.preventDefault();
                event.stopPropagation();
                const card = replaceBtn.closest('.media-card');
                const wrapper = card ? card.closest('[data-rapport-medias-wrapper]') : null;
                const rapportId = wrapper ?
                    Number(wrapper.dataset.rapportMediasWrapper || wrapper.getAttribute('data-rapport-medias-wrapper') || 0) :
                    0;
                const mediaId = card ? Number(card.dataset.itemId || replaceBtn.dataset.mediaId || 0) : 0;
                if (!card || !rapportId || !mediaId) {
                    await showErrorAlert('Média introuvable.');
                    return;
                }
                const mediaName = card.getAttribute('data-media-name') || '';
                uploadForm?.reset();
                applyUploadMode('replace', {
                    rapportId,
                    mediaId,
                    mediaName
                });
                if (uploadModal) {
                    uploadModal.show();
                }
                return;
            }
            const globalDeleteSelectedBtn = event.target.closest('[data-global-delete-selected]');
            if (globalDeleteSelectedBtn) {
                event.preventDefault();
                event.stopPropagation();

                const selectedIds = collectAllSelectedIds();
                if (!selectedIds.length) {
                    updateGlobalSelectionUI();
                    return;
                }

                const selectionMap = collectAllSelectedIdsByRapport();
                const refreshRapportIds = Array.from(selectionMap.keys(), id => Number(id));

                const confirmationResult = await confirmDeletion(selectedIds.length === 1 ?
                    'Supprimer ce média ?' :
                    `Supprimer ${selectedIds.length} médias sélectionnés ?`);
                if (!confirmationResult.isConfirmed) {
                    return;
                }

                globalDeleteSelectedBtn.disabled = true;
                try {
                    await performMediaDeletion(selectedIds, null, { refreshRapportIds });
                } catch (error) {
                    console.error(error);
                    await showErrorAlert(error.message || 'La suppression a échoué.');
                    refreshRapportIds.forEach(id => updateSelectionUI(id));
                } finally {
                    globalDeleteSelectedBtn.disabled = false;
                }
                return;
            }

            const deleteSelectedBtn = event.target.closest('[data-rapport-delete-selected]');
            if (deleteSelectedBtn) {
                event.preventDefault();
                event.stopPropagation();
                const rapportId = Number(deleteSelectedBtn.dataset.rapportDeleteSelected || 0);
                if (!rapportId) {
                    return;
                }
                const selectedIds = collectSelectedIds(rapportId);
                if (!selectedIds.length) {
                    updateSelectionUI(rapportId);
                    return;
                }
                const confirmationResult = await confirmDeletion(selectedIds.length === 1 ?
                    'Supprimer ce média ?' :
                    `Supprimer ${selectedIds.length} médias sélectionnés ?`);
                if (!confirmationResult.isConfirmed) {
                    return;
                }
                deleteSelectedBtn.disabled = true;
                try {
                    await performMediaDeletion(selectedIds, rapportId);
                } catch (error) {
                    console.error(error);
                    await showErrorAlert(error.message || 'La suppression a échoué.');
                    updateSelectionUI(rapportId);
                } finally {
                    deleteSelectedBtn.disabled = false;
                }
                return;
            }

            const deleteBtn = event.target.closest('.delete-media-btn');
            if (deleteBtn) {
                event.preventDefault();
                event.stopPropagation();
                const card = deleteBtn.closest('.media-card');
                const wrapper = card ? card.closest('[data-rapport-medias-wrapper]') : null;
                const rapportId = wrapper ?
                    Number(wrapper.dataset.rapportMediasWrapper || wrapper.getAttribute('data-rapport-medias-wrapper') || 0) :
                    0;
                const mediaId = card ? Number(card.dataset.itemId || deleteBtn.dataset.mediaId || 0) : 0;
                if (!rapportId || !mediaId) {
                    return;
                }
                const confirmationResult = await confirmDeletion('Supprimer ce média ?');
                if (!confirmationResult.isConfirmed) {
                    return;
                }
                deleteBtn.disabled = true;
                try {
                    await performMediaDeletion([mediaId], rapportId);
                } catch (error) {
                    console.error(error);
                    await showErrorAlert(error.message || 'La suppression a échoué.');
                    updateSelectionUI(rapportId);
                } finally {
                    deleteBtn.disabled = false;
                }
            }
        });


        function parseDossierDataset(value) {
            if (!value) {
                return [];
            }
            try {
                const parsed = JSON.parse(value);
                if (!Array.isArray(parsed)) {
                    return [];
                }
                return parsed.map(id => Number(id)).filter(id => !Number.isNaN(id));
            } catch (error) {
                return [];
            }
        }

        function setCardDossiers(card, ids) {
            if (card.dataset.itemType !== 'media') {
                return;
            }
            const sanitizedIds = ids.map(id => Number(id)).filter(id => !Number.isNaN(id));
            card.dataset.dossiers = JSON.stringify(sanitizedIds);

            const badgesContainer = card.querySelector('.dossier-badges');
            if (!badgesContainer) {
                return;
            }
            badgesContainer.innerHTML = '';
            sanitizedIds.forEach(id => {
                const dossier = dossiersData.find(d => Number(d.id) === Number(id));
                if (!dossier) {
                    return;
                }
                const badge = document.createElement('span');
                badge.className = 'badge rounded-pill dossier-badge';
                if (dossier.couleur) {
                    badge.style.backgroundColor = dossier.couleur;
                    badge.style.color = '#fff';
                }
                badge.textContent = dossier.titre;
                badgesContainer.appendChild(badge);
            });
        }

        function updateActiveClasses() {
            if (!dossierListEl) {
                return;
            }
            dossierListEl.querySelectorAll('.dossier-entry').forEach(entry => {
                const entryId = entry.dataset.dossierId === 'all' ? 'all' : Number(entry.dataset.dossierId);
                const isActive = activeDossierId === 'all' ? entryId === 'all' : entryId === activeDossierId;
                entry.classList.toggle('active', isActive);
            });
        }

        function filterMediaCards() {
            document.querySelectorAll('.gallery-item').forEach(item => {
                const card = item.querySelector('.media-card');
                if (!card) {
                    return;
                }
                if (card.dataset.itemType !== 'media') {
                    item.classList.remove('d-none');
                    return;
                }
                const dossierIds = parseDossierDataset(card.dataset.dossiers);
                const isVisible = activeDossierId === 'all' || dossierIds.includes(Number(activeDossierId));
                item.classList.toggle('d-none', !isVisible);
            });
        }

        function renderDossierList(selectedId = null) {
            if (!dossierListEl) {
                return;
            }

            dossierListEl.innerHTML = '';
            const targetId = selectedId !== null ? selectedId : activeDossierId;

            const allEntry = document.createElement('div');
            allEntry.className = 'list-group-item list-group-item-action d-flex justify-content-between align-items-center dossier-entry';
            allEntry.dataset.dossierId = 'all';
            allEntry.tabIndex = 0;
            const allLabel = document.createElement('span');
            allLabel.innerHTML = '<i class="fas fa-layer-group me-2"></i>Tous les fichiers';
            allEntry.appendChild(allLabel);
            dossierListEl.appendChild(allEntry);

            if (!dossiersData.length) {
                const emptyMessage = document.createElement('div');
                emptyMessage.className = 'list-group-item text-muted small';
                emptyMessage.textContent = 'Aucun dossier créé pour le moment.';
                dossierListEl.appendChild(emptyMessage);
            } else {
                dossiersData.forEach(dossier => {
                    const entry = document.createElement('div');
                    entry.className = 'list-group-item list-group-item-action d-flex justify-content-between align-items-start dossier-entry';
                    entry.dataset.dossierId = String(dossier.id);
                    if (dossier.client_id) {
                        entry.dataset.clientId = String(dossier.client_id);
                    }
                    entry.tabIndex = 0;

                    const info = document.createElement('div');
                    info.className = 'flex-grow-1';

                    const titleRow = document.createElement('div');
                    titleRow.className = 'fw-semibold d-flex align-items-center';
                    const icon = document.createElement('i');
                    icon.className = dossier.icone ? dossier.icone : 'fas fa-folder';
                    icon.classList.add('me-2');
                    if (dossier.couleur) {
                        icon.style.color = dossier.couleur;
                    } else {
                        icon.classList.add('text-primary');
                    }
                    titleRow.appendChild(icon);
                    titleRow.appendChild(document.createTextNode(dossier.titre));
                    info.appendChild(titleRow);

                    if (dossier.description) {
                        const desc = document.createElement('div');
                        desc.className = 'small text-muted';
                        desc.textContent = dossier.description;
                        info.appendChild(desc);
                    }

                    const actions = document.createElement('div');
                    actions.className = 'text-end ms-2';
                    const count = document.createElement('div');
                    count.className = 'badge bg-light text-muted border';
                    const total = Number(dossier.nb_medias || 0);
                    count.textContent = total.toString();
                    actions.appendChild(count);

                    const buttons = document.createElement('div');
                    buttons.className = 'mt-2';
                    const editBtn = document.createElement('button');
                    editBtn.type = 'button';
                    editBtn.className = 'btn btn-sm btn-link text-secondary edit-dossier';
                    editBtn.dataset.dossierId = dossier.id;
                    if (dossier.client_id) {
                        editBtn.dataset.clientId = String(dossier.client_id);
                    }
                    editBtn.title = 'Modifier le dossier';
                    editBtn.innerHTML = '<i class="fas fa-pen"></i>';
                    buttons.appendChild(editBtn);

                    const deleteBtn = document.createElement('button');
                    deleteBtn.type = 'button';
                    deleteBtn.className = 'btn btn-sm btn-link text-danger delete-dossier';
                    deleteBtn.dataset.dossierId = dossier.id;
                    if (dossier.client_id) {
                        deleteBtn.dataset.clientId = String(dossier.client_id);
                    }
                    deleteBtn.title = 'Supprimer le dossier';
                    deleteBtn.innerHTML = '<i class="fas fa-trash"></i>';
                    buttons.appendChild(deleteBtn);

                    actions.appendChild(buttons);

                    entry.appendChild(info);
                    entry.appendChild(actions);
                    dossierListEl.appendChild(entry);
                });
            }

            activeDossierId = targetId === 'all' ? 'all' : Number(targetId);
            updateActiveClasses();
            filterMediaCards();
            updatePhotosTabVisibility();
        }

        async function loadDossiers(selectedId = null) {
            if (!dossierListEl) {
                return;
            }
            const targetClients = allClientIds.length ? allClientIds : (primaryClientId ? [primaryClientId] : []);
            if (!targetClients.length) {
                dossiersData = [];
                renderDossierList(selectedId);
                populateUploadDossierOptions(currentUploadRapportId);
                return;
            }

            try {
                const cacheBuster = Date.now();
                const responses = await Promise.all(targetClients.map(async id => {
                    const response = await fetch(`../../controller/galerie_dossiers.php?client_id=${id}&_=${cacheBuster}`, {
                        cache: 'no-store'
                    });
                    const result = await response.json();
                    if (!response.ok || !result.success) {
                        throw new Error(result.message || 'Impossible de charger les dossiers.');
                    }
                    if (!Array.isArray(result.dossiers)) {
                        return [];
                    }
                    return result.dossiers.map(dossier => ({
                        ...dossier,
                        client_id: dossier.client_id ?? id,
                    }));
                }));

                const merged = responses.flat();
                const unique = new Map();
                merged.forEach(dossier => {
                    const dossierId = Number(dossier.id || 0);
                    if (dossierId > 0) {
                        unique.set(dossierId, dossier);
                    }
                });

                dossiersData = Array.from(unique.values());
                dossiersData.sort((a, b) => {
                    const dateA = a.created_at || '';
                    const dateB = b.created_at || '';
                    if (dateA === dateB) {
                        return Number(a.id || 0) - Number(b.id || 0);
                    }
                    return dateA > dateB ? -1 : 1;
                });
                renderDossierList(selectedId);
                populateUploadDossierOptions(currentUploadRapportId);
            } catch (error) {
                console.error(error);
                await showErrorAlert(error.message);
            }
        }

        async function postDossierData(payload) {
            const response = await fetch('../../controller/galerie_dossiers.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json'
                },
                body: JSON.stringify(payload),
            });
            const result = await response.json();
            if (!response.ok || !result.success) {
                throw new Error(result.message || 'Une erreur est survenue.');
            }
            return result;
        }

        function resetDossierForm() {
            dossierForm?.reset();
            if (dossierIdField) {
                dossierIdField.value = '';
            }
            if (dossierClientId) {
                const fallbackId = primaryClientId || (allClientIds.length ? allClientIds[0] : 0);
                dossierClientId.value = fallbackId ? String(fallbackId) : '';
            }
            if (dossierModalEl) {
                dossierModalEl.querySelector('.modal-title').textContent = 'Nouveau dossier';
            }
        }

        function openEditDossier(id) {
            if (!dossierModal || !dossierForm) {
                return;
            }
            const dossier = dossiersData.find(item => Number(item.id) === Number(id));
            if (!dossier) {
                return;
            }
            editingDossierId = Number(dossier.id);
            resetDossierForm();
            dossierModalEl.querySelector('.modal-title').textContent = 'Modifier le dossier';
            dossierIdField.value = dossier.id;
            if (dossierClientId && dossier.client_id) {
                dossierClientId.value = String(dossier.client_id);
            }
            dossierTitre.value = dossier.titre || '';
            dossierDescription.value = dossier.description || '';
            dossierCouleur.value = dossier.couleur || '';
            dossierIcone.value = dossier.icone || '';
            dossierModal.show();
        }

        async function deleteDossier(id, clientIdOverride = null) {
            const clientId = clientIdOverride ? Number(clientIdOverride) : Number(dossierClientId?.value || 0);
            if (!clientId) {
                return;
            }

            const confirmationResult = await confirmDeletion('Voulez-vous vraiment supprimer ce dossier ?', {
                title: 'Confirmer la suppression',
                confirmButtonText: 'Supprimer',
            });

            if (!confirmationResult.isConfirmed) {
                return;
            }

            try {
                const response = await postDossierData({
                    action: 'delete',
                    dossier_id: Number(id),
                    client_id: clientId,
                });

                const deletedRapportIds = Array.isArray(response.deleted_rapport_ids)
                    ? Array.from(new Set(
                        response.deleted_rapport_ids
                            .map(value => Number(value))
                            .filter(value => Number.isInteger(value) && value > 0)
                    ))
                    : [];

                const newActive = activeDossierId === Number(id) ? 'all' : activeDossierId;

                for (const rapportId of deletedRapportIds) {
                    try {
                        await refreshReportGallery(rapportId);
                    } catch (refreshError) {
                        console.error(refreshError);
                    }
                }

                await loadDossiers(newActive);
            } catch (error) {
                console.error(error);
                await showErrorAlert(error.message);
            }
        }

        function updatePhotosTabVisibility() {
            const hidePhotos = activeDossierId !== 'all';
            document.querySelectorAll('[id^="photos-tab-"]').forEach(button => {
                const tabPane = button.dataset.bsTarget ? document.querySelector(button.dataset.bsTarget) : null;
                if (hidePhotos) {
                    button.classList.remove('active', 'show');
                    tabPane?.classList.remove('active', 'show');
                    button.classList.add('d-none');
                    tabPane?.classList.add('d-none');
                    const mediasButtonId = button.id.replace('photos-tab', 'medias-tab');
                    const mediasButton = document.getElementById(mediasButtonId);
                    if (mediasButton) {
                        bootstrap.Tab.getOrCreateInstance(mediasButton).show();
                    }
                } else {
                    button.classList.remove('d-none');
                    tabPane?.classList.remove('d-none');
                }
            });
        }

        function setActiveDossier(id) {
            activeDossierId = id === 'all' ? 'all' : Number(id);
            updateActiveClasses();
            filterMediaCards();
            updatePhotosTabVisibility();
        }


        function openAssignModal(context) {
            if (!assignModal || !assignForm) {
                return;
            }

            currentAssignContext = context || {};
            const isBulk = currentAssignContext?.mode === 'bulk';
            const submitButton = assignForm.querySelector('button[type="submit"]');

            assignForm.dataset.mode = isBulk ? 'bulk' : 'single';

            const sanitizeIdArray = (values) => Array.isArray(values)
                ? values.map(id => Number(id)).filter(id => Number.isInteger(id) && id > 0)
                : [];

            currentAssignContext.mediaIds = sanitizeIdArray(currentAssignContext.mediaIds);

            const rapportIds = sanitizeIdArray(currentAssignContext.rapportIds);
            const singleRapportId = Number(currentAssignContext.rapportId || 0);
            if (singleRapportId && !rapportIds.includes(singleRapportId)) {
                rapportIds.push(singleRapportId);
            }

            const groupedMediaByClient = new Map();
            const rapportIdsByClient = new Map();

            const registerGroup = (clientId, rapportId, mediaIds = []) => {
                const numericClientId = Number(clientId);
                const numericRapportId = Number(rapportId);
                if (!numericClientId || !numericRapportId) {
                    return;
                }
                const sanitizedMedia = sanitizeIdArray(mediaIds);
                const existing = groupedMediaByClient.get(numericClientId) || [];
                const mergedMedia = existing.concat(sanitizedMedia);
                groupedMediaByClient.set(numericClientId, Array.from(new Set(mergedMedia)));
                const existingRapports = rapportIdsByClient.get(numericClientId) || new Set();
                existingRapports.add(numericRapportId);
                rapportIdsByClient.set(numericClientId, existingRapports);
            };

            if (isBulk) {
                if (Array.isArray(currentAssignContext.mediaByRapport)) {
                    currentAssignContext.mediaByRapport.forEach(entry => {
                        const rapportId = Number(entry.rapportId ?? entry.rapport_id ?? 0);
                        if (!rapportId) {
                            return;
                        }
                        if (!rapportIds.includes(rapportId)) {
                            rapportIds.push(rapportId);
                        }
                        const clientId = getRapportClientId(rapportId);
                        if (clientId) {
                            registerGroup(clientId, rapportId, sanitizeIdArray(entry.mediaIds ?? entry.media_ids));
                        }
                    });
                }

                if (!groupedMediaByClient.size && rapportIds.length && currentAssignContext.mediaIds.length) {
                    const firstRapportId = rapportIds[0];
                    const clientId = getRapportClientId(firstRapportId);
                    if (clientId) {
                        registerGroup(clientId, firstRapportId, currentAssignContext.mediaIds);
                    }
                }

                if (!groupedMediaByClient.size && rapportIds.length) {
                    rapportIds.forEach(rapportId => {
                        const clientId = getRapportClientId(rapportId);
                        if (clientId) {
                            registerGroup(clientId, rapportId, currentAssignContext.mediaIds);
                        }
                    });
                }

                if (!groupedMediaByClient.size && currentAssignContext.card) {
                    const card = currentAssignContext.card;
                    const wrapper = card.closest('[data-rapport-medias-wrapper]');
                    const rapportId = wrapper
                        ? Number(wrapper.dataset.rapportMediasWrapper || wrapper.getAttribute('data-rapport-medias-wrapper') || 0)
                        : 0;
                    const clientId = Number(card.dataset.clientId || wrapper?.dataset.rapportClientId || wrapper?.getAttribute('data-rapport-client-id') || 0);
                    if (clientId && rapportId) {
                        registerGroup(clientId, rapportId, currentAssignContext.mediaIds);
                    }
                }
            }

            const clientIds = isBulk
                ? Array.from(groupedMediaByClient.keys()).filter(id => Number.isInteger(id) && id > 0)
                : [];

            let singleClientId = 0;
            let commonAssignContext = null;
            const computeAggregatedCounts = () => {
                const aggregated = {
                    media: new Set(),
                    rapports: new Set(),
                };
                if (currentAssignContext.rapportIdsByClient instanceof Map) {
                    currentAssignContext.rapportIdsByClient.forEach((ids) => {
                        ids.forEach(id => {
                            const numericId = Number(id);
                            if (Number.isInteger(numericId) && numericId > 0) {
                                aggregated.rapports.add(numericId);
                            }
                        });
                    });
                }
                groupedMediaByClient.forEach(mediaIds => {
                    if (Array.isArray(mediaIds)) {
                        mediaIds.forEach(id => {
                            const numericId = Number(id);
                            if (Number.isInteger(numericId) && numericId > 0) {
                                aggregated.media.add(numericId);
                            }
                        });
                    }
                });
                return {
                    mediaCount: aggregated.media.size,
                    rapportCount: aggregated.rapports.size,
                };
            };

            if (isBulk) {
                currentAssignContext.groupedMediaByClient = groupedMediaByClient;
                const rapportIdsByClientArrays = new Map();
                rapportIdsByClient.forEach((set, clientId) => {
                    rapportIdsByClientArrays.set(clientId, Array.from(set));
                });
                currentAssignContext.rapportIdsByClient = rapportIdsByClientArrays;
                currentAssignContext.rapportIds = rapportIds;
                currentAssignContext.clientIds = clientIds;

                const belongsToCurrentGroup = allClientIds.length > 0
                    && clientIds.length > 1
                    && clientIds.every(id => allClientIds.includes(id));
                if (belongsToCurrentGroup) {
                    const targetClientId = allClientIds.includes(primaryClientId)
                        ? primaryClientId
                        : clientIds[0];
                    const aggregatedCounts = computeAggregatedCounts();
                    commonAssignContext = {
                        targetClientId,
                        sourceClientIds: clientIds.slice(),
                        mediaCount: aggregatedCounts.mediaCount,
                        rapportCount: aggregatedCounts.rapportCount,
                    };
                    currentAssignContext.commonAssignment = commonAssignContext;
                } else {
                    delete currentAssignContext.commonAssignment;
                }

                if (assignClientId) {
                    assignClientId.value = clientIds.length === 1 ? String(clientIds[0]) : '';
                }
            } else {
                currentAssignContext.rapportIds = rapportIds;
                delete currentAssignContext.commonAssignment;

                singleClientId = Number(currentAssignContext.clientId || 0);
                if (!singleClientId && currentAssignContext.card) {
                    singleClientId = Number(currentAssignContext.card.dataset.clientId || 0);
                }
                if (!singleClientId && rapportIds.length) {
                    singleClientId = getRapportClientId(rapportIds[0]);
                }
                if (assignClientId) {
                    assignClientId.value = singleClientId ? String(singleClientId) : '';
                }
                currentAssignContext.singleClientId = singleClientId;
                currentAssignContext.clientIds = singleClientId ? [singleClientId] : [];
            }

            if (assignBulkInfo) {
                if (isBulk) {
                    const total = currentAssignContext.mediaIds.length;
                    const clientCount = clientIds.length;
                    const parts = [];
                    if (total > 0) {
                        parts.push(total === 1 ? '1 média sélectionné.' : `${total} médias sélectionnés.`);
                    }
                    if (commonAssignContext) {
                        const sourceCount = commonAssignContext.sourceClientIds.length;
                        if (sourceCount > 1) {
                            parts.push(`${sourceCount} fiches fusionnées : sélectionnez un dossier commun.`);
                        } else {
                            parts.push('Sélectionnez le dossier commun pour ces médias.');
                        }
                    } else if (clientCount > 1) {
                        parts.push(`${clientCount} clients concernés : choisissez un dossier pour chacun.`);
                    } else {
                        parts.push('Sélectionnez le dossier qui recevra ces médias.');
                    }
                    assignBulkInfo.textContent = parts.join(' ');
                    assignBulkInfo.classList.toggle('d-none', parts.length === 0);
                } else {
                    assignBulkInfo.textContent = '';
                    assignBulkInfo.classList.add('d-none');
                }
            }

        assignDossierList.innerHTML = '';

        const availableDossiers = dossiersData.slice();

        if (isBulk) {
            const clients = commonAssignContext
                ? [commonAssignContext.targetClientId]
                : (clientIds.length ? clientIds : []);
            let hasOptions = false;

            if (!clients.length) {
                assignEmptyMessage.classList.remove('d-none');
                    if (submitButton) {
                        submitButton.disabled = true;
                    }
                } else {
                    clients.forEach(clientId => {
                        const section = document.createElement('div');
                        section.className = 'mb-3';

                        const header = document.createElement('div');
                        header.className = 'fw-semibold';
                        let mediaCount = groupedMediaByClient.get(clientId)?.length || 0;
                        let rapportCount = (currentAssignContext.rapportIdsByClient?.get(clientId) || []).length;
                        if (commonAssignContext) {
                            mediaCount = commonAssignContext.mediaCount;
                            rapportCount = commonAssignContext.rapportCount;
                        }
                        const headerParts = [];
                        if (commonAssignContext) {
                            headerParts.push('Dossier commun');
                            const sourceCount = commonAssignContext.sourceClientIds.length;
                            if (sourceCount > 1) {
                                headerParts.push(`${sourceCount} fiches fusionnées`);
                            }
                        } else {
                            headerParts.push(buildClientLabel(clientId));
                        }
                        if (rapportCount > 1) {
                            headerParts.push(`${rapportCount} projets`);
                        }
                        if (mediaCount > 0) {
                            headerParts.push(`${mediaCount} média(s)`);
                        }
                        header.textContent = headerParts.join(' · ');
                        section.appendChild(header);

                    const clientDossiers = availableDossiers;
                    if (!clientDossiers.length) {
                        const warning = document.createElement('div');
                        warning.className = 'alert alert-warning mt-2 mb-0';
                        warning.textContent = 'Aucun dossier disponible pour ce groupe de clients.';
                        section.appendChild(warning);
                    } else {
                        const list = document.createElement('div');
                        list.className = 'list-group mt-2';
                        let defaultChecked = false;
                        clientDossiers.forEach((dossier, index) => {
                            const label = document.createElement('label');
                            label.className = 'list-group-item d-flex align-items-start gap-2';

                            const radio = document.createElement('input');
                            radio.type = 'radio';
                            radio.className = 'form-check-input mt-1';
                            radio.name = commonAssignContext ? 'dossier_common' : `dossier_single_${clientId}`;
                            radio.value = dossier.id;
                            const ownerId = Number(dossier.client_id || 0);
                            if (ownerId > 0) {
                                radio.dataset.dossierClientId = String(ownerId);
                            }
                            if (!defaultChecked && ownerId === Number(clientId)) {
                                radio.checked = true;
                                defaultChecked = true;
                            } else if (!defaultChecked && (clientDossiers.length === 1 || index === 0)) {
                                radio.checked = true;
                            }

                            const content = document.createElement('div');
                            content.className = 'flex-grow-1';
                            const title = document.createElement('div');
                            title.className = 'fw-semibold';
                            title.textContent = dossier.titre;
                            content.appendChild(title);
                            if (dossier.description) {
                                const desc = document.createElement('div');
                                desc.className = 'small text-muted';
                                desc.textContent = dossier.description;
                                content.appendChild(desc);
                            }

                            label.appendChild(radio);
                            label.appendChild(content);
                            const ownerBadge = createOwnerBadge(ownerId);
                            if (ownerBadge) {
                                label.appendChild(ownerBadge);
                            }
                            list.appendChild(label);
                        });
                        if (!defaultChecked) {
                            const firstRadio = list.querySelector('input[type="radio"]');
                            if (firstRadio) {
                                firstRadio.checked = true;
                            }
                        }
                        section.appendChild(list);
                        hasOptions = true;
                    }

                    assignDossierList.appendChild(section);
                    });

                    if (submitButton) {
                        submitButton.disabled = !hasOptions;
                    }
                    assignEmptyMessage.classList.toggle('d-none', hasOptions);
                }
            } else {
                const card = currentAssignContext?.card;
                const currentIds = card ? parseDossierDataset(card.dataset.dossiers) : [];
                const clientId = singleClientId || 0;
                const clientDossiers = availableDossiers;

                if (!clientDossiers.length) {
                    assignEmptyMessage.classList.remove('d-none');
                    if (submitButton) {
                        submitButton.disabled = true;
                    }
                } else {
                    assignEmptyMessage.classList.add('d-none');
                    if (submitButton) {
                        submitButton.disabled = false;
                    }

                    clientDossiers.forEach(dossier => {
                        const label = document.createElement('label');
                        label.className = 'list-group-item d-flex align-items-start gap-2';
                        const checkbox = document.createElement('input');
                        checkbox.type = 'checkbox';
                        checkbox.className = 'form-check-input mt-1';
                        checkbox.name = 'dossiers[]';
                        checkbox.value = dossier.id;
                        const ownerId = Number(dossier.client_id || 0);
                        if (ownerId > 0) {
                            checkbox.dataset.dossierClientId = String(ownerId);
                        }
                        if (currentIds.includes(Number(dossier.id))) {
                            checkbox.checked = true;
                        }
                        const content = document.createElement('div');
                        content.className = 'flex-grow-1';
                        const title = document.createElement('div');
                        title.className = 'fw-semibold';
                        title.textContent = dossier.titre;
                        content.appendChild(title);
                        if (dossier.description) {
                            const desc = document.createElement('div');
                            desc.className = 'small text-muted';
                            desc.textContent = dossier.description;
                            content.appendChild(desc);
                        }
                        label.appendChild(checkbox);
                        label.appendChild(content);
                        const ownerBadge = createOwnerBadge(ownerId);
                        if (ownerBadge) {
                            label.appendChild(ownerBadge);
                        }
                        assignDossierList.appendChild(label);
                    });
                }
            }

            assignItemId.value = !isBulk && currentAssignContext ? currentAssignContext.id || '' : '';
            assignItemType.value = !isBulk && currentAssignContext ? (currentAssignContext.type || 'media') : 'media';
            assignModal.show();
        }

        dossierListEl?.addEventListener('click', event => {
            const editBtn = event.target.closest('.edit-dossier');
            if (editBtn) {
                event.stopPropagation();
                openEditDossier(editBtn.dataset.dossierId);
                return;
            }

            const deleteBtn = event.target.closest('.delete-dossier');
            if (deleteBtn) {
                event.stopPropagation();
                deleteDossier(deleteBtn.dataset.dossierId, deleteBtn.dataset.clientId);
                return;
            }

            const entry = event.target.closest('.dossier-entry');
            if (entry) {
                setActiveDossier(entry.dataset.dossierId);
            }
        });

        dossierListEl?.addEventListener('keydown', event => {
            if (event.key === 'Enter' || event.key === ' ') {
                const entry = event.target.closest('.dossier-entry');
                if (entry) {
                    event.preventDefault();
                    setActiveDossier(entry.dataset.dossierId);
                }
            }
        });

        newDossierButton?.addEventListener('click', () => {
            editingDossierId = null;
            resetDossierForm();
        });

        dossierModalEl?.addEventListener('hidden.bs.modal', () => {
            editingDossierId = null;
            resetDossierForm();
        });

        assignModalEl?.addEventListener('hidden.bs.modal', () => {
            if (isAssignSubmitting) {
                return;
            }
            resetAssignModalState();
        });

        uploadModalEl?.addEventListener('hidden.bs.modal', () => {
            resetUploadModal();
        });

        uploadDossierSelect?.addEventListener('change', () => {
            const ownerId = getSelectedUploadDossierOwnerId();
            updateUploadDossierOwnerValue(ownerId);
        });

        document.addEventListener('click', event => {
            const addButton = event.target.closest('.btn-add-media');
            if (!addButton) {
                return;
            }

            event.preventDefault();
            const rapportId = Number(addButton.dataset.rapportId || 0);
            if (!rapportId) {
                showErrorAlert('Rapport introuvable.');
                return;
            }

            uploadForm?.reset();
            shouldAutoSelectUploadDossier = true;
            updateUploadDossierOwnerValue(0);
            if (uploadDossierSelect) {
                uploadDossierSelect.value = '';
            }
            applyUploadMode('add', { rapportId });

            if (uploadModal) {
                uploadModal.show();
            }
        });

        uploadForm?.addEventListener('submit', async event => {
            event.preventDefault();

            if (!uploadRapportIdInput) {
                showUploadFeedback('Rapport introuvable.');
                return;
            }

            const rapportId = Number(uploadRapportIdInput.value || 0);
            if (!rapportId) {
                showUploadFeedback('Rapport introuvable.');
                return;
            }

            if (!uploadMediaInput || !uploadMediaInput.files || uploadMediaInput.files.length === 0) {
                showUploadFeedback('Veuillez sélectionner au moins un fichier.');
                return;
            }

            const requestMode = currentUploadMode;
            const fileCount = uploadMediaInput.files.length;
            if (requestMode === 'replace') {
                const mediaId = uploadReplaceMediaIdInput ? Number(uploadReplaceMediaIdInput.value || 0) : 0;
                if (!mediaId) {
                    showUploadFeedback('Média introuvable.');
                    return;
                }
                if (fileCount !== 1) {
                    showUploadFeedback('Veuillez sélectionner un seul fichier à importer.');
                    return;
                }
            }

            hideUploadFeedback();
            updateUploadProgress(0);
            setUploadLoading(true);

            const selectedDossierId = getSelectedUploadDossierId();
            const selectedDossierOwnerId = getSelectedUploadDossierOwnerId();
            const refreshDossierId = selectedDossierId;

            const formData = new FormData(uploadForm);
            if (!selectedDossierId) {
                formData.delete('dossier_id');
                formData.delete('dossier_owner_id');
            } else {
                formData.set('dossier_id', String(selectedDossierId));
                if (selectedDossierOwnerId) {
                    formData.set('dossier_owner_id', String(selectedDossierOwnerId));
                } else {
                    formData.delete('dossier_owner_id');
                }
            }

            if (Array.isArray(allClientIds) && allClientIds.length) {
                const uniqueAllowedClients = Array.from(new Set(allClientIds
                    .map(id => Number(id))
                    .filter(id => Number.isInteger(id) && id > 0)));
                uniqueAllowedClients.forEach(id => {
                    formData.append('allowed_client_ids[]', String(id));
                });
            }

            while (formData.has('medias[]')) {
                formData.delete('medias[]');
            }

            const baseEntries = [];
            formData.forEach((value, key) => {
                if (value instanceof File) {
                    return;
                }
                baseEntries.push([key, value]);
            });

            const endpoint = requestMode === 'replace'
                ? '../../actions/replace_media.php'
                : '../../actions/upload_media.php';

            const files = Array.from(uploadMediaInput.files);
            const totalFiles = files.length;

            const aggregated = {
                successCount: 0,
                errors: [],
                lastSuccessResponse: null
            };

            const sendSequentialUpload = (fileIndex, file) => new Promise(resolve => {
                const payload = new FormData();
                baseEntries.forEach(([key, value]) => {
                    payload.append(key, value);
                });
                if (file) {
                    payload.append('medias[]', file, file.name);
                }

                const xhr = new XMLHttpRequest();
                xhr.open('POST', endpoint);
                xhr.responseType = 'json';
                xhr.setRequestHeader('X-Requested-With', 'XMLHttpRequest');
                xhr.setRequestHeader('Accept', 'application/json');

                xhr.upload.addEventListener('progress', event => {
                    if (!event.lengthComputable) {
                        return;
                    }
                    const portion = event.total > 0 ? event.loaded / event.total : 0;
                    const globalProgress = ((fileIndex + portion) / totalFiles) * 100;
                    updateUploadProgress(Math.round(globalProgress));
                });

                xhr.addEventListener('load', () => {
                    let responseData = null;
                    if (xhr.responseType === 'json') {
                        responseData = xhr.response;
                    } else if (xhr.responseText) {
                        try {
                            responseData = JSON.parse(xhr.responseText);
                        } catch (error) {
                            console.error('Réponse JSON invalide :', error);
                            responseData = null;
                        }
                    }

                    if (xhr.status >= 200 && xhr.status < 300 && responseData && responseData.success) {
                        aggregated.successCount += 1;
                        aggregated.lastSuccessResponse = responseData;
                        if (Array.isArray(responseData.errors) && responseData.errors.length) {
                            aggregated.errors.push(...responseData.errors);
                        }
                        resolve({ success: true, data: responseData });
                    } else {
                        const errorMessages = [];
                        if (responseData) {
                            if (Array.isArray(responseData.errors) && responseData.errors.length) {
                                errorMessages.push(...responseData.errors);
                            }
                            if (responseData.message) {
                                errorMessages.push(responseData.message);
                            }
                        }
                        if (!errorMessages.length) {
                            errorMessages.push('Une erreur est survenue lors du téléversement.');
                        }
                        aggregated.errors.push(...errorMessages);
                        resolve({ success: false, data: responseData, errors: errorMessages });
                    }
                });

                xhr.addEventListener('error', () => {
                    const message = 'La connexion a échoué. Veuillez réessayer.';
                    aggregated.errors.push(message);
                    resolve({ success: false, data: null, errors: [message] });
                });

                xhr.addEventListener('abort', () => {
                    const message = 'Téléversement annulé.';
                    aggregated.errors.push(message);
                    resolve({ success: false, data: null, errors: [message] });
                });

                xhr.send(payload);
            });

            try {
                for (let index = 0; index < totalFiles; index++) {
                    const file = files[index];
                    await sendSequentialUpload(index, file);
                    updateUploadProgress(Math.round(((index + 1) / totalFiles) * 100));
                }
            } finally {
                setUploadLoading(false);
            }

            if (aggregated.successCount > 0) {
                updateUploadProgress(100);

                if (uploadModal) {
                    uploadModal.hide();
                }

                let galleryRefreshed = true;
                try {
                    await refreshReportGallery(rapportId);
                } catch (error) {
                    galleryRefreshed = false;
                    console.error(error);
                    await showErrorAlert(error.message || 'Impossible de rafraîchir les médias.');
                }

                if (galleryRefreshed) {
                    let successMessage = '';
                    if (aggregated.successCount === totalFiles) {
                        const defaultMessage = requestMode === 'replace'
                            ? 'Le média a été remplacé avec succès.'
                            : (totalFiles > 1
                                ? 'Tous les fichiers ont été importés avec succès.'
                                : 'Vos médias ont été importés avec succès !');
                        successMessage = aggregated.lastSuccessResponse && typeof aggregated.lastSuccessResponse.message === 'string'
                            && aggregated.lastSuccessResponse.message.trim() !== ''
                            ? aggregated.lastSuccessResponse.message
                            : defaultMessage;
                    } else {
                        successMessage = `${aggregated.successCount} fichier(s) importé(s) sur ${totalFiles}.`;
                    }
                    await showSuccessAlert(successMessage);
                }

                if (aggregated.errors.length) {
                    const uniqueErrors = Array.from(new Set(aggregated.errors.filter(Boolean)));
                    if (uniqueErrors.length) {
                        await showErrorAlert(uniqueErrors.join('\n'));
                    }
                }

                if (refreshDossierId > 0) {
                    try {
                        await loadDossiers(refreshDossierId);
                    } catch (error) {
                        console.error(error);
                    }
                } else {
                    populateUploadDossierOptions(currentUploadRapportId);
                }

                setTimeout(() => {
                    updateUploadProgress(0);
                    uploadProgressWrapper?.classList.add('d-none');
                }, 500);
            } else {
                const errorMessage = aggregated.errors.length
                    ? Array.from(new Set(aggregated.errors.filter(Boolean))).join('\n')
                    : 'Une erreur est survenue lors du téléversement.';
                handleUploadError(errorMessage);
            }
        });

        dossierForm?.addEventListener('submit', async event => {
            event.preventDefault();
            const titre = dossierTitre.value.trim();
            if (!titre) {
                dossierTitre.focus();
                return;
            }

            const payload = {
                action: editingDossierId ? 'update' : 'create',
                client_id: Number(dossierClientId.value || 0),
                titre,
                description: dossierDescription.value.trim() || null,
                couleur: dossierCouleur.value.trim() || null,
                icone: dossierIcone.value.trim() || null,
            };

            if (editingDossierId) {
                payload.dossier_id = editingDossierId;
            }

            try {
                const result = await postDossierData(payload);
                const newId = result.dossier ? result.dossier.id : (editingDossierId ?? 'all');
                dossierModal?.hide();
                await loadDossiers(newId);
            } catch (error) {
                console.error(error);
                await showErrorAlert(error.message);
            }
        });

        assignForm?.addEventListener('submit', async event => {
            event.preventDefault();
            if (isAssignSubmitting) {
                return;
            }

            const assignContext = currentAssignContext ? { ...currentAssignContext } : null;
            if (!assignContext) {
                return;
            }

            isAssignSubmitting = true;

            const isBulk = assignForm.dataset.mode === 'bulk' || assignContext.mode === 'bulk';

            try {
                if (isBulk) {
                    const commonAssignment = assignContext.commonAssignment || null;
                    const grouped = assignContext.groupedMediaByClient instanceof Map
                        ? assignContext.groupedMediaByClient
                        : null;

                    if (!grouped || grouped.size === 0) {
                        await showErrorAlert('Sélectionnez au moins un média.');
                        return;
                    }

                    const assignments = [];
                    const missingClients = [];

                    grouped.forEach((mediaIds, clientId) => {
                        const sanitizedMedia = Array.isArray(mediaIds)
                            ? mediaIds.map(id => Number(id)).filter(id => Number.isInteger(id) && id > 0)
                            : [];
                        if (!sanitizedMedia.length) {
                            return;
                        }
                        const input = commonAssignment
                            ? assignForm.querySelector('input[name="dossier_common"]:checked')
                            : assignForm.querySelector(`input[name="dossier_single_${clientId}"]:checked`);
                        if (!input) {
                            missingClients.push(clientId);
                            return;
                        }
                        const dossierId = Number(input.value || 0);
                        if (!dossierId) {
                            missingClients.push(clientId);
                            return;
                        }
                        const ownerId = Number(input.dataset.dossierClientId || getDossierOwnerId(dossierId) || 0);
                        if (!ownerId || (allClientIds.length && !allClientIds.includes(ownerId))) {
                            missingClients.push(clientId);
                            return;
                        }
                        assignments.push({
                            clientId: Number(clientId),
                            dossierId,
                            dossierOwnerId: ownerId,
                            mediaIds: sanitizedMedia,
                        });
                    });

                    if (missingClients.length) {
                        const message = commonAssignment
                            ? 'Sélectionnez un dossier commun pour ces médias.'
                            : 'Sélectionnez un dossier pour chaque client concerné.';
                        await showErrorAlert(message);
                        return;
                    }

                    if (!assignments.length) {
                        await showErrorAlert('Aucun média valide à assigner.');
                        return;
                    }

                    const rapportsToRefresh = new Set();
                    const rapportIdsByClient = assignContext.rapportIdsByClient instanceof Map
                        ? assignContext.rapportIdsByClient
                        : null;

                    for (const assignment of assignments) {
                        const { clientId, dossierId, dossierOwnerId, mediaIds } = assignment;
                        if (!clientId || !dossierId || !mediaIds.length || !dossierOwnerId) {
                            continue;
                        }

                        await postDossierData({
                            action: 'bulk-assign',
                            client_id: clientId,
                            dossier_id: dossierId,
                            dossier_owner_id: dossierOwnerId,
                            allowed_client_ids: allClientIds,
                            media_ids: mediaIds,
                        });

                        if (rapportIdsByClient && rapportIdsByClient.has(clientId)) {
                            rapportIdsByClient.get(clientId).forEach(id => {
                                const numericId = Number(id);
                                if (Number.isInteger(numericId) && numericId > 0) {
                                    rapportsToRefresh.add(numericId);
                                }
                            });
                        }
                    }

                    assignModal?.hide();
                    await loadDossiers(activeDossierId);

                    if (!rapportsToRefresh.size && Array.isArray(assignContext.rapportIds)) {
                        assignContext.rapportIds.forEach(id => {
                            const numericId = Number(id);
                            if (Number.isInteger(numericId) && numericId > 0) {
                                rapportsToRefresh.add(numericId);
                            }
                        });
                    }

                    for (const rapportId of rapportsToRefresh) {
                        await refreshReportGallery(rapportId);
                    }
                } else {
                    const clientId = Number(assignClientId.value || assignContext.singleClientId || 0);
                    if (!clientId) {
                        await showErrorAlert('Client introuvable.');
                        return;
                    }

                    const selectedInputs = Array.from(assignForm.querySelectorAll('input[name="dossiers[]"]:checked'));
                    const selected = selectedInputs
                        .map(input => Number(input.value))
                        .filter(id => Number.isInteger(id) && id > 0);

                    const uniqueOwners = new Set();
                    const dossierClientMap = {};
                    selectedInputs.forEach(input => {
                        const dossierId = Number(input.value || 0);
                        if (!dossierId) {
                            return;
                        }
                        const ownerId = Number(input.dataset.dossierClientId || getDossierOwnerId(dossierId) || 0);
                        if (ownerId > 0) {
                            uniqueOwners.add(ownerId);
                            dossierClientMap[dossierId] = ownerId;
                        }
                    });

                    if (uniqueOwners.size > 1) {
                        await showErrorAlert('Sélectionnez des dossiers appartenant au même client.');
                        return;
                    }

                    const targetOwnerId = uniqueOwners.size === 1 ? Array.from(uniqueOwners)[0] : clientId;

                    await postDossierData({
                        action: 'assign-item',
                        client_id: clientId,
                        item_type: assignContext.type,
                        item_id: assignContext.id,
                        dossier_ids: selected,
                        dossier_client_map: dossierClientMap,
                        allowed_client_ids: allClientIds,
                        target_owner_id: targetOwnerId,
                    });

                    assignModal?.hide();
                    await loadDossiers(activeDossierId);

                    let targetRapportId = Number(assignContext.rapportId || 0);
                    if (!targetRapportId && assignContext.card) {
                        const wrapper = assignContext.card.closest('[data-rapport-medias-wrapper]');
                        targetRapportId = wrapper
                            ? Number(wrapper.dataset.rapportMediasWrapper || wrapper.getAttribute('data-rapport-medias-wrapper') || 0)
                            : 0;
                    }

                    if (targetRapportId) {
                        await refreshReportGallery(targetRapportId);
                    }
                }
            } catch (error) {
                console.error(error);
                await showErrorAlert(error.message);
            } finally {
                isAssignSubmitting = false;
                const modalIsVisible = assignModalEl?.classList.contains('show');
                if (!modalIsVisible) {
                    resetAssignModalState();
                }
            }
        });

        document.addEventListener('click', event => {
            const globalAssignSelectedBtn = event.target.closest('[data-global-assign-selected]');
            if (globalAssignSelectedBtn) {
                event.preventDefault();
                event.stopPropagation();

                const selectionMap = collectAllSelectedIdsByRapport();
                const selectedIds = collectAllSelectedIds();
                if (!selectedIds.length) {
                    updateGlobalSelectionUI();
                    return;
                }

                const cards = [];
                selectionMap.forEach((ids, rapportId) => {
                    const wrapper = document.querySelector(`[data-rapport-medias-wrapper="${rapportId}"]`);
                    ids.forEach(id => {
                        const card = wrapper?.querySelector(`.media-card[data-item-id="${id}"]`);
                        if (card) {
                            cards.push(card);
                        }
                    });
                });

                openAssignModal({
                    mode: 'bulk',
                    mediaIds: selectedIds,
                    rapportId: null,
                    rapportIds: Array.from(selectionMap.keys(), id => Number(id)),
                    mediaByRapport: Array.from(selectionMap.entries()).map(([rapportId, ids]) => ({
                        rapportId: Number(rapportId),
                        mediaIds: Array.isArray(ids) ? ids : [],
                    })),
                    cards,
                });
                return;
            }

            const assignSelectedBtn = event.target.closest('[data-rapport-assign-selected]');
            if (assignSelectedBtn) {
                event.preventDefault();
                event.stopPropagation();

                const rapportId = Number(assignSelectedBtn.dataset.rapportAssignSelected || 0);
                if (!rapportId) {
                    return;
                }

                const selectedIds = collectSelectedIds(rapportId);
                if (!selectedIds.length) {
                    updateSelectionUI(rapportId);
                    return;
                }

                const wrapper = document.querySelector(`[data-rapport-medias-wrapper="${rapportId}"]`);
                const cards = selectedIds
                    .map(id => wrapper?.querySelector(`.media-card[data-item-id="${id}"]`) || null)
                    .filter(card => Boolean(card));

                openAssignModal({
                    mode: 'bulk',
                    mediaIds: selectedIds,
                    rapportId,
                    rapportIds: [rapportId],
                    mediaByRapport: [{
                        rapportId,
                        mediaIds: selectedIds,
                    }],
                    cards,
                });
                return;
            }

            const assignBtn = event.target.closest('.assign-to-dossier');
            if (!assignBtn) {
                return;
            }
            event.preventDefault();
            event.stopPropagation();
            const card = assignBtn.closest('.media-card');
            if (!card) {
                return;
            }

            const wrapper = card.closest('[data-rapport-medias-wrapper]');
            const rapportId = wrapper ?
                Number(wrapper.dataset.rapportMediasWrapper || wrapper.getAttribute('data-rapport-medias-wrapper') || 0) :
                null;

            openAssignModal({
                mode: 'single',
                id: Number(assignBtn.dataset.itemId || card.getAttribute('data-item-id')),
                type: assignBtn.dataset.itemType || card.getAttribute('data-item-type'),
                card,
                rapportId,
            });
        });

        document.querySelectorAll('[data-rapport-selection-toolbar]').forEach(toolbar => {
            const rapportId = Number(toolbar.dataset.rapportSelectionToolbar || 0);
            if (rapportId) {
                updateSelectionUI(rapportId);
            }
        });

        syncGlobalSelectionFromState();
        updateGlobalSelectionUI();

        renderDossierList();
        populateUploadDossierOptions(currentUploadRapportId);
    });
