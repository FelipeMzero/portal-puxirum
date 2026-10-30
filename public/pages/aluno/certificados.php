<?php
require_once __DIR__ . '/../../../includes/bootstrap.php';

if (!$auth->isUserLoggedIn()) {
    redirect(APP_URL . '/pages/auth/login.php');
}

$user = $auth->getUser();
$db = db();

$stmt = $db->prepare("
    SELECT cert.id, cert.code, cert.issued_at, cert.course_id, cert.file_id,
           c.title AS course_title, m.path AS file_path, m.original_name
    FROM certificates cert
    JOIN courses c ON c.id = cert.course_id
    LEFT JOIN media m ON m.id = cert.file_id
    WHERE cert.user_id = ?
    ORDER BY cert.issued_at DESC
");
$stmt->execute([$user['id']]);
$certificates = $stmt->fetchAll();
$certCourseIds = array_column($certificates, 'course_id');

$stmt = $db->prepare("
    SELECT e.id, e.status, e.created_at, e.course_id, c.title AS course_title
    FROM enrollments e
    JOIN courses c ON c.id = e.course_id
    WHERE e.user_id = ?
    ORDER BY e.created_at DESC
");
$stmt->execute([$user['id']]);
$enrollments = $stmt->fetchAll();

$pending = array_values(array_filter($enrollments, fn($e) => $e['status'] === 'concluido' && !in_array($e['course_id'], $certCourseIds)));
$active = array_values(array_filter($enrollments, fn($e) => $e['status'] !== 'concluido'));

$stmt = $db->prepare("SELECT path FROM media WHERE id = ?");
$stmt->execute([$user['photo_id'] ?? 0]);
$avatar = $stmt->fetch();
$avatarPath = $avatar ? $avatar['path'] : null;

$pageTitle = 'Meus Certificados';
require_once __DIR__ . '/../../../includes/header.php';
?>

<section class="section section--dashboard">
    <div class="container">
        <div class="dashboard-grid">
            <aside class="dashboard-sidebar">
                <div class="user-profile">
                    <div class="user-profile__avatar-wrapper" onclick="document.getElementById('avatar-input').click()">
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
                    </div>
                    <div class="user-profile__info">
                        <h2 class="user-profile__name"><?= e($user['name']) ?></h2>
                        <p class="user-profile__email"><?= e($user['email']) ?></p>
                    </div>
                </div>

                <nav class="dashboard-nav">
                    <a href="<?= APP_URL ?>/pages/aluno/dashboard.php" class="dashboard-nav__link">
                        <?= icon('graduation-cap', 20) ?> Meus Cursos
                    </a>
                    <a href="<?= APP_URL ?>/pages/aluno/certificados.php" class="dashboard-nav__link active">
                        <?= icon('award', 20) ?> Meus Certificados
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

            <div class="dashboard-content">
                <header class="dashboard-content__header">
                    <h1 class="dashboard-content__title"><?= icon('award', 28) ?> Meus Certificados</h1>
                    <p class="dashboard-content__subtitle">Certificados emitidos para cursos concluídos</p>
                </header>

                <?php if (!empty($certificates)): ?>
                    <div class="certificates-grid" style="display:grid;grid-template-columns:repeat(auto-fill,minmax(300px,1fr));gap:20px">
                        <?php foreach ($certificates as $c): ?>
                            <div class="admin-card animate" style="overflow:hidden">
                                <div style="background:linear-gradient(135deg,var(--gold),#C4872A);padding:24px;text-align:center;color:#fff">
                                    <?= icon('award', 48) ?>
                                </div>
                                <div style="padding:20px">
                                    <h3 style="font-size:1.05rem;margin-bottom:8px"><?= e($c['course_title']) ?></h3>
                                    <p style="font-size:.85rem;color:var(--text-muted);margin-bottom:12px">Emitido em <?= formatDate($c['issued_at'], 'd/m/Y') ?></p>
                                    <div style="background:var(--bg-gray);border-radius:6px;padding:8px 12px;font-size:.8rem;margin-bottom:12px">
                                        <span style="color:var(--text-muted)">Código:</span>
                                        <code style="font-weight:600"><?= e($c['code']) ?></code>
                                    </div>
                                    <?php if ($c['file_path']): ?>
                                        <a href="<?= imagem($c['file_path']) ?>"
                                           class="btn btn--gold btn--sm" target="_blank" rel="noopener noreferrer" style="width:100%">
                                            <?= icon('download', 16) ?> Baixar PDF
                                        </a>
                                    <?php elseif (!$c['file_id']): ?>
                                        <p style="font-size:.8rem;color:var(--text-muted);text-align:center">Aguardando validação</p>
                                    <?php endif; ?>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>

                <?php if (!empty($pending)): ?>
                    <div class="admin-card" style="margin-top:24px">
                        <div class="admin-card__header">
                            <h3><?= icon('clock', 18) ?> Aguardando Emissão</h3>
                            <span class="badge badge--warning"><?= count($pending) ?></span>
                        </div>
                        <div class="table-responsive"><table class="admin-table">
                            <thead>
                                <tr><th>Curso</th><th>Conclusão</th><th>Status</th></tr>
                            </thead>
                            <tbody>
                                <?php foreach ($pending as $e): ?>
                                <tr>
                                    <td><?= e($e['course_title']) ?></td>
                                    <td><?= formatDate($e['created_at'], 'd/m/Y') ?></td>
                                    <td><span class="badge badge--warning">Aguardando validação</span></td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table></div>
                        <p style="padding:16px 20px;margin:0;font-size:.85rem;color:var(--text-muted)">
                            Seu certificado será disponibilizado aqui após a validação pela coordenação.
                        </p>
                    </div>
                <?php endif; ?>

                <?php if (empty($certificates) && empty($pending) && !empty($active)): ?>
                    <div class="empty-state animate">
                        <div class="empty-state__icon"><?= icon('graduation-cap', 48) ?></div>
                        <h3 class="empty-state__title">Continue seus estudos</h3>
                        <p class="empty-state__text">Você ainda não concluiu nenhum curso. Continue assistindo as aulas para obter seu certificado!</p>
                        <a href="<?= APP_URL ?>/pages/aluno/dashboard.php" class="btn btn--primary">Ir para Meus Cursos</a>
                    </div>
                <?php endif; ?>

                <?php if (empty($certificates) && empty($pending) && empty($active)): ?>
                    <div class="empty-state animate">
                        <div class="empty-state__icon"><?= icon('book-open', 48) ?></div>
                        <h3 class="empty-state__title">Nenhum curso encontrado</h3>
                        <p class="empty-state__text">Matricule-se em um curso para começar sua jornada de aprendizado!</p>
                        <a href="<?= APP_URL ?>/pages/cursos.php" class="btn btn--primary">Ver Cursos Disponíveis</a>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</section>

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
</script>

<?php require_once __DIR__ . '/../../../includes/footer.php'; ?>
