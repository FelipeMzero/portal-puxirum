<?php
require_once __DIR__ . '/../../../includes/bootstrap.php';

if (!$auth->isUserLoggedIn()) {
    redirect(APP_URL . '/pages/auth/login.php');
}

$user = $auth->getUser();
$success = null;
$error = $_SESSION['delete_error'] ?? null;
unset($_SESSION['delete_error']);

// Get user avatar path
$db = db();
$avatarPath = null;
if (!empty($user['photo_id'])) {
    $stmtAvatar = $db->prepare("SELECT path FROM media WHERE id = ?");
    $stmtAvatar->execute([$user['photo_id']]);
    $avatarData = $stmtAvatar->fetch();
    if ($avatarData) $avatarPath = $avatarData['path'];
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $db = db();
    
    if (isset($_POST['action']) && $_POST['action'] === 'profile') {
        $name = $_POST['name'] ?? '';
        $email = $_POST['email'] ?? '';
        $phone = $_POST['phone'] ?? '';
        
        $stmt = $db->prepare("UPDATE users SET name = ?, email = ?, phone = ? WHERE id = ?");
        if ($stmt->execute([$name, $email, $phone, $user['id']])) {
            $success = "Perfil atualizado com sucesso!";
            $_SESSION['user_name'] = $name;
            $_SESSION['user_email'] = $email;
            $user = $auth->getUser(); // Refresh
        } else {
            $error = "Erro ao atualizar perfil.";
        }
    }
    
    if (isset($_POST['action']) && $_POST['action'] === 'password') {
        $current = $_POST['current_password'] ?? '';
        $new = $_POST['new_password'] ?? '';
        $confirm = $_POST['confirm_password'] ?? '';
        
        if (password_verify($current, $user['password'])) {
            if ($new === $confirm) {
                if ($auth->updatePassword($user['id'], $new)) {
                    $success = "Senha alterada com sucesso!";
                } else {
                    $error = "Erro ao alterar senha.";
                }
            } else {
                $error = "As senhas não coincidem.";
            }
        } else {
            $error = "Senha atual incorreta.";
        }
    }
}

$pageTitle = 'Meus Dados';
require_once __DIR__ . '/../../../includes/header.php';
?>

<section class="section section--dashboard">
    <div class="container">
        <div class="dashboard-grid">
            <!-- Sidebar -->
            <aside class="dashboard-sidebar">
                <div class="user-profile">
                    <div class="user-profile__avatar-wrapper" onclick="document.getElementById('avatar-input').click()">
                        <div class="user-profile__avatar" id="avatar-preview">
                            <?php if ($avatarPath && imagemExiste($avatarPath)): ?>
                                <img src="<?= imagem($avatarPath) ?>" alt="<?= e($user['name']) ?>" style="width:100%; height:100%; object-fit:cover; border-radius:50%">
                            <?php else: ?>
                                <?= strtoupper(substr($user['name'], 0, 1)) ?>
                            <?php endif; ?>
                        </div>
                        <div class="user-profile__avatar-overlay">
                            <?= icon('edit', 20) ?>
                        </div>
                        <input type="file" id="avatar-input" accept="image/*" style="display:none" onchange="uploadAvatar(this)">
                    </div>
                    <div class="user-profile__info">
                        <h2 class="user-profile__name"><?= e($user['name']) ?></h2>
                        <p class="user-profile__email"><?= e($user['email']) ?></p>
                    </div>
                </div>
                
                <nav class="dashboard-nav">
                    <a href="<?= APP_URL ?>/pages/aluno/dashboard.php" class="dashboard-nav__link">
                        <?= icon('graduation-cap', 20) ?> Meus Cursos
                    </a>
                    <a href="<?= APP_URL ?>/pages/aluno/certificados.php" class="dashboard-nav__link">
                        <?= icon('check-circle', 20) ?> Meus Certificados
                    </a>
                    <a href="<?= APP_URL ?>/pages/aluno/meus-dados.php" class="dashboard-nav__link active">
                        <?= icon('user', 20) ?> Meus Dados
                    </a>
                    <hr>
                    <a href="<?= APP_URL ?>/actions/logout.php" class="dashboard-nav__link text-danger">
                        <?= icon('log-out', 20) ?> Sair
                    </a>
                </nav>
            </aside>

            <!-- Main Content -->
            <div class="dashboard-content">
                <header class="dashboard-content__header">
                    <h1 class="dashboard-content__title">Meus Dados</h1>
                    <p class="dashboard-content__subtitle">Gerencie suas informações pessoais e segurança</p>
                </header>

                <?php if ($success): ?>
                    <div class="alert alert--success"><?= $success ?></div>
                <?php endif; ?>
                <?php if ($error): ?>
                    <div class="alert alert--danger"><?= $error ?></div>
                <?php endif; ?>

                <div style="display:grid; grid-template-columns: 1fr; gap:32px">
                    <!-- Profile Info -->
                    <div class="admin-card">
                        <div class="admin-card__header">
                            <h3>Informações de Perfil</h3>
                        </div>
                        <form action="" method="POST" style="padding:24px">
                            <input type="hidden" name="action" value="profile">
                            <div class="form-group">
                                <label for="name">Nome Completo</label>
                                <input type="text" name="name" id="name" class="form-control" value="<?= e($user['name']) ?>" required>
                            </div>
                            <div class="form-grid">
                                <div class="form-group">
                                    <label for="email">E-mail</label>
                                    <input type="email" name="email" id="email" class="form-control" value="<?= e($user['email']) ?>" required>
                                </div>
                                <div class="form-group">
                                    <label for="phone">Telefone</label>
                                    <input type="text" name="phone" id="phone" class="form-control" value="<?= e($user['phone']) ?>">
                                </div>
                            </div>
                            <div class="form-group">
                                <label>CPF</label>
                                <input type="text" class="form-control" value="<?= e($user['cpf']) ?>" disabled style="background:#f1f5f9; cursor:not-allowed">
                                <small style="color:var(--text-muted)">O CPF não pode ser alterado.</small>
                            </div>
                            <button type="submit" class="btn btn--primary">Salvar Alterações</button>
                        </form>
                    </div>

                    <!-- Change Password -->
                    <div class="admin-card">
                        <div class="admin-card__header">
                            <h3>Alterar Senha</h3>
                        </div>
                        <form action="" method="POST" style="padding:24px">
                            <input type="hidden" name="action" value="password">
                            <div class="form-group">
                                <label for="current_password">Senha Atual</label>
                                <input type="password" name="current_password" id="current_password" class="form-control" required>
                            </div>
                            <div class="form-grid">
                                <div class="form-group">
                                    <label for="new_password">Nova Senha</label>
                                    <input type="password" name="new_password" id="new_password" class="form-control" required>
                                </div>
                                <div class="form-group">
                                    <label for="confirm_password">Confirmar Nova Senha</label>
                                    <input type="password" name="confirm_password" id="confirm_password" class="form-control" required>
                                </div>
                            </div>
                            <button type="submit" class="btn btn--outline">Atualizar Senha</button>
                        </form>
                    </div>

                    <!-- Delete Account -->
                    <div class="delete-account-section">
                        <h3><?= icon('trash', 18) ?> Excluir Conta</h3>
                        <p>Seus dados pessoais serão anonimizados e você perderá acesso a todos os cursos e certificados. Esta ação não pode ser desfeita.</p>
                        <button class="btn btn--danger btn--sm" onclick="document.getElementById('deleteForm').style.display='block'; this.style.display='none'">
                            <?= icon('trash-2', 14) ?> Solicitar Exclusão de Conta
                        </button>
                        <div id="deleteForm" style="display:none; margin-top:16px; background: var(--bg-card); border: 1px solid #fecaca; border-radius: var(--radius); padding: 24px">
                            <form action="<?= APP_URL ?>/actions/delete-account.php" method="POST" onsubmit="return confirm('Tem certeza? Todos os seus dados serão removidos permanentemente.');">
                                <p style="font-size:.9rem; margin-bottom:16px; color: var(--text-muted)">
                                    Para confirmar, digite <strong>EXCLUIR</strong> no campo abaixo e informe sua senha atual.
                                </p>
                                <div class="form-group">
                                    <label for="confirm_text">Digite "EXCLUIR" para confirmar</label>
                                    <input type="text" name="confirm_text" id="confirm_text" class="form-control" required pattern="EXCLUIR" title="Digite EXCLUIR em maiúsculas">
                                </div>
                                <div class="form-group">
                                    <label for="delete_password">Sua senha atual</label>
                                    <input type="password" name="password" id="delete_password" class="form-control" required>
                                </div>
                                <button type="submit" class="btn btn--danger"><?= icon('trash-2', 14) ?> Sim, excluir permanentemente</button>
                                <button type="button" class="btn btn--outline" onclick="document.getElementById('deleteForm').style.display='none'; document.querySelector('.btn--danger.btn--sm').style.display='inline-flex'">Cancelar</button>
                            </form>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

<script>
function uploadAvatar(input) {
    if (!input.files || !input.files[0]) return;

    const formData = new FormData();
    formData.append('avatar', input.files[0]);

    const preview = document.getElementById('avatar-preview');
    const originalContent = preview.innerHTML;
    
    preview.innerHTML = '<div class="spinner"></div>'; // Simple loading state

    fetch('<?= APP_URL ?>/actions/upload_avatar.php', {
        method: 'POST',
        body: formData
    })
    .then(r => r.json())
    .then(data => {
        if (data.success) {
            preview.innerHTML = `<img src="${data.path}" style="width:100%; height:100%; object-fit:cover; border-radius:50%">`;
        } else {
            alert(data.message || 'Erro ao fazer upload.');
            preview.innerHTML = originalContent;
        }
    })
    .catch(err => {
        console.error(err);
        alert('Erro de conexão.');
        preview.innerHTML = originalContent;
    });
}
</script>

<?php require_once __DIR__ . '/../../../includes/footer.php'; ?>
