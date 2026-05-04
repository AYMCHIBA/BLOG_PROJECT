<!-- admin/sidebar.php -->
<style>
    /* Style du menu latéral */
    .sidebar { width: 250px; background: #333; color: white; position: fixed; height: 100vh; top: 0; left: 0; padding-top: 20px; overflow-y: auto; z-index: 1000; }
    .sidebar h2 { text-align: center; margin-bottom: 30px; font-size: 1.2em; margin-top: 0; }
    .sidebar a { display: block; color: white; padding: 15px 20px; text-decoration: none; border-bottom: 1px solid #444; }
    .sidebar a:hover { background: #444; }
    
    /* On décale tout le contenu principal vers la droite pour ne pas qu'il passe sous le menu */
    .main-content { margin-left: 250px; padding: 30px; min-height: 100vh; box-sizing: border-box; }
</style>

<div class="sidebar">
    <h2>Menu Admin</h2>
    <a href="index.php">🏠 Tableau de bord</a>
    <a href="ajouter_article.php">✍️ Nouvel Article</a>
    <a href="categories.php">📁 Catégories</a>
    <a href="tags.php">🏷️ Tags (Mots-clés)</a>
    <a href="commentaires.php">💬 Modération</a>
    <a href="../index.php">🌍 Voir le site public</a>
    <a href="../deconnexion.php" style="color: #ffcdd2;">🚪 Déconnexion</a>
</div>