<?php
require_once 'config/database.php';

// On définit tes identifiants
$nom = "Anas"; 
$email = "admin@blog.com";
$password = "admin123"; // Change-le par ce que tu veux
$password_hash = password_hash($password, PASSWORD_DEFAULT);

$sql = "INSERT INTO utilisateurs (nom, email, mot_de_passe, role) VALUES (?, ?, ?, 'admin')";
$stmt = $pdo->prepare($sql);

try {
    $stmt->execute([$nom, $email, $password_hash]);
    echo "Compte administrateur créé avec succès !";
} catch(Exception $e) {
    echo "Erreur (le compte existe peut-être déjà) : " . $e->getMessage();
}