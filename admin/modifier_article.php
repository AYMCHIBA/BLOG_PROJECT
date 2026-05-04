<?php
session_start();
require_once '../config/database.php';

// Protection Admin
if (!isset($_SESSION['user_role']) || $_SESSION['user_role'] !== 'admin') {
    header('Location: login.php');
    exit();
}

$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
if (!$id) { die("Erreur : Aucun identifiant d'article fourni."); }

$erreur = "";
$succes = "";

// --- 1. TRAITEMENT DE LA MISE À JOUR ---
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $titre = trim($_POST['titre']);
    $contenu = trim($_POST['contenu']);
    $categorie_id = $_POST['categorie_id'];
    $statut = $_POST['statut'];
    $tags_selectionnes = isset($_POST['tags']) ? $_POST['tags'] : [];

    if (empty($titre) || empty($contenu) || empty($categorie_id)) {
        $erreur = "Veuillez remplir tous les champs obligatoires.";
    } else {
        try {
            $pdo->beginTransaction();

            // Mise à jour de l'article
            $sql_update = "UPDATE articles SET titre = ?, contenu = ?, statut = ?, categorie_id = ? WHERE id = ?";
            $pdo->prepare($sql_update)->execute([$titre, $contenu, $statut, $categorie_id, $id]);

            // Gestion des tags : On supprime les anciennes liaisons...
            $pdo->prepare("DELETE FROM article_tags WHERE article_id = ?")->execute([$id]);
            
            // ... et on insère les nouvelles
            if (!empty($tags_selectionnes)) {
                $stmt_tags = $pdo->prepare("INSERT INTO article_tags (article_id, tag_id) VALUES (?, ?)");
                foreach ($tags_selectionnes as $tag_id) {
                    $stmt_tags->execute([$id, $tag_id]);
                }
            }

            $pdo->commit();
            $succes = "L'article a été mis à jour avec succès !";
        } catch (Exception $e) {
            $pdo->rollBack();
            $erreur = "Erreur lors de la modification : " . $e->getMessage();
        }
    }
}

// --- 2. RÉCUPÉRATION DES DONNÉES POUR PRÉ-REMPLIR LE FORMULAIRE ---
$stmt = $pdo->prepare("SELECT * FROM articles WHERE id = ?");
$stmt->execute([$id]);
$article = $stmt->fetch();

if (!$article) { die("Erreur : Article introuvable."); }

$categories = $pdo->query("SELECT * FROM categories ORDER BY nom ASC")->fetchAll();
$tags_existants = $pdo->query("SELECT * FROM tags ORDER BY nom ASC")->fetchAll();

// On récupère uniquement les IDs des tags actuellement liés à cet article
// PDO::FETCH_COLUMN permet d'obtenir un tableau simple (ex: [1, 4, 5]) très pratique pour in_array()
$stmt_current_tags = $pdo->prepare("SELECT tag_id FROM article_tags WHERE article_id = ?");
$stmt_current_tags->execute([$id]);
$tags_actuels = $stmt_current_tags->fetchAll(PDO::FETCH_COLUMN);
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>Modifier un Article</title>
    <style>
        body { font-family: sans-serif; background: #f4f4f4; padding: 20px; }
        .container { max-width: 800px; margin: 0 auto; background: white; padding: 30px; border-radius: 8px; box-shadow: 0 4px 6px rgba(0,0,0,0.1); }
        .form-group { margin-bottom: 20px; }
        label { display: block; margin-bottom: 8px; font-weight: bold; }
        input[type="text"], select, textarea { width: 100%; padding: 10px; border: 1px solid #ddd; border-radius: 4px; box-sizing: border-box; }
        textarea { height: 250px; resize: vertical; }
        .tags-container { display: flex; flex-wrap: wrap; gap: 10px; padding: 10px; background: #f9f9f9; border: 1px solid #ddd; border-radius: 4px; }
        .tag-item { display: flex; align-items: center; background: white; padding: 5px 10px; border-radius: 20px; border: 1px solid #ccc; font-size: 0.9em; }
        .tag-item input { margin-right: 5px; cursor: pointer; }
        button { background: #ffc107; color: #212529; font-weight: bold; padding: 12px 24px; border: none; border-radius: 4px; cursor: pointer; font-size: 16px; width: 100%; }
        button:hover { background: #e0a800; }
        .alert { padding: 15px; border-radius: 4px; margin-bottom: 20px; }
        .alert-success { background-color: #d4edda; color: #155724; border: 1px solid #c3e6cb; }
        .alert-error { background-color: #f8d7da; color: #721c24; border: 1px solid #f5c6cb; }
    </style>
</head>
<body>
    <!-- On inclut le menu ici -->
    <?php include 'sidebar.php'; ?>
    <div class="main-content">
    <div class="container">
        <h1>Modifier l'Article</h1>
        <p><a href="index.php" style="color: #0056b3; text-decoration: none;">← Retour au Dashboard</a></p>

        <?php if ($erreur): ?>
            <div class="alert alert-error"><?php echo $erreur; ?></div>
        <?php endif; ?>

        <?php if ($succes): ?>
            <div class="alert alert-success"><?php echo $succes; ?></div>
        <?php endif; ?>

        <form method="POST" >
            <div class="form-group">
                <label for="titre">Titre de l'article *</label>
                <!-- On pré-remplit avec la valeur existante -->
                <input type="text" id="titre" name="titre" value="<?php echo htmlspecialchars($article['titre']); ?>" required>
            </div>

            <div class="form-group">
                <label for="categorie_id">Catégorie *</label>
                <select id="categorie_id" name="categorie_id" required>
                    <option value="">-- Sélectionnez une catégorie --</option>
                    <?php foreach ($categories as $cat): ?>
                        <option value="<?php echo $cat['id']; ?>" <?php echo ($cat['id'] == $article['categorie_id']) ? 'selected' : ''; ?>>
                            <?php echo htmlspecialchars($cat['nom']); ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="form-group">
                <label>Mots-clés (Tags)</label>
                <div class="tags-container">
                    <?php foreach ($tags_existants as $tag): ?>
                        <label class="tag-item">
                            <!-- in_array vérifie si l'ID du tag est présent dans les tags actuels de l'article pour cocher la case -->
                            <input type="checkbox" name="tags[]" value="<?php echo $tag['id']; ?>" <?php echo in_array($tag['id'], $tags_actuels) ? 'checked' : ''; ?>> 
                            #<?php echo htmlspecialchars($tag['nom']); ?>
                        </label>
                    <?php endforeach; ?>
                </div>
            </div>

            <div class="form-group">
                <label for="statut">Statut</label>
                <select id="statut" name="statut">
                    <option value="publie" <?php echo ($article['statut'] == 'publie') ? 'selected' : ''; ?>>Publié</option>
                    <option value="brouillon" <?php echo ($article['statut'] == 'brouillon') ? 'selected' : ''; ?>>Brouillon</option>
                </select>
            </div>

            <div class="form-group">
                <label for="contenu">Contenu de l'article *</label>
                <textarea id="contenu" name="contenu" required><?php echo htmlspecialchars($article['contenu']); ?></textarea>
            </div>

            <button type="submit">Mettre à jour l'article</button>
        </form>
    </div>
    </div>
</body>
</html>