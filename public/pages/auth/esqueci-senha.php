<?php
require_once __DIR__ . '/../../../includes/bootstrap.php';

$success = false;
$error = null;
$tempCode = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifyCsrf($_POST['csrf_token'] ?? '')) {
        $error = 'Token de segurança inválido. Recarregue a página.';
    } else {
    $email = trim($_POST['email'] ?? '');
    $cpf = preg_replace('/[^0-9]/', '', $_POST['cpf'] ?? '');

    $db = db();
    $stmt = $db->prepare("SELECT id, name FROM users WHERE LOWER(email) = LOWER(?) AND REPLACE(REPLACE(cpf, '.', ''), '-', '') = ?");
    $stmt->execute([$email, $cpf]);
    $user = $stmt->fetch();

    if ($user) {
        $code = str_pad(random_int(0, 99999999), 8, '0', STR_PAD_LEFT);
        $hashed = password_hash($code, PASSWORD_BCRYPT);
        $expires = date('Y-m-d H:i:s', strtotime('+48 hours'));

        $upd = $db->prepare("UPDATE users SET password = ?, temp_password = 1, temp_password_expires_at = ? WHERE id = ?");
        $upd->execute([$hashed, $expires, $user['id']]);

        $stmt2 = $db->prepare("INSERT INTO password_reset_requests (user_id, status) VALUES (?, 'resolved')");
        $stmt2->execute([$user['id']]);

        $tempCode = $code;
        $success = true;
    } else {
        $error = 'Os dados informados não coincidem com nossos registros.';
    }
    }
}

$pageTitle = 'Recuperar Senha';
require_once __DIR__ . '/../../../includes/header.php';
?>

<section class="section section--auth">
    <div class="container container--narrow">
        <div class="auth-card animate">
            <div class="auth-card__header">
                <h1 class="auth-card__title">Recuperar Senha</h1>
                <p class="auth-card__subtitle">Informe seu e-mail e CPF para solicitar uma senha temporária</p>
            </div>

            <?php if ($success && $tempCode): ?>
                <div class="alert alert--success">
                    <strong>Código de acesso temporário gerado com sucesso!</strong><br><br>
                    Use o código abaixo para acessar sua conta:<br>
                    <div style="font-size:2rem;font-weight:700;letter-spacing:6px;text-align:center;padding:16px 0;font-family:monospace;color:var(--forest-deep, #006B54);"><?= e($tempCode) ?></div>
                    <small>Este código expira em 48 horas. Após o login, você precisará criar uma nova senha.</small>
                </div>
                <a href="<?= APP_URL ?>/pages/auth/login.php" class="btn btn--primary btn--block">Ir para o Login</a>
            <?php elseif ($success): ?>
                <div class="alert alert--success">
                    Solicitação enviada com sucesso! Nossa equipe analisará seus dados e gerará uma senha temporária. Por favor, aguarde o contato ou tente o login em breve.
                </div>
                <div class="text-center">
                    <a href="<?= APP_URL ?>/pages/auth/login.php" class="btn btn--outline">Voltar para o Login</a>
                </div>
            <?php else: ?>
                <?php if ($error): ?>
                    <div class="alert alert--danger"><?= e($error) ?></div>
                <?php endif; ?>

                <form action="" method="POST" class="auth-form">
                    <input type="hidden" name="csrf_token" value="<?= csrfToken() ?>">
                    <div class="form-group">
                        <label for="email">E-mail</label>
                        <input type="email" name="email" id="email" class="form-control" required placeholder="seu@email.com">
                    </div>
                    <div class="form-group">
                        <label for="cpf">CPF</label>
                        <input type="text" name="cpf" id="cpf" class="form-control" required placeholder="000.000.000-00">
                    </div>
                    <button type="submit" class="btn btn--primary btn--block">Gerar Código Temporário</button>
                </form>
            <?php endif; ?>
            
            <div class="auth-card__footer">
                Lembrou a senha? <a href="<?= APP_URL ?>/pages/auth/login.php" class="auth-link">Voltar para o Login</a>
            </div>
        </div>
    </div>
</section>

<?php require_once __DIR__ . '/../../../includes/footer.php'; ?>
