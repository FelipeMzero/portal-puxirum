<?php
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../config/app.php';
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/helpers.php';
require_once __DIR__ . '/../../includes/media.php';
requirePermission('materials');

$db = db();
$editId = (int)($_GET['edit'] ?? 0);
$editData = null;

if ($editId) {
    $stmt = $db->prepare("SELECT m.*, med.path AS file_path, med.original_name FROM materials m LEFT JOIN media med ON med.id = m.file_id WHERE m.id = ?");
    $stmt->execute([$editId]);
    $editData = $stmt->fetch();
}

// Delete material
if (isset($_GET['delete'])) {
    if (!verifyCsrf($_GET['csrf_token'] ?? '')) {
        redirect('materials.php?error=token');
    }
    $id = (int)$_GET['delete'];
    $mat = $db->prepare("SELECT m.file_id, m.title FROM materials m WHERE m.id = ?");
    $mat->execute([$id]);
    $m = $mat->fetch();
    if ($m && $m['file_id']) {
        deleteMedia((int)$m['file_id']);
    }
    logActivity('excluir_material', 'Material: ' . ($m['title'] ?: "ID $id"));
    $db->prepare('DELETE FROM materials WHERE id = ?')->execute([$id]);
    redirect('materials.php?deleted=1');
}

// Add/Edit material
$msg = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && (isset($_POST['add']) || isset($_POST['edit']))) {
    if (!verifyCsrf($_POST['csrf_token'] ?? '')) {
        $msg = 'Token inválido.';
    } else {
        $title = trim($_POST['title'] ?? '');
        $type  = $_POST['type'] ?? 'apostila';
        $courseId = (int)($_POST['course_id'] ?? 0);
        $featured = isset($_POST['featured']) ? 1 : 0;
        $editing = (int)($_POST['edit_id'] ?? 0);

        if (empty($title) && empty($_FILES['file']['tmp_name'])) {
            $msg = 'Informe um nome ou selecione um arquivo.';
        } elseif (!empty($_FILES['file']['tmp_name'])) {
            if (empty($title)) {
                $title = pathinfo($_FILES['file']['name'], PATHINFO_FILENAME);
            }
            $upload = uploadFile($_FILES['file'], 'document');
            if ($upload['success']) {
                if ($editing) {
                    $old = $db->prepare("SELECT file_id FROM materials WHERE id = ?");
                    $old->execute([$editing]);
                    $oldData = $old->fetch();
                    if ($oldData && $oldData['file_id']) {
                        deleteMedia((int)$oldData['file_id']);
                    }
                    $stmt = $db->prepare("UPDATE materials SET title=?, type=?, course_id=?, file_id=?, featured=? WHERE id=?");
                    $stmt->execute([$title, $type, $courseId ?: null, $upload['id'], $featured, $editing]);
                    redirect('materials.php?saved=1');
                } else {
                    $stmt = $db->prepare("INSERT INTO materials (title, type, course_id, file_id, featured) VALUES (?, ?, ?, ?, ?)");
                    $stmt->execute([$title, $type, $courseId ?: null, $upload['id'], $featured]);
                    redirect('materials.php?saved=1');
                }
            } else {
                $msg = 'Erro no upload: ' . $upload['message'];
            }
        } elseif ($editing) {
            $stmt = $db->prepare("UPDATE materials SET title=?, type=?, course_id=?, featured=? WHERE id=?");
            $stmt->execute([$title, $type, $courseId ?: null, $featured, $editing]);
            redirect('materials.php?saved=1');
        } else {
            $msg = 'Selecione um arquivo para enviar.';
        }
    }
}

$courses = $db->query("SELECT id, title FROM courses ORDER BY title ASC")->fetchAll();

$materials = $db->query("
    SELECT m.*, c.title AS course_title, med.path AS file_path, med.original_name, med.size_bytes
    FROM materials m
    LEFT JOIN courses c ON c.id = m.course_id
    LEFT JOIN media med ON med.id = m.file_id
    ORDER BY m.created_at DESC
")->fetchAll();

$featuredCount = count(array_filter($materials, fn($m) => !empty($m['featured'])));
$linkedToCourseCount = count(array_filter($materials, fn($m) => !empty($m['course_id'])));

$pageTitle = 'Gerenciar Materiais';
$basePath = '../';
require_once __DIR__ . '/../../includes/header_admin.php';
?>
<div class="admin-wrapper">
    <?php $adminPath = '../'; require_once __DIR__ . '/../includes/sidebar.php'; ?>
    <main class="admin-main">
        <div class="admin-main__header">
            <div>
                <h1 class="admin-main__title"><?= icon('book', 26) ?> Materiais para Download</h1>
                <p class="admin-main__subtitle">Disponibilize apostilas, slides, listas de exercícios e manuais para os estudantes do Portal Puxirum.</p>
            </div>
            <?php if ($editData): ?>
                <a href="materials.php" class="btn btn--outline btn--sm"><?= icon('plus', 15) ?> Novo Material</a>
            <?php endif; ?>
        </div>

        <div class="admin-kpi-strip">
            <div class="admin-kpi-card">
                <div class="admin-kpi-card__icon"><?= icon('book', 24) ?></div>
                <div>
                    <div class="admin-kpi-card__val"><?= count($materials) ?></div>
                    <div class="admin-kpi-card__label">Materiais Publicados</div>
                </div>
            </div>
            <div class="admin-kpi-card">
                <div class="admin-kpi-card__icon admin-kpi-card__icon--gold"><?= icon('star', 24) ?></div>
                <div>
                    <div class="admin-kpi-card__val"><?= $featuredCount ?></div>
                    <div class="admin-kpi-card__label">Destaques na Home</div>
                </div>
            </div>
            <div class="admin-kpi-card">
                <div class="admin-kpi-card__icon admin-kpi-card__icon--blue"><?= icon('graduation-cap', 24) ?></div>
                <div>
                    <div class="admin-kpi-card__val"><?= $linkedToCourseCount ?></div>
                    <div class="admin-kpi-card__label">Vinculados a Cursos</div>
                </div>
            </div>
        </div>

        <?php if ($msg): ?>
            <div class="alert alert--danger animate"><?= icon('alert-triangle', 18) ?> <?= e($msg) ?></div>
        <?php endif; ?>
        <?php if (isset($_GET['deleted']) || isset($_GET['saved'])): ?>
            <div class="alert alert--success animate">
                <?= icon('check-circle', 18) ?> <?= isset($_GET['deleted']) ? 'Material excluído com sucesso!' : 'Material salvo com sucesso!' ?>
            </div>
        <?php endif; ?>

        <!-- Formulário de Adição / Edição -->
        <div class="admin-card" style="margin-bottom:24px">
            <div class="admin-card__header">
                <h3><?= $editData ? icon('edit', 18) . ' Editar Material: ' . e($editData['title']) : icon('plus-circle', 18) . ' Cadastrar Novo Material' ?></h3>
                <?php if ($editData): ?>
                    <a href="materials.php" class="btn btn--outline btn--sm">Cancelar Edição</a>
                <?php endif; ?>
            </div>
            <div class="admin-card__body">
                <form method="POST" enctype="multipart/form-data" class="form">
                    <input type="hidden" name="csrf_token" value="<?= csrfToken() ?>">
                    <input type="hidden" name="edit_id" value="<?= $editId ?>">

                    <div style="display:grid;grid-template-columns:repeat(auto-fit, minmax(210px, 1fr));gap:16px;align-items:end">
                        <div class="form__group" style="margin:0">
                            <label class="form__label">Nome do Material *</label>
                            <input type="text" name="title" class="form__input" required placeholder="Ex: Apostila Prática de Informática" value="<?= e($editData['title'] ?? '') ?>">
                        </div>

                        <div class="form__group" style="margin:0">
                            <label class="form__label">Categoria / Tipo</label>
                            <select name="type" class="form__select">
                                <?php $curType = $editData['type'] ?? 'apostila'; ?>
                                <option value="apostila" <?= $curType === 'apostila' ? 'selected' : '' ?>>Apostila</option>
                                <option value="slides" <?= $curType === 'slides' ? 'selected' : '' ?>>Slides</option>
                                <option value="exercicios" <?= $curType === 'exercicios' ? 'selected' : '' ?>>Exercícios</option>
                                <option value="revisao" <?= $curType === 'revisao' ? 'selected' : '' ?>>Revisão</option>
                                <option value="simulado" <?= $curType === 'simulado' ? 'selected' : '' ?>>Simulado</option>
                                <option value="manual" <?= $curType === 'manual' ? 'selected' : '' ?>>Manual</option>
                                <option value="outro" <?= $curType === 'outro' ? 'selected' : '' ?>>Outro</option>
                            </select>
                        </div>

                        <div class="form__group" style="margin:0">
                            <label class="form__label">Curso Vinculado (Opcional)</label>
                            <select name="course_id" class="form__select">
                                <option value="">— Geral (Aberto a Todos) —</option>
                                <?php $curCid = (int)($editData['course_id'] ?? 0); ?>
                                <?php foreach ($courses as $c): ?>
                                    <option value="<?= $c['id'] ?>" <?= $curCid === (int)$c['id'] ? 'selected' : '' ?>><?= e($c['title']) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>

                        <div class="form__group" style="margin:0">
                            <label class="form__label">Arquivo <?= $editData ? '(vazio mantém o atual)' : '*' ?></label>
                            <input type="file" name="file" class="form__input" <?= $editData ? '' : 'required' ?> accept=".pdf,.doc,.docx,.ppt,.pptx,.zip,.rar,.xls,.xlsx" style="padding:8px 12px;font-size:.82rem">
                        </div>
                    </div>

                    <div style="display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:16px;margin-top:18px;padding-top:16px;border-top:1px solid #f1f5f9">
                        <div style="display:flex;align-items:center;gap:16px;flex-wrap:wrap">
                            <label class="form__checkbox" style="padding:8px 14px">
                                <input type="checkbox" name="featured" value="1" <?= !empty($editData['featured']) ? 'checked' : '' ?>>
                                <span><?= icon('star', 14) ?> Destacar este material na página inicial</span>
                            </label>
                            <?php if ($editData && !empty($editData['file_path'])): ?>
                                <span style="font-size:.83rem;color:var(--admin-text-muted)">
                                    Arquivo atual: <a href="<?= imagem($editData['file_path']) ?>" target="_blank" rel="noopener noreferrer" download="<?= e($editData['original_name'] ?? '') ?>" style="color:var(--primary);font-weight:700"><?= e($editData['original_name'] ?: $editData['file_path']) ?></a>
                                </span>
                            <?php endif; ?>
                        </div>

                        <button type="submit" name="<?= $editData ? 'edit' : 'add' ?>" class="btn btn--primary">
                            <?= icon('save', 17) ?> <?= $editData ? 'Salvar Alterações' : 'Publicar Material' ?>
                        </button>
                    </div>
                </form>
            </div>
        </div>

        <!-- Tabela de Materiais -->
        <div class="admin-card">
            <div class="admin-card__header">
                <h3><?= icon('list', 18) ?> Acervo de Materiais (<?= count($materials) ?>)</h3>
                <div style="position:relative;min-width:240px">
                    <span style="position:absolute;left:12px;top:50%;transform:translateY(-50%);color:var(--admin-text-muted);pointer-events:none"><?= icon('search', 15) ?></span>
                    <input type="search" id="materialSearchInput" class="form__input" placeholder="Filtrar por nome, tipo ou curso..." style="padding:8px 12px 8px 36px;font-size:.82rem" oninput="filterMaterialsTable()">
                </div>
            </div>
            <div class="table-responsive">
                <table class="admin-table" id="materialsTable">
                    <thead>
                        <tr>
                            <th>Material</th>
                            <th>Categoria</th>
                            <th>Curso</th>
                            <th>Formato & Download</th>
                            <th>Ações</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($materials)): ?>
                            <tr><td colspan="5" style="text-align:center;padding:48px;color:var(--admin-text-muted)">Nenhum material cadastrado ainda.</td></tr>
                        <?php else: ?>
                            <?php foreach ($materials as $m): ?>
                            <tr class="material-row">
                                <td>
                                    <div style="font-weight:700;color:var(--admin-text)"><?= e($m['title']) ?></div>
                                    <?php if (!empty($m['featured'])): ?>
                                        <span class="badge badge--gold" style="margin-top:4px;font-size:.66rem"><?= icon('star', 11) ?> Destaque na Home</span>
                                    <?php endif; ?>
                                </td>
                                <td><span class="badge badge--outline"><?= e(ucfirst($m['type'])) ?></span></td>
                                <td>
                                    <?php if (!empty($m['course_title'])): ?>
                                        <span class="badge badge--info"><?= e($m['course_title']) ?></span>
                                    <?php else: ?>
                                        <span style="color:var(--admin-text-muted);font-size:.83rem">Geral (Todos)</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <?php if ($m['file_path']):
                                        $ext = strtolower(pathinfo($m['file_path'], PATHINFO_EXTENSION));
                                        $fileIcon = match($ext) {
                                            'pdf' => 'file-pdf',
                                            'doc', 'docx' => 'file-doc',
                                            'zip' => 'file-zip',
                                            'rar' => 'file-rar',
                                            'ppt', 'pptx' => 'file-ppt',
                                            'xls', 'xlsx' => 'file-xls',
                                            default => 'file'
                                        };
                                    ?>
                                        <a href="<?= imagem($m['file_path']) ?>" target="_blank" rel="noopener noreferrer" download="<?= e($m['original_name'] ?? '') ?>" class="btn btn--ghost btn--sm" style="gap:6px">
                                            <?= icon($fileIcon, 15) ?> Baixar <?= strtoupper($ext) ?>
                                        </a>
                                    <?php else: ?>
                                        <span style="color:var(--admin-text-muted);font-style:italic">Sem arquivo</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <div style="display:flex;gap:6px">
                                        <a href="materials.php?edit=<?= $m['id'] ?>" class="btn btn--outline btn--sm" title="Editar"><?= icon('edit', 14) ?> Editar</a>
                                        <a href="materials.php?delete=<?= $m['id'] ?>&csrf_token=<?= csrfToken() ?>" class="btn btn--danger btn--sm" onclick="return confirm('Excluir <?= e(addslashes($m['title'])) ?>?')" title="Excluir"><?= icon('trash', 14) ?></a>
                                    </div>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </main>
</div>

<script>
document.querySelector('input[name="file"]')?.addEventListener('change', function() {
    const titleInput = document.querySelector('input[name="title"]');
    if (this.files.length && !titleInput.value.trim()) {
        titleInput.value = this.files[0].name.replace(/\.[^.]+$/, '');
    }
});

function filterMaterialsTable() {
    var q = (document.getElementById('materialSearchInput')?.value || '').toLowerCase().trim();
    document.querySelectorAll('#materialsTable .material-row').forEach(function(row) {
        var text = (row.textContent || '').toLowerCase();
        row.style.display = (!q || text.indexOf(q) !== -1) ? '' : 'none';
    });
}
</script>
<?php require_once __DIR__ . '/../../includes/footer_admin.php'; ?>
