<?php
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../config/app.php';
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/helpers.php';
requireSuperAdmin();
ensureUnifiedAdminSchema();

$db = db();
$error = null;
$success = null;
$editing = null;

$availableModules = [
    'courses'      => ['label' => 'Cursos & Builder de Aulas', 'icon' => 'graduation-cap', 'group' => 'LMS & Ensino'],
    'forum'        => ['label' => 'Fórum & Dúvidas dos Alunos', 'icon' => 'message-square', 'group' => 'LMS & Ensino'],
    'materials'    => ['label' => 'Materiais Educativos', 'icon' => 'book', 'group' => 'LMS & Ensino'],
    'certificates' => ['label' => 'Certificados & Turmas', 'icon' => 'award', 'group' => 'LMS & Ensino'],
    'documents'    => ['label' => 'Documentos dos Alunos', 'icon' => 'file-text', 'group' => 'LMS & Ensino'],
    'posts'        => ['label' => 'Notícias & Artigos', 'icon' => 'newspaper', 'group' => 'Portal & Conteúdo'],
    'media'        => ['label' => 'Biblioteca de Mídia & Galeria', 'icon' => 'image', 'group' => 'Portal & Conteúdo'],
    'testimonials' => ['label' => 'Depoimentos', 'icon' => 'heart', 'group' => 'Portal & Conteúdo'],
    'partners'     => ['label' => 'Parceiros', 'icon' => 'building', 'group' => 'Portal & Conteúdo'],
    'team'         => ['label' => 'Membros da Equipe', 'icon' => 'users', 'group' => 'Portal & Conteúdo'],
    'messages'     => ['label' => 'Mensagens & Suporte de Senha', 'icon' => 'mail', 'group' => 'Atendimento & Sistema'],
    'users'        => ['label' => 'Gestão de Alunos & Professores', 'icon' => 'users', 'group' => 'Atendimento & Sistema'],
    'admins'       => ['label' => 'Gerenciar E-mails & Funções', 'icon' => 'user-edit', 'group' => 'Atendimento & Sistema'],
    'logs'         => ['label' => 'Logs & Auditoria', 'icon' => 'bar-chart', 'group' => 'Atendimento & Sistema'],
];

// Ativar / Desativar acesso
if (isset($_GET['toggle_active']) && is_numeric($_GET['toggle_active'])) {
    if (!verifyCsrf($_GET['csrf_token'] ?? '')) {
        $error = 'Token inválido.';
    } else {
        $id = (int)$_GET['toggle_active'];
        if ($id === (int)$_SESSION['admin_id']) {
            $error = 'Você não pode desativar seu próprio usuário.';
        } else {
            $stmt = $db->prepare("SELECT email, active FROM admin_users WHERE id = ?");
            $stmt->execute([$id]);
            $target = $stmt->fetch();
            if ($target) {
                $newActive = (int)$target['active'] ? 0 : 1;
                $db->prepare("UPDATE admin_users SET active = ? WHERE id = ?")->execute([$newActive, $id]);
                try {
                    $db->prepare("UPDATE teachers SET active = ? WHERE LOWER(email) = LOWER(?)")->execute([$newActive, $target['email']]);
                    $db->prepare("UPDATE news_editors SET active = ? WHERE LOWER(email) = LOWER(?)")->execute([$newActive, $target['email']]);
                } catch (PDOException $e) {}
                logActivity('status_admin', ($newActive ? 'Ativou' : 'Desativou') . " acesso de {$target['email']}");
                header('Location: admins.php?saved=1');
                exit;
            }
        }
    }
}

// Excluir acesso
if (isset($_GET['delete']) && is_numeric($_GET['delete'])) {
    if (!verifyCsrf($_GET['csrf_token'] ?? '')) {
        $error = 'Token inválido.';
    } else {
        $id = (int)$_GET['delete'];
        if ($id === (int)$_SESSION['admin_id']) {
            $error = 'Você não pode excluir seu próprio usuário.';
        } else {
            $stmt = $db->prepare("SELECT email FROM admin_users WHERE id = ?");
            $stmt->execute([$id]);
            $delEmail = $stmt->fetchColumn();
            $db->prepare("DELETE FROM admin_users WHERE id = ?")->execute([$id]);
            logActivity('excluir_admin', "Excluído ID $id ($delEmail)");
            header('Location: admins.php?deleted=1');
            exit;
        }
    }
}

// Redefinir senha temporária
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'reset_password') {
    if (!verifyCsrf($_POST['csrf_token'] ?? '')) {
        $error = 'Token inválido.';
    } else {
        $id = (int)($_POST['admin_id'] ?? 0);
        $stmt = $db->prepare("SELECT * FROM admin_users WHERE id = ?");
        $stmt->execute([$id]);
        $target = $stmt->fetch();
        if ($target) {
            $tempCode = str_pad((string)random_int(10000000, 99999999), 8, '0', STR_PAD_LEFT);
            $hash = password_hash($tempCode, PASSWORD_BCRYPT);
            $expires = date('Y-m-d H:i:s', strtotime('+48 hours'));

            $db->prepare("UPDATE admin_users SET password = ?, temp_password = 1, temp_password_expires_at = ? WHERE id = ?")
               ->execute([$hash, $expires, $id]);

            try {
                $db->prepare("UPDATE teachers SET password = ?, temp_password = 1, temp_password_expires_at = ? WHERE LOWER(email) = LOWER(?)")
                   ->execute([$hash, $expires, $target['email']]);
                $db->prepare("UPDATE news_editors SET password = ?, temp_password = 1, temp_password_expires_at = ? WHERE LOWER(email) = LOWER(?)")
                   ->execute([$hash, $expires, $target['email']]);
            } catch (PDOException $e) {}

            $perms = parsePermissionsList($target['permissions'] ?? '');
            $labels = [];
            if ($target['role'] === 'superadmin' || in_array('*', $perms, true)) {
                $labels[] = 'Acesso Total (Super Admin)';
            } else {
                foreach ($perms as $pk) {
                    if (isset($availableModules[$pk])) {
                        $labels[] = $availableModules[$pk]['label'];
                    }
                }
            }

            $_SESSION['welcome_created_user'] = [
                'id' => $id,
                'name' => $target['name'] ?: $target['email'],
                'email' => $target['email'],
                'tempCode' => $tempCode,
                'functions' => implode(', ', $labels),
                'isReset' => true
            ];
            logActivity('reset_senha_admin', "Redefiniu senha temporária para {$target['email']}");
            header('Location: admins.php');
            exit;
        }
    }
}

// Carregar registro para edição
if (isset($_GET['edit']) && is_numeric($_GET['edit'])) {
    $stmt = $db->prepare("SELECT * FROM admin_users WHERE id = ?");
    $stmt->execute([(int)$_GET['edit']]);
    $editing = $stmt->fetch() ?: null;
}

// Salvar (Criar ou Editar e-mail e funções)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && !isset($_POST['action'])) {
    if (!verifyCsrf($_POST['csrf_token'] ?? '')) {
        $error = 'Token inválido. Recarregue a página.';
    } else {
        $id              = (int)($_POST['id'] ?? 0);
        $email           = trim($_POST['email'] ?? '');
        $name            = trim($_POST['name'] ?? '');
        $cpf             = preg_replace('/[^0-9]/', '', $_POST['cpf'] ?? '');
        $phone           = trim($_POST['phone'] ?? '');
        $role            = ($_POST['role'] ?? 'editor') === 'superadmin' ? 'superadmin' : 'editor';
        $active          = isset($_POST['active']) ? 1 : 0;
        $selectedModules = array_values(array_intersect(array_keys($availableModules), (array)($_POST['modules'] ?? [])));
        $newPassword     = trim($_POST['new_password'] ?? '');
        $linkedCourses   = array_map('intval', (array)($_POST['course_ids'] ?? []));

        if (!$email || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $error = 'Informe um endereço de e-mail válido.';
        } elseif ($role !== 'superadmin' && empty($selectedModules)) {
            $error = 'Selecione pelo menos uma função para este e-mail gerenciar.';
        } else {
            if ($name === '') {
                $prefix = ucfirst(explode('@', $email)[0]);
                $name = $prefix;
            }

            $permissionsJson = ($role === 'superadmin')
                ? json_encode(['*'])
                : json_encode($selectedModules);

            if ($id > 0) {
                $stmt = $db->prepare("SELECT id FROM admin_users WHERE LOWER(email) = LOWER(?) AND id != ?");
                $stmt->execute([$email, $id]);
                if ($stmt->fetch()) {
                    $error = 'Este e-mail já está cadastrado em outro acesso.';
                } else {
                    if ($id === (int)$_SESSION['admin_id']) {
                        $active = 1; // Impede desativar a si mesmo
                    }
                    if (!empty($newPassword)) {
                        $hash = password_hash($newPassword, PASSWORD_BCRYPT);
                        $db->prepare("UPDATE admin_users SET name = ?, email = ?, cpf = ?, phone = ?, password = ?, role = ?, permissions = ?, active = ?, temp_password = 0, temp_password_expires_at = NULL WHERE id = ?")
                           ->execute([$name, $email, $cpf ?: null, $phone ?: null, $hash, $role, $permissionsJson, $active, $id]);
                    } else {
                        $db->prepare("UPDATE admin_users SET name = ?, email = ?, cpf = ?, phone = ?, role = ?, permissions = ?, active = ? WHERE id = ?")
                           ->execute([$name, $email, $cpf ?: null, $phone ?: null, $role, $permissionsJson, $active, $id]);
                    }

                    // Sincroniza tabela teachers se tiver função de cursos/fórum
                    $stmtAdm = $db->prepare("SELECT * FROM admin_users WHERE id = ?");
                    $stmtAdm->execute([$id]);
                    $updatedAdmin = $stmtAdm->fetch();
                    if ($updatedAdmin) {
                        $teacherId = syncAdminTeacherProfile($updatedAdmin);
                        if ($teacherId && isset($_POST['course_ids_submitted'])) {
                            $db->prepare("DELETE FROM course_teachers WHERE teacher_id = ?")->execute([$teacherId]);
                            $insCt = $db->prepare("INSERT IGNORE INTO course_teachers (course_id, teacher_id) VALUES (?, ?)");
                            foreach ($linkedCourses as $cid) {
                                if ($cid > 0) $insCt->execute([$cid, $teacherId]);
                            }
                        }
                    }

                    logActivity('editar_admin', "Atualizou funções de $name ($email)");
                    header('Location: admins.php?saved=1');
                    exit;
                }
            } else {
                $stmt = $db->prepare("SELECT id FROM admin_users WHERE LOWER(email) = LOWER(?)");
                $stmt->execute([$email]);
                if ($stmt->fetch()) {
                    $error = 'Este e-mail já possui cadastro. Edite o registro existente para ajustar suas funções.';
                } else {
                    $tempCode = $newPassword !== '' ? $newPassword : str_pad((string)random_int(10000000, 99999999), 8, '0', STR_PAD_LEFT);
                    $isTemp = $newPassword === '' ? 1 : 0;
                    $hash = password_hash($tempCode, PASSWORD_BCRYPT);
                    $expires = $isTemp ? date('Y-m-d H:i:s', strtotime('+48 hours')) : null;

                    $db->prepare("INSERT INTO admin_users (name, email, cpf, phone, password, temp_password, temp_password_expires_at, role, permissions, active) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)")
                       ->execute([$name, $email, $cpf ?: null, $phone ?: null, $hash, $isTemp, $expires, $role, $permissionsJson, $active]);
                    $newAdminId = (int)$db->lastInsertId();

                    $stmtAdm = $db->prepare("SELECT * FROM admin_users WHERE id = ?");
                    $stmtAdm->execute([$newAdminId]);
                    $createdAdmin = $stmtAdm->fetch();
                    if ($createdAdmin) {
                        $teacherId = syncAdminTeacherProfile($createdAdmin);
                        if ($teacherId && !empty($linkedCourses)) {
                            $insCt = $db->prepare("INSERT IGNORE INTO course_teachers (course_id, teacher_id) VALUES (?, ?)");
                            foreach ($linkedCourses as $cid) {
                                if ($cid > 0) $insCt->execute([$cid, $teacherId]);
                            }
                        }
                    }

                    $labels = [];
                    if ($role === 'superadmin') {
                        $labels[] = 'Acesso Total (Super Admin)';
                    } else {
                        foreach ($selectedModules as $pk) {
                            if (isset($availableModules[$pk])) {
                                $labels[] = $availableModules[$pk]['label'];
                            }
                        }
                    }

                    logActivity('criar_admin', "Cadastrou e-mail $email com funções: " . implode(', ', $labels));

                    $_SESSION['welcome_created_user'] = [
                        'id' => $newAdminId,
                        'name' => $name,
                        'email' => $email,
                        'tempCode' => $tempCode,
                        'functions' => implode(', ', $labels),
                        'isReset' => false
                    ];

                    header('Location: admins.php?created=1');
                    exit;
                }
            }
        }
    }
}

$admins = $db->query("SELECT * FROM admin_users ORDER BY role DESC, active DESC, created_at ASC")->fetchAll();
$superAdminCount = count(array_filter($admins, fn($a) => $a['role'] === 'superadmin' || in_array('*', parsePermissionsList($a['permissions'] ?? ''), true)));
$customAdminCount = count($admins) - $superAdminCount;
$activeAdminCount = count(array_filter($admins, fn($a) => !isset($a['active']) || (int)$a['active'] === 1));

$allCourses = [];
try {
    $allCourses = $db->query("SELECT id, title, status FROM courses ORDER BY title ASC")->fetchAll();
} catch (PDOException $e) {}

$editingCourseIds = [];
if ($editing) {
    try {
        $stmtT = $db->prepare("SELECT id FROM teachers WHERE LOWER(email) = LOWER(?) LIMIT 1");
        $stmtT->execute([$editing['email']]);
        $tidEdit = $stmtT->fetchColumn();
        if ($tidEdit) {
            $stmtC = $db->prepare("SELECT course_id FROM course_teachers WHERE teacher_id = ?");
            $stmtC->execute([$tidEdit]);
            $editingCourseIds = array_map('intval', $stmtC->fetchAll(PDO::FETCH_COLUMN));
        }
    } catch (PDOException $e) {}
}

$pageTitle = 'Acessos & Funções por E-mail';
require_once __DIR__ . '/../../includes/header_admin.php';
?>

<div class="admin-wrapper">
    <?php require_once __DIR__ . '/../includes/sidebar.php'; ?>
    <main class="admin-main">
        <div class="admin-main__header">
            <div>
                <h1 class="admin-main__title"><?= icon('user-edit', 26) ?> Acessos & Funções por E-mail</h1>
                <p class="admin-main__subtitle">Um único login para todo o sistema: cadastre o e-mail e escolha uma ou mais funções que ele poderá gerenciar.</p>
            </div>
            <?php if (!$editing && !isset($_GET['add'])): ?>
                <a href="?add=1" class="btn btn--primary"><?= icon('plus', 18) ?> Autorizar Novo E-mail</a>
            <?php else: ?>
                <a href="admins.php" class="btn btn--outline btn--sm"><?= icon('arrow-left', 16) ?> Voltar para Lista</a>
            <?php endif; ?>
        </div>

        <div class="admin-kpi-strip">
            <div class="admin-kpi-card">
                <div class="admin-kpi-card__icon"><?= icon('users', 24) ?></div>
                <div>
                    <div class="admin-kpi-card__val"><?= count($admins) ?></div>
                    <div class="admin-kpi-card__label">E-mails Autorizados</div>
                </div>
            </div>
            <div class="admin-kpi-card">
                <div class="admin-kpi-card__icon admin-kpi-card__icon--gold"><?= icon('shield', 24) ?></div>
                <div>
                    <div class="admin-kpi-card__val"><?= $superAdminCount ?></div>
                    <div class="admin-kpi-card__label">Super Administradores</div>
                </div>
            </div>
            <div class="admin-kpi-card">
                <div class="admin-kpi-card__icon admin-kpi-card__icon--blue"><?= icon('layers', 24) ?></div>
                <div>
                    <div class="admin-kpi-card__val"><?= $customAdminCount ?></div>
                    <div class="admin-kpi-card__label">Acessos por Função</div>
                </div>
            </div>
            <div class="admin-kpi-card">
                <div class="admin-kpi-card__icon admin-kpi-card__icon--purple"><?= icon('check-circle', 24) ?></div>
                <div>
                    <div class="admin-kpi-card__val"><?= $activeAdminCount ?></div>
                    <div class="admin-kpi-card__label">Contas Ativas</div>
                </div>
            </div>
        </div>

        <?php if (isset($_GET['deleted'])): ?><div class="alert alert--success animate"><?= icon('check-circle', 18) ?> Acesso removido com sucesso!</div><?php endif; ?>
        <?php if (isset($_GET['saved'])): ?><div class="alert alert--success animate"><?= icon('check-circle', 18) ?> Funções e permissões atualizadas com sucesso!</div><?php endif; ?>
        <?php if ($error): ?><div class="alert alert--danger animate"><?= icon('alert-triangle', 18) ?> <?= e($error) ?></div><?php endif; ?>

        <?php if (!empty($_SESSION['welcome_created_user'])): ?>
            <?php 
            $wc = $_SESSION['welcome_created_user']; 
            unset($_SESSION['welcome_created_user']);
            $welcomeText = "👋 Olá, " . $wc['name'] . "!\n"
                . "Seu acesso ao Painel Unificado do Portal Puxirum da TI foi " . (!empty($wc['isReset']) ? "redefinido" : "liberado") . ".\n\n"
                . "🌐 Link Único de Login: " . APP_URL . "/admin/login.php\n"
                . "✉️ E-mail: " . $wc['email'] . "\n"
                . "🔐 Senha Temporária: " . $wc['tempCode'] . "\n"
                . (!empty($wc['functions']) ? "⚙️ Funções Liberadas: " . $wc['functions'] . "\n" : "")
                . "\n⚠️ Observação: No seu primeiro acesso, o sistema solicitará a confirmação dos seus dados e a criação da sua senha pessoal (válida por 48h).";
            ?>
            <div id="welcomeCreatedBox" style="margin:20px 0; background:#fff; border:2px solid var(--gold); border-radius:16px; overflow:hidden; box-shadow:0 8px 24px rgba(0,0,0,0.06)">
                <div style="background:linear-gradient(135deg, var(--gold) 0%, #82781f 100%); color:#fff; padding:14px 20px; font-weight:700; display:flex; align-items:center; gap:10px">
                    <?= icon('user-check', 20) ?>
                    <?= !empty($wc['isReset']) ? 'Nova Senha Temporária Gerada!' : 'E-mail Autorizado com Sucesso!' ?>
                    <span style="margin-left:auto; font-size:.8rem; opacity:0.9">Login Único Unificado</span>
                </div>
                <div style="padding:24px">
                    <p style="font-size:0.9rem;color:var(--admin-text-muted);margin-bottom:12px">Copie as credenciais abaixo para enviar ao colaborador/professor/editor:</p>
                    <div id="copyTargetText" style="background:#f8fafc; border:1px solid #e2e8f0; border-radius:12px; padding:18px; font-family:monospace; font-size:.9rem; line-height:1.6; margin-bottom:16px; white-space:pre-wrap; color:var(--admin-text)"><?= e($welcomeText) ?></div>
                    <div style="display:flex; gap:12px; flex-wrap:wrap; align-items:center">
                        <button type="button" class="btn btn--primary" onclick="copyWelcomeMessage()" style="display:inline-flex; align-items:center; gap:8px">
                            <?= icon('clipboard', 18) ?> Copiar Credenciais de Acesso
                        </button>
                        <span id="copyWelcomeFeedback" style="display:none; align-items:center; gap:6px; color:#10b981; font-weight:700; font-size:.9rem">
                            <?= icon('check-circle', 18) ?> Copiado!
                        </span>
                        <button type="button" class="btn btn--outline btn--sm" style="margin-left:auto" onclick="document.getElementById('welcomeCreatedBox').remove()">Fechar</button>
                    </div>
                </div>
            </div>
            <script>
            function copyWelcomeMessage() {
                const text = document.getElementById('copyTargetText').innerText;
                if (navigator.clipboard && navigator.clipboard.writeText) {
                    navigator.clipboard.writeText(text).then(showCopyWelcomeFeedback).catch(() => fallbackCopyWelcome(text));
                } else {
                    fallbackCopyWelcome(text);
                }
            }
            function fallbackCopyWelcome(text) {
                const ta = document.createElement('textarea');
                ta.value = text;
                ta.style.position = 'fixed';
                ta.style.opacity = '0';
                document.body.appendChild(ta);
                ta.select();
                try { document.execCommand('copy'); showCopyWelcomeFeedback(); } catch(e) {}
                document.body.removeChild(ta);
            }
            function showCopyWelcomeFeedback() {
                const fb = document.getElementById('copyWelcomeFeedback');
                if (fb) {
                    fb.style.display = 'inline-flex';
                    setTimeout(() => { fb.style.display = 'none'; }, 3000);
                }
            }
            </script>
        <?php endif; ?>

        <?php if ($editing || isset($_GET['add'])): ?>
            <?php 
            $p = $editing ?? [
                'id' => 0,
                'name' => '',
                'email' => '',
                'cpf' => '',
                'phone' => '',
                'role' => 'editor',
                'permissions' => '[]',
                'active' => 1
            ]; 
            $currentPerms = parsePermissionsList($p['permissions'] ?? '');
            ?>
            <div class="admin-card" style="padding:32px;max-width:860px;margin:0 auto">
                <h3 style="margin-bottom:24px;font-family:var(--font-title);font-weight:700;font-size:1.25rem;color:var(--brown-dark);display:flex;align-items:center;gap:10px">
                    <?= icon('user-edit', 22) ?> <?= $editing ? 'Ajustar Funções do E-mail' : 'Autorizar Novo E-mail no Sistema' ?>
                </h3>

                <form method="POST">
                    <input type="hidden" name="csrf_token" value="<?= csrfToken() ?>">
                    <input type="hidden" name="id" value="<?= (int)$p['id'] ?>">
                    <input type="hidden" name="course_ids_submitted" value="1">

                    <div class="form__row" style="display:grid;grid-template-columns:1fr 1fr;gap:16px">
                        <div class="form-group">
                            <label class="form__label">E-mail de Login *</label>
                            <input type="email" name="email" class="form-control" required value="<?= e($p['email']) ?>" placeholder="colaborador@ufopa.edu.br">
                        </div>

                        <div class="form-group">
                            <label class="form__label">Nome / Identificação (opcional no pré-cadastro)</label>
                            <input type="text" name="name" class="form-control" value="<?= e($p['name']) ?>" placeholder="Preenchido pelo admin ou no 1º acesso">
                        </div>
                    </div>

                    <div class="form__row" style="display:grid;grid-template-columns:1fr 1fr 1fr;gap:16px;margin-top:12px">
                        <div class="form-group">
                            <label class="form__label">CPF (opcional)</label>
                            <input type="text" name="cpf" class="form-control" value="<?= e($p['cpf'] ?? '') ?>" placeholder="Apenas números">
                        </div>

                        <div class="form-group">
                            <label class="form__label">Telefone / WhatsApp (opcional)</label>
                            <input type="text" name="phone" class="form-control" value="<?= e($p['phone'] ?? '') ?>" placeholder="(93) 99999-9999">
                        </div>

                        <div class="form-group">
                            <label class="form__label"><?= $editing ? 'Nova Senha (opcional)' : 'Senha Inicial (opcional)' ?></label>
                            <input type="password" name="new_password" class="form-control" placeholder="<?= $editing ? 'Em branco mantém a atual' : 'Em branco gera temporária (8 dígitos)' ?>">
                        </div>
                    </div>

                    <div class="form__row" style="display:grid;grid-template-columns:2fr 1fr;gap:16px;margin-top:12px;align-items:end">
                        <div class="form-group">
                            <label class="form__label">Tipo de Acesso *</label>
                            <select name="role" id="roleSelect" class="form-control" onchange="togglePermissionsGrid(this.value)" required>
                                <option value="editor" <?= $p['role'] === 'editor' ? 'selected' : '' ?>>Acesso por Funções Selecionadas (Personalizado)</option>
                                <option value="superadmin" <?= $p['role'] === 'superadmin' ? 'selected' : '' ?>>Super Admin (Acesso Total a todas as funções)</option>
                            </select>
                        </div>

                        <div class="form-group" style="padding-bottom:8px">
                            <label style="display:flex;align-items:center;gap:8px;cursor:pointer;font-weight:600">
                                <input type="checkbox" name="active" value="1" <?= !isset($p['active']) || (int)$p['active'] === 1 ? 'checked' : '' ?> style="width:18px;height:18px;accent-color:var(--gold)">
                                Acesso Ativo
                            </label>
                        </div>
                    </div>

                    <!-- Seletor de Múltiplas Funções por E-mail -->
                    <div id="permissionsContainer" style="margin-top:24px;padding:22px;background:#f8fafc;border-radius:12px;border:1px solid #e2e8f0;<?= $p['role'] === 'superadmin' ? 'display:none;' : '' ?>">
                        <div style="display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:12px;margin-bottom:16px;padding-bottom:12px;border-bottom:1px solid #edf2f7">
                            <div>
                                <h4 style="margin:0;font-size:1rem;font-weight:700;color:var(--brown-dark)">Funções Liberadas para este E-mail</h4>
                                <p style="margin:2px 0 0;font-size:0.8rem;color:var(--admin-text-muted)">Selecione uma ou mais funções que este usuário poderá gerenciar com o mesmo login.</p>
                            </div>
                            <div style="display:flex;gap:6px;flex-wrap:wrap">
                                <button type="button" class="btn btn--outline btn--sm" onclick="applyPreset(['courses','forum','materials','certificates','documents'])" title="Cursos, Fórum, Materiais, Certificados e Documentos">+ Perfil Professor</button>
                                <button type="button" class="btn btn--outline btn--sm" onclick="applyPreset(['posts','media'])" title="Notícias, Biblioteca de Mídia e Galeria">+ Perfil Editor Notícias</button>
                                <button type="button" class="btn btn--outline btn--sm" onclick="applyPreset(['messages','users','certificates','documents'])" title="Mensagens, Suporte, Alunos e Certificados">+ Perfil Secretaria/Suporte</button>
                                <button type="button" class="btn btn--ghost btn--sm" onclick="selectAllModules(true)">Todas</button>
                                <button type="button" class="btn btn--ghost btn--sm" onclick="selectAllModules(false)">Limpar</button>
                            </div>
                        </div>

                        <div style="display:grid;grid-template-columns:repeat(auto-fill, minmax(240px, 1fr));gap:10px">
                            <?php foreach ($availableModules as $modKey => $mod): ?>
                                <?php $checked = in_array('*', $currentPerms, true) || in_array($modKey, $currentPerms, true); ?>
                                <label style="display:flex;align-items:center;gap:10px;padding:11px 14px;background:#ffffff;border:1px solid #e2e8f0;border-radius:8px;cursor:pointer;transition:all 0.2s ease" class="module-checkbox-label">
                                    <input type="checkbox" name="modules[]" value="<?= $modKey ?>" <?= $checked ? 'checked' : '' ?> onchange="updateCourseLinkVisibility()" style="width:18px;height:18px;accent-color:var(--gold)">
                                    <div>
                                        <div style="font-size:0.85rem;font-weight:600;color:var(--admin-text);display:flex;align-items:center;gap:6px">
                                            <?= icon($mod['icon'], 16) ?> <?= e($mod['label']) ?>
                                        </div>
                                        <div style="font-size:0.7rem;color:var(--admin-text-muted)"><?= e($mod['group']) ?></div>
                                    </div>
                                </label>
                            <?php endforeach; ?>
                        </div>
                    </div>

                    <!-- Vínculo opcional de Cursos (para Professores/Docentes) -->
                    <?php if (!empty($allCourses)): ?>
                    <div id="courseLinkContainer" style="margin-top:16px;padding:20px;background:#fffbeb;border-radius:12px;border:1px solid #fde68a;display:none">
                        <h4 style="margin:0 0 4px;font-size:0.95rem;font-weight:700;color:var(--brown-dark);display:flex;align-items:center;gap:8px">
                            <?= icon('graduation-cap', 18) ?> Cursos Vinculados ao Professor / Docente (Opcional)
                        </h4>
                        <p style="margin:0 0 12px;font-size:0.78rem;color:var(--admin-text-muted)">
                            Marque os cursos em que este usuário atua como professor titular/colaborador (usado também para direcionamento de dúvidas no Fórum).
                        </p>
                        <div style="display:grid;grid-template-columns:repeat(auto-fill, minmax(240px, 1fr));gap:8px;max-height:220px;overflow-y:auto">
                            <?php foreach ($allCourses as $c): ?>
                                <label style="display:flex;align-items:center;gap:8px;padding:8px 10px;background:#fff;border:1px solid #e2e8f0;border-radius:6px;cursor:pointer;font-size:0.82rem">
                                    <input type="checkbox" name="course_ids[]" value="<?= (int)$c['id'] ?>" <?= in_array((int)$c['id'], $editingCourseIds, true) ? 'checked' : '' ?> style="accent-color:var(--gold)">
                                    <span><?= e($c['title']) ?></span>
                                </label>
                            <?php endforeach; ?>
                        </div>
                    </div>
                    <?php endif; ?>

                    <div style="display:flex;gap:12px;margin-top:28px;padding-top:16px;border-top:1px solid #edf2f7">
                        <button type="submit" class="btn btn--primary" style="gap:8px"><?= icon('save', 18) ?> Salvar E-mail & Funções</button>
                        <a href="admins.php" class="btn btn--outline">Cancelar</a>
                    </div>
                </form>
            </div>
        <?php else: ?>
            <div class="admin-card">
                <div class="admin-card__header">
                    <h3><?= icon('user-edit', 18) ?> E-mails & Permissões Cadastradas (<?= count($admins) ?>)</h3>
                    <div style="position:relative;min-width:250px">
                        <span style="position:absolute;left:12px;top:50%;transform:translateY(-50%);color:var(--admin-text-muted);pointer-events:none"><?= icon('search', 15) ?></span>
                        <input type="search" id="adminSearchInput" class="form__input" placeholder="Buscar por nome, e-mail ou função..." style="padding:8px 12px 8px 36px;font-size:.82rem" oninput="filterAdminRows()">
                    </div>
                </div>
                <div class="table-responsive">
                    <table class="admin-table" id="adminsTable">
                        <thead>
                            <tr>
                                <th>Colaborador & E-mail</th>
                                <th>Funções Atribuídas no Sistema</th>
                                <th>Senha</th>
                                <th>Status</th>
                                <th>Desde</th>
                                <th>Ações</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($admins as $a): ?>
                                <?php 
                                $perms = parsePermissionsList($a['permissions'] ?? '');
                                $isActive = !isset($a['active']) || (int)$a['active'] === 1;
                                $aName = trim($a['name'] ?: $a['email']);
                                $parts = preg_split('/\s+/', $aName);
                                $inits = mb_strtoupper(mb_substr($parts[0], 0, 1) . (isset($parts[1]) ? mb_substr(end($parts), 0, 1) : ''));
                                $aPhoto = trim((string)($a['photo'] ?? ''));
                                ?>
                                <tr class="admin-row" style="<?= !$isActive ? 'opacity:0.6' : '' ?>">
                                    <td>
                                        <div class="user-cell">
                                            <div class="user-cell__avatar user-cell__avatar--round <?= ($a['role'] === 'superadmin' || in_array('*', $perms, true)) ? 'user-cell__avatar--gold' : '' ?>">
                                                <?php if ($aPhoto && imagemExiste($aPhoto)): ?>
                                                    <img src="<?= e(imagem($aPhoto)) ?>" alt="<?= e($aName) ?>">
                                                <?php else: ?>
                                                    <?= e($inits) ?>
                                                <?php endif; ?>
                                            </div>
                                            <div class="user-cell__info">
                                                <div class="user-cell__name"><?= e($a['name'] ?: '—') ?></div>
                                                <div class="user-cell__sub"><?= e($a['email']) ?></div>
                                                <?php if (!empty($a['phone']) || !empty($a['cpf'])): ?>
                                                    <div style="font-size:0.71rem;color:var(--admin-text-muted);margin-top:2px">
                                                        <?= !empty($a['cpf']) ? 'CPF: ' . e($a['cpf']) . ' ' : '' ?>
                                                        <?= !empty($a['phone']) ? '· Zap: ' . e($a['phone']) : '' ?>
                                                    </div>
                                                <?php endif; ?>
                                            </div>
                                        </div>
                                    </td>
                                    <td>
                                        <?php if ($a['role'] === 'superadmin' || in_array('*', $perms, true)): ?>
                                            <span class="badge badge--gold"><?= icon('shield', 12) ?> Super Admin (Todas as Funções)</span>
                                        <?php elseif (!empty($perms)): ?>
                                            <div style="display:flex;flex-wrap:wrap;gap:5px;max-width:440px">
                                                <?php foreach ($perms as $pk): ?>
                                                    <?php if (isset($availableModules[$pk])): ?>
                                                        <span class="badge badge--outline" style="font-size:0.7rem;padding:4px 9px">
                                                            <?= icon($availableModules[$pk]['icon'], 11) ?> <?= e($availableModules[$pk]['label']) ?>
                                                        </span>
                                                    <?php endif; ?>
                                                <?php endforeach; ?>
                                            </div>
                                        <?php else: ?>
                                            <span style="font-size:0.75rem;color:var(--admin-text-muted);font-style:italic">Nenhuma função marcada</span>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <?php if ($a['temp_password']): ?>
                                            <span class="badge badge--warning" title="Expira em <?= !empty($a['temp_password_expires_at']) ? formatDate($a['temp_password_expires_at'], 'd/m/Y H:i') : '48h' ?>">Temporária</span>
                                        <?php else: ?>
                                            <span class="badge badge--success">Definida</span>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <?php if ($isActive): ?>
                                            <span class="badge badge--success">Ativo</span>
                                        <?php else: ?>
                                            <span class="badge badge--muted">Inativo</span>
                                        <?php endif; ?>
                                    </td>
                                    <td style="font-size:.82rem;color:var(--admin-text-muted)"><?= formatDate($a['created_at']) ?></td>
                                    <td>
                                        <div style="display:flex;gap:6px;flex-wrap:wrap">
                                            <a href="?edit=<?= $a['id'] ?>" class="btn btn--outline btn--sm" title="Ajustar Funções"><?= icon('edit', 14) ?> Funções</a>
                                            <form method="POST" style="display:inline" onsubmit="return confirm('Gerar nova senha temporária de 48h para <?= e(addslashes($a['email'])) ?>?')">
                                                <input type="hidden" name="csrf_token" value="<?= csrfToken() ?>">
                                                <input type="hidden" name="action" value="reset_password">
                                                <input type="hidden" name="admin_id" value="<?= $a['id'] ?>">
                                                <button type="submit" class="btn btn--outline btn--sm" title="Gerar Senha Temporária"><?= icon('key', 14) ?></button>
                                            </form>
                                            <?php if ($a['id'] !== (int)$_SESSION['admin_id']): ?>
                                                <a href="?toggle_active=<?= $a['id'] ?>&csrf_token=<?= csrfToken() ?>" class="btn btn--outline btn--sm" title="<?= $isActive ? 'Desativar acesso' : 'Reativar acesso' ?>" onclick="return confirm('<?= $isActive ? 'Desativar' : 'Reativar' ?> o acesso de <?= e(addslashes($a['email'])) ?>?')">
                                                    <?= $isActive ? 'Desativar' : 'Ativar' ?>
                                                </a>
                                                <a href="?delete=<?= $a['id'] ?>&csrf_token=<?= csrfToken() ?>" class="btn btn--danger btn--sm" title="Excluir" onclick="return confirm('Remover permanentemente este acesso?')"><?= icon('trash-2', 14) ?></a>
                                            <?php endif; ?>
                                        </div>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        <?php endif; ?>
    </main>
</div>

<script>
function filterAdminRows() {
    var q = (document.getElementById('adminSearchInput')?.value || '').toLowerCase().trim();
    document.querySelectorAll('#adminsTable .admin-row').forEach(function(row) {
        var text = (row.textContent || '').toLowerCase();
        row.style.display = (!q || text.indexOf(q) !== -1) ? '' : 'none';
    });
}
function togglePermissionsGrid(role) {
    const container = document.getElementById('permissionsContainer');
    if (container) {
        container.style.display = (role === 'superadmin') ? 'none' : 'block';
    }
    updateCourseLinkVisibility();
}

function selectAllModules(checked) {
    document.querySelectorAll('input[name="modules[]"]').forEach(cb => cb.checked = checked);
    updateCourseLinkVisibility();
}

function applyPreset(keys) {
    document.querySelectorAll('input[name="modules[]"]').forEach(cb => {
        if (keys.includes(cb.value)) {
            cb.checked = true;
        }
    });
    updateCourseLinkVisibility();
}

function updateCourseLinkVisibility() {
    const box = document.getElementById('courseLinkContainer');
    if (!box) return;
    const role = document.getElementById('roleSelect')?.value;
    const hasCourses = Array.from(document.querySelectorAll('input[name="modules[]"]:checked'))
        .some(cb => cb.value === 'courses' || cb.value === 'forum');
    box.style.display = (role === 'superadmin' || hasCourses) ? 'block' : 'none';
}

document.addEventListener('DOMContentLoaded', updateCourseLinkVisibility);
</script>

<?php require_once __DIR__ . '/../../includes/footer_admin.php'; ?>
