<?php
// Configuration de la base de données


$dbConfig = [
    'host' => 'localhost',
    'dbname' => 'rapport_visite',
    'user' => 'root',
    'password' => ''
];

// $dbConfig = [
//     'host' => 'localhost',
//     'dbname' => 'rapport',
//     'user' => 'root',
//     'password' => ''
// ];


// Configurations personnalisées en fonction de l'environnement
if (file_exists(__DIR__ . '/config.local.php')) {
    include_once(__DIR__ . '/config.local.php');
}

try {
    // Connexion à la base de données avec PDO
    $pdo = new PDO(
        "mysql:host={$dbConfig['host']};dbname={$dbConfig['dbname']};charset=utf8",
        $dbConfig['user'],
        $dbConfig['password'],
        [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false
        ]
    );
} catch (PDOException $e) {
    // Gestion de l'erreur de connexion
    $message = "Erreur de connexion à la base de données: " . $e->getMessage();

    if (defined('CONFIG_THROW_ON_DB_ERROR') && CONFIG_THROW_ON_DB_ERROR === true) {
        throw new RuntimeException($message, 0, $e);
    }

    die($message);
}

// Définir le fuseau horaire
date_default_timezone_set('Africa/Abidjan');

// Fonctions utilitaires globales
function redirect($url)
{
    header("Location: $url");
    exit;
}

function sanitize($input)
{
    return htmlspecialchars($input, ENT_QUOTES, 'UTF-8');
}

// Gestion des erreurs et des messages

function setFlashMessage($type, $message)
{
    $_SESSION['flash_message'] = [
        'type' => $type,
        'message' => $message
    ];
}

function getFlashMessage()
{
    if (isset($_SESSION['flash_message'])) {
        $message = $_SESSION['flash_message'];
        unset($_SESSION['flash_message']);
        return $message;
    }
    return null;
}
