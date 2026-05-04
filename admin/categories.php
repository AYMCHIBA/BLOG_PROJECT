<?php
session_start();
require_once '../config/database.php';

// Protection de la page
if (!isset($_SESSION['user_role']) || $_SESSION['user_role'] !== 'admin') {
    header('Location: login.php');
    exit();
}

// 1. Traitement de l'ajout d'une catégorie
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['nom_categorie'])) {
    $nom = trim($_POST['nom_categorie']);
    if (!empty($nom)) {
        $stmt = $pdo->prepare("INSERT INTO categories (nom) VALUES (?)");
        try {
            $stmt->execute([$nom]);
        } catch (Exception $e) {
            $erreur = "Cette catégorie existe déjà.";
        }
    }
}

// 2. Récupération des catégories existantes
$categories = $pdo->query("SELECT * FROM categories ORDER BY nom ASC")->fetchAll();
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>Gestion des Catégories</title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <style>
        body { font-family: sans-serif; margin: 40px; background: #f9f9f9; }
        .container { max-width: 600px; background: white; padding: 20px; border-radius: 8px; box-shadow: 0 2px 10px rgba(0,0,0,0.1); }
        table { width: 100%; border-collapse: collapse; margin-top: 20px; }
        th, td { border-bottom: 1px solid #eee; padding: 10px; text-align: left; }
        .btn-add { background: #28a745; color: white; padding: 10px; border: none; border-radius: 4px; cursor: pointer; }
    </style>
</head>
<body>
    <!-- On inclut le menu ici -->
    <?php include 'sidebar.php'; ?>
    <div class="main-content">
    <div class="container">
        <h1>Gestion des Catégories</h1>
        <a href="index.php">← Retour au Dashboard</a>

        <form method="POST" style="margin-top: 20px;">
            <input type="text" name="nom_categorie" placeholder="Nom de la catégorie (ex: Tech, Voyage...)" required>
            <button type="submit" class="btn-add">Ajouter</button>
        </form>

        <?php if(isset($erreur)) echo "<p style='color:red'>$erreur</p>"; ?>

        <table>
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Nom</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach($categories as $cat): ?>
                <tr>
                    <td><?php echo $cat['id']; ?></td>
                    <td><?php echo htmlspecialchars($cat['nom']); ?></td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    </div>
</body>
</html>