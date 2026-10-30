<?php
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../config/app.php';
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/helpers.php';
require_once __DIR__ . '/../../includes/media.php';
requirePermission('materials');

$db = db();
$lessonId = (int)($_GET['lesson_id'] ?? 0);
$moduleId = (int)($_GET['module_id'] ?? 0);

if (!$lessonId && !$moduleId) redirect('course-builder.php');

$targetTitle = '';
$courseId = 0;

if ($lessonId) {
    $lesson = $db->prepare("SELECT l.title, m.course_id FROM lessons l JOIN modules m ON m.id = l.module_id WHERE l.id = ?");
    $lesson->execute([$lessonId]);
    $res = $lesson->fetch();
    $targetTitle = 'Aula: ' . ($res['title'] ?? 'N/A');
    $courseId = (int)($res['course_id'] ?? 0);
} else {
    $module = $db->prepare("SELECT title, course_id FROM modules WHERE id = ?");
    $module->execute([$moduleId]);
    $res = $module->fetch();
    $targetTitle = 'Módulo: ' . ($res['title'] ?? 'N/A');
    $courseId = (int)($res['course_id'] ?? 0);
}

if (!$courseId) redirect('course-builder.php');

$backQuery = $lessonId ? "lesson_id=$lessonId" : "module_id=$moduleId";
$msg = null;
$err = null;

// Handle Material Deletion
if (isset($_GET['delete'])) {
    if (!verifyCsrf($_GET['csrf_token'] ?? '')) {
        header("Location: material-form.php?$backQuery&error=token");
        exit;
    }
    $db->prepare("DELETE FROM materials WHERE id = ?")->execute([(int)$_GET['delete']]);
    header("Location: material-form.php?$backQuery&deleted=1");
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifyCsrf($_POST['csrf_token'] ?? '')) {
        $err = 'Token de segurança inválido.';
    } else {
        $title = trim($_POST['title'] ?? '');
        $desc = trim($_POST['description'] ?? '');
        $type = $_POST['type'] ?? 'apostila';
        $fileId = (int)($_POST['existing_file_id'] ?? 0) ?: null;

        if (!$fileId && isset($_FILES['file']) && $_FILES['file']['error'] === UPLOAD_ERR_OK) {
            $upload = uploadFile($_FILES['file'], 'document');
            if ($upload['success']) {
                $fileId = (int)$upload['id'];
                if ($title === '') {
                    $title = pathinfo($_FILES['file']['name'], PATHINFO_FILENAME);
                }
            } else {
                $err = $upload['message'];
            }
        }

        if (!$err && ($fileId || !empty($title))) {
            $stmt = $db->prepare("INSERT INTO materials (title, description, type, course_id, lesson_id, module_id, file_id) VALUES (?, ?, ?, ?, ?, ?, ?)");
            $stmt->execute([$title, $desc, $type, $courseId, $lessonId ?: null, $moduleId ?: null, $fileId]);
            $msg = "Material anexado com sucesso!";
        } elseif (!$err) {
            $err = "Selecione um arquivo ou escolha um existente da biblioteca.";
        }
    }
}

$where = $lessonId ? "m.lesson_id = ?" : "m.module_id = ?";
$materials = $db->prepare("SELECT m.*, med.path, med.original_name FROM materials m LEFT JOIN media med ON med.id = m.file_id WHERE $where ORDER BY m.id DESC");
$materials->execute([$lessonId ?: $moduleId]);
$materials = $materials->fetchAll();

$libraryDocs = $db->query("SELECT id, path, original_name, filename FROM media WHERE type IN ('document', 'image') ORDER BY created_at DESC LIMIT 80")->fetchAll();

$pageTitle = 'Materiais - ' . $targetTitle;
require_once __DIR__ . '/../../includes/header_admin.php';
?>

<div class="admin-wrapper">
    <?php require_once __DIR__ . '/../includes/sidebar.php'; ?>
    <main class="admin-main">
        <div class="admin-main__header" style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:12px">
            <div>
                <h1 class="admin-main__title">Materiais de Apoio</h1>
                <p class="admin-main__subtitle"><?= e($targetTitle) ?></p>
            </div>
            <a href="<?= APP_URL ?>/admin/pages/course-content.php?id=<?= $courseId ?>" class="btn btn--outline">
                <?= icon('arrow-left', 16) ?> Voltar ao Criador de Aulas
            </a>
        </div>

        <?php if ($msg || isset($_GET['deleted'])): ?>
            <div class="alert alert--success"><?= e($msg ?? 'Material removido com sucesso!') ?></div>
        <?php endif; ?>
        <?php if ($err): ?>
            <div class="alert alert--error"><?= e($err) ?></div>
        <?php endif; ?>

        <div class="material-form-grid">
            <div class="admin-card animate">
                <div class="admin-card__header">
                    <h3>Arquivos Anexados</h3>
                    <span class="badge badge--resolved"><?= count($materials) ?></span>
                </div>
                <div class="admin-table-container">
                    <table class="admin-table">
                        <thead><tr><th>Tipo</th><th>Título</th><th>Arquivo</th><th>Ações</th></tr></thead>
                        <tbody>
                            <?php if (empty($materials)): ?>
                                <tr><td colspan="4" style="text-align:center;padding:48px;color:var(--admin-text-muted)">Nenhum material anexado ainda.</td></tr>
                            <?php else: ?>
                                <?php foreach ($materials as $m): ?>
                                    <tr>
                                        <td><span class="badge badge--pending"><?= e(ucfirst($m['type'])) ?></span></td>
                                        <td>
                                            <strong><?= e($m['title']) ?></strong>
                                            <?php if (!empty($m['description'])): ?>
                                                <div style="font-size:.78rem;color:var(--admin-text-muted)"><?= e($m['description']) ?></div>
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <?php if (!empty($m['path'])): ?>
                                                <a href="<?= imagem($m['path']) ?>" target="_blank" rel="noopener" style="color:var(--teal);font-weight:600;font-size:.82rem">
                                                    <?= e($m['original_name'] ?: $m['path']) ?>
                                                </a>
                                            <?php else: ?>
                                                <small style="color:var(--admin-text-muted)">—</small>
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <a href="?<?= $backQuery ?>&delete=<?= (int)$m['id'] ?>&csrf_token=<?= csrfToken() ?>" class="action-btn text-danger" onclick="return confirm('Excluir este material?')" title="Excluir"><?= icon('trash-2', 17) ?></a>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>

            <div class="admin-card animate">
                <div class="admin-card__header">
                    <h3>Anexar Novo Material</h3>
                </div>
                <form action="" method="POST" enctype="multipart/form-data" style="padding:24px;display:flex;flex-direction:column;gap:16px">
                    <input type="hidden" name="csrf_token" value="<?= csrfToken() ?>">
                    <div class="form__group">
                        <label class="form__label">Título do Material *</label>
                        <input type="text" name="title" id="matTitle" class="form__input" required placeholder="Ex: Apostila Prática da Aula">
                    </div>
                    <div class="form__group">
                        <label class="form__label">Tipo de Material</label>
                        <select name="type" class="form__input">
                            <option value="apostila">Apostila (PDF/Doc)</option>
                            <option value="manual">Manual</option>
                            <option value="slides">Slides</option>
                            <option value="exercicios">Exercícios</option>
                            <option value="simulado">Simulado</option>
                            <option value="revisao">Revisão</option>
                            <option value="outro">Outro</option>
                        </select>
                    </div>
                    <div class="form__group">
                        <label class="form__label">Descrição Opcional</label>
                        <textarea name="description" class="form__input" rows="2"></textarea>
                    </div>
                    <div class="form__group">
                        <label class="form__label">Enviar Novo Arquivo</label>
                        <input type="file" name="file" class="form__input" accept=".pdf,.doc,.docx,.ppt,.pptx,.zip,.rar,.xls,.xlsx,image/*">
                        <small style="color:var(--admin-text-muted);font-size:.75rem">PDF, DOCX, PPTX, ZIP ou Imagem (Máx 20MB)</small>
                    </div>
                    <?php if (!empty($libraryDocs)): ?>
                    <div class="form__group">
                        <label class="form__label">Ou Reutilizar Arquivo já Enviado</label>
                        <select name="existing_file_id" class="form__input" onchange="if(this.value && !document.getElementById('matTitle').value){ document.getElementById('matTitle').value = this.options[this.selectedIndex].dataset.label || ''; }">
                            <option value="">— Nenhum (usar upload acima) —</option>
                            <?php foreach ($libraryDocs as $doc): ?>
                                <option value="<?= (int)$doc['id'] ?>" data-label="<?= e(pathinfo($doc['original_name'] ?: $doc['filename'], PATHINFO_FILENAME)) ?>">
                                    <?= e($doc['original_name'] ?: $doc['filename']) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <?php endif; ?>
                    <button type="submit" class="btn btn--primary btn--block" style="padding:14px; margin-top:4px">
                        <?= icon('upload-cloud', 18) ?> Salvar e Anexar Material
                    </button>
                </form>
            </div>
        </div>
    </main>
</div>

<?php require_once __DIR__ . '/../../includes/footer_admin.php'; ?>
