<?php
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../config/app.php';
require_once __DIR__ . '/../../includes/helpers.php';

$pageTitle = 'Materiais';

$type     = $_GET['type'] ?? '';
$courseId = (int)($_GET['course_id'] ?? 0);

$where   = [];
$params  = [];
$where[] = '1=1';

if ($type) {
    $where[] = 'm.type = ?';
    $params[] = $type;
}
if ($courseId) {
    $where[] = 'm.course_id = ?';
    $params[] = $courseId;
}

$whereClause = implode(' AND ', $where);

$stmt = db()->prepare("SELECT m.*, c.title AS course_title, med.path AS file_path, med.original_name FROM materials m LEFT JOIN courses c ON c.id = m.course_id LEFT JOIN media med ON med.id = m.file_id WHERE $whereClause ORDER BY m.featured DESC, m.created_at DESC");
$stmt->execute($params);
$materials = $stmt->fetchAll();

$stmt = db()->query('SELECT id, title FROM courses ORDER BY title');
$allCourses = $stmt->fetchAll();

require_once __DIR__ . '/../../includes/header.php';
?>

<section class="page-header">
  <div class="container">
    <div class="page-header__breadcrumb">
      <a href="<?= APP_URL ?>">Início</a>
      <span>/</span>
      <span>Materiais</span>
    </div>
    <h1 class="page-header__title">Materiais</h1>
  </div>
</section>

<section class="section">
  <div class="container">
    <form method="GET" class="filters animate">
      <select name="type" class="filters__select">
        <option value="">Todos os tipos</option>
        <option value="apostila" <?= $type === 'apostila' ? 'selected' : '' ?>>Apostila</option>
        <option value="slides" <?= $type === 'slides' ? 'selected' : '' ?>>Slides</option>
        <option value="exercicios" <?= $type === 'exercicios' ? 'selected' : '' ?>>Exercícios</option>
        <option value="manual" <?= $type === 'manual' ? 'selected' : '' ?>>Manual</option>
        <option value="outro" <?= $type === 'outro' ? 'selected' : '' ?>>Outro</option>
      </select>
      <select name="course_id" class="filters__select">
        <option value="">Todos os cursos</option>
        <?php foreach ($allCourses as $c): ?>
        <option value="<?= $c['id'] ?>" <?= $courseId === (int)$c['id'] ? 'selected' : '' ?>><?= e($c['title']) ?></option>
        <?php endforeach; ?>
      </select>
      <button type="submit" class="btn btn--primary btn--sm">Filtrar</button>
      <?php if ($type || $courseId): ?>
      <a href="materiais.php" class="btn btn--ghost btn--sm">Limpar</a>
      <?php endif; ?>
    </form>

    <?php if ($materials): ?>
    <div class="cards-grid">
      <?php foreach ($materials as $i => $m): ?>
      <div class="card animate animate--visible-delay-<?= min($i % 3 + 1, 5) ?>" style="text-align:center">
        <div class="card__body" style="align-items:center;display:flex;flex-direction:column;padding:32px 24px 24px">
          <span class="card__tag card__tag--material" style="margin-bottom:12px"><?= e($m['type']) ?></span>
          <h3 class="card__title" style="margin-bottom:16px"><?= e($m['title']) ?></h3>
          <div style="width:64px;height:64px;background:#fce4d6;border-radius:12px;display:flex;align-items:center;justify-content:center;margin-bottom:20px;color:#c4380a;flex-shrink:0">
            <svg width="32" height="32" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><polyline points="14 2 14 8 20 8"/><line x1="16" y1="13" x2="8" y2="13"/><line x1="16" y1="17" x2="8" y2="17"/><polyline points="10 9 9 9 8 9"/></svg>
          </div>
          <?php if ($m['course_title']): ?>
            <p style="font-size:.78rem;color:var(--text-muted);margin-bottom:8px"><?= icon('book', 12) ?> <?= e($m['course_title']) ?></p>
          <?php endif; ?>
          <div style="margin-top:auto;width:100%">
            <?php if ($m['file_path']): ?>
              <a href="<?= imagem($m['file_path']) ?>" download="<?= e($m['original_name'] ?? '') ?>" class="btn btn--gold btn--sm" style="width:100%;justify-content:center"><?= icon('download', 16) ?> Download</a>
            <?php else: ?>
              <span style="color:var(--text-muted);font-size:.85rem">Indisponível</span>
            <?php endif; ?>
          </div>
        </div>
      </div>
      <?php endforeach; ?>
    </div>
    <?php else: ?>
    <div style="text-align:center;padding:80px 0;color:var(--text-muted)">
      <div style="margin-bottom:16px;display:flex;justify-content:center"><?= icon('folder', 48) ?></div>
      <p style="font-size:1.1rem">Nenhum material encontrado.</p>
    </div>
    <?php endif; ?>
  </div>
</section>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>
