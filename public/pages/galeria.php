<?php
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../config/app.php';
require_once __DIR__ . '/../../includes/helpers.php';

$pageTitle = 'Galeria';

// Gallery photos (standalone)
$stmt = db()->query('SELECT m.path, g.caption, g.sort_order, "galeria" as source FROM gallery g JOIN media m ON m.id = g.media_id');
$gallery = $stmt->fetchAll();

// News photos (from post_images)
try {
    $stmt = db()->query("SELECT m.path, p.title as caption, pi.sort_order, 'noticia' as source FROM post_images pi JOIN media m ON m.id = pi.media_id JOIN posts p ON p.id = pi.post_id WHERE p.published = 1 ORDER BY pi.sort_order ASC");
    $newsPhotos = $stmt->fetchAll();
} catch (PDOException $e) {
    $newsPhotos = [];
}

// Merge and sort
$photos = array_merge($gallery, $newsPhotos);
usort($photos, function($a, $b) {
    return ($a['sort_order'] ?? 0) <=> ($b['sort_order'] ?? 0);
});

require_once __DIR__ . '/../../includes/header.php';
?>

<section class="page-header">
  <div class="container">
    <div class="page-header__breadcrumb">
      <a href="<?= APP_URL ?>">Início</a>
      <span>/</span>
      <span>Galeria</span>
    </div>
    <h1 class="page-header__title">Galeria de Fotos</h1>
  </div>
</section>

<section class="section">
  <div class="container">
    <?php if ($photos): ?>
    <div class="gallery-grid">
      <?php foreach ($photos as $i => $p): ?>
      <?php if (!empty($p['path']) && imagemExiste($p['path'])): ?>
      <div class="gallery-item animate animate--visible-delay-<?= min($i % 5 + 1, 5) ?>" data-lightbox="<?= imagem($p['path']) ?>">
        <img src="<?= imagem($p['path']) ?>" alt="<?= e($p['caption'] ?? 'Portal Puxirum') ?>">
        <?php if (!empty($p['caption'])): ?>
        <div style="position:absolute;bottom:0;left:0;right:0;background:linear-gradient(transparent,rgba(0,0,0,.7));padding:16px 12px 10px;color:#fff;font-size:.8rem;line-height:1.3;text-shadow:0 1px 2px rgba(0,0,0,.3)"><?= e($p['caption']) ?></div>
        <?php endif; ?>
      </div>
      <?php endif; ?>
      <?php endforeach; ?>
    </div>
    <?php else: ?>
    <div style="text-align:center;padding:80px 0;color:var(--text-muted)">
      <div style="margin-bottom:16px;display:flex;justify-content:center"><?= icon('image', 48) ?></div>
      <p style="font-size:1.1rem">Nenhuma foto na galeria ainda.</p>
    </div>
    <?php endif; ?>
  </div>
</section>

<div class="lightbox" id="lightbox">
  <button class="lightbox__close" aria-label="Fechar">&times;</button>
  <img class="lightbox__img" src="" alt="">
</div>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>
