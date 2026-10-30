<?php
require_once __DIR__ . '/../../includes/bootstrap.php';

if (!$auth->isUserLoggedIn()) {
    jsonResponse(['error' => 'Não autorizado'], 401);
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    jsonResponse(['error' => 'Requisição inválida'], 400);
}

$userId = $_SESSION['user_id'];
$courseId = (int)($_POST['course_id'] ?? 0);
$rating = (int)($_POST['rating'] ?? 0);

if ($courseId < 1 || $rating < 1 || $rating > 5) {
    jsonResponse(['error' => 'Dados inválidos'], 422);
}

if (!verifyCsrf($_POST['csrf_token'] ?? '')) {
    jsonResponse(['error' => 'Token inválido'], 403);
}

$db = db();

// Verify enrollment
$stmt = $db->prepare("SELECT 1 FROM enrollments WHERE user_id = ? AND course_id = ?");
$stmt->execute([$userId, $courseId]);
if (!$stmt->fetch()) {
    jsonResponse(['error' => 'Você não está matriculado neste curso'], 403);
}

// Upsert rating
$sql = "INSERT INTO course_ratings (course_id, user_id, rating, created_at) VALUES (?, ?, ?, NOW())
        ON DUPLICATE KEY UPDATE rating = VALUES(rating), updated_at = NOW()";
$stmt = $db->prepare($sql);
$stmt->execute([$courseId, $userId, $rating]);

jsonResponse(['success' => true, 'message' => 'Avaliação salva com sucesso!']);
