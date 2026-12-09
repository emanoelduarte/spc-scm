<?php

use App\admsDaman\Helpers\CSRFHelper;

/*
 * O e-mail volta preenchido (escapado) se houver erro.
 * As senhas NUNCA voltam para o HTML.
 */
$email = htmlspecialchars((string) ($this->data['form']['email'] ?? ''), ENT_QUOTES);

?>

<div class="login-eyebrow">Recuperar acesso</div>

<h1 class="login-title">Criar nova senha</h1>

<p class="login-subtitle">Confirme seu e-mail e defina a nova senha.</p>

<?php include './app/admsDaman/Views/partials/alerts.php'; ?>

<form action="" method="POST" data-auth-form novalidate>

    <input type="hidden" name="csrf_token" value="<?= CSRFHelper::generateCSRFToken('form_reset_password'); ?>">

    <div class="form-floating mb-3">
        <input
            type="email"
            class="form-control"
            id="email"
            name="email"
            value="<?= $email; ?>"
            placeholder="E-mail"
            autocomplete="username"
            required>
        <label for="email">E-mail</label>
    </div>

    <div class="input-group mb-3">

        <div class="form-floating">
            <input
                type="password"
                class="form-control"
                id="password"
                name="password"
                placeholder="Nova senha"
                autocomplete="new-password"
                required>
            <label for="password">Nova senha</label>
        </div>

        <button type="button" class="btn btn-toggle-password" data-toggle-password="password" aria-label="Mostrar senha">
            <span data-icon-show><i class="fa-solid fa-eye"></i></span>
            <span data-icon-hide class="d-none"><i class="fa-solid fa-eye-slash"></i></span>
        </button>

    </div>

    <div class="form-floating mb-1">
        <input
            type="password"
            class="form-control"
            id="confirm_password"
            name="confirm_password"
            placeholder="Confirmar nova senha"
            autocomplete="new-password"
            required>
        <label for="confirm_password">Confirmar nova senha</label>
    </div>

    <div class="login-capslock d-none mb-2" data-capslock-for="confirm_password">
        <i class="fa-solid fa-triangle-exclamation me-1"></i>
        Caps Lock está ligado
    </div>

    <button type="submit" class="btn btn-brand w-100 mt-3 mb-4" data-loading-text="Salvando...">
        Salvar nova senha
    </button>

    <a href="<?= $_ENV['URL_ADM']; ?>login" class="login-link">
        <i class="fa-solid fa-arrow-left me-1"></i>
        Voltar para o login
    </a>

</form>
