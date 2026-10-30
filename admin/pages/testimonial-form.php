<?php
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../config/app.php';
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/helpers.php';
require_once __DIR__ . '/../../includes/media.php';
requirePermission('testimonials');

$id = (int)($_GET['id'] ?? 0);
$testimonial = ['id' => 0, 'name' => '', 'role' => '', 'content' => '', 'photo_id' => null, 'published' => 1, 'sort_order' => 0];

if ($id) {
    $stmt = db()->prepare('SELECT * FROM testimonials WHERE id = ?');
    $stmt->execute([$id]);
    $testimonial = $stmt->fetch();
    if (!$testimonial) redirect('testimonials.php');
} else {
    $testimonial['sort_order'] = (int)db()->query('SELECT COALESCE(MAX(sort_order), 0) + 1 FROM testimonials')->fetchColumn();
}

$success = '';
$error   = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifyCsrf($_POST['csrf_token'] ?? '')) {
        $error = 'Token inválido. Recarregue a página.';
    } else {
        $name      = trim($_POST['name'] ?? '');
        $role      = trim($_POST['role'] ?? '');
        $content   = trim($_POST['content'] ?? '');
        $published = isset($_POST['published']) ? 1 : 0;
        $sortOrder = (int)($_POST['sort_order'] ?? 0);

        if (!$name || !$content) {
            $error = 'Nome e texto do depoimento são obrigatórios.';
        } else {
            $photoId = $testimonial['photo_id'] ?? null;
            $resolved = resolveSubmittedMediaImage('photo', 'depoimento');
            if ($resolved['error']) {
                $error = $resolved['error'];
            } elseif ($resolved['id']) {
                $photoId = $resolved['id'];
            }

            if (!$error) {
                if ($id) {
                    $stmt = db()->prepare('UPDATE testimonials SET name=?, role=?, content=?, photo_id=?, published=?, sort_order=? WHERE id=?');
                    $stmt->execute([$name, $role, $content, $photoId, $published, $sortOrder, $id]);
                    header('Location: testimonials.php?saved=1');
                    exit;
                } else {
                    $stmt = db()->prepare('INSERT INTO testimonials (name, role, content, photo_id, published, sort_order) VALUES (?, ?, ?, ?, ?, ?)');
                    $stmt->execute([$name, $role, $content, $photoId, $published, $sortOrder]);
                    header('Location: testimonials.php?saved=1');
                    exit;
                }
            }
        }
    }
}

$photoPath = '';
if (!empty($testimonial['photo_id'])) {
    $ps = db()->prepare('SELECT path FROM media WHERE id = ?');
    $ps->execute([$testimonial['photo_id']]);
    $pd = $ps->fetch();
    if ($pd) $photoPath = $pd['path'];
}

$pageTitle = $id ? 'Editar Depoimento' : 'Novo Depoimento';
$basePath = '../';
require_once __DIR__ . '/../../includes/header_admin.php';
?>
<div class="admin-wrapper">
    <?php $adminPath = '../'; require_once __DIR__ . '/../includes/sidebar.php'; ?>
    <main class="admin-main">
        <div class="admin-main__header">
            <div>
                <h1 class="admin-main__title"><?= icon('heart', 26) ?> <?= $id ? 'Editar Depoimento' : 'Novo Depoimento' ?></h1>
                <p class="admin-main__subtitle">Cadastre relatos de alunos, egressos e colaboradores para exibição na página inicial do Portal Puxirum.</p>
            </div>
            <a href="testimonials.php" class="btn btn--outline btn--sm"><?= icon('arrow-left', 15) ?> Voltar para Depoimentos</a>
        </div>

        <?php if ($success): ?><div class="alert alert--success animate"><?= icon('check-circle', 18) ?> <?= e($success) ?></div><?php endif; ?>
        <?php if ($error): ?><div class="alert alert--error animate"><?= icon('alert-triangle', 18) ?> <?= e($error) ?></div><?php endif; ?>

        <form method="POST" enctype="multipart/form-data" class="form">
            <input type="hidden" name="csrf_token" value="<?= csrfToken() ?>">

            <div class="admin-form-grid">
                <!-- COLUNA PRINCIPAL: DADOS DO DEPOENTE E RELATO -->
                <div class="admin-card">
                    <div class="admin-card__body">
                        <h3 class="admin-card__section-title"><?= icon('message-circle', 18) ?> Dados & Relato do Depoente</h3>

                        <div class="form__row" style="margin-bottom:18px">
                            <div class="form__group">
                                <label class="form__label">Nome Completo *</label>
                                <input type="text" name="name" class="form__input" placeholder="Ex: Maria Clara Tapajós" value="<?= e($testimonial['name']) ?>" required>
                            </div>
                            <div class="form__group">
                                <label class="form__label">Cargo / Vínculo</label>
                                <input type="text" name="role" class="form__input" placeholder="Ex: Aluna de Informática Básica" value="<?= e($testimonial['role'] ?? '') ?>">
                            </div>
                        </div>

                        <div class="form__group">
                            <label class="form__label">Texto do Depoimento *</label>
                            <textarea name="content" class="form__textarea" style="min-height:170px" placeholder="Escreva o relato da experiência no Projeto Puxirum..." required><?= e($testimonial['content']) ?></textarea>
                            <span class="form__help">Relatos objetivos (entre 2 e 4 frases) têm melhor leitura no carrossel da página inicial.</span>
                        </div>
                    </div>
                </div>

                <!-- COLUNA LATERAL: FOTO DE PERFIL E PUBLICAÇÃO -->
                <div class="admin-form-stack">
                    <div class="admin-card">
                        <div class="admin-card__body">
                            <h3 class="admin-card__section-title"><?= icon('user', 18) ?> Foto do Autor (Opcional)</h3>

                            <div class="media-UploadBox">
                                <div class="media-UploadBox__actions">
                                    <button type="button" class="btn btn--primary btn--sm" onclick="openMediaPicker('1:1')">
                                        <?= icon('image', 16) ?> Galeria / Enviar Foto
                                    </button>
                                    <button type="button" class="btn btn--outline btn--sm" onclick="reopenCropModal()">
                                        <?= icon('crop', 15) ?> Ajustar Rosto (1:1)
                                    </button>
                                </div>
                                <span id="selected-logo-name" style="display:block;margin-top:8px;font-size:.8rem;color:var(--admin-text-muted)"></span>

                                <div id="selected-logo-preview" class="media-PreviewCard" style="<?= $photoPath ? 'display:block' : 'display:none' ?>;text-align:center">
                                    <p class="media-PreviewCard__label" style="justify-content:center"><?= icon('check-circle', 14) ?> Avatar selecionado:</p>
                                    <img id="selected-logo-img" src="<?= $photoPath ? imagem($photoPath) : '' ?>" alt="" style="width:110px;height:110px;border-radius:50%;object-fit:cover;margin:0 auto;border:3px solid var(--gold)">
                                </div>

                                <div style="margin-top:12px">
                                    <label class="form__label" style="font-size:.76rem;color:var(--admin-text-muted)">Ou envie arquivo direto:</label>
                                    <input type="file" name="photo" class="form__input" accept="image/*" onchange="previewTestimonialPhoto(this)">
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="admin-card">
                        <div class="admin-card__body">
                            <h3 class="admin-card__section-title"><?= icon('check-circle', 18) ?> Exibição & Ordem</h3>

                            <div class="form__group" style="margin-bottom:16px">
                                <label class="form__label">Ordem de Exibição</label>
                                <input type="number" name="sort_order" class="form__input" value="<?= (int)$testimonial['sort_order'] ?>" min="0">
                            </div>

                            <div class="form__group" style="margin-bottom:20px">
                                <label class="form__checkbox" style="width:100%;box-sizing:border-box">
                                    <input type="checkbox" name="published" value="1" <?= $testimonial['published'] ? 'checked' : '' ?>>
                                    <span>Publicado na página inicial</span>
                                </label>
                            </div>

                            <div style="display:flex;flex-direction:column;gap:10px">
                                <button type="submit" class="btn btn--primary btn--block"><?= icon('save', 18) ?> Salvar Depoimento</button>
                                <a href="testimonials.php" class="btn btn--outline btn--block">Cancelar</a>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </form>
    </main>
</div>

<script>
function previewTestimonialPhoto(input) {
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
$pickerDefaultAspect = '1:1';
require_once __DIR__ . '/../includes/media-picker.php';
require_once __DIR__ . '/../../includes/footer_admin.php';
?>
