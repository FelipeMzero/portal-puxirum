<?php
require_once __DIR__ . '/../../includes/bootstrap.php';

if (!$auth->isUserLoggedIn()) {
    redirect(APP_URL . '/pages/auth/login.php');
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrfValid($_POST['csrf_token'] ?? null)) {
        redirect(APP_URL . '/pages/aluno/dashboard.php?error=token');
    }

    $userId = $_SESSION['user_id'];
    $courseId = (int)($_POST['course_id'] ?? 0);

    if ($courseId) {
        $db = db();
        $db->prepare("DELETE lc FROM lesson_completions lc JOIN lessons l ON l.id = lc.lesson_id JOIN modules m ON m.id = l.module_id WHERE m.course_id = ? AND lc.user_id = ?")->execute([$courseId, $userId]);
        $db->prepare("DELETE FROM enrollments WHERE user_id = ? AND course_id = ?")->execute([$userId, $courseId]);
    }

    redirect(APP_URL . '/pages/aluno/dashboard.php?left=1');
}

redirect(APP_URL . '/pages/aluno/dashboard.php');
