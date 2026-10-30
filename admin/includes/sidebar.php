<?php 
$currentFile = basename($_SERVER['PHP_SELF']);
$adminBase = APP_URL . '/admin/';

// Contadores rápidos para badges no menu (com fallback seguro)
$navCounts = [
    'unread_messages' => 0,
    'pending_resets'  => 0,
    'open_questions'  => 0,
];
try {
    $pdoNav = db();
    if (hasPermission('messages')) {
        $navCounts['unread_messages'] = (int)$pdoNav->query("SELECT COUNT(*) FROM contacts WHERE read_at IS NULL")->fetchColumn();
        $navCounts['pending_resets']  = (int)$pdoNav->query("SELECT COUNT(*) FROM password_reset_requests WHERE status = 'pending'")->fetchColumn();
    }
    if (hasPermission('forum')) {
        $navCounts['open_questions'] = (int)$pdoNav->query("
            SELECT COUNT(*) FROM forum_topics ft
            WHERE NOT EXISTS (SELECT 1 FROM forum_posts fp WHERE fp.topic_id = ft.id AND fp.is_solution = 1)
        ")->fetchColumn();
    }
} catch (Throwable $e) {}

$adminName = trim($_SESSION['admin_name'] ?? 'Colaborador');
$adminEmail = trim($_SESSION['admin_email'] ?? '');
$adminPhoto = trim($_SESSION['admin_photo'] ?? '');
$adminRoleLabel = isSuperAdmin() ? 'Administrador Geral' : 'Acesso Personalizado';
$initials = 'PX';
if ($adminName !== '') {
    $parts = preg_split('/\s+/', $adminName);
    $initials = mb_strtoupper(mb_substr($parts[0], 0, 1) . (isset($parts[1]) ? mb_substr(end($parts), 0, 1) : mb_substr($parts[0], 1, 1)));
}
?>
<aside class="admin-sidebar" id="adminSidebar" aria-label="Menu administrativo">
    <div class="admin-sidebar__top">
        <a href="<?= $adminBase ?>dashboard.php" class="admin-sidebar__logo" title="Ir para o Dashboard">
            <div class="admin-sidebar__logo-mark">
                <img src="<?= APP_URL ?>/imagens/logo.png" alt="Portal Puxirum">
            </div>
            <div class="admin-sidebar__logo-text">
                <span class="admin-sidebar__brand">Portal <strong>Puxirum</strong></span>
                <span class="admin-sidebar__tag">Gestão Unificada</span>
            </div>
        </a>
        <button type="button" class="admin-sidebar__collapse-btn" id="sidebarCollapseBtn" onclick="toggleDesktopSidebar()" title="Recolher / Expandir menu (Alt+M)">
            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><polyline points="15 18 9 12 15 6"></polyline></svg>
        </button>
        <button class="admin-sidebar__close" data-admin-sidebar-close aria-label="Fechar menu">&times;</button>
    </div>

    <div class="admin-sidebar__search-wrap">
        <div class="admin-sidebar__search">
            <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><circle cx="11" cy="11" r="8"></circle><line x1="21" y1="21" x2="16.65" y2="16.65"></line></svg>
            <input type="search" id="sidebarMenuSearch" placeholder="Filtrar menu... (/)" autocomplete="off" aria-label="Filtrar itens do menu">
        </div>
    </div>

    <nav class="admin-sidebar__nav" aria-label="Navegação principal">
        <!-- VISÃO GERAL -->
        <div class="admin-nav-group" data-nav-group="overview">
            <div class="admin-sidebar__nav-title">
                <span>Visão Geral</span>
            </div>
            <a href="<?= $adminBase ?>dashboard.php" data-title="Dashboard Visão Geral Início" class="admin-sidebar__link <?= $currentFile === 'dashboard.php' ? 'active' : '' ?>"<?= $currentFile === 'dashboard.php' ? ' aria-current="page"' : '' ?>>
                <span class="admin-sidebar__link-icon"><?= icon('bar-chart', 19) ?></span>
                <span class="admin-sidebar__link-label">Dashboard</span>
            </a>
            <a href="<?= APP_URL ?>/" target="_blank" rel="noopener" data-title="Ver Site Público Portal" class="admin-sidebar__link admin-sidebar__link--external">
                <span class="admin-sidebar__link-icon">
                    <svg width="19" height="19" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"></circle><line x1="2" y1="12" x2="22" y2="12"></line><path d="M12 2a15.3 15.3 0 0 1 4 10 15.3 15.3 0 0 1-4 10 15.3 15.3 0 0 1-4-10 15.3 15.3 0 0 1 4-10z"></path></svg>
                </span>
                <span class="admin-sidebar__link-label">Ver Site Público</span>
                <span class="admin-sidebar__ext-pill">↗</span>
            </a>
        </div>

        <!-- ENSINO & LMS -->
        <?php if (hasPermission('courses') || hasPermission('materials') || hasPermission('certificates') || hasPermission('documents') || hasPermission('forum')): ?>
        <div class="admin-nav-group" data-nav-group="lms">
            <button type="button" class="admin-sidebar__nav-title admin-sidebar__nav-toggle" onclick="toggleNavGroup(this)">
                <span>Ensino & LMS</span>
                <svg class="admin-nav-chevron" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"><polyline points="6 9 12 15 18 9"></polyline></svg>
            </button>
            <div class="admin-nav-group__items">
                <?php if (hasPermission('courses')): ?>
                <?php $isCoursesPage = in_array($currentFile, ['courses.php', 'course-form.php', 'course-students.php', 'enrollments.php'], true); ?>
                <a href="<?= $adminBase ?>pages/courses.php" data-title="Cursos Turmas Matrículas Alunos" class="admin-sidebar__link <?= $isCoursesPage ? 'active' : '' ?>"<?= $isCoursesPage ? ' aria-current="page"' : '' ?>>
                    <span class="admin-sidebar__link-icon"><?= icon('graduation-cap', 19) ?></span>
                    <span class="admin-sidebar__link-label">Cursos & Turmas</span>
                </a>
                <?php $isBuilderPage = in_array($currentFile, ['course-builder.php', 'course-content.php', 'material-form.php'], true); ?>
                <a href="<?= $adminBase ?>pages/course-builder.php" data-title="Builder de Aulas Módulos Vídeos Criador" class="admin-sidebar__link <?= $isBuilderPage ? 'active' : '' ?>"<?= $isBuilderPage ? ' aria-current="page"' : '' ?>>
                    <span class="admin-sidebar__link-icon"><?= icon('layers', 19) ?></span>
                    <span class="admin-sidebar__link-label">Criador de Aulas</span>
                </a>
                <?php endif; ?>

                <?php if (hasPermission('materials')): ?>
                <a href="<?= $adminBase ?>pages/materials.php" data-title="Materiais Apostilas Slides Exercícios Download" class="admin-sidebar__link <?= $currentFile === 'materials.php' ? 'active' : '' ?>"<?= $currentFile === 'materials.php' ? ' aria-current="page"' : '' ?>>
                    <span class="admin-sidebar__link-icon"><?= icon('book', 19) ?></span>
                    <span class="admin-sidebar__link-label">Materiais de Apoio</span>
                </a>
                <?php endif; ?>

                <?php if (hasPermission('forum')): ?>
                <a href="<?= $adminBase ?>pages/forum-questions.php" data-title="Fórum Dúvidas Perguntas Respostas Alunos" class="admin-sidebar__link <?= $currentFile === 'forum-questions.php' ? 'active' : '' ?>"<?= $currentFile === 'forum-questions.php' ? ' aria-current="page"' : '' ?>>
                    <span class="admin-sidebar__link-icon"><?= icon('message-square', 19) ?></span>
                    <span class="admin-sidebar__link-label">Fórum & Dúvidas</span>
                    <?php if ($navCounts['open_questions'] > 0): ?>
                        <span class="admin-sidebar__badge admin-sidebar__badge--gold" title="Tópicos aguardando solução"><?= $navCounts['open_questions'] ?></span>
                    <?php endif; ?>
                </a>
                <?php endif; ?>

                <?php if (hasPermission('certificates')): ?>
                <a href="<?= $adminBase ?>pages/certificates.php" data-title="Certificados Emissão Diplomas" class="admin-sidebar__link <?= $currentFile === 'certificates.php' ? 'active' : '' ?>"<?= $currentFile === 'certificates.php' ? ' aria-current="page"' : '' ?>>
                    <span class="admin-sidebar__link-icon"><?= icon('award', 19) ?></span>
                    <span class="admin-sidebar__link-label">Certificados</span>
                </a>
                <?php endif; ?>

                <?php if (hasPermission('documents')): ?>
                <a href="<?= $adminBase ?>pages/student-documents.php" data-title="Documentos Declarações Serviços Alunos" class="admin-sidebar__link <?= $currentFile === 'student-documents.php' ? 'active' : '' ?>"<?= $currentFile === 'student-documents.php' ? ' aria-current="page"' : '' ?>>
                    <span class="admin-sidebar__link-icon"><?= icon('file-text', 19) ?></span>
                    <span class="admin-sidebar__link-label">Documentos</span>
                </a>
                <?php endif; ?>
            </div>
        </div>
        <?php endif; ?>

        <!-- PORTAL & CONTEÚDO -->
        <?php if (hasPermission('posts') || hasPermission('media') || hasPermission('testimonials') || hasPermission('partners') || hasPermission('team')): ?>
        <div class="admin-nav-group" data-nav-group="content">
            <button type="button" class="admin-sidebar__nav-title admin-sidebar__nav-toggle" onclick="toggleNavGroup(this)">
                <span>Portal & Conteúdo</span>
                <svg class="admin-nav-chevron" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"><polyline points="6 9 12 15 18 9"></polyline></svg>
            </button>
            <div class="admin-nav-group__items">
                <?php if (hasPermission('posts')): ?>
                <a href="<?= $adminBase ?>pages/posts.php" data-title="Notícias Artigos Publicações Blog" class="admin-sidebar__link <?= in_array($currentFile, ['posts.php', 'post-form.php'], true) ? 'active' : '' ?>">
                    <span class="admin-sidebar__link-icon"><?= icon('newspaper', 19) ?></span>
                    <span class="admin-sidebar__link-label">Notícias</span>
                </a>
                <?php endif; ?>

                <?php if (hasPermission('media')): ?>
                <a href="<?= $adminBase ?>pages/gallery.php" data-title="Galeria de Fotos Imagens Eventos" class="admin-sidebar__link <?= in_array($currentFile, ['gallery.php', 'gallery-form.php'], true) ? 'active' : '' ?>">
                    <span class="admin-sidebar__link-icon"><?= icon('image', 19) ?></span>
                    <span class="admin-sidebar__link-label">Galeria de Fotos</span>
                </a>
                <a href="<?= $adminBase ?>pages/media-library.php" data-title="Biblioteca de Mídia Arquivos Fotos Vídeos" class="admin-sidebar__link <?= $currentFile === 'media-library.php' ? 'active' : '' ?>">
                    <span class="admin-sidebar__link-icon"><?= icon('folder', 19) ?></span>
                    <span class="admin-sidebar__link-label">Biblioteca de Mídia</span>
                </a>
                <?php endif; ?>

                <?php if (hasPermission('testimonials')): ?>
                <a href="<?= $adminBase ?>pages/testimonials.php" data-title="Depoimentos Relatos Avaliações" class="admin-sidebar__link <?= in_array($currentFile, ['testimonials.php', 'testimonial-form.php'], true) ? 'active' : '' ?>">
                    <span class="admin-sidebar__link-icon"><?= icon('heart', 19) ?></span>
                    <span class="admin-sidebar__link-label">Depoimentos</span>
                </a>
                <?php endif; ?>

                <?php if (hasPermission('partners')): ?>
                <a href="<?= $adminBase ?>pages/partners.php" data-title="Parceiros Instituições Logos" class="admin-sidebar__link <?= $currentFile === 'partners.php' ? 'active' : '' ?>">
                    <span class="admin-sidebar__link-icon"><?= icon('building', 19) ?></span>
                    <span class="admin-sidebar__link-label">Parceiros</span>
                </a>
                <?php endif; ?>

                <?php if (hasPermission('team')): ?>
                <a href="<?= $adminBase ?>pages/team.php" data-title="Equipe Membros Docentes Discentes Voluntários" class="admin-sidebar__link <?= $currentFile === 'team.php' ? 'active' : '' ?>">
                    <span class="admin-sidebar__link-icon"><?= icon('users', 19) ?></span>
                    <span class="admin-sidebar__link-label">Membros da Equipe</span>
                </a>
                <?php endif; ?>
            </div>
        </div>
        <?php endif; ?>

        <!-- ATENDIMENTO & SUPORTE -->
        <?php if (hasPermission('messages')): ?>
        <div class="admin-nav-group" data-nav-group="support">
            <button type="button" class="admin-sidebar__nav-title admin-sidebar__nav-toggle" onclick="toggleNavGroup(this)">
                <span>Atendimento</span>
                <svg class="admin-nav-chevron" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"><polyline points="6 9 12 15 18 9"></polyline></svg>
            </button>
            <div class="admin-nav-group__items">
                <a href="<?= $adminBase ?>pages/messages.php" data-title="Mensagens Contato Fale Conosco" class="admin-sidebar__link <?= $currentFile === 'messages.php' ? 'active' : '' ?>">
                    <span class="admin-sidebar__link-icon"><?= icon('mail', 19) ?></span>
                    <span class="admin-sidebar__link-label">Mensagens</span>
                    <?php if ($navCounts['unread_messages'] > 0): ?>
                        <span class="admin-sidebar__badge admin-sidebar__badge--danger" title="Mensagens não lidas"><?= $navCounts['unread_messages'] ?></span>
                    <?php endif; ?>
                </a>
                <a href="<?= $adminBase ?>pages/support-requests.php" data-title="Solicitações de Senha Recuperação Suporte" class="admin-sidebar__link <?= $currentFile === 'support-requests.php' ? 'active' : '' ?>">
                    <span class="admin-sidebar__link-icon"><?= icon('life-buoy', 19) ?></span>
                    <span class="admin-sidebar__link-label">Solicitações Senha</span>
                    <?php if ($navCounts['pending_resets'] > 0): ?>
                        <span class="admin-sidebar__badge admin-sidebar__badge--warning" title="Solicitações pendentes"><?= $navCounts['pending_resets'] ?></span>
                    <?php endif; ?>
                </a>
            </div>
        </div>
        <?php endif; ?>

        <!-- PESSOAS & ACESSOS -->
        <?php if (hasPermission('users') || hasPermission('admins') || hasPermission('logs')): ?>
        <div class="admin-nav-group" data-nav-group="system">
            <button type="button" class="admin-sidebar__nav-title admin-sidebar__nav-toggle" onclick="toggleNavGroup(this)">
                <span>Pessoas & Sistema</span>
                <svg class="admin-nav-chevron" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"><polyline points="6 9 12 15 18 9"></polyline></svg>
            </button>
            <div class="admin-nav-group__items">
                <?php if (hasPermission('admins')): ?>
                <a href="<?= $adminBase ?>pages/admins.php" data-title="Acessos Funções E-mails Permissões Administradores Colaboradores" class="admin-sidebar__link <?= $currentFile === 'admins.php' ? 'active' : '' ?>">
                    <span class="admin-sidebar__link-icon"><?= icon('user-edit', 19) ?></span>
                    <span class="admin-sidebar__link-label">Acessos por E-mail</span>
                </a>
                <?php endif; ?>

                <?php if (hasPermission('users')): ?>
                <a href="<?= $adminBase ?>pages/users.php" data-title="Alunos Usuários Cadastros Estudantes" class="admin-sidebar__link <?= $currentFile === 'users.php' ? 'active' : '' ?>">
                    <span class="admin-sidebar__link-icon"><?= icon('users', 19) ?></span>
                    <span class="admin-sidebar__link-label">Alunos (Usuários)</span>
                </a>
                <a href="<?= $adminBase ?>pages/teachers.php" data-title="Professores Docentes Vínculos Cursos" class="admin-sidebar__link <?= $currentFile === 'teachers.php' ? 'active' : '' ?>">
                    <span class="admin-sidebar__link-icon"><?= icon('graduation-cap', 19) ?></span>
                    <span class="admin-sidebar__link-label">Professores & Cursos</span>
                </a>
                <?php endif; ?>

                <?php if (hasPermission('logs')): ?>
                <a href="<?= $adminBase ?>pages/logs.php" data-title="Logs Auditoria Histórico Acessos Segurança" class="admin-sidebar__link <?= $currentFile === 'logs.php' ? 'active' : '' ?>">
                    <span class="admin-sidebar__link-icon"><?= icon('bar-chart', 19) ?></span>
                    <span class="admin-sidebar__link-label">Auditoria & Logs</span>
                </a>
                <?php endif; ?>
            </div>
        </div>
        <?php endif; ?>
    </nav>

    <!-- DOCK DO USUÁRIO LOGADO -->
    <div class="admin-sidebar__footer">
        <a href="<?= $adminBase ?>change-password.php" class="admin-sidebar__user" style="text-decoration:none;color:inherit;cursor:pointer" title="Clique para editar seus dados e foto">
            <div class="admin-sidebar__avatar" title="<?= e($adminName) ?>" style="overflow:hidden">
                <?php if ($adminPhoto && imagemExiste($adminPhoto)): ?>
                    <img src="<?= e(imagem($adminPhoto)) ?>" alt="<?= e($adminName) ?>" style="width:100%;height:100%;object-fit:cover;display:block">
                <?php else: ?>
                    <?= e($initials) ?>
                <?php endif; ?>
            </div>
            <div class="admin-sidebar__user-info">
                <div class="admin-sidebar__user-name" title="<?= e($adminName) ?>"><?= e($adminName) ?></div>
                <div class="admin-sidebar__user-role" title="<?= e($adminEmail) ?>"><?= e($adminEmail ?: $adminRoleLabel) ?></div>
            </div>
        </a>
        <div class="admin-sidebar__footer-actions">
            <a href="<?= $adminBase ?>change-password.php" class="admin-sidebar__footer-btn <?= $currentFile === 'change-password.php' ? 'active' : '' ?>" title="Editar Foto, Nome, WhatsApp e Senha">
                <?= icon('user', 16) ?>
                <span>Meus Dados</span>
            </a>
            <a href="<?= $adminBase ?>logout.php" class="admin-sidebar__footer-btn admin-sidebar__footer-btn--logout" title="Encerrar Sessão">
                <?= icon('log-out', 16) ?>
                <span>Sair</span>
            </a>
        </div>
    </div>
</aside>

<script>
function toggleDesktopSidebar() {
    var root = document.documentElement;
    var isCollapsed = root.classList.toggle('sidebar-is-collapsed');
    localStorage.setItem('puxirum_sidebar_collapsed', isCollapsed ? '1' : '0');
}

function toggleNavGroup(btn) {
    var group = btn.closest('.admin-nav-group');
    if (!group) return;
    group.classList.toggle('admin-nav-group--collapsed');
}

(function() {
    var sidebarNav = document.querySelector('.admin-sidebar__nav');
    if (sidebarNav) {
        var savedScroll = sessionStorage.getItem('admin_sidebar_scroll');
        if (savedScroll !== null) {
            sidebarNav.scrollTop = parseInt(savedScroll, 10);
        }
        var savePos = function() {
            sessionStorage.setItem('admin_sidebar_scroll', sidebarNav.scrollTop);
        };
        sidebarNav.addEventListener('scroll', savePos, { passive: true });
        document.querySelectorAll('.admin-sidebar a').forEach(function(link) {
            link.addEventListener('click', savePos);
        });
    }

    // Filtro de busca instantânea no menu
    var searchInput = document.getElementById('sidebarMenuSearch');
    if (searchInput) {
        searchInput.addEventListener('input', function() {
            var q = this.value.toLowerCase().trim().normalize('NFD').replace(/[\u0300-\u036f]/g, '');
            document.querySelectorAll('.admin-nav-group').forEach(function(group) {
                var visibleCount = 0;
                group.querySelectorAll('.admin-sidebar__link').forEach(function(link) {
                    var text = ((link.textContent || '') + ' ' + (link.getAttribute('data-title') || ''))
                        .toLowerCase()
                        .normalize('NFD')
                        .replace(/[\u0300-\u036f]/g, '');
                    var match = !q || text.indexOf(q) !== -1;
                    link.style.display = match ? '' : 'none';
                    if (match) visibleCount++;
                });
                if (q) {
                    group.classList.remove('admin-nav-group--collapsed');
                }
                group.style.display = visibleCount > 0 ? '' : 'none';
            });
        });

        document.addEventListener('keydown', function(e) {
            if (e.key === '/' && !['INPUT', 'TEXTAREA', 'SELECT'].includes((document.activeElement || {}).tagName)) {
                e.preventDefault();
                document.documentElement.classList.remove('sidebar-is-collapsed');
                searchInput.focus();
            } else if (e.altKey && (e.key === 'm' || e.key === 'M')) {
                e.preventDefault();
                toggleDesktopSidebar();
            }
        });
    }
})();
</script>
