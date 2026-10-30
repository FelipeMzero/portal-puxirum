<?php
require_once __DIR__ . '/../../includes/bootstrap.php';
require_once __DIR__ . '/../../includes/media.php';

if (!$auth->isUserLoggedIn()) {
    jsonResponse(['success' => false, 'message' => 'Não autorizado.'], 401);
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    jsonResponse(['success' => false, 'message' => 'Método não permitido.'], 405);
}

if (!csrfValid($_POST['csrf_token'] ?? null)) {
    jsonResponse(['success' => false, 'message' => 'Token de segurança inválido.'], 403);
}

if (!isset($_FILES['avatar']) || $_FILES['avatar']['error'] !== UPLOAD_ERR_OK) {
    jsonResponse(['success' => false, 'message' => 'Nenhum arquivo enviado.'], 400);
}

$user = $auth->getUser();
$db = db();

// Upload the file
$upload = uploadFile($_FILES['avatar'], 'image');

if (!$upload['success']) {
    jsonResponse(['success' => false, 'message' => $upload['message']], 400);
}

$mediaId = $upload['id'];

// If user already has an avatar, delete the old media record (optional, but good practice)
if ($user['photo_id']) {
    // We might want to keep the media record if it's shared, but usually avatars are unique
    // deleteMedia($user['photo_id']); 
}

// Update user with new avatar_id
$stmt = $db->prepare("UPDATE users SET photo_id = ? WHERE id = ?");
if ($stmt->execute([$mediaId, $user['id']])) {
    jsonResponse([
        'success' => true, 
        'message' => 'Avatar atualizado com sucesso!',
        'path' => imagem($upload['path'])
    ]);
} else {
    jsonResponse(['success' => false, 'message' => 'Erro ao atualizar o perfil.'], 500);
}
