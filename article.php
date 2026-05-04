<?php
session_start();
require_once 'config/database.php';

$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
if (!$id) { die("Erreur : Aucun identifiant d'article fourni."); }

// --- TRAITEMENT DU COMMENTAIRE ---
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['contenu_commentaire']) && isset($_SESSION['user_id'])) {
    $contenu = trim($_POST['contenu_commentaire']);
    if (!empty($contenu)) {
        $sql_insert = "INSERT INTO commentaires (auteur_id, contenu, article_id, statut_approuve) VALUES (?, ?, ?, 1)";
        $pdo->prepare($sql_insert)->execute([$_SESSION['user_id'], $contenu, $id]);
        header("Location: article.php?id=$id#commentaires");
        exit();
    }
}

// --- RECUPERATION DES DONNEES ---
$pdo->prepare("UPDATE articles SET vues = vues + 1 WHERE id = ?")->execute([$id]);

// 1. Récupérer l'article
$sql_article = "SELECT articles.*, categories.nom AS categorie_nom, utilisateurs.nom AS auteur_nom 
                FROM articles 
                LEFT JOIN categories ON articles.categorie_id = categories.id
                LEFT JOIN utilisateurs ON articles.auteur_id = utilisateurs.id
                WHERE articles.id = ? AND articles.statut = 'publie'";
$stmt = $pdo->prepare($sql_article);
$stmt->execute([$id]);
$article = $stmt->fetch();

if (!$article) { die("Erreur : Cet article n'existe pas ou n'est plus disponible."); }

// 2. Récupérer les tags
$sql_tags = "SELECT tags.nom FROM tags JOIN article_tags ON tags.id = article_tags.tag_id WHERE article_tags.article_id = ?";
$stmt_tags = $pdo->prepare($sql_tags);
$stmt_tags->execute([$id]);
$tags_article = $stmt_tags->fetchAll();

// 3. Récupérer les commentaires
$sql_commentaires = "SELECT commentaires.*, utilisateurs.nom AS commentateur_nom 
                     FROM commentaires JOIN utilisateurs ON commentaires.auteur_id = utilisateurs.id 
                     WHERE commentaires.article_id = ? AND commentaires.statut_approuve = 1 
                     ORDER BY commentaires.date_creation DESC";
$stmt_commentaires = $pdo->prepare($sql_commentaires);
$stmt_commentaires->execute([$id]);
$commentaires = $stmt_commentaires->fetchAll();

// 4. (NOUVEAU) Récupérer le nombre total de likes
$stmt_likes = $pdo->prepare("SELECT COUNT(*) FROM likes WHERE article_id = ?");
$stmt_likes->execute([$id]);
$total_likes = $stmt_likes->fetchColumn();

// 5. (NOUVEAU) Vérifier si l'utilisateur actuel a déjà liké
$user_has_liked = false;
if (isset($_SESSION['user_id'])) {
    $stmt_check = $pdo->prepare("SELECT * FROM likes WHERE utilisateur_id = ? AND article_id = ?");
    $stmt_check->execute([$_SESSION['user_id'], $id]);
    if ($stmt_check->fetch()) {
        $user_has_liked = true;
    }
}
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title><?php echo htmlspecialchars($article['titre']); ?></title>
    <style>
        body { font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; background-color: #f8f9fa; color: #333; margin: 0; padding: 0; }
        header { background: #111; color: white; padding: 15px 20px; display: flex; justify-content: space-between; align-items: center; }
        .logo { font-size: 1.5em; font-weight: bold; text-decoration: none; color: white; }
        .nav-links a { color: white; text-decoration: none; margin-left: 15px; }
        .container { max-width: 800px; margin: 30px auto; padding: 30px; background: white; border-radius: 8px; box-shadow: 0 2px 5px rgba(0,0,0,0.05); }
        .meta { padding-bottom: 20px; margin-bottom: 20px; border-bottom: 1px solid #eee; color: #666; font-size: 0.95em; }
        .meta span { background: #f1f1f1; padding: 5px 10px; border-radius: 4px; margin-right: 10px; display: inline-block; margin-bottom: 10px;}
        .tags-list { margin-bottom: 20px; }
        .tag-badge { background-color: #e9ecef; color: #495057; padding: 4px 10px; border-radius: 20px; font-size: 0.85em; margin-right: 5px; display: inline-block; border: 1px solid #ced4da; }
        .contenu { line-height: 1.8; font-size: 1.1em; margin-bottom: 40px; }
        .btn-retour { display: inline-block; margin-bottom: 20px; color: #0056b3; text-decoration: none; }
        
        /* NOUVEAU : Style pour le bouton Like */
        .actions-bar { display: flex; align-items: center; margin-bottom: 30px; padding: 15px; background: #fdfdfd; border: 1px solid #eee; border-radius: 8px; }
        .btn-like { background: white; border: 1px solid #ccc; padding: 8px 15px; border-radius: 20px; cursor: pointer; display: flex; align-items: center; gap: 8px; font-size: 1em; color: #333; transition: all 0.2s; font-weight: bold; }
        .btn-like.liked { background: #ffebee; color: #e53935; border-color: #e53935; }
        .btn-like:hover { background: #f1f1f1; }
        .btn-like.liked:hover { background: #ffcdd2; }
        .info-login { font-size: 0.85em; color: #888; margin-left: 15px; font-style: italic; }

        /* Commentaires */
        .section-commentaires { border-top: 2px solid #eee; padding-top: 30px; }
        .commentaire { background: #f9f9f9; padding: 15px; border-radius: 6px; margin-bottom: 15px; }
        .commentaire-meta { font-size: 0.85em; color: #777; margin-bottom: 10px; font-weight: bold; }
        .form-commentaire textarea { width: 100%; height: 100px; padding: 10px; border: 1px solid #ddd; border-radius: 4px; margin-bottom: 10px; font-family: inherit; box-sizing: border-box; }
        .btn-commenter { background: #28a745; color: white; padding: 10px 20px; border: none; border-radius: 4px; cursor: pointer; }
        .alert-info { background: #e2e3e5; padding: 15px; border-radius: 4px; text-align: center; }
        .alert-info a { color: #0056b3; font-weight: bold; text-decoration: none; }
    </style>
</head>
<body>

    <header>
        <a href="index.php" class="logo">Mon Super Blog</a>
        <div class="nav-links">
            <a href="index.php">Accueil</a>
            <?php if (isset($_SESSION['user_id'])): ?>
                <?php if ($_SESSION['user_role'] === 'admin'): ?>
                    <a href="admin/index.php">Dashboard</a>
                <?php endif; ?>
                <a href="deconnexion.php">Déconnexion</a>
            <?php else: ?>
                <a href="connexion.php">Connexion</a>
            <?php endif; ?>
        </div>
    </header>

    <div class="container">
        <a href="index.php" class="btn-retour">← Retour à l'accueil</a>

        <h1><?php echo htmlspecialchars($article['titre']); ?></h1>
        
        <div class="meta">
            <span>📁 <?php echo htmlspecialchars($article['categorie_nom'] ?? 'Non classé'); ?></span>
            <span>✍️ <?php echo htmlspecialchars($article['auteur_nom']); ?></span>
            <span>📅 <?php echo date('d/m/Y', strtotime($article['date_creation'])); ?></span>
            <span>👁️ <?php echo $article['vues']; ?> vues</span>
        </div>

        <?php if (count($tags_article) > 0): ?>
            <div class="tags-list">
                <?php foreach ($tags_article as $tag): ?>
                    <span class="tag-badge">#<?php echo htmlspecialchars($tag['nom']); ?></span>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>

        <div class="contenu">
            <?php echo nl2br(htmlspecialchars($article['contenu'])); ?>
        </div>

        <!-- NOUVEAU : Barre d'actions avec le bouton LIKE -->
        <div class="actions-bar">
            <button id="like-btn" class="btn-like <?php echo $user_has_liked ? 'liked' : ''; ?>" data-id="<?php echo $article['id']; ?>">
                <span id="like-icon"><?php echo $user_has_liked ? '❤️' : '🤍'; ?></span>
                <span id="like-count"><?php echo $total_likes; ?></span> Likes
            </button>
            <?php if (!isset($_SESSION['user_id'])): ?>
                <span class="info-login">Connectez-vous pour aimer cet article.</span>
            <?php endif; ?>
        </div>

        <!-- ESPACE COMMENTAIRES -->
        <div class="section-commentaires" id="commentaires">
            <h2>Commentaires (<?php echo count($commentaires); ?>)</h2>

            <?php if (isset($_SESSION['user_id'])): ?>
                <form class="form-commentaire" method="POST">
                    <p>Connecté en tant que <strong><?php echo htmlspecialchars($_SESSION['user_nom']); ?></strong></p>
                    <textarea name="contenu_commentaire" placeholder="Écrivez votre commentaire ici..." required></textarea>
                    <button type="submit" class="btn-commenter">Publier le commentaire</button>
                </form>
            <?php else: ?>
                <div class="alert-info">
                    Vous devez être connecté pour laisser un commentaire. <br>
                    <a href="connexion.php">Se connecter</a> ou <a href="inscription.php">S'inscrire</a>.
                </div>
            <?php endif; ?>
            <br>
            <?php if (count($commentaires) > 0): ?>
                <?php foreach ($commentaires as $com): ?>
                    <div class="commentaire">
                        <div class="commentaire-meta">
                            Par <?php echo htmlspecialchars($com['commentateur_nom']); ?> le <?php echo date('d/m/Y à H:i', strtotime($com['date_creation'])); ?>
                        </div>
                        <div class="commentaire-texte">
                            <?php echo nl2br(htmlspecialchars($com['contenu'])); ?>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php else: ?>
                <p style="color: #666; font-style: italic;">Soyez le premier à commenter cet article !</p>
            <?php endif; ?>
        </div>
    </div>

    <!-- NOUVEAU : Script JavaScript pour gérer le clic sans recharger la page -->
    <script>
    document.addEventListener('DOMContentLoaded', function() {
        const likeBtn = document.getElementById('like-btn');
        
        if (likeBtn) {
            likeBtn.addEventListener('click', function() {
                // On vérifie si l'utilisateur est connecté en regardant si le PHP a inséré la variable
                const isLoggedIn = <?php echo isset($_SESSION['user_id']) ? 'true' : 'false'; ?>;
                
                if (!isLoggedIn) {
                    alert("Vous devez être connecté pour liker un article !");
                    return; // On arrête le script ici
                }

                // On récupère l'ID de l'article stocké dans l'attribut data-id
                const articleId = this.getAttribute('data-id');

                // On utilise Fetch pour envoyer la requête à action_like.php
                fetch('action_like.php', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                    },
                    body: JSON.stringify({ article_id: articleId })
                })
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        // On met à jour le compteur de likes
                        document.getElementById('like-count').textContent = data.total_likes;

                        // On change le design du bouton en fonction de l'action
                        if (data.action === 'liked') {
                            likeBtn.classList.add('liked');
                            document.getElementById('like-icon').textContent = '❤️';
                        } else {
                            likeBtn.classList.remove('liked');
                            document.getElementById('like-icon').textContent = '🤍';
                        }
                    } else {
                        alert(data.message);
                    }
                })
                .catch(error => console.error('Erreur:', error));
            });
        }
    });
    </script>
</body>
</html>