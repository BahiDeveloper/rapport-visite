/**
 * Module d'optimisation des images pour améliorer les performances
 * 
 * Ce module contient des fonctions pour compresser et redimensionner les images
 * afin de réduire la taille du PDF et accélérer le temps de chargement
 */

// Compresse et redimensionne une image pour l'affichage dans le formulaire
function compressImageForDisplay(src, maxWidth = 800, maxHeight = 800, quality = 0.6) {
    return new Promise((resolve, reject) => {
        const img = new Image();
        img.onload = function () {
            try {
                const canvas = document.createElement('canvas');
                let width = img.width;
                let height = img.height;

                // Calculer les nouvelles dimensions tout en conservant le ratio
                if (width > maxWidth || height > maxHeight) {
                    const ratio = Math.min(maxWidth / width, maxHeight / height);
                    width = Math.floor(width * ratio);
                    height = Math.floor(height * ratio);
                }

                canvas.width = width;
                canvas.height = height;
                const ctx = canvas.getContext('2d');

                // Appliquer un fond blanc (pour éviter les problèmes avec la transparence)
                ctx.fillStyle = '#FFFFFF';
                ctx.fillRect(0, 0, width, height);

                // Dessiner l'image redimensionnée
                ctx.drawImage(img, 0, 0, width, height);

                // Convertir en JPEG compressé (plus petit que PNG)
                resolve(canvas.toDataURL('image/jpeg', quality));
            } catch (error) {
                reject(error);
            }
        };
        img.onerror = reject;
        img.src = src;
    });
}

// Version hautement optimisée pour le PDF (plus petite taille)
function compressImageForPdf(src, quality = 0.4, maxWidth = 600, maxHeight = 600) {
    return new Promise((resolve, reject) => {
        try {
            const img = new Image();
            img.onload = function () {
                try {
                    const canvas = document.createElement('canvas');
                    let width = img.width;
                    let height = img.height;

                    // Redimensionner les images larges pour le PDF
                    if (width > maxWidth || height > maxHeight) {
                        const ratio = Math.min(maxWidth / width, maxHeight / height);
                        width = Math.floor(width * ratio);
                        height = Math.floor(height * ratio);
                    }

                    canvas.width = width;
                    canvas.height = height;
                    const ctx = canvas.getContext('2d');

                    // Fond blanc
                    ctx.fillStyle = '#FFFFFF';
                    ctx.fillRect(0, 0, width, height);

                    // Dessiner l'image
                    ctx.drawImage(img, 0, 0, width, height);

                    // Compression aggressive pour le PDF
                    resolve(canvas.toDataURL('image/jpeg', quality));
                } catch (error) {
                    console.error("Erreur dans le traitement de l'image:", error);
                    resolve(src); // Revenir à l'image originale en cas d'erreur
                }
            };
            img.onerror = function (e) {
                console.error("Erreur de chargement de l'image:", e);
                resolve(src); // Revenir à l'image originale en cas d'erreur
            };
            img.src = src;
        } catch (error) {
            console.error("Erreur globale:", error);
            resolve(src); // Revenir à l'image originale en cas d'erreur
        }
    });
}

// Version ultra-compressée pour l'upload au serveur
function compressImageForUpload(src, quality = 0.3, maxWidth = 500, maxHeight = 500) {
    return new Promise((resolve, reject) => {
        const img = new Image();
        img.onload = function () {
            try {
                const canvas = document.createElement('canvas');
                let width = img.width;
                let height = img.height;

                // Redimensionner
                if (width > maxWidth || height > maxHeight) {
                    const ratio = Math.min(maxWidth / width, maxHeight / height);
                    width = Math.floor(width * ratio);
                    height = Math.floor(height * ratio);
                }

                canvas.width = width;
                canvas.height = height;
                const ctx = canvas.getContext('2d');

                // Dessiner l'image
                ctx.fillStyle = '#FFFFFF';
                ctx.fillRect(0, 0, width, height);
                ctx.drawImage(img, 0, 0, width, height);

                // Compression maximale pour l'upload
                const dataUrl = canvas.toDataURL('image/jpeg', quality);

                // Convertir dataURL en Blob pour une meilleure performance lors de l'upload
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
        };
        img.onerror = reject;
        img.src = src;
    });
}

// Version optimisée pour l'affichage des photos
function afficherPhotosOptimisee(event, ouvrageId) {
    const files = event.target.files;
    const photoContainer = document.getElementById(`photo-container-${ouvrageId}`);
  
    if (!photoContainer) return;
  
    // Ajouter l'indicateur de chargement
    const loadingIndicator = document.createElement('div');
    loadingIndicator.className = 'text-center my-3';
    loadingIndicator.innerHTML = `
      <div class="spinner-border text-primary" role="status"></div>
      <p>Optimisation des images...</p>
    `;
    photoContainer.appendChild(loadingIndicator);
  
    // Traiter les images une par une
    const imagePromises = Array.from(files).map(file => {
      return new Promise((resolve) => {
        const reader = new FileReader();
        reader.onload = function(e) {
          // Utiliser la nouvelle fonction unifiée
          compressImage(e.target.result, {
            maxWidth: 800,
            maxHeight: 800,
            quality: 0.6
          }).then(compressedImage => {
            const img = document.createElement('img');
            img.src = compressedImage;
            img.classList.add('img-thumbnail', 'mb-2');
            img.dataset.ouvrageIndex = ouvrageId;
            img.style.maxWidth = '150px';
            img.style.maxHeight = '150px';
            img.style.objectFit = 'cover';
  
            // Ajouter l'événement pour supprimer
            img.addEventListener('click', function() {
              if (confirm('Supprimer cette image ?')) {
                photoContainer.removeChild(img);
              }
            });
  
            img.title = "Cliquez pour supprimer";
            resolve(img);
          }).catch(error => {
            console.error("Erreur lors de la compression de l'image:", error);
            resolve(null);
          });
        };
        reader.readAsDataURL(file);
      });
    });
  
    // Quand toutes les images sont traitées
    Promise.all(imagePromises).then(images => {
      photoContainer.removeChild(loadingIndicator);
      
      images.filter(img => img !== null).forEach(img => {
        photoContainer.appendChild(img);
      });
  
      // Validation
      if (images.filter(img => img !== null).length > 0) {
        const fileInput = document.getElementById(`photo-${ouvrageId}`);
        if (fileInput) {
          fileInput.classList.remove('is-invalid');
        }
        const errorMsg = document.querySelector('.photo-error-message');
        if (errorMsg) {
          errorMsg.remove();
        }
      }
    });
  }

// API simplifiée pour la compression en lot
function compressBatchImages(images, quality = 0.4) {
    return Promise.all(
        Array.from(images).map(img => compressImageForPdf(img.src, quality))
    );
}

// Optimisation du chargement des images dans le PDF
function optimizePdfImageLoading(images, progressCallback) {
    let completed = 0;
    const total = images.length;

    // Traiter les images par lots pour éviter de surcharger le navigateur
    const batchSize = 5;
    const batches = [];

    for (let i = 0; i < total; i += batchSize) {
        batches.push(images.slice(i, i + batchSize));
    }

    // Fonction pour traiter un lot
    const processBatch = async (batch, index) => {
        const compressedImages = [];

        for (const img of batch) {
            try {
                const compressed = await compressImageForPdf(img.src);
                compressedImages.push({
                    src: compressed,
                    alt: img.alt || `Image ${completed + 1}`
                });

                completed++;
                if (progressCallback) {
                    progressCallback(completed, total);
                }
            } catch (error) {
                console.error("Erreur lors du traitement d'une image:", error);
                completed++;
            }
        }

        return compressedImages;
    };

    // Traiter les lots séquentiellement pour éviter les problèmes de mémoire
    return batches.reduce(
        (promise, batch, index) => promise.then(async results => {
            const batchResults = await processBatch(batch, index);
            return [...results, ...batchResults];
        }),
        Promise.resolve([])
    );
}

// Détecter et rectifier les images orientées incorrectement (problème courant sur mobile)
function fixImageOrientation(img, callback) {
    const canvas = document.createElement('canvas');
    const ctx = canvas.getContext('2d');

    // Créer un objet FileReader pour lire les métadonnées EXIF
    const reader = new FileReader();
    reader.onload = function (e) {
        const view = new DataView(e.target.result);

        // Vérifier si les données EXIF sont présentes
        if (view.getUint16(0, false) != 0xFFD8) {
            // Pas de données EXIF, retourner l'image telle quelle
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

                            // Appliquer les transformations selon l'orientation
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
}

/**
 * Fonction unifiée de compression d'image avec des options configurables
 * @param {string} src - La source de l'image (dataURL)
 * @param {Object} options - Options de configuration
 * @returns {Promise<string>} - L'image compressée en dataURL
 */
function compressImage(src, options = {}) {
    // Options par défaut
    const maxWidth = options.maxWidth || 800;
    const maxHeight = options.maxHeight || 800;
    const quality = options.quality || 0.7;
    const backgroundColor = options.backgroundColor || '#FFFFFF';
  
    return new Promise((resolve, reject) => {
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
  }