<?php
require_once __DIR__ . '/../../../includes/bootstrap.php';

$db = db();
$topicId = (int)($_GET['id'] ?? 0);
$userId = $_SESSION['user_id'] ?? 0;
$error = null;

if (!$auth->isUserLoggedIn() && !isset($_SESSION['teacher_id'])) {
    redirect(APP_URL . '/pages/auth/login.php?redirect=' . urlencode($_SERVER['REQUEST_URI']));
}

$topic = $db->prepare("
  SELECT ft.*, u.name AS author_name, fc.title AS category_title,
    t.name AS directed_teacher_name
  FROM forum_topics ft
  LEFT JOIN users u ON u.id = ft.user_id
  LEFT JOIN forum_categories fc ON fc.id = ft.category_id
  LEFT JOIN teachers t ON t.id = ft.directed_to_teacher_id
  WHERE ft.id = ?
");
$topic->execute([$topicId]);
$topic = $topic->fetch();

if (!$topic) {
    redirect('index.php');
}

// Increment views
$db->prepare("UPDATE forum_topics SET views = views + 1 WHERE id = ?")->execute([$topicId]);

// Get posts
$posts = $db->prepare("
  SELECT fp.*, u.name AS author_name, t.name AS teacher_name
  FROM forum_posts fp
  LEFT JOIN users u ON u.id = fp.user_id
  LEFT JOIN teachers t ON t.id = fp.teacher_id
  WHERE fp.topic_id = ?
  ORDER BY fp.is_solution DESC, fp.created_at ASC
");
$posts->execute([$topicId]);
$posts = $posts->fetchAll();

// Delete topic
if (isset($_POST['delete_topic']) && $userId == $topic['user_id']) {
    if (!verifyCsrf($_POST['csrf_token'] ?? '')) {
        $error = 'Token inválido.';
    } else {
        $db->beginTransaction();
        $db->prepare("DELETE FROM forum_posts WHERE topic_id = ?")->execute([$topicId]);
        $db->prepare("DELETE FROM forum_topics WHERE id = ?")->execute([$topicId]);
        $db->commit();
        redirect('index.php');
    }
}

// Post reply
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['reply_content'])) {
    $isTeacher = isset($_SESSION['teacher_id']);
    if (!$auth->isUserLoggedIn() && !$isTeacher) {
        redirect(APP_URL . '/pages/auth/login.php');
    }
    if (!verifyCsrf($_POST['csrf_token'] ?? '')) {
        $error = 'Token inválido.';
    } else {
        $content = trim($_POST['reply_content'] ?? '');
        if ($content) {
            if ($isTeacher) {
                $db->prepare("INSERT INTO forum_posts (topic_id, user_id, teacher_id, content) VALUES (?, NULL, ?, ?)")
                   ->execute([$topicId, $_SESSION['teacher_id'], $content]);
            } else {
                $db->prepare("INSERT INTO forum_posts (topic_id, user_id, content) VALUES (?, ?, ?)")
                   ->execute([$topicId, $userId, $content]);
            }
            $db->prepare("UPDATE forum_topics SET last_post_at = NOW() WHERE id = ?")->execute([$topicId]);
            redirect("topic.php?id=$topicId");
        }
    }
}

// Mark as solution
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['mark_solution']) && $userId == $topic['user_id']) {
    if (!verifyCsrf($_POST['csrf_token'] ?? '')) {
        $error = 'Token inválido.';
    } else {
        $postId = (int)$_POST['mark_solution'];
        $db->prepare("UPDATE forum_posts SET is_solution = (id = ?) WHERE topic_id = ?")->execute([$postId, $topicId]);
        redirect("topic.php?id=$topicId");
    }
}

$pageTitle = $topic['title'];
require_once __DIR__ . '/../../../includes/header.php';
?>

<section class="section">
  <div class="container" style="max-width:900px">
          <div style="margin-bottom:24px;display:flex;align-items:center;justify-content:space-between">
      <a href="index.php" style="color:var(--text-muted);font-size:.9rem"><?= icon('arrow-left', 14) ?> Voltar ao Fórum</a>
      <?php if ($userId == $topic['user_id']): ?>
        <div style="display:flex;gap:8px;align-items:center">
          <a href="edit-topic.php?id=<?= $topicId ?>" class="btn btn--outline btn--sm"><?= icon('edit', 14) ?> Editar</a>
          <form method="POST" style="display:inline" onsubmit="return confirm('Tem certeza que deseja excluir este tópico? Todas as respostas serão removidas.')">
            <input type="hidden" name="csrf_token" value="<?= csrfToken() ?>">
            <input type="hidden" name="delete_topic" value="1">
            <button type="submit" class="btn btn--danger btn--sm"><?= icon('trash-2', 14) ?> Excluir</button>
          </form>
        </div>
      <?php endif; ?>
    </div>

    <div class="forum-post animate">
      <div class="forum-post__avatar"><?= strtoupper(substr($topic['author_name'] ?? '?', 0, 1)) ?></div>
      <div class="forum-post__body">
        <div class="forum-post__header">
          <div class="forum-post__author"><?= e($topic['author_name'] ?? 'Usuário removido') ?></div>
          <div class="forum-post__date"><?= formatDate($topic['created_at'], 'd/m/Y H:i') ?> · <?= e($topic['category_title']) ?></div>
        </div>
        <h1 style="font-family:var(--font-title);font-size:1.3rem;margin-bottom:12px"><?= e($topic['title']) ?></h1>
        <?php if ($topic['directed_teacher_name']): ?>
          <div style="margin-bottom:12px;font-size:.9rem;color:var(--gold)">
            <?= icon('user-check', 14) ?> Pergunta direcionada para <strong><?= e($topic['directed_teacher_name']) ?></strong>
          </div>
        <?php endif; ?>
        <div class="forum-post__content">
          <?= nl2br(e($topic['content'])) ?>
        </div>
      </div>
    </div>

    <h3 style="margin:32px 0 16px;font-family:var(--font-title)">Respostas (<?= count($posts) ?>)</h3>

    <?php foreach ($posts as $p): ?>
      <div class="forum-post <?= $p['is_solution'] ? 'forum-post--solution' : '' ?> animate">
        <div class="forum-post__avatar"><?= strtoupper(substr($p['author_name'] ?? '?', 0, 1)) ?></div>
        <div class="forum-post__body">
          <div class="forum-post__header">
            <div class="forum-post__author">
              <?php if ($p['teacher_id']): ?>
                <?= icon('graduation-cap', 14) ?> <strong><?= e($p['teacher_name'] ?? 'Professor') ?></strong>
                <span class="forum-topic__badge" style="background:var(--gold);color:#fff">Professor</span>
              <?php else: ?>
                <?= e($p['author_name'] ?? 'Usuário removido') ?>
              <?php endif; ?>
              <?php if ($p['is_solution']): ?>
                <span class="forum-topic__badge">Solução</span>
              <?php endif; ?>
            </div>
            <div style="display:flex;gap:12px;align-items:center">
              <div class="forum-post__date"><?= formatDate($p['created_at'], 'd/m/Y H:i') ?></div>
              <?php if ($userId == $topic['user_id'] && !$p['is_solution']): ?>
                <form method="POST" style="display:inline">
                  <input type="hidden" name="csrf_token" value="<?= csrfToken() ?>">
                  <input type="hidden" name="mark_solution" value="<?= $p['id'] ?>">
                  <button type="submit" class="btn btn--outline btn--sm" style="font-size:.75rem">Marcar como solução</button>
                </form>
              <?php endif; ?>
            </div>
          </div>
          <div class="forum-post__content">
            <?= nl2br(e($p['content'])) ?>
          </div>
        </div>
      </div>
    <?php endforeach; ?>

    <?php if ($auth->isUserLoggedIn() || isset($_SESSION['teacher_id'])): ?>
      <div class="forum-form">
        <h3 class="forum-form__title"><?= icon('message-circle', 18) ?> Responder</h3>
        <?php if ($error): ?>
          <div class="alert alert--danger"><?= e($error) ?></div>
        <?php endif; ?>
        <form method="POST">
          <input type="hidden" name="csrf_token" value="<?= csrfToken() ?>">
          <div class="form-group">
            <textarea name="reply_content" class="form-control" rows="5" required placeholder="Escreva sua resposta..."></textarea>
          </div>
          <button type="submit" class="btn btn--primary"><?= icon('save', 16) ?> Publicar Resposta</button>
        </form>
      </div>
    <?php else: ?>
      <div style="text-align:center;padding:32px;background:var(--bg-secondary);border-radius:var(--radius)">
        <p style="color:var(--text-muted)">Faça <a href="<?= APP_URL ?>/pages/auth/login.php" style="color:var(--gold);font-weight:600">login</a> para responder.</p>
      </div>
    <?php endif; ?>
  </div>
</section>

<?php require_once __DIR__ . '/../../../includes/footer.php'; ?>
