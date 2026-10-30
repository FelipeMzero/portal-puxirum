<?php
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../config/app.php';
require_once __DIR__ . '/../../includes/helpers.php';

$partners = db()->query("SELECT p.*, m.path AS logo_path FROM partners p LEFT JOIN media m ON m.id = p.logo_id ORDER BY p.sort_order ASC, p.name ASC")->fetchAll();

$pageTitle = 'Sobre';
require_once __DIR__ . '/../../includes/header.php';
?>

<section class="page-header">
  <div class="container">
    <div class="page-header__breadcrumb">
      <a href="<?= APP_URL ?>">Início</a>
      <span>/</span>
      <span>Sobre</span>
    </div>
    <h1 class="page-header__title">Sobre o Puxirum da TI</h1>
  </div>
</section>

<section class="section">
  <div class="container" style="max-width:800px">
    <div class="about-grid animate">
      <div class="about-grid__item">
        <h3>Missão</h3>
        <p>Democratizar o acesso às tecnologias da informação e desenvolver o pensamento computacional em comunidades do Oeste do Pará, promovendo inclusão digital e cidadania.</p>
      </div>
      <div class="about-grid__item">
        <h3>Visão</h3>
        <p>Ser referência em projetos de extensão em tecnologia da informação na região amazônica, formando cidadãos preparados para o mundo digital e despertando vocações tecnológicas.</p>
      </div>
    </div>

    <div class="section__header section__header--center animate" style="margin-top:48px">
      <span class="ht-tag ht-tag--green">Valores</span>
      <h2 class="section__title" style="font-size:1.5rem">Nossos Princípios</h2>
    </div>
    <div class="about-values" style="margin-top:32px">
      <div class="about-value animate" style="background:var(--white);padding:24px 16px;border-radius:var(--radius);text-align:center;box-shadow:var(--shadow-sm);display:flex;flex-direction:column;align-items:center;height:100%">
        <div class="about-value__icon" style="color:var(--gold);margin-bottom:12px"><?= icon('heart', 36) ?></div>
        <h4 class="about-value__title" style="margin:0;color:var(--brown-dark);font-size:0.95rem">Inclusão</h4>
      </div>
      <div class="about-value animate animate--visible-delay-1" style="background:var(--white);padding:24px 16px;border-radius:var(--radius);text-align:center;box-shadow:var(--shadow-sm);display:flex;flex-direction:column;align-items:center;height:100%">
        <div class="about-value__icon" style="color:var(--gold);margin-bottom:12px"><?= icon('users', 36) ?></div>
        <h4 class="about-value__title" style="margin:0;color:var(--brown-dark);font-size:0.95rem">Colaboração</h4>
      </div>
      <div class="about-value animate animate--visible-delay-2" style="background:var(--white);padding:24px 16px;border-radius:var(--radius);text-align:center;box-shadow:var(--shadow-sm);display:flex;flex-direction:column;align-items:center;height:100%">
        <div class="about-value__icon" style="color:var(--gold);margin-bottom:12px"><?= icon('book-open', 36) ?></div>
        <h4 class="about-value__title" style="margin:0;color:var(--brown-dark);font-size:0.95rem">Conhecimento</h4>
      </div>
      <div class="about-value animate animate--visible-delay-3" style="background:var(--white);padding:24px 16px;border-radius:var(--radius);text-align:center;box-shadow:var(--shadow-sm);display:flex;flex-direction:column;align-items:center;height:100%">
        <div class="about-value__icon" style="color:var(--gold);margin-bottom:12px"><?= icon('zap', 36) ?></div>
        <h4 class="about-value__title" style="margin:0;color:var(--brown-dark);font-size:0.95rem">Inovação</h4>
      </div>
    </div>

    <div class="section__header section__header--center animate" style="margin-top:32px">
      <span class="ht-tag ht-tag--gold">Impacto</span>
      <h2 class="section__title" style="font-size:1.5rem">Números do Projeto</h2>
    </div>
    <div class="about-numbers">
      <div class="about-number animate">
        <div class="about-number__value">500+</div>
        <div class="about-number__label">Pessoas Atendidas</div>
      </div>
      <div class="about-number animate animate--visible-delay-1">
        <div class="about-number__value">15+</div>
        <div class="about-number__label">Cursos Realizados</div>
      </div>
      <div class="about-number animate animate--visible-delay-2">
        <div class="about-number__value">8+</div>
        <div class="about-number__label">Comunidades Alcançadas</div>
      </div>
      <div class="about-number animate animate--visible-delay-3">
        <div class="about-number__value">9</div>
        <div class="about-number__label">Discentes Envolvidos</div>
      </div>
      <div class="about-number animate animate--visible-delay-4">
        <div class="about-number__value">430</div>
        <div class="about-number__label">Público Estimado</div>
      </div>
    </div>

    <div class="animate" style="margin-top:48px;padding:36px;background:var(--warm-gray);border-radius:var(--radius)">
      <div class="section__header section__header--center">
        <span class="ht-tag ht-tag--green">Parcerias</span>
        <h2 class="section__title" style="font-size:1.5rem">Instituições Parceiras</h2>
      </div>
      <div style="display:flex;flex-wrap:wrap;gap:20px;margin-top:20px;align-items:center;justify-content:center">
        <?php foreach ($partners as $p): ?>
          <span class="ht-partner-chip">
            <?php if ($p['logo_path'] && imagemExiste($p['logo_path'])): ?>
              <img src="<?= imagem($p['logo_path']) ?>" style="height:32px;width:auto">
            <?php endif; ?>
            <?= e($p['name']) ?>
          </span>
        <?php endforeach; ?>
      </div>
    </div>

    <?php
    $team = db()->query("SELECT t.*, m.path AS photo_path FROM team_members t LEFT JOIN media m ON m.id = t.photo_id ORDER BY t.sort_order ASC, t.name ASC")->fetchAll();
    if (!empty($team)):
    ?>
    <div class="animate" style="margin-top:48px">
      <div class="section__header section__header--center">
        <span class="ht-tag ht-tag--gold">Nossa Equipe</span>
        <h2 class="section__title" style="font-size:1.5rem;margin-bottom:24px">Quem Faz Acontecer</h2>
      </div>
      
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

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>
