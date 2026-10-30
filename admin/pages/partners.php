<?php
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../config/app.php';
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/helpers.php';
require_once __DIR__ . '/../../includes/media.php';
requirePermission('partners');

$db = db();
$error = '';
$editing = null;

// Handle delete
if (isset($_GET['delete']) && is_numeric($_GET['delete'])) {
    if (!verifyCsrf($_GET['csrf_token'] ?? '')) { header('Location: partners.php?error=token'); exit; }
    $id = (int)$_GET['delete'];
    $stmt = $db->prepare("SELECT logo_id, name FROM partners WHERE id = ?");
    $stmt->execute([$id]);
    $p = $stmt->fetch();
    logActivity('excluir_parceiro', 'Parceiro: ' . ($p['name'] ?: "ID $id"));
    $db->prepare("DELETE FROM partners WHERE id = ?")->execute([$id]);
    header('Location: partners.php?deleted=1');
    exit;
}

// Load partner for editing
if (isset($_GET['edit']) && is_numeric($_GET['edit'])) {
    $stmt = $db->prepare("SELECT * FROM partners WHERE id = ?");
    $stmt->execute([(int)$_GET['edit']]);
    $editing = $stmt->fetch() ?: null;
}

// Handle save (add/edit)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifyCsrf($_POST['csrf_token'] ?? '')) {
        $error = 'Token inválido.';
    } else {
        $name      = trim($_POST['name'] ?? '');
        $url       = trim($_POST['url'] ?? '');
        $sortOrder = (int)($_POST['sort_order'] ?? 0);
        $partnerId = (int)($_POST['id'] ?? 0);

        if ($name === '') {
            $error = 'O nome da instituição é obrigatório.';
        } else {
            $logoId = null;
            if ($partnerId) {
                $old = $db->prepare("SELECT logo_id FROM partners WHERE id = ?");
                $old->execute([$partnerId]);
                $oldData = $old->fetch();
                $logoId = $oldData['logo_id'] ?? null;
            }

            $resolved = resolveSubmittedMediaImage('logo', 'parceiro');
            if ($resolved['error']) {
                $error = 'Erro na logo: ' . $resolved['error'];
            } elseif ($resolved['id']) {
                $logoId = $resolved['id'];
            }

            if (!$error) {
                if ($partnerId) {
                    $db->prepare("UPDATE partners SET name=?, url=?, logo_id=?, sort_order=? WHERE id=?")
                       ->execute([$name, $url ?: null, $logoId, $sortOrder, $partnerId]);
                } else {
                    $db->prepare("INSERT INTO partners (name, url, logo_id, sort_order) VALUES (?, ?, ?, ?)")
                       ->execute([$name, $url ?: null, $logoId, $sortOrder]);
                }
                header('Location: partners.php?saved=1');
                exit;
            }
        }
    }
}

$partners = $db->query("SELECT p.*, m.path AS logo_path FROM partners p LEFT JOIN media m ON m.id = p.logo_id ORDER BY p.sort_order ASC, p.name ASC")->fetchAll();

$pageTitle = 'Instituições Parceiras';
require_once __DIR__ . '/../../includes/header_admin.php';
?>

<div class="admin-wrapper">
    <?php require_once __DIR__ . '/../includes/sidebar.php'; ?>
    <main class="admin-main">
        <div class="admin-main__header">
            <div>
                <h1 class="admin-main__title"><?= icon('building', 26) ?> Instituições Parceiras</h1>
                <p class="admin-main__subtitle">Cadastre as universidades, escolas, órgãos públicos e apoiadores do Projeto Puxirum.</p>
            </div>
            <?php if (!$editing && !isset($_GET['add'])): ?>
                <a href="?add=1" class="btn btn--primary"><?= icon('plus', 18) ?> Nova Instituição</a>
            <?php else: ?>
                <a href="partners.php" class="btn btn--outline btn--sm"><?= icon('arrow-left', 15) ?> Voltar para Lista</a>
            <?php endif; ?>
        </div>

        <?php if (isset($_GET['deleted'])): ?><div class="alert alert--success animate"><?= icon('check-circle', 18) ?> Instituição excluída com sucesso!</div><?php endif; ?>
        <?php if (isset($_GET['saved'])): ?><div class="alert alert--success animate"><?= icon('check-circle', 18) ?> Instituição salva com sucesso!</div><?php endif; ?>
        <?php if ($error): ?><div class="alert alert--danger animate"><?= icon('alert-triangle', 18) ?> <?= e($error) ?></div><?php endif; ?>

        <?php if ($editing || isset($_GET['add'])): ?>
            <?php
            $p = $editing ?? ['id' => 0, 'name' => '', 'url' => '', 'logo_id' => null, 'sort_order' => (count($partners) + 1)];
            $logoPath = '';
            if (!empty($p['logo_id'])) {
                $logoStmt = $db->prepare("SELECT path FROM media WHERE id = ?");
                $logoStmt->execute([$p['logo_id']]);
                $logoData = $logoStmt->fetch();
                if ($logoData && imagemExiste($logoData['path'])) $logoPath = $logoData['path'];
            }
            ?>
            <form method="POST" enctype="multipart/form-data" class="form">
                <input type="hidden" name="csrf_token" value="<?= csrfToken() ?>">
                <input type="hidden" name="id" value="<?= (int)$p['id'] ?>">

                <div class="admin-form-grid">
                    <div class="admin-card">
                        <div class="admin-card__body">
                            <h3 class="admin-card__section-title"><?= icon('building', 18) ?> <?= $editing ? 'Editar Instituição Parceira' : 'Nova Instituição Parceira' ?></h3>

                            <div class="form__group">
                                <label class="form__label">Nome da Instituição *</label>
                                <input type="text" name="name" class="form__input" required value="<?= e($p['name']) ?>" placeholder="Ex: Universidade Federal do Oeste do Pará (UFOPA)">
                            </div>

                            <div class="form__row">
                                <div class="form__group">
                                    <label class="form__label">Site Oficial (URL Opcional)</label>
                                    <input type="url" name="url" class="form__input" value="<?= e($p['url'] ?? '') ?>" placeholder="https://www.ufopa.edu.br">
                                </div>

                                <div class="form__group">
                                    <label class="form__label">Ordem de Exibição</label>
                                    <input type="number" name="sort_order" class="form__input" value="<?= (int)$p['sort_order'] ?>" min="0">
                                </div>
                            </div>

                            <div style="display:flex;gap:12px;margin-top:20px;padding-top:16px;border-top:1px solid #f1f5f9">
                                <button type="submit" class="btn btn--primary"><?= icon('save', 17) ?> Salvar Instituição</button>
                                <a href="partners.php" class="btn btn--outline">Cancelar</a>
                            </div>
                        </div>
                    </div>

                    <div class="admin-form-stack">
                        <div class="admin-card">
                            <div class="admin-card__body">
                                <h3 class="admin-card__section-title"><?= icon('image', 18) ?> Logotipo Oficial</h3>

                                <div class="media-UploadBox">
                                    <div class="media-UploadBox__actions">
                                        <button type="button" class="btn btn--primary btn--sm" onclick="openMediaPicker('fit')">
                                            <?= icon('image', 15) ?> Escolher / Enviar Logo
                                        </button>
                                        <button type="button" class="btn btn--outline btn--sm" onclick="reopenCropModal()">
                                            <?= icon('crop', 15) ?> Ajustar Enquadramento
                                        </button>
                                    </div>
                                    <span id="selected-logo-name" style="display:block;margin-top:8px;font-size:.8rem;color:var(--admin-text-muted)"></span>

                                    <div id="selected-logo-preview" class="media-PreviewCard" style="<?= $logoPath ? 'display:block' : 'display:none' ?>;text-align:center">
                                        <p class="media-PreviewCard__label" style="justify-content:center"><?= icon('check-circle', 14) ?> Prévia do Logotipo:</p>
                                        <img id="selected-logo-img" src="<?= $logoPath ? e(imagem($logoPath)) : '' ?>" style="max-height:100px;max-width:100%;object-fit:contain;margin:0 auto;display:block">
                                    </div>

                                    <div style="margin-top:12px">
                                        <label class="form__label" style="font-size:.76rem;color:var(--admin-text-muted)">Ou envie arquivo direto (PNG transparente recomendado):</label>
                                        <input type="file" name="logo" class="form__input" accept="image/*">
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </form>
        <?php else: ?>
            <div class="admin-card">
                <div class="admin-card__header">
                    <h3><?= icon('building', 18) ?> Parceiros Cadastrados (<?= count($partners) ?>)</h3>
                </div>
                <?php if (empty($partners)): ?>
                    <div style="text-align:center;padding:60px 40px;color:var(--admin-text-muted)">
                        <?= icon('building', 48) ?>
                        <h3 style="color:var(--brown-dark);margin:16px 0 8px">Nenhuma instituição parceira cadastrada</h3>
                        <p style="margin-bottom:24px">Adicione as instituições apoiadoras do projeto para exibição no rodapé e página inicial.</p>
                        <a href="?add=1" class="btn btn--primary"><?= icon('plus', 16) ?> Adicionar Instituição</a>
                    </div>
                <?php else: ?>
                    <div class="table-responsive">
                        <table class="admin-table">
                            <thead>
                                <tr>
                                    <th style="width:110px">Logotipo</th>
                                    <th>Instituição</th>
                                    <th>Site Oficial</th>
                                    <th>Ordem</th>
                                    <th>Ações</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($partners as $p): ?>
                                <tr>
                                    <td>
                                        <?php if ($p['logo_path'] && imagemExiste($p['logo_path'])): ?>
                                            <div style="width:84px;height:48px;background:#f8fafc;border:1px solid #e2e8f0;border-radius:10px;display:flex;align-items:center;justify-content:center;padding:6px">
                                                <img src="<?= e(imagem($p['logo_path'])) ?>" alt="<?= e($p['name']) ?>" style="max-height:100%;max-width:100%;object-fit:contain">
                                            </div>
                                        <?php else: ?>
                                            <div style="width:84px;height:48px;background:#f1f5f9;border-radius:10px;display:flex;align-items:center;justify-content:center;color:#94a3b8;border:1px solid #e2e8f0">
                                                <?= icon('building', 20) ?>
                                            </div>
                                        <?php endif; ?>
                                    </td>
                                    <td><strong><?= e($p['name']) ?></strong></td>
                                    <td>
                                        <?php if ($p['url']): ?>
                                            <a href="<?= e($p['url']) ?>" target="_blank" rel="noopener noreferrer" class="badge badge--outline" style="text-decoration:none;gap:5px">
                                                <?= icon('external-link', 12) ?> <?= e($p['url']) ?>
                                            </a>
                                        <?php else: ?>
                                            <span style="color:var(--admin-text-muted)">—</span>
                                        <?php endif; ?>
                                    </td>
                                    <td><span class="badge badge--muted">#<?= (int)$p['sort_order'] ?></span></td>
                                    <td>
                                        <div style="display:flex;gap:6px">
                                            <a href="?edit=<?= $p['id'] ?>" class="btn btn--outline btn--sm"><?= icon('edit', 14) ?> Editar</a>
                                            <a href="?delete=<?= $p['id'] ?>&csrf_token=<?= csrfToken() ?>" class="btn btn--danger btn--sm" onclick="return confirm('Excluir <?= e(addslashes($p['name'])) ?>?')"><?= icon('trash', 14) ?></a>
                                        </div>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php endif; ?>
            </div>
        <?php endif; ?>
    </main>
</div>

<?php
$pickerDefaultAspect = 'fit';
require_once __DIR__ . '/../includes/media-picker.php';
require_once __DIR__ . '/../../includes/footer_admin.php';
?>
