<?php
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../config/app.php';
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/helpers.php';
requirePermission('users');

$error = null;
$success = null;

// Handle delete (POST only, with CSRF)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete'])) {
    if (!csrfValid($_POST['csrf_token'] ?? null)) {
        $error = 'Token de segurança inválido. Tente novamente.';
    } else {
        $id = (int)$_POST['delete'];
        try {
            $stmt = db()->prepare("SELECT name, email, cpf FROM users WHERE id = ?");
            $stmt->execute([$id]);
            $user = $stmt->fetch();

            if (!$user) {
                $error = 'Usuário não encontrado.';
            } else {
                $db = db();
                $db->beginTransaction();
                
                // Remove dependents manually to avoid foreign key constraints failing
                $db->prepare("DELETE FROM course_ratings WHERE user_id = ?")->execute([$id]);
                $db->prepare("DELETE FROM certificates WHERE user_id = ?")->execute([$id]);
                $db->prepare("DELETE FROM lesson_completions WHERE user_id = ?")->execute([$id]);
                $db->prepare("DELETE FROM forum_posts WHERE user_id = ?")->execute([$id]);
                $db->prepare("DELETE FROM forum_topics WHERE user_id = ?")->execute([$id]);
                $db->prepare("DELETE FROM password_reset_requests WHERE user_id = ?")->execute([$id]);
                $db->prepare("DELETE FROM activity_logs WHERE user_type = 'aluno' AND user_id = ?")->execute([$id]);
                
                // Remove enrollments matching user_id, email, or cpf
                $cpf = $user['cpf'] ?: 'INVALID_CPF_NULL';
                $db->prepare("DELETE FROM enrollments WHERE user_id = ? OR email = ?")->execute([$id, $user['email']]);
                
                $db->prepare("DELETE FROM users WHERE id = ?")->execute([$id]);
                
                $db->commit();
                
                logActivity('delete_user', 'Usuário removido: ' . $user['name'] . ' (' . $user['email'] . ')');
                // Redirect back with search preserved to avoid form resubmission
                $qs = $search ? '?search=' . urlencode($search) : '';
                header('Location: users.php' . $qs);
                exit;
            }
        } catch (Exception $e) {
            if (isset($db) && $db->inTransaction()) {
                $db->rollBack();
            }
            $error = 'Erro ao excluir usuário: ' . $e->getMessage();
        }
    }
}

// Filters
$search = trim($_GET['search'] ?? '');

$where = '';
$params = [];
if ($search) {
    $where = 'WHERE (name LIKE ? OR email LIKE ? OR cpf LIKE ?)';
    $like = '%' . $search . '%';
    $params = [$like, $like, $like];
}

$stmt = db()->prepare("
    SELECT u.id, u.name, u.email, u.cpf, u.phone, u.temp_password, u.created_at,
           (SELECT COUNT(*) FROM enrollments e WHERE e.user_id = u.id) AS enrollment_count
    FROM users u
    $where
    ORDER BY u.created_at DESC
");
$stmt->execute($params);
$users = $stmt->fetchAll();

$withEnrollmentCount = count(array_filter($users, fn($u) => (int)($u['enrollment_count'] ?? 0) > 0));
$definedPwdCount = count(array_filter($users, fn($u) => empty($u['temp_password'])));

$pageTitle = 'Usuários Cadastrados';
require_once __DIR__ . '/../../includes/header_admin.php';
?>
<div class="admin-wrapper">
    <?php $adminPath = '../'; require_once __DIR__ . '/../includes/sidebar.php'; ?>
    <main class="admin-main">
        <div class="admin-main__header">
            <div>
                <h1 class="admin-main__title"><?= icon('users', 26) ?> Usuários Cadastrados (Alunos)</h1>
                <p class="admin-main__subtitle">Gerencie as contas de estudantes cadastrados no Portal Puxirum e acompanhe suas matrículas.</p>
            </div>
            <div style="display:flex;gap:10px;flex-wrap:wrap">
                <a href="support-requests.php" class="btn btn--outline btn--sm"><?= icon('life-buoy', 15) ?> Pedidos de Senha</a>
                <a href="teachers.php" class="btn btn--outline btn--sm"><?= icon('graduation-cap', 15) ?> Professores</a>
            </div>
        </div>

        <div class="admin-kpi-strip">
            <div class="admin-kpi-card">
                <div class="admin-kpi-card__icon"><?= icon('users', 24) ?></div>
                <div>
                    <div class="admin-kpi-card__val"><?= count($users) ?></div>
                    <div class="admin-kpi-card__label">Contas Registradas</div>
                </div>
            </div>
            <div class="admin-kpi-card">
                <div class="admin-kpi-card__icon admin-kpi-card__icon--gold"><?= icon('graduation-cap', 24) ?></div>
                <div>
                    <div class="admin-kpi-card__val"><?= $withEnrollmentCount ?></div>
                    <div class="admin-kpi-card__label">Alunos com Matrícula</div>
                </div>
            </div>
            <div class="admin-kpi-card">
                <div class="admin-kpi-card__icon admin-kpi-card__icon--blue"><?= icon('check-circle', 24) ?></div>
                <div>
                    <div class="admin-kpi-card__val"><?= $definedPwdCount ?></div>
                    <div class="admin-kpi-card__label">Senhas Ativadas</div>
                </div>
            </div>
        </div>

        <?php if ($error): ?>
            <div class="alert alert--danger animate"><?= icon('alert-triangle', 18) ?> <?= e($error) ?></div>
        <?php endif; ?>
        <?php if ($success): ?>
            <div class="alert alert--success animate"><?= icon('check-circle', 18) ?> <?= $success ?></div>
        <?php endif; ?>

        <div class="admin-card">
            <div class="admin-card__header">
                <h3><?= icon('users', 18) ?> Base de Estudantes (<?= count($users) ?>)</h3>
                <form method="GET" style="display:flex;gap:8px;flex:1;max-width:440px">
                    <input type="text" name="search" class="form__input" placeholder="Buscar por nome, e-mail ou CPF..." value="<?= e($search) ?>" style="padding:8px 14px;font-size:.84rem">
                    <button type="submit" class="btn btn--primary btn--sm"><?= icon('search', 15) ?> Buscar</button>
                    <?php if ($search): ?>
                        <a href="users.php" class="btn btn--ghost btn--sm">Limpar</a>
                    <?php endif; ?>
                </form>
            </div>
            <div class="table-responsive">
                <table class="admin-table">
                    <thead>
                        <tr>
                            <th>Estudante</th>
                            <th>CPF</th>
                            <th>WhatsApp</th>
                            <th>Cursos</th>
                            <th>Senha</th>
                            <th>Cadastro</th>
                            <th>Ações</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($users)): ?>
                        <tr>
                            <td colspan="7" style="text-align:center;padding:48px;color:var(--text-muted)">
                                <?= $search ? 'Nenhum usuário encontrado para esta busca.' : 'Nenhum usuário cadastrado ainda.' ?>
                            </td>
                        </tr>
                        <?php endif; ?>
                        <?php foreach ($users as $u):
                            $parts = preg_split('/\s+/', trim($u['name'] ?: 'AL'));
                            $inits = mb_strtoupper(mb_substr($parts[0], 0, 1) . (isset($parts[1]) ? mb_substr(end($parts), 0, 1) : ''));
                        ?>
                        <tr>
                            <td>
                                <div class="user-cell">
                                    <div class="user-cell__avatar user-cell__avatar--round"><?= e($inits) ?></div>
                                    <div class="user-cell__info">
                                        <div class="user-cell__name"><?= e($u['name']) ?></div>
                                        <div class="user-cell__sub"><?= e($u['email']) ?></div>
                                    </div>
                                </div>
                            </td>
                            <td><code style="font-size:.8rem;background:#f1f5f9;padding:3px 8px;border-radius:6px"><?= e($u['cpf'] ?: '—') ?></code></td>
                            <td><?= e($u['phone'] ?: '—') ?></td>
                            <td>
                                <span class="badge badge--<?= (int)$u['enrollment_count'] > 0 ? 'info' : 'muted' ?>">
                                    <?= (int)$u['enrollment_count'] ?> curso(s)
                                </span>
                            </td>
                            <td>
                                <?php if ($u['temp_password']): ?>
                                    <span class="badge badge--warning">Temporária</span>
                                <?php else: ?>
                                    <span class="badge badge--success">Definida</span>
                                <?php endif; ?>
                            </td>
                            <td style="font-size:.82rem;color:var(--admin-text-muted)"><?= formatDate($u['created_at']) ?></td>
                            <td>
                                <form method="POST" style="display:inline" onsubmit="return confirm('Tem certeza que deseja excluir permanentemente o usuário «<?= e(addslashes($u['name'])) ?>»?\\n\\nIsso removerá todas as matrículas, certificados e progressos deste aluno.')">
                                    <input type="hidden" name="csrf_token" value="<?= csrfToken() ?>">
                                    <input type="hidden" name="delete" value="<?= $u['id'] ?>">
                                    <?php if ($search): ?>
                                        <input type="hidden" name="search" value="<?= e($search) ?>">
                                    <?php endif; ?>
                                    <button type="submit" class="btn btn--danger btn--sm">
                                        <?= icon('trash', 14) ?> Excluir
                                    </button>
                                </form>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </main>
</div>

<script>
// Auto-hide alerts
setTimeout(() => {
    const alerts = document.querySelectorAll('.alert');
    alerts.forEach(a => {
        a.style.transition = 'opacity 0.5s ease';
        a.style.opacity = '0';
        setTimeout(() => a.remove(), 500);
    });
}, 4000);
</script>

<?php require_once __DIR__ . '/../../includes/footer_admin.php'; ?>
