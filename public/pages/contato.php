<?php
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../config/app.php';
require_once __DIR__ . '/../../includes/helpers.php';
require_once __DIR__ . '/../../includes/auth.php';

$pageTitle = 'Contato';

$msgSuccess = '';
$msgError   = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifyCsrf($_POST['csrf_token'] ?? '')) {
        $msgError = 'Token de segurança inválido. Recarregue a página.';
    } else {
    $name    = trim($_POST['name'] ?? '');
    $email   = trim($_POST['email'] ?? '');
    $subject = trim($_POST['subject'] ?? '');
    $message = trim($_POST['message'] ?? '');

    if (!$name || !$email || !$subject || !$message) {
        $msgError = 'Preencha todos os campos.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $msgError = 'E-mail inválido.';
    } else {
        // Salvar no banco de dados
        $stmt = db()->prepare('INSERT INTO contacts (name, email, subject, message, created_at) VALUES (?, ?, ?, ?, NOW())');
        $stmt->execute([$name, $email, $subject, $message]);

        // Enviar e-mail (sanitiza campos para prevenir header injection)
        $to         = 'puxirumdigital@ufopa.edu.br';
        $safeEmail  = filter_var($email, FILTER_SANITIZE_EMAIL);
        $safeName   = preg_replace('/[\r\n\t]/', ' ', $name);
        $safeSubject = preg_replace('/[\r\n\t]/', ' ', $subject);
        $headers    = "From: no-reply@puxirum.ufopa.edu.br\r\nReply-To: $safeEmail\r\nContent-Type: text/plain; charset=utf-8\r\n";
        $body       = "Nome: $safeName\nE-mail: $safeEmail\nAssunto: $safeSubject\n\nMensagem:\n$message";
        @mail($to, "Contato Puxirum: $safeSubject", $body, $headers);

        $msgSuccess = 'Mensagem enviada com sucesso! Entraremos em contato em breve.';
    }
    }
}

require_once __DIR__ . '/../../includes/header.php';
?>

<section class="page-header">
  <div class="container">
    <div class="page-header__breadcrumb">
      <a href="<?= APP_URL ?>">Início</a>
      <span>/</span>
      <span>Contato</span>
    </div>
    <h1 class="page-header__title">Contato</h1>
  </div>
</section>

<section class="section">
  <div class="container" style="max-width:800px">
    <div class="contato-grid animate">
      <div class="contato-card">
        <div class="contato-card__icon"><?= icon('mail', 28) ?></div>
        <h4 class="contato-card__title">E-mail</h4>
        <p class="contato-card__text"><a href="mailto:puxirumdigital@ufopa.edu.br">puxirumdigital@ufopa.edu.br</a></p>
      </div>
      <div class="contato-card">
        <div class="contato-card__icon"><?= icon('map-pin', 28) ?></div>
        <h4 class="contato-card__title">Localização</h4>
        <p class="contato-card__text">UFOPA — Campus Oriximiná<br>Dr. Domingos Diniz</p>
      </div>
      <div class="contato-card">
        <div class="contato-card__icon"><?= icon('globe', 28) ?></div>
        <h4 class="contato-card__title">Redes Sociais</h4>
        <p class="contato-card__text">Acompanhe o projeto nas redes sociais</p>
      </div>
    </div>

    <div class="animate">
      <p class="section__tag">Mensagem</p>
      <h2 class="section__title" style="font-size:1.3rem;margin-bottom:24px">Envie sua mensagem</h2>
    </div>

    <?php if ($msgSuccess): ?>
    <div class="alert alert--success animate"><?= e($msgSuccess) ?></div>
    <?php elseif ($msgError): ?>
    <div class="alert alert--danger animate"><?= e($msgError) ?></div>
    <?php endif; ?>

    <form method="POST" class="form animate">
      <input type="hidden" name="csrf_token" value="<?= csrfToken() ?>">
      <div class="form__group">
        <label class="form__label" for="contact-name">Nome</label>
        <input type="text" name="name" id="contact-name" class="form__input" required autocomplete="name">
      </div>
      <div class="form__group">
        <label class="form__label" for="contact-email">E-mail</label>
        <input type="email" name="email" id="contact-email" class="form__input" required autocomplete="email">
      </div>
      <div class="form__group">
        <label class="form__label" for="contact-subject">Assunto</label>
        <input type="text" name="subject" id="contact-subject" class="form__input" required>
      </div>
      <div class="form__group">
        <label class="form__label" for="contact-message">Mensagem</label>
        <textarea name="message" id="contact-message" class="form__textarea" required></textarea>
      </div>
      <button type="submit" class="btn btn--primary"><?= icon('mail', 18) ?> Enviar Mensagem</button>
    </form>
  </div>
</section>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>
