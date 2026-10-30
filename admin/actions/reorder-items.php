<?php
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../config/app.php';
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/helpers.php';
requirePermission('courses');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    jsonResponse(['error' => 'Método não permitido'], 405);
}

$type = $_POST['type'] ?? ''; // 'module' or 'lesson'
$ids = $_POST['ids'] ?? '';   // comma-separated ordered IDs

if (!$type || !$ids || !verifyCsrf($_POST['csrf_token'] ?? '')) {
    jsonResponse(['error' => 'Parâmetros inválidos'], 400);
}

$db = db();
$idArray = array_map('intval', explode(',', $ids));
$table = $type === 'module' ? 'modules' : 'lessons';
$orderField = 'sort_order';

$stmt = $db->prepare("UPDATE $table SET $orderField = ? WHERE id = ?");
foreach ($idArray as $index => $id) {
    $stmt->execute([$index + 1, $id]);
}

jsonResponse(['success' => true]);
