<?php
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../config/app.php';
require_once __DIR__ . '/../../includes/helpers.php';

$pageTitle = 'Notícias';

$page   = max(1, (int)($_GET['page'] ?? 1));
$search = trim($_GET['search'] ?? '');
$perPage = 9;
$offset   = ($page - 1) * $perPage;

$where  = 'WHERE published = 1';
$params = [];
if ($search) {
    $where .= ' AND (title LIKE ? OR summary LIKE ?)';
    $params[] = "%$search%";
    $params[] = "%$search%";
}

$count = db()->prepare("SELECT COUNT(*) FROM posts $where");
$count->execute($params);
$total    = (int)$count->fetchColumn();
$lastPage = max(1, (int)ceil($total / $perPage));

$params[] = $perPage;
$params[] = $offset;
$stmt = db()->prepare("SELECT p.id, p.title, p.slug, p.summary, p.published_at, m.path 
                       FROM posts p 
                       LEFT JOIN media m ON m.id = p.thumbnail_id 
                       $where 
                       ORDER BY p.published_at DESC LIMIT ? OFFSET ?");
$stmt->execute($params);
$posts = $stmt->fetchAll();

require_once __DIR__ . '/../../includes/header.php';
?>

<section class="page-header">
  <div class="container">
    <div class="page-header__breadcrumb">
      <a href="<?= APP_URL ?>">Início</a>
      <span>/</span>
      <span>Notícias</span>
    </div>
    <h1 class="page-header__title">Notícias</h1>
  </div>
</section>

<section class="section">
  <div class="container">
    <form method="GET" class="filters animate">
      <input type="text" name="search" class="filters__input" placeholder="Buscar notícias…" value="<?= e($search) ?>">
      <button type="submit" class="btn btn--primary btn--sm">Buscar</button>
      <?php if ($search): ?>
      <a href="noticias.php" class="btn btn--ghost btn--sm">Limpar</a>
      <?php endif; ?>
    </form>

    <?php if ($posts): ?>
    <div class="cards-grid">
      <?php foreach ($posts as $i => $p): ?>
      <div class="card animate animate--visible-delay-<?= min($i % 3 + 1, 5) ?>">
        <div class="card__image-wrap">
          <?php if (!empty($p['path']) && imagemExiste($p['path'])): ?>
          <img src="<?= imagem($p['path']) ?>" alt="<?= e($p['title']) ?>" class="card__image">
          <?php else: ?>
          <div class="card__image" style="background:linear-gradient(135deg, var(--brown-dark), var(--brown-mid));display:flex;align-items:center;justify-content:center;color:rgba(255,255,255,.2)"><?= icon('newspaper', 40) ?></div>
          <?php endif; ?>
        </div>
        <div class="card__body" style="flex-grow:1">
          <h3 class="card__title" style="display:-webkit-box;-webkit-line-clamp:2;-webkit-box-orient:vertical;overflow:hidden"><?= e($p['title']) ?></h3>
          <p class="card__text" style="display:-webkit-box;-webkit-line-clamp:3;-webkit-box-orient:vertical;overflow:hidden"><?= e($p['summary']) ?></p>
          <span class="card__meta"><?= icon('calendar', 14) ?> <?= formatDate($p['published_at'] ?? $p['created_at']) ?></span>
        </div>
        <div class="card__footer">
          <a href="<?= noticiaUrl($p) ?>" class="btn btn--ghost btn--sm">Ler Mais →</a>
        </div>
      </div>
      <?php endforeach; ?>
    </div>

    <?php if ($lastPage > 1): ?>
    <div class="pagination">
      <?php for ($i = 1; $i <= $lastPage; $i++): ?>
      <a href="?page=<?= $i ?>&search=<?= urlencode($search) ?>" class="pagination__link <?= $i === $page ? 'pagination__link--active' : '' ?>"><?= $i ?></a>
      <?php endfor; ?>
    </div>
    <?php endif; ?>

    <?php else: ?>
    <div style="text-align:center;padding:80px 0;color:var(--text-muted)">
      <div style="margin-bottom:16px;display:flex;justify-content:center"><?= icon('mail-open', 48) ?></div>
      <p style="font-size:1.1rem">Nenhuma notícia encontrada.</p>
    </div>
    <?php endif; ?>
  </div>
</section>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>
