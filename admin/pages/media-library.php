<?php
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../config/app.php';
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/helpers.php';
require_once __DIR__ . '/../../includes/media.php';
requirePermission('media');

$success = '';
$error   = '';

if (isset($_GET['delete'])) {
    if (!verifyCsrf($_GET['csrf_token'] ?? '')) {
        $error = 'Token inválido.';
    } else {
        deleteMedia((int)$_GET['delete']);
        redirect('media-library.php?deleted=1');
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_FILES['file'])) {
    if (!verifyCsrf($_POST['csrf_token'] ?? '')) {
        $error = 'Token inválido.';
    } else {
        $mime = $_FILES['file']['type'] ?? '';
        $ext  = strtolower(pathinfo($_FILES['file']['name'] ?? '', PATHINFO_EXTENSION));
        $type = $_POST['type'] ?? 'auto';
        if ($type === 'auto' || !in_array($type, ['image', 'video', 'document'], true)) {
            if (str_starts_with($mime, 'video/') || in_array($ext, ['mp4', 'webm', 'ogg'], true)) {
                $type = 'video';
            } elseif (str_starts_with($mime, 'image/') || in_array($ext, ['jpg', 'jpeg', 'png', 'webp', 'gif', 'bmp', 'avif'], true)) {
                $type = 'image';
            } else {
                $type = 'document';
            }
        }
        $upload = uploadFile($_FILES['file'], $type);
        if ($upload['success']) {
            $success = 'Arquivo enviado para a Biblioteca de Mídia com sucesso!';
        } else {
            $error = $upload['message'];
        }
    }
}

$filterType = $_GET['type'] ?? '';

// Remove registros órfãos (arquivo deletado manualmente)
$allRows = db()->query("SELECT * FROM media ORDER BY created_at DESC")->fetchAll();
$imagensDir = __DIR__ . '/../../imagens';
$uploadsDir = __DIR__ . '/../../public/assets/uploads';

$counts = ['all' => 0, 'image' => 0, 'video' => 0, 'document' => 0];
$mediaItems = [];

foreach ($allRows as $m) {
    $existsInImagens = file_exists($imagensDir . '/' . $m['path']);
    $existsInUploads = file_exists($uploadsDir . '/' . $m['path']);
    if (!$existsInImagens && !$existsInUploads) {
        db()->prepare('DELETE FROM media WHERE id = ?')->execute([$m['id']]);
        continue;
    }
    $counts['all']++;
    if (isset($counts[$m['type']])) {
        $counts[$m['type']]++;
    }
    if (!$filterType || $m['type'] === $filterType) {
        $mediaItems[] = $m;
    }
}

function formatBytesSize(int $bytes): string {
    if ($bytes <= 0) return '—';
    if ($bytes >= 1048576) return number_format($bytes / 1048576, 1, ',', '.') . ' MB';
    return max(1, round($bytes / 1024)) . ' KB';
}

$pageTitle = 'Biblioteca de Mídia';
$basePath = '../';
require_once __DIR__ . '/../../includes/header_admin.php';
?>
<div class="admin-wrapper">
    <?php $adminPath = '../'; require_once __DIR__ . '/../includes/sidebar.php'; ?>
    <main class="admin-main">
        <div class="admin-main__header">
            <div>
                <h1 class="admin-main__title"><?= icon('folder', 26) ?> Biblioteca de Mídia</h1>
                <p class="admin-main__subtitle">Acervo centralizado de fotos, vídeos de aulas e documentos PDF/Office disponíveis para reutilização em todo o sistema.</p>
            </div>
            <div style="display:flex;gap:10px;flex-wrap:wrap">
                <a href="gallery.php" class="btn btn--outline btn--sm"><?= icon('image', 16) ?> Galeria do Site</a>
                <button type="button" class="btn btn--primary" onclick="document.getElementById('file-input').click()">
                    <?= icon('upload-cloud', 18) ?> Enviar Novo Arquivo
                </button>
            </div>
        </div>

        <?php if ($success): ?><div class="alert alert--success animate"><?= icon('check-circle', 18) ?> <?= e($success) ?></div><?php endif; ?>
        <?php if (isset($_GET['deleted'])): ?><div class="alert alert--success animate"><?= icon('check-circle', 18) ?> Arquivo excluído com sucesso!</div><?php endif; ?>
        <?php if ($error): ?><div class="alert alert--error animate"><?= icon('alert-triangle', 18) ?> <?= e($error) ?></div><?php endif; ?>

        <!-- DROPZONE DE UPLOAD -->
        <div class="drop-zone" id="drop-zone">
            <div class="drop-zone__icon"><?= icon('upload-cloud', 32) ?></div>
            <h3 class="drop-zone__title">Arraste e solte arquivos aqui ou clique para enviar</h3>
            <p class="drop-zone__text">Suporta Imagens (JPG, PNG, WebP, AVIF), Vídeos de Aulas (MP4, WebM) e Documentos (PDF, Word, PowerPoint, ZIP)</p>
        </div>

        <form method="POST" enctype="multipart/form-data" id="upload-form" style="display:none">
            <input type="hidden" name="csrf_token" value="<?= csrfToken() ?>">
            <input type="file" name="file" id="file-input" accept="image/*,video/*,.pdf,.doc,.docx,.ppt,.pptx,.xls,.xlsx,.zip,.rar,.bmp,.avif">
            <input type="hidden" name="type" value="auto">
        </form>

        <!-- BARRA DE FILTROS E BUSCA -->
        <div class="media-toolbar">
            <div class="media-filter-pills">
                <a href="media-library.php" class="media-filter-pill <?= !$filterType ? 'active' : '' ?>">
                    Todas <span class="media-filter-pill__count"><?= $counts['all'] ?></span>
                </a>
                <a href="media-library.php?type=image" class="media-filter-pill <?= $filterType === 'image' ? 'active' : '' ?>">
                    <?= icon('image', 15) ?> Imagens <span class="media-filter-pill__count"><?= $counts['image'] ?></span>
                </a>
                <a href="media-library.php?type=video" class="media-filter-pill <?= $filterType === 'video' ? 'active' : '' ?>">
                    <?= icon('video', 15) ?> Vídeos <span class="media-filter-pill__count"><?= $counts['video'] ?></span>
                </a>
                <a href="media-library.php?type=document" class="media-filter-pill <?= $filterType === 'document' ? 'active' : '' ?>">
                    <?= icon('file-text', 15) ?> Documentos <span class="media-filter-pill__count"><?= $counts['document'] ?></span>
                </a>
            </div>
            <div style="flex:1;max-width:320px;min-width:200px;position:relative">
                <input type="search" id="mediaSearchInput" class="form__input" placeholder="Buscar arquivo pelo nome..." style="padding:9px 14px 9px 36px;font-size:.85rem" oninput="filterMediaCards(this.value)">
                <span style="position:absolute;left:12px;top:50%;transform:translateY(-50%);color:var(--admin-text-muted);pointer-events:none"><?= icon('search', 15) ?></span>
            </div>
        </div>

        <?php if ($mediaItems): ?>
        <div class="media-grid" id="mediaGrid">
            <?php foreach ($mediaItems as $m):
                $fileUrl = imagem($m['path']);
                $ext = strtoupper(pathinfo($m['path'], PATHINFO_EXTENSION) ?: $m['type']);
                $displayName = $m['original_name'] ?: $m['filename'];
            ?>
            <div class="media-item" data-name="<?= e(mb_strtolower($displayName . ' ' . $m['filename'])) ?>">
                <div class="media-item__thumb-wrap">
                    <?php if ($m['type'] === 'image'): ?>
                        <img class="media-item__thumb" src="<?= $fileUrl ?>" alt="<?= e($displayName) ?>" loading="lazy">
                    <?php elseif ($m['type'] === 'video'): ?>
                        <div class="media-item__thumb" style="display:flex;flex-direction:column;align-items:center;justify-content:center;gap:8px;background:linear-gradient(135deg,#0f172a,#1e293b);color:#fff">
                            <?= icon('play-circle', 40) ?>
                            <span style="font-size:.75rem;opacity:.8">Vídeo (<?= e($ext) ?>)</span>
                        </div>
                    <?php else: ?>
                        <div class="media-item__thumb" style="display:flex;flex-direction:column;align-items:center;justify-content:center;gap:8px;background:linear-gradient(135deg,#f8fafc,#e2e8f0);color:var(--admin-sidebar)">
                            <?= icon('file-text', 40) ?>
                            <span style="font-size:.75rem;font-weight:700;color:var(--admin-text-muted)">Documento <?= e($ext) ?></span>
                        </div>
                    <?php endif; ?>
                    <span class="media-item__badge"><?= e($ext) ?></span>
                </div>
                <div class="media-item__info">
                    <div>
                        <p class="media-item__name" title="<?= e($displayName) ?>"><?= e($displayName) ?></p>
                        <div class="media-item__meta" style="margin-top:4px">
                            <span><?= formatBytesSize((int)($m['size_bytes'] ?? 0)) ?></span>
                            <span><?= formatDate($m['created_at']) ?></span>
                        </div>
                    </div>
                    <div class="media-item__actions">
                        <button type="button" class="media-item__btn" onclick="copyMediaUrl('<?= e($fileUrl) ?>', this)" title="Copiar link do arquivo">
                            <?= icon('clipboard', 13) ?> <span>Copiar URL</span>
                        </button>
                        <a href="<?= e($fileUrl) ?>" target="_blank" rel="noopener" class="media-item__btn" style="flex:0 0 auto" title="Abrir em nova guia">
                            <?= icon('external-link', 13) ?>
                        </a>
                        <a href="media-library.php?delete=<?= $m['id'] ?>&csrf_token=<?= csrfToken() ?>" class="media-item__btn media-item__btn--danger" data-confirm="Excluir permanentemente este arquivo da biblioteca?" title="Excluir">
                            <?= icon('trash', 13) ?>
                        </a>
                    </div>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
        <?php else: ?>
        <div class="admin-card" style="text-align:center;padding:60px 24px;color:var(--admin-text-muted)">
            <div style="color:var(--gold);margin-bottom:12px"><?= icon('folder', 48) ?></div>
            <h3 style="color:var(--admin-text);margin:0 0 6px">Nenhuma mídia encontrada</h3>
            <p style="margin:0;font-size:.9rem">Arraste arquivos para a área pontilhada acima para enviar fotos, vídeos ou PDFs.</p>
        </div>
        <?php endif; ?>
    </main>
</div>

<script>
function filterMediaCards(query) {
    const q = (query || '').toLowerCase().trim();
    document.querySelectorAll('#mediaGrid .media-item').forEach(card => {
        const name = card.getAttribute('data-name') || '';
        card.style.display = (!q || name.indexOf(q) !== -1) ? '' : 'none';
    });
}

function copyMediaUrl(url, btn) {
    const span = btn.querySelector('span');
    const done = () => {
        if (span) {
            const orig = span.textContent;
            span.textContent = 'Copiado!';
            setTimeout(() => { span.textContent = orig; }, 1800);
        }
    };
    if (navigator.clipboard && navigator.clipboard.writeText) {
        navigator.clipboard.writeText(url).then(done);
    } else {
        const ta = document.createElement('textarea');
        ta.value = url;
        document.body.appendChild(ta);
        ta.select();
        try { document.execCommand('copy'); done(); } catch(e) {}
        document.body.removeChild(ta);
    }
}
</script>
<?php require_once __DIR__ . '/../../includes/footer_admin.php'; ?>
