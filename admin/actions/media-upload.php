<?php
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../config/app.php';
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/helpers.php';
require_once __DIR__ . '/../../includes/media.php';
requireAuth();

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['error' => 'Método não permitido.']);
    exit;
}

if (!verifyCsrf($_POST['csrf_token'] ?? '')) {
    echo json_encode(['error' => 'Token de segurança inválido.']);
    exit;
}

if (empty($_FILES['file']['tmp_name']) || $_FILES['file']['error'] !== UPLOAD_ERR_OK) {
    echo json_encode(['error' => 'Nenhum arquivo enviado.']);
    exit;
}

$upload = uploadFile($_FILES['file'], 'image');
if ($upload['success']) {
    $stmt = db()->prepare("SELECT original_name, filename FROM media WHERE id = ?");
    $stmt->execute([$upload['id']]);
    $m = $stmt->fetch();
    echo json_encode([
        'id' => (int)$upload['id'],
        'path' => $upload['path'],
        'original_name' => $m['original_name'] ?? '',
        'filename' => $m['filename'] ?? $upload['path'],
    ]);
} else {
    echo json_encode(['error' => $upload['message']]);
}
