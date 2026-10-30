<?php
require_once __DIR__ . '/../../includes/bootstrap.php';

if (!$auth->isUserLoggedIn()) {
    jsonResponse(['error' => 'Não autorizado'], 401);
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifyCsrf($_POST['csrf_token'] ?? '')) {
        jsonResponse(['error' => 'Token inválido'], 403);
    }
    $userId = $_SESSION['user_id'];
    $lessonId = (int)($_POST['lesson_id'] ?? 0);

    if ($lessonId) {
        $db = db();
        $stmt = $db->prepare("SELECT 1 FROM lesson_completions WHERE user_id = ? AND lesson_id = ?");
        $stmt->execute([$userId, $lessonId]);
        
        if ($stmt->fetch()) {
            $stmt = $db->prepare("DELETE FROM lesson_completions WHERE user_id = ? AND lesson_id = ?");
            $stmt->execute([$userId, $lessonId]);
            $status = 'unmarked';
            $courseCompleted = false;
        } else {
            $stmt = $db->prepare("INSERT INTO lesson_completions (user_id, lesson_id, last_viewed_at) VALUES (?, ?, NOW())");
            $stmt->execute([$userId, $lessonId]);
            $status = 'marked';

            // Auto-completion: check if all lessons in this course are done
            $stmt = $db->prepare("SELECT m.course_id FROM lessons l JOIN modules m ON m.id = l.module_id WHERE l.id = ?");
            $stmt->execute([$lessonId]);
            $courseId = (int)$stmt->fetchColumn();

            $stmt = $db->prepare("SELECT l.id FROM lessons l JOIN modules m ON m.id = l.module_id WHERE m.course_id = ?");
            $stmt->execute([$courseId]);
            $allLessonIds = $stmt->fetchAll(PDO::FETCH_COLUMN);

            if (empty($allLessonIds)) {
                $courseCompleted = false;
            } else {
                $placeholders = implode(',', array_fill(0, count($allLessonIds), '?'));
                $stmt = $db->prepare("SELECT COUNT(*) FROM lesson_completions WHERE user_id = ? AND lesson_id IN ($placeholders)");
                $stmt->execute(array_merge([$userId], $allLessonIds));
                $completedCount = (int)$stmt->fetchColumn();
                $courseCompleted = ($completedCount >= count($allLessonIds));
            }

            if ($courseCompleted) {
                $stmt = $db->prepare("SELECT title FROM courses WHERE id = ?");
                $stmt->execute([$courseId]);
                $courseTitle = $stmt->fetchColumn();

                logActivity('concluir_curso', 'Curso: ' . ($courseTitle ?: "ID $courseId"));

                // Update enrollment status
                $db->prepare("UPDATE enrollments SET status = 'concluido' WHERE user_id = ? AND course_id = ?")->execute([$userId, $courseId]);

                // Auto-generate certificate if not exists
                $stmt = $db->prepare("SELECT 1 FROM certificates WHERE user_id = ? AND course_id = ?");
                $stmt->execute([$userId, $courseId]);
                if (!$stmt->fetch()) {
                    $code = strtoupper(bin2hex(random_bytes(8)));
                    $db->prepare("INSERT INTO certificates (user_id, course_id, code) VALUES (?, ?, ?)")->execute([$userId, $courseId, $code]);
                }
            }
        }
        
        jsonResponse(['success' => true, 'status' => $status, 'course_completed' => $courseCompleted]);
    }
}

jsonResponse(['error' => 'Requisição inválida'], 400);
