/**
 * offline-photo-store.js - Stockage persistant des photos pour les rapports
 *
 * Ce module encapsule un petit magasin IndexedDB afin de décharger les
 * sauvegardes locales (localStorage) des chaînes Base64 volumineuses.
 * Les photos sont indexées par session et par ouvrage et peuvent être
 * restaurées ultérieurement même après un rafraîchissement de la page.
 */
(function(window) {
    const DB_NAME = 'rapport_photo_store';
    const STORE_NAME = 'photos';
    const DB_VERSION = 1;
    const SUPPORTED = typeof window !== 'undefined' && 'indexedDB' in window;

    let dbPromise = null;

    function openDatabase() {
        if (!SUPPORTED) {
            return Promise.resolve(null);
        }

        if (dbPromise) {
            return dbPromise;
        }

        dbPromise = new Promise((resolve, reject) => {
            try {
                const request = window.indexedDB.open(DB_NAME, DB_VERSION);

                request.onupgradeneeded = function(event) {
                    const db = event.target.result;
                    if (!db.objectStoreNames.contains(STORE_NAME)) {
                        db.createObjectStore(STORE_NAME, { keyPath: 'key' });
                    }
                };

                request.onsuccess = function(event) {
                    resolve(event.target.result);
                };

                request.onerror = function(event) {
                    console.error('OfflinePhotoStore: ouverture de base échouée', event.target.error);
                    reject(event.target.error);
                };
            } catch (error) {
                reject(error);
            }
        }).catch(error => {
            console.error('OfflinePhotoStore: impossible d\'initialiser IndexedDB', error);
            dbPromise = null;
            return null;
        });

        return dbPromise;
    }

    function runTransaction(mode, operation) {
        return openDatabase().then(db => {
            if (!db) {
                return null;
            }

            return new Promise(resolve => {
                let completed = false;

                try {
                    const tx = db.transaction(STORE_NAME, mode);
                    const store = tx.objectStore(STORE_NAME);
                    operation(store, resolve);

                    tx.oncomplete = function() {
                        if (!completed) {
                            completed = true;
                            resolve(true);
                        }
                    };

                    tx.onerror = function(event) {
                        console.error('OfflinePhotoStore: transaction échouée', event.target.error);
                        if (!completed) {
                            completed = true;
                            resolve(false);
                        }
                    };
                } catch (error) {
                    console.error('OfflinePhotoStore: erreur de transaction', error);
                    if (!completed) {
                        completed = true;
                        resolve(false);
                    }
                }
            });
        });
    }

    function generateKey(sessionId, ouvrageId) {
        const uniquePart = Math.random().toString(36).slice(2) + Date.now().toString(36);
        return `${sessionId}::${ouvrageId}::${uniquePart}`;
    }

    function savePhoto(key, sessionId, ouvrageId, dataUrl, metadata = {}) {
        if (!dataUrl) {
            return Promise.resolve(false);
        }

        return runTransaction('readwrite', (store, resolve) => {
            const entry = {
                key,
                sessionId,
                ouvrageId,
                dataUrl,
                metadata: metadata || {},
                updatedAt: Date.now()
            };

            const request = store.put(entry);
            request.onsuccess = function() {
                resolve(true);
            };
            request.onerror = function(event) {
                console.error('OfflinePhotoStore: échec de sauvegarde', event.target.error);
                resolve(false);
            };
        });
    }

    function getPhoto(key) {
        return runTransaction('readonly', (store, resolve) => {
            const request = store.get(key);
            request.onsuccess = function(event) {
                const result = event.target.result;
                resolve(result ? result.dataUrl : null);
            };
            request.onerror = function(event) {
                console.error('OfflinePhotoStore: lecture impossible', event.target.error);
                resolve(null);
            };
        });
    }

    function removePhoto(key) {
        return runTransaction('readwrite', (store, resolve) => {
            const request = store.delete(key);
            request.onsuccess = function() {
                resolve(true);
            };
            request.onerror = function(event) {
                console.error('OfflinePhotoStore: suppression impossible', event.target.error);
                resolve(false);
            };
        });
    }

    function pruneSession(sessionId, allowedKeys = []) {
        const whitelist = new Set(allowedKeys);

        return runTransaction('readwrite', (store, resolve) => {
            const request = store.openCursor();
            request.onsuccess = function(event) {
                const cursor = event.target.result;
                if (!cursor) {
                    resolve(true);
                    return;
                }

                const value = cursor.value;
                if (value.sessionId === sessionId && !whitelist.has(value.key)) {
                    cursor.delete();
                }

                cursor.continue();
            };
            request.onerror = function(event) {
                console.error('OfflinePhotoStore: nettoyage impossible', event.target.error);
                resolve(false);
            };
        });
    }

    function clearSession(sessionId) {
        return pruneSession(sessionId, []);
    }

    window.OfflinePhotoStore = {
        isSupported: function() {
            return SUPPORTED;
        },
        generateKey,
        savePhoto,
        getPhoto,
        removePhoto,
        pruneSession,
        clearSession
    };
})(window);