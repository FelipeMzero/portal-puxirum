<?php
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../config/app.php';
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/helpers.php';
require_once __DIR__ . '/../../includes/media.php';
requirePermission('certificates');

$db = db();
$courseId = isset($_GET['course_id']) ? (int)$_GET['course_id'] : 0;
$turmaId  = isset($_GET['turma_id']) ? (int)$_GET['turma_id'] : 0;
$error    = '';

// ── Add turma ──
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_turma'])) {
    if (!verifyCsrf($_POST['csrf_token'] ?? '')) {
        $error = 'Token inválido.';
    } else {
        $nome = trim($_POST['nome'] ?? '');
        $cid  = (int)($_POST['course_id'] ?? 0);
        if ($nome && $cid) {
            $code = generateTurmaCode($cid);
            $db->prepare("INSERT INTO turmas (course_id, nome, code) VALUES (?, ?, ?)")->execute([$cid, $nome, $code]);
            redirect("certificates.php?course_id=$cid&turma_created=1");
        }
    }
}

// ── Archive/Unarchive toggle turma ──
if (isset($_GET['archive_turma'])) {
    $tid = (int)$_GET['archive_turma'];
    $cid = (int)$_GET['course_id'];
    $db->prepare("UPDATE turmas SET is_archived = 1 - is_archived WHERE id = ? AND course_id = ?")->execute([$tid, $cid]);
    redirect("certificates.php?course_id=$cid");
}

// ── Upload certificate ──
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['upload_cert'])) {
    if (!verifyCsrf($_POST['csrf_token'] ?? '')) {
        $error = 'Token inválido.';
    } else {
        $enrollmentId = (int)($_POST['enrollment_id'] ?? 0);
        $turmaIdPost  = (int)($_POST['turma_id'] ?? 0);
        $courseIdPost = (int)($_POST['course_id'] ?? 0);

        $enr = $db->prepare("SELECT e.*, u.id AS uid FROM enrollments e LEFT JOIN users u ON u.id = e.user_id WHERE e.id = ?");
        $enr->execute([$enrollmentId]);
        $enrollment = $enr->fetch();

        if ($enrollment && !empty($_FILES['cert_file']['tmp_name'])) {
            $upload = uploadFile($_FILES['cert_file'], 'document');
            if ($upload['success']) {
                $code = strtoupper(bin2hex(random_bytes(8)));
                $userId = $enrollment['uid'] ?: null;
                $db->prepare("INSERT INTO certificates (user_id, course_id, enrollment_id, code, file_id) VALUES (?, ?, ?, ?, ?)")
                   ->execute([$userId, $courseIdPost, $enrollmentId, $code, $upload['id']]);
                redirect("certificates.php?course_id=$courseIdPost&turma_id=$turmaIdPost&uploaded=1");
            } else {
                $error = 'Erro no upload: ' . $upload['message'];
            }
        } else {
            $error = 'Arquivo não encontrado. Envie um PDF.';
        }
    }
}

// ── Delete certificate ──
if (isset($_GET['delete_cert'])) {
    $certId = (int)$_GET['delete_cert'];
    $certStmt = $db->prepare("SELECT file_id, enrollment_id FROM certificates WHERE id = ?");
    $certStmt->execute([$certId]);
    $certData = $certStmt->fetch();
    if ($certData && $certData['file_id']) {
        deleteMedia((int)$certData['file_id']);
    }
    $db->prepare("DELETE FROM certificates WHERE id = ?")->execute([$certId]);
    redirect("certificates.php?course_id=$courseId&turma_id=$turmaId&deleted=1");
}

// ── Fetch data ──
$courses = $db->query("SELECT id, title FROM courses ORDER BY title ASC")->fetchAll();

$turmas = [];
$students = [];
$certificatesByEnrollment = [];

if ($courseId) {
    $turmas = $db->prepare("SELECT * FROM turmas WHERE course_id = ? ORDER BY nome ASC");
    $turmas->execute([$courseId]);
    $turmas = $turmas->fetchAll();

    $studentsQuery = "
        SELECT e.id, e.name, e.email, e.status, e.course_id, e.turma_id,
               u.id AS user_id, u.name AS user_name,
               c.title AS course_title,
               t.nome AS turma_nome
        FROM enrollments e
        LEFT JOIN users u ON u.id = e.user_id
        LEFT JOIN courses c ON c.id = e.course_id
        LEFT JOIN turmas t ON t.id = e.turma_id
        WHERE e.course_id = ?
    ";
    $params = [$courseId];
    if ($turmaId) {
        $studentsQuery .= " AND e.turma_id = ?";
        $params[] = $turmaId;
    }
    $studentsQuery .= " ORDER BY e.name ASC";

    $studentsStmt = $db->prepare($studentsQuery);
    $studentsStmt->execute($params);
    $students = $studentsStmt->fetchAll();

    $certs = $db->prepare("
        SELECT cert.id, cert.code, cert.issued_at, cert.enrollment_id, cert.file_id,
               m.path AS file_path, m.original_name, m.mime_type
        FROM certificates cert
        LEFT JOIN media m ON m.id = cert.file_id
        WHERE cert.course_id = ?
    ");
    $certs->execute([$courseId]);
    foreach ($certs as $c) {
        $certificatesByEnrollment[$c['enrollment_id']] = $c;
    }
} else {
    $students = $db->query("
        SELECT e.id, e.name, e.email, e.status, e.course_id, e.turma_id,
               u.id AS user_id, u.name AS user_name,
               c.title AS course_title,
               t.nome AS turma_nome
        FROM enrollments e
        LEFT JOIN users u ON u.id = e.user_id
        LEFT JOIN courses c ON c.id = e.course_id
        LEFT JOIN turmas t ON t.id = e.turma_id
        ORDER BY c.title ASC, e.name ASC
    ")->fetchAll();

    $certs = $db->query("
        SELECT cert.id, cert.code, cert.issued_at, cert.enrollment_id, cert.file_id,
               m.path AS file_path, m.original_name, m.mime_type
        FROM certificates cert
        LEFT JOIN media m ON m.id = cert.file_id
    ")->fetchAll();
    foreach ($certs as $c) {
        $certificatesByEnrollment[$c['enrollment_id']] = $c;
    }
}

$issuedCount = count($certificatesByEnrollment);
$pendingCertCount = max(0, count($students) - $issuedCount);

$pageTitle = 'Certificados & Turmas';
require_once __DIR__ . '/../../includes/header_admin.php';
?>

<div class="admin-wrapper">
    <?php require_once __DIR__ . '/../includes/sidebar.php'; ?>
    <main class="admin-main">
        <div class="admin-main__header">
            <div>
                <h1 class="admin-main__title"><?= icon('award', 26) ?> Certificados & Turmas</h1>
                <p class="admin-main__subtitle">Organize turmas por curso, acompanhe a conclusão dos alunos e anexe os certificados em PDF com código de validação.</p>
            </div>
            <?php if ($courseId): ?>
                <a href="certificates.php" class="btn btn--outline btn--sm"><?= icon('x', 15) ?> Ver Todos os Cursos</a>
            <?php endif; ?>
        </div>

        <div class="admin-kpi-strip">
            <div class="admin-kpi-card">
                <div class="admin-kpi-card__icon"><?= icon('users', 24) ?></div>
                <div>
                    <div class="admin-kpi-card__val"><?= count($students) ?></div>
                    <div class="admin-kpi-card__label">Matrículas no Filtro</div>
                </div>
            </div>
            <div class="admin-kpi-card">
                <div class="admin-kpi-card__icon admin-kpi-card__icon--gold"><?= icon('award', 24) ?></div>
                <div>
                    <div class="admin-kpi-card__val"><?= $issuedCount ?></div>
                    <div class="admin-kpi-card__label">Certificados Emitidos</div>
                </div>
            </div>
            <div class="admin-kpi-card">
                <div class="admin-kpi-card__icon admin-kpi-card__icon--blue"><?= icon('clock', 24) ?></div>
                <div>
                    <div class="admin-kpi-card__val"><?= $pendingCertCount ?></div>
                    <div class="admin-kpi-card__label">Aguardando Emissão</div>
                </div>
            </div>
        </div>

        <?php if (isset($_GET['uploaded'])): ?>
            <div class="alert alert--success animate"><?= icon('check-circle', 18) ?> Certificado anexado e código autenticador gerado com sucesso!</div>
        <?php elseif (isset($_GET['turma_created'])): ?>
            <div class="alert alert--success animate"><?= icon('check-circle', 18) ?> Nova turma cadastrada com sucesso!</div>
        <?php elseif (isset($_GET['deleted'])): ?>
            <div class="alert alert--success animate"><?= icon('check-circle', 18) ?> Certificado removido.</div>
        <?php elseif (!empty($error)): ?>
            <div class="alert alert--danger animate"><?= icon('alert-triangle', 18) ?> <?= e($error) ?></div>
        <?php endif; ?>

        <!-- Filtro de Curso e Gestão de Turmas -->
        <div class="admin-card" style="margin-bottom:24px">
            <div class="admin-card__body">
                <div style="display:grid;grid-template-columns:repeat(auto-fit, minmax(260px, 1fr));gap:18px;align-items:end">
                    <form method="GET" class="form" style="margin:0">
                        <label class="form__label"><?= icon('graduation-cap', 15) ?> Filtrar por Curso</label>
                        <div style="display:flex;gap:10px">
                            <select name="course_id" class="form__select" onchange="this.form.submit()">
                                <option value="">— Todos os Cursos (<?= count($courses) ?>) —</option>
                                <?php foreach ($courses as $c): ?>
                                    <option value="<?= $c['id'] ?>" <?= $courseId === (int)$c['id'] ? 'selected' : '' ?>>
                                        <?= e($c['title']) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                            <?php if ($courseId): ?>
                                <a href="certificates.php" class="btn btn--ghost btn--sm">Limpar</a>
                            <?php endif; ?>
                        </div>
                    </form>

                    <div>
                        <label class="form__label"><?= icon('search', 15) ?> Busca Rápida de Aluno</label>
                        <input type="search" id="certStudentSearch" class="form__input" placeholder="Digite o nome, e-mail, curso ou código..." oninput="filterCertStudents()">
                    </div>
                </div>

                <?php if ($courseId): ?>
                    <div style="margin-top:22px;padding-top:20px;border-top:1px solid #f1f5f9">
                        <div style="display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:12px;margin-bottom:14px">
                            <div style="font-weight:800;font-size:.88rem;color:var(--admin-text);display:flex;align-items:center;gap:8px">
                                <?= icon('layers', 16) ?> Turmas deste Curso (<?= count($turmas) ?>)
                            </div>
                            <button type="button" class="btn btn--primary btn--sm" onclick="document.getElementById('addTurmaForm').style.display = document.getElementById('addTurmaForm').style.display === 'none' ? 'block' : 'none'">
                                <?= icon('plus', 14) ?> Nova Turma
                            </button>
                        </div>

                        <div id="addTurmaForm" style="display:none;margin-bottom:16px;padding:16px;background:#f8fafc;border-radius:12px;border:1px solid #e2e8f0">
                            <form method="POST" style="display:flex;gap:10px;flex-wrap:wrap;align-items:center">
                                <input type="hidden" name="csrf_token" value="<?= csrfToken() ?>">
                                <input type="hidden" name="course_id" value="<?= $courseId ?>">
                                <input type="text" name="nome" class="form__input" placeholder="Ex: Turma 2026.1 — Manhã" required style="flex:1;min-width:220px">
                                <button type="submit" name="add_turma" class="btn btn--primary btn--sm"><?= icon('save', 14) ?> Criar Turma</button>
                                <button type="button" class="btn btn--ghost btn--sm" onclick="document.getElementById('addTurmaForm').style.display='none'">Cancelar</button>
                            </form>
                        </div>

                        <?php
                        $activeTurmas = array_filter($turmas, fn($t) => !$t['is_archived']);
                        $archivedTurmas = array_filter($turmas, fn($t) => $t['is_archived']);
                        ?>
                        <?php if (empty($turmas)): ?>
                            <div style="font-size:.84rem;color:var(--admin-text-muted)">Nenhuma turma cadastrada para este curso ainda.</div>
                        <?php else: ?>
                            <div style="display:flex;flex-wrap:wrap;gap:8px;align-items:center">
                                <a href="?course_id=<?= $courseId ?>" class="media-filter-pill <?= !$turmaId ? 'active' : '' ?>">Todas as Turmas</a>
                                <?php foreach ($activeTurmas as $t): ?>
                                    <a href="?course_id=<?= $courseId ?>&turma_id=<?= $t['id'] ?>" class="media-filter-pill <?= $turmaId === (int)$t['id'] ? 'active' : '' ?>">
                                        <?= icon('users', 13) ?> <?= e($t['nome']) ?>
                                        <?php if ($t['code']): ?><span class="media-filter-pill__count"><?= e($t['code']) ?></span><?php endif; ?>
                                    </a>
                                <?php endforeach; ?>
                                <?php foreach ($archivedTurmas as $t): ?>
                                    <a href="?course_id=<?= $courseId ?>&turma_id=<?= $t['id'] ?>" class="media-filter-pill <?= $turmaId === (int)$t['id'] ? 'active' : '' ?>" style="opacity:.7">
                                        <?= icon('archive', 13) ?> <?= e($t['nome']) ?> (Arquivada)
                                    </a>
                                <?php endforeach; ?>
                            </div>
                        <?php endif; ?>
                    </div>
                <?php endif; ?>
            </div>
        </div>

        <!-- Tabela de Alunos e Certificados -->
        <div class="admin-card">
            <div class="admin-card__header">
                <h3>
                    <?= icon('award', 18) ?>
                    <?php if ($courseId): ?>
                        Alunos Matriculados — <?= e(array_column($courses, 'title', 'id')[$courseId] ?? '') ?>
                        <?php
                        $selectedTurma = null;
                        if ($turmaId) {
                            foreach ($turmas as $t) {
                                if ((int)$t['id'] === $turmaId) { $selectedTurma = $t; break; }
                            }
                        }
                        ?>
                        <?php if ($selectedTurma): ?>
                            <span class="badge badge--gold" style="margin-left:8px"><?= e($selectedTurma['nome']) ?> (<?= e($selectedTurma['code'] ?? 'S/C') ?>)</span>
                        <?php endif; ?>
                    <?php else: ?>
                        Todos os Alunos Matriculados (<?= count($students) ?>)
                    <?php endif; ?>
                </h3>

                <?php if ($courseId && $turmaId && isset($selectedTurma)): ?>
                    <a href="?course_id=<?= $courseId ?>&archive_turma=<?= $turmaId ?>" class="btn btn--outline btn--sm">
                        <?= $selectedTurma['is_archived'] ? icon('unlock', 14) . ' Desarquivar Turma' : icon('archive', 14) . ' Arquivar Turma' ?>
                    </a>
                <?php endif; ?>
            </div>

            <?php if (empty($students)): ?>
                <div style="padding:56px 24px;text-align:center;color:var(--admin-text-muted)">
                    Nenhum aluno matriculado <?= $courseId ? 'neste curso/turma.' : 'no sistema.' ?>
                </div>
            <?php else: ?>
                <div class="table-responsive">
                    <table class="admin-table" id="certTable">
                        <thead>
                            <tr>
                                <th>Aluno</th>
                                <?php if (!$courseId): ?><th>Curso</th><?php endif; ?>
                                <th>Turma</th>
                                <th>Status</th>
                                <th>Certificado / Autenticidade</th>
                                <th>Ações</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($students as $s):
                                $hasCert = isset($certificatesByEnrollment[$s['id']]);
                                $cert = $hasCert ? $certificatesByEnrollment[$s['id']] : null;
                                $parts = preg_split('/\s+/', trim($s['name'] ?: 'AL'));
                                $stInit = mb_strtoupper(mb_substr($parts[0], 0, 1) . (isset($parts[1]) ? mb_substr(end($parts), 0, 1) : ''));
                            ?>
                            <tr class="cert-student-row">
                                <td>
                                    <div class="user-cell">
                                        <div class="user-cell__avatar user-cell__avatar--round"><?= e($stInit) ?></div>
                                        <div class="user-cell__info">
                                            <div class="user-cell__name"><?= e($s['name']) ?></div>
                                            <div class="user-cell__sub"><?= e($s['email']) ?></div>
                                        </div>
                                    </div>
                                </td>
                                <?php if (!$courseId): ?>
                                    <td>
                                        <span style="font-weight:700;color:var(--admin-sidebar);font-size:.86rem">
                                            <?= e($s['course_title'] ?? 'Sem Curso') ?>
                                        </span>
                                    </td>
                                <?php endif; ?>
                                <td>
                                    <?php if ($s['turma_nome']): ?>
                                        <span class="badge badge--outline"><?= e($s['turma_nome']) ?></span>
                                    <?php else: ?>
                                        <span style="color:var(--admin-text-muted);font-size:.82rem">—</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <?php if ($s['status'] === 'concluido'): ?>
                                        <span class="badge badge--success">Concluído</span>
                                    <?php else: ?>
                                        <span class="badge badge--warning">Em Curso</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <?php if ($hasCert && $cert['file_path']): ?>
                                        <div style="display:flex;align-items:center;gap:8px;flex-wrap:wrap">
                                            <span class="badge badge--success"><?= icon('check-circle', 13) ?> Emitido</span>
                                            <code style="font-size:.73rem;background:#f1f5f9;padding:3px 7px;border-radius:6px;color:#334155"><?= e($cert['code']) ?></code>
                                            <a href="<?= e(imagem($cert['file_path'])) ?>" target="_blank" rel="noopener noreferrer" class="btn btn--ghost btn--sm" style="padding:5px 10px" title="Abrir PDF do Certificado">
                                                <?= icon('file-pdf', 14) ?> PDF
                                            </a>
                                        </div>
                                    <?php elseif ($hasCert): ?>
                                        <span class="badge badge--gold">Código: <?= e($cert['code']) ?></span>
                                    <?php else: ?>
                                        <span class="badge badge--muted">Não emitido</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <div style="display:flex;gap:6px;flex-wrap:wrap">
                                        <?php if ($hasCert): ?>
                                            <a href="?course_id=<?= $courseId ?>&turma_id=<?= $turmaId ?>&delete_cert=<?= $cert['id'] ?>"
                                               class="btn btn--danger btn--sm"
                                               onclick="return confirm('Excluir certificado de <?= e(addslashes($s['name'])) ?>?')"
                                               title="Remover Certificado">
                                                <?= icon('trash', 14) ?> Remover
                                            </a>
                                        <?php else: ?>
                                            <button type="button" class="btn btn--gold btn--sm" onclick="openUploadModal(<?= (int)$s['id'] ?>, <?= htmlspecialchars(json_encode($s['name']), ENT_QUOTES) ?>, <?= (int)$s['course_id'] ?>)">
                                                <?= icon('upload-cloud', 14) ?> Anexar PDF
                                            </button>
                                        <?php endif; ?>
                                    </div>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </div>
    </main>
</div>

<!-- Upload Modal -->
<div id="uploadModal" style="display:none; position:fixed; inset:0; background:rgba(15,23,42,0.65); align-items:center; justify-content:center; z-index:1000; backdrop-filter:blur(4px)">
    <div class="admin-card" style="width:92%; max-width:480px; border-radius:20px; overflow:hidden">
        <div class="admin-card__header">
            <h3><?= icon('award', 18) ?> Emitir / Anexar Certificado</h3>
            <button type="button" class="btn btn--ghost btn--sm" onclick="closeUploadModal()">&times;</button>
        </div>
        <div class="admin-card__body">
            <p style="color:var(--admin-text-muted); font-size:.9rem; margin:0 0 18px">
                Aluno selecionado: <strong id="uploadStudentName" style="color:var(--admin-text)"></strong>
            </p>
            <form method="POST" enctype="multipart/form-data" class="form">
                <input type="hidden" name="csrf_token" value="<?= csrfToken() ?>">
                <input type="hidden" name="enrollment_id" id="uploadEnrollmentId">
                <input type="hidden" name="turma_id" value="<?= $turmaId ?>">
                <input type="hidden" name="course_id" id="uploadCourseId" value="<?= $courseId ?>">

                <div class="form__group">
                    <label class="form__label">Arquivo PDF do Certificado *</label>
                    <input type="file" name="cert_file" class="form__input" accept=".pdf,application/pdf" required>
                    <span class="form__help">Apenas formato PDF (máx. 50MB). O código de autenticidade será gerado automaticamente.</span>
                </div>

                <div style="display:flex; gap:10px; margin-top:20px">
                    <button type="submit" name="upload_cert" class="btn btn--primary" style="flex:1"><?= icon('save', 16) ?> Emitir Certificado</button>
                    <button type="button" class="btn btn--outline" onclick="closeUploadModal()">Cancelar</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
function openUploadModal(enrollmentId, studentName, courseId) {
    document.getElementById('uploadEnrollmentId').value = enrollmentId;
    document.getElementById('uploadStudentName').textContent = studentName;
    if (courseId) {
        document.getElementById('uploadCourseId').value = courseId;
    }
    document.getElementById('uploadModal').style.display = 'flex';
}
function closeUploadModal() {
    document.getElementById('uploadModal').style.display = 'none';
}
document.getElementById('uploadModal')?.addEventListener('click', (e) => {
    if (e.target === document.getElementById('uploadModal')) closeUploadModal();
});
function filterCertStudents() {
    var q = (document.getElementById('certStudentSearch')?.value || '').toLowerCase().trim();
    document.querySelectorAll('#certTable .cert-student-row').forEach(function(row) {
        var text = (row.textContent || '').toLowerCase();
        row.style.display = (!q || text.indexOf(q) !== -1) ? '' : 'none';
    });
}
</script>

<?php require_once __DIR__ . '/../../includes/footer_admin.php'; ?>
