<?php

namespace App\admsDaman\Controllers\Services;

use App\admsDaman\Helpers\NormalizeDecimal;
use App\admsDaman\Models\Repository\OrdersRepository;
use App\admsDaman\Models\Repository\PurchasingQuoteRepository;

/**
 * Regras da tela "Gerar compra" (cotação a partir de um pedido).
 *
 * Usado pelo GeneratePurchasing (exibir a tela) e pelo CreatePurchasingQuote
 * (gravar a cotação), para os dois aplicarem exatamente as mesmas regras:
 *
 *  - o usuário precisa ter acesso à obra do pedido;
 *  - pedido cancelado não gera compra;
 *  - descrição, quantidade e preço dos itens vêm SEMPRE do banco;
 *    do formulário só se aproveita QUAIS itens foram marcados;
 *  - item já numa cotação pendente ou numa compra ativa fica travado
 *    (volta a ficar livre se a cotação for rejeitada ou a compra cancelada);
 *  - item sem quantidade ou sem preço, ou cancelado, não pode ser marcado.
 */
class PurchaseOrderGenerationService
{
    /** Status do pedido / do item: CANCELADO */
    public const CANCELED_STATUS = 10;

    /**
     * Carregar o pedido e os itens prontos para a tela.
     *
     * @return array ['error' => 'mensagem'] ou ['order' => [...], 'items' => [...]]
     *   Cada item: dados do banco + 'lock' (null ou ['kind', 'id', 'label']),
     *   'selectable' (bool) e 'line_total' (float).
     */
    public function load(int $orderId, int $userId): array
    {
        $ordersRepository = new OrdersRepository();
        $order = $orderId > 0 ? $ordersRepository->getOrder($orderId) : false;

        if (!$order) {
            return ['error' => 'Pedido não encontrado!'];
        }

        $projectAccessService = new ProjectAccessService();

        if (!$projectAccessService->canAccessProject($userId, (int) $order['adms_daman_project_id'])) {
            return ['error' => 'Você não possui acesso a este pedido!', 'log' => true];
        }

        if ((int) $order['adms_daman_acquisition_status_id'] === self::CANCELED_STATUS) {
            return ['error' => 'Pedido cancelado não pode gerar compra.'];
        }

        $locks = (new PurchasingQuoteRepository())->getOrderItemsInActivePurchase($orderId);

        $items = [];

        foreach ($ordersRepository->getItems($orderId) ?: [] as $item) {

            $itemId = (int) $item['item_id'];
            $quantity = NormalizeDecimal::parse($item['purchased_quantity'] ?? null) ?? 0.0;
            $price = NormalizeDecimal::parse($item['unit_price'] ?? null) ?? 0.0;

            $lock = null;

            if (isset($locks[$itemId])) {

                $lockInfo = $locks[$itemId];

                $lock = [
                    'kind' => $lockInfo['kind'],
                    'id' => $lockInfo['id'],
                    'label' => $lockInfo['kind'] === 'purchasing'
                        ? "já na OC {$lockInfo['id']}"
                        : "em aprovação (cotação {$lockInfo['id']})",
                ];

            } elseif ((int) ($item['adms_daman_acquisition_status_id'] ?? 0) === self::CANCELED_STATUS) {

                $lock = ['kind' => 'canceled', 'id' => null, 'label' => 'item cancelado'];

            } elseif ($quantity <= 0) {

                $lock = ['kind' => 'no_quantity', 'id' => null, 'label' => 'sem quantidade comprada · ajuste no pedido'];

            } elseif ($price <= 0) {

                $lock = ['kind' => 'no_price', 'id' => null, 'label' => 'sem preço · ajuste no pedido'];
            }

            $items[] = $item + [
                'quantity_number' => $quantity,
                'price_number' => $price,
                'line_total' => round($quantity * $price, 2),
                'lock' => $lock,
                'selectable' => $lock === null,
            ];
        }

        return ['order' => $order, 'items' => $items];
    }

    /**
     * Montar os itens da cotação a partir do banco, só com os marcados.
     *
     * @param array $items        Itens de load()
     * @param array $postedItems  $_POST['items']: [item_id => ['selected_item' => 1]]
     *
     * @return array ['items' => [...], 'error' => null|'mensagem']
     *   'items' traz TODOS os itens do pedido no formato que o DiscountCalculator,
     *   a validação e o repositório esperam, com 'selected_item' = 1 nos marcados.
     */
    public function selectedItemsFromDatabase(array $items, array $postedItems): array
    {
        $result = [];
        $selectedCount = 0;
        $blockedTried = [];

        foreach ($items as $item) {

            $itemId = (int) $item['item_id'];
            $wanted = !empty($postedItems[$itemId]['selected_item']);

            // Marcado na tela, mas travado (pode ter sido alterado pelo inspetor,
            // ou outro comprador gerou a cotação enquanto a tela estava aberta)
            if ($wanted && !$item['selectable']) {
                $blockedTried[] = $item['description'] . ' (' . $item['lock']['label'] . ')';
                $wanted = false;
            }

            if ($wanted) {
                $selectedCount++;
            }

            $result[] = [
                'item_id' => $itemId,
                'description' => $item['description'],
                'adms_daman_measurement_units_id' => (int) $item['adms_daman_measurement_units_id'],
                // Valores do banco no formato com ponto, que o NormalizeDecimal lê
                'purchased_quantity' => number_format($item['quantity_number'], 2, '.', ''),
                'unit_price' => number_format($item['price_number'], 2, '.', ''),
                'selected_item' => $wanted ? 1 : 0,
            ];
        }

        $error = null;

        if ($blockedTried) {
            $error = 'Estes itens não podem entrar nesta compra: ' . implode('; ', $blockedTried) . '.';
        } elseif ($selectedCount === 0) {
            $error = 'Selecione pelo menos um item para continuar.';
        }

        return ['items' => $result, 'error' => $error];
    }
}
