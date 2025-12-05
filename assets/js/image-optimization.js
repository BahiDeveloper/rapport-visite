/**
 * image-optimization.js - Module d'optimisation des images
 * Version corrigée pour éliminer les conflits
 */

(function(window) {
    window.DYM = window.DYM || {};
    const DYM = window.DYM;

    DYM.ImageTools = {
    // Compresse et redimensionne une image pour l'affichage
    compressImage: function(src, options = {}) {
        // Options par défaut
        const maxWidth = options.maxWidth || 800;
        const maxHeight = options.maxHeight || 800;
        const quality = options.quality || 0.7;
        const backgroundColor = options.backgroundColor || '#FFFFFF';
      
        return new Promise((resolve, reject) => {
            console.log(`Compression d'image avec dimensions max: ${maxWidth}x${maxHeight}, qualité: ${quality}`);
            
            const img = new Image();
            img.onload = function() {
                try {
                    const canvas = document.createElement('canvas');
                    let width = img.width;
                    let height = img.height;
          
                    // Redimensionner si nécessaire
                    if (width > maxWidth || height > maxHeight) {
                        const ratio = Math.min(maxWidth / width, maxHeight / height);
                        width = Math.floor(width * ratio);
                        height = Math.floor(height * ratio);
                        console.log(`Image redimensionnée à: ${width}x${height}`);
                    }
          
                    canvas.width = width;
                    canvas.height = height;
                    const ctx = canvas.getContext('2d');
          
                    // Appliquer le fond
                    ctx.fillStyle = backgroundColor;
                    ctx.fillRect(0, 0, width, height);
                    
                    // Dessiner l'image
                    ctx.drawImage(img, 0, 0, width, height);
          
                    // Retourner l'image compressée
                    resolve(canvas.toDataURL('image/jpeg', quality));
                } catch (error) {
                    console.error("Erreur de traitement de l'image:", error);
                    reject(error);
                }
            };
          
            img.onerror = function(error) {
                console.error("Erreur de chargement de l'image:", error);
                reject(error);
            };
          
            img.src = src;
        });
    },
    
    // Version pour le PDF (plus agressive)
    compressImageForPdf: function(src, quality = 0.4, maxWidth = 600, maxHeight = 600) {
        return this.compressImage(src, {
            maxWidth: maxWidth,
            maxHeight: maxHeight,
            quality: quality,
            backgroundColor: '#FFFFFF'
        });
    },
    
    // Version pour le Web (meilleure qualité)
    compressImageForDisplay: function(src, maxWidth = 800, maxHeight = 800, quality = 0.6) {
        return this.compressImage(src, {
            maxWidth: maxWidth,
            maxHeight: maxHeight,
            quality: quality,
            backgroundColor: '#FFFFFF'
        });
    },
    
    // Version pour l'upload (ultra-compressée)
    compressImageForUpload: function(src, quality = 0.3, maxWidth = 500, maxHeight = 500) {
        return new Promise((resolve, reject) => {
            this.compressImage(src, {
                maxWidth: maxWidth,
                maxHeight: maxHeight,
                quality: quality,
                backgroundColor: '#FFFFFF'
            }).then(dataUrl => {
                try {
                    // Convertir dataURL en Blob pour l'upload
                    const byteString = atob(dataUrl.split(',')[1]);
                    const mimeString = dataUrl.split(',')[0].split(':')[1].split(';')[0];
                    const ab = new ArrayBuffer(byteString.length);
                    const ia = new Uint8Array(ab);

                    for (let i = 0; i < byteString.length; i++) {
                        ia[i] = byteString.charCodeAt(i);
                    }

                    resolve(new Blob([ab], { type: mimeString }));
                } catch (error) {
                    reject(error);
                }
            }).catch(error => {
                reject(error);
            });
        });
    },
    
    // Détecter et corriger l'orientation des images
    fixImageOrientation: function(img, callback) {
        const canvas = document.createElement('canvas');
        const ctx = canvas.getContext('2d');

        // FileReader pour lire les métadonnées EXIF
        const reader = new FileReader();
        reader.onload = function (e) {
            const view = new DataView(e.target.result);

            // Vérifier si les données EXIF sont présentes
            if (view.getUint16(0, false) != 0xFFD8) {
                // Pas de données EXIF
                return callback(img.src);
            }

            let offset = 2;
            while (offset < view.byteLength) {
                if (view.getUint16(offset + 2, false) <= 8) break;
                const marker = view.getUint16(offset, false);
                offset += 2;

                if (marker == 0xFFE1) {
                    if (view.getUint32(offset += 2, false) != 0x45786966) break;

                    const little = view.getUint16(offset += 6, false) == 0x4949;
                    offset += view.getUint32(offset + 4, little);
                    const tags = view.getUint16(offset, little);
                    offset += 2;

                    for (let i = 0; i < tags; i++) {
                        if (view.getUint16(offset + (i * 12), little) == 0x0112) {
                            const orientation = view.getUint16(offset + (i * 12) + 8, little);

                            // Configurer le canvas selon l'orientation
                            if (orientation > 1) {
                                canvas.width = orientation > 4 && orientation < 9 ? img.height : img.width;
                                canvas.height = orientation > 4 && orientation < 9 ? img.width : img.height;

                                // Appliquer les transformations
                                switch (orientation) {
                                    case 2: ctx.transform(-1, 0, 0, 1, canvas.width, 0); break;
                                    case 3: ctx.transform(-1, 0, 0, -1, canvas.width, canvas.height); break;
                                    case 4: ctx.transform(1, 0, 0, -1, 0, canvas.height); break;
                                    case 5: ctx.transform(0, 1, 1, 0, 0, 0); break;
                                    case 6: ctx.transform(0, 1, -1, 0, canvas.height, 0); break;
                                    case 7: ctx.transform(0, -1, -1, 0, canvas.height, canvas.width); break;
                                    case 8: ctx.transform(0, -1, 1, 0, 0, canvas.width); break;
                                }

                                ctx.drawImage(img, 0, 0);
                                return callback(canvas.toDataURL());
                            }
                            break;
                        }
                    }
                } else if ((marker & 0xFF00) != 0xFF00) {
                    break;
                } else {
                    offset += view.getUint16(offset, false);
                }
            }

            // Pas d'orientation EXIF ou orientation normale
            return callback(img.src);
        };

        // Lire les données du fichier source
        fetch(img.src)
            .then(response => response.blob())
            .then(blob => reader.readAsArrayBuffer(blob))
            .catch(error => {
                console.error("Erreur lors de la lecture de l'image:", error);
                callback(img.src); // En cas d'erreur, retourner l'image originale
            });
    },
    
    // Traitement par lots d'images
    compressBatchImages: function(images, options = {}) {
        return Promise.all(
            Array.from(images).map(img => this.compressImage(img.src, options))
        );
    },
    
    // Fonction pour l'affichage optimisé des photos
    afficherPhotos: function(event, ouvrageId) {
        console.log(`Fonction afficherPhotos() appelée pour l'ouvrage ${ouvrageId}`);
        
        const files = event.target.files;
        if (!files || files.length === 0) {
            console.log(`Aucun fichier sélectionné pour l'ouvrage ${ouvrageId}`);
            return;
        }
        
        console.log(`${files.length} fichiers sélectionnés pour l'ouvrage ${ouvrageId}`);
        
        // Chercher le conteneur
        const photoContainer = document.getElementById(`photo-container-${ouvrageId}`);
        console.log(`Recherche du conteneur photo-container-${ouvrageId}: `, photoContainer);
        
        if (!photoContainer) {
            console.error(`Conteneur photo-container-${ouvrageId} introuvable`);
            return;
        }
        
        // Indicateur de chargement
        const loadingIndicator = document.createElement('div');
        loadingIndicator.className = 'text-center my-3';
        loadingIndicator.innerHTML = `
            <div class="spinner-border text-primary" role="status"></div>
            <p>Optimisation des images...</p>
        `;
        photoContainer.appendChild(loadingIndicator);

        // Traiter les images
        const imagePromises = Array.from(files).map(file => {
            return new Promise((resolve) => {
                if (!file.type.match('image.*')) {
                    console.log(`Le fichier ${file.name} n'est pas une image valide`);
                    resolve(null);
                    return;
                }
                
                const reader = new FileReader();
                reader.onload = (e) => {
                    // Utiliser la fonction de compression
                    this.compressImage(e.target.result, {
                        maxWidth: 800,
                        maxHeight: 800,
                        quality: 0.6
                    }).then(compressedImage => {
                        // Créer un wrapper
                        const photoWrapper = document.createElement('div');
                        photoWrapper.className = 'position-relative photo-wrapper mb-2';
                        photoWrapper.style.display = 'inline-block';
                        photoWrapper.style.margin = '5px';
                        
                        // Créer l'image
                        const img = document.createElement('img');
                        img.src = compressedImage;
                        if (file && file.name) {
                            img.dataset.photoName = file.name;
                        }
                        img.className = 'img-thumbnail';
                        img.style.width = '100px';
                        img.style.height = '100px';
                        img.style.objectFit = 'cover';
                        
                        // Bouton de suppression
                        const deleteBtn = document.createElement('button');
                        deleteBtn.type = 'button';
                        deleteBtn.className = 'btn btn-danger btn-sm position-absolute';
                        deleteBtn.style.top = '0';
                        deleteBtn.style.right = '0';
                        deleteBtn.innerHTML = '<i class="fas fa-times"></i>';
                        deleteBtn.onclick = function() {
                            if (img.dataset.photoKey && window.OfflinePhotoStore) {
                                window.OfflinePhotoStore.removePhoto(img.dataset.photoKey);
                            }
                            photoContainer.removeChild(photoWrapper);
                        };
                        
                        // Assembler
                        photoWrapper.appendChild(img);
                        photoWrapper.appendChild(deleteBtn);
                        
                        resolve(photoWrapper);
                    }).catch(error => {
                        console.error("Erreur lors de la compression:", error);
                        resolve(null);
                    });
                };
                
                reader.readAsDataURL(file);
            });
        });

        // Quand toutes les images sont traitées
        Promise.all(imagePromises).then(photos => {
            // Supprimer l'indicateur de chargement
            photoContainer.removeChild(loadingIndicator);
            
            // Ajouter les photos valides
            photos.filter(photo => photo !== null).forEach(photo => {
                photoContainer.appendChild(photo);
            });
        });
        
        // Réinitialiser l'input file
        event.target.value = '';
    }
    };

    // Exporter les fonctions pour une utilisation globale
    window.afficherPhotosOptimisee = function(event, ouvrageId) {
        DYM.ImageTools.afficherPhotos(event, ouvrageId);
    };
    window.compressImage = function(src, options) {
        return DYM.ImageTools.compressImage(src, options);
    };
})(window);