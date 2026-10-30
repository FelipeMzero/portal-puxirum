<?php
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../config/app.php';
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/helpers.php';
require_once __DIR__ . '/../../includes/media.php';
requirePermission('team');

// AJAX upload endpoint (used by media picker modal)
if (isset($_GET['ajax_upload']) && $_SERVER['REQUEST_METHOD'] === 'POST') {
    header('Content-Type: application/json');
    if (!verifyCsrf($_POST['csrf_token'] ?? '')) {
        echo json_encode(['error' => 'Token inválido.']);
        exit;
    }
    if (empty($_FILES['file']['tmp_name']) || $_FILES['file']['error'] !== UPLOAD_ERR_OK) {
        echo json_encode(['error' => 'Nenhum arquivo enviado.']);
        exit;
    }
    $upload = uploadFile($_FILES['file'], 'image');
    if ($upload['success']) {
        $stmt = db()->prepare("SELECT original_name, filename FROM media WHERE id = ?");
        $stmt->execute([$upload['id']]);
        $m = $stmt->fetch();
        echo json_encode([
            'id' => $upload['id'],
            'path' => $upload['path'],
            'original_name' => $m['original_name'] ?? '',
            'filename' => $m['filename'] ?? $upload['path'],
        ]);
    } else {
        echo json_encode(['error' => $upload['message']]);
    }
    exit;
}

$db = db();
$error = '';
$editing = null;

// Handle delete
if (isset($_GET['delete']) && is_numeric($_GET['delete'])) {
    if (!verifyCsrf($_GET['csrf_token'] ?? '')) { header('Location: team.php?error=token'); exit; }
    $id = (int)$_GET['delete'];
    $stmt = $db->prepare("SELECT photo_id, name FROM team_members WHERE id = ?");
    $stmt->execute([$id]);
    $p = $stmt->fetch();
    if ($p && $p['photo_id']) deleteMedia((int)$p['photo_id']);
    logActivity('excluir_membro_equipe', 'Membro: ' . ($p['name'] ?: "ID $id"));
    $db->prepare("DELETE FROM team_members WHERE id = ?")->execute([$id]);
    header('Location: team.php?deleted=1');
    exit;
}

// Load team member for editing
if (isset($_GET['edit']) && is_numeric($_GET['edit'])) {
    $stmt = $db->prepare("SELECT * FROM team_members WHERE id = ?");
    $stmt->execute([(int)$_GET['edit']]);
    $editing = $stmt->fetch() ?: null;
}

// Handle save (add/edit)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifyCsrf($_POST['csrf_token'] ?? '')) {
        $error = 'Token inválido.';
    } else {
        $name      = trim($_POST['name'] ?? '');
        $category  = trim($_POST['category'] ?? 'DISCENTE');
        $role      = trim($_POST['role'] ?? 'VOLUNTÁRIO(A)');
        $sortOrder = (int)($_POST['sort_order'] ?? 0);
        $memberId  = (int)($_POST['id'] ?? 0);

        if ($name === '') {
            $error = 'O nome é obrigatório.';
        } else {
            $photoId = null;
            if ($memberId) {
                $old = $db->prepare("SELECT photo_id FROM team_members WHERE id = ?");
                $old->execute([$memberId]);
                $oldData = $old->fetch();
                $photoId = $oldData['photo_id'] ?? null;
            }

            $resolved = resolveSubmittedMediaImage('photo', 'equipe_' . slugify($name));
            if (!empty($resolved['error'])) {
                $error = 'Erro na foto: ' . $resolved['error'];
            } elseif (!empty($resolved['id'])) {
                $photoId = $resolved['id'];
            }

            if (!$error) {
                if ($memberId) {
                    $db->prepare("UPDATE team_members SET name=?, category=?, role=?, photo_id=?, sort_order=? WHERE id=?")
                       ->execute([$name, $category, $role, $photoId, $sortOrder, $memberId]);
                } else {
                    $db->prepare("INSERT INTO team_members (name, category, role, photo_id, sort_order) VALUES (?, ?, ?, ?, ?)")
                       ->execute([$name, $category, $role, $photoId, $sortOrder]);
                }
                header('Location: team.php?saved=1');
                exit;
            }
        }
    }
}

$team = $db->query("SELECT t.*, m.path AS photo_path FROM team_members t LEFT JOIN media m ON m.id = t.photo_id ORDER BY t.sort_order ASC, t.name ASC")->fetchAll();
$docentesCount  = count(array_filter($team, fn($t) => strtoupper($t['category'] ?? '') === 'DOCENTE'));
$discentesCount = count($team) - $docentesCount;

$pageTitle = 'Membros da Equipe';
require_once __DIR__ . '/../../includes/header_admin.php';
?>

<div class="admin-wrapper">
    <?php require_once __DIR__ . '/../includes/sidebar.php'; ?>
    <main class="admin-main">
        <div class="admin-main__header">
            <div>
                <h1 class="admin-main__title"><?= icon('users', 26) ?> Membros da Equipe Puxirum</h1>
                <p class="admin-main__subtitle">Gerencie os docentes, discentes, bolsistas e voluntários exibidos na página Quem Somos.</p>
            </div>
            <?php if (!$editing && !isset($_GET['add'])): ?>
                <a href="?add=1" class="btn btn--primary"><?= icon('plus', 18) ?> Novo Membro</a>
            <?php else: ?>
                <a href="team.php" class="btn btn--outline btn--sm"><?= icon('arrow-left', 15) ?> Voltar para Equipe</a>
            <?php endif; ?>
        </div>

        <?php if (isset($_GET['deleted'])): ?><div class="alert alert--success animate"><?= icon('check-circle', 18) ?> Membro excluído com sucesso!</div><?php endif; ?>
        <?php if (isset($_GET['saved'])): ?><div class="alert alert--success animate"><?= icon('check-circle', 18) ?> Membro salvo com sucesso!</div><?php endif; ?>
        <?php if ($error): ?><div class="alert alert--danger animate"><?= icon('alert-triangle', 18) ?> <?= e($error) ?></div><?php endif; ?>

        <?php if ($editing || isset($_GET['add'])): ?>
            <?php
            $p = $editing ?? ['id' => 0, 'name' => '', 'category' => 'DISCENTE', 'role' => 'VOLUNTÁRIO(A)', 'photo_id' => null, 'sort_order' => (count($team) + 1)];
            $currentPhotoPath = '';
            if (!empty($p['photo_id'])) {
                $photoStmt = $db->prepare("SELECT path FROM media WHERE id = ?");
                $photoStmt->execute([$p['photo_id']]);
                $photoData = $photoStmt->fetch();
                if ($photoData && imagemExiste($photoData['path'])) {
                    $currentPhotoPath = $photoData['path'];
                }
            }
            ?>
            <form method="POST" enctype="multipart/form-data" class="form">
                <input type="hidden" name="csrf_token" value="<?= csrfToken() ?>">
                <input type="hidden" name="id" value="<?= (int)$p['id'] ?>">

                <div class="admin-form-grid">
                    <!-- COLUNA PRINCIPAL: DADOS DO MEMBRO -->
                    <div class="admin-card">
                        <div class="admin-card__body">
                            <h3 class="admin-card__section-title"><?= icon('user-edit', 18) ?> <?= $editing ? 'Editar Membro da Equipe' : 'Novo Membro da Equipe' ?></h3>

                            <div class="form__group">
                                <label class="form__label">Nome Completo *</label>
                                <input type="text" name="name" class="form__input" required value="<?= e($p['name']) ?>" placeholder="Ex: Prof. Dr. Fulano de Tal">
                            </div>

                            <div class="form__row">
                                <div class="form__group">
                                    <label class="form__label">Categoria *</label>
                                    <select name="category" class="form__select" required>
                                        <option value="DISCENTE" <?= $p['category'] === 'DISCENTE' ? 'selected' : '' ?>>DISCENTE (Estudante)</option>
                                        <option value="DOCENTE" <?= $p['category'] === 'DOCENTE' ? 'selected' : '' ?>>DOCENTE (Professor / Orientador)</option>
                                    </select>
                                </div>

                                <div class="form__group">
                                    <label class="form__label">Função no Projeto *</label>
                                    <select name="role" class="form__select" required>
                                        <option value="VOLUNTÁRIO(A)" <?= $p['role'] === 'VOLUNTÁRIO(A)' ? 'selected' : '' ?>>VOLUNTÁRIO(A)</option>
                                        <option value="COORDENADOR(A)" <?= $p['role'] === 'COORDENADOR(A)' ? 'selected' : '' ?>>COORDENADOR(A)</option>
                                        <option value="VICE-COORDENADOR(A)" <?= $p['role'] === 'VICE-COORDENADOR(A)' ? 'selected' : '' ?>>VICE-COORDENADOR(A)</option>
                                        <option value="MEMBRO EQUIPE EXECUTORA" <?= $p['role'] === 'MEMBRO EQUIPE EXECUTORA' ? 'selected' : '' ?>>MEMBRO EQUIPE EXECUTORA</option>
                                        <option value="BOLSISTA" <?= $p['role'] === 'BOLSISTA' ? 'selected' : '' ?>>BOLSISTA</option>
                                        <option value="DESENVOLVEDOR(A)" <?= $p['role'] === 'DESENVOLVEDOR(A)' ? 'selected' : '' ?>>DESENVOLVEDOR(A)</option>
                                        <option value="COLABORADOR(A)" <?= $p['role'] === 'COLABORADOR(A)' ? 'selected' : '' ?>>COLABORADOR(A)</option>
                                    </select>
                                </div>
                            </div>

                            <div class="form__group">
                                <label class="form__label">Ordem de Exibição</label>
                                <input type="number" name="sort_order" class="form__input" value="<?= (int)$p['sort_order'] ?>" min="0" style="max-width:180px">
                                <span class="form__help">Menor número aparece primeiro na seção Quem Somos.</span>
                            </div>

                            <div style="display:flex;gap:12px;margin-top:24px;padding-top:16px;border-top:1px solid #f1f5f9">
                                <button type="submit" class="btn btn--primary"><?= icon('save', 18) ?> <?= $editing ? 'Salvar Alterações' : 'Cadastrar Membro' ?></button>
                                <a href="team.php" class="btn btn--outline">Cancelar</a>
                            </div>
                        </div>
                    </div>

                    <!-- COLUNA LATERAL: FOTO 1:1 -->
                    <div class="admin-form-stack">
                        <div class="admin-card">
                            <div class="admin-card__body">
                                <h3 class="admin-card__section-title"><?= icon('image', 18) ?> Foto de Perfil (1:1)</h3>

                                <div class="media-UploadBox">
                                    <div class="media-UploadBox__actions">
                                        <button type="button" class="btn btn--primary btn--sm" onclick="openMediaPicker('1:1')">
                                            <?= icon('image', 15) ?> Galeria / Enviar Foto
                                        </button>
                                        <button type="button" class="btn btn--outline btn--sm" onclick="reopenCropModal()">
                                            <?= icon('crop', 15) ?> Ajustar Rosto (1:1)
                                        </button>
                                    </div>
                                    <span id="selected-logo-name" style="display:block;margin-top:8px;font-size:.8rem;color:var(--admin-text-muted)"></span>

                                    <div id="selected-logo-preview" class="media-PreviewCard" style="<?= $currentPhotoPath ? 'display:block' : 'display:none' ?>;text-align:center">
                                        <p class="media-PreviewCard__label" style="justify-content:center"><?= icon('check-circle', 14) ?> Prévia do Avatar:</p>
                                        <img id="selected-logo-img" src="<?= $currentPhotoPath ? e(imagem($currentPhotoPath)) : '' ?>" alt="" style="width:120px;height:120px;border-radius:50%;object-fit:cover;margin:0 auto;border:3px solid var(--gold);box-shadow:0 6px 16px rgba(0,0,0,.1)">
                                    </div>

                                    <div style="margin-top:12px">
                                        <label class="form__label" style="font-size:.76rem;color:var(--admin-text-muted)">Ou envie arquivo direto:</label>
                                        <input type="file" name="photo" class="form__input" accept="image/*" onchange="previewTeamMemberPhoto(this)">
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </form>

            <script>
            function previewTeamMemberPhoto(input) {
                if (input.files && input.files[0]) {
                    var reader = new FileReader();
                    reader.onload = function(e) {
                        var img = document.getElementById('selected-logo-img');
                        var box = document.getElementById('selected-logo-preview');
                        if (img && box) {
                            img.src = e.target.result;
                            box.style.display = 'block';
                        }
                    };
                    reader.readAsDataURL(input.files[0]);
                }
            }
            </script>
        <?php else: ?>
            <div class="admin-kpi-strip">
                <div class="admin-kpi-card">
                    <div class="admin-kpi-card__icon"><?= icon('users', 24) ?></div>
                    <div>
                        <div class="admin-kpi-card__val"><?= count($team) ?></div>
                        <div class="admin-kpi-card__label">Total na Equipe</div>
                    </div>
                </div>
                <div class="admin-kpi-card">
                    <div class="admin-kpi-card__icon admin-kpi-card__icon--gold"><?= icon('graduation-cap', 24) ?></div>
                    <div>
                        <div class="admin-kpi-card__val"><?= $docentesCount ?></div>
                        <div class="admin-kpi-card__label">Docentes</div>
                    </div>
                </div>
                <div class="admin-kpi-card">
                    <div class="admin-kpi-card__icon admin-kpi-card__icon--blue"><?= icon('award', 24) ?></div>
                    <div>
                        <div class="admin-kpi-card__val"><?= $discentesCount ?></div>
                        <div class="admin-kpi-card__label">Discentes & Bolsistas</div>
                    </div>
                </div>
            </div>

            <div class="admin-card">
                <div class="admin-card__header">
                    <div class="media-filter-pills">
                        <button type="button" class="media-filter-pill active" onclick="filterTeamCategory('ALL', this)">Todos <span class="media-filter-pill__count"><?= count($team) ?></span></button>
                        <button type="button" class="media-filter-pill" onclick="filterTeamCategory('DOCENTE', this)">Docentes <span class="media-filter-pill__count"><?= $docentesCount ?></span></button>
                        <button type="button" class="media-filter-pill" onclick="filterTeamCategory('DISCENTE', this)">Discentes <span class="media-filter-pill__count"><?= $discentesCount ?></span></button>
                    </div>
                    <div style="position:relative;min-width:230px">
                        <span style="position:absolute;left:12px;top:50%;transform:translateY(-50%);color:var(--admin-text-muted);pointer-events:none"><?= icon('search', 15) ?></span>
                        <input type="search" id="teamSearchInput" class="form__input" placeholder="Buscar integrante..." style="padding:8px 12px 8px 36px;font-size:.82rem" oninput="filterTeamRows()">
                    </div>
                </div>

                <?php if (empty($team)): ?>
                    <div style="text-align:center;padding:60px 40px;color:var(--admin-text-muted)">
                        <?= icon('users', 48) ?>
                        <h3 style="color:var(--brown-dark);margin:16px 0 8px">Nenhum membro cadastrado</h3>
                        <p style="margin-bottom:24px">Adicione os integrantes da equipe do projeto.</p>
                        <a href="?add=1" class="btn btn--primary"><?= icon('plus', 16) ?> Adicionar Membro</a>
                    </div>
                <?php else: ?>
                    <div class="table-responsive">
                        <table class="admin-table" id="teamTable">
                            <thead>
                                <tr>
                                    <th>Integrante</th>
                                    <th>Categoria</th>
                                    <th>Função no Projeto</th>
                                    <th>Ordem</th>
                                    <th>Ações</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($team as $member):
                                    $parts = preg_split('/\s+/', trim($member['name'] ?: 'PX'));
                                    $inits = mb_strtoupper(mb_substr($parts[0], 0, 1) . (isset($parts[1]) ? mb_substr(end($parts), 0, 1) : ''));
                                ?>
                                <tr class="team-row" data-cat="<?= e(strtoupper($member['category'] ?? '')) ?>">
                                    <td>
                                        <div class="user-cell">
                                            <div class="user-cell__avatar user-cell__avatar--round" style="width:46px;height:46px">
                                                <?php if ($member['photo_path'] && imagemExiste($member['photo_path'])): ?>
                                                    <img src="<?= e(imagem($member['photo_path'])) ?>" alt="<?= e($member['name']) ?>">
                                                <?php else: ?>
                                                    <?= e($inits) ?>
                                                <?php endif; ?>
                                            </div>
                                            <div class="user-cell__info">
                                                <div class="user-cell__name"><?= e($member['name']) ?></div>
                                            </div>
                                        </div>
                                    </td>
                                    <td>
                                        <span class="badge badge--<?= strtoupper($member['category']) === 'DOCENTE' ? 'info' : 'outline' ?>">
                                            <?= e($member['category']) ?>
                                        </span>
                                    </td>
                                    <td><span class="badge badge--gold"><?= e($member['role']) ?></span></td>
                                    <td><span class="badge badge--muted">#<?= (int)$member['sort_order'] ?></span></td>
                                    <td>
                                        <div style="display:flex;gap:6px">
                                            <a href="?edit=<?= $member['id'] ?>" class="btn btn--outline btn--sm"><?= icon('edit', 14) ?> Editar</a>
                                            <a href="?delete=<?= $member['id'] ?>&csrf_token=<?= csrfToken() ?>" class="btn btn--danger btn--sm" onclick="return confirm('Excluir <?= e(addslashes($member['name'])) ?>?')"><?= icon('trash', 14) ?></a>
                                        </div>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php endif; ?>
            </div>

            <script>
            var activeTeamCat = 'ALL';
            function filterTeamCategory(cat, btn) {
                activeTeamCat = cat;
                document.querySelectorAll('.media-filter-pill').forEach(p => p.classList.remove('active'));
                if (btn) btn.classList.add('active');
                filterTeamRows();
            }
            function filterTeamRows() {
                var q = (document.getElementById('teamSearchInput')?.value || '').toLowerCase().trim();
                document.querySelectorAll('#teamTable .team-row').forEach(function(row) {
                    var catMatch = (activeTeamCat === 'ALL' || row.getAttribute('data-cat') === activeTeamCat);
                    var txtMatch = (!q || (row.textContent || '').toLowerCase().indexOf(q) !== -1);
                    row.style.display = (catMatch && txtMatch) ? '' : 'none';
                });
            }
            </script>
        <?php endif; ?>
    </main>
</div>

<?php
$pickerDefaultAspect = '1:1';
require_once __DIR__ . '/../includes/media-picker.php';
require_once __DIR__ . '/../../includes/footer_admin.php';
?>
