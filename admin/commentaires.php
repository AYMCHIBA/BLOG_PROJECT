<?php
session_start();
require_once '../config/database.php';

// Protection Admin
if (!isset($_SESSION['user_role']) || $_SESSION['user_role'] !== 'admin') {
    header('Location: login.php');
    exit();
}

// Traitement des actions (Approuver ou Supprimer)
if (isset($_GET['action']) && isset($_GET['id'])) {
    $id_com = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
    $action = $_GET['action'];

    if ($id_com) {
        if ($action === 'approuver') {
            $stmt = $pdo->prepare("UPDATE commentaires SET statut_approuve = 1 WHERE id = ?");
            $stmt->execute([$id_com]);
        } elseif ($action === 'supprimer') {
            $stmt = $pdo->prepare("DELETE FROM commentaires WHERE id = ?");
            $stmt->execute([$id_com]);
        }
        // Redirection pour nettoyer l'URL après l'action
        header('Location: commentaires.php');
        exit();
    }
}

// Récupération de tous les commentaires (avec le nom de l'article et de l'auteur)
// On trie par les non-approuvés en premier (statut 0), puis par date
$sql = "SELECT commentaires.*, utilisateurs.nom AS auteur_nom, articles.titre AS article_titre 
        FROM commentaires 
        JOIN utilisateurs ON commentaires.auteur_id = utilisateurs.id 
        JOIN articles ON commentaires.article_id = articles.id 
        ORDER BY commentaires.statut_approuve ASC, commentaires.date_creation DESC";
$commentaires = $pdo->query($sql)->fetchAll();
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>Modération des Commentaires</title>
    <style>
        body { font-family: sans-serif; background: #f4f4f4; padding: 20px; }
        .container { max-width: 1000px; margin: 0 auto; background: white; padding: 30px; border-radius: 8px; box-shadow: 0 2px 10px rgba(0,0,0,0.1); }
        table { width: 100%; border-collapse: collapse; margin-top: 20px; }
        th, td { border-bottom: 1px solid #ddd; padding: 12px; text-align: left; }
        th { background-color: #f8f9fa; }
        .badge { padding: 4px 8px; border-radius: 12px; font-size: 0.85em; font-weight: bold; }
        .badge-attente { background-color: #fff3cd; color: #856404; }
        .badge-approuve { background-color: #d4edda; color: #155724; }
        .btn { padding: 6px 12px; text-decoration: none; border-radius: 4px; font-size: 0.9em; margin-right: 5px; color: white; display: inline-block;}
        .btn-success { background-color: #28a745; }
        .btn-danger { background-color: #dc3545; }
    </style>
</head>
<body>
    <!-- On inclut le menu ici -->
    <?php include 'sidebar.php'; ?>
    <div class="main-content">
    <div class="container">
        <h1>Modération des Commentaires</h1>
        <p><a href="index.php">← Retour au Dashboard</a></p>

        <table>
            <thead>
                <tr>
                    <th>Date</th>
                    <th>Auteur</th>
                    <th>Article</th>
                    <th style="width: 40%;">Contenu</th>
                    <th>Statut</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php if(count($commentaires) > 0): ?>
                    <?php foreach($commentaires as $com): ?>
                    <tr>
                        <td><?php echo date('d/m/Y H:i', strtotime($com['date_creation'])); ?></td>
                        <td><strong><?php echo htmlspecialchars($com['auteur_nom']); ?></strong></td>
                        <td><em><?php echo htmlspecialchars(substr($com['article_titre'], 0, 30)); ?>...</em></td>
                        <td><?php echo htmlspecialchars($com['contenu']); ?></td>
                        <td>
                            <?php if($com['statut_approuve'] == 1): ?>
                                <span class="badge badge-approuve">Publié</span>
                            <?php else: ?>
                                <span class="badge badge-attente">En attente</span>
                            <?php endif; ?>
                        </td>
                        <td>
                            <?php if($com['statut_approuve'] == 0): ?>
                                <a href="?action=approuver&id=<?php echo $com['id']; ?>" class="btn btn-success">Approuver</a>
                            <?php endif; ?>
                            <!-- Attention: La suppression est définitive (demande de confirmation JS) -->
                            <a href="?action=supprimer&id=<?php echo $com['id']; ?>" class="btn btn-danger" onclick="return confirm('Êtes-vous sûr de vouloir supprimer ce commentaire ?');">Supprimer</a>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                <?php else: ?>
                    <tr><td colspan="6" style="text-align:center;">Aucun commentaire pour le moment.</td></tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
    </div>
</body>
</html>