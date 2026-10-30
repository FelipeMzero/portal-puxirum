<?php
require_once __DIR__ . '/../../../includes/bootstrap.php';

if (!$auth->isUserLoggedIn() && !isset($_SESSION['teacher_id'])) {
    redirect(APP_URL . '/pages/auth/login.php');
}

$db = db();
$userId = $_SESSION['user_id'] ?? 0;
$error = null;

$categories = $db->query("SELECT id, title, course_id FROM forum_categories ORDER BY sort_order ASC, title ASC")->fetchAll();

// Preload teachers per course for the JS-driven teacher select
$courseTeachers = [];
$courseTeachersRaw = $db->query("
  SELECT ct.course_id, t.id AS teacher_id, t.name AS teacher_name
  FROM course_teachers ct
  JOIN teachers t ON t.id = ct.teacher_id
  ORDER BY ct.course_id, t.name
")->fetchAll();
foreach ($courseTeachersRaw as $ct) {
    $courseTeachers[$ct['course_id']][] = ['teacher_id' => $ct['teacher_id'], 'teacher_name' => $ct['teacher_name']];
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifyCsrf($_POST['csrf_token'] ?? '')) {
        $error = 'Token inválido.';
    } else {
        $categoryId = (int)($_POST['category_id'] ?? 0);
        $title = trim($_POST['title'] ?? '');
        $content = trim($_POST['content'] ?? '');
        $teacherId = !empty($_POST['directed_to_teacher_id']) ? (int)$_POST['directed_to_teacher_id'] : null;

        if (!$categoryId || !$title || !$content) {
            $error = 'Preencha todos os campos.';
        } else {
            $db->prepare("INSERT INTO forum_topics (category_id, user_id, directed_to_teacher_id, title, content, last_post_at) VALUES (?, ?, ?, ?, ?, NOW())")
               ->execute([$categoryId, $userId, $teacherId, $title, $content]);
            $topicId = $db->lastInsertId();
            redirect("topic.php?id=$topicId");
        }
    }
}

$selectedCategoryId = (int)($_GET['category_id'] ?? 0);

$pageTitle = 'Novo Tópico';
require_once __DIR__ . '/../../../includes/header.php';
?>

<section class="section">
  <div class="container container--narrow">
    <div class="auth-card animate">
      <div class="auth-card__header">
        <h1 class="auth-card__title"><?= icon('plus-circle', 24) ?> Novo Tópico</h1>
        <p class="auth-card__subtitle">Compartilhe sua dúvida ou conhecimento com a comunidade</p>
      </div>

      <?php if ($error): ?>
        <div class="alert alert--danger"><?= e($error) ?></div>
      <?php endif; ?>

      <form method="POST" class="auth-form" style="padding:0 24px 24px">
        <input type="hidden" name="csrf_token" value="<?= csrfToken() ?>">
        <div class="form-group">
          <label for="category_id">Categoria</label>
            <select name="category_id" id="category_id" class="form-control" required>
            <option value="">Selecione uma categoria</option>
            <?php foreach ($categories as $c): ?>
              <option value="<?= $c['id'] ?>" data-course-id="<?= (int)($c['course_id'] ?? 0) ?>" <?= $c['id'] === $selectedCategoryId ? 'selected' : '' ?>><?= e($c['title']) ?></option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="form-group" id="directed-teacher-group" style="display:none">
          <label for="directed_to_teacher_id">Direcionar para professor (opcional)</label>
          <select name="directed_to_teacher_id" id="directed_to_teacher_id" class="form-control">
            <option value="">Pergunta geral (qualquer um pode responder)</option>
          </select>
          <small style="color:var(--text-muted);font-size:.8rem">Selecione um professor para direcionar sua pergunta diretamente a ele.</small>
        </div>
        <div class="form-group">
          <label for="title">Título</label>
          <input type="text" name="title" id="title" class="form-control" required placeholder="Ex: Dúvida sobre o módulo de redes">
        </div>
        <div class="form-group">
          <label for="content">Conteúdo</label>
          <textarea name="content" id="content" class="form-control" rows="8" required placeholder="Descreva sua dúvida ou compartilhe seu conhecimento..."></textarea>
        </div>
        <div style="display:flex;gap:12px">
          <button type="submit" class="btn btn--primary"><?= icon('save', 16) ?> Publicar</button>
          <a href="index.php" class="btn btn--outline">Cancelar</a>
        </div>
      </form>
    </div>
  </div>
</section>

<script>
const courseTeachers = <?= json_encode($courseTeachers, JSON_UNESCAPED_UNICODE) ?>;

document.getElementById('category_id').addEventListener('change', function() {
  updateTeacherSelect(this);
});

function updateTeacherSelect(selectEl) {
  const opt = selectEl.options[selectEl.selectedIndex];
  const courseId = opt ? parseInt(opt.dataset.courseId || '0') : 0;
  const group = document.getElementById('directed-teacher-group');
  const select = document.getElementById('directed_to_teacher_id');

  // Clear existing options (keep first)
  while (select.options.length > 1) select.remove(1);

  if (courseId && courseTeachers[courseId]) {
    group.style.display = 'block';
    courseTeachers[courseId].forEach(t => {
      const optEl = document.createElement('option');
      optEl.value = t.teacher_id;
      optEl.textContent = t.teacher_name;
      select.appendChild(optEl);
    });
  } else {
    group.style.display = 'none';
    select.value = '';
  }
}

// Auto-trigger on page load if category is pre-selected
updateTeacherSelect(document.getElementById('category_id'));
</script>

<?php require_once __DIR__ . '/../../../includes/footer.php'; ?>
