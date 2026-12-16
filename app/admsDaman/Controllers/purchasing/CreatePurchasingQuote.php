<?php

namespace App\admsDaman\Controllers\purchasing;

use App\admsDaman\Controllers\Services\PurchaseOrderGenerationService;
use App\admsDaman\Controllers\Services\Validation\ValidationPurchasingService;
use App\admsDaman\Helpers\CSRFHelper;
use App\admsDaman\Helpers\DiscountCalculator;
use App\admsDaman\Helpers\GenerateLog;
use App\admsDaman\Models\Repository\PurchasingQuoteRepository;
use DateTime;

/**
 * Enviar a compra para aprovação (cria a cotação a partir do pedido).
 *
 * Segurança: do formulário só se aproveita o que o comprador escolhe
 * (fornecedor, prazo, pagamento, frete, desconto, serviço, endereço e
 * QUAIS itens entram). Descrição, quantidade e preço dos itens, obra,
 * tipo e solicitante vêm do banco / da sessão. Os campos "somente leitura"
 * da tela podem ser alterados pelo inspetor do navegador e não são usados.
 *
 * @author Emanoel <emanoel.c.duarte@hotmail.com>
 * @package App\admsDaman\Controllers\purchasing
 */
class CreatePurchasingQuote
{
    /** @var array $data Dados enviados para a VIEW */
    private array $data = [];

    public function index(): void
    {
        $this->data['form'] = filter_input_array(INPUT_POST, FILTER_UNSAFE_RAW) ?? [];

        $orderId = (int) ($this->data['form']['adms_daman_order_id'] ?? 0);
        $userId = (int) $_SESSION['user_id'];

        if (!isset($this->data['form']['csrf_token']) || !CSRFHelper::validateCSRFToken('form_generate_purchasing_quote', $this->data['form']['csrf_token'])) {
            GenerateLog::generateLog("error", "Aprovação não enviada", ['order_id' => $orderId]);
            $_SESSION['error'] = "Aprovação não enviada! Dados não conferem, tente novamente.";
            header("Location: {$_ENV['URL_ADM']}generate-purchasing/{$orderId}");
            return;
        }

        $service = new PurchaseOrderGenerationService();
        $loaded = $service->load($orderId, $userId);

        if (isset($loaded['error'])) {

            if (!empty($loaded['log'])) {
                GenerateLog::generateLog("error", "Tentativa de enviar compra de pedido sem acesso", [
                    'user_id' => $userId,
                    'order_id' => $orderId,
                ]);
            }

            $_SESSION['error'] = $loaded['error'];
            header("Location: {$_ENV['URL_ADM']}list-orders");
            return;
        }

        $order = $loaded['order'];

        // Dados que não são escolha do comprador: sempre do pedido / da sessão
        $this->data['form']['adms_daman_project_id'] = (int) $order['adms_daman_project_id'];
        $this->data['form']['adms_daman_acquisition_types_id'] = (int) $order['adms_daman_acquisition_types_id'];
        $this->data['form']['adms_daman_user_id'] = $userId;

        // Desconto como foi digitado (o calculador substitui pelo valor em R$)
        $typedDiscount = (string) ($this->data['form']['discount_value'] ?? '');

        // Itens: do banco, só os marcados
        $selection = $service->selectedItemsFromDatabase($loaded['items'], (array) ($this->data['form']['items'] ?? []));
        $this->data['form']['items'] = $selection['items'];

        // Validações
        $errors = (new ValidationPurchasingService())->validate($this->data['form']);

        $date = trim((string) ($this->data['form']['expected_receipt_date'] ?? ''));
        $parsedDate = DateTime::createFromFormat('!d/m/Y', $date);

        if ($date !== '' && empty($errors['expected_receipt_date']) && (!$parsedDate || $parsedDate->format('d/m/Y') !== $date)) {
            $errors['expected_receipt_date'] = 'Prazo de entrega inválido. Use o formato dd/mm/aaaa.';
        }

        if ($selection['error']) {
            $errors['items'] = $selection['error'];
        }

        if (empty($errors)) {

            // Desconto calculado sobre os valores do banco
            $discount = (new DiscountCalculator())->calculateDiscount($this->data['form']);

            if ($discount === false) {
                $errors['discount'] = "Para aplicar o desconto, é necessário informar o valor e escolher uma modalidade de desconto!";
            } else {
                $this->data['form']['discount_value'] = $discount;
            }
        }

        if (!empty($errors)) {
            $this->data['errors'] = array_values($errors);
            $this->data['form']['discount_value'] = $typedDiscount;
            $this->viewQuote($loaded);
            return;
        }

        $result = (new PurchasingQuoteRepository())->createQuote($this->data['form']);

        if ($result) {
            $_SESSION['success'] = "Cotação enviada para aprovação com sucesso!";
            header("Location: {$_ENV['URL_ADM']}view-purchasing-quote/{$result}");
            return;
        }

        $this->data['errors'][] = "Erro ao enviar cotação. Tente novamente.";
        $this->data['form']['discount_value'] = $typedDiscount;
        $this->viewQuote($loaded);
    }

    /**
     * Voltar para a tela com os dados digitados e os itens que estavam marcados.
     */
    private function viewQuote(array $loaded): void
    {
        $selected = [];

        foreach ($this->data['form']['items'] ?? [] as $item) {
            if (!empty($item['selected_item'])) {
                $selected[(int) $item['item_id']] = true;
            }
        }

        $this->data['getOrder'] = $loaded['order'];
        $this->data['items'] = $loaded['items'];
        $this->data['selected_items'] = $selected;

        GeneratePurchasing::loadView($this->data);
    }
}
