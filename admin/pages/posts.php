<?php
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../config/app.php';
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/helpers.php';
requirePermission('posts');

// Deletar post
if (isset($_GET['delete']) && is_numeric($_GET['delete'])) {
    if (!verifyCsrf($_GET['csrf_token'] ?? '')) {
        header('Location: posts.php?error=token'); exit;
    }
    $id = (int) $_GET['delete'];
    try {
        $stmt = db()->prepare('SELECT title FROM posts WHERE id = ?');
        $stmt->execute([$id]);
        $title = $stmt->fetchColumn();
        logActivity('excluir_post', 'Notícia: ' . ($title ?: "ID $id"));

        db()->prepare('DELETE FROM posts WHERE id = ?')->execute([$id]);

        header('Location: posts.php?deleted=1');
        exit;
    } catch (PDOException $e) {
        $error = 'Erro ao excluir notícia: ' . $e->getMessage();
    }
}

$posts = db()->query('SELECT p.id, p.title, p.published, p.published_at, p.created_at, p.thumbnail_id, m.path as thumb_path FROM posts p LEFT JOIN media m ON m.id = p.thumbnail_id ORDER BY p.created_at DESC')->fetchAll();

foreach ($posts as &$p) {
    if (empty($p['thumb_path']) && !empty($p['id'])) {
        $stmt = db()->prepare('SELECT m.path FROM post_images pi JOIN media m ON m.id = pi.media_id WHERE pi.post_id = ? AND pi.is_primary = 1 LIMIT 1');
        $stmt->execute([$p['id']]);
        $img = $stmt->fetch();
        if ($img) $p['thumb_path'] = $img['path'];
    }
}
unset($p);

$pageTitle = 'Gerenciar Notícias';
$basePath = '../';
$adminPath = '../';
require_once __DIR__ . '/../../includes/header_admin.php';
?>

<div class="admin-wrapper">
    <?php require_once __DIR__ . '/../includes/sidebar.php'; ?>
    <main class="admin-main">
        <div class="admin-main__header">
            <div>
                <h1 class="admin-main__title"><?= icon('newspaper', 26) ?> Notícias & Artigos</h1>
                <p class="admin-main__subtitle">Gerencie as matérias, novidades e comunicados oficiais publicados no portal.</p>
            </div>
            <a href="post-form.php" class="btn btn--primary"><?= icon('plus', 18) ?> Nova Notícia</a>
        </div>

        <?php if (isset($error) && $error): ?>
            <div class="alert alert--error animate"><?= icon('alert-triangle', 18) ?> <?= e($error) ?></div>
        <?php endif; ?>
        <?php if (isset($_GET['deleted'])): ?>
            <div class="alert alert--success animate"><?= icon('check-circle', 18) ?> Notícia excluída com sucesso!</div>
        <?php endif; ?>
        <?php if (isset($_GET['saved'])): ?>
            <div class="alert alert--success animate"><?= icon('check-circle', 18) ?> Notícia salva com sucesso!</div>
        <?php endif; ?>

        <div class="admin-card">
            <div class="admin-card__header">
                <h3><?= icon('newspaper', 18) ?> Todas as Notícias (<?= count($posts) ?>)</h3>
            </div>
            <div class="table-responsive">
                <table class="admin-table">
                    <thead>
                        <tr>
                            <th style="width:90px">Capa</th>
                            <th>Título</th>
                            <th>Status</th>
                            <th>Data</th>
                            <th style="width:180px">Ações</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($posts as $p): ?>
                        <tr>
                            <td>
                                <?php if (!empty($p['thumb_path']) && imagemExiste($p['thumb_path'])): ?>
                                    <img src="<?= imagem($p['thumb_path']) ?>?t=<?= time() ?>" style="width:68px;height:46px;object-fit:cover;border-radius:8px;display:block;border:1px solid #e2e8f0">
                                <?php else: ?>
                                    <div style="width:68px;height:46px;background:#f1f5f9;border-radius:8px;display:flex;align-items:center;justify-content:center;color:#94a3b8;border:1px solid #e2e8f0"><?= icon('image', 18) ?></div>
                                <?php endif; ?>
                            </td>
                            <td>
                                <a href="post-form.php?id=<?= $p['id'] ?>"><strong><?= e($p['title']) ?></strong></a>
                            </td>
                            <td>
                                <?php if ($p['published']): ?>
                                    <span class="badge badge--success"><?= icon('check-circle', 13) ?> Publicada</span>
                                <?php else: ?>
                                    <span class="badge badge--warning"><?= icon('file-text', 13) ?> Rascunho</span>
                                <?php endif; ?>
                            </td>
                            <td style="font-size:.85rem;color:var(--admin-text-muted)"><?= formatDate($p['published_at'] ?: $p['created_at'], 'd/m/Y') ?></td>
                            <td>
                                <div style="display:flex;gap:8px">
                                    <a href="post-form.php?id=<?= $p['id'] ?>" class="btn btn--outline btn--sm"><?= icon('edit', 14) ?> Editar</a>
                                    <a href="posts.php?delete=<?= $p['id'] ?>&csrf_token=<?= csrfToken() ?>" class="btn btn--danger btn--sm" onclick="return confirm('Excluir esta notícia?')"><?= icon('trash', 14) ?></a>
                                </div>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                        <?php if (empty($posts)): ?>
                        <tr><td colspan="5" style="text-align:center;padding:48px;color:var(--admin-text-muted)">Nenhuma notícia cadastrada.</td></tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </main>
</div>

<?php require_once __DIR__ . '/../../includes/footer_admin.php'; ?>
