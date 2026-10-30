<?php
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../config/app.php';
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/helpers.php';
requirePermission('courses');

$db = db();

$courses = $db->query("
    SELECT c.id, c.title, c.slug, c.status, c.type, c.level, m.path AS thumb_path,
           (SELECT COUNT(*) FROM modules md WHERE md.course_id = c.id) AS mod_count,
           (SELECT COUNT(*) FROM lessons l JOIN modules md ON md.id = l.module_id WHERE md.course_id = c.id) AS les_count,
           (SELECT COUNT(*) FROM materials mat WHERE mat.course_id = c.id) AS mat_count,
           (SELECT COUNT(*) FROM enrollments e WHERE e.course_id = c.id) AS enr_count
    FROM courses c
    LEFT JOIN media m ON m.id = c.thumbnail_id
    ORDER BY c.created_at DESC
")->fetchAll();

$totalModules   = array_sum(array_map(fn($c) => (int)$c['mod_count'], $courses));
$totalLessons   = array_sum(array_map(fn($c) => (int)$c['les_count'], $courses));
$totalMaterials = array_sum(array_map(fn($c) => (int)$c['mat_count'], $courses));

$pageTitle = 'Builder de Cursos';
require_once __DIR__ . '/../../includes/header_admin.php';
?>

<div class="admin-wrapper">
    <?php require_once __DIR__ . '/../includes/sidebar.php'; ?>
    <main class="admin-main">
        <div class="admin-main__header">
            <div>
                <h1 class="admin-main__title"><?= icon('layers', 26) ?> Builder de Cursos & Aulas</h1>
                <p class="admin-main__subtitle">Estruture a trilha pedagógica de cada curso: organize módulos, videoaulas e materiais de apoio.</p>
            </div>
            <div style="display:flex;gap:10px;flex-wrap:wrap">
                <a href="courses.php" class="btn btn--outline btn--sm"><?= icon('graduation-cap', 16) ?> Ver Catálogo</a>
                <a href="course-form.php" class="btn btn--primary"><?= icon('plus', 18) ?> Novo Curso</a>
            </div>
        </div>

        <div class="admin-kpi-strip">
            <div class="admin-kpi-card">
                <div class="admin-kpi-card__icon"><?= icon('graduation-cap', 24) ?></div>
                <div>
                    <div class="admin-kpi-card__val"><?= count($courses) ?></div>
                    <div class="admin-kpi-card__label">Cursos Estruturados</div>
                </div>
            </div>
            <div class="admin-kpi-card">
                <div class="admin-kpi-card__icon admin-kpi-card__icon--gold"><?= icon('layers', 24) ?></div>
                <div>
                    <div class="admin-kpi-card__val"><?= $totalModules ?></div>
                    <div class="admin-kpi-card__label">Módulos Criados</div>
                </div>
            </div>
            <div class="admin-kpi-card">
                <div class="admin-kpi-card__icon admin-kpi-card__icon--blue"><?= icon('play-circle', 24) ?></div>
                <div>
                    <div class="admin-kpi-card__val"><?= $totalLessons ?></div>
                    <div class="admin-kpi-card__label">Aulas Publicadas</div>
                </div>
            </div>
            <div class="admin-kpi-card">
                <div class="admin-kpi-card__icon admin-kpi-card__icon--purple"><?= icon('book', 24) ?></div>
                <div>
                    <div class="admin-kpi-card__val"><?= $totalMaterials ?></div>
                    <div class="admin-kpi-card__label">Materiais Anexados</div>
                </div>
            </div>
        </div>

        <?php if (empty($courses)): ?>
            <div class="admin-card animate" style="padding: 64px 32px; text-align: center;">
                <div style="color:var(--gold); margin-bottom:18px"><?= icon('layers', 56) ?></div>
                <h2 style="color:var(--brown-dark); margin-bottom:10px; font-family:var(--font-title)">Nenhum curso cadastrado ainda</h2>
                <p style="color:var(--admin-text-muted); max-width:440px; margin:0 auto 28px">Crie primeiro um curso no catálogo para estruturar seus módulos, videoaulas e apostilas.</p>
                <a href="course-form.php" class="btn btn--primary"><?= icon('plus', 18) ?> Criar Primeiro Curso</a>
            </div>
        <?php else: ?>
            <div class="course-builder-grid">
                <?php foreach ($courses as $c): ?>
                    <div class="course-builder-card animate">
                        <div class="course-builder-card__banner">
                            <?php if (!empty($c['thumb_path']) && imagemExiste($c['thumb_path'])): ?>
                                <img src="<?= e(imagem($c['thumb_path'])) ?>" alt="<?= e($c['title']) ?>" loading="lazy">
                            <?php endif; ?>
                            <div class="course-builder-card__badges">
                                <span class="badge badge--gold"><?= e(ucfirst($c['type'] ?? 'online')) ?> · <?= e(ucfirst($c['level'] ?? 'básico')) ?></span>
                                <?= statusLabel($c['status']) ?>
                            </div>
                        </div>

                        <div class="course-builder-card__body">
                            <div>
                                <h3 class="course-builder-card__title"><?= e($c['title']) ?></h3>
                                <div style="font-size:.78rem;color:var(--admin-text-muted)">
                                    <?= (int)$c['enr_count'] ?> aluno(s) matriculado(s)
                                </div>
                            </div>

                            <div class="course-builder-card__metrics">
                                <div>
                                    <div class="course-builder-card__metric-val"><?= (int)$c['mod_count'] ?></div>
                                    <div class="course-builder-card__metric-lbl">Módulos</div>
                                </div>
                                <div>
                                    <div class="course-builder-card__metric-val"><?= (int)$c['les_count'] ?></div>
                                    <div class="course-builder-card__metric-lbl">Aulas</div>
                                </div>
                                <div>
                                    <div class="course-builder-card__metric-val"><?= (int)$c['mat_count'] ?></div>
                                    <div class="course-builder-card__metric-lbl">Materiais</div>
                                </div>
                            </div>

                            <div class="course-builder-card__actions">
                                <a href="course-content.php?id=<?= $c['id'] ?>" class="btn btn--primary" style="flex:1;justify-content:center">
                                    <?= icon('layers', 17) ?> Gerenciar Aulas
                                </a>
                                <a href="course-students.php?id=<?= $c['id'] ?>" class="btn btn--outline btn--sm" title="Alunos Matriculados" style="padding:11px 13px">
                                    <?= icon('users', 16) ?>
                                </a>
                                <a href="course-form.php?id=<?= $c['id'] ?>" class="btn btn--outline btn--sm" title="Configurações do Curso" style="padding:11px 13px">
                                    <?= icon('edit', 16) ?>
                                </a>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </main>
</div>

<?php require_once __DIR__ . '/../../includes/footer_admin.php'; ?>
