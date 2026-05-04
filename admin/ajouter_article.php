<?php
session_start();
require_once '../config/database.php';

// Protection Admin
if (!isset($_SESSION['user_role']) || $_SESSION['user_role'] !== 'admin') {
    header('Location: login.php');
    exit();
}

$erreur = "";
$succes = "";

// Récupérer les catégories et les tags pour les afficher dans le formulaire
$categories = $pdo->query("SELECT * FROM categories ORDER BY nom ASC")->fetchAll();
$tags_existants = $pdo->query("SELECT * FROM tags ORDER BY nom ASC")->fetchAll();
$nom_image = null; // Par défaut, pas d'image

// Vérification si une image a été envoyée sans erreur
if (isset($_FILES['image']) && $_FILES['image']['error'] === UPLOAD_ERR_OK) {
    
    // 1. On récupère l'extension du fichier (ex: jpg, png)
    $extension = strtolower(pathinfo($_FILES['image']['name'], PATHINFO_EXTENSION));
    $extensions_autorisees = ['jpg', 'jpeg', 'png', 'webp'];
    
    // 2. On vérifie si l'extension est autorisée
    if (in_array($extension, $extensions_autorisees)) {
        
        // 3. On crée un nom de fichier unique pour éviter d'écraser une autre image
        $nom_image = uniqid('article_') . '.' . $extension;
        $chemin_destination = '../assets/uploads/' . $nom_image;
        
        // 4. On déplace le fichier temporaire vers notre dossier final
        move_uploaded_file($_FILES['image']['tmp_name'], $chemin_destination);
    } else {
        $erreur = "Format d'image non autorisé (Seulement JPG, PNG, WEBP).";
    }
}
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $titre = trim($_POST['titre']);
    $contenu = trim($_POST['contenu']);
    $categorie_id = $_POST['categorie_id'];
    $statut = $_POST['statut'];
    $auteur_id = $_SESSION['user_id'];
    
    // On récupère les tags cochés (si aucun n'est coché, on initialise un tableau vide)
    $tags_selectionnes = isset($_POST['tags']) ? $_POST['tags'] : [];

    if (empty($titre) || empty($contenu) || empty($categorie_id)) {
        $erreur = "Veuillez remplir tous les champs obligatoires.";
    } else {
        try {
            // BONNE PRATIQUE : On utilise une "Transaction". 
            // Si une des requêtes échoue (l'article ou les tags), rien ne s'enregistre pour éviter les erreurs.
            $pdo->beginTransaction();

            // 1. Insertion de l'article
            $sql = "INSERT INTO articles (titre, contenu, statut, categorie_id, auteur_id) VALUES (?, ?, ?, ?, ?)";
            $stmt = $pdo->prepare($sql);
            $stmt->execute([$titre, $contenu, $statut, $categorie_id, $auteur_id]);
            
            // 2. On récupère l'ID de l'article qui vient tout juste d'être créé par MySQL
            $article_id = $pdo->lastInsertId();

            // 3. Insertion des tags dans la table de liaison
            if (!empty($tags_selectionnes)) {
                $sql_tags = "INSERT INTO article_tags (article_id, tag_id) VALUES (?, ?)";
                $stmt_tags = $pdo->prepare($sql_tags);
                
                foreach ($tags_selectionnes as $tag_id) {
                    $stmt_tags->execute([$article_id, $tag_id]);
                }
            }

            // On valide la transaction (on sauvegarde tout)
            $pdo->commit();
            $succes = "L'article a été publié avec succès avec ses mots-clés !";

        } catch (Exception $e) {
            // En cas de problème, on annule tout
            $pdo->rollBack();
            $erreur = "Erreur lors de l'ajout : " . $e->getMessage();
        }
    }
}
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>Ajouter un Article</title>
    <style>
        body { font-family: sans-serif; background: #f4f4f4; padding: 20px; }
        .container { max-width: 800px; margin: 0 auto; background: white; padding: 30px; border-radius: 8px; box-shadow: 0 4px 6px rgba(0,0,0,0.1); }
        .form-group { margin-bottom: 20px; }
        label { display: block; margin-bottom: 8px; font-weight: bold; }
        input[type="text"], select, textarea { width: 100%; padding: 10px; border: 1px solid #ddd; border-radius: 4px; box-sizing: border-box; }
        textarea { height: 250px; resize: vertical; }
        
        /* Style pour les tags */
        .tags-container { display: flex; flex-wrap: wrap; gap: 10px; padding: 10px; background: #f9f9f9; border: 1px solid #ddd; border-radius: 4px; }
        .tag-item { display: flex; align-items: center; background: white; padding: 5px 10px; border-radius: 20px; border: 1px solid #ccc; font-size: 0.9em; }
        .tag-item input { margin-right: 5px; cursor: pointer; }
        
        button { background: #0056b3; color: white; padding: 12px 24px; border: none; border-radius: 4px; cursor: pointer; font-size: 16px; width: 100%; }
        button:hover { background: #004494; }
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
        <h1>Ajouter un Nouvel Article</h1>
        <p><a href="index.php" style="color: #0056b3; text-decoration: none;">← Retour au Dashboard</a></p>

        <?php if ($erreur): ?>
            <div class="alert alert-error"><?php echo $erreur; ?></div>
        <?php endif; ?>

        <?php if ($succes): ?>
            <div class="alert alert-success"><?php echo $succes; ?></div>
        <?php endif; ?>

        <form method="POST" enctype="multipart/form-data">
            <div class="form-group">
                <label for="titre">Titre de l'article *</label>
                <input type="text" id="titre" name="titre" required>
            </div>

            <div class="form-group">
                <label for="image">Image de couverture (Optionnel)</label>
                <!-- L'attribut accept limite la sélection aux images -->
                 <input type="file" id="image" name="image" accept="image/png, image/jpeg, image/webp">
            </div>

            <div class="form-group">
                <label for="categorie_id">Catégorie *</label>
                <select id="categorie_id" name="categorie_id" required>
                    <option value="">-- Sélectionnez une catégorie --</option>
                    <?php foreach ($categories as $cat): ?>
                        <option value="<?php echo $cat['id']; ?>">
                            <?php echo htmlspecialchars($cat['nom']); ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="form-group">
                <label>Mots-clés (Tags)</label>
                <?php if (count($tags_existants) > 0): ?>
                    <div class="tags-container">
                        <?php foreach ($tags_existants as $tag): ?>
                            <label class="tag-item">
                                <!-- L'attribut name="tags[]" crée un tableau PHP (Array) avec les IDs cochés -->
                                <input type="checkbox" name="tags[]" value="<?php echo $tag['id']; ?>"> 
                                #<?php echo htmlspecialchars($tag['nom']); ?>
                            </label>
                        <?php endforeach; ?>
                    </div>
                <?php else: ?>
                    <p style="font-size: 0.9em; color: #666;">Aucun tag disponible. Allez dans la gestion des tags pour en créer.</p>
                <?php endif; ?>
            </div>

            <div class="form-group">
                <label for="statut">Statut</label>
                <select id="statut" name="statut">
                    <option value="publie">Publié directement</option>
                    <option value="brouillon">Enregistrer comme brouillon</option>
                </select>
            </div>

            <div class="form-group">
                <label for="contenu">Contenu de l'article *</label>
                <textarea id="contenu" name="contenu" required></textarea>
            </div>

            <button type="submit">Enregistrer l'article</button>
        </form>
    </div>
    </div>
</body>
</html>