<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/helpers.php';

ensureUnifiedAdminSchema();

$error = null;
$tempCode = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifyCsrf($_POST['csrf_token'] ?? '')) {
        $error = 'Token de segurança inválido. Recarregue a página.';
    } else {
        $email = trim($_POST['email'] ?? '');
        $cpf = preg_replace('/[^0-9]/', '', $_POST['cpf'] ?? '');

        $stmt = db()->prepare("SELECT id, name, email, cpf, active FROM admin_users WHERE LOWER(email) = LOWER(?) LIMIT 1");
        $stmt->execute([$email]);
        $user = $stmt->fetch();

        if (!$user || (isset($user['active']) && (int)$user['active'] === 0)) {
            $error = 'E-mail não encontrado ou acesso desativado.';
        } elseif (!empty($user['cpf']) && $cpf !== '' && preg_replace('/[^0-9]/', '', $user['cpf']) !== $cpf) {
            $error = 'O CPF informado não confere com o cadastro.';
        } else {
            $code = str_pad((string)random_int(10000000, 99999999), 8, '0', STR_PAD_LEFT);
            $hashed = password_hash($code, PASSWORD_BCRYPT);
            $expires = date('Y-m-d H:i:s', strtotime('+48 hours'));

            $upd = db()->prepare("UPDATE admin_users SET password = ?, temp_password = 1, temp_password_expires_at = ? WHERE id = ?");
            $upd->execute([$hashed, $expires, $user['id']]);

            try {
                db()->prepare("UPDATE teachers SET password = ?, temp_password = 1, temp_password_expires_at = ? WHERE LOWER(email) = LOWER(?)")
                    ->execute([$hashed, $expires, $user['email']]);
                db()->prepare("UPDATE news_editors SET password = ?, temp_password = 1, temp_password_expires_at = ? WHERE LOWER(email) = LOWER(?)")
                    ->execute([$hashed, $expires, $user['email']]);
            } catch (PDOException $e) {}

            $tempCode = $code;
        }
    }
}

$pageTitle = 'Recuperar Senha — Painel Administrativo';
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= e($pageTitle) ?></title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@400;600;700;800&family=DM+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="<?= APP_URL ?>/admin/assets/css/admin.css?v=3.2">
    <link rel="icon" type="image/png" href="<?= APP_URL ?>/imagens/logo.png">
</head>
<body class="login-body">
    <div class="login-box" style="max-width:480px">
        <div class="login-box__header">
            <h1 class="login-box__title">Puxirum<span style="color:var(--gold)">TI</span></h1>
            <p class="login-box__subtitle">Recuperar Senha — Acesso Unificado</p>
        </div>

        <?php if ($tempCode): ?>
            <div class="alert alert--success" style="margin-bottom:16px">
                <strong>Código de acesso temporário gerado com sucesso!</strong><br><br>
                Use o código abaixo para entrar no painel:<br>
                <div style="font-size:2rem;font-weight:700;letter-spacing:6px;text-align:center;padding:16px 0;font-family:monospace;color:var(--forest-deep, #006B54);"><?= e($tempCode) ?></div>
                <small>Este código expira em 48 horas. No próximo acesso, você definirá uma nova senha pessoal.</small>
            </div>
            <a href="login.php" class="btn btn--primary" style="width:100%">Ir para o Login</a>
        <?php else: ?>
            <form method="POST" class="form">
                <input type="hidden" name="csrf_token" value="<?= csrfToken() ?>">
                <?php if ($error): ?>
                <div class="alert alert--error"><?= icon('x-circle', 18) ?> <?= e($error) ?></div>
                <?php endif; ?>
                <p style="font-size:.85rem;color:var(--admin-text-muted);margin-bottom:16px">Informe seu e-mail autorizado pelo administrador para gerar uma senha temporária.</p>
                <div class="form__group">
                    <label class="form__label">E-mail autorizado *</label>
                    <input type="email" name="email" class="form__input" required autofocus placeholder="seuemail@exemplo.com">
                </div>
                <div class="form__group">
                    <label class="form__label">CPF (se já cadastrado)</label>
                    <input type="text" name="cpf" class="form__input" placeholder="000.000.000-00">
                </div>
                <button type="submit" class="btn btn--primary" style="width:100%">Gerar Senha Temporária</button>
            </form>
        <?php endif; ?>
        <p style="text-align:center;margin-top:20px;font-size:.85rem;color:var(--admin-text-muted)">
            <a href="login.php" style="color:var(--primary)">Voltar para o Login</a>
        </p>
    </div>
</body>
</html>
