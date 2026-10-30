<?php
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../config/app.php';
require_once __DIR__ . '/../../includes/helpers.php';

$pageTitle = 'Cursos';

$search = $_GET['search'] ?? '';
$level  = $_GET['level'] ?? '';
$status = $_GET['status'] ?? '';

$where   = [];
$params  = [];
$where[] = '1=1';

if ($search) {
    $where[] = 'title LIKE ?';
    $params[] = "%$search%";
}
if ($level) {
    $where[] = 'level = ?';
    $params[] = $level;
}
if ($status) {
    $where[] = 'status = ?';
    $params[] = $status;
}

$whereClause = implode(' AND ', $where);

$stmt = db()->prepare("
    SELECT c.*, 
           m.path as thumb_path, 
           COALESCE(r.avg_rating, 0) AS avg_rating,
           (SELECT COUNT(*) FROM enrollments WHERE course_id = c.id) as enrolled_count
    FROM courses c 
    LEFT JOIN media m ON m.id = c.thumbnail_id 
    LEFT JOIN (SELECT course_id, ROUND(AVG(rating),1) AS avg_rating FROM course_ratings GROUP BY course_id) r ON r.course_id = c.id 
    WHERE $whereClause 
    ORDER BY featured DESC, created_at DESC
");
$stmt->execute($params);
$courses = $stmt->fetchAll();

require_once __DIR__ . '/../../includes/header.php';
?>

<section class="page-header">
  <div class="container">
    <div class="page-header__breadcrumb">
      <a href="<?= APP_URL ?>">Início</a>
      <span>/</span>
      <span>Cursos</span>
    </div>
    <h1 class="page-header__title">Cursos</h1>
  </div>
</section>

<section class="section">
  <div class="container">
    <form method="GET" class="filters animate">
      <input type="text" name="search" class="filters__input" placeholder="Buscar cursos…" value="<?= e($search) ?>">
      <select name="level" class="filters__select">
        <option value="">Todos os níveis</option>
        <option value="iniciante" <?= $level === 'iniciante' ? 'selected' : '' ?>>Iniciante</option>
        <option value="intermediario" <?= $level === 'intermediario' ? 'selected' : '' ?>>Intermediário</option>
        <option value="avancado" <?= $level === 'avancado' ? 'selected' : '' ?>>Avançado</option>
      </select>
      <select name="status" class="filters__select">
        <option value="">Todos os status</option>
        <option value="inscricoes_abertas" <?= $status === 'inscricoes_abertas' ? 'selected' : '' ?>>Inscrições Abertas</option>
        <option value="em_andamento" <?= $status === 'em_andamento' ? 'selected' : '' ?>>Em Andamento</option>
        <option value="concluido" <?= $status === 'concluido' ? 'selected' : '' ?>>Concluído</option>
      </select>
      <button type="submit" class="btn btn--primary btn--sm">Filtrar</button>
      <?php if ($search || $level || $status): ?>
      <a href="cursos.php" class="btn btn--ghost btn--sm">Limpar</a>
      <?php endif; ?>
    </form>

    <?php if ($courses): ?>
    <div class="cards-grid">
      <?php foreach ($courses as $i => $c): ?>
      <div class="card animate animate--visible-delay-<?= min($i % 3 + 1, 5) ?>" style="border:none; box-shadow:0 10px 30px rgba(0,0,0,0.08); border-radius:16px; transition:transform 0.3s ease, box-shadow 0.3s ease" onmouseover="this.style.transform='translateY(-8px)'; this.style.boxShadow='0 20px 40px rgba(0,0,0,0.12)'" onmouseout="this.style.transform='translateY(0)'; this.style.boxShadow='0 10px 30px rgba(0,0,0,0.08)'">
        <div class="card__image-wrap" style="border-radius:16px 16px 0 0; position:relative">
          <?php 
          $thumb = $c['thumb_path'];
          if (empty($thumb)) {
              $legacy = 'curso-' . $c['slug'] . '.jpg';
              if (imagemExiste($legacy)) $thumb = $legacy;
          }
          ?>
          <?php if (!empty($thumb) && imagemExiste($thumb)): ?>
            <img src="<?= imagem($thumb) ?>" alt="<?= e($c['title']) ?>" class="card__image" style="transition:transform 0.5s ease">
          <?php else: ?>
            <div class="card__image" style="background:linear-gradient(135deg, var(--brown-dark), var(--brown-mid));display:flex;align-items:center;justify-content:center;color:rgba(255,255,255,.2); transition:transform 0.5s ease"><?= icon('graduation-cap', 40) ?></div>
          <?php endif; ?>
          <div style="position:absolute; top:16px; right:16px; display:flex; gap:6px; flex-direction:column; align-items:flex-end">
             <span class="badge" style="background:rgba(255,255,255,0.95); color:var(--gold); border:none; box-shadow:0 4px 10px rgba(0,0,0,0.1); font-weight:700"><?= ucfirst($c['type'] ?? 'online') ?></span>
          </div>
        </div>
        <div class="card__body" style="padding:24px 24px 16px; flex-grow:1; display:flex; flex-direction:column">
          <div style="display:flex; gap:8px; margin-bottom:12px; align-items:center">
             <span class="badge badge--gold" style="font-size:0.7rem; padding:4px 10px"><?= e($c['level']) ?></span>
             <?= statusLabel($c['status']) ?>
          </div>
          <h3 class="card__title" style="font-size:1.2rem; font-weight:700; color:var(--brown-dark); margin-bottom:12px; line-height:1.4"><?= e($c['title']) ?></h3>
          <p class="card__text" style="font-size:0.9rem; color:var(--text-muted); line-height:1.6; margin-bottom:20px; flex-grow:1; text-align:justify"><?= e(mb_substr($c['description'] ?? '', 0, 120)) ?>…</p>
          
          <div style="display:flex; align-items:center; justify-content:space-between; padding-top:16px; border-top:1px solid rgba(0,0,0,0.06); font-size:0.85rem; color:var(--text-muted)">
            <span style="display:flex; align-items:center; gap:6px">
              <?= icon('clock', 14) ?> <span style="font-weight:500"><?= (int)$c['duration_h'] ?>h</span>
            </span>
            <?php if (($c['type'] ?? 'online') === 'presencial'): ?>
            <?php $vagas_restantes = max(0, (int)$c['max_students'] - (int)$c['enrolled_count']); ?>
            <span style="display:flex; align-items:center; gap:6px">
              <?= icon('users', 14) ?> <span style="font-weight:500"><?= $vagas_restantes ?> de <?= (int)$c['max_students'] ?> vagas</span>
            </span>
            <?php endif; ?>
          </div>
        </div>
        <div class="card__footer" style="padding:0 24px 24px; background:transparent">
          <?php
          $isEnrolled = false;
          if ($auth->isUserLoggedIn()) {
              $enrolledStmt = db()->prepare("SELECT 1 FROM enrollments WHERE user_id = ? AND course_id = ?");
              $enrolledStmt->execute([$_SESSION['user_id'], $c['id']]);
              $isEnrolled = (bool)$enrolledStmt->fetch();
          }
          ?>
          
          <?php if ($isEnrolled && $c['status'] !== 'concluido'): ?>
            <div style="display:flex; gap:10px; width:100%">
              <a href="<?= APP_URL ?>/pages/aluno/player.php?course_id=<?= $c['id'] ?>" class="btn btn--gold btn--block" style="flex:1; border-radius:12px; padding:12px; font-weight:600; font-size:0.95rem; display:flex; justify-content:center; align-items:center; gap:6px"><?= icon('play', 16) ?> Assistir</a>
              <a href="<?= APP_URL ?>/pages/forum/index.php?course_id=<?= $c['id'] ?>" class="btn btn--outline btn--block" style="flex:1; border-color:var(--gold); color:var(--gold); border-radius:12px; padding:12px; font-weight:600; font-size:0.95rem; margin-top:0; display:flex; justify-content:center; align-items:center; gap:6px"><?= icon('message-circle', 16) ?> Fórum</a>
            </div>
          <?php else: ?>
            <a href="<?= cursoUrl($c) ?>" class="btn btn--primary btn--block" style="border-radius:12px; padding:14px; font-weight:700; font-size:0.95rem; text-transform:uppercase; letter-spacing:0.5px; display:flex; justify-content:center; align-items:center; gap:8px; transition:all 0.3s ease">Ver Detalhes <?= icon('chevron-right', 16) ?></a>
          <?php endif; ?>
        </div>
      </div>
      <?php endforeach; ?>
    </div>
    <?php else: ?>
    <div style="text-align:center;padding:80px 0;color:var(--text-muted)">
      <div style="margin-bottom:16px;display:flex;justify-content:center"><?= icon('search', 48) ?></div>
      <p style="font-size:1.1rem">Nenhum curso encontrado.</p>
    </div>
    <?php endif; ?>
  </div>
</section>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>
