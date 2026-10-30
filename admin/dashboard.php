<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/helpers.php';
requireAuth();

$db = db();

$totalPosts        = (int) $db->query('SELECT COUNT(*) FROM posts')->fetchColumn();
$publishedPosts    = (int) $db->query('SELECT COUNT(*) FROM posts WHERE published = 1')->fetchColumn();
$totalCourses      = (int) $db->query('SELECT COUNT(*) FROM courses')->fetchColumn();
$openCourses       = (int) $db->query("SELECT COUNT(*) FROM courses WHERE status IN ('inscricoes_abertas', 'em_andamento')")->fetchColumn();
$totalEnrollments  = (int) $db->query('SELECT COUNT(*) FROM enrollments')->fetchColumn();
$totalMaterials    = (int) $db->query('SELECT COUNT(*) FROM materials')->fetchColumn();
$totalMessages     = (int) $db->query('SELECT COUNT(*) FROM contacts')->fetchColumn();
$unreadMessages    = (int) $db->query('SELECT COUNT(*) FROM contacts WHERE read_at IS NULL')->fetchColumn();
$totalUsers        = (int) $db->query('SELECT COUNT(*) FROM users WHERE deleted_at IS NULL')->fetchColumn();
$totalCertificates = (int) $db->query('SELECT COUNT(*) FROM certificates')->fetchColumn();

$forumTotal = 0;
$forumPending = 0;
try {
    $forumTotal = (int) $db->query('SELECT COUNT(*) FROM forum_topics')->fetchColumn();
    $forumPending = (int) $db->query('SELECT COUNT(*) FROM forum_topics ft WHERE NOT EXISTS (SELECT 1 FROM forum_posts fp WHERE fp.topic_id = ft.id AND fp.is_solution = 1)')->fetchColumn();
} catch (Throwable $e) {}

$recentPosts = $db->query('SELECT id, title, published, created_at FROM posts ORDER BY created_at DESC LIMIT 5')->fetchAll();
$recentCourses = $db->query('
    SELECT c.id, c.title, c.status, c.type,
           (SELECT COUNT(*) FROM modules m WHERE m.course_id = c.id) AS modules_count,
           (SELECT COUNT(*) FROM enrollments e WHERE e.course_id = c.id) AS students_count
    FROM courses c
    ORDER BY c.created_at DESC LIMIT 5
')->fetchAll();

$hour = (int)date('H');
$greeting = $hour < 12 ? 'Bom dia' : ($hour < 18 ? 'Boa tarde' : 'Boa noite');
$allowedModules = getAllowedModules();
$allCatalog = getAdminModulesCatalog();

$basePath = '';
$adminPath = '';
$pageTitle = 'Dashboard';
require_once __DIR__ . '/../includes/header_admin.php';
?>

<div class="admin-wrapper">
    <?php require_once __DIR__ . '/includes/sidebar.php'; ?>
    <main class="admin-main">
        <?php if (isset($_GET['error']) && $_GET['error'] === 'no_permission'): ?>
            <div class="alert alert--error animate" style="margin-bottom:24px">
                <?= icon('alert-triangle', 18) ?>
                <span>Você não possui permissão para acessar a função solicitada. Solicite ao Administrador o ajuste de permissões para o seu e-mail.</span>
            </div>
        <?php endif; ?>

        <!-- HERO BANNER EXECUTIVO -->
        <section class="dashboard-hero animate">
            <div class="dashboard-hero__content">
                <div class="dashboard-hero__eyebrow">
                    <span class="dashboard-hero__pulse"></span>
                    <span>Painel Unificado Puxirum • <?= isSuperAdmin() ? 'Acesso Total (Administrador)' : count($allowedModules) . ' funções habilitadas no seu e-mail' ?></span>
                </div>
                <h1 class="dashboard-hero__title"><?= $greeting ?>, <?= e($_SESSION['admin_name'] ?: 'Colaborador') ?>!</h1>
                <p class="dashboard-hero__subtitle">
                    Gerencie as ferramentas atribuídas ao e-mail <strong><?= e($_SESSION['admin_email'] ?? '') ?></strong> em um único ambiente integrado.
                </p>
                <div class="dashboard-hero__pills">
                    <?php if (isSuperAdmin()): ?>
                        <span class="dashboard-perm-pill dashboard-perm-pill--gold"><?= icon('award', 13) ?> Super Administrador (Todas as Funções)</span>
                    <?php else: ?>
                        <?php foreach ($allowedModules as $modKey): ?>
                            <?php if (isset($allCatalog[$modKey])): ?>
                                <span class="dashboard-perm-pill"><?= icon($allCatalog[$modKey]['icon'], 13) ?> <?= e($allCatalog[$modKey]['label']) ?></span>
                            <?php endif; ?>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>
            </div>
            <div class="dashboard-hero__actions">
                <?php if (hasPermission('courses')): ?>
                    <a href="<?= APP_URL ?>/admin/pages/course-builder.php" class="btn btn--gold">
                        <?= icon('layers', 18) ?> Criador de Aulas
                    </a>
                    <a href="<?= APP_URL ?>/admin/pages/course-form.php" class="btn btn--hero-glass">
                        <?= icon('plus', 18) ?> Novo Curso
                    </a>
                <?php endif; ?>
                <?php if (hasPermission('posts')): ?>
                    <a href="<?= APP_URL ?>/admin/pages/post-form.php" class="btn btn--hero-glass">
                        <?= icon('newspaper', 18) ?> Nova Notícia
                    </a>
                <?php endif; ?>
                <?php if (hasPermission('admins')): ?>
                    <a href="<?= APP_URL ?>/admin/pages/admins.php" class="btn btn--hero-glass">
                        <?= icon('user-edit', 18) ?> Acessos por E-mail
                    </a>
                <?php endif; ?>
            </div>
        </section>

        <!-- INDICADORES (KPI CARDS) -->
        <section class="stats-grid">
            <?php if (hasPermission('courses')): ?>
            <a href="<?= APP_URL ?>/admin/pages/courses.php" class="stat-card stat-card--interactive">
                <div class="stat-card__icon stat-card__icon--emerald"><?= icon('graduation-cap', 28) ?></div>
                <div class="stat-card__content">
                    <div class="stat-card__label">Cursos Cadastrados</div>
                    <div class="stat-card__value"><?= $totalCourses ?></div>
                    <div class="stat-card__meta">
                        <span class="stat-card__chip stat-card__chip--success"><?= $openCourses ?> ativos</span>
                        <span><?= $totalEnrollments ?> matrículas</span>
                    </div>
                </div>
            </a>
            <?php endif; ?>

            <?php if (hasPermission('forum')): ?>
            <a href="<?= APP_URL ?>/admin/pages/forum-questions.php" class="stat-card stat-card--interactive">
                <div class="stat-card__icon stat-card__icon--amber"><?= icon('message-square', 28) ?></div>
                <div class="stat-card__content">
                    <div class="stat-card__label">Fórum & Dúvidas</div>
                    <div class="stat-card__value"><?= $forumTotal ?></div>
                    <div class="stat-card__meta">
                        <?php if ($forumPending > 0): ?>
                            <span class="stat-card__chip stat-card__chip--warning"><?= $forumPending ?> aguardando resposta</span>
                        <?php else: ?>
                            <span class="stat-card__chip stat-card__chip--success">Tudo respondido</span>
                        <?php endif; ?>
                    </div>
                </div>
            </a>
            <?php endif; ?>

            <?php if (hasPermission('posts')): ?>
            <a href="<?= APP_URL ?>/admin/pages/posts.php" class="stat-card stat-card--interactive">
                <div class="stat-card__icon stat-card__icon--blue"><?= icon('newspaper', 28) ?></div>
                <div class="stat-card__content">
                    <div class="stat-card__label">Notícias no Portal</div>
                    <div class="stat-card__value"><?= $totalPosts ?></div>
                    <div class="stat-card__meta">
                        <span class="stat-card__chip stat-card__chip--success"><?= $publishedPosts ?> publicadas</span>
                        <span><?= max(0, $totalPosts - $publishedPosts) ?> rascunhos</span>
                    </div>
                </div>
            </a>
            <?php endif; ?>

            <?php if (hasPermission('materials')): ?>
            <a href="<?= APP_URL ?>/admin/pages/materials.php" class="stat-card stat-card--interactive">
                <div class="stat-card__icon stat-card__icon--purple"><?= icon('book', 28) ?></div>
                <div class="stat-card__content">
                    <div class="stat-card__label">Materiais Didáticos</div>
                    <div class="stat-card__value"><?= $totalMaterials ?></div>
                    <div class="stat-card__meta">
                        <span>Apostilas, slides e simulados</span>
                    </div>
                </div>
            </a>
            <?php endif; ?>

            <?php if (hasPermission('messages')): ?>
            <a href="<?= APP_URL ?>/admin/pages/messages.php" class="stat-card stat-card--interactive">
                <div class="stat-card__icon stat-card__icon--rose"><?= icon('mail', 28) ?></div>
                <div class="stat-card__content">
                    <div class="stat-card__label">Mensagens Recebidas</div>
                    <div class="stat-card__value"><?= $totalMessages ?></div>
                    <div class="stat-card__meta">
                        <?php if ($unreadMessages > 0): ?>
                            <span class="stat-card__chip stat-card__chip--danger"><?= $unreadMessages ?> não lidas</span>
                        <?php else: ?>
                            <span class="stat-card__chip stat-card__chip--success">Caixa em dia</span>
                        <?php endif; ?>
                    </div>
                </div>
            </a>
            <?php endif; ?>

            <?php if (hasPermission('users')): ?>
            <a href="<?= APP_URL ?>/admin/pages/users.php" class="stat-card stat-card--interactive">
                <div class="stat-card__icon stat-card__icon--teal"><?= icon('users', 28) ?></div>
                <div class="stat-card__content">
                    <div class="stat-card__label">Alunos Cadastrados</div>
                    <div class="stat-card__value"><?= $totalUsers ?></div>
                    <div class="stat-card__meta">
                        <span><?= $totalCertificates ?> certificados emitidos</span>
                    </div>
                </div>
            </a>
            <?php endif; ?>
        </section>

        <!-- HUB DE MÓDULOS HABILITADOS -->
        <section class="dashboard-modules-section animate">
            <div class="dashboard-section-header">
                <div>
                    <h2 class="dashboard-section-title">Central de Ferramentas Habilitadas</h2>
                    <p class="dashboard-section-subtitle">Acesso direto aos módulos liberados para a sua conta</p>
                </div>
            </div>
            <div class="dashboard-modules-grid">
                <?php if (hasPermission('courses')): ?>
                <a href="<?= APP_URL ?>/admin/pages/course-builder.php" class="module-tile module-tile--featured">
                    <div class="module-tile__icon"><?= icon('layers', 24) ?></div>
                    <div class="module-tile__body">
                        <h3>Criador de Aulas (Builder)</h3>
                        <p>Organize módulos, vídeos, textos e anexos de cada curso com ordenação arrastar e soltar.</p>
                    </div>
                    <span class="module-tile__arrow">→</span>
                </a>
                <a href="<?= APP_URL ?>/admin/pages/courses.php" class="module-tile">
                    <div class="module-tile__icon"><?= icon('graduation-cap', 24) ?></div>
                    <div class="module-tile__body">
                        <h3>Cursos, Turmas & Alunos</h3>
                        <p>Cadastre cursos, vincule professores e acompanhe matrículas e concluintes.</p>
                    </div>
                    <span class="module-tile__arrow">→</span>
                </a>
                <?php endif; ?>

                <?php if (hasPermission('forum')): ?>
                <a href="<?= APP_URL ?>/admin/pages/forum-questions.php" class="module-tile">
                    <div class="module-tile__icon"><?= icon('message-square', 24) ?></div>
                    <div class="module-tile__body">
                        <h3>Fórum & Dúvidas dos Alunos</h3>
                        <p>Responda dúvidas dos estudantes e marque soluções oficiais nos tópicos.</p>
                    </div>
                    <span class="module-tile__arrow">→</span>
                </a>
                <?php endif; ?>

                <?php if (hasPermission('posts')): ?>
                <a href="<?= APP_URL ?>/admin/pages/posts.php" class="module-tile">
                    <div class="module-tile__icon"><?= icon('newspaper', 24) ?></div>
                    <div class="module-tile__body">
                        <h3>Notícias & Publicações</h3>
                        <p>Publique matérias, eventos, galerias de fotos e novidades do Projeto Puxirum.</p>
                    </div>
                    <span class="module-tile__arrow">→</span>
                </a>
                <?php endif; ?>

                <?php if (hasPermission('media')): ?>
                <a href="<?= APP_URL ?>/admin/pages/gallery.php" class="module-tile">
                    <div class="module-tile__icon"><?= icon('image', 24) ?></div>
                    <div class="module-tile__body">
                        <h3>Galeria & Biblioteca de Fotos</h3>
                        <p>Reutilize fotos já enviadas, ajuste o enquadramento e gerencie a galeria do site.</p>
                    </div>
                    <span class="module-tile__arrow">→</span>
                </a>
                <?php endif; ?>

                <?php if (hasPermission('admins')): ?>
                <a href="<?= APP_URL ?>/admin/pages/admins.php" class="module-tile">
                    <div class="module-tile__icon"><?= icon('user-edit', 24) ?></div>
                    <div class="module-tile__body">
                        <h3>Acessos & Funções por E-mail</h3>
                        <p>Defina quais funções cada e-mail pode gerenciar (cursos, notícias, suporte, etc.).</p>
                    </div>
                    <span class="module-tile__arrow">→</span>
                </a>
                <?php endif; ?>
            </div>
        </section>

        <!-- TABELAS DE VISÃO RÁPIDA -->
        <div class="admin-dashboard-grid">
            <?php if (hasPermission('courses')): ?>
            <div class="admin-card animate">
                <div class="admin-card__header">
                    <div>
                        <h3><?= icon('graduation-cap', 18) ?> Cursos Recentes</h3>
                        <p style="margin:2px 0 0;font-size:.78rem;color:var(--admin-text-muted)">Acesso direto às aulas e detalhes</p>
                    </div>
                    <a href="<?= APP_URL ?>/admin/pages/courses.php" class="btn btn--outline btn--sm">Ver Todos</a>
                </div>
                <div class="table-responsive">
                    <table class="admin-table">
                        <thead>
                            <tr><th>Curso</th><th>Módulos / Alunos</th><th>Status</th><th>Ação</th></tr>
                        </thead>
                        <tbody>
                            <?php foreach ($recentCourses as $c): ?>
                            <tr>
                                <td>
                                    <div style="font-weight:700;color:var(--admin-text)"><?= e($c['title']) ?></div>
                                    <small style="color:var(--admin-text-muted)"><?= ucfirst($c['type'] ?? 'online') ?></small>
                                </td>
                                <td>
                                    <span style="font-size:.8rem;font-weight:600;color:var(--teal)"><?= (int)$c['modules_count'] ?> mód.</span>
                                    <span style="color:#cbd5e1;margin:0 4px">•</span>
                                    <span style="font-size:.8rem;color:var(--admin-text-muted)"><?= (int)$c['students_count'] ?> matr.</span>
                                </td>
                                <td><?= statusLabel($c['status']) ?></td>
                                <td>
                                    <div style="display:flex;gap:6px">
                                        <a href="<?= APP_URL ?>/admin/pages/course-content.php?id=<?= $c['id'] ?>" class="action-btn" title="Gerenciar Aulas"><?= icon('layers', 16) ?></a>
                                        <a href="<?= APP_URL ?>/admin/pages/course-form.php?id=<?= $c['id'] ?>" class="action-btn" title="Editar Curso"><?= icon('edit', 16) ?></a>
                                    </div>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
            <?php endif; ?>

            <?php if (hasPermission('posts')): ?>
            <div class="admin-card animate">
                <div class="admin-card__header">
                    <div>
                        <h3><?= icon('newspaper', 18) ?> Últimas Notícias</h3>
                        <p style="margin:2px 0 0;font-size:.78rem;color:var(--admin-text-muted)">Publicações recentes do portal</p>
                    </div>
                    <a href="<?= APP_URL ?>/admin/pages/posts.php" class="btn btn--outline btn--sm">Ver Todas</a>
                </div>
                <div class="table-responsive">
                    <table class="admin-table">
                        <thead>
                            <tr><th>Título</th><th>Status</th><th>Data</th><th>Ação</th></tr>
                        </thead>
                        <tbody>
                            <?php foreach ($recentPosts as $p): ?>
                            <tr>
                                <td style="font-weight:600;color:var(--admin-text)"><?= e($p['title']) ?></td>
                                <td>
                                    <span class="badge <?= $p['published'] ? 'badge--resolved' : 'badge--pending' ?>">
                                        <?= $p['published'] ? 'Publicada' : 'Rascunho' ?>
                                    </span>
                                </td>
                                <td style="white-space:nowrap"><?= formatDate($p['created_at'], 'd/m/Y') ?></td>
                                <td>
                                    <a href="<?= APP_URL ?>/admin/pages/post-form.php?id=<?= $p['id'] ?>" class="action-btn" title="Editar Notícia"><?= icon('edit', 16) ?></a>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
            <?php endif; ?>
        </div>
    </main>
</div>

<?php require_once __DIR__ . '/../includes/footer_admin.php'; ?>
