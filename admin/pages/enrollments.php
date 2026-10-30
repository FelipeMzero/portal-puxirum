<?php
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../config/app.php';
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/helpers.php';
requirePermission('courses');

$courseFilter = (int)($_GET['course_id'] ?? 0);

$where = '';
$params = [];
if ($courseFilter) {
    $where = 'WHERE e.course_id = ?';
    $params[] = $courseFilter;
}

$stmt = db()->prepare("SELECT e.*, c.title AS course_title FROM enrollments e JOIN courses c ON c.id = e.course_id $where ORDER BY e.created_at DESC");
$stmt->execute($params);
$enrollments = $stmt->fetchAll();

$courses = db()->query('SELECT id, title FROM courses ORDER BY title')->fetchAll();

if (isset($_GET['export'])) {
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="inscricoes.csv"');
    $output = fopen('php://output', 'w');
    fputcsv($output, ['Nome', 'E-mail', 'Telefone', 'Curso', 'Data']);
    foreach ($enrollments as $e) {
        fputcsv($output, [$e['name'], $e['email'], $e['phone'], $e['course_title'], $e['created_at']]);
    }
    fclose($output);
    exit;
}

// Handle status update before output
if (isset($_GET['approve']) && is_numeric($_GET['approve'])) {
    db()->prepare("UPDATE enrollments SET status = 'concluido' WHERE id = ?")->execute([(int)$_GET['approve']]);
    redirect('enrollments.php?updated=1');
}

$pageTitle = 'Inscrições';
$basePath = '../';
require_once __DIR__ . '/../../includes/header_admin.php';
?>
<div class="admin-wrapper">
    <?php $adminPath = '../'; require_once __DIR__ . '/../includes/sidebar.php'; ?>
    <main class="admin-main">
        <div class="admin-main__header">
            <h1 class="admin-main__title">Inscrições</h1>
        </div>
        <div class="admin-actions">
            <form method="GET" style="display:flex;gap:12px;flex-wrap:wrap">
                <select name="course_id" class="filters__select" onchange="this.form.submit()">
                    <option value="">Todos os cursos</option>
                    <?php foreach ($courses as $c): ?>
                    <option value="<?= $c['id'] ?>" <?= $courseFilter === (int)$c['id'] ? 'selected' : '' ?>><?= e($c['title']) ?></option>
                    <?php endforeach; ?>
                </select>
            </form>
            <a href="enrollments.php?export=1<?= $courseFilter ? '&course_id='.$courseFilter : '' ?>" class="btn btn--outline btn--sm">Exportar CSV</a>
        </div>
        <div class="admin-card">
            <div class="admin-table-container">
                <table class="admin-table">
                    <thead>
                        <tr><th>Aluno</th><th>Curso</th><th>Status</th><th>Data</th><th>Ações</th></tr>
                    </thead>
                    <tbody>
                        <?php foreach ($enrollments as $e): ?>
                        <tr>
                            <td>
                                <strong><?= e($e['name']) ?></strong><br>
                                <small style="color:var(--admin-text-muted)"><?= e($e['email']) ?></small>
                            </td>
                            <td><?= e($e['course_title']) ?></td>
                            <td>
                                <span class="badge <?= $e['status'] === 'concluido' ? 'badge--resolved' : 'badge--pending' ?>">
                                    <?= ucfirst($e['status']) ?>
                                </span>
                            </td>
                            <td><?= formatDate($e['created_at'], 'd/m/Y') ?></td>
                            <td>
                                <?php if ($e['status'] !== 'concluido'): ?>
                                    <a href="?approve=<?= $e['id'] ?>" class="btn btn--gold btn--sm" onclick="return confirm('Marcar este curso como concluído para o aluno?')">
                                        <?= icon('award', 14) ?> Concluir
                                    </a>
                                <?php else: ?>
                                    <span style="color:var(--teal); font-size:0.8rem; font-weight:700"><?= icon('check-circle', 14) ?> Finalizado</span>
                                <?php endif; ?>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                        <?php if (!$enrollments): ?>
                        <tr><td colspan="5" style="text-align:center;color:var(--text-muted);padding:48px">Nenhuma inscrição encontrada.</td></tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </main>
</div>
<?php require_once __DIR__ . '/../../includes/footer_admin.php'; ?>
