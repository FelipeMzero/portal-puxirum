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
    $data = [
        'name' => $_POST['name'] ?? '',
        'email' => $_POST['email'] ?? '',
        'cpf' => $_POST['cpf'] ?? '',
        'phone' => $_POST['phone'] ?? '',
        'password' => $_POST['password'] ?? '',
    ];
    $confirmPassword = $_POST['confirm_password'] ?? '';

    if ($data['password'] !== $confirmPassword) {
        $error = 'As senhas não coincidem.';
    } elseif (!isset($_POST['lgpd_consent'])) {
        $error = 'Você deve aceitar a Política de Privacidade para criar uma conta.';
    } else {
        try {
            $auth->register($data);
            $auth->login($data['email'], $data['password']);
            redirect(APP_URL . '/pages/aluno/dashboard.php');
        } catch (PDOException $e) {
            if ($e->getCode() == 23000) {
                $error = 'E-mail ou CPF já cadastrado.';
            } else {
                $error = 'Ocorreu um erro ao realizar o cadastro. Tente novamente.';
            }
        }
    }
    }
}

$pageTitle = 'Criar Conta';
require_once __DIR__ . '/../../../includes/header.php';
?>

<section class="section section--auth">
    <div class="container container--narrow">
        <div class="auth-card animate">
            <div class="auth-card__header">
                <h1 class="auth-card__title">Crie sua conta</h1>
                <p class="auth-card__subtitle">Comece sua jornada tecnológica hoje mesmo</p>
            </div>

            <?php if ($error): ?>
                <div class="alert alert--danger"><?= e($error) ?></div>
            <?php endif; ?>

            <form action="" method="POST" class="auth-form">
                <input type="hidden" name="csrf_token" value="<?= csrfToken() ?>">
                <div class="form-group">
                    <label for="name">Nome Completo</label>
                    <input type="text" name="name" id="name" class="form-control" required placeholder="Seu nome completo">
                </div>
                <div class="form-grid">
                    <div class="form-group">
                        <label for="email">E-mail</label>
                        <input type="email" name="email" id="email" class="form-control" required placeholder="seu@email.com">
                    </div>
                    <div class="form-group">
                        <label for="cpf">CPF</label>
                        <input type="text" name="cpf" id="cpf" class="form-control" required placeholder="000.000.000-00">
                    </div>
                </div>
                <div class="form-group">
                    <label for="phone">Telefone</label>
                    <input type="text" name="phone" id="phone" class="form-control" placeholder="(00) 00000-0000">
                </div>
                <div class="form-grid">
                    <div class="form-group">
                        <label for="password">Senha</label>
                        <div class="password-wrapper">
                            <input type="password" name="password" id="password" class="form-control" required placeholder="••••••••">
                            <button type="button" class="password-toggle" onclick="togglePassword('password')" tabindex="-1" aria-label="Mostrar senha">👁</button>
                        </div>
                    </div>
                    <div class="form-group">
                        <label for="confirm_password">Confirmar Senha</label>
                        <div class="password-wrapper">
                            <input type="password" name="confirm_password" id="confirm_password" class="form-control" required placeholder="••••••••">
                            <button type="button" class="password-toggle" onclick="togglePassword('confirm_password')" tabindex="-1" aria-label="Mostrar senha">👁</button>
                        </div>
                    </div>
                </div>
                <div class="form-group lgpd-checkbox">
                    <label class="checkbox-label">
                        <input type="checkbox" name="lgpd_consent" value="1" required>
                        <span class="checkbox-label__text">Li e aceito a <a href="<?= APP_URL ?>/pages/privacidade.php" target="_blank" rel="noopener noreferrer">Política de Privacidade (abre em nova janela)</a> e o tratamento dos meus dados pessoais conforme a LGPD.</span>
                    </label>
                </div>
                <button type="submit" class="btn btn--primary btn--block">Criar Conta</button>
            </form>

            <div class="auth-card__footer">
                Já tem uma conta? <a href="<?= APP_URL ?>/pages/auth/login.php" class="auth-link">Entre aqui</a>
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
