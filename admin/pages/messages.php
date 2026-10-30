<?php
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../config/app.php';
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/helpers.php';
requirePermission('messages');

// Marcar como lida
if (isset($_GET['read']) && is_numeric($_GET['read'])) {
    if (!verifyCsrf($_GET['csrf_token'] ?? '')) { header('Location: messages.php?error=token'); exit; }
    db()->prepare('UPDATE contacts SET read_at = NOW() WHERE id = ?')->execute([(int)$_GET['read']]);
    header('Location: messages.php'); exit;
}

// Excluir
if (isset($_GET['delete']) && is_numeric($_GET['delete'])) {
    if (!verifyCsrf($_GET['csrf_token'] ?? '')) { header('Location: messages.php?error=token'); exit; }
    db()->prepare('DELETE FROM contacts WHERE id = ?')->execute([(int)$_GET['delete']]);
    header('Location: messages.php?deleted=1'); exit;
}

// Marcar todas como lidas
if (isset($_GET['readall'])) {
    if (!verifyCsrf($_GET['csrf_token'] ?? '')) { header('Location: messages.php?error=token'); exit; }
    db()->exec('UPDATE contacts SET read_at = NOW() WHERE read_at IS NULL');
    header('Location: messages.php?read_all=1'); exit;
}

$messages = db()->query('SELECT * FROM contacts ORDER BY read_at IS NOT NULL ASC, created_at DESC')->fetchAll();
$unread = 0;
foreach ($messages as $m) if (!$m['read_at']) $unread++;
$readCount = count($messages) - $unread;

$pageTitle = 'Mensagens de Contato';
$basePath = '../';
$adminPath = '../';
require_once __DIR__ . '/../../includes/header_admin.php';
?>

<div class="admin-wrapper">
    <?php require_once __DIR__ . '/../includes/sidebar.php'; ?>
    <main class="admin-main">
        <div class="admin-main__header">
            <div>
                <h1 class="admin-main__title"><?= icon('mail', 26) ?> Central de Mensagens</h1>
                <p class="admin-main__subtitle">Acompanhe e responda às mensagens enviadas pelo formulário Fale Conosco do portal.</p>
            </div>
            <div style="display:flex;gap:10px;flex-wrap:wrap">
                <a href="support-requests.php" class="btn btn--outline btn--sm"><?= icon('life-buoy', 15) ?> Solicitações de Senha</a>
                <?php if ($unread): ?>
                    <a href="messages.php?readall=1&csrf_token=<?= csrfToken() ?>" class="btn btn--primary btn--sm"><?= icon('check-circle', 15) ?> Marcar Todas como Lidas</a>
                <?php endif; ?>
            </div>
        </div>

        <div class="admin-kpi-strip">
            <div class="admin-kpi-card">
                <div class="admin-kpi-card__icon"><?= icon('mail', 24) ?></div>
                <div>
                    <div class="admin-kpi-card__val"><?= count($messages) ?></div>
                    <div class="admin-kpi-card__label">Mensagens Recebidas</div>
                </div>
            </div>
            <div class="admin-kpi-card">
                <div class="admin-kpi-card__icon admin-kpi-card__icon--gold"><?= icon('clock', 24) ?></div>
                <div>
                    <div class="admin-kpi-card__val"><?= $unread ?></div>
                    <div class="admin-kpi-card__label">Não Lidas</div>
                </div>
            </div>
            <div class="admin-kpi-card">
                <div class="admin-kpi-card__icon admin-kpi-card__icon--blue"><?= icon('check-circle', 24) ?></div>
                <div>
                    <div class="admin-kpi-card__val"><?= $readCount ?></div>
                    <div class="admin-kpi-card__label">Lidas / Arquivadas</div>
                </div>
            </div>
        </div>

        <?php if (isset($_GET['deleted'])): ?><div class="alert alert--success animate"><?= icon('check-circle', 18) ?> Mensagem excluída com sucesso!</div><?php endif; ?>
        <?php if (isset($_GET['read_all'])): ?><div class="alert alert--success animate"><?= icon('check-circle', 18) ?> Todas as mensagens foram marcadas como lidas!</div><?php endif; ?>

        <?php if (empty($messages)): ?>
            <div class="admin-card" style="padding:64px 32px;text-align:center">
                <div style="color:var(--gold);margin-bottom:16px"><?= icon('mail-open', 52) ?></div>
                <h3 style="font-family:var(--font-title);color:var(--brown-dark);margin-bottom:8px">Caixa de entrada vazia</h3>
                <p style="color:var(--admin-text-muted)">Nenhuma mensagem foi recebida pelo formulário de contato até o momento.</p>
            </div>
        <?php else: ?>
            <div class="admin-card" style="margin-bottom:20px">
                <div class="admin-card__header">
                    <div class="media-filter-pills">
                        <button type="button" class="media-filter-pill active" onclick="filterMessages('all', this)">Todas <span class="media-filter-pill__count"><?= count($messages) ?></span></button>
                        <button type="button" class="media-filter-pill" onclick="filterMessages('unread', this)">Não Lidas <span class="media-filter-pill__count"><?= $unread ?></span></button>
                        <button type="button" class="media-filter-pill" onclick="filterMessages('read', this)">Lidas <span class="media-filter-pill__count"><?= $readCount ?></span></button>
                    </div>
                    <div style="position:relative;min-width:240px">
                        <span style="position:absolute;left:12px;top:50%;transform:translateY(-50%);color:var(--admin-text-muted);pointer-events:none"><?= icon('search', 15) ?></span>
                        <input type="search" id="msgSearchInput" class="form__input" placeholder="Buscar remetente, e-mail ou assunto..." style="padding:8px 12px 8px 36px;font-size:.82rem" oninput="applyMessageFilters()">
                    </div>
                </div>
            </div>

            <div style="display:flex;flex-direction:column;gap:12px" id="messagesContainer">
                <?php foreach ($messages as $m):
                    $isUnread = empty($m['read_at']);
                    $parts = preg_split('/\s+/', trim($m['name'] ?: 'CT'));
                    $inits = mb_strtoupper(mb_substr($parts[0], 0, 1) . (isset($parts[1]) ? mb_substr(end($parts), 0, 1) : ''));
                ?>
                <div class="admin-card msg-card <?= $isUnread ? 'msg-card--unread' : '' ?>" data-status="<?= $isUnread ? 'unread' : 'read' ?>">
                    <div class="msg-header" onclick="toggleMsg(<?= $m['id'] ?>)" style="padding:18px 24px;cursor:pointer;display:flex;justify-content:space-between;align-items:center;gap:14px;flex-wrap:wrap">
                        <div class="user-cell" style="flex:1;min-width:220px">
                            <div class="user-cell__avatar user-cell__avatar--round <?= $isUnread ? 'user-cell__avatar--gold' : '' ?>">
                                <?= e($inits) ?>
                            </div>
                            <div class="user-cell__info">
                                <div style="display:flex;align-items:center;gap:8px;flex-wrap:wrap">
                                    <span class="user-cell__name"><?= e($m['name']) ?></span>
                                    <?php if ($isUnread): ?>
                                        <span class="badge badge--gold" style="padding:2px 8px;font-size:.66rem">Nova</span>
                                    <?php endif; ?>
                                    <?php if ($m['subject']): ?>
                                        <span class="badge badge--outline" style="font-size:.72rem"><?= e($m['subject']) ?></span>
                                    <?php endif; ?>
                                </div>
                                <div class="user-cell__sub"><?= e($m['email']) ?></div>
                            </div>
                        </div>

                        <div style="display:flex;align-items:center;gap:12px;flex-shrink:0">
                            <span style="color:var(--admin-text-muted);font-size:.8rem"><?= formatDate($m['created_at'], 'd/m/Y H:i') ?></span>
                            <span class="msg-toggle btn btn--ghost btn--sm" style="padding:5px 10px;font-size:.76rem">Abrir <?= icon('chevron-down', 14) ?></span>
                        </div>
                    </div>

                    <div id="msg-body-<?= $m['id'] ?>" class="msg-body" style="display:none;padding:0 24px 22px;border-top:1px solid #f1f5f9">
                        <?php if ($m['subject']): ?>
                            <div style="font-weight:800;margin:14px 0 8px;color:var(--admin-text);font-size:.95rem">Assunto: <?= e($m['subject']) ?></div>
                        <?php endif; ?>
                        <div style="background:#f8fafc;border:1px solid #e2e8f0;border-radius:12px;padding:16px 18px;line-height:1.7;font-size:.9rem;margin:12px 0 16px;color:#1e293b"><?= nl2br(e($m['message'])) ?></div>

                        <div style="display:flex;gap:8px;flex-wrap:wrap">
                            <?php if ($isUnread): ?>
                                <a href="messages.php?read=<?= $m['id'] ?>&csrf_token=<?= csrfToken() ?>" class="btn btn--primary btn--sm"><?= icon('check-circle', 15) ?> Marcar como Lida</a>
                            <?php endif; ?>
                            <a href="mailto:<?= e($m['email']) ?>?subject=Re: <?= rawurlencode($m['subject'] ?: 'Contato Portal Puxirum') ?>" class="btn btn--outline btn--sm"><?= icon('mail', 15) ?> Responder por E-mail</a>
                            <button type="button" class="btn btn--outline btn--sm" onclick="copyEmail('<?= e(addslashes($m['email'])) ?>', this)"><?= icon('clipboard', 14) ?> Copiar E-mail</button>
                            <a href="messages.php?delete=<?= $m['id'] ?>&csrf_token=<?= csrfToken() ?>" class="btn btn--danger btn--sm" onclick="return confirm('Excluir esta mensagem?')"><?= icon('trash', 14) ?> Excluir</a>
                        </div>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </main>
</div>

<script>
var currentMsgFilter = 'all';
function filterMessages(status, btn) {
    currentMsgFilter = status;
    document.querySelectorAll('.media-filter-pill').forEach(p => p.classList.remove('active'));
    if (btn) btn.classList.add('active');
    applyMessageFilters();
}

function applyMessageFilters() {
    var q = (document.getElementById('msgSearchInput')?.value || '').toLowerCase().trim();
    document.querySelectorAll('#messagesContainer .msg-card').forEach(function(card) {
        var stMatch = (currentMsgFilter === 'all' || card.getAttribute('data-status') === currentMsgFilter);
        var txtMatch = (!q || (card.textContent || '').toLowerCase().indexOf(q) !== -1);
        card.style.display = (stMatch && txtMatch) ? '' : 'none';
    });
}

function toggleMsg(id) {
    const body = document.getElementById('msg-body-' + id);
    const toggle = body.parentElement.querySelector('.msg-toggle');
    const isOpen = body.style.display !== 'none';
    body.style.display = isOpen ? 'none' : 'block';
    toggle.innerHTML = isOpen ? 'Abrir <?= icon('chevron-down', 14) ?>' : 'Fechar <?= icon('chevron-up', 14) ?>';
}

function copyEmail(email, btn) {
    if (navigator.clipboard && navigator.clipboard.writeText) {
        navigator.clipboard.writeText(email).then(() => {
            const orig = btn.innerHTML;
            btn.innerHTML = '<?= icon('check-circle', 14) ?> Copiado!';
            setTimeout(() => { btn.innerHTML = orig; }, 2000);
        });
    }
}
</script>

<?php require_once __DIR__ . '/../../includes/footer_admin.php'; ?>
