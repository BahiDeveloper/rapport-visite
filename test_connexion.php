<?php
// Paramètres de connexion
$host = 'localhost';  // ou '127.0.0.1'
$dbname = 'rapport';
$user = 'root';
$password = '';

try {
    // Tentative de connexion
    $pdo = new PDO(
        "mysql:host=$host;dbname=$dbname;charset=utf8", 
        $user, 
        $password,
        [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC
        ]
    );
    
    echo "Connexion réussie à la base de données !";
    
    // Test de requête
    $stmt = $pdo->query("SHOW TABLES");
    $tables = $stmt->fetchAll();
    
    echo "<h2>Tables dans la base de données :</h2>";
    echo "<ul>";
    foreach ($tables as $table) {
        echo "<li>" . reset($table) . "</li>";
    }
    echo "</ul>";

} catch (PDOException $e) {
    // Affichage des erreurs détaillées
    echo "Erreur de connexion : " . $e->getMessage() . "<br>";
    echo "Code d'erreur : " . $e->getCode() . "<br>";
    
    // Informations supplémentaires de diagnostic
    echo "Hôte : $host<br>";
    echo "Base de données : $dbname<br>";
    echo "Utilisateur : $user<br>";
    
    // Vérifications supplémentaires
    echo "<h3>Vérifications :</h3>";
    echo "<ul>";
    echo "<li>Assurez-vous que MySQL/MariaDB est démarré</li>";
    echo "<li>Vérifiez que le nom de la base de données est correct</li>";
    echo "<li>Vérifiez les permissions de l'utilisateur</li>";
    echo "<li>Consultez les logs de votre serveur MySQL</li>";
    echo "</ul>";
}
?>