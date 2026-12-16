<!DOCTYPE html>
<html lang="<?= $_ENV['APP_LOCALE']; ?>">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <link rel="shortcut icon" href="<?= $_ENV['URL_ADM']; ?>public/admsDaman/image/icon/favicon.ico" type="image/x-icon">

    <link rel="stylesheet" href="<?= $_ENV['URL_ADM']; ?>public/admsDaman/css/bootstrap.min.css">

    <link rel="stylesheet" href="<?= $_ENV['URL_ADM']; ?>public/admsDaman/css/login.css">

    <?php
    // Tema sazonal (ex.: Natal) decidido pela data no servidor
    $seasonalTheme = \App\admsDaman\Helpers\SeasonalTheme::current();
    ?>

    <?php if ($seasonalTheme): ?>
        <link rel="stylesheet" href="<?= $_ENV['URL_ADM']; ?>public/admsDaman/css/login-<?= $seasonalTheme; ?>.css">
    <?php endif; ?>

    <script src="https://use.fontawesome.com/releases/v6.3.0/js/all.js" crossorigin="anonymous"></script>

    <title>
        <?= htmlspecialchars($_ENV['APP_NAME'] . ' - ' . ($this->data['title_head'] ?? '')); ?>
    </title>
</head>

<body class="login-page<?= $seasonalTheme ? ' theme-' . $seasonalTheme : ''; ?>">

    <div class="login-shell">

        <!--
            Imagem da marca. Para outro cliente, troque o arquivo
            public/admsDaman/image/login/login-background.jpg
        -->
        <div
            class="login-hero"
            role="img"
            aria-label="<?= htmlspecialchars($_ENV['APP_NAME']); ?>"
            style="background-image: url('<?= $_ENV['URL_ADM']; ?>public/admsDaman/image/login/login-background.jpg');">

            <?php
            // Cena do tema (natalScene.php / reveillonScene.php)
            if ($seasonalTheme) {
                include __DIR__ . '/../partials/login/' . $seasonalTheme . 'Scene.php';
            }
            ?>

        </div>


        <main class="login-panel" data-bs-theme="dark">

            <div class="login-box">

                <?php
                // Conteúdo da tela (login, esqueci a senha, nova senha)
                include $this->view;
                ?>

                <div class="login-footer">
                    &copy; <?= date('Y'); ?> <?= htmlspecialchars($_ENV['APP_NAME']); ?>
                </div>

            </div>

        </main>

    </div>


    <script src="<?= $_ENV['URL_ADM']; ?>public/admsDaman/js/bootstrap.bundle.min.js"></script>

    <script>
        /*
         * Só comportamento da interface. Validação e login
         * continuam no PHP.
         */
        document.addEventListener('DOMContentLoaded', function () {

            // Mostrar / ocultar senha
            document.querySelectorAll('[data-toggle-password]').forEach(function (button) {

                button.addEventListener('click', function () {

                    const input = document.getElementById(button.dataset.togglePassword);

                    const show = input.type === 'password';

                    input.type = show ? 'text' : 'password';

                    button.setAttribute('aria-label', show ? 'Ocultar senha' : 'Mostrar senha');

                    button.querySelector('[data-icon-show]').classList.toggle('d-none', show);
                    button.querySelector('[data-icon-hide]').classList.toggle('d-none', !show);

                    input.focus();
                });
            });

            // Aviso de Caps Lock ligado
            document.querySelectorAll('input[type="password"]').forEach(function (input) {

                const warning = document.querySelector('[data-capslock-for="' + input.id + '"]');

                if (!warning) {
                    return;
                }

                const check = function (event) {
                    if (typeof event.getModifierState === 'function') {
                        warning.classList.toggle('d-none', !event.getModifierState('CapsLock'));
                    }
                };

                input.addEventListener('keydown', check);
                input.addEventListener('keyup', check);
                input.addEventListener('blur', function () {
                    warning.classList.add('d-none');
                });
            });

            // Evitar envio duplo: desabilita o botão e mostra "carregando"
            document.querySelectorAll('form[data-auth-form]').forEach(function (form) {

                form.addEventListener('submit', function () {

                    const button = form.querySelector('button[type="submit"]');

                    if (!button || button.disabled) {
                        return;
                    }

                    button.disabled = true;

                    button.innerHTML =
                        '<span class="spinner-border spinner-border-sm me-2" aria-hidden="true"></span>'
                        + (button.dataset.loadingText || 'Aguarde...');
                });
            });
        });
    </script>

<?php if (defined('SPCSCM_MAINTENANCE_BYPASS')) include 'app/maintenance/badge.php'; ?>
</body>

</html>
