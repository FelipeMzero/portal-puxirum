<?php
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../config/app.php';
require_once __DIR__ . '/../../includes/helpers.php';

$pageTitle = 'Depoimentos';

$stmt = db()->query('SELECT t.*, m.path as photo_path FROM testimonials t LEFT JOIN media m ON m.id = t.photo_id WHERE t.published = 1 ORDER BY t.sort_order ASC');
$testimonials = $stmt->fetchAll();

require_once __DIR__ . '/../../includes/header.php';
?>

<section class="page-header">
  <div class="container">
    <div class="page-header__breadcrumb">
      <a href="<?= APP_URL ?>">Início</a>
      <span>/</span>
      <span>Depoimentos</span>
    </div>
    <h1 class="page-header__title">Depoimentos</h1>
  </div>
</section>

<section class="section">
  <div class="container">
    <?php if ($testimonials): ?>
    <?php if (count($testimonials) > 1): ?>
    <div class="swiper testimonials-swiper">
      <div class="swiper-wrapper">
        <?php foreach ($testimonials as $t): ?>
        <div class="swiper-slide">
          <div class="testimonial-card animate">
            <div class="testimonial-card__photo">
              <?php if (!empty($t['photo_path']) && imagemExiste($t['photo_path'])): ?>
                <img src="<?= imagem($t['photo_path']) ?>" alt="<?= e($t['name']) ?>" style="width:100%; height:100%; object-fit:cover; border-radius:50%">
              <?php else: ?>
                <?= icon('user', 24) ?>
              <?php endif; ?>
            </div>
            <p class="testimonial-card__text"><?= e($t['content']) ?></p>
            <div class="testimonial-card__author">
              <div>
                <div class="testimonial-card__name"><?= e($t['name']) ?></div>
                <div class="testimonial-card__role"><?= e($t['role'] ?? '') ?></div>
              </div>
            </div>
          </div>
        </div>
        <?php endforeach; ?>
      </div>
      <div class="swiper-pagination" style="position:relative;margin-top:24px"></div>
    </div>
    <?php else: ?>
    <div class="cards-grid" style="grid-template-columns:repeat(auto-fill,minmax(340px,1fr));align-items:stretch">
      <?php foreach ($testimonials as $i => $t): ?>
      <div class="card animate animate--visible-delay-<?= min($i + 1, 5) ?>">
        <div class="card__body" style="padding:32px;display:flex;flex-direction:column">
          <div style="width:56px;height:56px;border-radius:50%;background:var(--warm-gray);margin-bottom:16px;display:flex;align-items:center;justify-content:center;color:var(--text-muted);overflow:hidden;flex-shrink:0">
            <?php if (!empty($t['photo_path']) && imagemExiste($t['photo_path'])): ?>
              <img src="<?= imagem($t['photo_path']) ?>" alt="<?= e($t['name']) ?>" style="width:100%; height:100%; object-fit:cover">
            <?php else: ?>
              <?= icon('user', 24) ?>
            <?php endif; ?>
          </div>
          <div style="position:relative;flex:1">
            <span style="position:absolute;top:-8px;left:-4px;font-size:3rem;font-family:var(--font-title);font-weight:800;color:var(--gold);opacity:.2;line-height:1">"</span>
            <p style="font-style:italic;line-height:1.8;color:var(--text);position:relative;z-index:1"><?= e($t['content']) ?></p>
          </div>
          <div style="margin-top:20px;padding-top:16px;border-top:1px solid var(--warm-gray);flex-shrink:0">
            <p style="font-family:var(--font-title);font-weight:600;font-size:.9rem;color:var(--forest-deep)"><?= e($t['name']) ?></p>
            <?php if ($t['role']): ?>
            <p style="font-size:.82rem;color:var(--text-muted)"><?= e($t['role']) ?></p>
            <?php endif; ?>
          </div>
        </div>
      </div>
      <?php endforeach; ?>
    </div>
    <?php endif; ?>
    <?php else: ?>
    <div style="text-align:center;padding:80px 0;color:var(--text-muted)">
      <div style="margin-bottom:16px;display:flex;justify-content:center"><?= icon('message-circle', 48) ?></div>
      <p style="font-size:1.1rem">Nenhum depoimento publicado ainda.</p>
    </div>
    <?php endif; ?>
  </div>
</section>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>
