<?php
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/config/app.php';
require_once __DIR__ . '/includes/helpers.php';

$pageTitle = 'Início';

$posts       = db()->query('SELECT id, title, slug, summary, published_at, created_at FROM posts WHERE published = 1 ORDER BY published_at DESC LIMIT 6')->fetchAll();
$courses     = db()->query('SELECT c.id, c.title, c.slug, c.description, c.level, c.status, c.thumbnail_id, c.category_id, m.path as thumb_path FROM courses c LEFT JOIN media m ON m.id = c.thumbnail_id ORDER BY c.status ASC, c.title ASC')->fetchAll();
$materials   = db()->query('SELECT id, title, description, type FROM materials WHERE featured = 1 LIMIT 3')->fetchAll();
$testimonials = db()->query('SELECT t.id, t.name, t.role, t.content, m.path as photo_path FROM testimonials t LEFT JOIN media m ON m.id = t.photo_id WHERE t.published = 1 ORDER BY t.sort_order ASC')->fetchAll();
$gallery     = db()->query('SELECT m.id, m.path, g.caption, g.sort_order, "galeria" as source FROM gallery g JOIN media m ON m.id = g.media_id ORDER BY g.sort_order ASC')->fetchAll();
try {
    $stmt = db()->query("SELECT m.id, m.path, p.title as caption, pi.sort_order, 'noticia' as source FROM post_images pi JOIN media m ON m.id = pi.media_id JOIN posts p ON p.id = pi.post_id WHERE p.published = 1");
    $newsPhotos = $stmt->fetchAll();
} catch (PDOException $e) {
    $newsPhotos = [];
}
$gallery = array_merge($gallery, $newsPhotos);
usort($gallery, function($a, $b) {
    return ($a['sort_order'] ?? 0) <=> ($b['sort_order'] ?? 0);
});

$cursoImagens = [];
foreach ($courses as $c) {
    $thumb = $c['thumb_path'] ?? '';
    if (empty($thumb)) {
        $legacy = 'curso-' . $c['slug'] . '.jpg';
        if (imagemExiste($legacy)) $thumb = $legacy;
    }
    $cursoImagens[$c['slug']] = $thumb;
}

require_once __DIR__ . '/includes/header.php';
?>

<section class="hero">
  <div class="hero__pattern"></div>
  
  <div class="hero__bg-leaf hero__bg-leaf--left">
    <svg viewBox="0 0 200 200" fill="none" stroke="rgba(152,201,80,0.12)" stroke-width="1.5" xmlns="http://www.w3.org/2000/svg">
      <path d="M100 190 C 130 160 170 130 170 90 C 170 40 130 20 100 10 C 70 20 30 40 30 90 C 30 130 70 160 100 190 Z" />
      <path d="M100 10 V190" />
      <path d="M100 40 C 120 50 140 70 155 90" stroke-dasharray="3,3" />
      <path d="M100 70 C 120 80 140 100 150 125" stroke-dasharray="3,3" />
      <path d="M100 100 C 120 110 135 130 140 155" stroke-dasharray="3,3" />
      <path d="M100 40 C 80 50 60 70 45 90" stroke-dasharray="3,3" />
      <path d="M100 70 C 80 80 60 100 50 125" stroke-dasharray="3,3" />
      <path d="M100 100 C 80 110 65 130 60 155" stroke-dasharray="3,3" />
    </svg>
  </div>
  <div class="hero__bg-leaf hero__bg-leaf--right">
    <svg viewBox="0 0 200 200" fill="none" stroke="rgba(152,201,80,0.08)" stroke-width="1.5" xmlns="http://www.w3.org/2000/svg">
      <path d="M80 10 C 110 30 140 70 140 110 C 140 150 110 170 80 190 C 50 170 20 150 20 110 C 20 70 50 30 80 10 Z" />
      <path d="M80 10 V190" />
      <path d="M80 40 C 100 55 120 75 130 100" stroke-dasharray="3,3" />
      <path d="M80 80 C 100 95 115 115 120 140" stroke-dasharray="3,3" />
      <path d="M80 40 C 60 55 40 75 30 100" stroke-dasharray="3,3" />
      <path d="M80 80 C 60 95 45 115 40 140" stroke-dasharray="3,3" />
    </svg>
  </div>

  <div class="container">
    <div class="hero__grid">
      
      <!-- Content Block -->
      <div class="hero__content">
        <h1 class="hero__title">
          Conectando saberes,<br>
          <span class="hero__title-highlight">transformando</span><br>
          comunidades
        </h1>
        <p class="hero__subtitle">
          O Projeto Puxirum da TI promove educação tecnológica e inclusão social na Amazônia.
        </p>
        <div class="hero__actions">
          <a href="<?= APP_URL ?>/pages/sobre.php" class="btn btn--hero-primary">Conheça o Projeto</a>
          <a href="<?= APP_URL ?>/pages/cursos.php" class="btn btn--hero-outline">Explorar Cursos <svg class="btn-arrow" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" style="margin-left: 4px; vertical-align: middle;"><line x1="5" y1="12" x2="19" y2="12"></line><polyline points="12 5 19 12 12 19"></polyline></svg></a>
        </div>
      </div>
      
      <!-- Media Block (Organic cropped student image & floating leaves) -->
      <div class="hero__media-container">
        <!-- Floating Solid Green Leaves -->
        <div class="hero__floating-leaf hero__floating-leaf--left">
          <svg viewBox="0 0 100 100" fill="none" xmlns="http://www.w3.org/2000/svg">
            <path d="M20 80 C 30 50 50 30 80 20 C 70 50 50 70 20 80 Z" fill="#98c950" />
            <path d="M20 80 Q 50 50 80 20" stroke="#719b35" stroke-width="2" />
            <path d="M45 45 C 55 42 62 36 68 30" stroke="#719b35" stroke-width="1.5" />
            <path d="M35 55 C 42 52 48 46 54 40" stroke="#719b35" stroke-width="1.5" />
            <path d="M55 35 C 52 45 46 52 40 58" stroke="#719b35" stroke-width="1.5" />
            <path d="M45 25 C 42 35 36 42 30 48" stroke="#719b35" stroke-width="1.5" />
          </svg>
        </div>
        <div class="hero__floating-leaf hero__floating-leaf--right">
          <svg viewBox="0 0 100 100" fill="none" xmlns="http://www.w3.org/2000/svg">
            <path d="M15 85 C 25 55 45 35 85 25 C 75 55 55 75 15 85 Z" fill="#7da93f" />
            <path d="M15 85 Q 50 55 85 25" stroke="#5a8028" stroke-width="2" />
          </svg>
        </div>
        
        <!-- The Elegant Organic frame -->
        <div class="hero__image-frame animate">
          <?php if (imagemExiste('hero.jpg')): ?>
            <img src="<?= imagem('hero.jpg') ?>" alt="Puxirum da TI" class="hero__img-element">
          <?php elseif (imagemExiste('hero.png')): ?>
            <img src="<?= imagem('hero.png') ?>" alt="Puxirum da TI" class="hero__img-element">
          <?php else: ?>
            <div class="hero__image-placeholder">
              <svg xmlns="http://www.w3.org/2000/svg" width="64" height="64" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect width="20" height="14" x="2" y="3" rx="2"></rect><line x1="8" x2="16" y1="21" y2="21"></line><line x1="12" x2="12" y1="17" y2="21"></line></svg>
            </div>
          <?php endif; ?>
        </div>
      </div>
      
    </div>
  </div>
</section>

<!-- ===================== QUICK CARDS ===================== -->
<section class="section" style="padding-top:0">
  <div class="container">
    <div class="quick-cards">
      <a href="<?= APP_URL ?>/pages/noticias.php" class="quick-card quick-card--news animate">
        <span class="quick-card__icon" style="width:56px;height:56px;border-radius:50%;background:#FFF3E0;display:inline-flex;align-items:center;justify-content:center;margin:0 auto 12px">
          <svg xmlns="http://www.w3.org/2000/svg" width="28" height="28" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" style="color:var(--brown-dark)"><path d="M4 22h16a2 2 0 0 0 2-2V4a2 2 0 0 0-2-2H8a2 2 0 0 0-2 2v16a2 2 0 0 1-2 2Zm0 0a2 2 0 0 1-2-2v-9c0-1.1.9-2 2-2h2"></path><path d="M18 14h-8"></path><path d="M15 18h-5"></path><path d="M10 6h8v4h-8V6Z"></path></svg>
        </span>
        <h3 class="quick-card__title">Últimas Notícias</h3>
        <p class="quick-card__text">Fique por dentro das novidades</p>
        <span style="color:var(--brown-dark);font-weight:600;font-size:.85rem;margin-top:8px;display:block">Acessar</span>
      </a>
      <a href="<?= APP_URL ?>/pages/cursos.php" class="quick-card quick-card--courses animate">
        <span class="quick-card__icon" style="width:56px;height:56px;border-radius:50%;background:#E8F5E9;display:inline-flex;align-items:center;justify-content:center;margin:0 auto 12px">
          <svg xmlns="http://www.w3.org/2000/svg" width="28" height="28" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" style="color:var(--brown-dark)"><path d="M22 10v6M2 10l10-5 10 5-10 5z"></path><path d="M6 12v5c3 3 9 3 12 0v-5"></path></svg>
        </span>
        <h3 class="quick-card__title">Cursos e Oficinas</h3>
        <p class="quick-card__text">Aprenda novas habilidades</p>
        <span style="color:var(--brown-dark);font-weight:600;font-size:.85rem;margin-top:8px;display:block">Acessar</span>
      </a>
      <a href="<?= APP_URL ?>/pages/materiais.php" class="quick-card quick-card--materials animate">
        <span class="quick-card__icon" style="width:56px;height:56px;border-radius:50%;background:#E3F2FD;display:inline-flex;align-items:center;justify-content:center;margin:0 auto 12px">
          <svg xmlns="http://www.w3.org/2000/svg" width="28" height="28" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" style="color:var(--teal)"><path d="M2 3h6a4 4 0 0 1 4 4v14a3 3 0 0 0-3-3H2z"></path><path d="M22 3h-6a4 4 0 0 0-4 4v14a3 3 0 0 1 3-3h7z"></path></svg>
        </span>
        <h3 class="quick-card__title">Materiais Gratuitos</h3>
        <p class="quick-card__text">Recursos para download</p>
        <span style="color:var(--teal);font-weight:600;font-size:.85rem;margin-top:8px;display:block">Acessar</span>
      </a>
      <a href="#depoimentos" class="quick-card quick-card--testimonials animate">
        <span class="quick-card__icon" style="width:56px;height:56px;border-radius:50%;background:#F3E5F5;display:inline-flex;align-items:center;justify-content:center;margin:0 auto 12px">
          <svg xmlns="http://www.w3.org/2000/svg" width="28" height="28" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" style="color:var(--purple)"><path d="m3 21 1.9-5.7a8.5 8.5 0 1 1 3.8 3.8z"></path></svg>
        </span>
        <h3 class="quick-card__title">Depoimentos</h3>
        <p class="quick-card__text">Histórias de sucesso</p>
        <span style="color:var(--purple);font-weight:600;font-size:.85rem;margin-top:8px;display:block">Acessar</span>
      </a>
    </div>
  </div>
</section>

<!-- ===================== SOBRE ===================== -->
<section class="section section--gray">
  <div class="container">
    <div class="about animate">
      <div class="about__content">
        <h2 style="font-family:var(--font-title);font-weight:700;font-size:clamp(1.4rem,3vw,1.9rem);color:var(--brown-dark);line-height:1.25;margin-bottom:20px">O que é o Puxirum da<br>Tecnologia da Informação</h2>
        <p>O Puxirum TI é uma iniciativa da UFOPA que visa democratizar o acesso à tecnologia e promover a inclusão digital nas comunidades amazônicas.</p>
        <p>Através de cursos gratuitos, oficinas práticas e materiais educativos, conectamos pessoas de todas as idades ao mundo digital, fortalecendo vínculos comunitários e gerando oportunidades.</p>
        <a href="<?= APP_URL ?>/pages/sobre.php" class="btn btn--primary btn--sm" style="margin-top:20px">Saiba Mais</a>
      </div>
      <div class="about__image-wrap animate">
        <?php if (imagemExiste('sobre.jpg')): ?>
          <img src="<?= imagem('sobre.jpg') ?>" alt="Sobre o Puxirum" class="about__image">
        <?php else: ?>
          <div class="about__image" style="background:linear-gradient(135deg, var(--gold), var(--brown-mid));display:flex;align-items:center;justify-content:center;color:rgba(255,255,255,.3)"><svg xmlns="http://www.w3.org/2000/svg" width="48" height="48" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect width="20" height="14" x="2" y="3" rx="2"></rect><line x1="8" x2="16" y1="21" y2="21"></line><line x1="12" x2="12" y1="17" y2="21"></line></svg></div>
        <?php endif; ?>
      </div>
    </div>
  </div>
</section>

<!-- ===================== NOTÍCIAS ===================== -->
<?php if ($posts): ?>
<section class="section">
  <div class="container">
    <div class="section__header section__header--center animate">
      <h2 class="section__title">O que está acontecendo</h2>
      <p class="section__subtitle">Acompanhe as últimas novidades e ações do projeto</p>
    </div>
    <div class="news-swiper swiper">
      <div class="swiper-wrapper">
        <?php foreach ($posts as $i => $p): ?>
        <div class="swiper-slide">
          <div class="card animate" style="height:100%;display:flex;flex-direction:column">
            <div class="card__image-wrap">
              <?php 
              $postImg = '';
              $stmt = db()->prepare('SELECT m.path FROM posts p JOIN media m ON m.id = p.thumbnail_id WHERE p.id = ?');
              $stmt->execute([$p['id']]);
              $m = $stmt->fetch();
              if ($m) $postImg = $m['path'];
              
              if ($postImg && imagemExiste($postImg)): ?>
                <img src="<?= imagem($postImg) ?>" alt="<?= e($p['title']) ?>" class="card__image">
              <?php else: ?>
                <div class="card__image" style="background:linear-gradient(135deg, #938925, #567235);display:flex;align-items:center;justify-content:center;color:rgba(255,255,255,.2)"><?= icon('newspaper', 40) ?></div>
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
        </div>
        <?php endforeach; ?>
      </div>
      <div class="swiper-pagination" style="position:relative;margin-top:32px"></div>
    </div>
    <div class="text-center mt-32">
      <a href="<?= APP_URL ?>/pages/noticias.php" class="btn btn--gold">Ver todas as notícias</a>
    </div>
  </div>
</section>
<?php endif; ?>

<!-- ===================== CURSOS ===================== -->
<?php if ($courses): ?>
<section class="section section--gray">
  <div class="container">
    <div class="section__header section__header--center animate">
      <h2 class="section__title">Nossos Cursos</h2>
      <p class="section__subtitle">Capacitação gratuita para toda a comunidade</p>
    </div>
    <div class="swiper courses-swiper">
      <div class="swiper-wrapper">
        <?php foreach ($courses as $i => $c): ?>
        <?php $imgFile = $cursoImagens[$c['slug']] ?? ''; ?>
        <div class="swiper-slide" style="height:auto">
          <div class="card animate" style="height:100%; display:flex; flex-direction:column;">
            <div class="card__image-wrap">
              <?php if ($imgFile && imagemExiste($imgFile)): ?>
                <img src="<?= imagem($imgFile) ?>" alt="<?= e($c['title']) ?>" class="card__image">
              <?php else: ?>
                <div class="card__image" style="background:linear-gradient(135deg, var(--teal), #1a6b5a);display:flex;align-items:center;justify-content:center;color:rgba(255,255,255,.2)"><?= icon('graduation-cap', 40) ?></div>
              <?php endif; ?>
            </div>
            <div class="card__body" style="flex-grow:1">
              <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:10px">
                <?= statusLabel($c['status']) ?>
                <?php
                $catStmt = db()->prepare("SELECT name FROM categories WHERE id = ?");
                $catStmt->execute([$c['category_id'] ?? 0]);
                $cat = $catStmt->fetch();
                if ($cat):
                ?>
                  <span class="badge badge--gold" style="font-size:0.7rem; padding:4px 8px"><?= e($cat['name']) ?></span>
                <?php endif; ?>
              </div>
              <h3 class="card__title"><?= e($c['title']) ?></h3>
              <p class="card__text"><?= e(mb_substr($c['description'], 0, 120)) ?>…</p>
            </div>
            <div class="card__footer" style="border-top:none;padding-top:0">
              <?php
              $isEnrolled = false;
              if ($auth->isUserLoggedIn()) {
                  $enrolledStmt = db()->prepare("SELECT 1 FROM enrollments WHERE user_id = ? AND course_id = ?");
                  $enrolledStmt->execute([$_SESSION['user_id'], $c['id']]);
                  $isEnrolled = (bool)$enrolledStmt->fetch();
              }
              ?>
              
              <?php if ($isEnrolled): ?>
                <a href="<?= APP_URL ?>/pages/aluno/player.php?course_id=<?= $c['id'] ?>" class="btn btn--gold" style="width:100%;justify-content:center;padding:12px">Assistir Aulas</a>
              <?php else: ?>
                <form action="<?= APP_URL ?>/actions/enroll.php" method="POST" style="width:100%">
                  <input type="hidden" name="csrf_token" value="<?= csrfToken() ?>">
                  <input type="hidden" name="course_id" value="<?= $c['id'] ?>">
                  <button type="submit" class="btn btn--primary" style="width:100%;justify-content:center;padding:12px">Participar</button>
                </form>
              <?php endif; ?>
            </div>
          </div>
        </div>
        <?php endforeach; ?>
      </div>
      <div class="swiper-pagination courses-swiper-pagination" style="position:relative;margin-top:32px"></div>
    </div>
  </div>
</section>
<?php endif; ?>

<!-- ===================== MATERIAIS ===================== -->
<?php if ($materials): ?>
<section class="section">
  <div class="container">
    <div class="section__header section__header--center animate">
      <h2 class="section__title">Materiais e Apostilas</h2>
      <p class="section__subtitle">Recursos gratuitos para seu aprendizado</p>
    </div>
    <div class="cards-grid">
      <?php foreach ($materials as $i => $m): ?>
      <div class="card animate" style="background:#EDF4FC;text-align:center">
        <div class="card__body" style="align-items:center;display:flex;flex-direction:column;padding:40px 24px 24px">
          <div style="width:56px;height:56px;border-radius:50%;background:var(--brown-dark);color:var(--white);display:flex;align-items:center;justify-content:center;margin:0 auto 20px;flex-shrink:0"><svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M14.5 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V7.5L14.5 2z"></path><polyline points="14 2 14 8 20 8"></polyline><line x1="16" x2="8" y1="13" y2="13"></line><line x1="16" x2="8" y1="17" y2="17"></line><line x1="10" x2="8" y1="9" y2="9"></line></svg></div>
          <h3 class="card__title" style="text-align:center;display:block;-webkit-line-clamp:unset"><?= e($m['title']) ?></h3>
          <p class="card__text" style="text-align:center"><?= e($m['description']) ?></p>
          <div style="margin-top:auto;padding-top:16px;width:100%">
            <a href="<?= APP_URL ?>/pages/materiais.php" class="btn btn--primary btn--sm" style="border-radius:8px;width:100%;justify-content:center">Acessar</a>
          </div>
        </div>
      </div>
      <?php endforeach; ?>
    </div>
  </div>
</section>
<?php endif; ?>

<!-- ===================== DEPOIMENTOS ===================== -->
<?php if ($testimonials): ?>
<section class="section section--gray" id="depoimentos">
  <div class="container">
    <div class="section__header section__header--center animate">
      <h2 class="section__title">O Que Dizem Nossos Alunos</h2>
      <p class="section__subtitle">Histórias reais de quem viveu a experiência Puxirum</p>
    </div>
    <div class="testimonials-swiper swiper">
      <div class="swiper-wrapper">
        <?php foreach ($testimonials as $t): ?>
        <div class="swiper-slide">
          <div class="testimonial-card animate" style="height:100%">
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
                <div class="testimonial-card__name" style="font-weight:700;color:var(--brown-dark)"><?= e($t['name']) ?></div>
                <div class="testimonial-card__role" style="font-size:.85rem;color:var(--text-muted)"><?= e($t['role'] ?? '') ?></div>
              </div>
            </div>
          </div>
        </div>
        <?php endforeach; ?>
      </div>
      <div class="swiper-pagination" style="position:relative;margin-top:32px"></div>
    </div>
  </div>
</section>
<?php endif; ?>

<!-- ===================== GALERIA ===================== -->
<?php if ($gallery): ?>
<section class="section">
  <div class="container">
    <div class="section__header animate">
      <h2 class="section__title">Registros do Projeto</h2>
      <p class="section__subtitle">Momentos dos nossos encontros e atividades</p>
    </div>
    <div class="swiper gallery-swiper">
      <div class="swiper-wrapper">
        <?php foreach ($gallery as $g): ?>
        <div class="swiper-slide" style="height:auto">
          <figure class="gallery-item animate" data-lightbox="<?= imagem($g['path']) ?>">
            <img src="<?= imagem($g['path']) ?>" alt="<?= e($g['caption'] ?? 'Foto da galeria') ?>">
            <?php if ($g['caption']): ?>
            <figcaption class="sr-only"><?= e($g['caption']) ?></figcaption>
            <?php endif; ?>
          </figure>
        </div>
        <?php endforeach; ?>
      </div>
      <div class="swiper-pagination gallery-swiper-pagination" style="position:relative;margin-top:24px"></div>
    </div>
    <div class="text-center mt-24">
      <a href="<?= APP_URL ?>/pages/galeria.php" class="btn btn--gold">Ver Galeria Completa</a>
    </div>
  </div>
</section>
<?php endif; ?>

<!-- ===================== PARCEIROS & EQUIPE ===================== -->
<section class="section" style="padding-top:0">
  <div class="container">
    <!-- Instituições Parceiras -->
    <?php
    $partners = db()->query("SELECT p.*, m.path AS logo_path FROM partners p LEFT JOIN media m ON m.id = p.logo_id ORDER BY p.sort_order ASC, p.name ASC")->fetchAll();
    if (!empty($partners)):
    ?>
    <div class="animate" style="padding:36px;background:var(--warm-gray);border-radius:var(--radius);margin-bottom:48px">
      <span class="section__tag" style="color:var(--teal)">Parcerias</span>
      <h2 class="section__title" style="font-size:1.5rem">Instituições Parceiras</h2>
      <div style="display:flex;flex-wrap:wrap;gap:20px;margin-top:20px;align-items:center">
        <?php foreach ($partners as $p): ?>
          <span style="padding:12px 24px;background:var(--white);border-radius:var(--radius-sm);font-weight:500;color:var(--brown-dark);display:inline-flex;align-items:center;gap:10px">
            <?php if ($p['logo_path'] && imagemExiste($p['logo_path'])): ?>
              <img src="<?= imagem($p['logo_path']) ?>" style="height:32px;width:auto">
            <?php endif; ?>
            <?= e($p['name']) ?>
          </span>
        <?php endforeach; ?>
      </div>
    </div>
    <?php endif; ?>

    <!-- Nossa Equipe -->
    <?php
    $team = db()->query("SELECT t.*, m.path AS photo_path FROM team_members t LEFT JOIN media m ON m.id = t.photo_id ORDER BY t.sort_order ASC, t.name ASC")->fetchAll();
    if (!empty($team)):
    ?>
    <div class="animate">
      <span class="section__tag" style="color:var(--gold)">Nossa Equipe</span>
      <h2 class="section__title" style="font-size:1.5rem;margin-bottom:24px">Quem Faz Acontecer</h2>
      
      <div class="swiper team-swiper">
        <div class="swiper-wrapper">
          <?php foreach ($team as $member): ?>
          <div class="swiper-slide" style="height:auto">
            <div class="team-card">
              <div class="team-card__avatar-frame">
                <?php if ($member['photo_path'] && imagemExiste($member['photo_path'])): ?>
                  <img src="<?= imagem($member['photo_path']) ?>" alt="<?= e($member['name']) ?>" class="team-card__avatar">
                <?php else: ?>
                  <div class="team-card__avatar-placeholder">
                    <?= icon('user', 48) ?>
                  </div>
                <?php endif; ?>
              </div>
              <h3 class="team-card__name"><?= e($member['name']) ?></h3>
              <div class="team-card__category"><?= e($member['category']) ?></div>
              <div class="team-card__role"><?= e($member['role']) ?></div>
            </div>
          </div>
          <?php endforeach; ?>
        </div>
        <div class="swiper-pagination team-swiper-pagination" style="position:relative;margin-top:24px"></div>
      </div>
    </div>
    <?php endif; ?>
  </div>
</section>

<!-- ===================== CTA ===================== -->
<section class="section section--gray">
  <div class="container">
    <div class="cta-banner animate">
      <h2 class="cta-banner__title">Faça Parte do Puxirum da TI</h2>
      <p class="cta-banner__text">Inscreva-se em nossos cursos gratuitos e transforme sua relação com a tecnologia. A inclusão digital começa aqui.</p>
      <a href="<?= APP_URL ?>/pages/cursos.php" class="btn btn--gold">Inscreva-se Já</a>
    </div>
  </div>
</section>

<div class="lightbox" id="lightbox">
  <button class="lightbox__close">&times;</button>
  <img class="lightbox__img" src="" alt="">
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
  
 
 