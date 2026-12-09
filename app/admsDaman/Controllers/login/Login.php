<?php

namespace App\admsDaman\Controllers\login;

use App\admsDaman\Controllers\Services\Validation\ValidationLoginService;
use App\admsDaman\Controllers\Services\ValidationUserLogin;
use App\admsDaman\Helpers\CSRFHelper;
use App\admsDaman\Helpers\GenerateLog;
use App\admsDaman\Models\Services\LoginThrottleService;
use App\admsDaman\Views\Services\LoadViewService;

/**
 * Controller Login
 * 
 * @author Emanoel <emanoel.c.duarte@hotmail.com>
 * @package App\adms\Controllers\login
 */
class Login 
{

/** @var array|string|null $dados Rece os dados que devem ser enviados para a VIEW */
    private array|string|null $data = null;


    public function index()
    {
        // Receber os dados do formulário de Login
        $this->data['form'] = filter_input_array(INPUT_POST, FILTER_UNSAFE_RAW);

        // Acessa o IF se existir o CSRF e for válido o CSRF
        if (isset($this->data['form']['csrf_token']) and CSRFHelper::validateCSRFToken('form_login', $this->data['form']['csrf_token'])) {

            // Chamar método Login
            $this->login();
        } else {
            // Chamar o método carregar a view Login
            $this->viewLogin();
        }
    }

    /**
     * Carregar a visualização de criação de usuário.
     * 
     * Este método configura os dados necessários e carrega a view para a criação de um novo usuário.
     * 
     * @return void
     */
    private function viewLogin(): void
    {
        // Criar o título da página
        $this->data['title_head'] = "Login";

        // Carregar a VIEW
        $loadView = new LoadViewService("admsDaman/Views/login/login", $this->data);
        $loadView->loadViewLogin();
    }

    /**
     * Metódo de Login
     */
    private function login()
    {
        $throttle = new LoginThrottleService();

        $login = trim((string) ($this->data['form']['username'] ?? ''));

        $ip = LoginThrottleService::clientIp();


        /*
         * Muitas tentativas erradas: nem confere a senha.
         * A mensagem é igual exista o usuário ou não.
         */
        $status = $throttle->check($login, $ip);

        if ($status['blocked']) {

            GenerateLog::generateLog('warning', 'Login bloqueado por excesso de tentativas.', [
                'login' => $login,
                'ip' => $ip,
            ]);

            $_SESSION['error'] =
                'Muitas tentativas de acesso. Tente novamente em '
                . $status['minutes'] . ' minuto' . ($status['minutes'] > 1 ? 's' : '') . '.';

            $this->viewLogin();

            return;
        }

        // Validar os dados do formulário instanciando a validação
        // Instaciar a classe que valida os dados do formulário com Rakit
        $validationLogin = new ValidationLoginService();
        $this->data['errors'] = $validationLogin->validate($this->data['form']);

        // Acessa o if quando existir algum campo com dados incorretos
        if (!empty($this->data['errors'])) {

            // Chamar o método carregar a view Login
            $this->viewLogin();
            return;
        }

        // Instancia a classe Login
        $validationUserLogin = new ValidationUserLogin();
        $result = $validationUserLogin->validationUserLogin($this->data['form']);

        if ($result) {

            // Login certo: zera as falhas deste usuário.
            $throttle->clear($login);

            /*
             * Novo ID de sessão a cada login (evita "fixação de
             * sessão": um ID conhecido antes do login não serve
             * depois dele). Os dados da sessão são mantidos.
             */
            session_regenerate_id(true);

            // Redirecionar o usuário para a página dashboard
            header("Location: {$_ENV['URL_ADM']}dashboard");
            exit;

        } else {

            $throttle->registerFailure($login, $ip);

            // Chamar o método carregar a view Login
            $this->viewLogin();
            return;
        }
    }
}