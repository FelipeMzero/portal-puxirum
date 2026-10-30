<?php
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../config/app.php';
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/helpers.php';
requirePermission('messages');

$db = db();
$error = null;
$generatedReset = null;

if (isset($_POST['action']) && $_POST['action'] === 'generate') {
    if (!verifyCsrf($_POST['csrf_token'] ?? '')) {
        $error = 'Token de segurança inválido. Tente novamente.';
    } else {
        $requestId = (int)$_POST['request_id'];
        $userId    = (int)$_POST['user_id'];
        $tempPass  = (string)random_int(100000, 999999);
        $hashedPass = password_hash($tempPass, PASSWORD_BCRYPT);

        try {
            $db->beginTransaction();

            $expires = date('Y-m-d H:i:s', strtotime('+48 hours'));
            $stmt = $db->prepare("UPDATE users SET password = ?, temp_password = 1, temp_password_expires_at = ? WHERE id = ?");
            $stmt->execute([$hashedPass, $expires, $userId]);

            $stmt = $db->prepare("UPDATE password_reset_requests SET status = 'resolved' WHERE id = ?");
            $stmt->execute([$requestId]);

            $uStmt = $db->prepare("SELECT name, email, phone FROM users WHERE id = ?");
            $uStmt->execute([$userId]);
            $uData = $uStmt->fetch() ?: [];

            $db->commit();
            logActivity('gerar_senha_aluno', 'Gerou senha temporária para aluno ID ' . $userId);

            $generatedReset = [
                'name'  => $uData['name'] ?? 'Estudante',
                'email' => $uData['email'] ?? '',
                'phone' => preg_replace('/\D/', '', $uData['phone'] ?? ''),
                'code'  => $tempPass,
            ];
        } catch (Exception $e) {
            $db->rollBack();
            $error = "Erro ao gerar senha: " . $e->getMessage();
        }
    }
}

$sql = "SELECT r.*, u.name, u.email, u.cpf, u.phone
        FROM password_reset_requests r
        JOIN users u ON u.id = r.user_id
        WHERE r.status = 'pending'
        ORDER BY r.created_at ASC";
$requests = $db->query($sql)->fetchAll();

$resolvedCount = (int)$db->query("SELECT COUNT(*) FROM password_reset_requests WHERE status = 'resolved'")->fetchColumn();

$pageTitle = 'Solicitações de Suporte & Senha';
require_once __DIR__ . '/../../includes/header_admin.php';
?>

<div class="admin-wrapper">
    <?php require_once __DIR__ . '/../includes/sidebar.php'; ?>
    <main class="admin-main">
        <div class="admin-main__header">
            <div>
                <h1 class="admin-main__title"><?= icon('life-buoy', 26) ?> Solicitações de Suporte (Senhas)</h1>
                <p class="admin-main__subtitle">Atenda pedidos de recuperação de senha dos estudantes com geração de código temporário (válido por 48h).</p>
            </div>
            <a href="messages.php" class="btn btn--outline btn--sm"><?= icon('mail', 15) ?> Ver Mensagens de Contato</a>
        </div>

        <div class="admin-kpi-strip">
            <div class="admin-kpi-card">
                <div class="admin-kpi-card__icon admin-kpi-card__icon--gold"><?= icon('clock', 24) ?></div>
                <div>
                    <div class="admin-kpi-card__val"><?= count($requests) ?></div>
                    <div class="admin-kpi-card__label">Pedidos Pendentes</div>
                </div>
            </div>
            <div class="admin-kpi-card">
                <div class="admin-kpi-card__icon"><?= icon('check-circle', 24) ?></div>
                <div>
                    <div class="admin-kpi-card__val"><?= $resolvedCount ?></div>
                    <div class="admin-kpi-card__label">Atendimentos Concluídos</div>
                </div>
            </div>
        </div>

        <?php if ($error): ?>
            <div class="alert alert--danger animate"><?= icon('alert-triangle', 18) ?> <?= e($error) ?></div>
        <?php endif; ?>

        <?php if ($generatedReset):
            $waMessage = "Olá, " . $generatedReset['name'] . "! Sua senha temporária de acesso ao Portal Puxirum foi gerada:\n\n"
                       . "E-mail: " . $generatedReset['email'] . "\n"
                       . "Senha Temporária: " . $generatedReset['code'] . "\n\n"
                       . "Acesse " . APP_URL . "/pages/login.php em até 48h para definir sua nova senha.";
            $waLink = $generatedReset['phone'] ? ('https://wa.me/55' . ltrim($generatedReset['phone'], '55') . '?text=' . rawurlencode($waMessage)) : '';
        ?>
            <div class="admin-card animate" style="margin-bottom:24px;border:2px solid var(--gold)">
                <div class="admin-card__header" style="background:linear-gradient(135deg, var(--gold) 0%, #82781f 100%);color:#fff">
                    <h3 style="color:#fff"><?= icon('check-circle', 18) ?> Senha Temporária Gerada para <?= e($generatedReset['name']) ?></h3>
                    <span class="badge" style="background:rgba(255,255,255,.2);color:#fff">Expira em 48h</span>
                </div>
                <div class="admin-card__body">
                    <div id="resetCopyBox" style="background:#f8fafc;border:1px solid #e2e8f0;border-radius:12px;padding:16px;font-family:monospace;font-size:.9rem;line-height:1.6;white-space:pre-wrap;margin-bottom:16px"><?= e($waMessage) ?></div>
                    <div style="display:flex;gap:10px;flex-wrap:wrap;align-items:center">
                        <button type="button" class="btn btn--primary" onclick="copyResetText(this)">
                            <?= icon('clipboard', 16) ?> Copiar Mensagem
                        </button>
                        <?php if ($waLink): ?>
                            <a href="<?= e($waLink) ?>" target="_blank" rel="noopener noreferrer" class="btn btn--gold">
                                <?= icon('message-circle', 16) ?> Enviar direto no WhatsApp
                            </a>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
            <script>
            function copyResetText(btn) {
                var txt = document.getElementById('resetCopyBox')?.innerText || '';
                if (navigator.clipboard && navigator.clipboard.writeText) {
                    navigator.clipboard.writeText(txt).then(function() {
                        var orig = btn.innerHTML;
                        btn.innerHTML = '<?= icon('check-circle', 16) ?> Copiado!';
                        setTimeout(function() { btn.innerHTML = orig; }, 2200);
                    });
                }
            }
            </script>
        <?php endif; ?>

        <div class="admin-card">
            <div class="admin-card__header">
                <h3><?= icon('life-buoy', 18) ?> Solicitações Pendentes (<?= count($requests) ?>)</h3>
            </div>
            <div class="table-responsive">
                <table class="admin-table">
                    <thead>
                        <tr>
                            <th>Solicitado em</th>
                            <th>Estudante</th>
                            <th>CPF</th>
                            <th>Contato WhatsApp</th>
                            <th>Ação</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($requests)): ?>
                            <tr>
                                <td colspan="5" style="text-align:center;padding:56px 24px;color:var(--admin-text-muted)">
                                    <?= icon('check-circle', 36) ?>
                                    <div style="margin-top:10px;font-weight:700;color:var(--admin-text)">Nenhuma solicitação pendente no momento!</div>
                                    <div style="font-size:.82rem">Todos os pedidos de recuperação de senha foram atendidos.</div>
                                </td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($requests as $r):
                                $parts = preg_split('/\s+/', trim($r['name'] ?: 'AL'));
                                $inits = mb_strtoupper(mb_substr($parts[0], 0, 1) . (isset($parts[1]) ? mb_substr(end($parts), 0, 1) : ''));
                                $cleanPhone = preg_replace('/\D/', '', $r['phone'] ?? '');
                            ?>
                                <tr>
                                    <td style="font-size:.84rem;color:var(--admin-text-muted)"><?= formatDate($r['created_at'], 'd/m/Y H:i') ?></td>
                                    <td>
                                        <div class="user-cell">
                                            <div class="user-cell__avatar user-cell__avatar--round"><?= e($inits) ?></div>
                                            <div class="user-cell__info">
                                                <div class="user-cell__name"><?= e($r['name']) ?></div>
                                                <div class="user-cell__sub"><?= e($r['email']) ?></div>
                                            </div>
                                        </div>
                                    </td>
                                    <td><code style="font-size:.8rem;background:#f1f5f9;padding:3px 8px;border-radius:6px"><?= e($r['cpf'] ?: '—') ?></code></td>
                                    <td>
                                        <?php if ($cleanPhone): ?>
                                            <a href="https://wa.me/55<?= ltrim($cleanPhone, '55') ?>" target="_blank" rel="noopener noreferrer" class="badge badge--success" style="text-decoration:none;gap:5px">
                                                <?= icon('message-circle', 13) ?> <?= e($r['phone']) ?>
                                            </a>
                                        <?php else: ?>
                                            <span style="color:var(--admin-text-muted)">Não informado</span>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <form action="" method="POST" onsubmit="return confirm('Gerar senha temporária de 6 dígitos para <?= e(addslashes($r['name'])) ?>?')">
                                            <input type="hidden" name="csrf_token" value="<?= csrfToken() ?>">
                                            <input type="hidden" name="action" value="generate">
                                            <input type="hidden" name="request_id" value="<?= (int)$r['id'] ?>">
                                            <input type="hidden" name="user_id" value="<?= (int)$r['user_id'] ?>">
                                            <button type="submit" class="btn btn--primary btn--sm">
                                                <?= icon('key', 14) ?> Gerar Senha (48h)
                                            </button>
                                        </form>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </main>
</div>

<?php require_once __DIR__ . '/../../includes/footer_admin.php'; ?>
