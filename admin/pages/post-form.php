<?php
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../config/app.php';
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/helpers.php';
require_once __DIR__ . '/../../includes/media.php';
requirePermission('posts');

// ─── Auto-migration: post_images table ───
try {
    db()->query("SELECT 1 FROM post_images LIMIT 1");
} catch (PDOException $e) {
    db()->exec("CREATE TABLE IF NOT EXISTS post_images (
        id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
        post_id INT UNSIGNED NOT NULL,
        media_id INT UNSIGNED NOT NULL,
        is_primary TINYINT(1) NOT NULL DEFAULT 0,
        sort_order SMALLINT NOT NULL DEFAULT 0,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        KEY idx_post_images_post (post_id),
        KEY idx_post_images_primary (post_id, is_primary),
        CONSTRAINT fk_post_images_post FOREIGN KEY (post_id) REFERENCES posts(id) ON DELETE CASCADE,
        CONSTRAINT fk_post_images_media FOREIGN KEY (media_id) REFERENCES media(id) ON DELETE CASCADE
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
    $stmt = db()->query("SELECT p.id, p.thumbnail_id FROM posts p LEFT JOIN post_images pi ON pi.post_id = p.id WHERE p.thumbnail_id IS NOT NULL AND pi.id IS NULL");
    $stmt->execute();
    foreach ($stmt->fetchAll() as $row) {
        db()->prepare("INSERT IGNORE INTO post_images (post_id, media_id, is_primary, sort_order) VALUES (?, ?, 1, 0)")->execute([$row['id'], $row['thumbnail_id']]);
    }
}

$id = isset($_GET['id']) ? (int) $_GET['id'] : 0;
$post = null;
$error = '';

// ─── Remove individual image ───
if (isset($_GET['remove_img']) && is_numeric($_GET['remove_img']) && $id) {
    if (!verifyCsrf($_GET['csrf_token'] ?? '')) {
        $error = 'Token inválido.';
    } else {
        $imgId = (int)$_GET['remove_img'];
        $stmt = db()->prepare('SELECT media_id FROM post_images WHERE id = ? AND post_id = ?');
        $stmt->execute([$imgId, $id]);
        $pi = $stmt->fetch();
        if ($pi) {
            db()->prepare('DELETE FROM post_images WHERE id = ?')->execute([$imgId]);
        }
        header('Location: post-form.php?id=' . $id);
        exit;
    }
}

if ($id) {
    $stmt = db()->prepare('SELECT * FROM posts WHERE id = ?');
    $stmt->execute([$id]);
    $post = $stmt->fetch();
}

// Load existing post images
$postImages = [];
if ($id) {
    $stmt = db()->prepare('SELECT pi.*, m.path, m.filename FROM post_images pi JOIN media m ON m.id = pi.media_id WHERE pi.post_id = ? ORDER BY pi.is_primary DESC, pi.sort_order ASC');
    $stmt->execute([$id]);
    $postImages = $stmt->fetchAll();
}

// Salvar
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifyCsrf($_POST['csrf_token'] ?? '')) {
        $error = 'Token de segurança inválido. Recarregue a página e tente novamente.';
    } else {
        $title        = trim($_POST['title'] ?? '');
        $summary      = trim($_POST['summary'] ?? '');
        $content      = trim($_POST['content'] ?? '');
        $published    = isset($_POST['published']) ? 1 : 0;
        $published_at = !empty($_POST['published_at']) ? $_POST['published_at'] : null;
        $slug         = slugify($title);

        if ($published && empty($published_at)) {
            $published_at = date('Y-m-d H:i:s');
        }

        if (empty($title)) {
            $error = 'O título é obrigatório.';
        } else {
            if ($id && $post) {
                $stmt = db()->prepare('UPDATE posts SET title=?, slug=?, summary=?, content=?, published=?, published_at=? WHERE id=?');
                $stmt->execute([$title, $slug, $summary, $content, $published, $published_at, $id]);
            } else {
                $stmt = db()->prepare('INSERT INTO posts (title, slug, summary, content, published, published_at) VALUES (?,?,?,?,?,?)');
                $stmt->execute([$title, $slug, $summary, $content, $published, $published_at]);
                $id = (int) db()->lastInsertId();
            }

            // Upload/Crop da imagem principal via media picker ou arquivo
            $resolved = resolveSubmittedMediaImage('imagem_principal', 'noticia');
            $finalId = $resolved['id'] ?? null;
            if (!empty($resolved['error'])) {
                $error = 'Erro no upload da imagem principal: ' . $resolved['error'];
            }

            if ($finalId) {
                db()->prepare('UPDATE posts SET thumbnail_id = ? WHERE id = ?')->execute([$finalId, $id]);
                $existing = db()->prepare('SELECT id FROM post_images WHERE post_id = ? AND is_primary = 1');
                $existing->execute([$id]);
                if ($primaryRow = $existing->fetch()) {
                    db()->prepare('UPDATE post_images SET media_id = ? WHERE id = ?')->execute([$finalId, $primaryRow['id']]);
                } else {
                    db()->prepare('INSERT INTO post_images (post_id, media_id, is_primary, sort_order) VALUES (?, ?, 1, 0)')->execute([$id, $finalId]);
                }
            }

            // Upload das imagens extras
            if (!empty($_FILES['imagens_extra']['name'][0]) && $_FILES['imagens_extra']['error'][0] === UPLOAD_ERR_OK) {
                $sortStmt = db()->prepare('SELECT COALESCE(MAX(sort_order), 0) + 1 FROM post_images WHERE post_id = ?');
                $sortStmt->execute([$id]);
                $sortOrder = (int) $sortStmt->fetchColumn();

                $files = $_FILES['imagens_extra'];
                $fileCount = count($files['name']);
                for ($i = 0; $i < $fileCount; $i++) {
                    if ($files['error'][$i] !== UPLOAD_ERR_OK) continue;
                    $file = [
                        'name'     => $files['name'][$i],
                        'type'     => $files['type'][$i],
                        'tmp_name' => $files['tmp_name'][$i],
                        'error'    => $files['error'][$i],
                        'size'     => $files['size'][$i],
                    ];
                    $result = uploadFile($file, 'image');
                    if ($result['success']) {
                        $hasPrimary = db()->prepare('SELECT COUNT(*) FROM post_images WHERE post_id = ? AND is_primary = 1');
                        $hasPrimary->execute([$id]);
                        $isPrimary = ((int)$hasPrimary->fetchColumn() === 0 && $i === 0) ? 1 : 0;
                        if ($isPrimary && empty($post['thumbnail_id'])) {
                            db()->prepare('UPDATE posts SET thumbnail_id = ? WHERE id = ?')->execute([$result['id'], $id]);
                        }
                        db()->prepare('INSERT INTO post_images (post_id, media_id, is_primary, sort_order) VALUES (?, ?, ?, ?)')
                            ->execute([$id, $result['id'], $isPrimary, $sortOrder + $i]);
                    }
                }
            }

            if (empty($error)) {
                header('Location: posts.php?saved=1');
                exit;
            }
        }
    }
}

$mainImg = '';
if ($post && !empty($post['thumbnail_id'])) {
    $stmt = db()->prepare('SELECT path FROM media WHERE id = ?');
    $stmt->execute([$post['thumbnail_id']]);
    $m = $stmt->fetch();
    if ($m) $mainImg = $m['path'];
}
if (!$mainImg) {
    foreach ($postImages as $pi) {
        if ($pi['is_primary']) { $mainImg = $pi['path']; break; }
    }
}

$pageTitle = $post ? 'Editar Notícia' : 'Nova Notícia';
$basePath = '../';
$adminPath = '../';
require_once __DIR__ . '/../../includes/header_admin.php';
?>
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/flatpickr/dist/flatpickr.min.css">
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/flatpickr/dist/themes/material_green.css">
<style>
    .flatpickr-input { background-color: #fff !important; cursor: pointer; }
</style>

<div class="admin-wrapper">
    <?php require_once __DIR__ . '/../includes/sidebar.php'; ?>
    <main class="admin-main">
        <div class="admin-main__header">
            <div>
                <h1 class="admin-main__title"><?= $post ? icon('edit', 26).' Editar Notícia' : icon('plus', 26).' Nova Notícia' ?></h1>
                <p class="admin-main__subtitle">Redija o conteúdo, escolha uma foto de capa da galeria disponível (ou envie uma nova) e defina a data de publicação.</p>
            </div>
            <div style="display:flex;gap:10px;align-items:center">
                <?php if ($post && !empty($post['published'])): ?>
                    <a href="<?= APP_URL ?>/pages/noticia.php?id=<?= (int)$post['id'] ?>" target="_blank" rel="noopener" class="btn btn--ghost btn--sm"><?= icon('external-link', 15) ?> Ver no Site</a>
                <?php endif; ?>
                <a href="posts.php" class="btn btn--outline btn--sm"><?= icon('arrow-left', 15) ?> Voltar para Notícias</a>
            </div>
        </div>

        <?php if ($error): ?>
            <div class="alert alert--error animate"><?= icon('alert-triangle', 18) ?> <?= e($error) ?></div>
        <?php endif; ?>

        <form method="POST" enctype="multipart/form-data" class="form">
            <input type="hidden" name="csrf_token" value="<?= csrfToken() ?>">

            <div class="admin-form-grid">
                <!-- COLUNA PRINCIPAL: CONTEÚDO EDITORIAL -->
                <div class="admin-form-stack">
                    <div class="admin-card">
                        <div class="admin-card__body">
                            <h3 class="admin-card__section-title"><?= icon('newspaper', 18) ?> Conteúdo da Publicação</h3>

                            <div class="form__group" style="margin-bottom:18px">
                                <label class="form__label">Título da Notícia *</label>
                                <input type="text" name="title" class="form__input" placeholder="Ex: Projeto Puxirum abre novas turmas de Inclusão Digital em Santarém" value="<?= e($post['title'] ?? $_POST['title'] ?? '') ?>" required>
                            </div>

                            <div class="form__group" style="margin-bottom:18px">
                                <label class="form__label">Resumo / Linha Fina (Lead)</label>
                                <textarea name="summary" class="form__textarea" style="min-height:95px" placeholder="Breve resumo exibido nos cartões de notícias e ao compartilhar links nas redes sociais..."><?= e($post['summary'] ?? $_POST['summary'] ?? '') ?></textarea>
                                <span class="form__help">Recomendado entre 120 e 200 caracteres para melhor visualização nos cards e WhatsApp.</span>
                            </div>

                            <div class="form__group">
                                <label class="form__label">Texto Completo da Matéria</label>
                                <textarea name="content" class="form__textarea" style="min-height:320px" placeholder="Escreva aqui o texto completo da notícia..."><?= e($post['content'] ?? $_POST['content'] ?? '') ?></textarea>
                            </div>
                        </div>
                    </div>

                    <!-- GALERIA ADICIONAL -->
                    <div class="admin-card">
                        <div class="admin-card__body">
                            <h3 class="admin-card__section-title"><?= icon('image', 18) ?> Galeria de Fotos Adicionais (Opcional)</h3>
                            <div class="form__group">
                                <label class="form__label">Enviar Múltiplas Fotos para o Álbum da Notícia</label>
                                <input type="file" name="imagens_extra[]" class="form__input" accept="image/jpeg,image/png,image/webp" multiple onchange="previewExtraImgs(this)">
                                <span class="form__help">Selecione várias imagens de uma só vez para criar uma galeria navegável no rodapé da notícia.</span>
                                <div class="photo-grid" id="extra-preview-grid"></div>

                                <?php if (!empty($postImages)): ?>
                                    <p style="margin:18px 0 8px;font-size:.82rem;color:var(--admin-text-muted);font-weight:700;text-transform:uppercase;letter-spacing:.04em">Fotos vinculadas a esta notícia (<?= count($postImages) ?>):</p>
                                    <div class="photo-grid">
                                        <?php foreach ($postImages as $pi): ?>
                                        <div class="photo-item <?= $pi['is_primary'] ? 'is-primary' : '' ?>">
                                            <?php if ($pi['is_primary']): ?><span class="photo-badge">Capa Principal</span><?php endif; ?>
                                            <img src="<?= APP_URL ?>/imagens/<?= e($pi['path']) ?>?t=<?= time() ?>" alt="">
                                            <?php if (!$pi['is_primary']): ?>
                                            <a href="?id=<?= $id ?>&remove_img=<?= $pi['id'] ?>&csrf_token=<?= csrfToken() ?>" class="photo-delete" title="Remover foto" onclick="return confirm('Remover esta imagem da notícia?')">&times;</a>
                                            <?php endif; ?>
                                        </div>
                                        <?php endforeach; ?>
                                    </div>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- COLUNA LATERAL: PUBLICAÇÃO & FOTO DE CAPA -->
                <div class="admin-form-stack">
                    <!-- CARD PUBLICAÇÃO -->
                    <div class="admin-card">
                        <div class="admin-card__body">
                            <h3 class="admin-card__section-title"><?= icon('calendar', 18) ?> Publicação & Status</h3>

                            <div class="form__group" style="margin-bottom:16px">
                                <label class="form__label">Data de Publicação</label>
                                <div style="position:relative">
                                    <input type="text" name="published_at" id="datepicker" class="form__input" value="<?= $post && $post['published_at'] ? date('Y-m-d', strtotime($post['published_at'])) : date('Y-m-d') ?>" placeholder="Selecione a data...">
                                    <span style="position:absolute;right:14px;top:50%;transform:translateY(-50%);pointer-events:none;color:var(--admin-text-muted)"><?= icon('calendar', 18) ?></span>
                                </div>
                            </div>

                            <div class="form__group" style="margin-bottom:20px">
                                <div class="form__checkbox" style="width:100%;box-sizing:border-box">
                                    <input type="checkbox" name="published" id="published" <?= ($post['published'] ?? 1) ? 'checked' : '' ?>>
                                    <label for="published">Publicar visível no portal</label>
                                </div>
                            </div>

                            <div style="display:flex;flex-direction:column;gap:10px">
                                <button type="submit" class="btn btn--primary btn--block"><?= icon('save', 18) ?> Salvar Notícia</button>
                                <a href="posts.php" class="btn btn--outline btn--block">Cancelar</a>
                            </div>
                        </div>
                    </div>

                    <!-- CARD FOTO DE CAPA -->
                    <div class="admin-card">
                        <div class="admin-card__body">
                            <h3 class="admin-card__section-title"><?= icon('crop', 18) ?> Foto Principal (Capa)</h3>

                            <div class="media-UploadBox">
                                <div class="media-UploadBox__actions">
                                    <button type="button" class="btn btn--primary btn--sm" onclick="openMediaPicker('16:9')">
                                        <?= icon('image', 16) ?> Galeria / Enviar Foto
                                    </button>
                                    <button type="button" class="btn btn--outline btn--sm" onclick="reopenCropModal()">
                                        <?= icon('crop', 15) ?> Ajustar Corte
                                    </button>
                                </div>
                                <span id="selected-logo-name" style="display:block;margin-top:8px;font-size:.8rem;color:var(--admin-text-muted);word-break:break-all"></span>

                                <div id="selected-logo-preview" class="media-PreviewCard" style="<?= $mainImg ? 'display:block' : 'display:none' ?>">
                                    <p class="media-PreviewCard__label"><?= icon('check-circle', 14) ?> Capa selecionada:</p>
                                    <img id="selected-logo-img" src="<?= $mainImg ? (APP_URL . '/imagens/' . e($mainImg) . '?t=' . time()) : '' ?>" alt="Capa da notícia">
                                </div>

                                <div style="margin-top:12px">
                                    <label class="form__label" style="font-size:.76rem;color:var(--admin-text-muted)">Ou envie arquivo direto:</label>
                                    <input type="file" name="imagem_principal" class="form__input" accept="image/jpeg,image/png,image/webp,image/avif" onchange="previewMainImg(this)">
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </form>
    </main>
</div>

<script src="https://cdn.jsdelivr.net/npm/flatpickr"></script>
<script src="https://cdn.jsdelivr.net/npm/flatpickr/dist/l10n/pt.js"></script>
<?php
$pickerDefaultAspect = '16:9';
require_once __DIR__ . '/../includes/media-picker.php';
?>
<script>
function previewMainImg(input) {
    const previewWrap = document.getElementById('selected-logo-preview');
    const previewImg = document.getElementById('selected-logo-img');
    if (input.files && input.files[0]) {
        const reader = new FileReader();
        reader.onload = e => {
            previewImg.src = e.target.result;
            previewWrap.style.display = 'block';
            if (typeof openCropModal === 'function') {
                openCropModal(e.target.result);
            }
        };
        reader.readAsDataURL(input.files[0]);
    }
}

function previewExtraImgs(input) {
    const grid = document.getElementById('extra-preview-grid');
    grid.innerHTML = '';
    if (input.files) {
        for (const file of input.files) {
            const reader = new FileReader();
            const div = document.createElement('div');
            div.className = 'photo-item';
            const img = document.createElement('img');
            div.appendChild(img);
            grid.appendChild(div);
            reader.onload = e => { img.src = e.target.result; };
            reader.readAsDataURL(file);
        }
    }
}

document.addEventListener('DOMContentLoaded', function() {
    flatpickr("#datepicker", {
        locale: "pt",
        dateFormat: "Y-m-d",
        altInput: true,
        altFormat: "d/m/Y",
        allowInput: true,
        disableMobile: "true"
    });
});
</script>

<?php require_once __DIR__ . '/../../includes/footer_admin.php'; ?>
