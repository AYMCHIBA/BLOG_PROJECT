<?php
session_start();
require_once 'config/database.php';

// Si l'utilisateur est déjà connecté, on le renvoie à l'accueil
if (isset($_SESSION['user_id'])) {
    header('Location: index.php');
    exit();
}

$erreur = "";
$succes = "";

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nom = trim($_POST['nom']);
    $email = trim($_POST['email']);
    $password = $_POST['password'];

    if (empty($nom) || empty($email) || empty($password)) {
        $erreur = "Veuillez remplir tous les champs.";
    } else {
        // On hache le mot de passe pour la sécurité
        $password_hash = password_hash($password, PASSWORD_DEFAULT);
        
        // On prépare l'insertion. Le rôle 'user' sera mis par défaut par MySQL
        $sql = "INSERT INTO utilisateurs (nom, email, mot_de_passe) VALUES (?, ?, ?)";
        $stmt = $pdo->prepare($sql);
        
        try {
            $stmt->execute([$nom, $email, $password_hash]);
            $succes = "Inscription réussie ! Vous pouvez maintenant vous connecter.";
        } catch(PDOException $e) {
            // Le code 1062 dans MySQL signifie qu'il y a un doublon (ici, l'email qui est UNIQUE)
            if ($e->errorInfo[1] == 1062) {
                $erreur = "Cette adresse email est déjà utilisée.";
            } else {
                $erreur = "Une erreur est survenue lors de l'inscription.";
            }
        }
    }
}
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>Inscription - Mon Super Blog</title>
    <style>
        body { font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; background-color: #f8f9fa; display: flex; justify-content: center; align-items: center; height: 100vh; margin: 0; }
        .auth-box { background: white; padding: 30px; border-radius: 8px; box-shadow: 0 4px 6px rgba(0,0,0,0.1); width: 350px; }
        .auth-box h2 { margin-top: 0; text-align: center; color: #333; }
        input { width: 100%; padding: 10px; margin: 10px 0; border: 1px solid #ddd; border-radius: 4px; box-sizing: border-box; }
        button { width: 100%; padding: 10px; background: #28a745; color: white; border: none; border-radius: 4px; cursor: pointer; font-size: 16px; margin-top: 10px; }
        button:hover { background: #218838; }
        .alert { padding: 10px; border-radius: 4px; margin-bottom: 15px; font-size: 0.9em; }
        .alert-success { background-color: #d4edda; color: #155724; }
        .alert-error { background-color: #f8d7da; color: #721c24; }
        .liens { text-align: center; margin-top: 15px; font-size: 0.9em; }
        .liens a { color: #0056b3; text-decoration: none; }
    </style>
</head>
<body>
    <div class="auth-box">
        <h2>Créer un compte</h2>
        
        <?php if ($erreur): ?>
            <div class="alert alert-error"><?php echo $erreur; ?></div>
        <?php endif; ?>

        <?php if ($succes): ?>
            <div class="alert alert-success"><?php echo $succes; ?></div>
        <?php endif; ?>

        <form method="POST">
            <input type="text" name="nom" placeholder="Votre nom complet" required>
            <input type="email" name="email" placeholder="Votre adresse email" required>
            <input type="password" name="password" placeholder="Votre mot de passe" required>
            <button type="submit">S'inscrire</button>
        </form>
        
        <div class="liens">
            <a href="connexion.php">Déjà un compte ? Se connecter</a><br><br>
            <a href="index.php">← Retour à l'accueil</a>
        </div>
    </div>
</body>
</html>