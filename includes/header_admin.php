<?php
// Log admin page visit once per session
$currentPage = $_SERVER['REQUEST_URI'] ?? '/';
$sessionKey = 'admin_visited_' . md5($currentPage);
if (empty($_SESSION[$sessionKey])) {
    $_SESSION[$sessionKey] = true;
    logActivity('visita_admin', $currentPage);
}
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= e($pageTitle ?? 'Admin') ?> — Painel Puxirum</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@400;500;600;700;800&family=DM+Sans:wght@400;500;600;700&family=Open+Sans:wght@400;500;600;700&family=Fira+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="<?= APP_URL ?>/assets/css/style.css?v=3.7">
    <link rel="stylesheet" href="<?= APP_URL ?>/admin/assets/css/admin.css?v=3.7">
    <link rel="icon" type="image/png" href="<?= APP_URL ?>/imagens/logo.png">
</head>
<body>
<div class="page-transition" id="pageTransition"></div>
<header class="admin-mobile-header" data-admin-mobile-header>
    <button class="admin-sidebar__toggle" data-admin-sidebar-toggle aria-label="Abrir menu de navegação">
        <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"><line x1="3" y1="6" x2="21" y2="6"></line><line x1="3" y1="12" x2="15" y2="12"></line><line x1="3" y1="18" x2="21" y2="18"></line></svg>
    </button>
    <a href="<?= APP_URL ?>/admin/dashboard.php" class="admin-mobile-header__brand">
        <img src="<?= APP_URL ?>/imagens/logo.png" alt="Portal Puxirum">
        <div>
            <span class="admin-mobile-header__title"><span style="color:var(--gold)">Puxirum</span> Admin</span>
            <span class="admin-mobile-header__page"><?= e($pageTitle ?? 'Painel') ?></span>
        </div>
    </a>
    <div style="flex:1"></div>
    <a href="<?= APP_URL ?>/" target="_blank" rel="noopener" class="admin-mobile-header__action" title="Ver site público">
        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="M18 13v6a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V8a2 2 0 0 1 2-2h6"></path><polyline points="15 3 21 3 21 9"></polyline><line x1="10" y1="14" x2="21" y2="3"></line></svg>
    </a>
    <a href="<?= APP_URL ?>/admin/change-password.php" class="admin-mobile-header__action" title="Meus Dados & Senha">
        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"></path><circle cx="12" cy="7" r="4"></circle></svg>
    </a>
    <a href="<?= APP_URL ?>/admin/logout.php" class="admin-mobile-header__action admin-mobile-header__action--danger" title="Sair">
        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"></path><polyline points="16 17 21 12 16 7"></polyline><line x1="21" y1="12" x2="9" y2="12"></line></svg>
    </a>
</header>
<div class="admin-sidebar-overlay" data-admin-sidebar-overlay></div>
<script>
(function() {
    if (localStorage.getItem('puxirum_sidebar_collapsed') === '1' && window.innerWidth > 1024) {
        document.documentElement.classList.add('sidebar-is-collapsed');
    }
    function hideTransition() {
        var pt = document.getElementById('pageTransition');
        if (pt) {
            pt.classList.remove('page-transition--active');
        }
    }
    window.addEventListener('pageshow', hideTransition);
    window.addEventListener('load', hideTransition);
    document.addEventListener('DOMContentLoaded', hideTransition);
    hideTransition();

    window.addEventListener('beforeunload', function() {
        var pt = document.getElementById('pageTransition');
        if (pt) {
            pt.classList.add('page-transition--active');
            setTimeout(hideTransition, 800);
        }
    });
})();
</script>
