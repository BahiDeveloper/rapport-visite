<div class="max-w-6xl mx-auto space-y-8">
    <!-- Section Informations générales -->
    <div class="bg-white rounded-xl shadow-sm border border-gray-200 overflow-hidden">
        <div class="px-6 py-4 border-b border-gray-200 bg-gray-50">
            <h3 class="text-lg font-semibold text-gray-900 flex items-center">
                <i class="fas fa-info-circle text-blue-600 mr-2"></i>
                Informations générales
            </h3>
        </div>

        <div class="p-6 space-y-6">
            <!-- Nom du gabarit -->
            <div>
                <label for="nom" class="block text-sm font-medium text-gray-700 mb-2">
                    Nom du gabarit <span class="text-red-500">*</span>
                </label>
                <div class="relative">
                    <input type="text" id="nom" name="nom"
                        class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-transparent transition-all duration-200 pr-10"
                        placeholder="Ex: Dalle béton standard, Fondation maison..."
                        required>
                    <div class="absolute inset-y-0 right-0 flex items-center pr-3">
                        <i class="fas fa-tag text-gray-400"></i>
                    </div>
                </div>
                <p class="text-red-600 text-sm mt-1 hidden" data-error-for="nom"></p>
            </div>

            <!-- Type d'ouvrage -->
            <div>
                <label for="type_ouvrage_autocomplete" class="block text-sm font-medium text-gray-700 mb-2">
                    Type d'ouvrage <span class="text-red-500">*</span>
                </label>
                <div class="relative">
                    <input type="text" id="type_ouvrage_autocomplete"
                        class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-transparent transition-all duration-200 pr-10"
                        placeholder="Rechercher ou saisir un type d'ouvrage..."
                        autocomplete="off">
                    <input type="hidden" id="type_ouvrage" name="type_ouvrage" />
                    <div class="absolute inset-y-0 right-0 flex items-center pr-3">
                        <i class="fas fa-hammer text-gray-400"></i>
                    </div>
                    <!-- Suggestions dropdown -->
                    <div id="type_ouvrage_suggestions" class="absolute z-10 w-full bg-white border border-gray-300 rounded-lg shadow-lg mt-1 hidden max-h-60 overflow-y-auto">
                        <!-- Suggestions will be populated here -->
                    </div>
                </div>
                <p class="text-red-600 text-sm mt-1 hidden" data-error-for="type_ouvrage"></p>
            </div>

            <!-- Spécifications et Dimensions en grid -->
            <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
                <!-- Spécifications -->
                <div>
                    <label for="specifications" class="block text-sm font-medium text-gray-700 mb-2">
                        Spécifications techniques
                    </label>
                    <textarea id="specifications" name="specifications" rows="4"
                        class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-transparent transition-all duration-200 resize-none"
                        placeholder="Détails techniques, normes, contraintes..."></textarea>
                </div>

                <!-- Dimensions -->
                <div>
                    <label for="dimensions" class="block text-sm font-medium text-gray-700 mb-2">
                        Dimensions
                    </label>
                    <textarea id="dimensions" name="dimensions" rows="4"
                        class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-transparent transition-all duration-200 resize-none"
                        placeholder="Longueur x largeur x hauteur, surface..."></textarea>
                </div>
            </div>

            <!-- Description -->
            <div>
                <label for="description" class="block text-sm font-medium text-gray-700 mb-2">
                    Description
                </label>
                <textarea id="description" name="description" rows="3"
                    class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-transparent transition-all duration-200 resize-none"
                    placeholder="Description générale du gabarit, utilisation recommandée..."></textarea>
            </div>
        </div>
    </div>

    <!-- Section Produits -->
    <div class="bg-white rounded-xl shadow-sm border border-gray-200 overflow-hidden">
        <div class="px-6 py-4 border-b border-gray-200 bg-gray-50">
            <div class="flex flex-wrap items-center justify-between">
                <h3 class="text-lg font-semibold text-gray-900 flex items-center">
                    <i class="fas fa-boxes text-green-600 mr-2"></i>
                    Produits du gabarit
                </h3>
                <button type="button" id="ajouterProduit"
                    class="inline-flex items-center px-4 py-2 bg-green-600 hover:bg-green-700 text-white text-sm font-medium rounded-lg transition-all duration-200 hover:shadow-md">
                    <i class="fas fa-plus mr-2"></i>
                    Ajouter un produit
                </button>
            </div>
        </div>

        <div class="p-6">
            <!-- Instructions -->
            <!-- <div class="bg-blue-50 border border-blue-200 rounded-lg p-4 mb-6">
                <div class="flex items-start">
                    <i class="fas fa-info-circle text-blue-600 mt-0.5 mr-3"></i>
                    <div class="text-sm text-blue-800">
                        <p class="font-medium mb-1">Comment ajouter des produits :</p>
                        <ul class="list-disc list-inside space-y-1 text-blue-700">
                            <li>Tapez le nom du produit pour déclencher l'autocomplétion</li>
                            <li>Sélectionnez le produit dans la liste ou appuyez sur Entrée</li>
                            <li>Ajustez la quantité et le prix moyen si nécessaire</li>
                            <li>Le total se calcule automatiquement</li>
                        </ul>
                    </div>
                </div>
            </div> -->

            <!-- Table des produits -->
            <div class="bg-gray-50 rounded-lg overflow-hidden">
                <div class="overflow-x-auto">
                    <table class="min-w-full" id="produitTable">
                        <thead class="bg-gray-100">
                            <tr>
                                <th class="px-4 py-3 text-left text-xs font-medium text-gray-700 uppercase tracking-wider w-1/3">
                                    <i class="fas fa-box mr-1"></i>
                                    Désignation
                                </th>
                                <th class="px-4 py-3 text-left text-xs font-medium text-gray-700 uppercase tracking-wider w-24">
                                    <i class="fas fa-calculator mr-1"></i>
                                    Quantité
                                </th>
                                <th class="px-4 py-3 text-left text-xs font-medium text-gray-700 uppercase tracking-wider w-20">
                                    <i class="fas fa-ruler mr-1"></i>
                                    Unité
                                </th>
                                <th class="px-4 py-3 text-left text-xs font-medium text-gray-700 uppercase tracking-wider w-32">
                                    <i class="fas fa-money-bill mr-1"></i>
                                    Prix moyen
                                </th>
                                <th class="px-4 py-3 text-left text-xs font-medium text-gray-700 uppercase tracking-wider w-32">
                                    <i class="fas fa-equals mr-1"></i>
                                    Total
                                </th>
                                <th class="px-4 py-3 text-center text-xs font-medium text-gray-700 uppercase tracking-wider w-20">
                                    Actions
                                </th>
                            </tr>
                        </thead>
                        <tbody id="produitTableBody" class="bg-white divide-y divide-gray-200">
                            <!-- Initial empty row -->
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
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- Actions produits -->
            <div class="flex flex-wrap items-center justify-between mt-6 pt-6 border-t border-gray-200">
                <div class="flex items-center space-x-4">
                    <button type="button" id="ajouterProduitSecondaire"
                        class="inline-flex items-center px-4 py-2 border border-green-300 text-green-700 hover:bg-green-50 rounded-lg transition-colors text-sm font-medium">
                        <i class="fas fa-plus mr-2"></i>
                        Ajouter une ligne
                    </button>
                    <button type="button" id="viderProduits"
                        class="inline-flex items-center px-4 py-2 border border-red-300 text-red-700 hover:bg-red-50 rounded-lg transition-colors text-sm font-medium">
                        <i class="fas fa-trash mr-2"></i>
                        Vider tout
                    </button>
                </div>

                <!-- Total général -->
                <div class="bg-blue-50 border border-blue-200 rounded-lg px-6 py-4">
                    <div class="flex items-center space-x-3">
                        <span class="text-lg font-semibold text-gray-900">Total général :</span>
                        <span id="totalProduits" class="text-2xl font-bold text-blue-600">0 F CFA</span>
                    </div>
                    <div class="text-sm text-gray-600 mt-1">
                        <span id="nombreProduits">0</span> produit(s) sélectionné(s)
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Messages d'aide -->
    <!-- <div class="bg-amber-50 border border-amber-200 rounded-lg p-4">
        <div class="flex items-start">
            <i class="fas fa-lightbulb text-amber-600 mt-0.5 mr-3"></i>
            <div class="text-sm text-amber-800">
                <p class="font-medium mb-1">Conseils pour créer un bon gabarit :</p>
                <ul class="list-disc list-inside space-y-1 text-amber-700">
                    <li>Choisissez un nom descriptif et unique pour faciliter la recherche</li>
                    <li>Ajoutez tous les produits nécessaires avec leurs quantités par défaut</li>
                    <li>Vérifiez les prix moyens pour avoir une estimation correcte</li>
                    <li>Utilisez les spécifications pour noter les détails techniques importants</li>
                </ul>
            </div>
        </div>
    </div> -->
</div>

<style>
    /* Animations pour les suggestions */
    .produit-suggestions,
    #type_ouvrage_suggestions {
        animation: slideDown 0.2s ease-out;
    }

    @keyframes slideDown {
        from {
            opacity: 0;
            transform: translateY(-10px);
        }

        to {
            opacity: 1;
            transform: translateY(0);
        }
    }

    /* Style pour les suggestions */
    .suggestion-item {
        padding: 12px 16px;
        cursor: pointer;
        border-bottom: 1px solid #f3f4f6;
        transition: background-color 0.15s ease;
    }

    .suggestion-item:hover,
    .suggestion-item.selected {
        background-color: #eff6ff;
        border-left: 3px solid #3b82f6;
    }

    .suggestion-item:last-child {
        border-bottom: none;
    }

    /* Style pour les inputs en erreur */
    .input-error {
        border-color: #ef4444 !important;
        ring-color: #ef4444 !important;
    }

    /* Animation pour les nouvelles lignes */
    .produit-row {
        animation: fadeIn 0.3s ease-out;
    }

    @keyframes fadeIn {
        from {
            opacity: 0;
            transform: translateY(-10px);
        }

        to {
            opacity: 1;
            transform: translateY(0);
        }
    }

    /* Style pour les totaux */
    .total-highlight {
        background: linear-gradient(135deg, #eff6ff 0%, #dbeafe 100%);
        animation: pulse 2s infinite;
    }

    @keyframes pulse {

        0%,
        100% {
            transform: scale(1);
        }

        50% {
            transform: scale(1.02);
        }
    }
</style>
