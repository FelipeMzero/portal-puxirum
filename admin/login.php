<?php
require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/helpers.php';

if (isLoggedIn()) {
    redirect('dashboard.php');
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifyCsrf($_POST['csrf_token'] ?? '')) {
        $error = 'Token de segurança inválido. Recarregue a página.';
    } else {
    $rateError = loginRateLimitCheck();
    if ($rateError) {
        $error = $rateError;
    } else {
    $email    = $_POST['email'] ?? '';
    $password = $_POST['password'] ?? '';
    $result   = login($email, $password);
    if ($result['success']) {
        loginRateLimitReset();
        redirect('dashboard.php');
    } else {
        $error = $result['message'];
    }
    }
    }
}

$pageTitle = 'Login Admin';
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= e($pageTitle) ?></title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@400;600;700;800&family=DM+Sans:wght@400;500;600;700&family=Open+Sans:wght@400;500;600&family=Fira+Sans:wght@500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="assets/css/admin.css?v=3.2">
    <link rel="icon" type="image/png" href="<?= APP_URL ?>/imagens/logo.png">
</head>
<body class="login-body">
    <div class="login-box">
        <div class="login-box__header">
            <h1 class="login-box__title">Puxirum<span style="color:var(--gold)">TI</span></h1>
            <p class="login-box__subtitle">Acesso Unificado — Gestão, Docentes & Conteúdo</p>
        </div>
        <form method="POST" class="form" autocomplete="off" onsubmit="document.getElementById('hidden-password').value = document.getElementById('password-input').value; document.getElementById('password-input').value = '';">
            <input type="hidden" name="password" id="hidden-password">
            <input type="hidden" name="csrf_token" value="<?= csrfToken() ?>">
            <?php if ($error): ?>
            <div class="alert alert--error"><?= icon('x-circle', 18) ?> <?= e($error) ?></div>
            <?php endif; ?>
            <?php if (isset($_GET['expired'])): ?>
            <div class="alert alert--error"><?= icon('clock', 18) ?> Sessão expirada. Faça login novamente.</div>
            <?php endif; ?>
            <?php if (isset($_GET['disabled'])): ?>
            <div class="alert alert--error"><?= icon('x-circle', 18) ?> Seu acesso foi desativado pelo administrador.</div>
            <?php endif; ?>
            <div class="form__group">
                <label class="form__label">E-mail autorizado</label>
                <input type="email" name="email" class="form__input" required autofocus autocomplete="off" placeholder="seuemail@exemplo.com">
            </div>
            <div class="form__group">
                <label class="form__label">Senha</label>
                <div class="password-wrapper">
                    <input type="password" id="password-input" class="form__input" required autocomplete="new-password">
                    <button type="button" class="password-toggle" onclick="togglePassword('password-input')" aria-label="Mostrar senha">
                        <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"></path><circle cx="12" cy="12" r="3"></circle></svg>
                    </button>
                </div>
            </div>
            <button type="submit" class="btn btn--primary" style="width:100%">Entrar no Painel</button>
            <p style="text-align:center;margin-top:16px;font-size:.85rem;color:var(--admin-text-muted)">
                <a href="<?= APP_URL ?>/admin/esqueci-senha.php" style="color:var(--primary);text-decoration:none">Esqueceu sua senha?</a>
            </p>
        </form>
    </div>
    <script>
    function togglePassword(id) {
        const input = document.getElementById(id);
        const btn = input.parentElement.querySelector('.password-toggle');
        if (input.type === 'password') {
            input.type = 'text';
            btn.innerHTML = '<svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M17.94 17.94A10.07 10.07 0 0 1 12 20c-7 0-11-8-11-8a18.45 18.45 0 0 1 5.06-5.94M9.9 4.24A9.12 9.12 0 0 1 12 4c7 0 11 8 11 8a18.5 18.5 0 0 1-2.16 3.19m-6.72-1.07a3 3 0 1 1-4.24-4.24"></path><line x1="1" y1="1" x2="23" y2="23"></line></svg>';
        } else {
            input.type = 'password';
            btn.innerHTML = '<svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"></path><circle cx="12" cy="12" r="3"></circle></svg>';
        }
    }
    </script>
</body>
</html>
