<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/helpers.php';
require_once __DIR__ . '/../includes/media.php';
requireAuth();
ensureUnifiedAdminSchema();

$db = db();
$profileError = null;
$profileSuccess = null;
$passwordError = null;
$passwordSuccess = null;

$stmt = $db->prepare("SELECT * FROM admin_users WHERE id = ?");
$stmt->execute([$_SESSION['admin_id']]);
$currentUser = $stmt->fetch() ?: [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifyCsrf($_POST['csrf_token'] ?? '')) {
        $profileError = 'Token inválido. Recarregue a página.';
    } else {
        $formAction = $_POST['form_action'] ?? '';

        // 1. SALVAR DADOS DO PERFIL (Foto, Nome e WhatsApp — CPF é bloqueado e não pode ser alterado)
        if ($formAction === 'save_profile') {
            $name  = trim($_POST['name'] ?? ($currentUser['name'] ?? ''));
            $phone = trim($_POST['phone'] ?? ($currentUser['phone'] ?? ''));
            $photoPath = $currentUser['photo'] ?? null;

            if (!$name) {
                $profileError = 'Informe seu nome completo.';
            } else {
                if (!empty($_POST['remove_photo'])) {
                    $photoPath = null;
                }

                $resolved = resolveSubmittedMediaImage('photo', 'admin_avatar');
                if (!empty($resolved['error'])) {
                    $profileError = $resolved['error'];
                } elseif (!empty($resolved['id'])) {
                    $mStmt = $db->prepare('SELECT path FROM media WHERE id = ?');
                    $mStmt->execute([$resolved['id']]);
                    $foundPath = $mStmt->fetchColumn();
                    if ($foundPath) {
                        $photoPath = $foundPath;
                    }
                }

                if (!$profileError) {
                    // Nota: CPF NUNCA é sobrescrito aqui (permanece fixo no banco)
                    $upd = $db->prepare("UPDATE admin_users SET name = ?, phone = ?, photo = ? WHERE id = ?");
                    if ($upd->execute([$name, $phone ?: null, $photoPath, $_SESSION['admin_id']])) {
                        try {
                            $db->prepare("UPDATE teachers SET name = ?, phone = COALESCE(?, phone) WHERE LOWER(email) = LOWER(?)")
                               ->execute([$name, $phone ?: null, $currentUser['email'] ?? '']);
                            $db->prepare("UPDATE news_editors SET name = ?, phone = COALESCE(?, phone) WHERE LOWER(email) = LOWER(?)")
                               ->execute([$name, $phone ?: null, $currentUser['email'] ?? '']);
                        } catch (PDOException $e) {}

                        $_SESSION['admin_name']  = $name;
                        $_SESSION['admin_photo'] = $photoPath;
                        logActivity('atualizar_perfil_admin', "Atualizou dados do perfil (nome/WhatsApp/foto)");

                        $stmt->execute([$_SESSION['admin_id']]);
                        $currentUser = $stmt->fetch() ?: [];
                        $profileSuccess = 'Seus dados pessoais (foto, nome e WhatsApp) foram salvos com sucesso!';
                    } else {
                        $profileError = 'Erro ao salvar os dados do perfil. Tente novamente.';
                    }
                }
            }
        }

        // 2. SALVAR SENHA ISOLADAMENTE
        elseif ($formAction === 'save_password') {
            $password = $_POST['password'] ?? '';
            $confirm  = $_POST['confirm_password'] ?? '';
            $privacy  = isset($_POST['privacy']) ? 1 : (int)($currentUser['agreed_to_privacy'] ?? 0);

            if (strlen($password) < 6) {
                $passwordError = 'A nova senha deve ter no mínimo 6 caracteres.';
            } elseif ($password !== $confirm) {
                $passwordError = 'A confirmação de senha não coincide com a nova senha.';
            } elseif ((!empty($_SESSION['admin_must_change_pwd']) || empty($currentUser['agreed_to_privacy'])) && !$privacy) {
                $passwordError = 'Você precisa aceitar a Política de Privacidade para salvar sua senha.';
            } else {
                $hash = password_hash($password, PASSWORD_BCRYPT);
                $upd = $db->prepare("UPDATE admin_users SET password = ?, agreed_to_privacy = ?, temp_password = 0, temp_password_expires_at = NULL WHERE id = ?");
                if ($upd->execute([$hash, $privacy, $_SESSION['admin_id']])) {
                    try {
                        $db->prepare("UPDATE teachers SET password = ?, agreed_to_privacy = 1, temp_password = 0, temp_password_expires_at = NULL WHERE LOWER(email) = LOWER(?)")
                           ->execute([$hash, $currentUser['email'] ?? '']);
                        $db->prepare("UPDATE news_editors SET password = ?, agreed_to_privacy = 1, temp_password = 0, temp_password_expires_at = NULL WHERE LOWER(email) = LOWER(?)")
                           ->execute([$hash, $currentUser['email'] ?? '']);
                    } catch (PDOException $e) {}

                    unset($_SESSION['admin_must_change_pwd']);
                    logActivity('alterar_senha_admin', "Alterou a senha pessoal de acesso");

                    $stmt->execute([$_SESSION['admin_id']]);
                    $currentUser = $stmt->fetch() ?: [];
                    $passwordSuccess = 'Sua senha de acesso foi atualizada com sucesso!';
                } else {
                    $passwordError = 'Erro ao atualizar a senha. Tente novamente.';
                }
            }
        }
    }
}

// Formata CPF apenas para exibição no campo bloqueado
$rawCpf = preg_replace('/[^0-9]/', '', (string)($currentUser['cpf'] ?? ''));
if (strlen($rawCpf) === 11) {
    $formattedCpf = substr($rawCpf, 0, 3) . '.' . substr($rawCpf, 3, 3) . '.' . substr($rawCpf, 6, 3) . '-' . substr($rawCpf, 9, 2);
} elseif ($rawCpf !== '') {
    $formattedCpf = $currentUser['cpf'];
} else {
    $formattedCpf = 'Não informado (somente leitura)';
}

$currentPhoto = trim((string)($currentUser['photo'] ?? ''));
$hasPhoto = $currentPhoto !== '' && imagemExiste($currentPhoto);

$displayName = trim($currentUser['name'] ?? 'Colaborador');
$parts = preg_split('/\s+/', $displayName);
$initials = mb_strtoupper(mb_substr($parts[0], 0, 1) . (isset($parts[1]) ? mb_substr(end($parts), 0, 1) : mb_substr($parts[0], 1, 1)));

$pageTitle = !empty($_SESSION['admin_must_change_pwd']) ? 'Completar Cadastro & Senha' : 'Meus Dados & Segurança';
require_once __DIR__ . '/../includes/header_admin.php';
?>
<div class="admin-wrapper">
    <?php require_once __DIR__ . '/includes/sidebar.php'; ?>
    <main class="admin-main">
        <div class="admin-main__header">
            <div>
                <h1 class="admin-main__title"><?= icon('user', 26) ?> <?= e($pageTitle) ?></h1>
                <p class="admin-main__subtitle">Atualize sua foto de perfil, nome e número de WhatsApp ou altere sua senha de acesso de forma independente.</p>
            </div>
            <a href="<?= APP_URL ?>/admin/dashboard.php" class="btn btn--outline btn--sm"><?= icon('arrow-left', 15) ?> Voltar ao Dashboard</a>
        </div>

        <?php if (!empty($_SESSION['admin_must_change_pwd'])): ?>
            <div class="alert alert--warning animate">
                <?= icon('info', 18) ?>
                <span><strong>Primeiro acesso detectado:</strong> Você entrou com uma senha temporária. Defina uma <strong>Nova Senha Pessoal</strong> no quadro ao lado para liberar todas as funções do painel.</span>
            </div>
        <?php endif; ?>

        <div class="admin-form-grid" style="grid-template-columns:minmax(0, 1.35fr) minmax(340px, 1fr);align-items:start">

            <!-- CARD 1: DADOS DO PERFIL (FOTO, NOME, WHATSAPP E CPF BLOQUEADO) -->
            <div class="admin-card">
                <div class="admin-card__body">
                    <h3 class="admin-card__section-title"><?= icon('user', 18) ?> Meus Dados Pessoais</h3>

                    <?php if ($profileSuccess): ?>
                        <div class="alert alert--success animate"><?= icon('check-circle', 18) ?> <?= e($profileSuccess) ?></div>
                    <?php endif; ?>
                    <?php if ($profileError): ?>
                        <div class="alert alert--danger animate"><?= icon('alert-triangle', 18) ?> <?= e($profileError) ?></div>
                    <?php endif; ?>

                    <form method="POST" enctype="multipart/form-data" class="form">
                        <input type="hidden" name="csrf_token" value="<?= csrfToken() ?>">
                        <input type="hidden" name="form_action" value="save_profile">

                        <!-- FOTO DE PERFIL -->
                        <div class="media-UploadBox" style="margin-bottom:22px">
                            <div style="display:flex;align-items:center;gap:20px;flex-wrap:wrap">
                                <div style="position:relative;width:104px;height:104px;border-radius:50%;overflow:hidden;border:3px solid var(--gold);background:linear-gradient(135deg, var(--primary-dark), var(--primary));display:flex;align-items:center;justify-content:center;color:#fff;font-size:1.75rem;font-weight:800;flex-shrink:0;box-shadow:0 8px 20px rgba(10,36,24,.15)">
                                    <img id="selected-logo-img" src="<?= $hasPhoto ? e(imagem($currentPhoto)) : '' ?>" alt="<?= e($displayName) ?>" style="width:100%;height:100%;object-fit:cover;<?= $hasPhoto ? 'display:block' : 'display:none' ?>">
                                    <span id="profile-avatar-initials" style="<?= $hasPhoto ? 'display:none' : 'display:flex' ?>"><?= e($initials) ?></span>
                                </div>

                                <div style="flex:1;min-width:220px">
                                    <div style="font-weight:800;color:var(--admin-text);font-size:.95rem;margin-bottom:4px">Foto de Perfil</div>
                                    <p style="font-size:.8rem;color:var(--admin-text-muted);margin:0 0 12px">Escolha uma foto do acervo, envie do seu dispositivo ou recorte em formato quadrado (1:1).</p>

                                    <div class="media-UploadBox__actions">
                                        <button type="button" class="btn btn--primary btn--sm" onclick="openMediaPicker('1:1')">
                                            <?= icon('image', 15) ?> Escolher / Enviar Foto
                                        </button>
                                        <button type="button" class="btn btn--outline btn--sm" onclick="reopenCropModal()">
                                            <?= icon('crop', 15) ?> Ajustar Recorte (1:1)
                                        </button>
                                    </div>
                                    <span id="selected-logo-name" style="display:block;margin-top:6px;font-size:.78rem;color:var(--primary);font-weight:600"></span>
                                    <div id="selected-logo-preview" style="display:none"></div>

                                    <div style="margin-top:10px">
                                        <input type="file" name="photo" class="form__input" accept="image/*" onchange="previewProfilePhoto(this)" style="padding:7px 10px;font-size:.8rem">
                                    </div>

                                    <?php if ($hasPhoto): ?>
                                        <label style="display:inline-flex;align-items:center;gap:6px;margin-top:10px;font-size:.8rem;color:#b91c1c;cursor:pointer;font-weight:600">
                                            <input type="checkbox" name="remove_photo" value="1">
                                            <span>Remover foto atual</span>
                                        </label>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>

                        <div class="form__group">
                            <label class="form__label">Nome Completo *</label>
                            <input type="text" name="name" class="form__input" required value="<?= e($currentUser['name'] ?? '') ?>" placeholder="Seu nome completo">
                        </div>

                        <div class="form__row">
                            <div class="form__group">
                                <label class="form__label" style="display:flex;align-items:center;justify-content:space-between">
                                    <span>CPF</span>
                                    <span class="badge badge--neutral" style="font-size:.66rem;padding:2px 7px"><?= icon('lock', 11) ?> Bloqueado</span>
                                </label>
                                <input type="text" class="form__input" value="<?= e($formattedCpf) ?>" readonly disabled style="background:#f1f5f3;color:#64748b;cursor:not-allowed;border-style:dashed" title="O CPF não pode ser alterado">
                                <span class="form__help">O CPF vinculado ao seu cadastro é fixo e não pode ser trocado.</span>
                            </div>

                            <div class="form__group">
                                <label class="form__label">Número do WhatsApp / Telefone</label>
                                <input type="text" name="phone" id="adminPhoneInput" class="form__input" value="<?= e($currentUser['phone'] ?? '') ?>" placeholder="(93) 99999-9999" maxlength="16">
                                <span class="form__help">Usado para contato rápido e notificações da equipe.</span>
                            </div>
                        </div>

                        <div class="form__group">
                            <label class="form__label" style="display:flex;align-items:center;justify-content:space-between">
                                <span>E-mail de Acesso</span>
                                <span class="badge badge--neutral" style="font-size:.66rem;padding:2px 7px"><?= icon('lock', 11) ?> Identificador</span>
                            </label>
                            <input type="email" class="form__input" value="<?= e($currentUser['email'] ?? '') ?>" readonly disabled style="background:#f1f5f3;color:#64748b;cursor:not-allowed;border-style:dashed">
                        </div>

                        <div style="margin-top:8px">
                            <button type="submit" class="btn btn--primary" style="width:100%">
                                <?= icon('save', 18) ?> Salvar Meus Dados (Foto, Nome e WhatsApp)
                            </button>
                        </div>
                    </form>
                </div>
            </div>

            <!-- CARD 2: ALTERAR SENHA ISOLADAMENTE -->
            <div class="admin-card">
                <div class="admin-card__body">
                    <h3 class="admin-card__section-title"><?= icon('shield', 18) ?> Alterar Senha de Acesso</h3>
                    <p style="font-size:.84rem;color:var(--admin-text-muted);margin:-6px 0 18px;line-height:1.5">
                        Use este quadro apenas quando desejar redefinir sua senha. Seus dados pessoais ao lado não serão afetados.
                    </p>

                    <?php if ($passwordSuccess): ?>
                        <div class="alert alert--success animate"><?= icon('check-circle', 18) ?> <?= e($passwordSuccess) ?></div>
                    <?php endif; ?>
                    <?php if ($passwordError): ?>
                        <div class="alert alert--danger animate"><?= icon('alert-triangle', 18) ?> <?= e($passwordError) ?></div>
                    <?php endif; ?>

                    <form method="POST" class="form">
                        <input type="hidden" name="csrf_token" value="<?= csrfToken() ?>">
                        <input type="hidden" name="form_action" value="save_password">

                        <div class="form__group">
                            <label class="form__label">Nova Senha Pessoal *</label>
                            <div style="position:relative">
                                <input type="password" name="password" id="newPasswordInput" class="form__input" required minlength="6" placeholder="Mínimo de 6 caracteres" style="padding-right:44px">
                                <button type="button" onclick="togglePwdVisibility('newPasswordInput')" style="position:absolute;right:10px;top:50%;transform:translateY(-50%);background:none;border:none;color:var(--admin-text-muted);cursor:pointer;padding:4px" title="Mostrar / Ocultar senha">
                                    <?= icon('eye', 17) ?>
                                </button>
                            </div>
                        </div>

                        <div class="form__group">
                            <label class="form__label">Confirmar Nova Senha *</label>
                            <div style="position:relative">
                                <input type="password" name="confirm_password" id="confirmPasswordInput" class="form__input" required minlength="6" placeholder="Repita a nova senha" style="padding-right:44px">
                                <button type="button" onclick="togglePwdVisibility('confirmPasswordInput')" style="position:absolute;right:10px;top:50%;transform:translateY(-50%);background:none;border:none;color:var(--admin-text-muted);cursor:pointer;padding:4px" title="Mostrar / Ocultar senha">
                                    <?= icon('eye', 17) ?>
                                </button>
                            </div>
                        </div>

                        <?php if (!empty($_SESSION['admin_must_change_pwd']) || empty($currentUser['agreed_to_privacy'])): ?>
                            <div class="form__group">
                                <label class="form__checkbox">
                                    <input type="checkbox" name="privacy" id="privacy" value="1" required <?= !empty($currentUser['agreed_to_privacy']) ? 'checked' : '' ?>>
                                    <span>Li e concordo com a <a href="<?= APP_URL ?>/pages/privacidade.php" target="_blank" rel="noopener noreferrer" style="color:var(--primary);font-weight:700">Política de Privacidade</a> *</span>
                                </label>
                            </div>
                        <?php endif; ?>

                        <button type="submit" class="btn btn--gold" style="width:100%;margin-top:6px">
                            <?= icon('lock', 17) ?> Atualizar Apenas a Senha
                        </button>
                    </form>
                </div>
            </div>

        </div>

        <script>
        function previewProfilePhoto(input) {
            if (input.files && input.files[0]) {
                var reader = new FileReader();
                reader.onload = function(e) {
                    var img = document.getElementById('selected-logo-img');
                    var initials = document.getElementById('profile-avatar-initials');
                    if (img) {
                        img.src = e.target.result;
                        img.style.display = 'block';
                    }
                    if (initials) {
                        initials.style.display = 'none';
                    }
                };
                reader.readAsDataURL(input.files[0]);
            }
        }

        // Observa mudanças na imagem selecionada pelo modal da Galeria/Cropper
        (function() {
            var img = document.getElementById('selected-logo-img');
            var initials = document.getElementById('profile-avatar-initials');
            if (img && initials) {
                var observer = new MutationObserver(function() {
                    if (img.getAttribute('src') && img.getAttribute('src').trim() !== '') {
                        img.style.display = 'block';
                        initials.style.display = 'none';
                    }
                });
                observer.observe(img, { attributes: true, attributeFilter: ['src'] });
            }

            // Máscara automática para o WhatsApp (99) 99999-9999
            var phoneInput = document.getElementById('adminPhoneInput');
            if (phoneInput) {
                phoneInput.addEventListener('input', function() {
                    var digits = this.value.replace(/\D/g, '').slice(0, 11);
                    if (digits.length > 10) {
                        this.value = '(' + digits.slice(0, 2) + ') ' + digits.slice(2, 7) + '-' + digits.slice(7);
                    } else if (digits.length > 6) {
                        this.value = '(' + digits.slice(0, 2) + ') ' + digits.slice(2, 6) + '-' + digits.slice(6);
                    } else if (digits.length > 2) {
                        this.value = '(' + digits.slice(0, 2) + ') ' + digits.slice(2);
                    } else if (digits.length > 0) {
                        this.value = '(' + digits;
                    } else {
                        this.value = '';
                    }
                });
            }
        })();

        function togglePwdVisibility(inputId) {
            var input = document.getElementById(inputId);
            if (!input) return;
            input.type = input.type === 'password' ? 'text' : 'password';
        }
        </script>

        <?php
        $pickerDefaultAspect = '1:1';
        require_once __DIR__ . '/includes/media-picker.php';
        ?>
    </main>
</div>
<?php require_once __DIR__ . '/../includes/footer_admin.php'; ?>
