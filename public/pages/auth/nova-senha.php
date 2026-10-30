<?php
require_once __DIR__ . '/../../../includes/bootstrap.php';

if (!$auth->isUserLoggedIn()) {
    redirect(APP_URL . '/pages/auth/login.php');
}

$error = null;
$success = false;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifyCsrf($_POST['csrf_token'] ?? '')) {
        $error = 'Token de segurança inválido. Recarregue a página.';
    } else {
        $password = $_POST['password'] ?? '';
        $confirm = $_POST['confirm_password'] ?? '';

        if (strlen($password) < 6) {
            $error = 'A senha deve ter no mínimo 6 caracteres.';
        } elseif ($password !== $confirm) {
            $error = 'As senhas não coincidem.';
        } else {
            $user = $auth->getUser();
            if ($auth->updatePassword($user['id'], $password)) {
                unset($_SESSION['must_change_pwd']);
                $success = true;
            } else {
                $error = 'Erro ao alterar a senha. Tente novamente.';
            }
        }
    }
}

$pageTitle = 'Nova Senha';
require_once __DIR__ . '/../../../includes/header.php';
?>

<section class="section section--auth">
    <div class="container container--narrow">
        <div class="auth-card animate">
            <div class="auth-card__header">
                <h1 class="auth-card__title">Criar Nova Senha</h1>
                <p class="auth-card__subtitle">Defina uma nova senha para sua conta</p>
            </div>

            <?php if ($success): ?>
                <div class="alert alert--success">Senha alterada com sucesso!</div>
                <div class="text-center">
                    <a href="<?= APP_URL ?>/pages/aluno/dashboard.php" class="btn btn--primary">Ir para o Painel</a>
                </div>
            <?php else: ?>
                <?php if ($error): ?>
                    <div class="alert alert--danger"><?= e($error) ?></div>
                <?php endif; ?>

                <form action="" method="POST" class="auth-form">
                    <input type="hidden" name="csrf_token" value="<?= csrfToken() ?>">
                    <div class="form-group">
                        <label for="password">Nova Senha</label>
                        <div class="password-wrapper">
                            <input type="password" name="password" id="password" class="form-control" required minlength="6" placeholder="Mínimo 6 caracteres">
                            <button type="button" class="password-toggle" onclick="togglePassword('password')" tabindex="-1" aria-label="Mostrar senha">👁</button>
                        </div>
                    </div>
                    <div class="form-group">
                        <label for="confirm_password">Confirmar Nova Senha</label>
                        <div class="password-wrapper">
                            <input type="password" name="confirm_password" id="confirm_password" class="form-control" required minlength="6" placeholder="Repita a nova senha">
                            <button type="button" class="password-toggle" onclick="togglePassword('confirm_password')" tabindex="-1" aria-label="Mostrar senha">👁</button>
                        </div>
                    </div>
                    <button type="submit" class="btn btn--primary btn--block">Alterar Senha</button>
                </form>
            <?php endif; ?>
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
