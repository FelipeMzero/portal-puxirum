<?php
/**
 * delete-item.php — Ação dedicada de exclusão via banco de dados
 * POST: item_type (module|lesson), item_id, course_id
 */
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../config/app.php';
require_once __DIR__ . '/../../includes/auth.php';

initSession();
requirePermission('courses');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ' . APP_URL . '/admin/dashboard.php');
    exit;
}

if (!verifyCsrf($_POST['csrf_token'] ?? '')) {
    header('Location: ' . APP_URL . '/admin/dashboard.php?error=token');
    exit;
}

$type     = $_POST['item_type']   ?? '';
$itemId   = (int)($_POST['item_id']     ?? 0);
$courseId = (int)($_POST['course_id']   ?? 0);

// URL de retorno — absoluta para garantir redirect
$baseBack = APP_URL . '/admin/pages/course-content.php?id=' . $courseId;

if ($itemId <= 0 || !in_array($type, ['module', 'lesson'])) {
    header('Location: ' . $baseBack . '&error=' . urlencode('Parâmetros inválidos.'));
    exit;
}

try {
    $pdo = db();

    if ($type === 'module') {
        $stmt = $pdo->prepare("DELETE FROM modules WHERE id = ?");
    } else {
        $stmt = $pdo->prepare("DELETE FROM lessons WHERE id = ?");
    }

    $stmt->execute([$itemId]);

    if ($stmt->rowCount() === 0) {
        throw new Exception("Nenhum registro encontrado com ID=$itemId.");
    }

    header('Location: ' . $baseBack . '&deleted=' . $type);
    exit;

} catch (Exception $e) {
    header('Location: ' . $baseBack . '&error=' . urlencode($e->getMessage()));
    exit;
}
