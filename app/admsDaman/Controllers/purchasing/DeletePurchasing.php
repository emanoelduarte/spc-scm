<?php

namespace App\admsDaman\Controllers\purchasing;

use App\admsDaman\Controllers\Services\OrderPurchaseStatusService;
use App\admsDaman\Helpers\CSRFHelper;
use App\admsDaman\Helpers\GenerateLog;
use App\admsDaman\Models\Repository\PurchasingRepository;

/**
 * Controller para exclusão de compras
 *
 * Esta classe gerencia o processo de exclusão de compra no sistema. Ela lida com a validação dos dados
 * do formulário, a exclusão do pedido do banco de dados e o registro de logs para operações bem-sucedidas ou
 * falhas. Além disso, redireciona o usuário para a página de listagem de compra com mensagens de sucesso ou erro.
 * 
 * @author Emanoel <emanoel.c.duarte@hotmail.com>
 * 
 * @package App\adms\Controllers\purchasing
 */
class DeletePurchasing
{
    /** @var array|string|null $dados Recebe os dados que devem ser enviados para a VIEW */
    private array|string|null $data = null;

    /**
     * Recuperar os detalhes da compra e processar a exclusão.
     *
     * Este método verifica a validade do token CSRF e a existência do ID da compra. Se válido, recupera os
     * detalhes da compra do banco de dados e tenta excluir a compra. Redireciona o usuário para a página de 
     * listagem de compras com mensagens apropriadas baseadas no sucesso ou falha da operação.
     * 
     * @return void
     */
    public function index(): void
    {
        // Receber os dados do formulário
        $this->data['form'] = filter_input_array(INPUT_POST, FILTER_UNSAFE_RAW);

        // Acessar o IF se existir o CSRF e for valido o CSRF
        if (!isset($this->data['form']['csrf_token']) or !CSRFHelper::validateCSRFToken('form_delete_purchasing', $this->data['form']['csrf_token']) or empty($this->data['form']['id'])) {

            // Chamar o método para salvar o log
            GenerateLog::generateLog("error", "Compra não encontrada", []);

            // Criar a mensagem de erro
            $_SESSION['error'] = "Compra não encontrada!";

            // Redirecionar o usuário para a página listar
            header("Location: {$_ENV['URL_ADM']}list-purchasings");

            return;
        }

        // Instanciar o Repository para recuperar o registro do banco de dados
        $deletePurchasing = new PurchasingRepository();
        $this->data['purchasing'] = $deletePurchasing->getPurchasing((int) $this->data['form']['id']);

        // Verificar se encontrou o registro no banco de dados
        if (!$this->data['purchasing']) {
            // Chamar o método para salvar o log
            GenerateLog::generateLog("error", "Compra não encontrada", ['id' => (int) $this->data['form']['id']]);

            // Criar a mensagem de erro
            $_SESSION['error'] = "Compra não encontrada";

            // Redirecionar o usuário para a página listar
            header("Location: {$_ENV['URL_ADM']}list-purchasings");

            return;
        }

        // Instanciar o Repository para apagar o registro do banco de dados
        $result = $deletePurchasing->deletePurchasing($this->data['form']['id']);

        // Acessa o IF se o repositório retornou TRUE
        if ($result) {
            // Itens apagados junto com a OC (cascata) voltam a ficar disponíveis: recalcular o pedido
            (new OrderPurchaseStatusService())->recalculate((int) ($this->data['purchasing']['order_number'] ?? 0));

            // Criar a mensagem de sucesso ao apagar
            $_SESSION['success'] = "Compra apagada com sucesso!";

            // Redirecionar o usuário para a página de listar
            header("Location: {$_ENV['URL_ADM']}list-purchasings");

            return;
        } else {
            // Criar a mensagem de erro ao tentar apagar
            $_SESSION['error'] = "Compra não apagada!";

            // Redirecionar o usuário para a página de listar
            header("Location: {$_ENV['URL_ADM']}list-purchasings");
        }
    }
}