<?php
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../config/app.php';
require_once __DIR__ . '/../../includes/helpers.php';

$slugParam = trim($_GET['slug'] ?? '');
$idParam   = (int)($_GET['id'] ?? 0);
$post      = null;

if ($slugParam !== '') {
    $stmt = db()->prepare('SELECT p.*, m.path FROM posts p LEFT JOIN media m ON m.id = p.thumbnail_id WHERE p.published = 1 AND p.slug = ? LIMIT 1');
    $stmt->execute([$slugParam]);
    $post = $stmt->fetch();

    if (!$post) {
        $targetClean = cleanSlug($slugParam);
        $allPosts = db()->query('SELECT p.*, m.path FROM posts p LEFT JOIN media m ON m.id = p.thumbnail_id WHERE p.published = 1 ORDER BY p.id DESC')->fetchAll();
        foreach ($allPosts as $candidate) {
            if (cleanSlug($candidate['slug'] ?? '') === $targetClean || cleanSlug($candidate['title'] ?? '') === $targetClean || (string)$candidate['id'] === $slugParam) {
                $post = $candidate;
                break;
            }
        }
    }
} elseif ($idParam > 0) {
    $stmt = db()->prepare('SELECT p.*, m.path FROM posts p LEFT JOIN media m ON m.id = p.thumbnail_id WHERE p.id = ? AND p.published = 1');
    $stmt->execute([$idParam]);
    $post = $stmt->fetch();
    if ($post) {
        header('Location: ' . noticiaUrl($post), true, 301);
        exit;
    }
}

if (!$post) {
    http_response_code(404);
    $pageTitle = 'Notícia não encontrada';
    require_once __DIR__ . '/../../includes/header.php';
    echo '<section class="section"><div class="container" style="text-align:center;padding:80px 0;color:var(--text-muted)"><div style="margin-bottom:16px;display:flex;justify-content:center">' . icon('mail-open', 48) . '</div><p style="font-size:1.1rem">Notícia não encontrada.</p></div></section>';
    require_once __DIR__ . '/../../includes/footer.php';
    exit;
}

$id = (int)$post['id'];

$pageTitle = $post['title'];
$pageDescription = !empty($post['summary']) ? $post['summary'] : mb_substr(strip_tags($post['content'] ?? ''), 0, 200);
// OG image: resolve the best image for this post
$imgPath = $post['path'] ?? '';
if (empty($imgPath)) {
    try {
        $stmt2 = db()->prepare('SELECT m.path FROM post_images pi JOIN media m ON m.id = pi.media_id WHERE pi.post_id = ? ORDER BY pi.is_primary DESC, pi.sort_order ASC LIMIT 1');
        $stmt2->execute([$id]);
        $img = $stmt2->fetch();
        $imgPath = $img['path'] ?? '';
    } catch (PDOException $e) {}
}
if (empty($imgPath)) {
    $legacy = 'noticia-' . $id . '.jpg';
    if (file_exists(__DIR__ . '/../../imagens/' . $legacy)) {
        $imgPath = $legacy;
    }
}
if (empty($imgPath) && !empty($post['slug'])) {
    $matches = glob(__DIR__ . '/../../imagens/noticia-' . $post['slug'] . '-*');
    if (!empty($matches)) {
        $imgPath = basename($matches[0]);
    }
}
$pageImage = $imgPath ? APP_URL . '/imagens/' . ltrim($imgPath, '/') : APP_URL . '/imagens/logo.png';

$stmt = db()->prepare('SELECT id, title, slug, summary FROM posts WHERE id != ? AND published = 1 ORDER BY published_at DESC LIMIT 3');
$stmt->execute([$id]);
$related = $stmt->fetchAll();

require_once __DIR__ . '/../../includes/header.php';
?>

<section class="page-header">
  <div class="container">
    <div class="page-header__breadcrumb">
      <a href="<?= APP_URL ?>">Início</a>
      <span>/</span>
      <a href="<?= APP_URL ?>/pages/noticias.php">Notícias</a>
      <span>/</span>
      <span><?= e(mb_substr($post['title'], 0, 40)) ?>…</span>
    </div>
    <h1 class="page-header__title"><?= e($post['title']) ?></h1>
  </div>
</section>

<section class="section">
  <div class="container section-inner">
    <div class="animate" style="max-width:720px;margin:0 auto">
      <?php
      $stmt = db()->prepare('SELECT m.path, pi.is_primary FROM post_images pi JOIN media m ON m.id = pi.media_id WHERE pi.post_id = ? ORDER BY pi.is_primary DESC, pi.sort_order ASC');
      $stmt->execute([$id]);
      $allImages = $stmt->fetchAll();

      if (!empty($allImages)): ?>
      <div class="news-gallery" style="margin-bottom:24px">
        <div style="border-radius:12px;overflow:hidden;box-shadow:var(--shadow-lg)">
          <?php if (imagemExiste($allImages[0]['path'])): ?>
          <img src="<?= imagem($allImages[0]['path']) ?>" alt="<?= e($post['title']) ?>" class="news-gallery__main" style="width:100%;height:auto;display:block;cursor:pointer" onclick="openGallery(0)">
          <?php endif; ?>
        </div>
        <?php if (count($allImages) > 1): ?>
        <div style="display:grid;grid-template-columns:repeat(<?= min(count($allImages) - 1, 4) ?>,1fr);gap:8px;margin-top:8px">
          <?php for ($i = 1; $i < count($allImages); $i++): ?>
          <?php if (imagemExiste($allImages[$i]['path'])): ?>
          <div style="border-radius:8px;overflow:hidden;cursor:pointer;box-shadow:var(--shadow-sm);aspect-ratio:16/9" onclick="openGallery(<?= $i ?>)">
            <img src="<?= imagem($allImages[$i]['path']) ?>" alt="<?= e($post['title']) ?>" style="width:100%;height:100%;object-fit:cover;display:block">
          </div>
          <?php endif; ?>
          <?php endfor; ?>
        </div>
        <?php endif; ?>
      </div>
      <?php elseif (!empty($post['path']) && imagemExiste($post['path'])): ?>
      <div style="margin-bottom:24px;border-radius:12px;overflow:hidden;box-shadow:var(--shadow-lg)">
        <img src="<?= imagem($post['path']) ?>" alt="<?= e($post['title']) ?>" style="width:100%;height:auto;display:block">
      </div>
      <?php endif; ?>

      <p style="color:var(--text-muted);font-size:.85rem;margin-bottom:24px;text-align:center">
        <?= icon('calendar', 14) ?> <?= formatDate($post['published_at'] ?? $post['created_at']) ?>
      </p>

      <div style="line-height:1.8;font-size:1rem;color:var(--text);text-align:justify">
        <?= nl2br(e($post['content'])) ?>
      </div>

      <!-- POST ACTIONS BAR -->
      <?php $shareUrl = noticiaUrl($post); ?>
      <div class="puxirum-post-actions" style="display:flex !important;flex-direction:row;align-items:center;gap:12px;margin-top:36px;padding:18px 24px;background:#ffffff;border-radius:16px;box-shadow:0 4px 20px rgba(0,0,0,0.07);border:1px solid rgba(0,0,0,0.08);flex-wrap:wrap;visibility:visible !important;opacity:1 !important">
        <span class="puxirum-post-actions__label" style="font-family:var(--font-title);font-weight:700;color:var(--brown-dark, #164f27);font-size:0.95rem;margin-right:4px;display:inline-flex;align-items:center;gap:6px">
          <?= icon('share-2', 18) ?> Compartilhar:
        </span>
        <button type="button" onclick="openPuxirumNetwork('vz')" class="puxirum-action-circle" style="display:inline-flex !important;align-items:center;justify-content:center;width:44px;height:44px;min-width:44px;padding:0;border-radius:50%;background:#25D366;color:#fff;border:none;cursor:pointer;box-shadow:0 4px 10px rgba(37,211,102,0.3);transition:transform 0.2s" title="WhatsApp" aria-label="WhatsApp"><?= icon('whatsapp', 20) ?></button>
        <button type="button" onclick="openPuxirumNetwork('fb')" class="puxirum-action-circle" style="display:inline-flex !important;align-items:center;justify-content:center;width:44px;height:44px;min-width:44px;padding:0;border-radius:50%;background:#1877F2;color:#fff;border:none;cursor:pointer;box-shadow:0 4px 10px rgba(24,119,242,0.3);transition:transform 0.2s" title="Facebook" aria-label="Facebook"><?= icon('facebook', 20) ?></button>
        <button type="button" onclick="openPuxirumNetwork('tw')" class="puxirum-action-circle" style="display:inline-flex !important;align-items:center;justify-content:center;width:44px;height:44px;min-width:44px;padding:0;border-radius:50%;background:#000000;color:#fff;border:none;cursor:pointer;box-shadow:0 4px 10px rgba(0,0,0,0.25);transition:transform 0.2s" title="X (Twitter)" aria-label="X (Twitter)"><?= icon('x-twitter', 18) ?></button>
        <button type="button" onclick="openPuxirumNetwork('ig')" class="puxirum-action-circle" style="display:inline-flex !important;align-items:center;justify-content:center;width:44px;height:44px;min-width:44px;padding:0;border-radius:50%;background:radial-gradient(circle at 30% 107%, #fdf497 0%, #fdf497 5%, #fd5949 45%, #d6249f 60%, #285AEB 90%);color:#fff;border:none;cursor:pointer;box-shadow:0 4px 10px rgba(214,36,159,0.3);transition:transform 0.2s" title="Instagram" aria-label="Instagram"><?= icon('instagram', 20) ?></button>
        <button type="button" onclick="openPuxirumNetwork('tg')" class="puxirum-action-circle" style="display:inline-flex !important;align-items:center;justify-content:center;width:44px;height:44px;min-width:44px;padding:0;border-radius:50%;background:#229ED9;color:#fff;border:none;cursor:pointer;box-shadow:0 4px 10px rgba(34,158,217,0.3);transition:transform 0.2s" title="Telegram" aria-label="Telegram"><?= icon('telegram', 20) ?></button>
        <button type="button" onclick="openPuxirumNetwork('in')" class="puxirum-action-circle" style="display:inline-flex !important;align-items:center;justify-content:center;width:44px;height:44px;min-width:44px;padding:0;border-radius:50%;background:#0A66C2;color:#fff;border:none;cursor:pointer;box-shadow:0 4px 10px rgba(10,102,194,0.3);transition:transform 0.2s" title="LinkedIn" aria-label="LinkedIn"><?= icon('linkedin', 18) ?></button>
        <button type="button" onclick="copyShareUrl('<?= e($shareUrl) ?>')" class="puxirum-action-circle" style="display:inline-flex !important;align-items:center;justify-content:center;width:44px;height:44px;min-width:44px;padding:0;border-radius:50%;background:var(--gold, #938925);color:#fff;border:none;cursor:pointer;box-shadow:0 4px 10px rgba(147,137,37,0.3);transition:transform 0.2s" title="Copiar Link" aria-label="Copiar Link"><?= icon('clipboard', 18) ?></button>
      </div>
      <div id="puxirum-copy-notice" role="status" aria-live="polite" style="display:none;position:fixed;bottom:24px;right:24px;z-index:99999;align-items:center;gap:10px;padding:14px 22px;border-radius:12px;background:#0c331e;color:#fff;font-size:0.9rem;font-weight:600;box-shadow:0 12px 32px rgba(0,0,0,0.28)">
        <?= icon('check-circle', 18) ?> <span id="puxirum-copy-notice-msg">Link copiado com sucesso!</span>
      </div>
      <!-- /POST ACTIONS BAR -->
    </div>

    <?php if ($related): ?>
    <hr style="margin:48px 0;border:none;border-top:2px solid var(--warm-gray)">
    <div class="animate">
      <p class="section__tag">Relacionadas</p>
      <h3 style="font-family:var(--font-title);font-weight:600;font-size:1.2rem;color:var(--forest-deep);margin-bottom:20px">Outras Notícias</h3>
    </div>
    <div class="cards-grid">
      <?php foreach ($related as $i => $r): ?>
      <div class="card animate animate--visible-delay-<?= min($i + 1, 5) ?>">
        <div class="card__body" style="flex-grow:1">
          <h3 class="card__title" style="display:-webkit-box;-webkit-line-clamp:2;-webkit-box-orient:vertical;overflow:hidden"><?= e($r['title']) ?></h3>
          <p class="card__text" style="display:-webkit-box;-webkit-line-clamp:3;-webkit-box-orient:vertical;overflow:hidden"><?= e($r['summary']) ?></p>
        </div>
        <div class="card__footer">
          <a href="<?= noticiaUrl($r) ?>" class="btn btn--ghost btn--sm">Ler Mais →</a>
        </div>
      </div>
      <?php endforeach; ?>
    </div>
    <?php endif; ?>
  </div>
</section>

<div class="lightbox" id="news-lightbox" style="display:none;position:fixed;inset:0;background:rgba(0,0,0,.9);z-index:9999;align-items:center;justify-content:center;backdrop-filter:blur(8px)">
  <button style="position:absolute;top:20px;right:30px;background:none;border:none;color:#fff;font-size:2rem;cursor:pointer;z-index:10" onclick="closeGallery()">&times;</button>
  <button style="position:absolute;left:20px;top:50%;transform:translateY(-50%);background:rgba(255,255,255,.15);border:none;color:#fff;font-size:1.5rem;cursor:pointer;width:48px;height:48px;border-radius:50%;display:flex;align-items:center;justify-content:center" onclick="galleryNav(-1)">‹</button>
  <button style="position:absolute;right:20px;top:50%;transform:translateY(-50%);background:rgba(255,255,255,.15);border:none;color:#fff;font-size:1.5rem;cursor:pointer;width:48px;height:48px;border-radius:50%;display:flex;align-items:center;justify-content:center" onclick="galleryNav(1)">›</button>
  <img id="gallery-img" style="max-width:90%;max-height:85vh;border-radius:8px;object-fit:contain">
</div>

<script>
const PUXIRUM_POST_TITLE = <?= json_encode($post['title'], JSON_UNESCAPED_UNICODE) ?>;
const PUXIRUM_POST_URL   = <?= json_encode($shareUrl, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?>;

function openPuxirumNetwork(net) {
    const t = encodeURIComponent('Confira esta notícia no Portal Puxirum: ' + PUXIRUM_POST_TITLE);
    const u = encodeURIComponent(PUXIRUM_POST_URL);
    if (net === 'vz') {
        window.open('https://api.whatsapp.com/send?text=' + encodeURIComponent('Confira esta notícia no Portal Puxirum: ' + PUXIRUM_POST_TITLE + '\n\n' + PUXIRUM_POST_URL), '_blank', 'noopener');
    } else if (net === 'fb') {
        window.open('https://www.facebook.com/sharer/sharer.php?u=' + u, '_blank', 'noopener');
    } else if (net === 'tw') {
        window.open('https://twitter.com/intent/tweet?text=' + encodeURIComponent(PUXIRUM_POST_TITLE) + '&url=' + u, '_blank', 'noopener');
    } else if (net === 'tg') {
        window.open('https://t.me/share/url?url=' + u + '&text=' + t, '_blank', 'noopener');
    } else if (net === 'in') {
        window.open('https://www.linkedin.com/sharing/share-offsite/?url=' + u, '_blank', 'noopener');
    } else if (net === 'ig') {
        if (navigator.share && /Android|iPhone|iPad|iPod/i.test(navigator.userAgent)) {
            navigator.share({ title: PUXIRUM_POST_TITLE, text: 'Confira esta notícia no Portal Puxirum: ' + PUXIRUM_POST_TITLE, url: PUXIRUM_POST_URL }).catch(() => {});
            return;
        }
        copyShareUrl(PUXIRUM_POST_URL, 'Link copiado! Cole nos Stories ou Direct do Instagram.');
        setTimeout(() => { window.open('https://www.instagram.com/', '_blank', 'noopener'); }, 700);
    }
}
function copyShareUrl(url, customMsg) {
    if (navigator.clipboard && navigator.clipboard.writeText) {
        navigator.clipboard.writeText(url).then(() => showShareToast(customMsg)).catch(() => fallbackCopy(url, customMsg));
    } else {
        fallbackCopy(url, customMsg);
    }
}
function fallbackCopy(url, customMsg) {
    const ta = document.createElement('textarea');
    ta.value = url;
    document.body.appendChild(ta);
    ta.select();
    try { document.execCommand('copy'); showShareToast(customMsg); } catch(e){}
    document.body.removeChild(ta);
}
function showShareToast(customMsg) {
    const toast = document.getElementById('puxirum-copy-notice');
    const toastMsg = document.getElementById('puxirum-copy-notice-msg');
    if (toastMsg) {
        toastMsg.textContent = customMsg || 'Link copiado com sucesso!';
    }
    if (toast) {
        toast.style.display = 'inline-flex';
        clearTimeout(window._shareToastTimer);
        window._shareToastTimer = setTimeout(() => {
            toast.style.display = 'none';
        }, 2800);
    }
}
const galleryImages = [<?php foreach ($allImages as $i => $img): ?><?= $i > 0 ? ',' : '' ?>"<?= APP_URL ?>/imagens/<?= e($img['path']) ?>"<?php endforeach; ?>];
let galleryIndex = 0;

function openGallery(idx) {
    galleryIndex = idx;
    const lightbox = document.getElementById('news-lightbox');
    const img = document.getElementById('gallery-img');
    if (galleryImages.length > 0) {
        img.src = galleryImages[galleryIndex];
        lightbox.style.display = 'flex';
        document.body.style.overflow = 'hidden';
    }
}

function closeGallery() {
    document.getElementById('news-lightbox').style.display = 'none';
    document.body.style.overflow = '';
}

function galleryNav(dir) {
    galleryIndex = (galleryIndex + dir + galleryImages.length) % galleryImages.length;
    document.getElementById('gallery-img').src = galleryImages[galleryIndex];
}

document.addEventListener('keydown', function(e) {
    if (e.key === 'Escape') closeGallery();
    if (e.key === 'ArrowLeft') galleryNav(-1);
    if (e.key === 'ArrowRight') galleryNav(1);
});
</script>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>
