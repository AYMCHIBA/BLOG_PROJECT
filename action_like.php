<?php
session_start();
require_once 'config/database.php';

// On indique au navigateur qu'on va lui répondre au format JSON (pratique pour JavaScript)
header('Content-Type: application/json');

// 1. Sécurité : Vérifier que l'utilisateur est connecté
if (!isset($_SESSION['user_id'])) {
    echo json_encode(['success' => false, 'message' => 'Vous devez être connecté pour liker.']);
    exit();
}

// 2. Récupérer les données envoyées par JavaScript
// La fonction file_get_contents('php://input') permet de lire les données envoyées par la méthode Fetch en JS
$data = json_decode(file_get_contents('php://input'), true);
$article_id = isset($data['article_id']) ? intval($data['article_id']) : 0;
$user_id = $_SESSION['user_id'];

if ($article_id > 0) {
    // 3. Vérifier si l'utilisateur a DÉJÀ liké cet article
    $stmt = $pdo->prepare("SELECT * FROM likes WHERE utilisateur_id = ? AND article_id = ?");
    $stmt->execute([$user_id, $article_id]);
    $like_existant = $stmt->fetch();

    if ($like_existant) {
        // S'il a déjà liké, ça veut dire qu'il veut ENLEVER son like (Unlike)
        $pdo->prepare("DELETE FROM likes WHERE utilisateur_id = ? AND article_id = ?")->execute([$user_id, $article_id]);
        $action = 'unliked';
    } else {
        // S'il n'a pas encore liké, on AJOUTE le like
        $pdo->prepare("INSERT INTO likes (utilisateur_id, article_id) VALUES (?, ?)")->execute([$user_id, $article_id]);
        $action = 'liked';
    }

    // 4. Compter le nouveau nombre total de likes pour cet article
    $stmt_count = $pdo->prepare("SELECT COUNT(*) FROM likes WHERE article_id = ?");
    $stmt_count->execute([$article_id]);
    $total_likes = $stmt_count->fetchColumn();

    // 5. Renvoyer la réponse au format JSON à notre fichier JavaScript
    echo json_encode([
        'success' => true, 
        'action' => $action, 
        'total_likes' => $total_likes
    ]);

} else {
    echo json_encode(['success' => false, 'message' => 'ID de l\'article invalide.']);
}
?>