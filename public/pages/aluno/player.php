<?php
require_once __DIR__ . '/../../../includes/bootstrap.php';

if (!$auth->isUserLoggedIn()) {
    redirect(APP_URL . '/pages/auth/login.php');
}

$courseId = (int)($_GET['course_id'] ?? 0);
$lessonId = (int)($_GET['lesson_id'] ?? 0);
$userId = $_SESSION['user_id'];

$db = db();

// Verify enrollment
$stmt = $db->prepare("SELECT blocked_until FROM enrollments WHERE user_id = ? AND course_id = ?");
$stmt->execute([$userId, $courseId]);
$enrollment = $stmt->fetch();
if (!$enrollment) {
    redirect(APP_URL . '/pages/aluno/dashboard.php');
}

// Check if blocked
if ($enrollment['blocked_until'] && strtotime($enrollment['blocked_until']) > time()) {
    $blockedDate = date('d/m/Y', strtotime($enrollment['blocked_until']));
    die("<div style='padding:100px 20px; text-align:center; font-family:sans-serif; background:#f8f9fa; height:100vh;'>
        <div style='max-width:500px; margin:0 auto; background:#fff; padding:40px; border-radius:12px; box-shadow:0 10px 30px rgba(0,0,0,0.1)'>
            <div style='font-size:50px; margin-bottom:20px;'>🚫</div>
            <h2 style='color:#333; margin-bottom:16px;'>Acesso Temporariamente Bloqueado</h2>
            <p style='color:#666; line-height:1.6; margin-bottom:24px;'>Seu acesso a este curso foi suspenso pela administração. Você poderá acessar as aulas novamente em: <br><strong style='color:#dc3545; font-size:1.2rem;'>$blockedDate</strong></p>
            <a href='" . APP_URL . "/pages/aluno/dashboard.php' style='display:inline-block; padding:12px 24px; background:#007bff; color:#fff; text-decoration:none; border-radius:6px; font-weight:600;'>Voltar ao Painel</a>
        </div>
    </div>");
}

// Get course info
$stmt = $db->prepare("SELECT * FROM courses WHERE id = ?");
$stmt->execute([$courseId]);
$course = $stmt->fetch();

// Get modules and lessons
$stmt = $db->prepare("SELECT * FROM modules WHERE course_id = ? ORDER BY sort_order ASC");
$stmt->execute([$courseId]);
$modules = $stmt->fetchAll();

$allLessons = [];
foreach ($modules as &$module) {
    $stmt = $db->prepare("SELECT * FROM lessons WHERE module_id = ? ORDER BY sort_order ASC");
    $stmt->execute([$module['id']]);
    $module['lessons'] = $stmt->fetchAll();
    $allLessons = array_merge($allLessons, $module['lessons']);
}

// Find current lesson
$currentLesson = null;
$currentIndex = -1;
if ($lessonId) {
    foreach ($allLessons as $i => $l) {
        if ($l['id'] == $lessonId) {
            $currentLesson = $l;
            $currentIndex = $i;
            break;
        }
    }
}

if (!$currentLesson && !empty($allLessons)) {
    $currentLesson = $allLessons[0];
    $currentIndex = 0;
}

// Get completed lessons for this user
$stmt = $db->prepare("SELECT lesson_id FROM lesson_completions WHERE user_id = ?");
$stmt->execute([$userId]);
$completions = $stmt->fetchAll(PDO::FETCH_COLUMN);

// Prev / Next
$prevLesson = $currentIndex > 0 ? $allLessons[$currentIndex - 1] : null;
$nextLesson = $currentIndex < count($allLessons) - 1 ? $allLessons[$currentIndex + 1] : null;

// Progress calculation
$totalLessons = count($allLessons);
$completedCount = count(array_intersect(array_column($allLessons, 'id'), $completions));
$progressPercent = $totalLessons > 0 ? round(($completedCount / $totalLessons) * 100) : 0;

// Get materials for current lesson (lesson-specific, module-specific, or general course materials)
$lessonMaterials = [];
if ($currentLesson) {
    try {
        $stmt = $db->prepare("
            SELECT m.*, med.path, med.original_name
            FROM materials m
            LEFT JOIN media med ON med.id = m.file_id
            WHERE m.course_id = ?
              AND (m.lesson_id = ? OR m.module_id = ? OR (m.lesson_id IS NULL AND m.module_id IS NULL))
            ORDER BY (m.lesson_id IS NOT NULL) DESC, (m.module_id IS NOT NULL) DESC, m.id DESC
        ");
        $stmt->execute([$courseId, $currentLesson['id'], $currentLesson['module_id']]);
        $lessonMaterials = $stmt->fetchAll();
    } catch (PDOException $e) {
        $stmt = $db->prepare("SELECT m.*, med.path, med.original_name FROM materials m LEFT JOIN media med ON med.id = m.file_id WHERE m.course_id = ?");
        $stmt->execute([$courseId]);
        $lessonMaterials = $stmt->fetchAll();
    }
}

logActivity('acesso_curso', 'Curso: ' . $course['title'] . ' (ID: ' . $courseId . ')');

$pageTitle = $course['title'];
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= e($currentLesson['title'] ?? 'Player') ?> — <?= e($course['title']) ?></title>
    <link rel="stylesheet" href="<?= asset('css/style.css') ?>">
    <link href="https://fonts.googleapis.com/css2?family=Sora:wght@400;600;700&family=Inter:wght@400;500;600&display=swap" rel="stylesheet">
    <style>
        :root {
            --player-header-height: 64px;
            --sidebar-width: 380px;
        }
        body { 
            background: #1c1d1f; 
            color: #fff; 
            overflow: hidden; 
            height: 100vh;
            height: 100dvh;
            display: flex;
            flex-direction: column;
        }
        
        /* Header */
        .player-header {
            height: var(--player-header-height);
            background: #2d2f31;
            display: flex;
            align-items: center;
            justify-content: space-between;
            padding: 0 24px;
            border-bottom: 1px solid #3e4143;
            z-index: 10;
        }
        .player-header__left {
            display: flex;
            align-items: center;
            gap: 16px;
        }
        .player-header__logo {
            text-decoration: none;
            display: flex;
            align-items: center;
        }
        .player-header__divider {
            width: 1px;
            height: 24px;
            background: #3e4143;
        }
        .player-header__course-title {
            font-family: var(--font-title);
            font-size: 1rem;
            font-weight: 600;
            color: #fff;
            margin: 0;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
            max-width: 400px;
        }
        
        .player-layout { 
            display: grid; 
            grid-template-columns: 1fr var(--sidebar-width); 
            flex-grow: 1;
            height: calc(100vh - var(--player-header-height));
            overflow: hidden;
        }
        
        .player-main { 
            overflow-y: auto; 
            background: #000; 
            display: flex; 
            flex-direction: column; 
        }
        .player-video-container { 
            background: #000; 
            position: relative; 
            aspect-ratio: 16/9;
            width: 100%;
            max-height: 70vh;
        }
        .player-video-container iframe, 
        .player-video-container video { 
            width: 100%; 
            height: 100%; 
        }
        
        .player-info { 
            background: #fff; 
            color: #1c1d1f; 
            padding: 40px; 
            flex-grow: 1;
        }
        .player-info__title { 
            font-family: var(--font-title); 
            font-size: 1.75rem; 
            margin-bottom: 24px; 
            font-weight: 700;
            color: var(--brown-dark);
        }
        
        .player-sidebar { 
            background: #fff; 
            color: #1c1d1f; 
            border-left: 1px solid #d1d7dc; 
            display: flex; 
            flex-direction: column; 
            height: 100%;
        }
        .player-sidebar__header { 
            padding: 20px; 
            border-bottom: 1px solid #d1d7dc; 
            background: #f7f9fa;
        }
        .player-sidebar__title { 
            font-weight: 700; 
            font-size: 1.1rem; 
            margin: 0;
        }
        
        .course-content { 
            flex-grow: 1; 
            overflow-y: auto; 
        }
        .module-item { 
            border-bottom: 1px solid #d1d7dc; 
        }
        .module-header { 
            padding: 16px 20px; 
            background: #fff; 
            cursor: pointer; 
            display: flex; 
            justify-content: space-between; 
            align-items: center; 
            transition: background 0.2s;
        }
        .module-header:hover { background: #f7f9fa; }
        .module-header__title { 
            font-weight: 700; 
            font-size: 0.95rem; 
            color: #1c1d1f;
        }
        .module-description {
            padding: 0 20px 12px;
            font-size: 0.82rem;
            color: #6b7280;
            line-height: 1.5;
        }
        
        .lesson-list { display: block; }
        .lesson-item { 
            padding: 12px 20px; 
            display: flex; 
            gap: 12px; 
            cursor: pointer; 
            transition: all 0.2s; 
            font-size: 0.9rem; 
            border-left: 4px solid transparent; 
            color: #1c1d1f;
            text-decoration: none;
        }
        .lesson-item:hover { background: #f1f5f9; }
        .lesson-item.active { 
            background: #f1f5f9; 
            border-left-color: var(--teal); 
            font-weight: 600;
        }
        .lesson-item__check { 
            width: 18px; 
            height: 18px; 
            border: 2px solid #6a6f73; 
            border-radius: 4px; 
            flex-shrink: 0; 
            margin-top: 2px; 
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 10px;
            color: transparent;
        }
        .lesson-item__check.checked { 
            background: var(--teal); 
            border-color: var(--teal); 
            color: #fff; 
        }
        
        .player-footer { 
            background: #fff; 
            color: #1c1d1f; 
            padding: 20px 40px; 
            border-top: 1px solid #d1d7dc; 
            display: flex; 
            justify-content: space-between; 
            align-items: center; 
        }
        
        .material-item { 
            display: flex; 
            align-items: center; 
            gap: 12px; 
            padding: 16px; 
            background: #f8fafc; 
            border-radius: 12px; 
            margin-bottom: 12px; 
            border: 1px solid #e2e8f0; 
            transition: all 0.2s;
        }
        .material-item:hover {
            border-color: var(--teal);
            background: #fff;
            box-shadow: var(--shadow-sm);
        }
        .material-link { 
            color: var(--teal); 
            font-weight: 600; 
            text-decoration: none; 
            font-size: 0.9rem; 
            padding: 8px 16px;
            border-radius: 8px;
            background: rgba(148, 102, 30, 0.1);
        }
        
        .player-mobile-lessons-btn {
            display: none;
        }
        .player-sidebar__close-mobile {
            display: none;
        }
        .player-sidebar-backdrop {
            display: none;
        }

        @media (max-width: 1100px) {
            :root { --sidebar-width: 320px; }
        }
        
        @media (max-width: 992px) {
            .player-layout { grid-template-columns: 1fr; }
            .player-header { padding: 0 14px; }
            .player-header__course-title { max-width: 160px; font-size: 0.9rem; }
            .player-mobile-lessons-btn {
                display: inline-flex;
                align-items: center;
                gap: 6px;
                background: var(--gold);
                color: #1c1d1f;
                border: none;
                padding: 7px 12px;
                border-radius: 8px;
                font-weight: 700;
                font-size: 0.8rem;
                cursor: pointer;
            }
            .player-sidebar {
                position: fixed;
                top: 0;
                right: 0;
                bottom: 0;
                width: min(350px, 88vw);
                z-index: 300;
                transform: translateX(100%);
                transition: transform 0.3s cubic-bezier(0.16, 1, 0.3, 1);
                box-shadow: -8px 0 32px rgba(0,0,0,0.35);
            }
            .player-sidebar.is-open {
                transform: translateX(0);
            }
            .player-sidebar__close-mobile {
                display: inline-flex;
                align-items: center;
                justify-content: center;
                width: 32px;
                height: 32px;
                border-radius: 8px;
                border: 1px solid #e2e8f0;
                background: #f8fafc;
                color: #1f2937;
                font-size: 1.2rem;
                cursor: pointer;
            }
            .player-sidebar-backdrop {
                display: block;
                position: fixed;
                inset: 0;
                background: rgba(0,0,0,0.55);
                backdrop-filter: blur(3px);
                z-index: 250;
                opacity: 0;
                pointer-events: none;
                transition: opacity 0.25s ease;
            }
            .player-sidebar-backdrop.is-open {
                opacity: 1;
                pointer-events: all;
            }
            .player-info {
                padding: 24px 16px;
            }
            .player-info__title {
                font-size: 1.35rem;
            }
            .player-footer {
                padding: 12px 16px;
                flex-wrap: wrap;
                gap: 10px;
            }
            .material-item {
                flex-wrap: wrap;
            }
        }
    </style>
</head>
<body>

<header class="player-header">
    <div class="player-header__left">
        <a href="<?= APP_URL ?>/pages/aluno/dashboard.php" class="player-header__logo">
            <span class="logo__text" style="color: #fff;">PUXIRUM <span class="logo__accent">TI</span></span>
        </a>
        <div class="player-header__divider"></div>
        <h1 class="player-header__course-title"><?= e($course['title']) ?></h1>
    </div>
    <div class="player-header__right" style="display:flex;align-items:center;gap:8px">
        <button type="button" class="player-mobile-lessons-btn" onclick="toggleMobileSyllabus()">
            <?= icon('layers', 15) ?> Aulas (<?= $completedCount ?>/<?= $totalLessons ?>)
        </button>
        <a href="<?= APP_URL ?>/pages/aluno/dashboard.php" class="btn btn--outline btn--sm" style="border-color: rgba(255,255,255,0.2); color: #fff;">
            <?= icon('x', 16) ?> <span class="hide-xs">Fechar</span>
        </a>
    </div>
</header>
<div class="player-sidebar-backdrop" id="playerSidebarBackdrop" onclick="toggleMobileSyllabus(false)"></div>

<div class="player-layout">
    <!-- Main Content -->
    <div class="player-main">
        <div class="player-video-container">
            <?php if ($currentLesson && $currentLesson['video_url']): ?>
                <?php
                $videoUrl = $currentLesson['video_url'];
                $isExternal = (strpos($videoUrl, 'http') === 0 || strpos($videoUrl, 'www') === 0);
                
                $isYoutube = false;
                $youtubeId = '';
                if ($isExternal) {
                    if (strpos($videoUrl, 'youtube.com') !== false || strpos($videoUrl, 'youtu.be') !== false) {
                        preg_match('%(?:youtube(?:-nocookie)?\.com/(?:[^/]+/.+/|(?:v|e(?:mbed)?)/|.*[?&]v=)|youtu\.be/)([^"&?/ ]{11})%i', $videoUrl, $match);
                        $youtubeId = $match[1] ?? '';
                        if ($youtubeId) {
                            $isYoutube = true;
                            echo '<div id="youtube-player" data-video-id="'.e($youtubeId).'" data-lesson-id="'.(int)$currentLesson['id'].'" data-next="'.($nextLesson ? $nextLesson['id'] : 0).'"></div>';
                        } else {
                            echo '<iframe src="'.e($videoUrl).'" frameborder="0" allow="accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture" allowfullscreen></iframe>';
                        }
                    } elseif (strpos($videoUrl, 'vimeo.com') !== false) {
                        preg_match('%vimeo\.com/(?:video/)?([0-9]+)%i', $videoUrl, $match);
                        $embedUrl = "https://player.vimeo.com/video/" . ($match[1] ?? '');
                        echo '<iframe src="'.e($embedUrl).'" frameborder="0" allow="accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture" allowfullscreen></iframe>';
                    } else {
                        echo '<iframe src="'.e($videoUrl).'" frameborder="0" allowfullscreen></iframe>';
                    }
                } else {
                    // Local File
                    $localPath = imagem($videoUrl);
                    echo '<video id="local-video" controls playsinline style="width:100%; height:100%; background:#000" data-lesson-id="'.(int)$currentLesson['id'].'" data-next="'.($nextLesson ? $nextLesson['id'] : 0).'">
                            <source src="'.e($localPath).'" type="video/mp4">
                            Seu navegador não suporta vídeos.
                          </video>';
                }
                ?>
            <?php else: ?>
                <div style="text-align:center; padding:80px">
                    <div style="color:var(--gold); margin-bottom:24px"><?= icon('play-circle', 80) ?></div>
                    <p style="font-size:1.5rem; font-weight:700">Nenhum vídeo disponível para esta aula.</p>
                    <p style="color:rgba(255,255,255,0.6)">Consulte os materiais complementares abaixo.</p>
                </div>
            <?php endif; ?>
        </div>

        <div class="player-info">
            <h1 class="player-info__title"><?= e($currentLesson['title'] ?? '') ?></h1>
            <div class="player-tabs">
                <div class="player-tab-content">
                    <h3 style="font-size:1.2rem; margin-bottom:16px; font-weight: 700; color: var(--brown-dark);">Sobre esta aula</h3>
                    <div style="font-size:1.05rem; line-height:1.7; color: #4b5563;">
                        <?= nl2br(e($currentLesson['content'] ?? 'Esta aula não possui descrição adicional.')) ?>
                    </div>
                    
                    <?php if (!empty($lessonMaterials)): ?>
                        <div style="margin-top:48px">
                            <div style="display:flex; align-items:center; gap:10px; margin-bottom:20px">
                                <span style="color: var(--teal)"><?= icon('download', 22) ?></span>
                                <h3 style="font-size:1.2rem; font-weight: 700; color: var(--brown-dark); margin:0">Materiais Complementares</h3>
                            </div>
                            <div class="materials-list">
                                <?php foreach ($lessonMaterials as $m): ?>
                                    <div class="material-item">
                                        <div style="background: rgba(148, 102, 30, 0.1); padding: 12px; border-radius: 10px; color: var(--teal)">
                                            <?= icon('file-text', 24) ?>
                                        </div>
                                        <div style="flex-grow:1">
                                            <div style="font-weight:700;font-size:1rem; color: #1f2937"><?= e($m['title']) ?></div>
                                            <div style="font-size:0.85rem;color:#6b7280; margin-top:2px"><?= e($m['description']) ?></div>
                                        </div>
                                        <a href="<?= imagem($m['path']) ?>" download class="material-link">Baixar</a>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <div class="player-footer">
            <div class="player-footer__left">
                <?php if ($prevLesson): ?>
                    <a href="?course_id=<?= $courseId ?>&lesson_id=<?= $prevLesson['id'] ?>" class="btn btn--outline btn--sm">
                        <?= icon('arrow-left', 16) ?> Anterior
                    </a>
                <?php endif; ?>
            </div>
            
            <div style="display:flex;gap:16px">
                <button class="btn <?= in_array($currentLesson['id'] ?? 0, $completions) ? 'btn--outline' : 'btn--primary' ?>" 
                        onclick="toggleComplete(<?= $currentLesson['id'] ?? 0 ?>)"
                        style="<?= in_array($currentLesson['id'] ?? 0, $completions) ? 'color: var(--teal); border-color: var(--teal);' : '' ?>">
                    <span id="complete-btn-text">
                        <?php if (in_array($currentLesson['id'] ?? 0, $completions)): ?>
                            <?= icon('check-circle', 18) ?> Aula Concluída
                        <?php else: ?>
                            Marcar como Concluída
                        <?php endif; ?>
                    </span>
                </button>
                <?php if ($nextLesson): ?>
                    <a href="?course_id=<?= $courseId ?>&lesson_id=<?= $nextLesson['id'] ?>" class="btn btn--primary btn--sm">
                        Próxima <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><line x1="5" y1="12" x2="19" y2="12"></line><polyline points="12 5 19 12 12 19"></polyline></svg>
                    </a>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <!-- Sidebar -->
    <aside class="player-sidebar" id="playerSidebar">
        <div class="player-sidebar__header">
            <div style="display:flex;align-items:center;justify-content:space-between;gap:8px">
                <h2 class="player-sidebar__title">Conteúdo do Curso</h2>
                <button type="button" class="player-sidebar__close-mobile" onclick="toggleMobileSyllabus(false)" aria-label="Fechar lista de aulas">&times;</button>
            </div>
            <div class="player-progress" style="margin-top:12px">
                <div class="player-progress__header">
                    <span>Progresso</span>
                    <span><?= $completedCount ?>/<?= $totalLessons ?></span>
                </div>
                <div class="progress-bar">
                    <div class="progress-bar__fill" style="width:<?= $progressPercent ?>%"></div>
                </div>
            </div>
        </div>
        
        <div class="course-content">
            <?php if (empty($modules)): ?>
                <div style="padding:40px;text-align:center;color:var(--text-muted)">
                    <?= icon('box', 48) ?>
                    <p style="margin-top:16px">Nenhum conteúdo disponível.</p>
                </div>
            <?php else: ?>
                <?php foreach ($modules as $mod): ?>
                    <div class="module-item">
                        <div class="module-header">
                            <div class="module-header__title"><?= e($mod['title']) ?></div>
                            <span style="opacity:0.5"><?= icon('chevron-down', 16) ?></span>
                        </div>
                        <?php if (!empty($mod['description'])): ?>
                        <div class="module-description"><?= e($mod['description']) ?></div>
                        <?php endif; ?>
                        <div class="lesson-list">
                            <?php foreach ($mod['lessons'] as $les): ?>
                                <a href="?course_id=<?= $courseId ?>&lesson_id=<?= $les['id'] ?>" class="lesson-item <?= $les['id'] == ($currentLesson['id'] ?? 0) ? 'active' : '' ?>">
                                    <div class="lesson-item__check <?= in_array($les['id'], $completions) ? 'checked' : '' ?>">
                                        ✓
                                    </div>
                                    <div class="lesson-item__title"><?= e($les['title']) ?></div>
                                </a>
                            <?php endforeach; ?>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>
    </aside>
</div>

<script>
const PLAYER_CSRF_TOKEN = '<?= csrfToken() ?>';

function toggleMobileSyllabus(forceState) {
    const sidebar = document.getElementById('playerSidebar');
    const backdrop = document.getElementById('playerSidebarBackdrop');
    if (!sidebar) return;
    const open = typeof forceState === 'boolean' ? forceState : !sidebar.classList.contains('is-open');
    sidebar.classList.toggle('is-open', open);
    if (backdrop) backdrop.classList.toggle('is-open', open);
}

function toggleComplete(lessonId) {
    if (!lessonId) return;
    
    fetch('<?= APP_URL ?>/actions/complete_lesson.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
        body: 'lesson_id=' + encodeURIComponent(lessonId) + '&csrf_token=' + encodeURIComponent(PLAYER_CSRF_TOKEN)
    })
    .then(r => r.json())
    .then(data => {
        if (data.success) {
            if (data.course_completed) {
                alert('Parabéns! Você concluiu todas as aulas deste curso! Seu certificado já está disponível.');
            }
            location.reload();
        } else if (data.error) {
            alert(data.error);
        }
    });
}

function autoCompleteAndAdvance(lessonId, nextLessonId) {
    if (!lessonId) return;
    fetch('<?= APP_URL ?>/actions/complete_lesson.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
        body: 'lesson_id=' + encodeURIComponent(lessonId) + '&csrf_token=' + encodeURIComponent(PLAYER_CSRF_TOKEN)
    })
    .then(r => r.json())
    .then(data => {
        if (data.success && data.course_completed) {
            alert('Parabéns! Você concluiu todas as aulas deste curso! Seu certificado já está disponível.');
        }
        if (nextLessonId) {
            let params = new URLSearchParams(location.search);
            params.set('lesson_id', nextLessonId);
            location.search = params.toString();
        } else {
            location.reload();
        }
    });
}

// Local video: mark complete on end
var localVideo = document.getElementById('local-video');
if (localVideo) {
    localVideo.addEventListener('ended', function() {
        autoCompleteAndAdvance(this.dataset.lessonId, parseInt(this.dataset.next));
    });
}

// YouTube IFrame API
var youtubeDiv = document.getElementById('youtube-player');
if (youtubeDiv) {
    var tag = document.createElement('script');
    tag.src = 'https://www.youtube.com/iframe_api';
    var firstScript = document.getElementsByTagName('script')[0];
    firstScript.parentNode.insertBefore(tag, firstScript);
    window.youtubePlayerData = {
        div: youtubeDiv,
        lessonId: youtubeDiv.dataset.lessonId,
        nextId: parseInt(youtubeDiv.dataset.next)
    };
    window.onYouTubeIframeAPIReady = function() {
        var player = new YT.Player('youtube-player', {
            height: '100%',
            width: '100%',
            videoId: window.youtubePlayerData.div.dataset.videoId,
            playerVars: { 'rel': 0, 'autoplay': 0 },
            events: {
                'onStateChange': function(event) {
                    if (event.data === YT.PlayerState.ENDED) {
                        autoCompleteAndAdvance(window.youtubePlayerData.lessonId, window.youtubePlayerData.nextId);
                    }
                }
            }
        });
    };
}
</script>

</body>
</html>
