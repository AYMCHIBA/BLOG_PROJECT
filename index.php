<?php
session_start();
require_once 'config/database.php';

// On récupère uniquement les articles publiés
$sql = "SELECT articles.id, articles.titre, articles.contenu, articles.date_creation, 
               categories.nom AS categorie_nom, 
               utilisateurs.nom AS auteur_nom 
        FROM articles 
        LEFT JOIN categories ON articles.categorie_id = categories.id
        LEFT JOIN utilisateurs ON articles.auteur_id = utilisateurs.id
        WHERE articles.statut = 'publie'
        ORDER BY articles.date_creation DESC";

$stmt = $pdo->query($sql);
$articles = $stmt->fetchAll();
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>Mon Super Blog</title>
    <style>
        body { font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; background-color: #f8f9fa; color: #333; margin: 0; padding: 0; }
        
        /* Styles de la nouvelle barre de navigation */
        header { background: #111; color: white; padding: 15px 20px; display: flex; justify-content: space-between; align-items: center; }
        .logo { font-size: 1.5em; font-weight: bold; text-decoration: none; color: white; }
        .nav-links a { color: white; text-decoration: none; margin-left: 15px; padding: 8px 12px; border-radius: 4px; transition: background 0.3s; }
        .nav-links a:hover { background: #333; }
        .btn-primary { background: #0056b3 !important; }
        .btn-primary:hover { background: #004494 !important; }
        .btn-danger { background: #dc3545 !important; }
        .btn-danger:hover { background: #c82333 !important; }
        .user-greeting { margin-right: 15px; font-style: italic; color: #ccc; }

        .container { max-width: 900px; margin: 30px auto; padding: 0 20px; }
        .article-card { background: white; padding: 20px; margin-bottom: 25px; border-radius: 8px; box-shadow: 0 2px 5px rgba(0,0,0,0.05); }
        .article-card h2 { margin-top: 0; color: #222; }
        .meta { font-size: 0.9em; color: #666; margin-bottom: 15px; }
        .meta span { background: #eee; padding: 3px 8px; border-radius: 12px; margin-right: 10px; }
        .btn-lire { display: inline-block; margin-top: 15px; padding: 8px 15px; background: #0056b3; color: white; text-decoration: none; border-radius: 4px; }
        .btn-lire:hover { background: #004494; }
    </style>
</head>
<body>

    <header>
        <a href="index.php" class="logo">Mon Super Blog</a>
        
        <div class="nav-links">
            <?php if (isset($_SESSION['user_id'])): ?>
                <!-- Si quelqu'un est connecté -->
                <span class="user-greeting">Bonjour, <?php echo htmlspecialchars($_SESSION['user_nom']); ?></span>
                
                <?php if ($_SESSION['user_role'] === 'admin'): ?>
                    <!-- S'il est admin -->
                    <a href="admin/index.php">Dashboard Admin</a>
                <?php endif; ?>
                
                <!-- Bouton de déconnexion pour tout le monde (admin ou user) -->
                <a href="deconnexion.php" class="btn-danger">Déconnexion</a>
                
            <?php else: ?>
                <!-- Si personne n'est connecté (Visiteur) -->
                <a href="connexion.php">Se connecter</a>
                <a href="inscription.php" class="btn-primary">S'inscrire</a>
            <?php endif; ?>
        </div>
    </header>

    <div class="container">
        <?php if (count($articles) > 0): ?>
            <?php foreach ($articles as $article): ?>
                <div class="article-card">
                    <h2><?php echo htmlspecialchars($article['titre']); ?></h2>
                    
                    <div class="meta">
                        <span>Catégorie : <?php echo htmlspecialchars($article['categorie_nom'] ?? 'Non classé'); ?></span>
                        <span>Par : <?php echo htmlspecialchars($article['auteur_nom']); ?></span>
                        <span>Le : <?php echo date('d/m/Y', strtotime($article['date_creation'])); ?></span>
                    </div>

                    <p>
                        <?php 
                        $extrait = substr(strip_tags($article['contenu']), 0, 150);
                        echo htmlspecialchars($extrait) . '...'; 
                        ?>
                    </p>

                    <a href="article.php?id=<?php echo $article['id']; ?>" class="btn-lire">Lire la suite</a>
                </div>
            <?php endforeach; ?>
        <?php else: ?>
            <p>Aucun article n'a été publié pour le moment.</p>
        <?php endif; ?>
    </div>

</body>
</html>