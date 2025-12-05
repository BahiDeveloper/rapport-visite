<?php
/**
 * Fonctions utilitaires pour l'application
 */

/**
 * Vérifie si l'utilisateur actuel peut voir les prix
 * 
 * @return bool Vrai si l'utilisateur peut voir les prix, faux sinon
 */
function userCanSeePrices() {
    return isset($_SESSION['user']) && in_array($_SESSION['user']['role_id'], [2, 3]);
}

/**
 * Formatage conditionnel des prix en fonction des permissions de l'utilisateur
 * 
 * @param float $price Le prix à formater
 * @param string $currency La devise (défaut: XOF)
 * @param string $placeholder Le texte à afficher pour les utilisateurs sans permission (défaut: "Non autorisé")
 * @return string Le prix formaté ou le placeholder
 */
function formatPriceForUser($price, $currency = 'XOF', $placeholder = "Non autorisé") {
    if (userCanSeePrices()) {
        return number_format($price, 2, '.', ' ') . ' ' . $currency;
    } else {
        return '<span class="prix-masque">' . $placeholder . '</span>';
    }
}

/**
 * Génère un attribut value pour un input de prix en fonction des permissions
 * 
 * @param float $price Le prix à utiliser comme valeur
 * @return string La valeur à utiliser dans l'attribut value
 */
function getPriceValueForInput($price) {
    return userCanSeePrices() ? number_format($price, 2, '.', '') : '';
}

/**
 * Ajoute des attributs supplémentaires pour les champs de prix en fonction des permissions
 * 
 * @return string Les attributs HTML à ajouter
 */
function getPriceFieldAttributes() {
    if (!userCanSeePrices()) {
        return 'disabled placeholder="Non autorisé" tabindex="-1"';
    }
    return 'readonly';
}
?>