<?php

namespace App\admsDaman\Controllers\nfes;

use App\admsDaman\Helpers\CSRFHelper;
use App\admsDaman\Models\Repository\NfeRepository;

/**
 * Controller responsável por marcar
 * uma NF-e como conferida.
 *
 * Só aceita POST com token CSRF: mudar o estado por um link
 * (GET) permitia marcar a nota por engano (clique acidental,
 * pré-carregamento do navegador) ou a partir de outro site.
 */
class CheckNfe
{
    /**
     * Marcar NF-e como conferida.
     *
     * @param string|int $id
     * @return void
     */
    public function index(string|int $id): void
    {
        if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {

            $_SESSION['error'] = 'Operação inválida.';

            $this->redirect();
        }


        $token = (string) (filter_input(INPUT_POST, 'csrf_token', FILTER_UNSAFE_RAW) ?? '');

        if ($token === '' || !CSRFHelper::validateCSRFToken('form_check_nfe', $token)) {

            $_SESSION['error'] = 'Token de segurança inválido ou expirado. Tente novamente.';

            $this->redirect();
        }


        $nfeId = (int) $id;

        $userId = (int) ($_SESSION['user_id'] ?? 0);

        if ($nfeId <= 0 || $userId <= 0) {

            $_SESSION['error'] = 'NF-e ou usuário inválido.';

            $this->redirect();
        }


        $nfeRepository = new NfeRepository();

        if ($nfeRepository->markAsChecked($nfeId, $userId)) {

            $_SESSION['success'] = "NF-e marcada como conferida com sucesso.";

        } else {

            $_SESSION['error'] = "Não foi possível marcar a NF-e como conferida (ela pode já estar conferida).";
        }

        $this->redirect();
    }


    private function redirect(): never
    {
        header(
            'Location: ' . $_ENV['URL_ADM'] . 'list-nfes'
        );

        exit;
    }
}
