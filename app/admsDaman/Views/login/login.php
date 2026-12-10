<?php

use App\admsDaman\Helpers\CSRFHelper;

/*
 * O e-mail volta preenchido (escapado) se o login falhar.
 * A senha NUNCA volta para o HTML.
 */
$username = htmlspecialchars((string) ($this->data['form']['username'] ?? ''), ENT_QUOTES);

?>

<div class="login-eyebrow"><?= htmlspecialchars(\App\admsDaman\Helpers\SeasonalTheme::eyebrow('Área restrita')); ?></div>

<h1 class="login-title">Acesse sua conta</h1>

<p class="login-subtitle">Entre com seu e-mail e senha.</p>

<?php include './app/admsDaman/Views/partials/alerts.php'; ?>

<form action="" method="POST" data-auth-form novalidate>

    <input type="hidden" name="csrf_token" value="<?= CSRFHelper::generateCSRFToken('form_login'); ?>">

    <div class="form-floating mb-3">
        <input
            type="email"
            class="form-control"
            id="username"
            name="username"
            value="<?= $username; ?>"
            placeholder="E-mail"
            autocomplete="username"
            <?= $username === '' ? 'autofocus' : ''; ?>
            required>
        <label for="username">E-mail</label>
    </div>

    <div class="input-group mb-1">

        <div class="form-floating">
            <input
                type="password"
                class="form-control"
                id="password"
                name="password"
                placeholder="Senha"
                autocomplete="current-password"
                <?= $username !== '' ? 'autofocus' : ''; ?>
                required>
            <label for="password">Senha</label>
        </div>

        <button
            type="button"
            class="btn btn-toggle-password"
            data-toggle-password="password"
            aria-label="Mostrar senha">
            <span data-icon-show><i class="fa-solid fa-eye"></i></span>
            <span data-icon-hide class="d-none"><i class="fa-solid fa-eye-slash"></i></span>
        </button>

    </div>

    <div class="login-capslock d-none mb-2" data-capslock-for="password">
        <i class="fa-solid fa-triangle-exclamation me-1"></i>
        Caps Lock está ligado
    </div>

    <div class="d-flex justify-content-end mb-4 mt-2">
        <a href="<?= $_ENV['URL_ADM']; ?>forgot-password" class="login-link">Esqueceu a senha?</a>
    </div>

    <button type="submit" class="btn btn-brand w-100" data-loading-text="Entrando...">
        Entrar
    </button>

</form>

<div class="card-footer text-center py-3">
    Usuário: emanoel@damanarqeng.com.br<br>
    Senha: 123456A#<br>
</div>