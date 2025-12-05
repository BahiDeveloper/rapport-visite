    // Variables globales pour la gestion des produits
    window.GabaritForm = {
        // Fonction pour formater les prix
        formatPrice: function(price) {
            const numPrice = parseFloat(price) || 0;
            return numPrice.toLocaleString('fr-FR', {
                style: 'currency',
                currency: 'XOF',
                minimumFractionDigits: 0,
                maximumFractionDigits: 0
            });
        },

        // Fonction pour calculer et mettre à jour les totaux
        updateTotals: function() {
            let totalGeneral = 0;
            let nombreProduits = 0;

            $('#produitTableBody tr').each(function() {
                const $row = $(this);
                const productId = $row.find('.produit-id').val();

                if (productId) {
                    const quantite = parseFloat($row.find('.quantite-produit').val()) || 0;
                    const prix = parseFloat($row.find('.prix-moyen-produit').val()) || 0;
                    const total = quantite * prix;

                    $row.find('.total-produit').text(GabaritForm.formatPrice(total));
                    totalGeneral += total;
                    nombreProduits++;
                } else {
                    $row.find('.total-produit').text('0 F CFA');
                }
            });

            $('#totalProduits').text(GabaritForm.formatPrice(totalGeneral));
            $('#nombreProduits').text(nombreProduits);

            // Animation pour le total
            if (totalGeneral > 0) {
                $('#totalProduits').parent().parent().addClass('total-highlight');
                setTimeout(() => {
                    $('#totalProduits').parent().parent().removeClass('total-highlight');
                }, 1000);
            }
        },

        // Fonction pour ajouter une nouvelle ligne de produit
        addProductRow: function() {
            const newRow = `
            <tr class="produit-row hover:bg-gray-50 transition-colors">
                <td class="px-4 py-3">
                    <div class="relative">
                        <input type="text" 
                               class="produit-autocomplete w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-transparent text-sm" 
                               placeholder="Rechercher un produit..."
                               autocomplete="off">
                        <input type="hidden" class="produit-id">
                        <div class="produit-suggestions absolute z-20 w-full bg-white border border-gray-300 rounded-lg shadow-lg mt-1 hidden max-h-48 overflow-y-auto">
                            <!-- Product suggestions -->
                        </div>
                    </div>
                </td>
                <td class="px-4 py-3">
                    <input type="number" 
                           class="quantite-produit w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-transparent text-sm text-center" 
                           value="1" min="0" step="0.01">
                </td>
                <td class="unite-produit px-4 py-3 text-sm text-gray-500 font-medium">
                    -
                </td>
                <td class="px-4 py-3">
                    <div class="relative">
                        <input type="number" 
                               class="prix-moyen-produit w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-transparent text-sm"
                               value="0" min="0" step="0.01" placeholder="0.00">
                        <div class="absolute inset-y-0 right-0 flex items-center pr-3">
                            <span class="text-gray-500 text-xs">F CFA</span>
                        </div>
                    </div>
                </td>
                <td class="total-produit px-4 py-3 text-sm font-semibold text-gray-900">
                    0 F CFA
                </td>
                <td class="px-4 py-3 text-center">
                    <button type="button" 
                            class="btn-supprimer-produit inline-flex items-center justify-center w-8 h-8 text-red-600 hover:text-red-700 hover:bg-red-50 rounded-full transition-all duration-200"
                            title="Supprimer cette ligne">
                        <i class="fas fa-trash text-xs"></i>
                    </button>
                </td>
            </tr>
        `;

            $('#produitTableBody').append(newRow);

            // Focus sur le nouveau champ produit
            $('#produitTableBody tr:last-child .produit-autocomplete').focus();

            // Réinitialiser l'autocomplete pour la nouvelle ligne
            if (typeof DYMProductAutocomplete !== 'undefined') {
                DYMProductAutocomplete.init();
            }
        },

        // Fonction pour supprimer toutes les lignes de produits
        clearAllProducts: function() {
            if (confirm('Êtes-vous sûr de vouloir supprimer tous les produits ?')) {
                $('#produitTableBody').empty();
                GabaritForm.addProductRow();
                GabaritForm.updateTotals();
            }
        },

        // Fonction pour valider le formulaire
        validateForm: function() {
            let isValid = true;

            // Validation du nom
            const nom = $('#nom').val().trim();
            if (!nom) {
                $('#nom').addClass('input-error');
                $('[data-error-for="nom"]').text('Le nom est requis').removeClass('hidden');
                isValid = false;
            } else {
                $('#nom').removeClass('input-error');
                $('[data-error-for="nom"]').addClass('hidden');
            }

            // Validation du type d'ouvrage
            const typeOuvrage = $('#type_ouvrage').val().trim();
            if (!typeOuvrage) {
                $('#type_ouvrage_autocomplete').addClass('input-error');
                $('[data-error-for="type_ouvrage"]').text('Le type d\'ouvrage est requis').removeClass('hidden');
                isValid = false;
            } else {
                $('#type_ouvrage_autocomplete').removeClass('input-error');
                $('[data-error-for="type_ouvrage"]').addClass('hidden');
            }

            return isValid;
        }
    };

    // Event listeners quand le document est prêt
    $(document).ready(function() {
        // Ajouter un produit
        $('#ajouterProduit, #ajouterProduitSecondaire').on('click', function() {
            GabaritForm.addProductRow();
        });

        // Vider tous les produits
        $('#viderProduits').on('click', function() {
            GabaritForm.clearAllProducts();
        });

        // Supprimer une ligne de produit
        $(document).on('click', '.btn-supprimer-produit', function() {
            const $row = $(this).closest('tr');
            const productName = $row.find('.produit-autocomplete').val();

            if (productName && !confirm(`Supprimer le produit "${productName}" ?`)) {
                return;
            }

            $row.fadeOut(300, function() {
                $(this).remove();

                // S'assurer qu'il y a au moins une ligne
                if ($('#produitTableBody tr').length === 0) {
                    GabaritForm.addProductRow();
                }

                GabaritForm.updateTotals();
            });
        });

        // Recalculer les totaux quand les quantités ou prix changent
        $(document).on('input', '.quantite-produit, .prix-moyen-produit', function() {
            GabaritForm.updateTotals();
        });

        // Validation en temps réel
        $('#nom').on('blur', function() {
            if ($(this).val().trim()) {
                $(this).removeClass('input-error');
                $('[data-error-for="nom"]').addClass('hidden');
            }
        });

       $('#type_ouvrage_autocomplete').on('blur', function() {
            if ($('#type_ouvrage').val()) {
                $(this).removeClass('input-error');
                $('[data-error-for="type_ouvrage"]').addClass('hidden');
            }
        });

        // Initialiser les totaux
        GabaritForm.updateTotals();
    });