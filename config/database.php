<?php
// config/database.php

// Paramètres de connexion (à adapter selon ton environnement local)
define('DB_HOST', 'localhost');
define('DB_NAME', 'mon_blog');
define('DB_USER', 'root'); // Généralement 'root' par défaut sur XAMPP/WAMP
define('DB_PASS', '');     // Généralement vide par défaut sur XAMPP, ou 'root' sur MAMP

try {
    // Création de l'instance PDO
    $pdo = new PDO("mysql:host=" . DB_HOST . ";dbname=" . DB_NAME . ";charset=utf8mb4", DB_USER, DB_PASS);
    
    // Configuration des options PDO pour une meilleure gestion des erreurs et des données
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
    
    // Décommente la ligne ci-dessous juste pour tester une fois, puis efface-la
    // echo "Connexion réussie à MySQL !";
    
} catch(PDOException $e) {
    // En cas d'erreur de connexion, on arrête tout et on affiche le problème
    die("Erreur de connexion à la base de données : " . $e->getMessage());
}
?>