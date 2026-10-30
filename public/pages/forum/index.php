<?php
require_once __DIR__ . '/../../../includes/bootstrap.php';

$db = db();
$userId = $_SESSION['user_id'] ?? 0;

if (!$auth->isUserLoggedIn() && !isset($_SESSION['teacher_id'])) {
    redirect(APP_URL . '/pages/auth/login.php?redirect=' . urlencode($_SERVER['REQUEST_URI']));
}

// Auto-migration: add teacher columns to forum tables
try {
    $db->query("SELECT directed_to_teacher_id FROM forum_topics LIMIT 1");
} catch (PDOException $e) {
    $db->exec("ALTER TABLE forum_topics ADD COLUMN directed_to_teacher_id INT UNSIGNED DEFAULT NULL AFTER user_id, ADD KEY idx_ft_teacher (directed_to_teacher_id)");
}
try {
    $db->query("SELECT teacher_id FROM forum_posts LIMIT 1");
} catch (PDOException $e) {
    $db->exec("ALTER TABLE forum_posts ADD COLUMN teacher_id INT UNSIGNED DEFAULT NULL AFTER user_id, ADD KEY idx_fp_teacher (teacher_id)");
}

$courseId = isset($_GET['course_id']) ? (int)$_GET['course_id'] : 0;

if ($courseId) {
    // Check if category exists for this course
    $catStmt = $db->prepare("SELECT id FROM forum_categories WHERE course_id = ?");
    $catStmt->execute([$courseId]);
    $catExists = $catStmt->fetch();
    if (!$catExists) {
        // Fetch course title to use as category title
        $cStmt = $db->prepare("SELECT title, description FROM courses WHERE id = ?");
        $cStmt->execute([$courseId]);
        $courseData = $cStmt->fetch();
        if ($courseData) {
            $db->prepare("INSERT INTO forum_categories (course_id, title, description) VALUES (?, ?, ?)")
               ->execute([$courseId, 'Fórum: ' . $courseData['title'], 'Espaço para dúvidas e debates sobre o curso ' . $courseData['title']]);
        }
    }
}

// Get categories (general + per course)
$whereClause = '1=1';
$params = [];
if ($courseId) {
    $whereClause = 'fc.course_id = ?';
    $params[] = $courseId;
}

$categoriesStmt = $db->prepare("
  SELECT fc.*, 
    (SELECT COUNT(*) FROM forum_topics WHERE category_id = fc.id) AS topic_count,
    (SELECT COUNT(*) FROM forum_posts fp JOIN forum_topics ft ON ft.id = fp.topic_id WHERE ft.category_id = fc.id) AS post_count,
    (SELECT ft2.title FROM forum_topics ft2 WHERE ft2.category_id = fc.id ORDER BY ft2.last_post_at DESC LIMIT 1) AS last_topic,
    (SELECT MAX(ft3.last_post_at) FROM forum_topics ft3 WHERE ft3.category_id = fc.id) AS last_post_at
  FROM forum_categories fc
  WHERE $whereClause
  ORDER BY fc.sort_order ASC, fc.title ASC
");
$categoriesStmt->execute($params);
$categories = $categoriesStmt->fetchAll();

$pageTitle = 'Fórum';
require_once __DIR__ . '/../../../includes/header.php';
?>

<section class="section">
  <div class="container" style="max-width:960px">
    <div class="forum-header">
      <div>
        <h1 class="forum-header__title"><?= icon('message-circle', 28) ?> Fórum</h1>
        <p style="color:var(--text-muted);margin-top:4px">Tire dúvidas e compartilhe conhecimento com a comunidade</p>
      </div>
      <?php if ($auth->isUserLoggedIn()): ?>
        <a href="new-topic.php" class="btn btn--primary"><?= icon('plus', 16) ?> Novo Tópico</a>
      <?php endif; ?>
    </div>

    <?php if (empty($categories)): ?>
      <div class="empty-state animate">
        <div class="empty-state__icon"><?= icon('message-circle', 48) ?></div>
        <h3 class="empty-state__title">Nenhuma categoria ainda</h3>
        <p class="empty-state__text">Os fóruns serão organizados por curso em breve.</p>
      </div>
    <?php else: ?>
      <?php foreach ($categories as $cat): ?>
        <?php
        $courseTeachers = [];
        if (!empty($cat['course_id'])) {
            $tStmt = $db->prepare("SELECT t.name FROM course_teachers ct JOIN teachers t ON t.id = ct.teacher_id WHERE ct.course_id = ?");
            $tStmt->execute([$cat['course_id']]);
            $courseTeachers = $tStmt->fetchAll(PDO::FETCH_COLUMN);
        }
        ?>
        <div class="forum-category animate">
          <div class="forum-category__header">
            <div class="forum-category__title"><?= e($cat['title']) ?></div>
            <span style="font-size:.8rem;color:var(--text-muted)">
              <?= (int)$cat['topic_count'] ?> tópicos · <?= (int)$cat['post_count'] ?> respostas
            </span>
          </div>
          <?php if (!empty($courseTeachers)): ?>
            <div style="padding:8px 16px;font-size:.85rem;border-bottom:1px solid var(--border-color);display:flex;justify-content:space-between;align-items:center">
              <span style="color:var(--text-muted)">
                <?= icon('graduation-cap', 14) ?> Professores: <?= e(implode(', ', $courseTeachers)) ?>
              </span>
              <?php if ($auth->isUserLoggedIn()): ?>
                <a href="new-topic.php?category_id=<?= $cat['id'] ?>" class="btn btn--primary btn--sm" style="font-size:.8rem">
                  <?= icon('message-square', 14) ?> Perguntar ao Professor
                </a>
              <?php endif; ?>
            </div>
          <?php endif; ?>
          <?php
          $topics = $db->prepare("
            SELECT ft.*, u.name AS author_name,
              (SELECT COUNT(*) FROM forum_posts WHERE topic_id = ft.id) AS reply_count
            FROM forum_topics ft
            LEFT JOIN users u ON u.id = ft.user_id
            WHERE ft.category_id = ?
            ORDER BY ft.pinned DESC, ft.last_post_at DESC, ft.created_at DESC
            LIMIT 10
          ");
          $topics->execute([$cat['id']]);
          $topics = $topics->fetchAll();
          ?>
          <?php if (empty($topics)): ?>
            <div style="padding:24px;text-align:center;font-size:.9rem;color:var(--text-muted)">
              Nenhum tópico ainda. Seja o primeiro!
            </div>
          <?php else: ?>
            <?php foreach ($topics as $t): ?>
              <div class="forum-topic">
                <div class="forum-topic__icon <?= $t['pinned'] ? 'pinned' : '' ?>">
                  <?= $t['pinned'] ? icon('zap', 18) : icon('message-circle', 18) ?>
                </div>
                <div class="forum-topic__info">
                  <div class="forum-topic__title">
                    <a href="topic.php?id=<?= $t['id'] ?>"><?= e($t['title']) ?></a>
                    <?php if ($t['pinned']): ?>
                      <span class="forum-topic__badge">Fixado</span>
                    <?php endif; ?>
                  </div>
                  <div class="forum-topic__meta">
                    <span>Por <?= e($t['author_name'] ?? 'Usuário removido') ?></span>
                    <span><?= formatDate($t['created_at'], 'd/m/Y') ?></span>
                  </div>
                </div>
                <div class="forum-topic__stats">
                  <div><?= (int)$t['reply_count'] ?> respostas</div>
                  <div><?= (int)$t['views'] ?> visualizações</div>
                </div>
              </div>
            <?php endforeach; ?>
          <?php endif; ?>
        </div>
      <?php endforeach; ?>
    <?php endif; ?>
  </div>
</section>

<?php require_once __DIR__ . '/../../../includes/footer.php'; ?>
