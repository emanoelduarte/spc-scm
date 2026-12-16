<?php

/*
 * Modo manutenção: precisa ser a PRIMEIRA coisa a rodar, antes do Composer,
 * do .env e da sessão (veja app/maintenance/guard.php e docs/MANUTENCAO.md).
 */
require __DIR__ . '/app/maintenance/guard.php';

// ini_set('display_errors', 1);
// ini_set('output_buffering', 'Off');
// error_reporting(E_ALL);

use Routes\PageController;

//Carregar Composer
require './vendor/autoload.php';

// Instanciar a dependência de variaves de ambiente
$dotenv = Dotenv\Dotenv::createUnsafeImmutable(__DIR__);
$dotenv->load();

/*
 * Host canônico ANTES da sessão: quem entra pelo host com/sem
 * www diferente do URL_ADM é levado para o host certo, para o
 * cookie de sessão nascer no mesmo host para onde o login
 * redireciona (antes era preciso logar duas vezes).
 */
App\admsDaman\Helpers\CanonicalHost::enforce();

/*
 * Cookie de sessão:
 * - httponly: JavaScript não lê o cookie (protege contra roubo de sessão via XSS);
 * - samesite Lax: não é enviado em POST vindo de outro site;
 * - secure: só trafega por HTTPS quando o acesso é HTTPS.
 */
session_set_cookie_params([
    'lifetime' => 0,
    'path' => '/',
    'httponly' => true,
    'samesite' => 'Lax',
    'secure' => App\admsDaman\Helpers\CanonicalHost::isHttps(),
]);

session_start(); // Inicia a sessão para se trabalhar com variáveis de sessão

// Definir a timezone
date_default_timezone_set($_ENV['APP_TIMEZONE']);

// Apresentar ou ocutar os erros
if (isset($_ENV['APP_DEBUG']) && $_ENV['APP_DEBUG'] === 'true') {
    // Ambiente de desenvolvimento - deve mostrar os erros
    ini_set('display_errors', 1);
    ini_set('display_startup_errors', 1);
    error_reporting(E_ALL); // Exibe todos os erros, incluindo E_DEPRECATED e E_WARNING
} else {
    // Ambiente de produção - não deve mostrar erros
    ini_set('display_errors', 0);
    ini_set('display_startup_errors', 0);
    error_reporting(0); // Nenhum erro é exibido, mas eles ainda são registrados no log
}

// Instanciar a classe page controller
$url = new PageController();

// Chamar o método para carregar a página ou a controller
$url->loadPage();