<?php
require_once __DIR__ . '/../../../includes/bootstrap.php';

if ($auth->isUserLoggedIn()) {
    redirect(APP_URL . '/pages/aluno/dashboard.php');
}

$error = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifyCsrf($_POST['csrf_token'] ?? '')) {
        $error = 'Token de segurança inválido. Recarregue a página.';
    } else {
    $rateError = loginRateLimitCheck();
    if ($rateError) {
        $error = $rateError;
    } else {
    $email = $_POST['email'] ?? '';
    $password = $_POST['password'] ?? '';

    if ($auth->login($email, $password)) {
        loginRateLimitReset();
        if ($_SESSION['must_change_pwd']) {
            redirect(APP_URL . '/pages/auth/nova-senha.php');
        }
        $redirect = $_POST['redirect'] ?? '';
        if ($redirect && preg_match('#^/[^/]#', $redirect)) {
            redirect(APP_URL . $redirect);
        }
        redirect(APP_URL . '/pages/aluno/dashboard.php');
    } else {
        $error = 'E-mail ou senha incorretos.';
    }
    }
    }
}

$pageTitle = 'Entrar';
require_once __DIR__ . '/../../../includes/header.php';
?>

<section class="section section--auth">
    <div class="container container--narrow">
        <div class="auth-card animate">
            <div class="auth-card__header">
                <h1 class="auth-card__title">Bem-vindo de volta</h1>
                <p class="auth-card__subtitle">Acesse sua conta para continuar aprendendo</p>
            </div>

            <?php if ($error): ?>
                <div class="alert alert--danger"><?= e($error) ?></div>
            <?php endif; ?>

            <form action="" method="POST" class="auth-form">
                <input type="hidden" name="csrf_token" value="<?= csrfToken() ?>">
                <?php if ($redirect = $_GET['redirect'] ?? ''): ?>
                    <input type="hidden" name="redirect" value="<?= e($redirect) ?>">
                <?php endif; ?>
                <div class="form-group">
                    <label for="email">E-mail</label>
                    <input type="email" name="email" id="email" class="form-control" required placeholder="seu@email.com">
                </div>
                <div class="form-group">
                    <div style="display:flex;justify-content:space-between;align-items:center">
                        <label for="password">Senha</label>
                        <a href="<?= APP_URL ?>/pages/auth/esqueci-senha.php" class="auth-link">Esqueci minha senha</a>
                    </div>
                    <div class="password-wrapper">
                        <input type="password" name="password" id="password" class="form-control" required placeholder="••••••••">
                        <button type="button" class="password-toggle" onclick="togglePassword('password')" tabindex="-1" aria-label="Mostrar senha">👁</button>
                    </div>
                </div>
                <button type="submit" class="btn btn--primary btn--block">Entrar</button>
            </form>

            <div class="auth-card__footer">
                Não tem uma conta? <a href="<?= APP_URL ?>/pages/auth/cadastro.php" class="auth-link">Cadastre-se</a>
            </div>
        </div>
    </div>
</section>

<script>
function togglePassword(id) {
    const input = document.getElementById(id);
    const btn = input.parentElement.querySelector('.password-toggle');
    if (input.type === 'password') {
        input.type = 'text';
        btn.textContent = '🙈';
    } else {
        input.type = 'password';
        btn.textContent = '👁';
    }
}
</script>

<?php require_once __DIR__ . '/../../../includes/footer.php'; ?>
