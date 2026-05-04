<?php
session_start();
require_once '../config/database.php';

// Protection Admin
if (!isset($_SESSION['user_role']) || $_SESSION['user_role'] !== 'admin') {
    header('Location: login.php');
    exit();
}

// 1. Gérer la suppression d'un article
if (isset($_GET['action']) && $_GET['action'] === 'supprimer' && isset($_GET['id'])) {
    $id_suppr = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
    if ($id_suppr) {
        $stmt = $pdo->prepare("DELETE FROM articles WHERE id = ?");
        $stmt->execute([$id_suppr]);
        header('Location: index.php?message=supprime');
        exit();
    }
}

// 2. Récupérer tous les articles avec leurs stats
$sql = "SELECT articles.id, articles.titre, articles.statut, articles.vues, articles.date_creation, 
               categories.nom AS categorie_nom,
               (SELECT COUNT(*) FROM commentaires WHERE article_id = articles.id) AS total_commentaires,
               (SELECT COUNT(*) FROM likes WHERE article_id = articles.id) AS total_likes
        FROM articles 
        LEFT JOIN categories ON articles.categorie_id = categories.id
        ORDER BY articles.date_creation DESC";

$articles = $pdo->query($sql)->fetchAll();
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>Tableau de bord - Admin</title>
    <style>
        body { font-family: sans-serif; background: #f4f4f4; margin: 0; padding: 0; }
        .sidebar { width: 250px; background: #333; color: white; position: fixed; height: 100vh; padding-top: 20px; }
        .sidebar h2 { text-align: center; margin-bottom: 30px; font-size: 1.2em; }
        .sidebar a { display: block; color: white; padding: 15px 20px; text-decoration: none; border-bottom: 1px solid #444; }
        .sidebar a:hover { background: #444; }
        .main-content { margin-left: 250px; padding: 30px; }
        
        .header { display: flex; justify-content: space-between; align-items: center; margin-bottom: 30px; }
        .btn-primary { background: #0056b3; color: white; padding: 10px 20px; text-decoration: none; border-radius: 4px; font-weight: bold; }
        .btn-primary:hover { background: #004494; }
        
        table { width: 100%; border-collapse: collapse; background: white; box-shadow: 0 2px 5px rgba(0,0,0,0.05); border-radius: 8px; overflow: hidden; }
        th, td { padding: 15px; text-align: left; border-bottom: 1px solid #eee; }
        th { background-color: #f8f9fa; font-weight: bold; color: #333; }
        
        .badge { padding: 5px 10px; border-radius: 20px; font-size: 0.85em; font-weight: bold; }
        .badge-publie { background: #d4edda; color: #155724; }
        .badge-brouillon { background: #fff3cd; color: #856404; }
        
        .action-links a { margin-right: 10px; text-decoration: none; font-size: 0.9em; }
        .link-edit { color: #28a745; }
        .link-delete { color: #dc3545; }
        
        .alert { background: #d4edda; color: #155724; padding: 15px; border-radius: 4px; margin-bottom: 20px; }
        .stats-icons { font-size: 0.9em; color: #666; }
    </style>
</head>
<body>
    <?php include 'sidebar.php'; ?>
    <!-- Menu latéral (Sidebar) 
    <div class="sidebar">
        <h2>Menu Admin</h2>
        <a href="index.php">🏠 Tableau de bord</a>
        <a href="ajouter_article.php">✍️ Nouvel Article</a>
        <a href="categories.php">📁 Catégories</a>
        <a href="tags.php">🏷️ Tags (Mots-clés)</a>
        <a href="commentaires.php">💬 Modération</a>
        <a href="../index.php">🌍 Voir le site public</a>
        <a href="../deconnexion.php" style="color: #ffcdd2;">🚪 Déconnexion</a>
    </div>-->

    <!-- Contenu principal -->
    <div class="main-content">
        <div class="header">
            <h1>Gestion des Articles</h1>
            <a href="ajouter_article.php" class="btn-primary">+ Créer un article</a>
        </div>

        <?php if(isset($_GET['message']) && $_GET['message'] === 'supprime'): ?>
            <div class="alert">L'article a été supprimé avec succès.</div>
        <?php endif; ?>

        <table>
            <thead>
                <tr>
                    <th>Titre</th>
                    <th>Catégorie</th>
                    <th>Statut</th>
                    <th>Statistiques</th>
                    <th>Date</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php if(count($articles) > 0): ?>
                    <?php foreach($articles as $art): ?>
                    <tr>
                        <td><strong><?php echo htmlspecialchars($art['titre']); ?></strong></td>
                        <td><?php echo htmlspecialchars($art['categorie_nom'] ?? 'Aucune'); ?></td>
                        <td>
                            <?php if($art['statut'] === 'publie'): ?>
                                <span class="badge badge-publie">Publié</span>
                            <?php else: ?>
                                <span class="badge badge-brouillon">Brouillon</span>
                            <?php endif; ?>
                        </td>
                        <td class="stats-icons">
                            👁️ <?php echo $art['vues']; ?> &nbsp;
                            💬 <?php echo $art['total_commentaires']; ?> &nbsp;
                            ❤️ <?php echo $art['total_likes']; ?>
                        </td>
                        <td><?php echo date('d/m/Y', strtotime($art['date_creation'])); ?></td>
                        <td class="action-links">
                            <!-- Le lien modifier pointera vers la page qu'on créera ensuite -->
                            <a href="modifier_article.php?id=<?php echo $art['id']; ?>" class="link-edit">Modifier</a>
                            <a href="?action=supprimer&id=<?php echo $art['id']; ?>" class="link-delete" onclick="return confirm('Attention, cela supprimera aussi les commentaires liés. Continuer ?');">Supprimer</a>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                <?php else: ?>
                    <tr><td colspan="6" style="text-align:center;">Aucun article trouvé.</td></tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>

</body>
</html>