<?php
require_once __DIR__ . '/../../../includes/bootstrap.php';

if (!$auth->isUserLoggedIn()) {
    redirect(APP_URL . '/pages/auth/login.php');
}

$user = $auth->getUser();

// Get enrolled courses
$db = db();
$sql = "SELECT c.*, cat.name as category_name, t.nome as turma_nome, t.code as turma_code
        FROM enrollments e 
        JOIN courses c ON c.id = e.course_id 
        LEFT JOIN categories cat ON cat.id = c.category_id
        LEFT JOIN turmas t ON t.id = e.turma_id
        WHERE e.user_id = ? AND c.status != 'concluido'
        ORDER BY e.created_at DESC";
$stmt = $db->prepare($sql);
$stmt->execute([$user['id']]);
$myCourses = $stmt->fetchAll();

// Get user's ratings for enrolled courses
$courseIds = array_column($myCourses, 'id');
$userRatings = [];
if (!empty($courseIds)) {
    $placeholders = implode(',', array_fill(0, count($courseIds), '?'));
    $stmt = $db->prepare("SELECT course_id, rating FROM course_ratings WHERE user_id = ? AND course_id IN ($placeholders)");
    $stmt->execute(array_merge([$user['id']], $courseIds));
    foreach ($stmt->fetchAll() as $r) {
        $userRatings[$r['course_id']] = (int)$r['rating'];
    }
}

// Get user avatar path
$avatarPath = null;
if (!empty($user['photo_id'])) {
    $stmtAvatar = $db->prepare("SELECT path FROM media WHERE id = ?");
    $stmtAvatar->execute([$user['photo_id']]);
    $avatarData = $stmtAvatar->fetch();
    if ($avatarData) $avatarPath = $avatarData['path'];
}

$pageTitle = 'Meu Painel';
require_once __DIR__ . '/../../../includes/header.php';
?>

<section class="section section--dashboard">
    <div class="container">
        <div class="dashboard-grid">
            <!-- Sidebar -->
            <aside class="dashboard-sidebar">
                <div class="user-profile">
                    <button type="button" class="user-profile__avatar-wrapper" onclick="document.getElementById('avatar-input').click()" aria-label="Alterar foto de perfil">
                        <div class="user-profile__avatar" id="avatar-preview">
                            <?php if ($avatarPath && imagemExiste($avatarPath)): ?>
                                <img src="<?= imagem($avatarPath) ?>" alt="<?= e($user['name']) ?>" style="width:100%; height:100%; object-fit:cover; border-radius:50%">
                            <?php else: ?>
                                <?= strtoupper(substr($user['name'], 0, 1)) ?>
                            <?php endif; ?>
                        </div>
                        <div class="user-profile__avatar-overlay">
                            <?= icon('edit', 20) ?>
                        </div>
                        <input type="file" id="avatar-input" accept="image/*" style="display:none" onchange="uploadAvatar(this)">
                    </button>
                    <div class="user-profile__info">
                        <h2 class="user-profile__name"><?= e($user['name']) ?></h2>
                        <p class="user-profile__email"><?= e($user['email']) ?></p>
                    </div>
                </div>
                
                <nav class="dashboard-nav">
                    <a href="<?= APP_URL ?>/pages/aluno/dashboard.php" class="dashboard-nav__link active">
                        <?= icon('graduation-cap', 20) ?> Meus Cursos
                    </a>
                    <a href="<?= APP_URL ?>/pages/aluno/certificados.php" class="dashboard-nav__link">
                        <?= icon('check-circle', 20) ?> Meus Certificados
                    </a>
                    <a href="<?= APP_URL ?>/pages/aluno/meus-dados.php" class="dashboard-nav__link">
                        <?= icon('user', 20) ?> Meus Dados
                    </a>
                    <hr>
                    <a href="<?= APP_URL ?>/actions/logout.php" class="dashboard-nav__link text-danger">
                        <?= icon('log-out', 20) ?> Sair
                    </a>
                </nav>
            </aside>

            <!-- Main Content -->
            <div class="dashboard-content">
                <header class="dashboard-content__header">
                    <h1 class="dashboard-content__title">Meus Cursos</h1>
                    <p class="dashboard-content__subtitle">Continue de onde você parou</p>
                </header>

                <?php if (isset($_GET['left'])): ?>
                    <div class="alert alert--success" style="margin-bottom:20px">Você saiu do curso.</div>
                <?php endif; ?>

                <?php if (empty($myCourses)): ?>
                    <div class="empty-state animate">
                        <div class="empty-state__icon"><?= icon('book-open', 48) ?></div>
                        <h3 class="empty-state__title">Você ainda não se matriculou em nenhum curso</h3>
                        <p class="empty-state__text">Explore nosso catálogo e comece a aprender agora mesmo!</p>
                        <a href="<?= APP_URL ?>/pages/cursos.php" class="btn btn--primary">Explorar Cursos</a>
                    </div>
                <?php else: ?>
                    <div class="courses-list">
                        <?php foreach ($myCourses as $c): ?>
                            <?php if (($c['type'] ?? 'online') === 'presencial'): ?>
                            <div class="course-progress animate">
                                <div class="course-progress__header">
                                    <div>
                                        <div style="display:flex; align-items:center; gap:8px; flex-wrap:wrap; margin-bottom:6px">
                                            <span class="course-item__category"><?= e($c['category_name'] ?? 'Geral') ?></span>
                                            <span class="badge" style="background:var(--bg);color:var(--gold);border:1px solid var(--gold)">Presencial</span>
                                            <?php if (!empty($c['turma_nome'])): ?>
                                                <span class="badge" style="background:var(--gold); color:var(--white); font-size:0.75rem; padding:2px 8px; border-radius:4px; font-weight:600">
                                                    Turma: <?= e($c['turma_nome']) ?> (<?= e($c['turma_code'] ?? 'S/C') ?>)
                                                </span>
                                            <?php endif; ?>
                                        </div>
                                        <h3 class="course-progress__title"><?= e($c['title']) ?></h3>
                                    </div>
                                </div>
                                <div style="margin-top:16px; padding:16px; background:#f8f9fa; border-radius:8px; border:1px solid #dee2e6;">
                                    <p style="margin:0; color:#495057; font-size:0.95rem;">
                                        <?= icon('info', 16) ?> <strong>Curso Presencial:</strong> O certificado será disponibilizado após o professor finalizar o curso no sistema.
                                    </p>
                                </div>
                                <div class="course-progress__actions" style="margin-top:16px;">
                                    <a href="<?= APP_URL ?>/pages/forum/index.php?course_id=<?= $c['id'] ?>" class="btn btn--outline btn--sm" style="border-color: var(--gold); color: var(--gold);">
                                        <?= icon('message-circle', 14) ?> Fórum
                                    </a>
                                    <form action="<?= APP_URL ?>/actions/unenroll.php" method="POST" style="margin-left:auto" onsubmit="return confirm('Tem certeza que deseja cancelar sua inscrição neste curso presencial?')">
                                        <input type="hidden" name="csrf_token" value="<?= csrfToken() ?>">
                                        <input type="hidden" name="course_id" value="<?= $c['id'] ?>">
                                        <button type="submit" class="btn btn--danger btn--sm" title="Sair do curso"><?= icon('log-out', 14) ?> Cancelar Inscrição</button>
                                    </form>
                                </div>
                            </div>
                            <?php else: ?>
                            <?php
                            $totalLessonsStmt = $db->prepare("SELECT COUNT(*) FROM lessons l JOIN modules m ON m.id = l.module_id WHERE m.course_id = ?");
                            $totalLessonsStmt->execute([$c['id']]);
                            $totalLessons = (int)$totalLessonsStmt->fetchColumn();
                            
                            $completedLessonsStmt = $db->prepare("SELECT COUNT(*) FROM lesson_completions lc JOIN lessons l ON l.id = lc.lesson_id JOIN modules m ON m.id = l.module_id WHERE m.course_id = ? AND lc.user_id = ?");
                            $completedLessonsStmt->execute([$c['id'], $user['id']]);
                            $completedLessons = (int)$completedLessonsStmt->fetchColumn();
                            
                            $progress = $totalLessons > 0 ? round(($completedLessons / $totalLessons) * 100) : 0;
                            $isCompleted = ($progress >= 100 && $totalLessons > 0);
                            $circumference = 2 * pi() * 34;
                            $offset = $circumference - ($progress / 100) * $circumference;
                            ?>
                            <div class="course-progress animate">
                                <div class="course-progress__header">
                                    <div>
                                        <div style="display:flex; align-items:center; gap:8px; flex-wrap:wrap; margin-bottom:6px">
                                            <span class="course-item__category"><?= e($c['category_name'] ?? 'Geral') ?></span>
                                            <?php if (!empty($c['turma_nome'])): ?>
                                                <span class="badge" style="background:var(--gold); color:var(--white); font-size:0.75rem; padding:2px 8px; border-radius:4px; font-weight:600">
                                                    Turma: <?= e($c['turma_nome']) ?> (<?= e($c['turma_code'] ?? 'S/C') ?>)
                                                </span>
                                            <?php endif; ?>
                                        </div>
                                        <h3 class="course-progress__title"><?= e($c['title']) ?></h3>
                                    </div>
                                    <div class="progress-label">
                                        <div class="progress-ring">
                                            <svg width="80" height="80" viewBox="0 0 80 80">
                                                <circle class="progress-ring__bg" cx="40" cy="40" r="34"/>
                                                <circle class="progress-ring__fill" cx="40" cy="40" r="34"
                                                    stroke-dasharray="<?= $circumference ?>"
                                                    stroke-dashoffset="<?= $offset ?>"/>
                                            </svg>
                                            <span class="progress-ring__text"><?= $progress ?>%</span>
                                        </div>
                                    </div>
                                </div>
                                
                                <div class="course-progress__meta">
                                    <span><?= icon('clock', 14) ?> <?= $completedLessons ?>/<?= $totalLessons ?> aulas</span>
                                    <?php if ($isCompleted && $totalLessons > 0): ?>
                                        <span style="color:var(--gold);font-weight:700"><?= icon('check-circle', 14) ?> Concluído</span>
                                    <?php endif; ?>
                                </div>
                                
                                <div class="progress-bar">
                                    <div class="progress-bar__fill" style="width: <?= $progress ?>%"></div>
                                </div>
                                
                                <div class="course-progress__actions">
                                    <a href="<?= APP_URL ?>/pages/aluno/player.php?course_id=<?= $c['id'] ?>" class="btn btn--primary btn--sm">
                                        <?= $isCompleted ? 'Revisar Aulas' : ($progress > 0 ? 'Continuar' : 'Começar Agora') ?>
                                    </a>
                                    <a href="<?= APP_URL ?>/pages/forum/index.php?course_id=<?= $c['id'] ?>" class="btn btn--outline btn--sm" style="border-color: var(--gold); color: var(--gold); margin-top:0">
                                        <?= icon('message-circle', 14) ?> Fórum
                                    </a>
                                    <?php if ($isCompleted): ?>
                                        <?php
                                        $certCheck = $db->prepare("SELECT 1 FROM certificates WHERE user_id = ? AND course_id = ?");
                                        $certCheck->execute([$user['id'], $c['id']]);
                                        ?>
                                        <a href="<?= APP_URL ?>/pages/aluno/certificados.php" class="btn btn--gold btn--sm">
                                            <?= icon('award', 14) ?> Certificado
                                        </a>
                                    <?php endif; ?>
                                    <form action="<?= APP_URL ?>/actions/unenroll.php" method="POST" style="margin-left:auto" onsubmit="return confirm('Tem certeza que deseja sair deste curso?')">
                                        <input type="hidden" name="csrf_token" value="<?= csrfToken() ?>">
                                        <input type="hidden" name="course_id" value="<?= $c['id'] ?>">
                                        <button type="submit" class="btn btn--danger btn--sm" title="Sair da turma"><?= icon('log-out', 14) ?> Sair</button>
                                    </form>
                                </div>
                                <?php if ($isCompleted): ?>
                                <?php $existingRating = $userRatings[$c['id']] ?? 0; ?>
                                <div class="course-rating">
                                    <div class="course-rating__label">
                                        <?php if ($existingRating): ?>
                                            Sua avaliação:
                                        <?php else: ?>
                                            Avalie este curso:
                                        <?php endif; ?>
                                    </div>
                                    <div class="star-rating" data-course-id="<?= $c['id'] ?>">
                                        <?php for ($i = 5; $i >= 1; $i--): ?>
                                            <input type="radio" name="rating_<?= $c['id'] ?>" id="star<?= $i ?>_<?= $c['id'] ?>" value="<?= $i ?>" <?= $existingRating === $i ? 'checked' : '' ?> <?= $existingRating ? 'disabled' : '' ?>>
                                            <label for="star<?= $i ?>_<?= $c['id'] ?>" title="<?= $i ?> estrela<?= $i > 1 ? 's' : '' ?>">★</label>
                                        <?php endfor; ?>
                                    </div>
                                </div>
                                <?php endif; ?>
                            </div>
                            <?php endif; ?>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</section>

<style>
.course-rating {
  display: flex;
  align-items: center;
  gap: 12px;
  padding: 12px 20px;
  border-top: 1px solid var(--border-color);
  background: var(--bg-secondary);
  border-radius: 0 0 var(--radius) var(--radius);
}

.course-rating__label {
  font-size: 0.85rem;
  color: var(--text-muted);
  white-space: nowrap;
}

.course-rating .star-rating {
  direction: rtl;
  display: flex;
  gap: 2px;
}

.course-rating .star-rating input {
  display: none;
}

.course-rating .star-rating label {
  cursor: pointer;
  font-size: 1.5rem;
  color: #ddd;
  transition: color .2s;
  line-height: 1;
}

.course-rating .star-rating label:hover,
.course-rating .star-rating label:hover ~ label,
.course-rating .star-rating input:checked ~ label {
  color: var(--gold);
}

.course-rating .star-rating input:disabled ~ label {
  cursor: default;
}

.course-rating .star-rating input:checked:disabled ~ label {
  color: var(--gold);
}
</style>
<script>
function uploadAvatar(input) {
    if (!input.files || !input.files[0]) return;

    const formData = new FormData();
    formData.append('avatar', input.files[0]);

    const preview = document.getElementById('avatar-preview');
    const originalContent = preview.innerHTML;
    
    preview.innerHTML = '<div class="spinner"></div>'; // Simple loading state

    fetch('<?= APP_URL ?>/actions/upload_avatar.php', {
        method: 'POST',
        body: formData
    })
    .then(r => r.json())
    .then(data => {
        if (data.success) {
            preview.innerHTML = `<img src="${data.path}" style="width:100%; height:100%; object-fit:cover; border-radius:50%">`;
            // Optional: Show success toast
        } else {
            alert(data.message || 'Erro ao fazer upload.');
            preview.innerHTML = originalContent;
        }
    })
    .catch(err => {
        console.error(err);
        alert('Erro de conexão.');
        preview.innerHTML = originalContent;
    });
}

// Star rating click handler
document.querySelectorAll('.course-rating .star-rating input[type="radio"]').forEach(function(input) {
    input.addEventListener('change', function() {
        if (this.disabled) return;
        var rating = this.value;
        var courseId = this.closest('.star-rating').dataset.courseId;

        var formData = new FormData();
        formData.append('course_id', courseId);
        formData.append('rating', rating);

        fetch('<?= APP_URL ?>/actions/rate-course.php', {
            method: 'POST',
            body: formData
        })
        .then(function(r) { return r.json(); })
        .then(function(data) {
            if (data.success) {
                var labels = document.querySelectorAll('.star-rating[data-course-id="' + courseId + '"] label');
                labels.forEach(function(l) { l.style.cursor = 'default'; });
                document.querySelectorAll('.star-rating[data-course-id="' + courseId + '"] input').forEach(function(inp) { inp.disabled = true; });
                var label = document.querySelector('.star-rating[data-course-id="' + courseId + '"]').closest('.course-rating').querySelector('.course-rating__label');
                if (label) label.textContent = 'Sua avaliação:';
            } else {
                alert(data.error || 'Erro ao salvar avaliação.');
            }
        })
        .catch(function() {
            alert('Erro de conexão.');
        });
    });
});
</script>

<?php require_once __DIR__ . '/../../../includes/footer.php'; ?>

