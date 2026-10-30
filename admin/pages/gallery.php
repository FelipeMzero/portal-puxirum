<?php
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../config/app.php';
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/helpers.php';
requirePermission('media');

if (isset($_GET['delete'])) {
    if (!verifyCsrf($_GET['csrf_token'] ?? '')) {
        $error = 'Token inválido.';
    } else {
        $stmt = db()->prepare('DELETE FROM gallery WHERE id = ?');
        $stmt->execute([(int)$_GET['delete']]);
        redirect('gallery.php?deleted=1');
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_order'])) {
    if (!verifyCsrf($_POST['csrf_token'] ?? '')) {
        $error = 'Token inválido. Recarregue a página.';
    } else {
        foreach (($_POST['sort_order'] ?? []) as $id => $order) {
            $stmt = db()->prepare('UPDATE gallery SET sort_order = ? WHERE id = ?');
            $stmt->execute([(int)$order, (int)$id]);
        }
        $success = 'Ordem das fotos atualizada com sucesso!';
    }
}

$photos = db()->query('SELECT g.id, g.caption, g.sort_order, m.path, m.filename FROM gallery g JOIN media m ON m.id = g.media_id ORDER BY g.sort_order ASC, g.id DESC')->fetchAll();

try {
    $newsPhotos = db()->query("SELECT pi.id, p.title as caption, pi.sort_order, m.path, m.filename, p.title as post_title, p.id as post_id FROM post_images pi JOIN media m ON m.id = pi.media_id JOIN posts p ON p.id = pi.post_id WHERE p.published = 1 ORDER BY p.created_at DESC, pi.sort_order ASC")->fetchAll();
} catch (PDOException $e) {
    $newsPhotos = [];
}

$pageTitle = 'Gerenciar Galeria';
$basePath = '../';
require_once __DIR__ . '/../../includes/header_admin.php';
?>
<div class="admin-wrapper">
    <?php $adminPath = '../'; require_once __DIR__ . '/../includes/sidebar.php'; ?>
    <main class="admin-main">
        <div class="admin-main__header">
            <div>
                <h1 class="admin-main__title"><?= icon('image', 26) ?> Galeria de Fotos</h1>
                <p class="admin-main__subtitle">Gerencie as fotos destacadas na página pública da Galeria e organize a ordem de exibição.</p>
            </div>
            <div style="display:flex;gap:10px;flex-wrap:wrap">
                <a href="media-library.php" class="btn btn--outline btn--sm"><?= icon('folder', 16) ?> Biblioteca de Mídia</a>
                <a href="gallery-form.php" class="btn btn--primary"><?= icon('plus', 16) ?> Adicionar Foto na Galeria</a>
            </div>
        </div>

        <?php if (!empty($success) || isset($_GET['saved'])): ?>
            <div class="alert alert--success animate"><?= icon('check-circle', 18) ?> <?= !empty($success) ? e($success) : 'Foto salva na galeria com sucesso!' ?></div>
        <?php endif; ?>
        <?php if (isset($_GET['deleted'])): ?>
            <div class="alert alert--success animate"><?= icon('check-circle', 18) ?> Foto removida da galeria.</div>
        <?php endif; ?>
        <?php if (!empty($error)): ?>
            <div class="alert alert--error animate"><?= icon('alert-triangle', 18) ?> <?= e($error) ?></div>
        <?php endif; ?>

        <form method="POST" class="admin-card">
            <input type="hidden" name="csrf_token" value="<?= csrfToken() ?>">
            <input type="hidden" name="update_order" value="1">
            <div class="admin-card__header">
                <h3><?= icon('image', 18) ?> Fotos da Galeria Principal (<?= count($photos) ?>)</h3>
                <?php if (!empty($photos)): ?>
                    <button type="submit" class="btn btn--gold btn--sm"><?= icon('save', 15) ?> Salvar Ordem</button>
                <?php endif; ?>
            </div>
            <?php if (empty($photos)): ?>
                <div style="text-align:center;padding:56px 24px;color:var(--admin-text-muted)">
                    <div style="color:var(--gold);margin-bottom:12px"><?= icon('image', 44) ?></div>
                    <h3 style="color:var(--admin-text);margin:0 0 6px">Nenhuma foto na galeria principal</h3>
                    <p style="margin:0 0 20px;font-size:.9rem">Adicione fotos já existentes na biblioteca ou envie novas imagens.</p>
                    <a href="gallery-form.php" class="btn btn--primary"><?= icon('plus', 16) ?> Adicionar Primeira Foto</a>
                </div>
            <?php else: ?>
                <div class="table-responsive">
                    <table class="admin-table">
                        <thead>
                            <tr>
                                <th style="width:120px">Miniatura</th>
                                <th>Legenda</th>
                                <th style="width:120px">Ordem</th>
                                <th style="width:180px">Ações</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($photos as $p): ?>
                            <tr>
                                <td>
                                    <img src="<?= imagem($p['path']) ?>" alt="" style="width:92px;height:64px;object-fit:cover;border-radius:10px;border:1px solid #e2e8f0;display:block">
                                </td>
                                <td>
                                    <strong><?= e($p['caption'] ?: 'Sem legenda') ?></strong>
                                    <div style="font-size:.75rem;color:var(--admin-text-muted);margin-top:2px"><?= e($p['filename']) ?></div>
                                </td>
                                <td>
                                    <input type="number" name="sort_order[<?= $p['id'] ?>]" value="<?= (int)$p['sort_order'] ?>" class="form__input" style="width:84px;padding:8px 10px;text-align:center">
                                </td>
                                <td>
                                    <div style="display:flex;gap:8px;align-items:center">
                                        <a href="gallery-form.php?id=<?= $p['id'] ?>" class="btn btn--outline btn--sm"><?= icon('edit', 14) ?> Editar</a>
                                        <a href="gallery.php?delete=<?= $p['id'] ?>&csrf_token=<?= csrfToken() ?>" class="btn btn--danger btn--sm" onclick="return confirm('Remover esta foto da galeria?')"><?= icon('trash', 14) ?></a>
                                    </div>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </form>

        <?php if (!empty($newsPhotos)): ?>
        <div class="admin-card" style="margin-top:26px">
            <div class="admin-card__header">
                <div>
                    <h3><?= icon('newspaper', 18) ?> Fotos Vinculadas às Notícias (<?= count($newsPhotos) ?>)</h3>
                    <p style="font-size:.8rem;color:var(--admin-text-muted);margin:4px 0 0">Estas fotos pertencem às notícias publicadas e também compõem o acervo visual do portal.</p>
                </div>
            </div>
            <div class="admin-card__body">
                <div class="media-grid">
                    <?php foreach ($newsPhotos as $np): ?>
                    <div class="media-item">
                        <div class="media-item__thumb-wrap">
                            <img src="<?= imagem($np['path']) ?>" alt="" class="media-item__thumb" loading="lazy">
                            <span class="media-item__badge">Notícia</span>
                        </div>
                        <div class="media-item__info">
                            <p class="media-item__name" title="<?= e($np['post_title']) ?>"><?= e($np['post_title']) ?></p>
                            <div class="media-item__actions">
                                <a href="post-form.php?id=<?= $np['post_id'] ?>" class="media-item__btn"><?= icon('edit', 13) ?> Editar Notícia</a>
                            </div>
                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>
        <?php endif; ?>
    </main>
</div>
<?php require_once __DIR__ . '/../../includes/footer_admin.php'; ?>
