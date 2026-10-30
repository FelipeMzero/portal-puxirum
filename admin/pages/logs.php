<?php
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../config/app.php';
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/helpers.php';
requirePermission('logs');

$days = min((int)($_GET['days'] ?? 7), 90);
$action = $_GET['action'] ?? '';
$userType = $_GET['user_type'] ?? '';

$where = [];
$params = [];

$where[] = 'created_at >= DATE_SUB(NOW(), INTERVAL ? DAY)';
$params[] = $days;

if ($action) {
    $where[] = 'action = ?';
    $params[] = $action;
}
if ($userType) {
    $where[] = 'user_type = ?';
    $params[] = $userType;
}

$whereClause = implode(' AND ', $where);

$stmt = db()->prepare("SELECT COUNT(*) FROM activity_logs WHERE $whereClause");
$stmt->execute($params);
$total = (int)$stmt->fetchColumn();
$page = max(1, (int)($_GET['p'] ?? 1));
$perPage = 100;
$offset = ($page - 1) * $perPage;

$stmt = db()->prepare("SELECT * FROM activity_logs WHERE $whereClause ORDER BY created_at DESC LIMIT $perPage OFFSET $offset");
$stmt->execute($params);
$logs = $stmt->fetchAll();

// Stats
$stmt = db()->prepare("
    SELECT 
        COUNT(*) AS total,
        COUNT(DISTINCT DATE(created_at)) AS days_active,
        SUM(CASE WHEN user_type = 'admin' THEN 1 ELSE 0 END) AS admin_count,
        SUM(CASE WHEN user_type = 'aluno' THEN 1 ELSE 0 END) AS aluno_count,
        SUM(CASE WHEN action = 'visita_pagina' THEN 1 ELSE 0 END) AS visitas,
        SUM(CASE WHEN action = 'visita_admin' THEN 1 ELSE 0 END) AS visitas_admin,
        SUM(CASE WHEN action = 'login_aluno' THEN 1 ELSE 0 END) AS logins_aluno,
        SUM(CASE WHEN action = 'login_admin' THEN 1 ELSE 0 END) AS logins_admin
    FROM activity_logs WHERE $whereClause
");
$stmt->execute($params);
$stats = $stmt->fetch();

$pageTitle = 'Logs de Atividade';
require_once __DIR__ . '/../../includes/header_admin.php';
?>
<div class="admin-wrapper">
    <?php $adminPath = '../'; require_once __DIR__ . '/../includes/sidebar.php'; ?>
    <main class="admin-main">
        <div class="admin-main__header">
            <div>
                <h1 class="admin-main__title"><?= icon('bar-chart', 26) ?> Auditoria & Logs de Atividade</h1>
                <p class="admin-main__subtitle">Monitore acessos, ações administrativas e atividade dos alunos no sistema.</p>
            </div>
        </div>

        <div class="admin-kpi-strip">
            <div class="admin-kpi-card">
                <div class="admin-kpi-card__icon"><?= icon('bar-chart', 24) ?></div>
                <div>
                    <div class="admin-kpi-card__val"><?= (int)$stats['total'] ?></div>
                    <div class="admin-kpi-card__label">Eventos no Período</div>
                </div>
            </div>
            <div class="admin-kpi-card">
                <div class="admin-kpi-card__icon admin-kpi-card__icon--blue"><?= icon('users', 24) ?></div>
                <div>
                    <div class="admin-kpi-card__val"><?= (int)$stats['visitas'] ?></div>
                    <div class="admin-kpi-card__label">Visitas Públicas</div>
                </div>
            </div>
            <div class="admin-kpi-card">
                <div class="admin-kpi-card__icon admin-kpi-card__icon--gold"><?= icon('shield', 24) ?></div>
                <div>
                    <div class="admin-kpi-card__val"><?= (int)$stats['visitas_admin'] + (int)$stats['logins_admin'] ?></div>
                    <div class="admin-kpi-card__label">Atividade Admin</div>
                </div>
            </div>
            <div class="admin-kpi-card">
                <div class="admin-kpi-card__icon admin-kpi-card__icon--purple"><?= icon('graduation-cap', 24) ?></div>
                <div>
                    <div class="admin-kpi-card__val"><?= (int)$stats['logins_aluno'] ?></div>
                    <div class="admin-kpi-card__label">Logins de Alunos</div>
                </div>
            </div>
        </div>

        <!-- Daily visits chart -->
        <?php
        $stmtChart = db()->prepare("
            SELECT DATE(created_at) AS dia, 
                   SUM(CASE WHEN action = 'visita_pagina' THEN 1 ELSE 0 END) AS visitas,
                   SUM(CASE WHEN user_type = 'aluno' AND action != 'visita_pagina' THEN 1 ELSE 0 END) AS alunos,
                   SUM(CASE WHEN user_type = 'admin' AND action != 'visita_admin' THEN 1 ELSE 0 END) AS admin
            FROM activity_logs 
            WHERE created_at >= DATE_SUB(NOW(), INTERVAL ? DAY)
            GROUP BY DATE(created_at)
            ORDER BY dia ASC
        ");
        $stmtChart->execute([$days]);
        $chartData = $stmtChart->fetchAll();
        ?>
        <?php if ($chartData): ?>
        <div class="admin-card" style="margin-bottom:24px;padding:24px">
            <h3 style="margin:0 0 16px;font-size:.98rem;font-family:var(--font-title)">Atividade nos últimos <?= $days ?> dias</h3>
            <div style="display:flex;align-items:end;gap:4px;height:160px">
                <?php $maxVal = max(array_map(function($r) { return max((int)$r['visitas'], (int)$r['alunos'], (int)$r['admin']); }, $chartData)) ?: 1; ?>
                <?php foreach ($chartData as $r): ?>
                    <div style="flex:1;height:100%;display:flex;flex-direction:column;justify-content:end;align-items:center">
                        <div style="width:100%;display:flex;flex-direction:column;gap:2px">
                            <div style="height:<?= round(((int)$r['admin'] / $maxVal) * 140) ?>px;background:var(--gold);border-radius:4px 4px 0 0" title="Admin: <?= (int)$r['admin'] ?>"></div>
                            <div style="height:<?= round(((int)$r['alunos'] / $maxVal) * 140) ?>px;background:var(--teal);border-radius:4px 4px 0 0" title="Alunos: <?= (int)$r['alunos'] ?>"></div>
                            <div style="height:<?= round(((int)$r['visitas'] / $maxVal) * 140) ?>px;background:var(--admin-sidebar);border-radius:4px 4px 0 0" title="Visitas: <?= (int)$r['visitas'] ?>"></div>
                        </div>
                        <span style="font-size:.65rem;color:var(--admin-text-muted);margin-top:4px;white-space:nowrap"><?= date('d/m', strtotime($r['dia'])) ?></span>
                    </div>
                <?php endforeach; ?>
            </div>
            <div style="display:flex;gap:20px;margin-top:12px;font-size:.8rem;color:var(--admin-text-muted)">
                <span style="display:flex;align-items:center;gap:6px"><span style="width:12px;height:12px;border-radius:3px;background:var(--admin-sidebar);display:inline-block"></span> Visitas</span>
                <span style="display:flex;align-items:center;gap:6px"><span style="width:12px;height:12px;border-radius:3px;background:var(--teal);display:inline-block"></span> Alunos</span>
                <span style="display:flex;align-items:center;gap:6px"><span style="width:12px;height:12px;border-radius:3px;background:var(--gold);display:inline-block"></span> Admin</span>
            </div>
        </div>
        <?php endif; ?>

        <!-- Filters -->
        <form method="GET" class="media-toolbar" style="justify-content:flex-start;gap:14px;align-items:flex-end">
            <div class="form__group" style="margin:0">
                <label class="form__label">Período</label>
                <select name="days" class="form__select" style="width:130px;padding:9px 12px">
                    <?php foreach ([1, 7, 15, 30, 60, 90] as $d): ?>
                        <option value="<?= $d ?>" <?= $days === $d ? 'selected' : '' ?>><?= $d ?> dias</option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="form__group" style="margin:0">
                <label class="form__label">Ação</label>
                <select name="action" class="form__select" style="padding:9px 12px">
                    <option value="">Todas</option>
                    <?php
                    $actions = db()->query("SELECT DISTINCT action FROM activity_logs ORDER BY action")->fetchAll(PDO::FETCH_COLUMN);
                    foreach ($actions as $a): ?>
                        <option value="<?= e($a) ?>" <?= $action === $a ? 'selected' : '' ?>><?= e($a) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="form__group" style="margin:0">
                <label class="form__label">Tipo</label>
                <select name="user_type" class="form__select" style="padding:9px 12px">
                    <option value="">Todos</option>
                    <option value="admin" <?= $userType === 'admin' ? 'selected' : '' ?>>Admin</option>
                    <option value="aluno" <?= $userType === 'aluno' ? 'selected' : '' ?>>Aluno</option>
                    <option value="visitante" <?= $userType === 'visitante' ? 'selected' : '' ?>>Visitante</option>
                </select>
            </div>
            <button type="submit" class="btn btn--primary btn--sm" style="height:40px"><?= icon('search', 15) ?> Filtrar</button>
        </form>

        <!-- Table -->
        <div class="admin-card">
            <div class="table-responsive">
                <table class="admin-table">
                    <thead>
                        <tr>
                            <th>Data/Hora</th>
                            <th>Tipo</th>
                            <th>Usuário</th>
                            <th>Ação</th>
                            <th>Detalhes</th>
                            <th>IP</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (!$logs): ?>
                            <tr><td colspan="6" style="text-align:center;color:var(--text-muted)">Nenhum registro encontrado.</td></tr>
                        <?php endif; ?>
                        <?php foreach ($logs as $log): ?>
                            <tr>
                                <td style="white-space:nowrap;font-size:.82rem"><?= formatDate($log['created_at'], 'd/m/Y H:i:s') ?></td>
                                <td>
                                    <span class="badge badge--<?= $log['user_type'] === 'admin' ? 'gold' : ($log['user_type'] === 'aluno' ? 'success' : 'outline') ?>" style="font-size:.75rem">
                                        <?= $log['user_type'] ?>
                                    </span>
                                </td>
                                <td><?= e($log['user_name'] ?: '-') ?></td>
                                <td><code style="font-size:.8rem"><?= e($log['action']) ?></code></td>
                                <td style="max-width:300px;overflow:hidden;text-overflow:ellipsis;font-size:.85rem"><?= e($log['details'] ?? '-') ?></td>
                                <td style="font-size:.8rem;color:var(--text-muted)"><?= e($log['ip_address'] ?? '-') ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
            <?php if ($total > $perPage): ?>
                <div style="padding:16px;display:flex;justify-content:center;gap:8px">
                    <?php for ($i = 1; $i <= ceil($total / $perPage); $i++): ?>
                        <a href="?days=<?= $days ?>&p=<?= $i ?>" class="btn btn--sm <?= $i === $page ? 'btn--primary' : 'btn--ghost' ?>"><?= $i ?></a>
                    <?php endfor; ?>
                </div>
            <?php endif; ?>
        </div>
    </main>
</div>
<?php require_once __DIR__ . '/../../includes/footer_admin.php'; ?>
