<?php
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../config/app.php';
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/helpers.php';
require_once __DIR__ . '/../../includes/media.php';
requirePermission('courses');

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
    db()->exec("INSERT IGNORE INTO course_teachers (course_id, teacher_id) SELECT id, teacher_id FROM courses WHERE teacher_id IS NOT NULL");
}

$id = isset($_GET['id']) ? (int) $_GET['id'] : 0;
$course = null;
$error = '';
$selectedTeachers = [];

if ($id) {
    $stmt = db()->prepare('SELECT c.*, m.path as thumb_path FROM courses c LEFT JOIN media m ON m.id = c.thumbnail_id WHERE c.id = ?');
    $stmt->execute([$id]);
    $course = $stmt->fetch();
    $stmt = db()->prepare('SELECT teacher_id FROM course_teachers WHERE course_id = ?');
    $stmt->execute([$id]);
    $selectedTeachers = $stmt->fetchAll(PDO::FETCH_COLUMN);
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifyCsrf($_POST['csrf_token'] ?? '')) {
        $error = 'Token de segurança inválido. Recarregue a página e tente novamente.';
    } else {
        $title        = trim($_POST['title'] ?? '');
        $description  = trim($_POST['description'] ?? '');
        $level        = $_POST['level'] ?? 'iniciante';
        $type         = $_POST['type'] ?? 'online';
        $status       = $_POST['status'] ?? 'inscricoes_abertas';
        $duration_h   = (int)($_POST['duration_h'] ?? 20);
        $max_students = (int)($_POST['max_students'] ?? 45);
        $opens_at     = $_POST['opens_at'] ?? null;
        $featured     = isset($_POST['featured']) ? 1 : 0;
        $slug         = slugify($title);

        if (empty($opens_at)) $opens_at = null;

        if (empty($title)) {
            $error = 'O título é obrigatório.';
        } else {
            $teacher_id = !empty($_POST['teacher_id']) ? (int)$_POST['teacher_id'] : null;
            $teacher_ids = !empty($_POST['teacher_ids']) ? array_map('intval', (array)$_POST['teacher_ids']) : [];
            try {
                if ($id && $course) {
                    $stmt = db()->prepare('UPDATE courses SET title=?, slug=?, description=?, level=?, status=?, duration_h=?, max_students=?, featured=?, teacher_id=?, updated_at=NOW() WHERE id=?');
                    $stmt->execute([$title, $slug, $description, $level, $status, $duration_h, $max_students, $featured, $teacher_id, $id]);
                    try {
                        db()->prepare('UPDATE courses SET type=?, opens_at=? WHERE id=?')->execute([$type, $opens_at, $id]);
                    } catch (PDOException $e) {}
                    if ($status === 'concluido') {
                        db()->prepare("UPDATE turmas SET is_archived = 1 WHERE course_id = ?")->execute([$id]);
                    }
                } else {
                    $stmt = db()->prepare('INSERT INTO courses (title, slug, description, level, status, duration_h, max_students, featured, teacher_id) VALUES (?,?,?,?,?,?,?,?,?)');
                    $stmt->execute([$title, $slug, $description, $level, $status, $duration_h, $max_students, $featured, $teacher_id]);
                    $id = (int) db()->lastInsertId();
                    try {
                        db()->prepare('UPDATE courses SET type=?, opens_at=? WHERE id=?')->execute([$type, $opens_at, $id]);
                    } catch (PDOException $e) {}
                }
            } catch (PDOException $e) {
                $error = 'Erro no banco de dados: ' . $e->getMessage();
            }

            if (!$error && $id) {
                db()->prepare("DELETE FROM course_teachers WHERE course_id = ?")->execute([$id]);
                $allTeacherIds = $teacher_ids;
                if ($teacher_id && !in_array($teacher_id, $allTeacherIds)) {
                    $allTeacherIds[] = $teacher_id;
                }
                $stmt = db()->prepare("INSERT IGNORE INTO course_teachers (course_id, teacher_id) VALUES (?, ?)");
                foreach ($allTeacherIds as $tid) {
                    if ($tid > 0) $stmt->execute([$id, $tid]);
                }
            }

            if (isset($_POST['remove_image']) && $_POST['remove_image'] === '1') {
                if ($course) {
                    $slugBase = ($course['slug'] ?? '');
                    $safeSlugPattern = preg_replace('/[^\x20-\x7E]/', '?', $slugBase);
                    $legacyPatterns = [
                        __DIR__ . '/../../imagens/curso-' . $slugBase . '.*',
                        __DIR__ . '/../../imagens/curso-' . $safeSlugPattern . '.*',
                        __DIR__ . '/../../imagens/curso-' . $id . '-.*'
                    ];
                    foreach ($legacyPatterns as $pattern) {
                        $files = glob($pattern);
                        if ($files) {
                            foreach ($files as $f) {
                                @unlink($f);
                            }
                        }
                    }
                }
                $stmt = db()->prepare('UPDATE courses SET thumbnail_id = NULL WHERE id = ?');
                $stmt->execute([$id]);
            }

            if (!isset($_POST['remove_image']) || $_POST['remove_image'] !== '1') {
                $resolvedImg = resolveSubmittedMediaImage('imagem', 'curso');
                if (!empty($resolvedImg['id'])) {
                    $stmt = db()->prepare('UPDATE courses SET thumbnail_id = ? WHERE id = ?');
                    $stmt->execute([$resolvedImg['id'], $id]);
                }
            }

            if (!$error) {
                header('Location: courses.php?saved=1');
                exit;
            }
        }
    }
}

$teachers = db()->query("SELECT id, name, email FROM teachers WHERE active = 1 ORDER BY name ASC")->fetchAll();

$thumbPath = $course['thumb_path'] ?? '';
$temImagem = !empty($thumbPath) && imagemExiste($thumbPath);

if (!$temImagem && $course) {
    $legacyFile = 'curso-' . ($course['slug'] ?? '') . '.jpg';
    if (imagemExiste($legacyFile)) {
        $thumbPath = $legacyFile;
        $temImagem = true;
    }
}

$pageTitle = $course ? 'Editar Curso' : 'Novo Curso';
$basePath = '../';
$adminPath = '../';
require_once __DIR__ . '/../../includes/header_admin.php';
?>

<div class="admin-wrapper">
    <?php require_once __DIR__ . '/../includes/sidebar.php'; ?>
    <main class="admin-main">
        <div class="admin-main__header">
            <div>
                <h1 class="admin-main__title"><?= $course ? icon('edit', 26).' Editar Curso' : icon('plus', 26).' Novo Curso' ?></h1>
                <p class="admin-main__subtitle">Configure as informações do curso, modalidade, carga horária, capa e corpo docente.</p>
            </div>
            <div style="display:flex;gap:10px;align-items:center">
                <?php if ($course): ?>
                    <a href="course-content.php?id=<?= (int)$course['id'] ?>" class="btn btn--gold btn--sm"><?= icon('layers', 15) ?> Gerenciar Aulas</a>
                <?php endif; ?>
                <a href="courses.php" class="btn btn--outline btn--sm"><?= icon('arrow-left', 15) ?> Voltar para Cursos</a>
            </div>
        </div>

        <?php if ($error): ?><div class="alert alert--error animate"><?= icon('alert-triangle', 18) ?> <?= e($error) ?></div><?php endif; ?>

        <form method="POST" enctype="multipart/form-data" class="form">
            <input type="hidden" name="csrf_token" value="<?= csrfToken() ?>">

            <div class="admin-form-grid">
                <!-- COLUNA PRINCIPAL -->
                <div class="admin-form-stack">
                    <div class="admin-card">
                        <div class="admin-card__body">
                            <h3 class="admin-card__section-title"><?= icon('graduation-cap', 18) ?> Informações do Curso</h3>

                            <div class="form__group" style="margin-bottom:18px">
                                <label class="form__label">Título do Curso *</label>
                                <input type="text" name="title" class="form__input" placeholder="Ex: Informática Básica e Cidadania Digital" value="<?= e($course['title'] ?? '') ?>" required>
                            </div>

                            <div class="form__group" style="margin-bottom:18px">
                                <label class="form__label">Descrição / Ementa</label>
                                <textarea name="description" class="form__textarea" style="min-height:180px" placeholder="Descreva os objetivos, público-alvo e tópicos abordados no curso..."><?= e($course['description'] ?? '') ?></textarea>
                            </div>

                            <div class="form__row">
                                <div class="form__group">
                                    <label class="form__label">Nível</label>
                                    <select name="level" class="form__select">
                                        <option value="iniciante" <?= ($course['level'] ?? '') === 'iniciante' ? 'selected' : '' ?>>Iniciante</option>
                                        <option value="intermediario" <?= ($course['level'] ?? '') === 'intermediario' ? 'selected' : '' ?>>Intermediário</option>
                                        <option value="avancado" <?= ($course['level'] ?? '') === 'avancado' ? 'selected' : '' ?>>Avançado</option>
                                    </select>
                                </div>
                                <div class="form__group">
                                    <label class="form__label">Status do Curso</label>
                                    <select name="status" class="form__select">
                                        <option value="inscricoes_abertas" <?= ($course['status'] ?? '') === 'inscricoes_abertas' ? 'selected' : '' ?>>Inscrições Abertas</option>
                                        <option value="em_andamento" <?= ($course['status'] ?? '') === 'em_andamento' ? 'selected' : '' ?>>Em Andamento</option>
                                        <option value="concluido" <?= ($course['status'] ?? '') === 'concluido' ? 'selected' : '' ?>>Concluído</option>
                                    </select>
                                </div>
                            </div>

                            <div class="form__row" style="margin-top:16px">
                                <div class="form__group">
                                    <label class="form__label">Modalidade</label>
                                    <select name="type" id="course_type" class="form__select" onchange="toggleMaxStudents()">
                                        <option value="online" <?= ($course['type'] ?? 'online') === 'online' ? 'selected' : '' ?>>Online (EAD)</option>
                                        <option value="presencial" <?= ($course['type'] ?? '') === 'presencial' ? 'selected' : '' ?>>Presencial</option>
                                    </select>
                                </div>
                                <div class="form__group" id="max_students_group" style="<?= ($course['type'] ?? 'online') === 'online' ? 'display:none' : '' ?>">
                                    <label class="form__label">Limite de Vagas (Presencial)</label>
                                    <input type="number" name="max_students" class="form__input" value="<?= $course['max_students'] ?? 45 ?>" min="1">
                                </div>
                            </div>

                            <div class="form__row" style="margin-top:16px">
                                <div class="form__group">
                                    <label class="form__label">Carga Horária (horas)</label>
                                    <input type="number" name="duration_h" class="form__input" value="<?= $course['duration_h'] ?? 20 ?>" min="1">
                                </div>
                                <div class="form__group">
                                    <label class="form__label">Data de Abertura (Opcional)</label>
                                    <input type="datetime-local" name="opens_at" class="form__input" value="<?= !empty($course['opens_at']) ? date('Y-m-d\TH:i', strtotime($course['opens_at'])) : '' ?>">
                                    <span class="form__help">Data a partir da qual as inscrições/materiais ficam liberados.</span>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- CORPO DOCENTE -->
                    <div class="admin-card">
                        <div class="admin-card__body">
                            <h3 class="admin-card__section-title"><?= icon('users', 18) ?> Corpo Docente</h3>

                            <div class="form__group" style="margin-bottom:18px">
                                <label class="form__label">Professor Responsável (Principal)</label>
                                <select name="teacher_id" class="form__select">
                                    <option value="">— Sem professor principal —</option>
                                    <?php foreach ($teachers as $t): ?>
                                    <option value="<?= $t['id'] ?>" <?= (($course['teacher_id'] ?? $_GET['teacher_id'] ?? 0) == $t['id']) ? 'selected' : '' ?>><?= e($t['name'] ?: $t['email']) ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>

                            <div class="form__group">
                                <label class="form__label">Professores Co-Autores / Adicionais</label>
                                <div style="display:flex;flex-wrap:wrap;gap:8px;margin-top:4px">
                                    <?php
                                    $primaryId = (int)($course['teacher_id'] ?? 0);
                                    foreach ($teachers as $t):
                                        $tid = (int)$t['id'];
                                        $isLinked = in_array($tid, $selectedTeachers);
                                    ?>
                                    <label style="display:inline-flex;align-items:center;gap:6px;padding:7px 12px;background:<?= $isLinked ? '#fefce8' : '#f8fafc' ?>;border:1px solid <?= $isLinked ? 'var(--gold)' : '#e2e8f0' ?>;border-radius:9px;cursor:pointer;font-size:.84rem;font-weight:600">
                                        <input type="checkbox" name="teacher_ids[]" value="<?= $tid ?>" <?= $isLinked ? 'checked' : '' ?> <?= $tid === $primaryId ? 'disabled' : '' ?>>
                                        <?= e($t['name'] ?: $t['email']) ?>
                                        <?php if ($tid === $primaryId): ?><span style="font-size:.68rem;color:var(--gold)">(principal)</span><?php endif; ?>
                                    </label>
                                    <?php endforeach; ?>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- COLUNA LATERAL -->
                <div class="admin-form-stack">
                    <div class="admin-card">
                        <div class="admin-card__body">
                            <h3 class="admin-card__section-title"><?= icon('save', 18) ?> Publicação</h3>

                            <div class="form__group" style="margin-bottom:20px">
                                <div class="form__checkbox" style="width:100%;box-sizing:border-box">
                                    <input type="checkbox" name="featured" id="featured" <?= ($course['featured'] ?? 0) ? 'checked' : '' ?>>
                                    <label for="featured">Destacar na página inicial</label>
                                </div>
                            </div>

                            <div style="display:flex;flex-direction:column;gap:10px">
                                <button type="submit" class="btn btn--primary btn--block"><?= icon('save', 18) ?> Salvar Curso</button>
                                <a href="courses.php" class="btn btn--outline btn--block">Cancelar</a>
                            </div>
                        </div>
                    </div>

                    <div class="admin-card">
                        <div class="admin-card__body">
                            <h3 class="admin-card__section-title"><?= icon('image', 18) ?> Imagem de Capa (16:9)</h3>

                            <div class="media-UploadBox">
                                <div class="media-UploadBox__actions">
                                    <button type="button" class="btn btn--primary btn--sm" onclick="openMediaPicker('16:9')">
                                        <?= icon('image', 16) ?> Galeria / Enviar Foto
                                    </button>
                                    <button type="button" class="btn btn--outline btn--sm" onclick="reopenCropModal()">
                                        <?= icon('crop', 15) ?> Ajustar Corte
                                    </button>
                                </div>
                                <span id="selected-logo-name" style="display:block;margin-top:8px;font-size:.8rem;color:var(--admin-text-muted)"></span>

                                <div id="selected-logo-preview" class="media-PreviewCard" style="<?= $temImagem ? 'display:block' : 'display:none' ?>">
                                    <p class="media-PreviewCard__label"><?= icon('check-circle', 14) ?> Capa do curso:</p>
                                    <img id="selected-logo-img" src="<?= $temImagem ? (imagem($thumbPath) . '?t=' . time()) : '' ?>" alt="Capa do curso">
                                    <?php if ($temImagem): ?>
                                    <div style="display:flex;gap:8px;margin-top:10px">
                                        <button type="button" onclick="removeCurrentImage()" class="btn btn--danger btn--sm" style="width:100%;justify-content:center"><?= icon('trash', 13) ?> Remover Imagem</button>
                                    </div>
                                    <?php endif; ?>
                                </div>

                                <input type="hidden" name="remove_image" id="remove_image" value="0">

                                <div id="image_removal_notice" style="display:none;margin-top:12px;padding:10px;background:#fff3cd;border:1px solid #ffeeba;border-radius:8px;color:#856404;font-size:0.84rem">
                                    <?= icon('info', 15) ?> Imagem marcada para remoção. Clique em <strong>Salvar Curso</strong> para confirmar.
                                    <button type="button" onclick="cancelRemoval()" class="btn btn--link" style="color:#856404;text-decoration:underline;font-size:0.8rem">Desfazer</button>
                                </div>

                                <div style="margin-top:12px">
                                    <label class="form__label" style="font-size:.76rem;color:var(--admin-text-muted)">Ou envie arquivo direto:</label>
                                    <input type="file" name="imagem" id="imagem_input" class="form__input" accept="image/jpeg,image/png,image/webp,image/bmp,image/avif" onchange="previewImg(this)">
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </form>
    </main>
</div>

<?php
$pickerDefaultAspect = '16:9';
require_once __DIR__ . '/../includes/media-picker.php';
?>

<script>
function toggleMaxStudents() {
    const type = document.getElementById('course_type').value;
    const group = document.getElementById('max_students_group');
    group.style.display = (type === 'presencial') ? 'flex' : 'none';
}

function previewImg(input) {
    const wrap = document.getElementById('selected-logo-preview');
    const img = document.getElementById('selected-logo-img');
    if (input.files && input.files[0]) {
        const r = new FileReader();
        r.onload = e => {
            if (img) img.src = e.target.result;
            if (wrap) wrap.style.display = 'block';
            if (typeof openCropModal === 'function') openCropModal(e.target.result);
        };
        r.readAsDataURL(input.files[0]);
        document.getElementById('remove_image').value = '0';
    }
}

function removeCurrentImage() {
    if (confirm('Deseja remover a imagem atual do curso?')) {
        const previewContainer = document.getElementById('selected-logo-preview');
        const hiddenInput = document.getElementById('remove_image');
        const fileInput = document.getElementById('imagem_input');
        const notice = document.getElementById('image_removal_notice');

        if (previewContainer) previewContainer.style.display = 'none';
        if (hiddenInput) hiddenInput.value = '1';
        if (fileInput) fileInput.value = '';
        if (notice) notice.style.display = 'block';
    }
}

function cancelRemoval() {
    const previewContainer = document.getElementById('selected-logo-preview');
    const hiddenInput = document.getElementById('remove_image');
    const notice = document.getElementById('image_removal_notice');

    if (previewContainer) previewContainer.style.display = 'block';
    if (hiddenInput) hiddenInput.value = '0';
    if (notice) notice.style.display = 'none';
}
</script>

<?php require_once __DIR__ . '/../../includes/footer_admin.php'; ?>
