<?php
require_once __DIR__ . '/../../includes/bootstrap.php';

if (!$auth->isUserLoggedIn()) {
    redirect(APP_URL . '/pages/auth/login.php');
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!isset($_POST['csrf_token']) || !verifyCsrf($_POST['csrf_token'])) {
        redirect(APP_URL . '/pages/cursos.php?error=token');
    }

    $userId = $_SESSION['user_id'];
    $courseId = (int)($_POST['course_id'] ?? 0);

    if ($courseId) {
        $db = db();

        $stmt = $db->prepare("SELECT name, email FROM users WHERE id = ?");
        $stmt->execute([$userId]);
        $user = $stmt->fetch();

        if (!$user) {
            redirect(APP_URL . '/pages/auth/login.php');
        }

        $stmt = $db->prepare("SELECT id FROM enrollments WHERE user_id = ? AND course_id = ?");
        $stmt->execute([$userId, $courseId]);
        if ($stmt->fetch()) {
            redirect(APP_URL . '/pages/aluno/dashboard.php');
        }

        $stmt = $db->prepare("INSERT INTO enrollments (user_id, course_id, name, email) VALUES (?, ?, ?, ?)");
        $stmt->execute([$userId, $courseId, $user['name'], $user['email']]);

        $stmt = $db->prepare("SELECT title FROM courses WHERE id = ?");
        $stmt->execute([$courseId]);
        $courseTitle = $stmt->fetchColumn();
        logActivity('matricula_curso', 'Curso: ' . ($courseTitle ?: "ID $courseId"));

        redirect(APP_URL . '/pages/aluno/dashboard.php');
    }
}

redirect(APP_URL . '/pages/cursos.php');
