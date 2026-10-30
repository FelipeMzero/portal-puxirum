<?php
ob_start();
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../config/app.php';
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/helpers.php';
requirePermission('courses');

$db = db();
$courseId = (int)($_GET['id'] ?? $_POST['course_id'] ?? 0);

// ── Deletions (POST forms) ───────────────────────────────────────────────────
$delMod = isset($_POST['delete_module_id']) ? (int)$_POST['delete_module_id'] : 0;
$delLes = isset($_POST['delete_lesson_id']) ? (int)$_POST['delete_lesson_id'] : 0;

if ($delMod > 0 || $delLes > 0) {
    if (!verifyCsrf($_POST['csrf_token'] ?? '')) {
        ob_end_clean();
        header("Location: course-content.php?id=$courseId&error=" . urlencode('Token de segurança inválido.'));
        exit;
    }
    try {
        if ($delMod > 0) {
            $stmt = $db->prepare("DELETE FROM modules WHERE id = ?");
            $stmt->execute([$delMod]);
            if ($stmt->rowCount() === 0) throw new Exception("Módulo ID=$delMod não encontrado.");
            $type = "module";
        } else {
            $stmt = $db->prepare("DELETE FROM lessons WHERE id = ?");
            $stmt->execute([$delLes]);
            if ($stmt->rowCount() === 0) throw new Exception("Aula ID=$delLes não encontrada.");
            $type = "lesson";
        }
        ob_end_clean();
        header("Location: course-content.php?id=$courseId&deleted=$type");
        exit;
    } catch (Exception $e) {
        ob_end_clean();
        header("Location: course-content.php?id=$courseId&error=" . urlencode($e->getMessage()));
        exit;
    }
}

if (!$courseId) redirect('course-builder.php');

// Auto-migration: add description column
try {
    $db->query("SELECT description FROM modules LIMIT 1");
} catch (PDOException $e) {
    $db->exec("ALTER TABLE modules ADD COLUMN description TEXT DEFAULT NULL AFTER title");
}

$course = $db->prepare("SELECT * FROM courses WHERE id = ?");
$course->execute([$courseId]);
$course = $course->fetch();

if (!$course) redirect('course-builder.php');

// Handle Module Actions
if (isset($_POST['action'])) {
    if (!verifyCsrf($_POST['csrf_token'] ?? '')) {
        redirect("course-content.php?id=$courseId&error=" . urlencode('Token de segurança inválido.'));
    }
    if ($_POST['action'] === 'add_module') {
        $title = trim($_POST['title'] ?? '');
        $order = (int)($_POST['sort_order'] ?? 0);
        if ($order <= 0) {
            $maxStmt = $db->prepare("SELECT COALESCE(MAX(sort_order), 0) + 1 FROM modules WHERE course_id = ?");
            $maxStmt->execute([$courseId]);
            $order = (int)$maxStmt->fetchColumn();
        }
        $description = trim($_POST['description'] ?? '');
        $stmt = $db->prepare("INSERT INTO modules (course_id, title, description, sort_order) VALUES (?, ?, ?, ?)");
        $stmt->execute([$courseId, $title, $description, $order]);
        redirect("course-content.php?id=$courseId&success=1");
    } elseif ($_POST['action'] === 'edit_module') {
        $modId = (int)$_POST['module_id'];
        $title = trim($_POST['title'] ?? '');
        $order = (int)($_POST['sort_order'] ?? 0);
        $description = trim($_POST['description'] ?? '');
        $db->prepare("UPDATE modules SET title = ?, description = ?, sort_order = ? WHERE id = ?")->execute([$title, $description, $order, $modId]);
        redirect("course-content.php?id=$courseId&success=1");
    }
}

// Handle Lesson Actions
if (isset($_POST['action']) && ($_POST['action'] === 'add_lesson' || $_POST['action'] === 'edit_lesson')) {
    $modId = (int)$_POST['module_id_target'];
    $title = trim($_POST['title'] ?? '');
    $content = trim($_POST['content'] ?? '');
    $order = (int)($_POST['sort_order'] ?? 0);
    $video = trim($_POST['video_url'] ?? '');
    $existingVideoPath = trim($_POST['existing_video_path'] ?? '');
    if ($existingVideoPath !== '') {
        $video = $existingVideoPath;
    }

    // Handle Video Upload
    if (isset($_FILES['video_file']) && $_FILES['video_file']['error'] === 0) {
        $allowedMimes = ['video/mp4', 'video/webm', 'video/ogg'];
        $mime = mime_content_type($_FILES['video_file']['tmp_name']);
        if (in_array($mime, $allowedMimes, true)) {
            $extMap = ['video/mp4' => 'mp4', 'video/webm' => 'webm', 'video/ogg' => 'ogg'];
            $ext = $extMap[$mime] ?? 'mp4';
            $newName = bin2hex(random_bytes(16)) . '.' . $ext;
            $destFile = __DIR__ . '/../../imagens/' . $newName;
            if (move_uploaded_file($_FILES['video_file']['tmp_name'], $destFile)) {
                $video = $newName;
                try {
                    $origName = basename($_FILES['video_file']['name'] ?? $newName);
                    $sizeBytes = filesize($destFile) ?: 0;
                    $db->prepare("INSERT INTO media (filename, original_name, mime_type, type, size_bytes, path, uploaded_by) VALUES (?, ?, ?, 'video', ?, ?, ?)")
                       ->execute([$newName, $origName, $mime, $sizeBytes, $newName, $_SESSION['admin_id'] ?? null]);
                } catch (Throwable $e) {}
            }
        }
    }

    if ($_POST['action'] === 'add_lesson') {
        if ($order <= 0) {
            $maxLes = $db->prepare("SELECT COALESCE(MAX(sort_order), 0) + 1 FROM lessons WHERE module_id = ?");
            $maxLes->execute([$modId]);
            $order = (int)$maxLes->fetchColumn();
        }
        $stmt = $db->prepare("INSERT INTO lessons (module_id, title, video_url, content, sort_order) VALUES (?, ?, ?, ?, ?)");
        $stmt->execute([$modId, $title, $video, $content, $order]);
    } else {
        $lessonId = (int)$_POST['lesson_id'];
        $stmt = $db->prepare("UPDATE lessons SET title = ?, video_url = ?, content = ?, sort_order = ? WHERE id = ?");
        $stmt->execute([$title, $video, $content, $order, $lessonId]);
    }
    redirect("course-content.php?id=$courseId&success=1");
}

$existingVideos = [];
try {
    $existingVideos = $db->query("SELECT id, path, original_name, filename FROM media WHERE type = 'video' ORDER BY created_at DESC")->fetchAll();
} catch (Throwable $e) {}

$modules = $db->prepare("SELECT * FROM modules WHERE course_id = ? ORDER BY sort_order ASC, id ASC");
$modules->execute([$courseId]);
$modules = $modules->fetchAll();

foreach ($modules as $i => $mod) {
    $les = $db->prepare("SELECT * FROM lessons WHERE module_id = ? ORDER BY sort_order ASC");
    $les->execute([$mod['id']]);
    $modules[$i]['lessons'] = $les->fetchAll();
}

$pageTitle = 'Conteúdo: ' . $course['title'];
require_once __DIR__ . '/../../includes/header_admin.php';
?>

<div class="admin-wrapper">
    <?php require_once __DIR__ . '/../includes/sidebar.php'; ?>
    <main class="admin-main">
        <div class="admin-main__header">
            <div>
                <h1 class="admin-main__title"><?= e($course['title']) ?></h1>
                <p class="admin-main__subtitle">Gestão de Módulos e Aulas</p>
            </div>
            <button class="btn btn--gold" onclick="openModuleModal()">
                <?= icon('plus', 16) ?> Novo Módulo
            </button>
        </div>

        <?php if (isset($_GET['success'])): ?>
            <div class="alert alert--success animate" style="margin-bottom:24px">
                <?= icon('check-circle', 18) ?> Alteração salva com sucesso!
            </div>
        <?php endif; ?>

        <?php if (isset($_GET['deleted'])): ?>
            <div class="alert alert--success animate">
                <?= icon('trash-2', 18) ?> 
                <?= $_GET['deleted'] === 'module' ? 'Módulo removido com sucesso!' : 'Aula removida com sucesso!' ?>
            </div>
        <?php endif; ?>

        <?php if (isset($_GET['error'])): ?>
            <div class="alert alert--error animate" style="margin-bottom:24px">
                <?= icon('x-circle', 18) ?> <?= e($_GET['error']) ?>
            </div>
        <?php endif; ?>

        <div class="builder-content">
            <?php if (empty($modules)): ?>
                <div class="builder-empty animate">
                    <div style="width:80px; height:80px; background:#fffaf0; color:var(--gold); border-radius:50%; display:flex; align-items:center; justify-content:center; margin:0 auto 24px">
                        <?= icon('layers', 40) ?>
                    </div>
                    <h3 style="color:var(--brown-dark); margin-bottom:8px">Nenhum módulo criado</h3>
                    <p style="color:var(--admin-text-muted); max-width:300px; margin:0 auto 24px">Comece a estruturar seu curso adicionando o primeiro módulo de ensino.</p>
                    <button class="btn btn--gold" onclick="openModuleModal()">Criar Primeiro Módulo</button>
                </div>
            <?php else: ?>
                <?php foreach ($modules as $mod): ?>
                    <div class="builder-module admin-card animate" data-sortable-module data-id="<?= $mod['id'] ?>">
                        <div class="builder-module-header">
                            <span class="drag-handle" data-drag-handle>
                                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><line x1="8" y1="6" x2="16" y2="6"></line><line x1="8" y1="12" x2="16" y2="12"></line><line x1="8" y1="18" x2="16" y2="18"></line></svg>
                            </span>
                            <h3 class="builder-module-title">
                                <span class="builder-module-order"><?= $mod['sort_order'] ?></span>
                                <?= e($mod['title']) ?>
                            </h3>
                            <div class="builder-module-actions">
                                <a href="material-form.php?module_id=<?= $mod['id'] ?>" class="action-btn" title="Materiais do Módulo">
                                    <?= icon('paperclip', 18) ?>
                                </a>
                                <button class="action-btn" onclick='openModuleModal(<?= json_encode($mod) ?>)' title="Editar Módulo">
                                    <?= icon('edit', 18) ?>
                                </button>
                                <form action="../actions/delete-item.php" method="POST" style="display:inline" onsubmit="return confirm('Excluir este módulo e todas as suas aulas?')">
                                    <input type="hidden" name="csrf_token" value="<?= csrfToken() ?>">
                                    <input type="hidden" name="item_type" value="module">
                                    <input type="hidden" name="item_id" value="<?= $mod['id'] ?>">
                                    <input type="hidden" name="course_id" value="<?= $courseId ?>">
                                    <button type="submit" class="action-btn text-danger" title="Excluir Módulo">
                                        <?= icon('trash-2', 18) ?>
                                    </button>
                                </form>
                                <div style="width:1px; height:24px; background:#eee; margin:0 4px"></div>
                                <button class="btn btn--gold btn--sm" onclick="openLessonModal(<?= $mod['id'] ?>)">
                                    <?= icon('plus', 14) ?> Aula
                                </button>
                            </div>
                        </div>
                        <div class="builder-lessons">
                            <?php if (empty($mod['lessons'])): ?>
                                <p class="builder-lessons-empty">Nenhuma aula cadastrada neste módulo. Clique em <strong>+ Aula</strong> para adicionar.</p>
                            <?php else: ?>
                                <div class="table-responsive"><table class="admin-table">
                                    <tbody class="builder-lessons-tbody" data-module-id="<?= $mod['id'] ?>">
                                        <?php foreach ($mod['lessons'] as $les): ?>
                                            <tr data-sortable-lesson data-id="<?= $les['id'] ?>">
                                                <td class="builder-lesson-order" style="width:70px">
                                                    <span class="drag-handle" data-lesson-drag-handle style="cursor:grab;margin-right:6px;opacity:.55;vertical-align:middle" title="Arraste para reordenar aula">
                                                        <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><line x1="8" y1="6" x2="16" y2="6"></line><line x1="8" y1="12" x2="16" y2="12"></line><line x1="8" y1="18" x2="16" y2="18"></line></svg>
                                                    </span>
                                                    <span class="lesson-order-num"><?= $les['sort_order'] ?></span>
                                                </td>
                                                <td>
                                                    <div class="builder-lesson-title"><?= e($les['title']) ?></div>
                                                    <?php if($les['video_url']): ?>
                                                        <div class="builder-lesson-meta">
                                                            <?= icon('play-circle', 12) ?> 
                                                            <span><?= e($les['video_url']) ?></span>
                                                        </div>
                                                    <?php endif; ?>
                                                </td>
                                                <td>
                                                    <div class="builder-lesson-actions">
                                                        <a href="material-form.php?lesson_id=<?= $les['id'] ?>" class="action-btn" title="Materiais da Aula"><?= icon('paperclip', 18) ?></a>
                                                        <button type="button" onclick='openLessonModal(<?= $mod['id'] ?>, <?= json_encode($les) ?>)' class="action-btn" title="Editar Aula"><?= icon('edit', 18) ?></button>
                                                        <form action="../actions/delete-item.php" method="POST" style="display:inline" onsubmit="return confirm('Excluir esta aula?')">
                                                            <input type="hidden" name="csrf_token" value="<?= csrfToken() ?>">
                                                            <input type="hidden" name="item_type" value="lesson">
                                                            <input type="hidden" name="item_id" value="<?= $les['id'] ?>">
                                                            <input type="hidden" name="course_id" value="<?= $courseId ?>">
                                                            <button type="submit" class="action-btn text-danger" title="Excluir Aula">
                                                                <?= icon('trash-2', 18) ?>
                                                            </button>
                                                        </form>
                                                    </div>
                                                </td>
                                            </tr>
                                        <?php endforeach; ?>
                                            </tbody>
                                        </table></div>
                                <?php endif; ?>
                            </div>
                        </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>
    </main>
</div>

<!-- Modals below -->

<!-- Modal Módulo -->
<div id="modal-module" class="admin-modal" style="display:none; position:fixed; inset:0; background:rgba(0,0,0,0.6); align-items:center; justify-content:center; z-index:1000; backdrop-filter:blur(4px)">
    <div class="admin-card" style="width:90%; max-width:500px; padding:32px; border-radius:24px; max-height:90vh; overflow-y:auto">
        <h3 id="module-modal-title">Novo Módulo</h3>
        <form action="" method="POST" style="margin-top:24px">
            <input type="hidden" name="csrf_token" value="<?= csrfToken() ?>">
            <input type="hidden" name="course_id" value="<?= $courseId ?>">
            <input type="hidden" name="action" id="module-action" value="add_module">
            <input type="hidden" name="module_id" id="module-id">
            <div class="form-group">
                <label>Título do Módulo</label>
                <input type="text" name="title" id="module-title" class="form-control" required placeholder="Ex: Introdução ao PHP">
            </div>
            <div class="form-group">
                <label>Descrição do Módulo</label>
                <textarea name="description" id="module-description" class="form-control" rows="3" placeholder="O que será estudado neste módulo?"></textarea>
            </div>
            <div class="form-group">
                <label>Ordem de Exibição</label>
                <input type="number" name="sort_order" id="module-order" class="form-control" value="0">
            </div>
            <div style="display:flex; gap:12px; margin-top:32px">
                <button type="submit" class="btn btn--primary" style="flex:1">Salvar Módulo</button>
                <button type="button" class="btn btn--outline" onclick="closeModals()">Cancelar</button>
            </div>
        </form>
    </div>
</div>

<!-- Modal Aula -->
<div id="modal-lesson" class="admin-modal" style="display:none; position:fixed; inset:0; background:rgba(0,0,0,0.6); align-items:center; justify-content:center; z-index:1000; backdrop-filter:blur(4px)">
    <div class="admin-card" style="width:90%; max-width:640px; padding:32px; border-radius:24px; max-height:90vh; overflow-y:auto">
        <h3 id="lesson-modal-title">Nova Aula</h3>
        <form action="" method="POST" enctype="multipart/form-data" style="margin-top:24px">
            <input type="hidden" name="csrf_token" value="<?= csrfToken() ?>">
            <input type="hidden" name="course_id" value="<?= $courseId ?>">
            <input type="hidden" name="action" id="lesson-action" value="add_lesson">
            <input type="hidden" name="lesson_id" id="lesson-id">
            <input type="hidden" name="module_id_target" id="modal_module_id">
            
            <div class="form-group">
                <label>Título da Aula</label>
                <input type="text" name="title" id="lesson-title" class="form-control" required>
            </div>
            
            <div class="form__row">
                <div class="form-group">
                    <label>URL do Vídeo (YouTube, Vimeo ou Link)</label>
                    <input type="text" name="video_url" id="lesson-video-url" class="form-control" placeholder="https://www.youtube.com/watch?v=...">
                </div>
                <div class="form-group">
                    <label>Ou Subir Arquivo de Vídeo (MP4/WebM/OGG)</label>
                    <input type="file" name="video_file" class="form-control" accept="video/mp4,video/webm,video/ogg">
                </div>
            </div>
            <?php if (!empty($existingVideos)): ?>
            <div class="form-group">
                <label>Ou Escolher Vídeo já Enviado na Biblioteca</label>
                <select name="existing_video_path" id="lesson-existing-video" class="form-control" onchange="if(this.value) document.getElementById('lesson-video-url').value = this.value">
                    <option value="">— Manter URL / Upload acima —</option>
                    <?php foreach ($existingVideos as $ev): ?>
                        <option value="<?= e($ev['path']) ?>"><?= e($ev['original_name'] ?: $ev['filename']) ?> (<?= e($ev['path']) ?>)</option>
                    <?php endforeach; ?>
                </select>
            </div>
            <?php endif; ?>

            <div class="form-group">
                <label>Descrição/Conteúdo</label>
                <textarea name="content" id="lesson-content" class="form-control" rows="4"></textarea>
            </div>
            
            <div class="form-group">
                <label>Ordem</label>
                <input type="number" name="sort_order" id="lesson-order" class="form-control" value="0">
            </div>

            <div style="display:flex; gap:12px; margin-top:32px">
                <button type="submit" class="btn btn--primary" style="flex:1">Salvar Aula</button>
                <button type="button" class="btn btn--outline" onclick="closeModals()">Cancelar</button>
            </div>
        </form>
    </div>
</div>

<script>
function openModuleModal(data = null) {
    const modal = document.getElementById('modal-module');
    const title = document.getElementById('module-modal-title');
    const action = document.getElementById('module-action');
    const idField = document.getElementById('module-id');
    const titleField = document.getElementById('module-title');
    const orderField = document.getElementById('module-order');
    const descField = document.getElementById('module-description');

    if (data) {
        title.innerText = 'Editar Módulo';
        action.value = 'edit_module';
        idField.value = data.id;
        titleField.value = data.title;
        orderField.value = data.sort_order;
        descField.value = data.description || '';
    } else {
        title.innerText = 'Novo Módulo';
        action.value = 'add_module';
        idField.value = '';
        titleField.value = '';
        orderField.value = '0';
        descField.value = '';
    }
    modal.style.display = 'flex';
}

function openLessonModal(modId, data = null) {
    const modal = document.getElementById('modal-lesson');
    const title = document.getElementById('lesson-modal-title');
    const action = document.getElementById('lesson-action');
    const modIdField = document.getElementById('modal_module_id');
    const idField = document.getElementById('lesson-id');
    const titleField = document.getElementById('lesson-title');
    const videoUrlField = document.getElementById('lesson-video-url');
    const contentField = document.getElementById('lesson-content');
    const orderField = document.getElementById('lesson-order');

    modIdField.value = modId;

    if (data) {
        title.innerText = 'Editar Aula';
        action.value = 'edit_lesson';
        idField.value = data.id;
        titleField.value = data.title;
        videoUrlField.value = data.video_url;
        contentField.value = data.content;
        orderField.value = data.sort_order;
    } else {
        title.innerText = 'Nova Aula';
        action.value = 'add_lesson';
        idField.value = '';
        titleField.value = '';
        videoUrlField.value = '';
        contentField.value = '';
        orderField.value = '0';
    }
    modal.style.display = 'flex';
}

function closeModals() {
    document.querySelectorAll('.admin-modal').forEach(m => m.style.display = 'none');
}

// Close modal when clicking outside
window.onclick = function(event) {
    if (event.target.classList.contains('admin-modal')) {
        closeModals();
    }
}

// SortableJS Drag & Drop for Modules and Lessons
const csrfToken = '<?= csrfToken() ?>';

function initSortable() {
    if (typeof Sortable === 'undefined') return;

    // Modules sorting
    const moduleContainer = document.querySelector('[data-sortable-module]')?.closest('.builder-content');
    if (moduleContainer) {
        Sortable.create(moduleContainer, {
            handle: '[data-drag-handle]',
            animation: 200,
            ghostClass: 'sortable-ghost',
            dragClass: 'sortable-drag',
            onEnd: function() {
                const modules = [...moduleContainer.querySelectorAll('[data-sortable-module]')];
                const ids = modules.map(el => el.dataset.id);
                modules.forEach((el, idx) => {
                    const badge = el.querySelector('.builder-module-order');
                    if (badge) badge.textContent = idx + 1;
                });
                const formData = new FormData();
                formData.append('type', 'module');
                formData.append('ids', ids.join(','));
                formData.append('csrf_token', csrfToken);
                fetch('../actions/reorder-items.php', { method: 'POST', body: formData });
            }
        });
    }

    // Lessons sorting inside each module
    document.querySelectorAll('.builder-lessons-tbody').forEach(tbody => {
        Sortable.create(tbody, {
            handle: '[data-lesson-drag-handle]',
            animation: 180,
            ghostClass: 'sortable-ghost',
            dragClass: 'sortable-drag',
            onEnd: function() {
                const rows = [...tbody.querySelectorAll('[data-sortable-lesson]')];
                const ids = rows.map(el => el.dataset.id);
                rows.forEach((row, idx) => {
                    const num = row.querySelector('.lesson-order-num');
                    if (num) num.textContent = idx + 1;
                });
                const formData = new FormData();
                formData.append('type', 'lesson');
                formData.append('ids', ids.join(','));
                formData.append('csrf_token', csrfToken);
                fetch('../actions/reorder-items.php', { method: 'POST', body: formData });
            }
        });
    });
}

// Load SortableJS and init
const script = document.createElement('script');
script.src = 'https://cdn.jsdelivr.net/npm/sortablejs@1.15.0/Sortable.min.js';
script.onload = initSortable;
document.head.appendChild(script);
</script>

<?php require_once __DIR__ . '/../../includes/footer_admin.php'; ?>
