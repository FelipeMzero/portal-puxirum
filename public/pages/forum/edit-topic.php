<?php
require_once __DIR__ . '/../../../includes/bootstrap.php';

$db = db();
$topicId = (int)($_GET['id'] ?? 0);
$userId = $_SESSION['user_id'] ?? 0;
$error = null;

if (!$auth->isUserLoggedIn()) {
    redirect(APP_URL . '/pages/auth/login.php');
}

$topic = $db->prepare("SELECT * FROM forum_topics WHERE id = ?");
$topic->execute([$topicId]);
$topic = $topic->fetch();

if (!$topic || $topic['user_id'] != $userId) {
    redirect('index.php');
}

$categories = $db->query("SELECT id, title FROM forum_categories ORDER BY sort_order ASC, title ASC")->fetchAll();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifyCsrf($_POST['csrf_token'] ?? '')) {
        $error = 'Token inválido.';
    } else {
        $categoryId = (int)($_POST['category_id'] ?? 0);
        $title = trim($_POST['title'] ?? '');
        $content = trim($_POST['content'] ?? '');

        if (!$categoryId || !$title || !$content) {
            $error = 'Preencha todos os campos.';
        } else {
            $db->prepare("UPDATE forum_topics SET category_id = ?, title = ?, content = ? WHERE id = ?")
               ->execute([$categoryId, $title, $content, $topicId]);
            redirect("topic.php?id=$topicId");
        }
    }
}

$pageTitle = 'Editar Tópico';
require_once __DIR__ . '/../../../includes/header.php';
?>

<section class="section">
  <div class="container" style="max-width:800px">
    <div style="margin-bottom:24px">
      <a href="topic.php?id=<?= $topicId ?>" style="color:var(--text-muted);font-size:.9rem"><?= icon('arrow-left', 14) ?> Voltar ao tópico</a>
    </div>

    <div class="forum-form">
      <h1 class="forum-form__title" style="font-family:var(--font-title);font-size:1.5rem;margin-bottom:24px"><?= icon('edit', 22) ?> Editar Tópico</h1>

      <?php if ($error): ?>
        <div class="alert alert--danger"><?= e($error) ?></div>
      <?php endif; ?>

      <form method="POST">
        <input type="hidden" name="csrf_token" value="<?= csrfToken() ?>">

        <div class="form-group">
          <label for="category_id">Categoria</label>
          <select name="category_id" id="category_id" class="form-control" required>
            <option value="">Selecione...</option>
            <?php foreach ($categories as $cat): ?>
              <option value="<?= $cat['id'] ?>" <?= $cat['id'] == $topic['category_id'] ? 'selected' : '' ?>><?= e($cat['title']) ?></option>
            <?php endforeach; ?>
          </select>
        </div>

        <div class="form-group">
          <label for="title">Título</label>
          <input type="text" name="title" id="title" class="form-control" required value="<?= e($topic['title']) ?>" maxlength="200">
        </div>

        <div class="form-group">
          <label for="content">Conteúdo</label>
          <textarea name="content" id="content" class="form-control" rows="10" required><?= e($topic['content']) ?></textarea>
        </div>

        <button type="submit" class="btn btn--primary"><?= icon('save', 16) ?> Salvar Alterações</button>
        <a href="topic.php?id=<?= $topicId ?>" class="btn btn--outline" style="margin-left:8px">Cancelar</a>
      </form>
    </div>
  </div>
</section>

<?php require_once __DIR__ . '/../../../includes/footer.php'; ?>
