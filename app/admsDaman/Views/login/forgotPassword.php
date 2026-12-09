<?php

use App\admsDaman\Helpers\CSRFHelper;

$email = htmlspecialchars((string) ($this->data['form']['email'] ?? ''), ENT_QUOTES);

?>

<div class="login-eyebrow">Recuperar acesso</div>

<h1 class="login-title">Esqueceu a senha?</h1>

<p class="login-subtitle">Informe seu e-mail e enviaremos as instruções para criar uma nova senha.</p>

<?php include './app/admsDaman/Views/partials/alerts.php'; ?>

<form action="" method="POST" data-auth-form novalidate>

    <input type="hidden" name="csrf_token" value="<?= CSRFHelper::generateCSRFToken('form_forgot_password'); ?>">

    <div class="form-floating mb-4">
        <input
            type="email"
            class="form-control"
            id="email"
            name="email"
            value="<?= $email; ?>"
            placeholder="E-mail"
            autocomplete="email"
            autofocus
            required>
        <label for="email">E-mail</label>
    </div>

    <button type="submit" class="btn btn-brand w-100 mb-4" data-loading-text="Enviando...">
        Enviar instruções
    </button>

    <a href="<?= $_ENV['URL_ADM']; ?>login" class="login-link">
        <i class="fa-solid fa-arrow-left me-1"></i>
        Voltar para o login
    </a>

</form>
