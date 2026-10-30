<?php
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../config/app.php';
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/helpers.php';
requirePermission('forum');

$db = db();
$error = null;
$sucesso = null;

// Garante vínculo em teachers para registrar respostas no fórum
$tid = isset($_SESSION['teacher_id']) ? (int)$_SESSION['teacher_id'] : 0;
if (!$tid && !empty($_SESSION['admin_id'])) {
    $stmtAdm = $db->prepare("SELECT * FROM admin_users WHERE id = ?");
    $stmtAdm->execute([$_SESSION['admin_id']]);
    $admRow = $stmtAdm->fetch();
    if ($admRow) {
        $tid = (int)(syncAdminTeacherProfile($admRow) ?? 0);
        if ($tid) {
            $_SESSION['teacher_id'] = $tid;
        }
    }
}

try {
    $db->exec("ALTER TABLE forum_posts MODIFY user_id INT UNSIGNED DEFAULT NULL");
} catch (PDOException $e) {}

// Handle reply
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['reply_topic_id'])) {
    if (!verifyCsrf($_POST['csrf_token'] ?? '')) {
        $error = 'Token inválido.';
    } else {
        $topicId = (int)$_POST['reply_topic_id'];
        $content = trim($_POST['reply_content'] ?? '');
        if ($content) {
            $db->prepare("INSERT INTO forum_posts (topic_id, user_id, teacher_id, content) VALUES (?, NULL, ?, ?)")
               ->execute([$topicId, $tid ?: null, $content]);
            $db->prepare("UPDATE forum_topics SET last_post_at = NOW() WHERE id = ?")->execute([$topicId]);
            logActivity('responder_forum', "Respondeu tópico #$topicId");
            $sucesso = 'Sua orientação foi publicada no fórum com sucesso!';
        }
    }
}

$courseFilter = isset($_GET['course_id']) ? (int)$_GET['course_id'] : 0;
$statusFilter = $_GET['status'] ?? 'all';
$isSuper = ($_SESSION['admin_role'] ?? '') === 'superadmin' || in_array('*', getAllowedModules(), true);

$courseIds = [];
if (!$isSuper && $tid > 0) {
    $stmt = $db->prepare("SELECT course_id FROM course_teachers WHERE teacher_id = ?");
    $stmt->execute([$tid]);
    $courseIds = $stmt->fetchAll(PDO::FETCH_COLUMN);
    $stmt = $db->prepare("SELECT id FROM courses WHERE teacher_id = ?");
    $stmt->execute([$tid]);
    $courseIds = array_unique(array_merge($courseIds, $stmt->fetchAll(PDO::FETCH_COLUMN)));
}

$whereSql = "WHERE 1=1";
$params = [];

if ($courseFilter > 0) {
    $whereSql .= " AND fc.course_id = ?";
    $params[] = $courseFilter;
} elseif (!empty($courseIds)) {
    $placeholders = implode(',', array_fill(0, count($courseIds), '?'));
    $whereSql .= " AND (fc.course_id IN ($placeholders) OR ft.directed_to_teacher_id = ?)";
    $params = array_merge($params, $courseIds, [$tid]);
}

$stmtQ = $db->prepare("
    SELECT ft.id, ft.title, ft.content, ft.created_at, ft.last_post_at,
        u.name AS student_name,
        fc.title AS category_title,
        t.name AS directed_teacher_name,
        (SELECT COUNT(*) FROM forum_posts fp2 WHERE fp2.topic_id = ft.id AND fp2.teacher_id IS NOT NULL) AS teacher_reply_count,
        (SELECT COUNT(*) FROM forum_posts fp3 WHERE fp3.topic_id = ft.id) AS total_replies
    FROM forum_topics ft
    LEFT JOIN users u ON u.id = ft.user_id
    LEFT JOIN forum_categories fc ON fc.id = ft.category_id
    LEFT JOIN teachers t ON t.id = ft.directed_to_teacher_id
    $whereSql
    ORDER BY teacher_reply_count ASC, COALESCE(ft.last_post_at, ft.created_at) DESC
    LIMIT 80
");
$stmtQ->execute($params);
$allQuestions = $stmtQ->fetchAll();

$unansweredCount = count(array_filter($allQuestions, fn($q) => (int)$q['teacher_reply_count'] === 0));
$answeredCount   = count($allQuestions) - $unansweredCount;

if ($statusFilter === 'pending') {
    $directedQuestions = array_values(array_filter($allQuestions, fn($q) => (int)$q['teacher_reply_count'] === 0));
} elseif ($statusFilter === 'answered') {
    $directedQuestions = array_values(array_filter($allQuestions, fn($q) => (int)$q['teacher_reply_count'] > 0));
} else {
    $directedQuestions = $allQuestions;
}

$allCourses = $db->query("SELECT id, title FROM courses ORDER BY title ASC")->fetchAll();

$pageTitle = 'Fórum & Dúvidas dos Alunos';
require_once __DIR__ . '/../../includes/header_admin.php';
?>
<div class="admin-wrapper">
    <?php require_once __DIR__ . '/../includes/sidebar.php'; ?>
    <main class="admin-main">
        <div class="admin-main__header">
            <div>
                <h1 class="admin-main__title"><?= icon('message-square', 26) ?> Fórum & Dúvidas dos Alunos</h1>
                <p class="admin-main__subtitle">Acompanhe e responda às perguntas enviadas pelos estudantes nas turmas e comunidades.</p>
            </div>
            <form method="GET" style="display:flex;gap:10px;align-items:center;flex-wrap:wrap">
                <input type="hidden" name="status" value="<?= e($statusFilter) ?>">
                <select name="course_id" class="form__select" onchange="this.form.submit()" style="min-width:240px">
                    <option value="0">— Todos os Cursos / Comunidade —</option>
                    <?php foreach ($allCourses as $c): ?>
                        <option value="<?= $c['id'] ?>" <?= $courseFilter === (int)$c['id'] ? 'selected' : '' ?>><?= e($c['title']) ?></option>
                    <?php endforeach; ?>
                </select>
            </form>
        </div>

        <div class="admin-kpi-strip">
            <a href="?course_id=<?= $courseFilter ?>&status=all" class="admin-kpi-card" style="<?= $statusFilter === 'all' ? 'border-color:var(--gold);background:#fffdf5' : '' ?>">
                <div class="admin-kpi-card__icon"><?= icon('message-square', 24) ?></div>
                <div>
                    <div class="admin-kpi-card__val"><?= count($allQuestions) ?></div>
                    <div class="admin-kpi-card__label">Total de Tópicos</div>
                </div>
            </a>
            <a href="?course_id=<?= $courseFilter ?>&status=pending" class="admin-kpi-card" style="<?= $statusFilter === 'pending' ? 'border-color:#f59e0b;background:#fffbeb' : '' ?>">
                <div class="admin-kpi-card__icon admin-kpi-card__icon--rose"><?= icon('clock', 24) ?></div>
                <div>
                    <div class="admin-kpi-card__val"><?= $unansweredCount ?></div>
                    <div class="admin-kpi-card__label">Aguardando Resposta</div>
                </div>
            </a>
            <a href="?course_id=<?= $courseFilter ?>&status=answered" class="admin-kpi-card" style="<?= $statusFilter === 'answered' ? 'border-color:#10b981;background:#f0fdf4' : '' ?>">
                <div class="admin-kpi-card__icon admin-kpi-card__icon--blue"><?= icon('check-circle', 24) ?></div>
                <div>
                    <div class="admin-kpi-card__val"><?= $answeredCount ?></div>
                    <div class="admin-kpi-card__label">Respondidos por Docente</div>
                </div>
            </a>
        </div>

        <?php if (!empty($sucesso)): ?>
            <div class="alert alert--success animate"><?= icon('check-circle', 18) ?> <?= e($sucesso) ?></div>
        <?php endif; ?>
        <?php if (!empty($error)): ?>
            <div class="alert alert--danger animate"><?= icon('alert-triangle', 18) ?> <?= e($error) ?></div>
        <?php endif; ?>

        <?php if (empty($directedQuestions)): ?>
            <div class="admin-card" style="text-align:center;padding:64px 32px">
                <div style="color:var(--gold);margin-bottom:16px"><?= icon('message-square', 52) ?></div>
                <h3 style="font-family:var(--font-title);color:var(--brown-dark);margin-bottom:8px">Nenhuma dúvida encontrada neste filtro</h3>
                <p style="color:var(--admin-text-muted);max-width:440px;margin:0 auto">Quando os alunos enviarem novas perguntas nos fóruns dos cursos, elas aparecerão aqui para orientação.</p>
            </div>
        <?php else: ?>
            <?php foreach ($directedQuestions as $q):
                $isAnswered = (int)$q['teacher_reply_count'] > 0;
                $studentName = trim($q['student_name'] ?? 'Aluno');
                $parts = preg_split('/\s+/', $studentName);
                $stInit = mb_strtoupper(mb_substr($parts[0], 0, 1) . (isset($parts[1]) ? mb_substr(end($parts), 0, 1) : ''));
            ?>
                <div class="forum-card <?= $isAnswered ? 'forum-card--answered' : 'forum-card--unanswered' ?> animate">
                    <div class="forum-card__header">
                        <div class="user-cell">
                            <div class="user-cell__avatar user-cell__avatar--round"><?= e($stInit ?: 'AL') ?></div>
                            <div class="user-cell__info">
                                <a href="<?= APP_URL ?>/pages/forum/topic.php?id=<?= $q['id'] ?>" target="_blank" rel="noopener" style="color:var(--brown-dark);font-weight:800;font-size:1.03rem;text-decoration:none;display:inline-flex;align-items:center;gap:6px">
                                    <?= e($q['title']) ?>
                                    <span style="color:var(--gold)"><?= icon('external-link', 14) ?></span>
                                </a>
                                <div style="font-size:.8rem;color:var(--admin-text-muted);margin-top:4px;display:flex;flex-wrap:wrap;gap:8px;align-items:center">
                                    <strong><?= e($studentName) ?></strong>
                                    <span>•</span>
                                    <span><?= formatDate($q['created_at'], 'd/m/Y H:i') ?></span>
                                    <?php if (!empty($q['category_title'])): ?>
                                        <span class="badge badge--info"><?= e($q['category_title']) ?></span>
                                    <?php endif; ?>
                                    <?php if (!empty($q['directed_teacher_name'])): ?>
                                        <span class="badge badge--gold">Direcionada a: <?= e($q['directed_teacher_name']) ?></span>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>

                        <div style="display:flex;align-items:center;gap:8px;flex-wrap:wrap">
                            <?php if (!$isAnswered): ?>
                                <span class="badge badge--danger"><?= icon('clock', 12) ?> Aguardando Resposta</span>
                            <?php else: ?>
                                <span class="badge badge--success"><?= icon('check-circle', 12) ?> <?= (int)$q['teacher_reply_count'] ?> resposta(s) docente</span>
                            <?php endif; ?>
                            <span class="badge badge--outline"><?= (int)$q['total_replies'] ?> interações</span>
                        </div>
                    </div>

                    <div class="forum-card__question">
                        <?= nl2br(e(mb_substr($q['content'], 0, 500))) ?>
                        <?php if (mb_strlen($q['content']) > 500): ?>...<?php endif; ?>
                    </div>

                    <form method="POST" class="forum-card__reply">
                        <input type="hidden" name="csrf_token" value="<?= csrfToken() ?>">
                        <input type="hidden" name="reply_topic_id" value="<?= $q['id'] ?>">
                        <div style="display:flex;gap:10px;align-items:flex-end;flex-wrap:wrap">
                            <div style="flex:1;min-width:240px">
                                <textarea name="reply_content" class="form__textarea" rows="2" required placeholder="Escreva sua orientação pedagógica ou resposta para <?= e($studentName) ?>..." style="min-height:64px"></textarea>
                            </div>
                            <div style="display:flex;gap:8px">
                                <a href="<?= APP_URL ?>/pages/forum/topic.php?id=<?= $q['id'] ?>" target="_blank" rel="noopener" class="btn btn--outline btn--sm" title="Abrir tópico completo no portal">
                                    <?= icon('external-link', 14) ?> Ver Tópico
                                </a>
                                <button type="submit" class="btn btn--primary btn--sm">
                                    <?= icon('send', 14) ?> Publicar Resposta
                                </button>
                            </div>
                        </div>
                    </form>
                </div>
            <?php endforeach; ?>
        <?php endif; ?>
    </main>
</div>
<?php require_once __DIR__ . '/../../includes/footer_admin.php'; ?>
