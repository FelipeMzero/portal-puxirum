<?php
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../config/app.php';
require_once __DIR__ . '/../../includes/helpers.php';
require_once __DIR__ . '/../../includes/auth.php';

$slugParam = trim($_GET['slug'] ?? '');
$idParam   = (int)($_GET['id'] ?? 0);
$course    = null;

if ($slugParam !== '') {
    $stmt = db()->prepare('SELECT c.*, m.path as thumb_path, (SELECT COUNT(*) FROM enrollments WHERE course_id = c.id) as enrolled_count FROM courses c LEFT JOIN media m ON m.id = c.thumbnail_id WHERE c.slug = ? LIMIT 1');
    $stmt->execute([$slugParam]);
    $course = $stmt->fetch();

    if (!$course) {
        $targetClean = cleanSlug($slugParam);
        $allCourses = db()->query('SELECT c.*, m.path as thumb_path, (SELECT COUNT(*) FROM enrollments WHERE course_id = c.id) as enrolled_count FROM courses c LEFT JOIN media m ON m.id = c.thumbnail_id ORDER BY c.id DESC')->fetchAll();
        foreach ($allCourses as $candidate) {
            if (cleanSlug($candidate['slug'] ?? '') === $targetClean || cleanSlug($candidate['title'] ?? '') === $targetClean || (string)$candidate['id'] === $slugParam) {
                $course = $candidate;
                break;
            }
        }
    }
} elseif ($idParam > 0) {
    $stmt = db()->prepare('SELECT c.*, m.path as thumb_path, (SELECT COUNT(*) FROM enrollments WHERE course_id = c.id) as enrolled_count FROM courses c LEFT JOIN media m ON m.id = c.thumbnail_id WHERE c.id = ?');
    $stmt->execute([$idParam]);
    $course = $stmt->fetch();
    if ($course && $_SERVER['REQUEST_METHOD'] === 'GET') {
        header('Location: ' . cursoUrl($course), true, 301);
        exit;
    }
}

if (!$course) {
    http_response_code(404);
    $pageTitle = 'Curso não encontrado';
    $pageDescription = 'Curso não encontrado.';
    $pageImage = APP_URL . '/imagens/logo.png';
    require_once __DIR__ . '/../../includes/header.php';
    echo '<section class="section"><div class="container" style="text-align:center;padding:80px 0;color:var(--text-muted)"><div style="margin-bottom:16px;display:flex;justify-content:center">' . icon('search', 48) . '</div><p style="font-size:1.1rem">Curso não encontrado.</p></div></section>';
    require_once __DIR__ . '/../../includes/footer.php';
    exit;
}

$id = (int)$course['id'];

$pageTitle = $course['title'];
$pageDescription = !empty($course['description']) ? mb_substr(strip_tags($course['description']), 0, 200) : 'Curso ' . $course['title'] . ' — Puxirum TI';
$pageImage = !empty($course['thumb_path']) ? APP_URL . '/imagens/' . ltrim($course['thumb_path'], '/') : APP_URL . '/imagens/logo.png';

$stmt = db()->prepare('SELECT id, title, type FROM materials WHERE course_id = ?');
$stmt->execute([$id]);
$materials = $stmt->fetchAll();

$enrollError = '';
$enrollSuccess = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrfValid($_POST['csrf_token'] ?? null)) {
        $enrollError = 'Token inválido.';
    } else {
        $name  = trim($_POST['name'] ?? '');
        $email = trim($_POST['email'] ?? '');
        $phone = trim($_POST['phone'] ?? '');
        $cpf   = trim($_POST['cpf'] ?? '');

        if (!$name || !$email) {
            $enrollError = 'Preencha nome e e-mail.';
        } elseif (!empty($course['opens_at']) && strtotime($course['opens_at']) > time()) {
            $enrollError = 'As inscrições para este curso ainda não começaram.';
        } elseif (($course['type'] ?? 'online') === 'presencial' && !$cpf) {
            $enrollError = 'O CPF é obrigatório para cursos presenciais.';
        } elseif (($course['type'] ?? 'online') === 'presencial' && $course['enrolled_count'] >= $course['max_students']) {
            $enrollError = 'Este curso presencial já não possui vagas disponíveis.';
        } else {
            $stmt = db()->prepare('SELECT id FROM enrollments WHERE course_id = ? AND email = ?');
            $stmt->execute([$id, $email]);
            if ($stmt->fetch()) {
                $enrollError = 'Este e-mail já está inscrito neste curso.';
            } else {
                $stmt = db()->prepare('INSERT INTO enrollments (course_id, name, email, phone, cpf) VALUES (?, ?, ?, ?, ?)');
                $stmt->execute([$id, $name, $email, $phone, $cpf]);
                $enrollSuccess = 'Inscrição realizada com sucesso! Entraremos em contato em breve.';
                $course['enrolled_count']++; // Update count locally
            }
        }
    }
}

require_once __DIR__ . '/../../includes/header.php';
?>

<section class="page-header">
  <div class="container">
    <div class="page-header__breadcrumb">
      <a href="<?= APP_URL ?>">Início</a>
      <span>/</span>
      <a href="<?= APP_URL ?>/pages/cursos.php">Cursos</a>
      <span>/</span>
      <span><?= e($course['title']) ?></span>
    </div>
    <h1 class="page-header__title"><?= e($course['title']) ?></h1>
  </div>
</section>

<section class="section">
  <div class="container section-inner">
    <div class="course-meta animate">
      <span class="course-meta__item" style="display:flex;align-items:center;gap:4px"><?= icon('clock', 16) ?> <?= (int)$course['duration_h'] ?> horas</span>
      <span class="course-meta__item" style="display:flex;align-items:center;gap:4px"><?= icon('bar-chart', 16) ?> <?= e($course['level']) ?></span>
      <span class="course-meta__item" style="display:flex;align-items:center;gap:4px"><?= icon('monitor', 16) ?> <?= ucfirst($course['type'] ?? 'online') ?></span>
      <?php if (($course['type'] ?? 'online') === 'presencial'): ?>
      <span class="course-meta__item" style="display:flex;align-items:center;gap:4px"><?= icon('users', 16) ?> <?= (int)$course['max_students'] ?> vagas (<?= max(0, $course['max_students'] - $course['enrolled_count']) ?> restantes)</span>
      <?php endif; ?>
      <?= statusLabel($course['status']) ?>
    </div>
    <div class="animate" style="max-width:700px">
    <?php 
    $thumb = $course['thumb_path'];
    if (empty($thumb)) {
        $legacy = 'curso-' . $course['slug'] . '.jpg';
        if (imagemExiste($legacy)) $thumb = $legacy;
    }
    ?>
    <?php if (!empty($thumb) && imagemExiste($thumb)): ?>
        <div style="margin-bottom:32px; border-radius:var(--radius); overflow:hidden; box-shadow:var(--shadow)">
          <img src="<?= imagem($thumb) ?>" alt="<?= e($course['title']) ?>" style="width:100%; height:auto; display:block">
        </div>
    <?php endif; ?>
      <p style="font-size:1.05rem;line-height:1.9;color:var(--text)"><?= nl2br(e($course['description'] ?? '')) ?></p>
      
      <?php
      $isEnrolled = false;
      if ($auth->isUserLoggedIn()) {
          $enrolledStmt = db()->prepare("SELECT 1 FROM enrollments WHERE user_id = ? AND course_id = ?");
          $enrolledStmt->execute([$_SESSION['user_id'], $course['id']]);
          $isEnrolled = (bool)$enrolledStmt->fetch();
      }
      ?>
      <?php if (!$isEnrolled && $course['status'] === 'inscricoes_abertas' && (empty($course['opens_at']) || strtotime($course['opens_at']) <= time()) && !(($course['type'] ?? 'online') === 'presencial' && $course['enrolled_count'] >= $course['max_students'])): ?>
        <div style="margin-top:24px">
          <a href="#form-inscricao" class="btn btn--primary" style="display:inline-flex; align-items:center; gap:8px; font-size:1.1rem; padding:12px 32px"><?= icon('edit', 18) ?> Quero me inscrever!</a>
        </div>
      <?php endif; ?>
      <?php if ($isEnrolled): ?>
        <div class="animate" style="margin-top:24px; padding:20px; background:var(--warm-gray); border-left:4px solid var(--gold); border-radius:var(--radius-sm)">
          <h4 style="font-family:var(--font-title); font-weight:600; font-size:1.05rem; color:var(--forest-deep); margin-bottom:8px">Você está matriculado neste curso!</h4>
          <p style="font-size:.9rem; color:var(--text-muted); margin-bottom:16px">Acesse as aulas e participe dos tópicos de dúvidas no fórum oficial do curso.</p>
          <div style="display:flex; gap:12px; flex-wrap:wrap">
            <a href="<?= APP_URL ?>/pages/aluno/player.php?course_id=<?= $course['id'] ?>" class="btn btn--gold" style="display:inline-flex; align-items:center; gap:6px"><?= icon('play', 14) ?> Assistir Aulas</a>
            <a href="<?= APP_URL ?>/pages/forum/index.php?course_id=<?= $course['id'] ?>" class="btn btn--outline" style="border-color:var(--gold); color:var(--gold); display:inline-flex; align-items:center; gap:6px; margin-top:0"><?= icon('message-circle', 14) ?> Fórum do Curso</a>
          </div>
        </div>
      <?php endif; ?>

      <!-- POST ACTIONS BAR -->
      <?php $shareUrl = cursoUrl($course); ?>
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

    <?php if ($materials): ?>
    <div style="margin-top:40px" class="animate">
      <p class="section__tag">Materiais</p>
      <h3 style="font-family:var(--font-title);font-weight:600;font-size:1.1rem;color:var(--forest-deep);margin-bottom:16px">Materiais do Curso</h3>
      <div style="display:flex;flex-direction:column;gap:8px">
        <?php foreach ($materials as $m): ?>
        <a href="<?= APP_URL ?>/pages/materiais.php" style="display:flex;align-items:center;gap:12px;padding:14px 18px;background:var(--warm-gray);border-radius:var(--radius-sm);transition:var(--transition);font-weight:500">
          <span style="display:flex;align-items:center;justify-content:center"><?= icon('file-text', 20) ?></span>
          <span><?= e($m['title']) ?></span>
          <span style="margin-left:auto;font-size:.8rem;color:var(--text-muted)"><?= e($m['type']) ?></span>
        </a>
        <?php endforeach; ?>
      </div>
    </div>
    <?php endif; ?>

    <!-- Course Ratings -->
    <div class="animate" style="margin-top:40px">
      <p class="section__tag">Avaliações</p>
      <h3 style="font-family:var(--font-title);font-weight:600;font-size:1.1rem;margin-bottom:16px">O que os alunos dizem</h3>
      <?php
      $stmtAvg = db()->prepare("SELECT ROUND(AVG(rating),1) AS avg, COUNT(*) AS total FROM course_ratings WHERE course_id = ?");
      $stmtAvg->execute([$id]);
      $avg = $stmtAvg->fetch();
      $stmtRatings = db()->prepare("SELECT cr.*, u.name AS author_name FROM course_ratings cr LEFT JOIN users u ON u.id = cr.user_id WHERE cr.course_id = ? ORDER BY cr.created_at DESC LIMIT 5");
      $stmtRatings->execute([$id]);
      $ratings = $stmtRatings->fetchAll();
      ?>
      <?php if ($avg['total'] > 0): ?>
        <div class="rating-average animate">
          <div class="rating-average__number"><?= $avg['avg'] ?></div>
          <div>
            <div class="star-rating--display">
              <?php for ($i = 1; $i <= 5; $i++): ?>
                <svg width="20" height="20" viewBox="0 0 24 24" fill="<?= $i <= round($avg['avg']) ? 'var(--gold)' : 'none' ?>" stroke="var(--gold)" stroke-width="2" class="<?= $i <= round($avg['avg']) ? 'star--filled' : '' ?>"><polygon points="12 2 15.09 8.26 22 9.27 17 14.14 18.18 21.02 12 17.77 5.82 21.02 7 14.14 2 9.27 8.91 8.26 12 2"></polygon></svg>
              <?php endfor; ?>
            </div>
            <div class="rating-average__label"><?= (int)$avg['total'] ?> avaliação(ões)</div>
          </div>
        </div>
        <?php foreach ($ratings as $r): ?>
          <div class="rating-card animate">
            <div class="rating-card__header">
              <div class="rating-card__author"><?= e($r['author_name'] ?? 'Anônimo') ?></div>
              <div style="display:flex;gap:2px">
                <?php for ($i = 1; $i <= 5; $i++): ?>
                  <svg width="14" height="14" viewBox="0 0 24 24" fill="<?= $i <= (int)$r['rating'] ? 'var(--gold)' : 'none' ?>" stroke="var(--gold)" stroke-width="2"><polygon points="12 2 15.09 8.26 22 9.27 17 14.14 18.18 21.02 12 17.77 5.82 21.02 7 14.14 2 9.27 8.91 8.26 12 2"></polygon></svg>
                <?php endfor; ?>
              </div>
              <div class="rating-card__date"><?= formatDate($r['created_at'], 'd/m/Y') ?></div>
            </div>
            <?php if ($r['review']): ?>
              <div class="rating-card__text"><?= e($r['review']) ?></div>
            <?php endif; ?>
          </div>
        <?php endforeach; ?>
      <?php else: ?>
        <p style="color:var(--text-muted)">Nenhuma avaliação ainda. Seja o primeiro a avaliar!</p>
      <?php endif; ?>
    </div>

    <?php if ($course['status'] === 'inscricoes_abertas' && !$isEnrolled): ?>
    <?php $isFuture = !empty($course['opens_at']) && strtotime($course['opens_at']) > time(); ?>
    
    <?php if ($isFuture): ?>
    <div class="animate" style="margin-top:40px; padding:20px; background:var(--warm-gray); border-left:4px solid var(--text-muted); border-radius:var(--radius-sm)">
        <h4 style="font-family:var(--font-title); font-weight:600; font-size:1.05rem; color:var(--text); margin-bottom:8px">Inscrições em breve</h4>
        <p style="font-size:.9rem; color:var(--text-muted); margin-bottom:16px">As inscrições para este curso começarão em <strong><?= date('d/m/Y \à\s H:i', strtotime($course['opens_at'])) ?></strong>.</p>
        <button class="btn btn--primary" style="opacity:0.6; cursor:not-allowed;" disabled><?= icon('lock', 18) ?> Inscrição Bloqueada</button>
    </div>
    <?php elseif (($course['type'] ?? 'online') === 'presencial' && $course['enrolled_count'] >= $course['max_students']): ?>
    <div class="animate" style="margin-top:40px; padding:20px; background:var(--warm-gray); border-left:4px solid var(--danger); border-radius:var(--radius-sm)">
        <h4 style="font-family:var(--font-title); font-weight:600; font-size:1.05rem; color:var(--danger); margin-bottom:8px">Vagas Esgotadas</h4>
        <p style="font-size:.9rem; color:var(--text-muted); margin-bottom:0">Este curso presencial já não possui vagas disponíveis.</p>
    </div>
    <?php else: ?>
    <div id="form-inscricao" class="enrollment-form animate" style="margin-top:40px">
      <h3 class="enrollment-form__title" style="display:flex;align-items:center;gap:8px"><?= icon('edit', 24) ?> Inscreva-se neste curso</h3>
      <?php if ($enrollError): ?>
      <div class="alert alert--error"><?= e($enrollError) ?></div>
      <?php elseif ($enrollSuccess): ?>
      <div class="alert alert--success"><?= e($enrollSuccess) ?></div>
      <?php endif; ?>
      <form method="POST" class="form">
        <input type="hidden" name="csrf_token" value="<?= csrfToken() ?>">
        <div class="form__group">
          <label class="form__label">Nome completo</label>
          <input type="text" name="name" class="form__input" value="<?= $auth->isUserLoggedIn() ? e($_SESSION['user_name'] ?? '') : '' ?>" required>
        </div>
        <div class="form__group">
          <label class="form__label">E-mail</label>
          <input type="email" name="email" class="form__input" value="<?= $auth->isUserLoggedIn() ? e($_SESSION['user_email'] ?? '') : '' ?>" required>
        </div>
        <?php if (($course['type'] ?? 'online') === 'presencial'): ?>
        <div class="form__group">
          <label class="form__label">CPF (obrigatório para presenciais)</label>
          <input type="text" name="cpf" class="form__input" value="<?= $auth->isUserLoggedIn() ? e($_SESSION['user_cpf'] ?? '') : '' ?>" required>
        </div>
        <?php endif; ?>
        <div class="form__group">
          <label class="form__label">Telefone (opcional)</label>
          <input type="text" name="phone" class="form__input">
        </div>
        <button type="submit" class="btn btn--primary" style="display:flex;align-items:center;justify-content:center;gap:6px"><?= icon('check-circle', 18) ?> Inscrever-se</button>
      </form>
    </div>
    <?php endif; ?>
    <?php endif; ?>
  </div>
<script>
const PUXIRUM_COURSE_TITLE = <?= json_encode($course['title'], JSON_UNESCAPED_UNICODE) ?>;
const PUXIRUM_COURSE_URL   = <?= json_encode($shareUrl, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?>;

function openPuxirumNetwork(net) {
    const t = encodeURIComponent('Confira este curso no Portal Puxirum: ' + PUXIRUM_COURSE_TITLE);
    const u = encodeURIComponent(PUXIRUM_COURSE_URL);
    if (net === 'vz') {
        window.open('https://api.whatsapp.com/send?text=' + encodeURIComponent('Confira este curso no Portal Puxirum: ' + PUXIRUM_COURSE_TITLE + '\n\n' + PUXIRUM_COURSE_URL), '_blank', 'noopener');
    } else if (net === 'fb') {
        window.open('https://www.facebook.com/sharer/sharer.php?u=' + u, '_blank', 'noopener');
    } else if (net === 'tw') {
        window.open('https://twitter.com/intent/tweet?text=' + encodeURIComponent(PUXIRUM_COURSE_TITLE) + '&url=' + u, '_blank', 'noopener');
    } else if (net === 'tg') {
        window.open('https://t.me/share/url?url=' + u + '&text=' + t, '_blank', 'noopener');
    } else if (net === 'in') {
        window.open('https://www.linkedin.com/sharing/share-offsite/?url=' + u, '_blank', 'noopener');
    } else if (net === 'ig') {
        if (navigator.share && /Android|iPhone|iPad|iPod/i.test(navigator.userAgent)) {
            navigator.share({ title: PUXIRUM_COURSE_TITLE, text: 'Confira este curso no Portal Puxirum: ' + PUXIRUM_COURSE_TITLE, url: PUXIRUM_COURSE_URL }).catch(() => {});
            return;
        }
        copyShareUrl(PUXIRUM_COURSE_URL, 'Link copiado! Cole nos Stories ou Direct do Instagram.');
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
</script>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>
