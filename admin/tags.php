<?php
session_start();
require_once '../config/database.php';

// Protection de la page
if (!isset($_SESSION['user_role']) || $_SESSION['user_role'] !== 'admin') {
    header('Location: login.php');
    exit();
}

$erreur = "";

// 1. Traitement de l'ajout d'un tag
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['nom_tag'])) {
    // On met en minuscules et on supprime les espaces inutiles pour éviter les doublons ("PHP " vs "php")
    $nom = strtolower(trim($_POST['nom_tag'])); 
    
    if (!empty($nom)) {
        $stmt = $pdo->prepare("INSERT INTO tags (nom) VALUES (?)");
        try {
            $stmt->execute([$nom]);
        } catch (Exception $e) {
            $erreur = "Ce tag existe déjà.";
        }
    }
}

// 2. Traitement de la suppression d'un tag
if (isset($_GET['action']) && $_GET['action'] === 'supprimer' && isset($_GET['id'])) {
    $id_tag = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
    if ($id_tag) {
        $stmt = $pdo->prepare("DELETE FROM tags WHERE id = ?");
        $stmt->execute([$id_tag]);
        header('Location: tags.php');
        exit();
    }
}

// 3. Récupération des tags existants
$tags = $pdo->query("SELECT * FROM tags ORDER BY nom ASC")->fetchAll();
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>Gestion des Tags</title>
    <style>
        body { font-family: sans-serif; background: #f4f4f4; padding: 20px; }
        .container { max-width: 600px; margin: 0 auto; background: white; padding: 30px; border-radius: 8px; box-shadow: 0 2px 10px rgba(0,0,0,0.1); }
        table { width: 100%; border-collapse: collapse; margin-top: 20px; }
        th, td { border-bottom: 1px solid #ddd; padding: 12px; text-align: left; }
        .btn { padding: 8px 15px; border: none; border-radius: 4px; cursor: pointer; text-decoration: none; color: white; display: inline-block; }
        .btn-add { background: #28a745; margin-left: 10px; }
        .btn-danger { background: #dc3545; font-size: 0.85em; padding: 5px 10px; }
        .form-inline { display: flex; margin-top: 20px; }
        .form-inline input { flex-grow: 1; padding: 10px; border: 1px solid #ddd; border-radius: 4px; }
        .alert-error { color: #721c24; background-color: #f8d7da; padding: 10px; border-radius: 4px; margin-top: 15px; }
    </style>
</head>
<body>
    <!-- On inclut le menu ici -->
    <?php include 'sidebar.php'; ?>
    <div class="container">
        <h1>Gestion des Tags (Mots-clés)</h1>
        <p><a href="index.php">← Retour au Dashboard</a></p>

        <?php if($erreur): ?>
            <div class="alert-error"><?php echo $erreur; ?></div>
        <?php endif; ?>

        <form method="POST" class="form-inline">
            <input type="text" name="nom_tag" placeholder="Nouveau tag (ex: php, javascript, tutoriel...)" required>
            <button type="submit" class="btn btn-add">Ajouter</button>
        </form>

        <table>
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Nom du Tag</th>
                    <th>Action</th>
                </tr>
            </thead>
            <tbody>
                <?php if(count($tags) > 0): ?>
                    <?php foreach($tags as $tag): ?>
                    <tr>
                        <td><?php echo $tag['id']; ?></td>
                        <td>#<?php echo htmlspecialchars($tag['nom']); ?></td>
                        <td>
                            <a href="?action=supprimer&id=<?php echo $tag['id']; ?>" class="btn btn-danger" onclick="return confirm('Supprimer ce tag ?');">Supprimer</a>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                <?php else: ?>
                    <tr><td colspan="3" style="text-align:center;">Aucun tag pour le moment.</td></tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</body>
</html>