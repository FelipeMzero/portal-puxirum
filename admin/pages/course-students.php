<?php
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../config/app.php';
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/helpers.php';
requirePermission('courses');

$id = isset($_GET['id']) ? (int) $_GET['id'] : 0;
if (!$id) {
    header('Location: courses.php');
    exit;
}

$db = db();

// Get course info
$stmt = $db->prepare('SELECT * FROM courses WHERE id = ?');
$stmt->execute([$id]);
$course = $stmt->fetch();

if (!$course) {
    header('Location: courses.php');
    exit;
}

// Actions
if (isset($_GET['remove_enrollment']) && is_numeric($_GET['remove_enrollment'])) {
    if (!verifyCsrf($_GET['csrf_token'] ?? '')) {
        header("Location: course-students.php?id=$id&error=" . urlencode('Token inválido'));
        exit;
    }
    try {
        $stmt = $db->prepare("DELETE FROM enrollments WHERE id = ? AND course_id = ?");
        $stmt->execute([(int)$_GET['remove_enrollment'], $id]);
        header("Location: course-students.php?id=$id&removed=1");
    } catch (Exception $e) {
        header("Location: course-students.php?id=$id&error=" . urlencode("Não foi possível remover o aluno: " . $e->getMessage()));
    }
    exit;
}

if (isset($_GET['unblock']) && is_numeric($_GET['unblock'])) {
    if (!verifyCsrf($_GET['csrf_token'] ?? '')) {
        header("Location: course-students.php?id=$id&error=" . urlencode('Token inválido'));
        exit;
    }
    $stmt = $db->prepare("UPDATE enrollments SET blocked_until = NULL WHERE id = ? AND course_id = ?");
    $stmt->execute([(int)$_GET['unblock'], $id]);
    header("Location: course-students.php?id=$id&unblocked=1");
    exit;
}

if (isset($_POST['block_days'])) {
    if (!verifyCsrf($_POST['csrf_token'] ?? '')) {
        header("Location: course-students.php?id=$id&error=" . urlencode('Token inválido'));
        exit;
    }
    $enrollmentId = (int)$_POST['enrollment_id'];
    $days = (int)$_POST['block_days'];
    $date = date('Y-m-d H:i:s', strtotime("+$days days"));
    $stmt = $db->prepare("UPDATE enrollments SET blocked_until = ? WHERE id = ? AND course_id = ?");
    $stmt->execute([$date, $enrollmentId, $id]);
    header("Location: course-students.php?id=$id&blocked=1");
    exit;
}

if (isset($_POST['edit_student'])) {
    if (!verifyCsrf($_POST['csrf_token'] ?? '')) {
        header("Location: course-students.php?id=$id&error=" . urlencode('Token inválido'));
        exit;
    }
    $enrollmentId = (int)$_POST['enrollment_id'];
    $name = trim($_POST['name']);
    $email = trim($_POST['email']);
    $cpf = trim($_POST['cpf'] ?? '');
    $phone = trim($_POST['phone']);
    $stmt = $db->prepare("UPDATE enrollments SET name = ?, email = ?, cpf = ?, phone = ? WHERE id = ? AND course_id = ?");
    $stmt->execute([$name, $email, $cpf, $phone, $enrollmentId, $id]);
    header("Location: course-students.php?id=$id&updated=1");
    exit;
}

if (isset($_GET['unblock']) && is_numeric($_GET['unblock'])) {
    $stmt = $db->prepare("UPDATE enrollments SET blocked_until = NULL WHERE id = ? AND course_id = ?");
    $stmt->execute([(int)$_GET['unblock'], $id]);
    header("Location: course-students.php?id=$id&unblocked=1");
    exit;
}

// Get enrollments joining with users to get real names if empty in enrollment
$stmt = $db->prepare('
    SELECT e.*, 
           COALESCE(NULLIF(e.name, ""), u.name) as name, 
           COALESCE(NULLIF(e.email, ""), u.email) as email,
           COALESCE(NULLIF(e.cpf, ""), u.cpf) as cpf
    FROM enrollments e 
    LEFT JOIN users u ON u.id = e.user_id 
    WHERE e.course_id = ? 
    ORDER BY e.created_at DESC
');
$stmt->execute([$id]);
$enrollments = $stmt->fetchAll();

$pageTitle = 'Alunos do Curso - ' . $course['title'];
$basePath = '../';
$adminPath = '../';
require_once __DIR__ . '/../../includes/header_admin.php';
?>

<div class="admin-wrapper">
    <?php require_once __DIR__ . '/../includes/sidebar.php'; ?>
    <main class="admin-main">
        <div class="admin-actions">
            <div>
                <a href="courses.php" style="color:var(--primary);text-decoration:none;font-size:0.9rem;display:flex;align-items:center;gap:4px;margin-bottom:8px">
                    <?= icon('arrow-left', 14) ?> Voltar para Cursos
                </a>
                <h1 class="admin-main__title"><?= icon('users', 24) ?> Alunos Matriculados</h1>
                <p style="color:var(--text-muted)"><?= e($course['title']) ?></p>
            </div>
        </div>

        <div id="status-alerts">
            <?php if (isset($_GET['removed'])): ?><div class="alert alert--success">Aluno removido do curso!</div><?php endif; ?>
            <?php if (isset($_GET['blocked'])): ?><div class="alert alert--success">Acesso do aluno bloqueado!</div><?php endif; ?>
            <?php if (isset($_GET['unblocked'])): ?><div class="alert alert--success">Acesso do aluno liberado!</div><?php endif; ?>
            <?php if (isset($_GET['updated'])): ?><div class="alert alert--success">Dados do aluno atualizados!</div><?php endif; ?>
            <?php if (isset($_GET['error'])): ?><div class="alert alert--danger"><?= e($_GET['error']) ?></div><?php endif; ?>
        </div>

        <div class="admin-card">
            <div class="table-responsive"><table class="admin-table">
                <thead>
                    <tr>
                        <th>Nome / Email</th>
                        <th>CPF</th>
                        <th>Telefone</th>
                        <th>Data Matrícula</th>
                        <th>Status / Bloqueio</th>
                        <th>Ações</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($enrollments)): ?>
                    <tr>
                        <td colspan="6" style="text-align:center;padding:40px;color:var(--text-muted)">
                            Nenhum aluno matriculado neste curso ainda.
                        </td>
                    </tr>
                    <?php endif; ?>
                    <?php foreach ($enrollments as $e): ?>
                    <tr>
                        <td>
                            <div style="font-weight:600;color:var(--primary-dark)"><?= e($e['name']) ?></div>
                            <div style="font-size:0.85rem;color:var(--text-muted)"><?= e($e['email']) ?></div>
                        </td>
                        <td><?= e($e['cpf'] ?: '-') ?></td>
                        <td><?= e($e['phone'] ?: '-') ?></td>
                        <td><?= date('d/m/Y', strtotime($e['created_at'])) ?></td>
                        <td>
                            <?php if ($e['blocked_until'] && strtotime($e['blocked_until']) > time()): ?>
                                <span class="badge badge--danger">
                                    <?= icon('lock', 12) ?> Bloqueado até <?= date('d/m/Y', strtotime($e['blocked_until'])) ?>
                                </span>
                            <?php else: ?>
                                <span class="badge badge--success">
                                    <?= icon('check', 12) ?> Ativo
                                </span>
                            <?php endif; ?>
                        </td>
                        <td style="display:flex;gap:6px">
                            <button type="button" onclick="showEditModal(<?= htmlspecialchars(json_encode($e)) ?>)" class="btn btn--outline btn--sm" title="Editar Dados">
                                <?= icon('edit', 14) ?>
                            </button>
                            
                            <?php if ($e['blocked_until'] && strtotime($e['blocked_until']) > time()): ?>
                                <a href="course-students.php?id=<?= $id ?>&unblock=<?= $e['id'] ?>&csrf_token=<?= csrfToken() ?>" class="btn btn--outline btn--sm" title="Desbloquear">
                                    <?= icon('unlock', 14) ?> Liberar
                                </a>
                            <?php else: ?>
                                <button type="button" onclick="showBlockModal(<?= $e['id'] ?>, '<?= e($e['name']) ?>')" class="btn btn--outline btn--sm" title="Bloquear">
                                    <?= icon('lock', 14) ?> Bloquear
                                </button>
                            <?php endif; ?>
                            
                            <a href="course-students.php?id=<?= $id ?>&remove_enrollment=<?= $e['id'] ?>&csrf_token=<?= csrfToken() ?>" class="btn btn--danger btn--sm" onclick="return confirm('Deseja realmente remover este aluno do curso?')" title="Remover">
                                <?= icon('trash', 14) ?>
                            </a>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </main>
</div>

<!-- Modal de Edição -->
<div id="editModal" class="modal" style="display:none; position:fixed; z-index:1000; left:0; top:0; width:100%; height:100%; background:rgba(0,0,0,0.5)">
    <div class="modal-content" style="background:#fff; margin:5% auto; padding:24px; border-radius:12px; max-width:500px; width:92%; position:relative">
        <h3 style="margin-bottom:16px"><?= icon('user-edit', 18) ?> Editar Dados do Aluno</h3>
        
        <form action="course-students.php?id=<?= $id ?>" method="POST">
            <input type="hidden" name="csrf_token" value="<?= csrfToken() ?>">
            <input type="hidden" name="enrollment_id" id="editEnrollmentId">
            <input type="hidden" name="edit_student" value="1">
            
            <div class="form__group" style="margin-bottom:16px">
                <label class="form__label">Nome Completo</label>
                <input type="text" name="name" id="editName" class="form__input" required>
            </div>
            
            <div class="form__group" style="margin-bottom:16px">
                <label class="form__label">E-mail</label>
                <input type="email" name="email" id="editEmail" class="form__input" required>
            </div>
            
            <div class="form__group" style="margin-bottom:16px">
                <label class="form__label">CPF</label>
                <input type="text" name="cpf" id="editCpf" class="form__input">
            </div>
            
            <div class="form__group" style="margin-bottom:24px">
                <label class="form__label">Telefone</label>
                <input type="text" name="phone" id="editPhone" class="form__input">
            </div>
            
            <div style="display:flex; gap:12px; justify-content:flex-end">
                <button type="button" onclick="closeEditModal()" class="btn btn--link">Cancelar</button>
                <button type="submit" class="btn btn--primary">Salvar Alterações</button>
            </div>
        </form>
    </div>
</div>

<!-- Modal de Bloqueio -->
<div id="blockModal" class="modal" style="display:none; position:fixed; z-index:1000; left:0; top:0; width:100%; height:100%; background:rgba(0,0,0,0.5)">
    <div class="modal-content" style="background:#fff; margin:5% auto; padding:24px; border-radius:12px; max-width:500px; width:92%; position:relative">
        <h3 style="margin-bottom:16px"><?= icon('lock', 18) ?> Bloquear Acesso</h3>
        <p style="margin-bottom:20px; font-size:0.95rem">Bloquear o aluno <strong id="studentName"></strong> de ver as aulas por:</p>
        
        <form action="course-students.php?id=<?= $id ?>" method="POST">
            <input type="hidden" name="csrf_token" value="<?= csrfToken() ?>">
            <input type="hidden" name="enrollment_id" id="modalEnrollmentId">
            <div style="display:flex; gap:8px; margin-bottom:24px">
                <select name="block_days" class="form__input" style="flex:1" required>
                    <option value="1">1 dia</option>
                    <option value="3">3 dias</option>
                    <option value="7">7 dias</option>
                    <option value="15">15 dias</option>
                    <option value="30">30 dias</option>
                    <option value="90">90 dias</option>
                    <option value="365">1 ano</option>
                </select>
            </div>
            <div style="display:flex; gap:12px; justify-content:flex-end">
                <button type="button" onclick="closeBlockModal()" class="btn btn--link">Cancelar</button>
                <button type="submit" class="btn btn--danger">Confirmar Bloqueio</button>
            </div>
        </form>
    </div>
</div>

<script>
function showEditModal(data) {
    document.getElementById('editEnrollmentId').value = data.id;
    document.getElementById('editName').value = data.name;
    document.getElementById('editEmail').value = data.email;
    document.getElementById('editCpf').value = data.cpf || '';
    document.getElementById('editPhone').value = data.phone || '';
    document.getElementById('editModal').style.display = 'block';
}

function closeEditModal() {
    document.getElementById('editModal').style.display = 'none';
}

function showBlockModal(id, name) {
    document.getElementById('modalEnrollmentId').value = id;
    document.getElementById('studentName').textContent = name;
    document.getElementById('blockModal').style.display = 'block';
}

function closeBlockModal() {
    document.getElementById('blockModal').style.display = 'none';
}

// Auto-hide alerts
setTimeout(() => {
    const alerts = document.getElementById('status-alerts');
    if (alerts) {
        alerts.style.transition = 'opacity 0.5s ease';
        alerts.style.opacity = '0';
        setTimeout(() => alerts.remove(), 500);
    }
}, 2000);

// Close modal when clicking outside
window.onclick = function(event) {
    const blockModal = document.getElementById('blockModal');
    const editModal = document.getElementById('editModal');
    if (event.target == blockModal) closeBlockModal();
    if (event.target == editModal) closeEditModal();
}
</script>

<?php require_once __DIR__ . '/../../includes/footer_admin.php'; ?>
