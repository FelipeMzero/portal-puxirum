<?php

function initSession(): void {
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }
}

/**
 * Garante que a tabela admin_users tenha todas as colunas do sistema unificado de permissões por e-mail
 */
function ensureUnifiedAdminSchema(): void {
    static $checked = false;
    if ($checked) return;
    $checked = true;

    try {
        $pdo = db();
        $cols = $pdo->query("SHOW COLUMNS FROM admin_users")->fetchAll(PDO::FETCH_COLUMN);
        if (!in_array('permissions', $cols, true)) {
            $pdo->exec("ALTER TABLE admin_users ADD COLUMN permissions TEXT DEFAULT NULL AFTER role");
            $pdo->exec("UPDATE admin_users SET permissions = '[\"*\"]' WHERE role = 'superadmin'");
        }
        if (!in_array('cpf', $cols, true)) {
            $pdo->exec("ALTER TABLE admin_users ADD COLUMN cpf VARCHAR(14) DEFAULT NULL AFTER email");
        }
        if (!in_array('phone', $cols, true)) {
            $pdo->exec("ALTER TABLE admin_users ADD COLUMN phone VARCHAR(20) DEFAULT NULL AFTER cpf");
        }
        if (!in_array('photo', $cols, true)) {
            $pdo->exec("ALTER TABLE admin_users ADD COLUMN photo VARCHAR(255) DEFAULT NULL AFTER phone");
        }
        if (!in_array('agreed_to_privacy', $cols, true)) {
            $pdo->exec("ALTER TABLE admin_users ADD COLUMN agreed_to_privacy TINYINT(1) NOT NULL DEFAULT 0 AFTER permissions");
        }
        if (!in_array('active', $cols, true)) {
            $pdo->exec("ALTER TABLE admin_users ADD COLUMN active TINYINT(1) NOT NULL DEFAULT 1 AFTER agreed_to_privacy");
        }
        if (!in_array('updated_at', $cols, true)) {
            $pdo->exec("ALTER TABLE admin_users ADD COLUMN updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP AFTER created_at");
        }

        // Garante colunas de vínculo de materiais com módulos/aulas e tipo flexível
        $matCols = $pdo->query("SHOW COLUMNS FROM materials")->fetchAll(PDO::FETCH_COLUMN);
        if (!in_array('module_id', $matCols, true)) {
            $pdo->exec("ALTER TABLE materials ADD COLUMN module_id INT UNSIGNED DEFAULT NULL AFTER course_id");
        }
        if (!in_array('lesson_id', $matCols, true)) {
            $pdo->exec("ALTER TABLE materials ADD COLUMN lesson_id INT UNSIGNED DEFAULT NULL AFTER module_id");
        }
        $pdo->exec("ALTER TABLE materials MODIFY COLUMN type VARCHAR(50) NOT NULL DEFAULT 'apostila'");

        // Garante que forum_posts.user_id aceite NULL quando respondido por professor/admin
        $pdo->exec("ALTER TABLE forum_posts MODIFY COLUMN user_id INT UNSIGNED DEFAULT NULL");

        // Garante que courses tenha a coluna type
        $courseCols = $pdo->query("SHOW COLUMNS FROM courses")->fetchAll(PDO::FETCH_COLUMN);
        if (!in_array('type', $courseCols, true)) {
            $pdo->exec("ALTER TABLE courses ADD COLUMN type ENUM('online','presencial') NOT NULL DEFAULT 'online' AFTER level");
        }

        // Garante que enrollments tenha a coluna cpf
        $enrCols = $pdo->query("SHOW COLUMNS FROM enrollments")->fetchAll(PDO::FETCH_COLUMN);
        if (!in_array('cpf', $enrCols, true)) {
            $pdo->exec("ALTER TABLE enrollments ADD COLUMN cpf VARCHAR(14) DEFAULT NULL AFTER turma_id");
        }
    } catch (PDOException $e) {
        // Ignora silenciosamente caso a tabela ainda não exista
    }
}

/**
 * Sincroniza um registro de admin_users com a tabela teachers quando possui acesso a cursos/fórum
 */
function syncAdminTeacherProfile(array $adminUser): ?int {
    try {
        $pdo = db();
        $email = trim($adminUser['email'] ?? '');
        if (!$email) return null;

        $stmt = $pdo->prepare("SELECT id FROM teachers WHERE LOWER(email) = LOWER(?) LIMIT 1");
        $stmt->execute([$email]);
        $teacherId = $stmt->fetchColumn();

        $perms = parsePermissionsList($adminUser['permissions'] ?? '');
        $isSuper = ($adminUser['role'] ?? '') === 'superadmin' || in_array('*', $perms, true);
        $isTeacherRole = $isSuper || in_array('courses', $perms, true) || in_array('forum', $perms, true);

        if ($teacherId) {
            $pdo->prepare("UPDATE teachers SET name = COALESCE(NULLIF(?, ''), name), cpf = COALESCE(NULLIF(?, ''), cpf), phone = COALESCE(NULLIF(?, ''), phone), active = ? WHERE id = ?")
                ->execute([
                    $adminUser['name'] ?? null,
                    $adminUser['cpf'] ?? null,
                    $adminUser['phone'] ?? null,
                    (int)($adminUser['active'] ?? 1),
                    $teacherId
                ]);
            return (int)$teacherId;
        } elseif ($isTeacherRole) {
            $ins = $pdo->prepare("INSERT INTO teachers (email, password, temp_password, temp_password_expires_at, name, cpf, phone, agreed_to_privacy, active) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)");
            $ins->execute([
                $email,
                $adminUser['password'],
                (int)($adminUser['temp_password'] ?? 0),
                $adminUser['temp_password_expires_at'] ?? null,
                $adminUser['name'] ?: null,
                $adminUser['cpf'] ?? null,
                $adminUser['phone'] ?? null,
                (int)($adminUser['agreed_to_privacy'] ?? 0),
                (int)($adminUser['active'] ?? 1)
            ]);
            return (int)$pdo->lastInsertId();
        }
    } catch (PDOException $e) {
        return null;
    }
    return null;
}

function parsePermissionsList(mixed $raw): array {
    if (empty($raw)) {
        return [];
    }
    if (is_array($raw)) {
        return array_values(array_filter(array_map('trim', $raw)));
    }
    if (is_string($raw)) {
        $decoded = json_decode($raw, true);
        if (is_array($decoded)) {
            return array_values(array_filter(array_map('trim', $decoded)));
        }
        return array_values(array_filter(array_map('trim', explode(',', $raw))));
    }
    return [];
}

function requireAuth(): void {
    initSession();
    if (!isset($_SESSION['admin_id'])) {
        header('Location: ' . APP_URL . '/admin/login.php');
        exit;
    }
    if (time() - ($_SESSION['login_time'] ?? 0) > SESSION_LIFETIME) {
        session_destroy();
        header('Location: ' . APP_URL . '/admin/login.php?expired=1');
        exit;
    }
    $_SESSION['login_time'] = time();

    // Atualiza permissões e status em tempo real a partir do banco de dados
    try {
        require_once __DIR__ . '/../config/database.php';
        ensureUnifiedAdminSchema();
        $stmt = db()->prepare('SELECT id, name, email, photo, role, permissions, active, temp_password FROM admin_users WHERE id = ?');
        $stmt->execute([$_SESSION['admin_id']]);
        $currentAdmin = $stmt->fetch();
        if (!$currentAdmin || (isset($currentAdmin['active']) && (int)$currentAdmin['active'] === 0)) {
            session_destroy();
            header('Location: ' . APP_URL . '/admin/login.php?disabled=1');
            exit;
        }
        $_SESSION['admin_name']        = $currentAdmin['name'] ?: $currentAdmin['email'];
        $_SESSION['admin_email']       = $currentAdmin['email'];
        $_SESSION['admin_photo']       = $currentAdmin['photo'] ?? null;
        $_SESSION['admin_role']        = $currentAdmin['role'];
        $_SESSION['admin_permissions'] = $currentAdmin['permissions'] ?? '[]';
    } catch (PDOException $e) {
        // Continua com os dados da sessão em caso de falha temporária
    }

    // Força troca de senha e conclusão de perfil se estiver usando senha temporária
    if (!empty($_SESSION['admin_must_change_pwd'])) {
        $current = basename($_SERVER['PHP_SELF']);
        if ($current !== 'change-password.php' && $current !== 'logout.php') {
            header('Location: ' . APP_URL . '/admin/change-password.php');
            exit;
        }
    }
}

function requireSuperAdmin(): void {
    requireAuth();
    if (($_SESSION['admin_role'] ?? '') !== 'superadmin' && !hasPermission('admins')) {
        header('Location: ' . APP_URL . '/admin/dashboard.php?error=no_permission');
        exit;
    }
}

function login(string $email, string $password): array {
    require_once __DIR__ . '/../config/database.php';
    ensureUnifiedAdminSchema();

    $email = trim($email);
    $password = trim($password);

    $stmt = db()->prepare('SELECT * FROM admin_users WHERE LOWER(email) = LOWER(?) LIMIT 1');
    $stmt->execute([$email]);
    $user = $stmt->fetch();

    // Migração transparente caso o e-mail exista apenas em teachers ou news_editors
    if (!$user) {
        try {
            $tStmt = db()->prepare('SELECT * FROM teachers WHERE LOWER(email) = LOWER(?) LIMIT 1');
            $tStmt->execute([$email]);
            $legacyTeacher = $tStmt->fetch();
            if ($legacyTeacher) {
                $defaultPerms = json_encode(['courses', 'forum', 'materials', 'certificates', 'documents']);
                $defName = $legacyTeacher['name'] ?: ('Professor (' . explode('@', $legacyTeacher['email'])[0] . ')');
                $ins = db()->prepare("INSERT INTO admin_users (name, email, cpf, phone, password, temp_password, temp_password_expires_at, role, permissions, agreed_to_privacy, active) VALUES (?, ?, ?, ?, ?, ?, ?, 'editor', ?, ?, ?)");
                $ins->execute([
                    $defName,
                    $legacyTeacher['email'],
                    $legacyTeacher['cpf'] ?? null,
                    $legacyTeacher['phone'] ?? null,
                    $legacyTeacher['password'],
                    (int)$legacyTeacher['temp_password'],
                    $legacyTeacher['temp_password_expires_at'],
                    $defaultPerms,
                    (int)($legacyTeacher['agreed_to_privacy'] ?? 0),
                    (int)($legacyTeacher['active'] ?? 1)
                ]);
                $stmt->execute([$email]);
                $user = $stmt->fetch();
            }
        } catch (PDOException $e) {}
    }

    if (!$user) {
        try {
            $nStmt = db()->prepare('SELECT * FROM news_editors WHERE LOWER(email) = LOWER(?) LIMIT 1');
            $nStmt->execute([$email]);
            $legacyEditor = $nStmt->fetch();
            if ($legacyEditor) {
                $defaultPerms = json_encode(['posts', 'media']);
                $defName = $legacyEditor['name'] ?: ('Editor (' . explode('@', $legacyEditor['email'])[0] . ')');
                $ins = db()->prepare("INSERT INTO admin_users (name, email, phone, password, temp_password, temp_password_expires_at, role, permissions, agreed_to_privacy, active) VALUES (?, ?, ?, ?, ?, ?, 'editor', ?, ?, ?)");
                $ins->execute([
                    $defName,
                    $legacyEditor['email'],
                    $legacyEditor['phone'] ?? null,
                    $legacyEditor['password'],
                    (int)$legacyEditor['temp_password'],
                    $legacyEditor['temp_password_expires_at'],
                    $defaultPerms,
                    (int)($legacyEditor['agreed_to_privacy'] ?? 0),
                    (int)($legacyEditor['active'] ?? 1)
                ]);
                $stmt->execute([$email]);
                $user = $stmt->fetch();
            }
        } catch (PDOException $e) {}
    }

    if (!$user || !password_verify($password, $user['password'])) {
        return ['success' => false, 'message' => 'E-mail ou senha inválidos.'];
    }

    if (isset($user['active']) && (int)$user['active'] === 0) {
        return ['success' => false, 'message' => 'Este acesso está desativado. Contate o administrador.'];
    }

    // Check if temp password is expired
    if ($user['temp_password'] && $user['temp_password_expires_at']) {
        $expires = strtotime($user['temp_password_expires_at']);
        if ($expires && time() > $expires) {
            return ['success' => false, 'message' => 'Senha temporária expirada. Solicite uma nova ao administrador.'];
        }
    }

    initSession();
    session_regenerate_id(true);
    $_SESSION['admin_id']          = (int)$user['id'];
    $_SESSION['admin_name']        = $user['name'] ?: $user['email'];
    $_SESSION['admin_email']       = $user['email'];
    $_SESSION['admin_photo']       = $user['photo'] ?? null;
    $_SESSION['admin_role']        = $user['role'];
    $_SESSION['admin_permissions'] = $user['permissions'] ?? '[]';
    $_SESSION['login_time']        = time();

    // Sincroniza sessão de professor caso tenha permissão de cursos/fórum
    $teacherId = syncAdminTeacherProfile($user);
    if ($teacherId) {
        $_SESSION['teacher_id']         = $teacherId;
        $_SESSION['teacher_name']       = $_SESSION['admin_name'];
        $_SESSION['teacher_email']      = $user['email'];
        $_SESSION['teacher_login_time'] = time();
    }

    if ($user['temp_password']) {
        $_SESSION['admin_must_change_pwd'] = true;
    } else {
        unset($_SESSION['admin_must_change_pwd']);
    }

    logActivity('login_admin', 'Login unificado: ' . $user['email'], 'admin', $user['id'], $_SESSION['admin_name']);
    return ['success' => true];
}

function logout(): void {
    initSession();
    session_destroy();
}

function isLoggedIn(): bool {
    initSession();
    return isset($_SESSION['admin_id']);
}

function isSuperAdmin(): bool {
    initSession();
    if (!isset($_SESSION['admin_id'])) {
        return false;
    }
    if (($_SESSION['admin_role'] ?? '') === 'superadmin') {
        return true;
    }
    $perms = parsePermissionsList($_SESSION['admin_permissions'] ?? '');
    return in_array('*', $perms, true);
}

function getAdminModulesCatalog(): array {
    return [
        'courses'      => ['label' => 'Cursos & Aulas',         'icon' => 'graduation-cap', 'url' => 'pages/courses.php',            'group' => 'Ensino & LMS'],
        'forum'        => ['label' => 'Fórum & Dúvidas',        'icon' => 'message-square', 'url' => 'pages/forum-questions.php',    'group' => 'Ensino & LMS'],
        'materials'    => ['label' => 'Materiais Educativos',   'icon' => 'book',           'url' => 'pages/materials.php',          'group' => 'Ensino & LMS'],
        'certificates' => ['label' => 'Certificados & Turmas',  'icon' => 'award',          'url' => 'pages/certificates.php',       'group' => 'Ensino & LMS'],
        'documents'    => ['label' => 'Documentos de Alunos',   'icon' => 'file-text',      'url' => 'pages/student-documents.php',  'group' => 'Ensino & LMS'],
        'posts'        => ['label' => 'Notícias & Artigos',     'icon' => 'newspaper',      'url' => 'pages/posts.php',              'group' => 'Portal & Conteúdo'],
        'media'        => ['label' => 'Galeria & Mídia',        'icon' => 'image',          'url' => 'pages/gallery.php',            'group' => 'Portal & Conteúdo'],
        'testimonials' => ['label' => 'Depoimentos',            'icon' => 'heart',          'url' => 'pages/testimonials.php',       'group' => 'Portal & Conteúdo'],
        'partners'     => ['label' => 'Parceiros',              'icon' => 'building',       'url' => 'pages/partners.php',           'group' => 'Portal & Conteúdo'],
        'team'         => ['label' => 'Equipe Puxirum',         'icon' => 'users',          'url' => 'pages/team.php',               'group' => 'Portal & Conteúdo'],
        'messages'     => ['label' => 'Mensagens & Senhas',     'icon' => 'mail',           'url' => 'pages/messages.php',           'group' => 'Atendimento'],
        'users'        => ['label' => 'Alunos & Professores',   'icon' => 'users',          'url' => 'pages/users.php',              'group' => 'Pessoas & Sistema'],
        'admins'       => ['label' => 'Acessos por E-mail',     'icon' => 'user-edit',      'url' => 'pages/admins.php',             'group' => 'Pessoas & Sistema'],
        'logs'         => ['label' => 'Logs & Estatísticas',    'icon' => 'bar-chart',      'url' => 'pages/logs.php',               'group' => 'Pessoas & Sistema'],
    ];
}

function hasPermission(string $module): bool {
    initSession();
    if (!isset($_SESSION['admin_id'])) {
        return false;
    }
    // Superadmin tem acesso total a todas as funções
    if (($_SESSION['admin_role'] ?? '') === 'superadmin') {
        return true;
    }
    $perms = parsePermissionsList($_SESSION['admin_permissions'] ?? '');
    if (in_array('*', $perms, true) || in_array($module, $perms, true)) {
        return true;
    }
    // Quem tem permissão de 'courses' também pode responder 'forum' dos seus cursos se 'forum' não foi separado
    if ($module === 'forum' && in_array('courses', $perms, true)) {
        return true;
    }
    return false;
}

function getAllowedModules(): array {
    initSession();
    if (!isset($_SESSION['admin_id'])) {
        return [];
    }
    if (($_SESSION['admin_role'] ?? '') === 'superadmin') {
        return ['*'];
    }
    return parsePermissionsList($_SESSION['admin_permissions'] ?? '');
}

function requirePermission(string $module): void {
    requireAuth();
    if (!hasPermission($module)) {
        header('Location: ' . APP_URL . '/admin/dashboard.php?error=no_permission');
        exit;
    }
}

function csrfToken(): string {
    initSession();
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function csrfValid(?string $token): bool {
    initSession();
    return !empty($token) && hash_equals($_SESSION['csrf_token'] ?? '', $token);
}

function verifyCsrf(string $token): bool {
    initSession();
    return isset($_SESSION['csrf_token']) && hash_equals($_SESSION['csrf_token'], $token);
}

// ─── Compatibilidade com rotas legadas (Professor / Editor de Notícias) ──────

function requireTeacherAuth(): void {
    requireAuth();
    if (!hasPermission('courses') && !hasPermission('forum')) {
        header('Location: ' . APP_URL . '/admin/dashboard.php?error=no_permission');
        exit;
    }
}

function teacherLogin(string $email, string $password): array {
    return login($email, $password);
}

function isTeacherLoggedIn(): bool {
    initSession();
    return isset($_SESSION['teacher_id']) || (isset($_SESSION['admin_id']) && (hasPermission('courses') || hasPermission('forum')));
}

function requireNewsEditorAuth(): void {
    requireAuth();
    if (!hasPermission('posts')) {
        header('Location: ' . APP_URL . '/admin/dashboard.php?error=no_permission');
        exit;
    }
}

function newsEditorLogin(string $email, string $password): array {
    return login($email, $password);
}

function isNewsEditorLoggedIn(): bool {
    initSession();
    return isset($_SESSION['admin_id']) && hasPermission('posts');
}
