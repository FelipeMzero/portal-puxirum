<?php
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../config/app.php';
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/helpers.php';
require_once __DIR__ . '/../../includes/media.php';
requirePermission('media');

$id = (int)($_GET['id'] ?? 0);
$item = ['id' => 0, 'media_id' => 0, 'caption' => '', 'sort_order' => 0, 'path' => ''];

if ($id) {
    $stmt = db()->prepare('SELECT g.*, m.path FROM gallery g JOIN media m ON m.id = g.media_id WHERE g.id = ?');
    $stmt->execute([$id]);
    $item = $stmt->fetch();
    if (!$item) redirect('gallery.php');
} else {
    $nextOrder = (int)db()->query('SELECT COALESCE(MAX(sort_order), 0) + 1 FROM gallery')->fetchColumn();
    $item['sort_order'] = $nextOrder;
}

$success = '';
$error   = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifyCsrf($_POST['csrf_token'] ?? '')) {
        $error = 'Token inválido. Recarregue a página.';
    } else {
        $caption   = trim($_POST['caption'] ?? '');
        $sortOrder = (int)($_POST['sort_order'] ?? 0);
        $mediaId   = (int)($item['media_id'] ?? 0);

        $resolved = resolveSubmittedMediaImage('photo', 'galeria');
        if ($resolved['error']) {
            $error = $resolved['error'];
        } elseif ($resolved['id']) {
            $mediaId = $resolved['id'];
        }

        if (!$error && !$mediaId) {
            $error = 'Escolha uma foto da galeria disponível ou envie uma nova imagem.';
        }

        if (!$error) {
            if ($id) {
                $stmt = db()->prepare('UPDATE gallery SET media_id = ?, caption = ?, sort_order = ? WHERE id = ?');
                $stmt->execute([$mediaId, $caption, $sortOrder, $id]);
                header('Location: gallery.php?saved=1');
                exit;
            } else {
                $stmt = db()->prepare('INSERT INTO gallery (media_id, caption, sort_order) VALUES (?, ?, ?)');
                $stmt->execute([$mediaId, $caption, $sortOrder]);
                header('Location: gallery.php?saved=1');
                exit;
            }
        }
    }
}

$pageTitle = $id ? 'Editar Foto da Galeria' : 'Adicionar Foto na Galeria';
$basePath = '../';
require_once __DIR__ . '/../../includes/header_admin.php';
?>
<div class="admin-wrapper">
    <?php $adminPath = '../'; require_once __DIR__ . '/../includes/sidebar.php'; ?>
    <main class="admin-main">
        <div class="admin-main__header">
            <div>
                <h1 class="admin-main__title"><?= icon('image', 26) ?> <?= $id ? 'Editar Foto da Galeria' : 'Adicionar Foto na Galeria' ?></h1>
                <p class="admin-main__subtitle">Reaproveite uma foto disponível na biblioteca ou envie e ajuste o enquadramento para exibição no site.</p>
            </div>
            <div style="display:flex;gap:10px;align-items:center">
                <a href="media-library.php" class="btn btn--ghost btn--sm"><?= icon('folder', 15) ?> Biblioteca de Mídia</a>
                <a href="gallery.php" class="btn btn--outline btn--sm"><?= icon('arrow-left', 15) ?> Voltar para Galeria</a>
            </div>
        </div>

        <?php if ($success): ?><div class="alert alert--success animate"><?= icon('check-circle', 18) ?> <?= e($success) ?></div><?php endif; ?>
        <?php if ($error): ?><div class="alert alert--error animate"><?= icon('alert-triangle', 18) ?> <?= e($error) ?></div><?php endif; ?>

        <form method="POST" enctype="multipart/form-data" class="form">
            <input type="hidden" name="csrf_token" value="<?= csrfToken() ?>">

            <div class="admin-form-grid">
                <!-- COLUNA PRINCIPAL: SELEÇÃO E PREVIEW DA IMAGEM -->
                <div class="admin-card">
                    <div class="admin-card__body">
                        <h3 class="admin-card__section-title"><?= icon('image', 18) ?> Imagem & Enquadramento</h3>

                        <div class="media-UploadBox">
                            <div class="media-UploadBox__actions">
                                <button type="button" class="btn btn--primary" onclick="openMediaPicker('4:3')">
                                    <?= icon('image', 18) ?> Escolher da Galeria / Enviar Foto
                                </button>
                                <button type="button" class="btn btn--outline btn--sm" onclick="reopenCropModal()">
                                    <?= icon('crop', 15) ?> Ajustar Enquadramento (4:3 / 16:9 / Inteira)
                                </button>
                            </div>
                            <span id="selected-logo-name" style="display:block;margin-top:8px;font-size:.82rem;color:var(--admin-text-muted)"></span>

                            <div id="selected-logo-preview" class="media-PreviewCard" style="<?= !empty($item['path']) ? 'display:block' : 'display:none' ?>">
                                <p class="media-PreviewCard__label"><?= icon('check-circle', 14) ?> Prévia da foto que aparecerá na Galeria do site:</p>
                                <img id="selected-logo-img" src="<?= !empty($item['path']) ? imagem($item['path']) : '' ?>" alt="Prévia da galeria" style="max-height:280px;margin:0 auto">
                            </div>

                            <div style="margin-top:14px">
                                <label class="form__label" style="font-size:.8rem;color:var(--admin-text-muted)">Ou envie diretamente do seu computador/celular:</label>
                                <input type="file" name="photo" class="form__input" accept="image/*" onchange="previewGalleryFile(this)">
                            </div>
                        </div>
                    </div>
                </div>

                <!-- COLUNA LATERAL: LEGENDA, ORDEM E SALVAR -->
                <div class="admin-card">
                    <div class="admin-card__body">
                        <h3 class="admin-card__section-title"><?= icon('edit-3', 18) ?> Detalhes de Exibição</h3>

                        <div class="form__group" style="margin-bottom:18px">
                            <label class="form__label">Legenda da Foto</label>
                            <input type="text" name="caption" class="form__input" value="<?= e($item['caption'] ?? '') ?>" placeholder="Ex: Aula inaugural do curso de Informática Básica">
                            <span class="form__help">Aparece abaixo da imagem e no modo tela cheia (Lightbox) do portal.</span>
                        </div>

                        <div class="form__group" style="margin-bottom:22px">
                            <label class="form__label">Ordem de Exibição</label>
                            <input type="number" name="sort_order" class="form__input" value="<?= (int)($item['sort_order'] ?? 0) ?>" min="0">
                            <span class="form__help">Números menores aparecem primeiro na página pública da Galeria.</span>
                        </div>

                        <div style="display:flex;flex-direction:column;gap:10px">
                            <button type="submit" class="btn btn--primary btn--block"><?= icon('save', 18) ?> Salvar na Galeria</button>
                            <a href="gallery.php" class="btn btn--outline btn--block">Cancelar</a>
                        </div>
                    </div>
                </div>
            </div>
        </form>
    </main>
</div>

<script>
function previewGalleryFile(input) {
    if (input.files && input.files[0]) {
        const reader = new FileReader();
        reader.onload = function(e) {
            const img = document.getElementById('selected-logo-img');
            const wrap = document.getElementById('selected-logo-preview');
            if (img) img.src = e.target.result;
            if (wrap) wrap.style.display = 'block';
            if (typeof openCropModal === 'function') {
                openCropModal(e.target.result);
            }
        };
        reader.readAsDataURL(input.files[0]);
    }
}
</script>

<?php
$pickerDefaultAspect = '4:3';
require_once __DIR__ . '/../includes/media-picker.php';
require_once __DIR__ . '/../../includes/footer_admin.php';
?>
