<?php
session_start();
require_once 'config/database.php';

if (isset($_SESSION['user_id'])) {
    header('Location: index.php');
    exit();
}

$erreur = "";

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['email']);
    $password = $_POST['password'];

    $stmt = $pdo->prepare("SELECT * FROM utilisateurs WHERE email = ?");
    $stmt->execute([$email]);
    $user = $stmt->fetch();

    if ($user && password_verify($password, $user['mot_de_passe'])) {
        // Stockage des informations en session
        $_SESSION['user_id'] = $user['id'];
        $_SESSION['user_nom'] = $user['nom'];
        $_SESSION['user_role'] = $user['role'];
        
        // Redirection intelligente selon le rôle
        if ($user['role'] === 'admin') {
            header('Location: admin/index.php');
        } else {
            header('Location: index.php');
        }
        exit();
    } else {
        $erreur = "Email ou mot de passe incorrect.";
    }
}
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>Connexion - Mon Super Blog</title>
    <style>
        body { font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; background-color: #f8f9fa; display: flex; justify-content: center; align-items: center; height: 100vh; margin: 0; }
        .auth-box { background: white; padding: 30px; border-radius: 8px; box-shadow: 0 4px 6px rgba(0,0,0,0.1); width: 350px; }
        .auth-box h2 { margin-top: 0; text-align: center; color: #333; }
        input { width: 100%; padding: 10px; margin: 10px 0; border: 1px solid #ddd; border-radius: 4px; box-sizing: border-box; }
        button { width: 100%; padding: 10px; background: #0056b3; color: white; border: none; border-radius: 4px; cursor: pointer; font-size: 16px; margin-top: 10px; }
        button:hover { background: #004494; }
        .alert-error { padding: 10px; border-radius: 4px; margin-bottom: 15px; font-size: 0.9em; background-color: #f8d7da; color: #721c24; }
        .liens { text-align: center; margin-top: 15px; font-size: 0.9em; }
        .liens a { color: #0056b3; text-decoration: none; }
    </style>
</head>
<body>
    <div class="auth-box">
        <h2>Se connecter</h2>
        
        <?php if ($erreur): ?>
            <div class="alert-error"><?php echo $erreur; ?></div>
        <?php endif; ?>

        <form method="POST">
            <input type="email" name="email" placeholder="Votre adresse email" required>
            <input type="password" name="password" placeholder="Votre mot de passe" required>
            <button type="submit">Connexion</button>
        </form>
        
        <div class="liens">
            <a href="inscription.php">Pas encore de compte ? S'inscrire</a><br><br>
            <a href="index.php">← Retour à l'accueil</a>
        </div>
    </div>
</body>
</html>