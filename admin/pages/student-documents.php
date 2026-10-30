<?php
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../config/app.php';
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/helpers.php';
require_once __DIR__ . '/../../includes/media.php';
requirePermission('documents');

$db = db();
$courseId = (int)($_GET['course_id'] ?? 0);
$action = $_POST['action'] ?? '';

// Handle document upload
if ($action === 'upload_document' && isset($_POST['enrollment_id'])) {
    if (!verifyCsrf($_POST['csrf_token'] ?? '')) {
        redirect("student-documents.php?course_id=$courseId&error=token");
    }
    $enrollmentId = (int)$_POST['enrollment_id'];
    $type = $_POST['doc_type'] ?? 'servico';
    $title = trim($_POST['title'] ?? '');
    if ($title === '') {
        redirect("student-documents.php?course_id=$courseId&error=title");
    }
    $notes = trim($_POST['notes'] ?? '');

    $fileId = null;
    if (isset($_FILES['document_file']) && $_FILES['document_file']['error'] === UPLOAD_ERR_OK) {
        $upload = uploadFile($_FILES['document_file'], 'document');
        if ($upload['success']) {
            $fileId = $upload['id'];
        } else {
            redirect("student-documents.php?course_id=$courseId&error=upload");
        }
    }

    $stmt = $db->prepare("INSERT INTO student_documents (enrollment_id, type, title, notes, file_id, created_by) VALUES (?, ?, ?, ?, ?, ?)");
    $stmt->execute([$enrollmentId, $type, $title, $notes, $fileId, $_SESSION['admin_id']]);
    redirect("student-documents.php?course_id=$courseId&success=1");
}

// Handle delete
if ($action === 'delete_document' && isset($_POST['doc_id'])) {
    if (!verifyCsrf($_POST['csrf_token'] ?? '')) {
        redirect("student-documents.php?course_id=$courseId&error=token");
    }
    $docId = (int)$_POST['doc_id'];
    $db->prepare("DELETE FROM student_documents WHERE id = ?")->execute([$docId]);
    redirect("student-documents.php?course_id=$courseId&success=del");
}

$pageTitle = $courseId ? 'Documentos da Turma' : 'Documentos de Alunos';
require_once __DIR__ . '/../../includes/header_admin.php';
?>

<div class="admin-wrapper">
    <?php require_once __DIR__ . '/../includes/sidebar.php'; ?>
    <main class="admin-main">
        <div class="admin-main__header">
            <div>
                <h1 class="admin-main__title"><?= icon('file-text', 26) ?> <?= $courseId ? 'Documentos da Turma' : 'Documentos de Alunos' ?></h1>
                <p class="admin-main__subtitle">Emita e gerencie declarações de participação, atestados e certificados de serviço por estudante.</p>
            </div>
            <?php if ($courseId): ?>
                <a href="student-documents.php" class="btn btn--outline btn--sm"><?= icon('arrow-left', 15) ?> Voltar para Cursos</a>
            <?php endif; ?>
        </div>

        <?php if (isset($_GET['success'])): ?>
            <div class="alert alert--success animate">
                <?= icon('check-circle', 18) ?> <?= $_GET['success'] === 'del' ? 'Documento removido com sucesso!' : 'Documento anexado ao aluno com sucesso!' ?>
            </div>
        <?php elseif (isset($_GET['error'])): ?>
            <div class="alert alert--danger animate">
                <?= icon('alert-triangle', 18) ?>
                <?php
                $msgs = ['token' => 'Token inválido.', 'title' => 'Informe o título do documento.', 'upload' => 'Erro no upload do arquivo.'];
                echo $msgs[$_GET['error']] ?? 'Erro ao processar documento.';
                ?>
            </div>
        <?php endif; ?>

        <?php if ($courseId): ?>
            <?php
            $course = $db->prepare("SELECT * FROM courses WHERE id = ?");
            $course->execute([$courseId]);
            $course = $course->fetch();
            if (!$course) {
                echo '<div class="alert alert--danger">Curso não encontrado.</div></main></div>';
                require_once __DIR__ . '/../../includes/footer_admin.php';
                exit;
            }

            $enrollments = $db->prepare("
                SELECT e.*, COALESCE(u.name, e.name) AS student_name, COALESCE(u.email, e.email) AS student_email
                FROM enrollments e
                LEFT JOIN users u ON u.id = e.user_id
                WHERE e.course_id = ?
                ORDER BY student_name ASC
            ");
            $enrollments->execute([$courseId]);
            $enrollments = $enrollments->fetchAll();

            $enrollmentIds = array_column($enrollments, 'id');
            $docs = [];
            $totalDocsInCourse = 0;
            if (!empty($enrollmentIds)) {
                $placeholders = implode(',', array_fill(0, count($enrollmentIds), '?'));
                $stmt = $db->prepare("
                    SELECT sd.*, m.filename, m.original_name, m.mime_type, m.path AS file_path
                    FROM student_documents sd
                    LEFT JOIN media m ON m.id = sd.file_id
                    WHERE sd.enrollment_id IN ($placeholders)
                    ORDER BY sd.created_at DESC
                ");
                $stmt->execute($enrollmentIds);
                foreach ($stmt->fetchAll() as $d) {
                    $docs[$d['enrollment_id']][] = $d;
                    $totalDocsInCourse++;
                }
            }
            ?>

            <div class="admin-kpi-strip">
                <div class="admin-kpi-card">
                    <div class="admin-kpi-card__icon"><?= icon('graduation-cap', 24) ?></div>
                    <div>
                        <div class="admin-kpi-card__val" style="font-size:1.1rem"><?= e($course['title']) ?></div>
                        <div class="admin-kpi-card__label">Curso Selecionado</div>
                    </div>
                </div>
                <div class="admin-kpi-card">
                    <div class="admin-kpi-card__icon admin-kpi-card__icon--blue"><?= icon('users', 24) ?></div>
                    <div>
                        <div class="admin-kpi-card__val"><?= count($enrollments) ?></div>
                        <div class="admin-kpi-card__label">Alunos Matriculados</div>
                    </div>
                </div>
                <div class="admin-kpi-card">
                    <div class="admin-kpi-card__icon admin-kpi-card__icon--gold"><?= icon('file-text', 24) ?></div>
                    <div>
                        <div class="admin-kpi-card__val"><?= $totalDocsInCourse ?></div>
                        <div class="admin-kpi-card__label">Documentos Anexados</div>
                    </div>
                </div>
            </div>

            <?php if (empty($enrollments)): ?>
                <div class="admin-card" style="text-align:center;padding:60px 32px">
                    <div style="color:var(--gold);margin-bottom:14px"><?= icon('users', 48) ?></div>
                    <h3 style="color:var(--brown-dark);margin-bottom:8px">Nenhum aluno matriculado neste curso</h3>
                    <p style="color:var(--admin-text-muted)">Assim que houver matrículas, você poderá emitir declarações e documentos aqui.</p>
                </div>
            <?php else: ?>
                <div class="admin-card" style="margin-bottom:20px">
                    <div class="admin-card__body" style="padding:14px 20px">
                        <div style="position:relative">
                            <span style="position:absolute;left:12px;top:50%;transform:translateY(-50%);color:var(--admin-text-muted);pointer-events:none"><?= icon('search', 16) ?></span>
                            <input type="search" id="studentDocSearch" class="form__input" placeholder="Buscar aluno por nome ou e-mail..." style="padding-left:38px" oninput="filterStudentDocCards()">
                        </div>
                    </div>
                </div>

                <?php foreach ($enrollments as $enr):
                    $stName = trim($enr['student_name'] ?: 'Aluno');
                    $parts = preg_split('/\s+/', $stName);
                    $stInit = mb_strtoupper(mb_substr($parts[0], 0, 1) . (isset($parts[1]) ? mb_substr(end($parts), 0, 1) : ''));
                    $studentDocs = $docs[$enr['id']] ?? [];
                ?>
                    <div class="admin-card student-doc-card animate" style="margin-bottom:18px">
                        <div class="admin-card__header">
                            <div class="user-cell">
                                <div class="user-cell__avatar user-cell__avatar--round"><?= e($stInit) ?></div>
                                <div class="user-cell__info">
                                    <div class="user-cell__name"><?= e($stName) ?></div>
                                    <div class="user-cell__sub"><?= e($enr['student_email']) ?></div>
                                </div>
                            </div>
                            <div style="display:flex;align-items:center;gap:10px;flex-wrap:wrap">
                                <span class="badge badge--<?= $enr['status'] === 'concluido' ? 'success' : 'warning' ?>">
                                    <?= $enr['status'] === 'concluido' ? 'Concluído' : 'Em Andamento' ?>
                                </span>
                                <span class="badge badge--outline"><?= count($studentDocs) ?> doc(s)</span>
                                <button type="button" class="btn btn--gold btn--sm" onclick="openDocModal(<?= (int)$enr['id'] ?>, <?= htmlspecialchars(json_encode($stName), ENT_QUOTES) ?>)">
                                    <?= icon('plus', 14) ?> Anexar Documento
                                </button>
                            </div>
                        </div>

                        <?php if (!empty($studentDocs)): ?>
                            <div class="table-responsive">
                                <table class="admin-table">
                                    <thead>
                                        <tr>
                                            <th>Tipo</th>
                                            <th>Título / Finalidade</th>
                                            <th>Observações</th>
                                            <th>Arquivo</th>
                                            <th>Data</th>
                                            <th>Ações</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($studentDocs as $doc): ?>
                                            <tr>
                                                <td>
                                                    <span class="badge badge--<?= $doc['type'] === 'servico' ? 'info' : 'gold' ?>">
                                                        <?= $doc['type'] === 'servico' ? 'Certificado de Serviço' : 'Declaração' ?>
                                                    </span>
                                                </td>
                                                <td><strong><?= e($doc['title']) ?></strong></td>
                                                <td style="font-size:.82rem;color:var(--admin-text-muted)"><?= e($doc['notes'] ?: '—') ?></td>
                                                <td>
                                                    <?php if ($doc['file_id'] && !empty($doc['file_path'])): ?>
                                                        <a href="<?= e(imagem($doc['file_path'])) ?>" target="_blank" rel="noopener noreferrer" class="btn btn--ghost btn--sm" title="Abrir Arquivo">
                                                            <?= icon('file-text', 14) ?> Abrir
                                                        </a>
                                                    <?php else: ?>
                                                        <span style="color:var(--admin-text-muted)">—</span>
                                                    <?php endif; ?>
                                                </td>
                                                <td style="font-size:.82rem;color:var(--admin-text-muted)"><?= date('d/m/Y', strtotime($doc['created_at'])) ?></td>
                                                <td>
                                                    <form method="POST" onsubmit="return confirm('Excluir este documento?')" style="display:inline">
                                                        <input type="hidden" name="csrf_token" value="<?= csrfToken() ?>">
                                                        <input type="hidden" name="action" value="delete_document">
                                                        <input type="hidden" name="doc_id" value="<?= (int)$doc['id'] ?>">
                                                        <button type="submit" class="btn btn--danger btn--sm" title="Excluir"><?= icon('trash', 14) ?></button>
                                                    </form>
                                                </td>
                                            </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                        <?php else: ?>
                            <div style="padding:14px 24px;font-size:.84rem;color:var(--admin-text-muted)">
                                Nenhum documento anexado para este aluno ainda.
                            </div>
                        <?php endif; ?>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>

        <?php else: ?>
            <?php
            $courses = $db->query("
                SELECT c.*, m.path AS thumb_path,
                       COUNT(DISTINCT e.id) AS enrollment_count,
                       COUNT(DISTINCT sd.id) AS doc_count
                FROM courses c
                LEFT JOIN media m ON m.id = c.thumbnail_id
                LEFT JOIN enrollments e ON e.course_id = c.id
                LEFT JOIN student_documents sd ON sd.enrollment_id = e.id
                GROUP BY c.id
                ORDER BY c.title ASC
            ")->fetchAll();
            ?>
            <div class="course-builder-grid">
                <?php foreach ($courses as $c): ?>
                    <a href="student-documents.php?course_id=<?= $c['id'] ?>" class="course-builder-card animate" style="text-decoration:none;color:inherit">
                        <div class="course-builder-card__banner" style="height:105px">
                            <?php if (!empty($c['thumb_path']) && imagemExiste($c['thumb_path'])): ?>
                                <img src="<?= e(imagem($c['thumb_path'])) ?>" alt="">
                            <?php endif; ?>
                            <div class="course-builder-card__badges">
                                <span class="badge badge--gold"><?= icon('file-text', 12) ?> Documentação</span>
                                <?= statusLabel($c['status']) ?>
                            </div>
                        </div>
                        <div class="course-builder-card__body">
                            <div>
                                <h3 class="course-builder-card__title"><?= e($c['title']) ?></h3>
                                <p style="font-size:.8rem;color:var(--admin-text-muted);margin:0">Clique para gerenciar declarações e documentos dos alunos desta turma.</p>
                            </div>
                            <div class="course-builder-card__metrics" style="grid-template-columns:1fr 1fr">
                                <div>
                                    <div class="course-builder-card__metric-val"><?= (int)$c['enrollment_count'] ?></div>
                                    <div class="course-builder-card__metric-lbl">Matriculados</div>
                                </div>
                                <div>
                                    <div class="course-builder-card__metric-val"><?= (int)$c['doc_count'] ?></div>
                                    <div class="course-builder-card__metric-lbl">Documentos</div>
                                </div>
                            </div>
                        </div>
                    </a>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </main>
</div>

<!-- Modal Upload Documento -->
<div id="modal-doc" class="admin-modal" style="display:none;position:fixed;inset:0;background:rgba(15,23,42,0.65);align-items:center;justify-content:center;z-index:1000;backdrop-filter:blur(4px)">
    <div class="admin-card" style="width:92%;max-width:520px;border-radius:20px;overflow:hidden">
        <div class="admin-card__header">
            <h3><?= icon('file-text', 18) ?> Anexar Documento ao Aluno</h3>
            <button type="button" class="btn btn--ghost btn--sm" onclick="closeDocModal()">&times;</button>
        </div>
        <div class="admin-card__body">
            <p style="font-size:.88rem;color:var(--admin-text-muted);margin:0 0 16px">
                Estudante: <strong id="doc-student-name" style="color:var(--admin-text)"></strong>
            </p>
            <form action="" method="POST" enctype="multipart/form-data" class="form">
                <input type="hidden" name="csrf_token" value="<?= csrfToken() ?>">
                <input type="hidden" name="action" value="upload_document">
                <input type="hidden" name="enrollment_id" id="doc-enrollment-id">

                <div class="form__group">
                    <label class="form__label">Tipo de Documento</label>
                    <select name="doc_type" class="form__select" required>
                        <option value="servico">Certificado de Serviço / Monitoria</option>
                        <option value="declaracao">Declaração de Matrícula / Participação</option>
                    </select>
                </div>

                <div class="form__group">
                    <label class="form__label">Título / Assunto *</label>
                    <input type="text" name="title" class="form__input" required placeholder="Ex: Declaração de Participação — Turma 2026">
                </div>

                <div class="form__group">
                    <label class="form__label">Arquivo (PDF, Word)</label>
                    <input type="file" name="document_file" class="form__input" accept=".pdf,.doc,.docx">
                </div>

                <div class="form__group">
                    <label class="form__label">Observações (Opcional)</label>
                    <textarea name="notes" class="form__textarea" rows="3" style="min-height:80px" placeholder="Informações complementares sobre o documento..."></textarea>
                </div>

                <div style="display:flex;gap:10px;margin-top:20px">
                    <button type="submit" class="btn btn--primary" style="flex:1"><?= icon('save', 16) ?> Salvar Documento</button>
                    <button type="button" class="btn btn--outline" onclick="closeDocModal()">Cancelar</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
function openDocModal(enrollmentId, studentName) {
    document.getElementById('doc-enrollment-id').value = enrollmentId;
    var nameEl = document.getElementById('doc-student-name');
    if (nameEl) nameEl.textContent = studentName || '';
    document.getElementById('modal-doc').style.display = 'flex';
}
function closeDocModal() {
    document.getElementById('modal-doc').style.display = 'none';
}
window.onclick = function(event) {
    if (event.target.classList.contains('admin-modal')) {
        event.target.style.display = 'none';
    }
};
function filterStudentDocCards() {
    var q = (document.getElementById('studentDocSearch')?.value || '').toLowerCase().trim();
    document.querySelectorAll('.student-doc-card').forEach(function(card) {
        var text = (card.textContent || '').toLowerCase();
        card.style.display = (!q || text.indexOf(q) !== -1) ? '' : 'none';
    });
}
</script>

<?php require_once __DIR__ . '/../../includes/footer_admin.php'; ?>
