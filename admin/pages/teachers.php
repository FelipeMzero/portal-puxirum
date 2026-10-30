<?php
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../config/app.php';
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/helpers.php';
requirePermission('users');
ensureUnifiedAdminSchema();

// ─── Auto-migration: course_teachers table ───
try {
    db()->query("SELECT 1 FROM course_teachers LIMIT 1");
} catch (PDOException $e) {
    db()->exec("CREATE TABLE IF NOT EXISTS course_teachers (
        id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
        course_id INT UNSIGNED NOT NULL,
        teacher_id INT UNSIGNED NOT NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        UNIQUE KEY uq_course_teacher (course_id, teacher_id),
        KEY idx_ct_course (course_id),
        KEY idx_ct_teacher (teacher_id),
        CONSTRAINT fk_ct_course FOREIGN KEY (course_id) REFERENCES courses(id) ON DELETE CASCADE,
        CONSTRAINT fk_ct_teacher FOREIGN KEY (teacher_id) REFERENCES teachers(id) ON DELETE CASCADE
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
    // Migrate existing teacher_id from courses table
    db()->exec("INSERT IGNORE INTO course_teachers (course_id, teacher_id) SELECT id, teacher_id FROM courses WHERE teacher_id IS NOT NULL");
}

$error = null;
$success = null;
$createdEmail = null;
$createdTempCode = null;
$createdAction = null;

if (isset($_GET['delete']) && is_numeric($_GET['delete'])) {
    if (!verifyCsrf($_GET['csrf_token'] ?? '')) { $error = 'Token inválido.'; }
    else {
        $id = (int)$_GET['delete'];
        db()->prepare("UPDATE teachers SET active = 0 WHERE id = ?")->execute([$id]);
        $success = 'Acesso do professor desativado.';
    }
}

if (isset($_GET['reactivate']) && is_numeric($_GET['reactivate'])) {
    if (!verifyCsrf($_GET['csrf_token'] ?? '')) { $error = 'Token inválido.'; }
    else {
        db()->prepare("UPDATE teachers SET active = 1 WHERE id = ?")->execute([(int)$_GET['reactivate']]);
        $success = 'Acesso do professor reativado.';
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    if (!verifyCsrf($_POST['csrf_token'] ?? '')) {
        $error = 'Token inválido. Recarregue a página.';
    } else {
        try {
            if ($_POST['action'] === 'create') {
                $email = trim($_POST['email'] ?? '');
                if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
                    $error = 'E-mail inválido.';
                } else {
                    $stmt = db()->prepare("SELECT id FROM teachers WHERE email = ?");
                    $stmt->execute([$email]);
                    if ($stmt->fetch()) {
                        $stmt = db()->prepare("UPDATE teachers SET active = 1 WHERE email = ?");
                        $stmt->execute([$email]);
                        $success = "Professor já existia. Acesso reativado.";
                    } else {
                        $tempCode = str_pad(random_int(0, 99999999), 8, '0', STR_PAD_LEFT);
                        $hash = password_hash($tempCode, PASSWORD_BCRYPT);
                        $expires = date('Y-m-d H:i:s', strtotime('+48 hours'));

                        $stmt = db()->prepare("INSERT INTO teachers (email, password, temp_password, temp_password_expires_at) VALUES (?, ?, 1, ?)");
                        $stmt->execute([$email, $hash, $expires]);

                        // Sync to admin_users with teacher default functions
                        $defaultPerms = json_encode(['courses', 'forum', 'materials', 'certificates', 'documents']);
                        $chkAdmin = db()->prepare("SELECT id, permissions FROM admin_users WHERE LOWER(email) = LOWER(?)");
                        $chkAdmin->execute([$email]);
                        $adminObj = $chkAdmin->fetch();
                        if (!$adminObj) {
                            $parts = explode('@', $email);
                            $defName = 'Professor (' . ucfirst($parts[0]) . ')';
                            $ins = db()->prepare("INSERT INTO admin_users (name, email, password, temp_password, temp_password_expires_at, role, permissions, active) VALUES (?, ?, ?, 1, ?, 'editor', ?, 1)");
                            $ins->execute([$defName, $email, $hash, $expires, $defaultPerms]);
                            $createdAdminIdVal = (int)db()->lastInsertId();
                        } else {
                            $existingPerms = parsePermissionsList($adminObj['permissions'] ?? '');
                            $mergedPerms = array_values(array_unique(array_merge($existingPerms, ['courses', 'forum', 'materials', 'certificates', 'documents'])));
                            db()->prepare("UPDATE admin_users SET permissions = ?, active = 1 WHERE id = ?")
                               ->execute([json_encode($mergedPerms), $adminObj['id']]);
                            $createdAdminIdVal = (int)$adminObj['id'];
                        }

                        $createdEmail = $email;
                        $createdTempCode = $tempCode;
                        $createdAction = 'create';
                    }
                }
            } elseif ($_POST['action'] === 'reset_password') {
                $tid = (int)$_POST['teacher_id'];
                $stmt = db()->prepare("SELECT email FROM teachers WHERE id = ?");
                $stmt->execute([$tid]);
                $teacher = $stmt->fetch();
                $tempCode = str_pad(random_int(0, 99999999), 8, '0', STR_PAD_LEFT);
                $hash = password_hash($tempCode, PASSWORD_BCRYPT);
                $expires = date('Y-m-d H:i:s', strtotime('+48 hours'));
                $stmt = db()->prepare("UPDATE teachers SET password = ?, temp_password = 1, temp_password_expires_at = ? WHERE id = ?");
                $stmt->execute([$hash, $expires, $tid]);
                if ($teacher && !empty($teacher['email'])) {
                    db()->prepare("UPDATE admin_users SET password = ?, temp_password = 1, temp_password_expires_at = ? WHERE LOWER(email) = LOWER(?)")
                       ->execute([$hash, $expires, $teacher['email']]);
                }
                $createdEmail = $teacher ? $teacher['email'] : '';
                $createdTempCode = $tempCode;
                $createdAction = 'reset';
            } elseif ($_POST['action'] === 'edit_teacher') {
                $tid = (int)$_POST['teacher_id'];
                $name = trim($_POST['name'] ?? '');
                $cpf = preg_replace('/[^0-9]/', '', $_POST['cpf'] ?? '');
                $phone = trim($_POST['phone'] ?? '');
                $stmt = db()->prepare("UPDATE teachers SET name=?, cpf=?, phone=? WHERE id=?");
                $stmt->execute([$name ?: null, $cpf ?: null, $phone ?: null, $tid]);
                $success = 'Dados do professor atualizados.';
            } elseif ($_POST['action'] === 'remove_course_teacher') {
                $cid = (int)$_POST['course_id'];
                $tid = (int)$_POST['teacher_id'];
                db()->prepare("DELETE FROM course_teachers WHERE course_id = ? AND teacher_id = ?")->execute([$cid, $tid]);
                $success = 'Professor removido do curso.';
            } elseif ($_POST['action'] === 'link_course') {
                $cid = (int)$_POST['course_id'];
                $tid = (int)$_POST['teacher_id'];
                $stmt = db()->prepare("INSERT IGNORE INTO course_teachers (course_id, teacher_id) VALUES (?, ?)");
                $stmt->execute([$cid, $tid]);
                $success = 'Curso vinculado ao professor.';
            } elseif ($_POST['action'] === 'unlink_course') {
                $cid = (int)$_POST['course_id'];
                $tid = (int)$_POST['teacher_id'];
                db()->prepare("DELETE FROM course_teachers WHERE course_id = ? AND teacher_id = ?")->execute([$cid, $tid]);
                $success = 'Curso desvinculado do professor.';
            } elseif ($_POST['action'] === 'delete_course') {
                $cid = (int)$_POST['course_id'];
                db()->prepare("DELETE FROM courses WHERE id = ?")->execute([$cid]);
                logActivity('delete_curso_admin', 'Curso #'.$cid.' excluido pelo admin de professores');
                $success = 'Curso excluído permanentemente.';
            } elseif ($_POST['action'] === 'hard_delete_teacher') {
                $tid = (int)$_POST['teacher_id'];
                db()->prepare("UPDATE courses SET teacher_id = NULL WHERE teacher_id = ?")->execute([$tid]);
                db()->prepare("DELETE FROM teachers WHERE id = ?")->execute([$tid]);
                logActivity('delete_teacher', 'Professor #'.$tid.' excluído permanentemente');
                $success = 'Professor excluído permanentemente.';
            }
        } catch (PDOException $e) {
            $error = 'Erro ao acessar o banco de dados. Verifique se a migração da tabela teachers foi executada.';
        }
    }
}

try {
    $teachers = db()->query("SELECT t.*, (SELECT COUNT(*) FROM course_teachers WHERE teacher_id = t.id) as course_count FROM teachers t ORDER BY t.created_at DESC")->fetchAll();
    // Fetch course-teacher relationships via junction table
    $ctRows = db()->query("SELECT ct.*, c.title, c.slug, c.status, c.created_at FROM course_teachers ct JOIN courses c ON c.id = ct.course_id ORDER BY ct.teacher_id, c.title")->fetchAll();
    $coursesByTeacher = [];
    foreach ($ctRows as $row) {
        $coursesByTeacher[(int)$row['teacher_id']][] = $row;
    }
    // All courses for "link existing" dropdown
    $allCourses = db()->query("SELECT id, title, status FROM courses ORDER BY title")->fetchAll();
} catch (PDOException $e) {
    $teachers = [];
    $coursesByTeacher = [];
    $allCourses = [];
}

$activeTeachersCount = count(array_filter($teachers, fn($t) => !empty($t['active'])));
$withCoursesCount = count(array_filter($teachers, fn($t) => (int)($t['course_count'] ?? 0) > 0));

$pageTitle = 'Professores & Cursos';
$basePath = '../';
$adminPath = '../';
require_once __DIR__ . '/../../includes/header_admin.php';
?>
<div class="admin-wrapper">
    <?php require_once __DIR__ . '/../includes/sidebar.php'; ?>
    <main class="admin-main">
        <div class="admin-main__header">
            <div>
                <h1 class="admin-main__title"><?= icon('graduation-cap', 26) ?> Professores & Vínculo de Cursos</h1>
                <p class="admin-main__subtitle">Gerencie o corpo docente, vincule cursos de atuação e integre com o sistema unificado de permissões por e-mail.</p>
            </div>
            <div style="display:flex;gap:10px;flex-wrap:wrap">
                <a href="admins.php" class="btn btn--outline btn--sm"><?= icon('user-edit', 15) ?> Acessos por E-mail</a>
                <button type="button" class="btn btn--primary" onclick="document.getElementById('add-form-card').style.display='block'">
                    <?= icon('plus', 18) ?> Novo Professor
                </button>
            </div>
        </div>

        <div class="admin-kpi-strip">
            <div class="admin-kpi-card">
                <div class="admin-kpi-card__icon"><?= icon('users', 24) ?></div>
                <div>
                    <div class="admin-kpi-card__val"><?= count($teachers) ?></div>
                    <div class="admin-kpi-card__label">Docentes Cadastrados</div>
                </div>
            </div>
            <div class="admin-kpi-card">
                <div class="admin-kpi-card__icon admin-kpi-card__icon--gold"><?= icon('graduation-cap', 24) ?></div>
                <div>
                    <div class="admin-kpi-card__val"><?= $withCoursesCount ?></div>
                    <div class="admin-kpi-card__label">Com Cursos Vinculados</div>
                </div>
            </div>
            <div class="admin-kpi-card">
                <div class="admin-kpi-card__icon admin-kpi-card__icon--blue"><?= icon('check-circle', 24) ?></div>
                <div>
                    <div class="admin-kpi-card__val"><?= $activeTeachersCount ?></div>
                    <div class="admin-kpi-card__label">Acessos Ativos</div>
                </div>
            </div>
        </div>

        <?php if ($error): ?><div class="alert alert--danger animate"><?= icon('alert-triangle', 18) ?> <?= e($error) ?></div><?php endif; ?>
        <?php if ($success): ?><div class="alert alert--success animate"><?= icon('check-circle', 18) ?> <?= $success ?></div><?php endif; ?>

        <?php if ($createdTempCode): ?>
        <div id="teacherCreatedBox" class="admin-card animate" style="margin-bottom:24px;border:2px solid var(--gold)">
            <div class="admin-card__header" style="background:linear-gradient(135deg, var(--gold) 0%, #82781f 100%); color:#fff">
                <h3 style="color:#fff">
                    <?= icon('mail-open', 18) ?>
                    <?= $createdAction === 'reset' ? 'Senha Redefinida' : 'Professor Autorizado' ?>
                </h3>
                <span class="badge" style="background:rgba(255,255,255,.2);color:#fff">Expira em 48h</span>
            </div>
            <div class="admin-card__body">
                <div id="copyTarget" style="background:#f8fafc; border:1px solid #e2e8f0; border-radius:12px; padding:16px; font-family:monospace; font-size:.9rem; line-height:1.6; margin-bottom:16px; white-space:pre-wrap">🔐 Acesso Unificado — Puxirum TI<br><br>Link: <?= e(APP_URL) ?>/admin/login.php<br>E-mail: <?= e($createdEmail) ?><br>Senha: <?= e($createdTempCode) ?><br><br>Obs: Faça o login único no painel e confirme seus dados.<br>A senha temporária expira em 48 horas.</div>
                <div style="display:flex; gap:10px; flex-wrap:wrap; align-items:center">
                    <button type="button" class="btn btn--primary" onclick="copyMessage()">
                        <?= icon('clipboard', 16) ?> Copiar Credenciais
                    </button>
                    <?php if (!empty($createdAdminIdVal)): ?>
                        <a href="admins.php?edit=<?= $createdAdminIdVal ?>" class="btn btn--gold">
                            <?= icon('user-edit', 16) ?> Ajustar Funções no Painel &rarr;
                        </a>
                    <?php endif; ?>
                    <button type="button" class="btn btn--outline btn--sm" onclick="document.getElementById('teacherCreatedBox').remove()">Fechar</button>
                    <span id="copyFeedback" style="display:none; align-items:center; gap:4px; color:#10b981; font-weight:700; font-size:.85rem">
                        <?= icon('check-circle', 16) ?> Copiado!
                    </span>
                </div>
            </div>
        </div>
        <script>
        function copyMessage() {
            const text = document.getElementById('copyTarget').innerText;
            if (navigator.clipboard && navigator.clipboard.writeText) {
                navigator.clipboard.writeText(text).then(() => {
                    showCopyFeedback();
                }).catch(() => { fallbackCopy(text); });
            } else {
                fallbackCopy(text);
            }
        }
        function fallbackCopy(text) {
            const ta = document.createElement('textarea');
            ta.value = text;
            ta.style.position = 'fixed';
            ta.style.opacity = '0';
            document.body.appendChild(ta);
            ta.select();
            try { document.execCommand('copy'); showCopyFeedback(); } catch(e) {}
            document.body.removeChild(ta);
        }
        function showCopyFeedback() {
            const fb = document.getElementById('copyFeedback');
            fb.style.display = 'inline-flex';
            setTimeout(() => { fb.style.display = 'none'; }, 2500);
        }
        </script>
        <?php endif; ?>

        <div id="add-form-card" class="admin-card animate" style="display:none;max-width:600px;margin-bottom:24px">
            <div class="admin-card__header">
                <h3><?= icon('plus-circle', 18) ?> Adicionar Novo Professor</h3>
                <button type="button" class="btn btn--ghost btn--sm" onclick="document.getElementById('add-form-card').style.display='none'">&times;</button>
            </div>
            <div class="admin-card__body">
                <form method="POST" class="form">
                    <input type="hidden" name="csrf_token" value="<?= csrfToken() ?>">
                    <input type="hidden" name="action" value="create">
                    <p style="font-size:.85rem;color:var(--admin-text-muted);margin:0 0 14px">O professor receberá acesso unificado com as permissões pedagógicas padrão e uma senha temporária de 48h.</p>
                    <div class="form__group">
                        <label class="form__label">E-mail Institucional / Pessoal *</label>
                        <input type="email" name="email" class="form__input" required placeholder="professor@ufopa.edu.br">
                    </div>
                    <div style="display:flex;gap:10px">
                        <button type="submit" class="btn btn--primary"><?= icon('save', 16) ?> Criar Acesso Docente</button>
                        <button type="button" class="btn btn--outline" onclick="document.getElementById('add-form-card').style.display='none'">Cancelar</button>
                    </div>
                </form>
            </div>
        </div>

        <div class="admin-card">
            <div class="admin-card__header">
                <h3><?= icon('graduation-cap', 18) ?> Corpo Docente (<?= count($teachers) ?>)</h3>
            </div>
            <div class="table-responsive">
                <table class="admin-table">
                    <thead>
                        <tr>
                            <th>Professor & E-mail</th>
                            <th>CPF / Contato</th>
                            <th>Cursos Vinculados</th>
                            <th>Senha</th>
                            <th>Status</th>
                            <th>Desde</th>
                            <th>Ações</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($teachers)): ?>
                            <tr><td colspan="7" style="text-align:center;padding:48px;color:var(--admin-text-muted)">Nenhum professor cadastrado ainda.</td></tr>
                        <?php endif; ?>
                        <?php foreach ($teachers as $t):
                            $tName = trim($t['name'] ?: $t['email']);
                            $parts = preg_split('/\s+/', $tName);
                            $inits = mb_strtoupper(mb_substr($parts[0], 0, 1) . (isset($parts[1]) ? mb_substr(end($parts), 0, 1) : ''));
                        ?>
                        <tr>
                            <td>
                                <div class="user-cell">
                                    <div class="user-cell__avatar user-cell__avatar--round"><?= e($inits) ?></div>
                                    <div class="user-cell__info">
                                        <div class="user-cell__name"><?= e($t['name'] ?: '—') ?></div>
                                        <div class="user-cell__sub"><?= e($t['email']) ?></div>
                                    </div>
                                </div>
                            </td>
                            <td>
                                <div style="font-size:.82rem;color:var(--admin-text)"><?= e($t['cpf'] ?: '—') ?></div>
                                <?php if (!empty($t['phone'])): ?>
                                    <div style="font-size:.76rem;color:var(--admin-text-muted)"><?= e($t['phone']) ?></div>
                                <?php endif; ?>
                            </td>
                            <td>
                                <button type="button" class="btn btn--ghost btn--sm" onclick="openCourseModal(<?= $t['id'] ?>,'<?= e(addslashes($t['name'] ?? $t['email'])) ?>')">
                                    <?= icon('book', 14) ?> <?= (int)$t['course_count'] ?> curso(s)
                                </button>
                            </td>
                            <td>
                                <?php if ($t['temp_password']): ?>
                                    <span class="badge badge--warning" title="<?= $t['temp_password_expires_at'] ? 'Expira em '.formatDate($t['temp_password_expires_at'], 'd/m/Y H:i') : '' ?>">Temporária</span>
                                <?php else: ?>
                                    <span class="badge badge--success">Definida</span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <?php if ($t['active']): ?>
                                    <span class="badge badge--success">Ativo</span>
                                <?php else: ?>
                                    <span class="badge badge--muted">Inativo</span>
                                <?php endif; ?>
                            </td>
                            <td style="font-size:.82rem;color:var(--admin-text-muted)"><?= formatDate($t['created_at']) ?></td>
                            <td>
                                <div style="display:flex;gap:6px;flex-wrap:wrap">
                                    <button type="button" class="btn btn--outline btn--sm" onclick="openEditModal(<?= $t['id'] ?>,'<?= e(addslashes($t['name'] ?? '')) ?>','<?= e($t['cpf'] ?? '') ?>','<?= e($t['phone'] ?? '') ?>')" title="Editar dados"><?= icon('edit', 14) ?></button>
                                    <button type="button" class="btn btn--gold btn--sm" onclick="openCourseModal(<?= $t['id'] ?>,'<?= e(addslashes($t['name'] ?? $t['email'])) ?>')" title="Gerenciar cursos"><?= icon('book', 14) ?> Cursos</button>
                                    <form method="POST" style="display:inline" onsubmit="return confirm('Redefinir senha deste professor?')">
                                        <input type="hidden" name="csrf_token" value="<?= csrfToken() ?>">
                                        <input type="hidden" name="action" value="reset_password">
                                        <input type="hidden" name="teacher_id" value="<?= $t['id'] ?>">
                                        <button type="submit" class="btn btn--outline btn--sm" title="Redefinir senha"><?= icon('key', 14) ?></button>
                                    </form>
                                    <?php if ($t['active']): ?>
                                        <a href="?delete=<?= $t['id'] ?>&csrf_token=<?= csrfToken() ?>" class="btn btn--outline btn--sm" onclick="return confirm('Desativar acesso deste professor?')">Desativar</a>
                                    <?php else: ?>
                                        <a href="?reactivate=<?= $t['id'] ?>&csrf_token=<?= csrfToken() ?>" class="btn btn--outline btn--sm">Reativar</a>
                                    <?php endif; ?>
                                    <form method="POST" style="display:inline" onsubmit="return confirm('⚠️ Excluir permanentemente este professor?\nTodos os vínculos com cursos serão removidos.\nEsta ação não pode ser desfeita.')">
                                        <input type="hidden" name="csrf_token" value="<?= csrfToken() ?>">
                                        <input type="hidden" name="action" value="hard_delete_teacher">
                                        <input type="hidden" name="teacher_id" value="<?= $t['id'] ?>">
                                        <button type="submit" class="btn btn--danger btn--sm" title="Excluir permanentemente"><?= icon('trash', 14) ?></button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </main>
</div>

<!-- Edit Teacher Modal -->
<div id="editModal" class="modal-overlay">
    <div class="modal-box" style="text-align:left">
        <h3 class="modal-box__title">Editar Professor</h3>
        <form method="POST" class="form" style="margin-top:16px">
            <input type="hidden" name="csrf_token" value="<?= csrfToken() ?>">
            <input type="hidden" name="action" value="edit_teacher">
            <input type="hidden" name="teacher_id" id="edit-id">
            <div class="form__group">
                <label class="form__label">Nome</label>
                <input type="text" name="name" id="edit-name" class="form__input">
            </div>
            <div class="form__row">
                <div class="form__group">
                    <label class="form__label">CPF</label>
                    <input type="text" name="cpf" id="edit-cpf" class="form__input" placeholder="Apenas números">
                </div>
                <div class="form__group">
                    <label class="form__label">Telefone</label>
                    <input type="text" name="phone" id="edit-phone" class="form__input" placeholder="(93) 99999-9999">
                </div>
            </div>
            <div class="modal-box__actions" style="margin-top:20px">
                <button type="submit" class="btn btn--primary">Salvar</button>
                <button type="button" class="btn btn--outline" onclick="closeModal('editModal')">Cancelar</button>
            </div>
        </form>
    </div>
</div>

<!-- Course Management Modal -->
<div id="courseModal" class="modal-overlay">
    <div class="modal-box" style="text-align:left;max-width:640px">
        <div style="display:flex;align-items:flex-start;justify-content:space-between;gap:12px;flex-wrap:wrap;margin-bottom:8px">
            <div>
                <h3 class="modal-box__title" id="courseModalTitle" style="margin:0">Cursos do Professor</h3>
            </div>
            <div style="display:flex;gap:6px;flex-shrink:0">
                <a id="courseNewBtn" href="#" class="btn btn--gold btn--sm"><?= icon('plus', 14) ?> Novo Curso</a>
            </div>
        </div>

        <!-- Linked courses list -->
        <div id="course-list" style="margin-top:8px;max-height:40vh;overflow-y:auto">
            <p style="color:var(--admin-text-muted);text-align:center;padding:20px">Carregando...</p>
        </div>

        <!-- Link existing course -->
        <div style="margin-top:16px;padding:16px;background:#f8fafc;border-radius:8px;border:1px solid #edf2f7">
            <label style="font-weight:600;font-size:.85rem;display:block;margin-bottom:8px">Vincular Curso Existente</label>
            <form method="POST" style="display:flex;gap:8px;flex-wrap:wrap">
                <input type="hidden" name="csrf_token" value="<?= csrfToken() ?>">
                <input type="hidden" name="action" value="link_course">
                <input type="hidden" name="teacher_id" id="linkTeacherId">
                <select name="course_id" id="linkCourseSelect" class="form__input" style="flex:1;min-width:180px;padding:10px 12px" required>
                    <option value="">— Selecione um curso —</option>
                    <?php foreach ($allCourses as $c): ?>
                    <option value="<?= $c['id'] ?>" data-title="<?= e($c['title']) ?>"><?= e($c['title']) ?></option>
                    <?php endforeach; ?>
                </select>
                <button type="submit" class="btn btn--primary btn--sm"><?= icon('link', 14) ?> Vincular</button>
            </form>
        </div>

        <div class="modal-box__actions" style="margin-top:12px">
            <button type="button" class="btn btn--outline" onclick="closeModal('courseModal')">Fechar</button>
        </div>
    </div>
</div>

<script>
<?php
// Build courses JSON for JavaScript (from junction table)
$coursesJson = [];
foreach ($coursesByTeacher as $tid => $courses) {
    foreach ($courses as $c) {
        $coursesJson[] = [
            'id' => (int)$c['id'],
            'course_id' => (int)$c['course_id'],
            'title' => $c['title'],
            'slug' => $c['slug'],
            'status' => $c['status'],
            'teacher_id' => (int)$tid,
            'created_at' => $c['created_at'],
        ];
    }
}
?>
const teacherCourses = <?= json_encode($coursesJson, JSON_UNESCAPED_UNICODE) ?>;

function openEditModal(id, name, cpf, phone) {
    document.getElementById('edit-id').value = id;
    document.getElementById('edit-name').value = name;
    document.getElementById('edit-cpf').value = cpf;
    document.getElementById('edit-phone').value = phone;
    document.getElementById('editModal').classList.add('modal-overlay--open');
}

function openCourseModal(teacherId, teacherName) {
    const list = document.getElementById('course-list');
    const courses = teacherCourses.filter(c => c.teacher_id === teacherId);
    document.getElementById('courseModalTitle').textContent = 'Cursos — ' + (teacherName || 'Professor #' + teacherId);
    document.getElementById('courseNewBtn').href = 'course-form.php?teacher_id=' + teacherId;
    document.getElementById('linkTeacherId').value = teacherId;

    if (courses.length === 0) {
        list.innerHTML = '<p style="color:var(--admin-text-muted);text-align:center;padding:20px">Nenhum curso vinculado a este professor.</p>';
    } else {
        let html = '<div style="display:flex;flex-direction:column;gap:8px">';
        courses.forEach(c => {
            const statusLabels = {
                'inscricoes_abertas': '<span class="badge badge--success">Aberto</span>',
                'em_andamento': '<span class="badge badge--warning">Andamento</span>',
                'concluido': '<span class="badge badge--muted">Concluído</span>',
            };
            html += `
                <div style="display:flex;align-items:center;justify-content:space-between;gap:8px;padding:10px 14px;background:#f8fafc;border-radius:8px;border:1px solid #edf2f7;flex-wrap:wrap">
                    <div style="flex:1;min-width:0">
                        <strong style="font-size:.9rem">${e(c.title)}</strong>
                        <div style="font-size:.75rem;color:var(--admin-text-muted);margin-top:2px">
                            ${statusLabels[c.status] || c.status}
                            <span style="margin-left:8px">${c.created_at ? c.created_at.substr(0,10) : ''}</span>
                        </div>
                    </div>
                    <div style="display:flex;gap:4px;flex-shrink:0;flex-wrap:wrap">
                        <a href="course-form.php?id=${c.course_id}" class="btn btn--outline btn--sm" title="Editar curso"><?= icon('edit', 14) ?> Editar</a>
                        <form method="POST" style="display:inline" onsubmit="return confirm('Desvincular este professor do curso &quot;${e(c.title)}&quot;?')">
                            <input type="hidden" name="csrf_token" value="<?= csrfToken() ?>">
                            <input type="hidden" name="action" value="unlink_course">
                            <input type="hidden" name="course_id" value="${c.course_id}">
                            <input type="hidden" name="teacher_id" value="${c.teacher_id}">
                            <button type="submit" class="btn btn--danger btn--sm" title="Desvincular"><?= icon('user-x', 14) ?> Desvincular</button>
                        </form>
                        <form method="POST" style="display:inline" onsubmit="return confirm('Excluir permanentemente o curso &quot;${e(c.title)}&quot;?')">
                            <input type="hidden" name="csrf_token" value="<?= csrfToken() ?>">
                            <input type="hidden" name="action" value="delete_course">
                            <input type="hidden" name="course_id" value="${c.course_id}">
                            <button type="submit" class="btn btn--danger btn--sm" title="Excluir curso"><?= icon('trash-2', 14) ?></button>
                        </form>
                    </div>
                </div>
            `;
        });
        html += '</div>';
        list.innerHTML = html;
    }
    document.getElementById('courseModal').classList.add('modal-overlay--open');
}

function closeModal(id) {
    document.getElementById(id).classList.remove('modal-overlay--open');
}

function e(str) {
    if (!str) return '';
    return str.replace(/&/g,'&amp;').replace(/</g,'&lt;').replace(/>/g,'&gt;').replace(/"/g,'&quot;').replace(/'/g,'&#039;');
}
</script>

<?php require_once __DIR__ . '/../../includes/footer_admin.php'; ?>
