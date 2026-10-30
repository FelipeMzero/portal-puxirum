<?php
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../config/app.php';
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/helpers.php';
requirePermission('testimonials');

if (isset($_GET['delete'])) {
    if (!verifyCsrf($_GET['csrf_token'] ?? '')) {
        die('Token de segurança inválido.');
    }
    $id = (int)$_GET['delete'];
    $stmt = db()->prepare("SELECT name FROM testimonials WHERE id = ?");
    $stmt->execute([$id]);
    $name = $stmt->fetchColumn();
    logActivity('excluir_depoimento', 'Depoimento: ' . ($name ?: "ID $id"));
    db()->prepare('DELETE FROM testimonials WHERE id = ?')->execute([$id]);
    redirect('testimonials.php?deleted=1');
}

$testimonials = db()->query('SELECT t.*, m.path AS photo_path FROM testimonials t LEFT JOIN media m ON m.id = t.photo_id ORDER BY t.sort_order ASC, t.id DESC')->fetchAll();

$pageTitle = 'Gerenciar Depoimentos';
$basePath = '../';
require_once __DIR__ . '/../../includes/header_admin.php';
?>
<div class="admin-wrapper">
    <?php $adminPath = '../'; require_once __DIR__ . '/../includes/sidebar.php'; ?>
    <main class="admin-main">
        <div class="admin-main__header">
            <div>
                <h1 class="admin-main__title"><?= icon('heart', 26) ?> Depoimentos</h1>
                <p class="admin-main__subtitle">Gerencie os relatos de alunos e colaboradores exibidos no portal.</p>
            </div>
            <a href="testimonial-form.php" class="btn btn--primary"><?= icon('plus', 18) ?> Novo Depoimento</a>
        </div>

        <?php if (isset($_GET['saved'])): ?>
            <div class="alert alert--success animate"><?= icon('check-circle', 18) ?> Depoimento salvo com sucesso!</div>
        <?php endif; ?>
        <?php if (isset($_GET['deleted'])): ?>
            <div class="alert alert--success animate"><?= icon('check-circle', 18) ?> Depoimento excluído com sucesso!</div>
        <?php endif; ?>

        <div class="admin-card">
            <div class="admin-card__header">
                <h3><?= icon('heart', 18) ?> Todos os Depoimentos (<?= count($testimonials) ?>)</h3>
            </div>
            <?php if (empty($testimonials)): ?>
                <div style="text-align:center;padding:56px 24px;color:var(--admin-text-muted)">
                    <div style="color:var(--gold);margin-bottom:12px"><?= icon('heart', 44) ?></div>
                    <h3 style="color:var(--admin-text);margin:0 0 6px">Nenhum depoimento cadastrado</h3>
                    <p style="margin:0 0 20px;font-size:.9rem">Adicione o primeiro relato de aluno ou colaborador.</p>
                    <a href="testimonial-form.php" class="btn btn--primary"><?= icon('plus', 16) ?> Criar Depoimento</a>
                </div>
            <?php else: ?>
                <div class="table-responsive">
                    <table class="admin-table">
                        <thead>
                            <tr>
                                <th style="width:72px">Foto</th>
                                <th>Autor & Cargo</th>
                                <th>Relato</th>
                                <th>Status</th>
                                <th>Ordem</th>
                                <th style="width:160px">Ações</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($testimonials as $t): ?>
                            <tr>
                                <td>
                                    <?php if (!empty($t['photo_path']) && imagemExiste($t['photo_path'])): ?>
                                        <img src="<?= imagem($t['photo_path']) ?>" alt="" style="width:44px;height:44px;border-radius:50%;object-fit:cover;border:2px solid var(--gold);display:block">
                                    <?php else: ?>
                                        <div style="width:44px;height:44px;border-radius:50%;background:#f1f5f9;border:1px solid #e2e8f0;display:flex;align-items:center;justify-content:center;color:var(--admin-text-muted)">
                                            <?= icon('user', 20) ?>
                                        </div>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <a href="testimonial-form.php?id=<?= $t['id'] ?>"><strong><?= e($t['name']) ?></strong></a>
                                    <div style="font-size:.78rem;color:var(--admin-text-muted)"><?= e($t['role'] ?: 'Aluno(a)') ?></div>
                                </td>
                                <td style="max-width:360px">
                                    <div style="font-size:.85rem;color:#475569;display:-webkit-box;-webkit-line-clamp:2;-webkit-box-orient:vertical;overflow:hidden">
                                        “<?= e($t['content']) ?>”
                                    </div>
                                </td>
                                <td>
                                    <?php if ($t['published']): ?>
                                        <span class="badge badge--success"><?= icon('check-circle', 13) ?> Publicado</span>
                                    <?php else: ?>
                                        <span class="badge badge--muted">Oculto</span>
                                    <?php endif; ?>
                                </td>
                                <td><span class="badge badge--outline"><?= (int)$t['sort_order'] ?></span></td>
                                <td>
                                    <div style="display:flex;gap:8px">
                                        <a href="testimonial-form.php?id=<?= $t['id'] ?>" class="btn btn--outline btn--sm"><?= icon('edit', 14) ?> Editar</a>
                                        <a href="testimonials.php?delete=<?= $t['id'] ?>&csrf_token=<?= csrfToken() ?>" class="btn btn--danger btn--sm" onclick="return confirm('Excluir este depoimento?')"><?= icon('trash', 14) ?></a>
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
<?php require_once __DIR__ . '/../../includes/footer_admin.php'; ?>
