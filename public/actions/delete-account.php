<?php
require_once __DIR__ . '/../../includes/bootstrap.php';

if (!$auth->isUserLoggedIn()) {
    redirect(APP_URL . '/pages/auth/login.php');
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrfValid($_POST['csrf_token'] ?? null)) {
        $_SESSION['delete_error'] = 'Token de segurança inválido. Recarregue a página.';
        redirect(APP_URL . '/pages/aluno/meus-dados.php');
    }

    $userId = $_SESSION['user_id'];
    $password = $_POST['password'] ?? '';
    $confirm = $_POST['confirm_text'] ?? '';
    $db = db();

    // Confirm intent
    if (strtolower(trim($confirm)) !== 'excluir') {
        $_SESSION['delete_error'] = 'Digite "EXCLUIR" para confirmar.';
        redirect(APP_URL . '/pages/aluno/meus-dados.php');
    }

    // Verify password
    $stmt = $db->prepare("SELECT password FROM users WHERE id = ?");
    $stmt->execute([$userId]);
    $user = $stmt->fetch();

    if (!$user || !password_verify($password, $user['password'])) {
        $_SESSION['delete_error'] = 'Senha incorreta.';
        redirect(APP_URL . '/pages/aluno/meus-dados.php');
    }

    // Soft-delete user
    $db->prepare("UPDATE users SET deleted_at = NOW(), deleted_reason = 'Solicitação do usuário', name = CONCAT(name, ' [EXCLUÍDO em ', NOW(), ']'), email = CONCAT(id, '-excluido@', UNIX_TIMESTAMP(), '.local'), cpf = CONCAT('EXCLUIDO-', id), phone = NULL, password = '', preferences = NULL, photo_id = NULL WHERE id = ?")->execute([$userId]);

    // Clear session
    session_destroy();
    redirect(APP_URL . '/?account_deleted=1');
}

redirect(APP_URL . '/pages/aluno/meus-dados.php');
