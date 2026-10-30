<?php 
require_once __DIR__ . '/bootstrap.php';
// Log page visit once per session per page
$currentPage = $_SERVER['REQUEST_URI'] ?? '/';
$sessionKey = 'visited_' . md5($currentPage);
if (empty($_SESSION[$sessionKey]) && strpos($currentPage, '/admin/') === false) {
    $_SESSION[$sessionKey] = true;
    logActivity('visita_pagina', $currentPage);
}
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="theme-color" content="#3D1F0A">
    <title><?= e($pageTitle ?? 'Portal Puxirum') ?></title>
    <meta name="description" content="<?= e($pageDescription ?? 'Portal Puxirum da Tecnologia da Informação — UFOPA. Democratização do acesso às tecnologias da informação e inclusão digital na Amazônia.') ?>">
    <meta property="og:title" content="<?= e($pageTitle ?? 'Portal Puxirum') ?>">
    <meta property="og:description" content="<?= e($pageDescription ?? 'Portal Puxirum da Tecnologia da Informação — UFOPA. Democratização do acesso às tecnologias da informação e inclusão digital na Amazônia.') ?>">
    <meta property="og:image" content="<?= e($pageImage ?? (APP_URL . '/imagens/logo.png')) ?>">
    <meta property="og:image:width" content="1200">
    <meta property="og:image:height" content="630">
    <meta property="og:url" content="<?= e(APP_URL . ($_SERVER['REQUEST_URI'] ?? '/')) ?>">
    <meta property="og:type" content="website">
    <meta property="og:site_name" content="Portal Puxirum">
    <meta name="twitter:card" content="summary_large_image">
    <link rel="image_src" href="<?= e($pageImage ?? (APP_URL . '/imagens/logo.png')) ?>">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@400;500;600;700;800&family=DM+Sans:ital,wght@0,400;0,500;0,600;1,400&family=Open+Sans:wght@400;500;600;700&family=Fira+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="<?= asset('css/style.css') ?>?v=3.9">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/swiper@11/swiper-bundle.min.css">
    <link rel="icon" type="image/png" href="<?= APP_URL ?>/imagens/logo.png">
    <script>
        window.TRANSLATION_JSON_URL = "<?= APP_URL ?>/tradutor/waiwai_portugues.json";
    </script>
</head>
<body>
    <a href="#main-content" class="skip-link">Pular para o conteúdo principal</a>
    <header class="header">
        <div class="container header__inner">
            <!-- Logo (always on the left) -->
            <a href="<?= APP_URL ?>/" class="logo">
                <span class="logo__mark" style="color:var(--gold);display:flex">
                    <?php if (file_exists(__DIR__ . '/../imagens/logo.png')): ?>
                        <img src="<?= APP_URL ?>/imagens/logo.png" alt="Portal Puxirum" style="height:48px;width:auto">
                    <?php else: ?>
                        <div style="width:40px;height:40px;background:var(--gold);border-radius:50%;display:flex;align-items:center;justify-content:center;color:white"><?= icon('globe', 24) ?></div>
                    <?php endif; ?>
                </span>
                <span class="logo__text">Portal Puxirum</span>
            </a>

            <!-- Desktop Navigation -->
            <nav class="nav" data-menu aria-label="Navegação principal">
                <ul class="nav__list">
                    <li><a href="<?= APP_URL ?>/" class="nav__link">Home</a></li>
                    <li><a href="<?= APP_URL ?>/pages/sobre.php" class="nav__link">Sobre</a></li>
                    <li><a href="<?= APP_URL ?>/pages/noticias.php" class="nav__link">Notícias</a></li>
                    <li><a href="<?= APP_URL ?>/pages/cursos.php" class="nav__link">Cursos</a></li>
                    <li><a href="<?= APP_URL ?>/pages/materiais.php" class="nav__link">Materiais</a></li>
                    <li><a href="<?= APP_URL ?>/pages/galeria.php" class="nav__link">Galeria</a></li>
                    <li><a href="<?= APP_URL ?>/pages/contato.php" class="nav__link">Contato</a></li>
                    <li><a href="<?= APP_URL ?>/pages/forum/index.php" class="nav__link">Forum</a></li>
                    
                    <?php if ($auth->isUserLoggedIn()): ?>
                        <li><a href="<?= APP_URL ?>/pages/aluno/dashboard.php" class="nav__link"><?= icon('user', 18) ?> Minha Área</a></li>
                        <li><a href="<?= APP_URL ?>/actions/logout.php" class="nav__cta">Sair</a></li>
                    <?php else: ?>
                        <li><a href="<?= APP_URL ?>/pages/auth/login.php" class="nav__link">Entrar</a></li>
                        <li><a href="<?= APP_URL ?>/pages/auth/cadastro.php" class="nav__cta">Cadastrar</a></li>
                    <?php endif; ?>
                </ul>
            </nav>

            <!-- Mobile Menu Toggle Button (always on the right) -->
            <button class="header__burger" aria-label="Abrir menu" data-menu-toggle>
                <span></span><span></span><span></span>
            </button>
        </div>
    </header>

    <!-- Mobile Navigation Drawer (slides in from the RIGHT side of the screen) -->
    <nav class="nav-mobile" data-menu-mobile aria-label="Navegação para dispositivos móveis">
        <button class="nav-mobile__close" aria-label="Fechar menu" data-menu-close>
            &times;
        </button>
        <ul class="nav-mobile__list">
            <li><a href="<?= APP_URL ?>/" class="nav-mobile__link">Home</a></li>
            <li><a href="<?= APP_URL ?>/pages/sobre.php" class="nav-mobile__link">Sobre</a></li>
            <li><a href="<?= APP_URL ?>/pages/noticias.php" class="nav-mobile__link">Notícias</a></li>
            <li><a href="<?= APP_URL ?>/pages/cursos.php" class="nav-mobile__link">Cursos</a></li>
            <li><a href="<?= APP_URL ?>/pages/materiais.php" class="nav-mobile__link">Materiais</a></li>
            <li><a href="<?= APP_URL ?>/pages/galeria.php" class="nav-mobile__link">Galeria</a></li>
            <li><a href="<?= APP_URL ?>/pages/contato.php" class="nav-mobile__link">Contato</a></li>
            <li><a href="<?= APP_URL ?>/pages/forum/index.php" class="nav-mobile__link">Forum</a></li>
            
            <?php if ($auth->isUserLoggedIn()): ?>
                <li><a href="<?= APP_URL ?>/pages/aluno/dashboard.php" class="nav-mobile__link"><?= icon('user', 18) ?> Minha Área</a></li>
                <li><a href="<?= APP_URL ?>/actions/logout.php" class="nav-mobile__cta">Sair</a></li>
            <?php else: ?>
                <li><a href="<?= APP_URL ?>/pages/auth/login.php" class="nav-mobile__link">Entrar</a></li>
                <li><a href="<?= APP_URL ?>/pages/auth/cadastro.php" class="nav-mobile__cta">Cadastrar</a></li>
            <?php endif; ?>
        </ul>
    </nav>
    <div class="nav-mobile-overlay" data-menu-overlay></div>

    <!-- Accessibility Toolbar -->
    <div class="access-toolbar" role="toolbar" aria-label="Ferramentas de acessibilidade">
        <div class="access-toolbar__group">
            <button class="access-toolbar__btn" data-access-trigger title="Acessibilidade e Texto" aria-label="Ajustar acessibilidade e texto" aria-haspopup="true" aria-expanded="false">
                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"></circle><line x1="12" y1="16" x2="12" y2="12"></line><line x1="12" y1="8" x2="12.01" y2="8"></line></svg>
                <span class="tooltip">Acessibilidade</span>
            </button>
            <div class="access-menu-popup" role="dialog" aria-label="Opções de acessibilidade">
                <!-- Info Section -->
                <div class="access-menu-popup__section">
                    <div style="display:flex; align-items:center; justify-content:space-between; user-select:none;">
                        <span class="access-menu-popup__title" style="margin-bottom:0; display:flex; align-items:center; gap:6px;">
                            <span data-access-info-trigger style="cursor:pointer;display:inline-flex;align-items:center;gap:4px;" role="button" tabindex="0" aria-label="Sobre Acessibilidade"><?= icon('info', 13) ?></span>
                             Sobre Acessibilidade
                        </span>
                        <span data-access-info-trigger style="cursor:pointer;display:inline-flex;align-items:center;" role="button" tabindex="0" aria-label="Expandir/Recolher">
                            <svg class="info-toggle-icon" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" style="transition: transform 0.3s ease; transform: rotate(0deg); color: var(--text-muted);"><polyline points="6 9 12 15 18 9"></polyline></svg>
                        </span>
                    </div>
                    <div class="access-menu-popup__info-content" style="max-height: 0; overflow: hidden; transition: max-height 0.3s ease, padding 0.3s ease; font-size: 0.72rem; line-height: 1.5; color: var(--text-muted); border-radius: var(--radius-sm);">
                        <p style="margin: 6px 0 8px 0;">O sistema de acessibilidade do site foi desenvolvido para garantir uma experiência mais inclusiva, confortável e adaptável para todos os usuários. Entre os principais recursos disponíveis, está o controle de tamanho da fonte, que permite aumentar ou diminuir os textos da página de forma simples e rápida, facilitando a leitura para pessoas com baixa visão, dificuldades visuais ou preferência por letras maiores.</p>
                        <p style="margin: 0 0 8px 0;">Além disso, o site conta com o modo de alto contraste, que altera as cores da interface para combinações mais visíveis e acessíveis, proporcionando melhor identificação dos elementos na tela, maior conforto visual e navegação mais eficiente em diferentes condições de iluminação.</p>
                        <p style="margin: 0;">Essas funcionalidades foram implementadas pensando na acessibilidade digital, promovendo inclusão, autonomia e melhor usabilidade para todos os públicos, seguindo boas práticas de experiência do usuário e acessibilidade na web.</p>
                    </div>
                </div>
                
                <div class="access-menu-popup__separator"></div>

                <!-- Sizing Controls -->
                <div class="access-menu-popup__section">
                    <span class="access-menu-popup__title">Tamanho do Texto</span>
                    <div class="access-menu-popup__row">
                        <button class="access-font-popup__btn" data-font-decrease aria-label="Diminuir fonte">A−</button>
                        <span class="access-font-popup__level" data-font-level aria-live="polite">100%</span>
                        <button class="access-font-popup__btn" data-font-increase aria-label="Aumentar fonte">A+</button>
                    </div>
                    <button class="access-font-popup__reset" data-font-reset aria-label="Resetar tamanho da fonte">Tamanho Padrão</button>
                </div>
                
                <div class="access-menu-popup__separator"></div>
                
                <!-- Visibility Options -->
                <div class="access-menu-popup__section">
                    <span class="access-menu-popup__title">Visualização</span>
                    
                    <button class="access-menu-popup__toggle-btn" data-access-dark aria-label="Alternar modo escuro">
                        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 12.79A9 9 0 1 1 11.21 3 7 7 0 0 0 21 12.79z"></path></svg>
                        <span>Modo Escuro</span>
                        <div class="access-menu-popup__switch"></div>
                    </button>
                    
                    <button class="access-menu-popup__toggle-btn" data-access-contrast aria-label="Alternar alto contraste">
                        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"></circle><path d="M12 2a10 10 0 0 1 0 20V2z"></path></svg>
                        <span>Alto Contraste</span>
                        <div class="access-menu-popup__switch"></div>
                    </button>
                </div>
            </div>
        </div>
    </div>

    <main id="main-content" tabindex="-1" style="position:relative;z-index:1">
      <!-- Page Decorative Leaves -->
      <div class="page-leaf page-leaf--tl">
        <svg viewBox="0 0 200 200" fill="none" stroke="rgba(152,201,80,0.25)" stroke-width="1.5" xmlns="http://www.w3.org/2000/svg">
          <path d="M100 190 C 130 160 170 130 170 90 C 170 40 130 20 100 10 C 70 20 30 40 30 90 C 30 130 70 160 100 190 Z" />
          <path d="M100 10 V190" />
          <path d="M100 40 C 120 50 140 70 155 90" stroke-dasharray="3,3" />
          <path d="M100 70 C 120 80 140 100 150 125" stroke-dasharray="3,3" />
          <path d="M100 40 C 80 50 60 70 45 90" stroke-dasharray="3,3" />
          <path d="M100 70 C 80 80 60 100 50 125" stroke-dasharray="3,3" />
        </svg>
      </div>
      <div class="page-leaf page-leaf--tr">
        <svg viewBox="0 0 200 200" fill="none" stroke="rgba(152,201,80,0.18)" stroke-width="1.5" xmlns="http://www.w3.org/2000/svg">
          <path d="M80 10 C 110 30 140 70 140 110 C 140 150 110 170 80 190 C 50 170 20 150 20 110 C 20 70 50 30 80 10 Z" />
          <path d="M80 10 V190" />
          <path d="M80 40 C 100 55 120 75 130 100" stroke-dasharray="3,3" />
          <path d="M80 80 C 100 95 115 115 120 140" stroke-dasharray="3,3" />
        </svg>
      </div>
      <div class="page-leaf page-leaf--bl page-leaf--solid">
        <svg viewBox="0 0 100 100" fill="none" xmlns="http://www.w3.org/2000/svg">
          <path d="M20 80 C 30 50 50 30 80 20 C 70 50 50 70 20 80 Z" fill="#98c950" />
          <path d="M20 80 Q 50 50 80 20" stroke="#719b35" stroke-width="2" />
          <path d="M45 45 C 55 42 62 36 68 30" stroke="#719b35" stroke-width="1.5" />
          <path d="M35 55 C 42 52 48 46 54 40" stroke="#719b35" stroke-width="1.5" />
        </svg>
      </div>
      <div class="page-leaf page-leaf--br">
        <svg viewBox="0 0 200 200" fill="none" stroke="rgba(152,201,80,0.15)" stroke-width="1.5" xmlns="http://www.w3.org/2000/svg">
          <path d="M100 190 C 130 160 170 130 170 90 C 170 40 130 20 100 10 C 70 20 30 40 30 90 C 30 130 70 160 100 190 Z" />
          <path d="M100 10 V190" />
          <path d="M100 70 C 120 80 140 100 150 125" stroke-dasharray="3,3" />
          <path d="M100 70 C 80 80 60 100 50 125" stroke-dasharray="3,3" />
        </svg>
      </div>
