<?php
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../config/app.php';
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/helpers.php';
requirePermission('courses');

// Ações
if (isset($_GET['delete']) && is_numeric($_GET['delete'])) {
    if (!verifyCsrf($_GET['csrf_token'] ?? '')) { header('Location: courses.php?error=token'); exit; }
    $cid = (int)$_GET['delete'];
    $title = db()->prepare("SELECT title FROM courses WHERE id = ?");
    $title->execute([$cid]);
    $title = $title->fetchColumn();
    db()->prepare('DELETE FROM courses WHERE id = ?')->execute([$cid]);
    logActivity('excluir_curso', 'Curso: ' . ($title ?: "ID $cid"));
    header('Location: courses.php?deleted=1'); exit;
}
if (isset($_GET['encerrar']) && is_numeric($_GET['encerrar'])) {
    if (!verifyCsrf($_GET['csrf_token'] ?? '')) { header('Location: courses.php?error=token'); exit; }
    $cid = (int)$_GET['encerrar'];
    $db = db();
    $title = $db->prepare("SELECT title FROM courses WHERE id = ?");
    $title->execute([$cid]);
    $title = $title->fetchColumn();
    $db->prepare("UPDATE courses SET status='concluido' WHERE id = ?")->execute([$cid]);
    $db->prepare("UPDATE turmas SET is_archived = 1 WHERE course_id = ?")->execute([$cid]);
    logActivity('encerrar_curso', 'Curso: ' . ($title ?: "ID $cid"));
    header('Location: courses.php?updated=1'); exit;
}
if (isset($_GET['reabrir']) && is_numeric($_GET['reabrir'])) {
    if (!verifyCsrf($_GET['csrf_token'] ?? '')) { header('Location: courses.php?error=token'); exit; }
    $cid = (int)$_GET['reabrir'];
    $db = db();
    $title = $db->prepare("SELECT title FROM courses WHERE id = ?");
    $title->execute([$cid]);
    $title = $title->fetchColumn();
    $db->prepare("DELETE FROM enrollments WHERE course_id = ?")->execute([$cid]);
    $db->prepare("UPDATE courses SET status='inscricoes_abertas', opens_at = NULL WHERE id = ?")->execute([$cid]);
    $db->prepare("UPDATE turmas SET is_archived = 0 WHERE course_id = ?")->execute([$cid]);
    logActivity('reabrir_curso', 'Curso: ' . ($title ?: "ID $cid"));
    header('Location: courses.php?reopened=1'); exit;
}

try {
    $courses = db()->query('
        SELECT c.*, m.path as thumb_path,
               (SELECT COUNT(*) FROM enrollments e WHERE e.course_id = c.id) AS student_count,
               (SELECT COUNT(*) FROM modules md WHERE md.course_id = c.id) AS module_count
        FROM courses c
        LEFT JOIN media m ON m.id = c.thumbnail_id
        ORDER BY c.created_at DESC
    ')->fetchAll();
    $ctRows = db()->query('SELECT ct.course_id, t.name, t.email, t.id as teacher_id FROM course_teachers ct JOIN teachers t ON t.id = ct.teacher_id ORDER BY t.name')->fetchAll();
    $primaryTeachers = [];
    foreach ($courses as $c) {
        if ($c['teacher_id']) {
            $stmt = db()->prepare('SELECT id, name, email FROM teachers WHERE id = ?');
            $stmt->execute([$c['teacher_id']]);
            $t = $stmt->fetch();
            if ($t) $primaryTeachers[(int)$c['id']] = $t;
        }
    }
    $teachersByCourse = [];
    foreach ($ctRows as $row) {
        $teachersByCourse[(int)$row['course_id']][] = $row;
    }
} catch (PDOException $e) {
    $courses = [];
    $teachersByCourse = [];
}

$kpiOpen = count(array_filter($courses, fn($c) => $c['status'] === 'inscricoes_abertas'));
$kpiOngoing = count(array_filter($courses, fn($c) => $c['status'] === 'em_andamento'));
$kpiTotalStudents = array_sum(array_map(fn($c) => (int)($c['student_count'] ?? 0), $courses));

$pageTitle = 'Gerenciar Cursos';
$basePath = '../';
$adminPath = '../';
require_once __DIR__ . '/../../includes/header_admin.php';
?>

<div class="admin-wrapper">
    <?php require_once __DIR__ . '/../includes/sidebar.php'; ?>
    <main class="admin-main">
        <div class="admin-main__header">
            <div>
                <h1 class="admin-main__title"><?= icon('graduation-cap', 26) ?> Cursos & Turmas</h1>
                <p class="admin-main__subtitle">Gerencie o catálogo de formação, acesse o criador de aulas e acompanhe as matrículas de cada turma.</p>
            </div>
            <div style="display:flex;gap:10px;flex-wrap:wrap">
                <a href="course-builder.php" class="btn btn--outline btn--sm"><?= icon('layers', 16) ?> Builder de Cursos</a>
                <a href="certificates.php" class="btn btn--outline btn--sm"><?= icon('award', 16) ?> Turmas & Certificados</a>
                <a href="course-form.php" class="btn btn--primary"><?= icon('plus', 18) ?> Novo Curso</a>
            </div>
        </div>

        <div class="admin-kpi-strip">
            <div class="admin-kpi-card">
                <div class="admin-kpi-card__icon"><?= icon('graduation-cap', 24) ?></div>
                <div>
                    <div class="admin-kpi-card__val"><?= count($courses) ?></div>
                    <div class="admin-kpi-card__label">Cursos no Catálogo</div>
                </div>
            </div>
            <div class="admin-kpi-card">
                <div class="admin-kpi-card__icon admin-kpi-card__icon--gold"><?= icon('check-circle', 24) ?></div>
                <div>
                    <div class="admin-kpi-card__val"><?= $kpiOpen ?></div>
                    <div class="admin-kpi-card__label">Inscrições Abertas</div>
                </div>
            </div>
            <div class="admin-kpi-card">
                <div class="admin-kpi-card__icon admin-kpi-card__icon--blue"><?= icon('play-circle', 24) ?></div>
                <div>
                    <div class="admin-kpi-card__val"><?= $kpiOngoing ?></div>
                    <div class="admin-kpi-card__label">Em Andamento</div>
                </div>
            </div>
            <div class="admin-kpi-card">
                <div class="admin-kpi-card__icon admin-kpi-card__icon--purple"><?= icon('users', 24) ?></div>
                <div>
                    <div class="admin-kpi-card__val"><?= $kpiTotalStudents ?></div>
                    <div class="admin-kpi-card__label">Matrículas Totais</div>
                </div>
            </div>
        </div>

        <div id="status-alerts">
            <?php if (isset($_GET['deleted'])): ?><div class="alert alert--success animate"><?= icon('check-circle', 18) ?> Curso excluído com sucesso!</div><?php endif; ?>
            <?php if (isset($_GET['saved'])): ?><div class="alert alert--success animate"><?= icon('check-circle', 18) ?> Curso salvo com sucesso!</div><?php endif; ?>
            <?php if (isset($_GET['updated'])): ?><div class="alert alert--success animate"><?= icon('check-circle', 18) ?> Curso atualizado com sucesso!</div><?php endif; ?>
            <?php if (isset($_GET['reopened'])): ?><div class="alert alert--success animate"><?= icon('check-circle', 18) ?> Curso reaberto! Matrículas anteriores foram removidas.</div><?php endif; ?>
        </div>

        <div class="admin-card">
            <div class="admin-card__header">
                <h3><?= icon('graduation-cap', 18) ?> Catálogo de Cursos (<?= count($courses) ?>)</h3>
                <div style="display:flex;gap:10px;align-items:center;flex-wrap:wrap">
                    <div style="position:relative;min-width:240px">
                        <span style="position:absolute;left:12px;top:50%;transform:translateY(-50%);color:var(--admin-text-muted);pointer-events:none"><?= icon('search', 15) ?></span>
                        <input type="search" id="courseSearchInput" class="form__input" placeholder="Buscar curso ou professor..." style="padding:8px 12px 8px 36px;font-size:.82rem" oninput="filterCourseRows()">
                    </div>
                </div>
            </div>
            <div class="table-responsive">
                <table class="admin-table" id="coursesTable">
                    <thead>
                        <tr>
                            <th style="width:76px">Capa</th>
                            <th>Curso & Estrutura</th>
                            <th>Docente(s)</th>
                            <th>Modalidade / Nível</th>
                            <th>Status</th>
                            <th>Alunos</th>
                            <th>Ações</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($courses as $c): ?>
                        <tr class="course-row" data-search="<?= e(mb_strtolower($c['title'] . ' ' . ($c['level'] ?? '') . ' ' . ($c['type'] ?? ''))) ?>">
                            <td>
                                <?php if (!empty($c['thumb_path']) && imagemExiste($c['thumb_path'])): ?>
                                    <img src="<?= imagem($c['thumb_path']) ?>" style="width:62px;height:44px;object-fit:cover;border-radius:10px;border:1px solid #e2e8f0;display:block">
                                <?php else: ?>
                                    <div style="width:62px;height:44px;background:#f1f5f9;border-radius:10px;display:flex;align-items:center;justify-content:center;color:#94a3b8;border:1px solid #e2e8f0">
                                        <?= icon('graduation-cap', 20) ?>
                                    </div>
                                <?php endif; ?>
                            </td>
                            <td>
                                <a href="course-form.php?id=<?= $c['id'] ?>" style="font-size:.95rem"><strong><?= e($c['title']) ?></strong></a>
                                <div style="font-size:.76rem;color:var(--admin-text-muted);margin-top:2px">
                                    <?= (int)($c['module_count'] ?? 0) ?> módulo(s) <?= $c['opens_at'] ? '· Abertura: ' . date('d/m/Y', strtotime($c['opens_at'])) : '' ?>
                                </div>
                            </td>
                            <td style="font-size:0.84rem;color:#475569">
                                <?php
                                $cts = $teachersByCourse[(int)$c['id']] ?? [];
                                if ($cts):
                                    $names = array_map(function($t) { return e($t['name'] ?: $t['email']); }, $cts);
                                    echo implode(', ', $names);
                                elseif (!empty($primaryTeachers[(int)$c['id']])):
                                    $pt = $primaryTeachers[(int)$c['id']];
                                    echo e($pt['name'] ?: $pt['email']);
                                else:
                                    echo '<span style="color:var(--admin-text-muted)">—</span>';
                                endif;
                                ?>
                            </td>
                            <td>
                                <div style="display:flex;gap:5px;flex-wrap:wrap">
                                    <span class="badge badge--info"><?= ucfirst($c['type'] ?? 'online') ?></span>
                                    <span class="badge badge--outline"><?= ucfirst($c['level']) ?></span>
                                </div>
                            </td>
                            <td><?= statusLabel($c['status']) ?></td>
                            <td>
                                <a href="course-students.php?id=<?= $c['id'] ?>" class="badge badge--gold" style="text-decoration:none">
                                    <?= icon('users', 12) ?> <?= (int)($c['student_count'] ?? 0) ?>
                                </a>
                            </td>
                            <td>
                                <div style="display:flex;gap:6px;flex-wrap:wrap">
                                    <a href="course-content.php?id=<?= $c['id'] ?>" class="btn btn--gold btn--sm" title="Gerenciar Módulos e Aulas"><?= icon('layers', 14) ?> Aulas</a>
                                    <a href="course-students.php?id=<?= $c['id'] ?>" class="btn btn--primary btn--sm" title="Ver Alunos"><?= icon('users', 14) ?> Alunos</a>
                                    <a href="course-form.php?id=<?= $c['id'] ?>" class="btn btn--outline btn--sm"><?= icon('edit', 14) ?> Editar</a>
                                    <?php if ($c['status'] !== 'concluido'): ?>
                                    <a href="courses.php?encerrar=<?= $c['id'] ?>&csrf_token=<?= csrfToken() ?>" class="btn btn--ghost btn--sm" onclick="return confirm('Tem certeza que deseja encerrar este curso? Isso arquivará as turmas.')">Encerrar</a>
                                    <?php else: ?>
                                    <a href="courses.php?reabrir=<?= $c['id'] ?>&csrf_token=<?= csrfToken() ?>" class="btn btn--ghost btn--sm" onclick="return confirm('Reabrir este curso? Todas as matrículas atuais serão removidas.')">Reabrir</a>
                                    <?php endif; ?>
                                    <a href="courses.php?delete=<?= $c['id'] ?>&csrf_token=<?= csrfToken() ?>" class="btn btn--danger btn--sm" onclick="return confirm('Tem certeza absoluta que deseja excluir este curso? Esta ação não pode ser desfeita e removerá todas as aulas e módulos associados.')"><?= icon('trash', 14) ?></a>
                                </div>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                        <?php if (empty($courses)): ?>
                        <tr><td colspan="7" style="text-align:center;padding:48px;color:var(--admin-text-muted)">Nenhum curso cadastrado.</td></tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </main>
</div>

<script>
function filterCourseRows() {
    var q = (document.getElementById('courseSearchInput')?.value || '').toLowerCase().trim();
    document.querySelectorAll('#coursesTable .course-row').forEach(function(row) {
        var text = (row.textContent || '').toLowerCase();
        row.style.display = (!q || text.indexOf(q) !== -1) ? '' : 'none';
    });
}
setTimeout(() => {
    const alerts = document.getElementById('status-alerts');
    if (alerts) {
        alerts.style.transition = 'opacity 0.5s ease';
        alerts.style.opacity = '0';
        setTimeout(() => alerts.remove(), 500);
    }
}, 3000);
</script>

<?php require_once __DIR__ . '/../../includes/footer_admin.php'; ?>
