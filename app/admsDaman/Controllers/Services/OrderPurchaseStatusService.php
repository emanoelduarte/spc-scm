<?php

namespace App\admsDaman\Controllers\Services;

use App\admsDaman\Helpers\GenerateLog;
use App\admsDaman\Models\Repository\OrderCommentsRepository;
use App\admsDaman\Models\Repository\OrdersRepository;
use App\admsDaman\Models\Repository\StatusRepository;

/**
 * Status do pedido conforme as compras (OCs) geradas a partir dele.
 *
 * Chamado ao APROVAR, CANCELAR e APAGAR uma OC. Olha quantos itens do
 * pedido estão numa OC ativa (não cancelada) e define:
 *
 *   todos os itens comprados    -> 3 COMPRADO
 *   só parte dos itens          -> 4 COMPRA PARCIAL
 *   nenhum item comprado        -> 1 ANALISE (ex.: a única OC foi cancelada)
 *
 * Itens cancelados do pedido não contam. Só mexe em pedido que está em
 * ANALISE, ORÇAMENTO, COMPRADO ou COMPRA PARCIAL: pedido já entregue,
 * locado, devolvido ou cancelado não é alterado por aqui.
 *
 * OCs antigas (anteriores ao vínculo item do pedido -> item da OC) não dizem
 * quais itens cobrem. Se só houver OCs antigas ativas, o status não é rebaixado;
 * e ao aprovar uma OC antiga, o pedido vai para COMPRADO, como era antes.
 *
 * Cada mudança fica registrada no histórico do pedido.
 */
class OrderPurchaseStatusService
{
    public const ANALYSIS = 1;
    public const BUDGET = 2;
    public const PURCHASED = 3;
    public const PARTIAL_PURCHASE = 4;

    /** Status que este serviço pode alterar */
    private const MANAGED_STATUSES = [self::ANALYSIS, self::BUDGET, self::PURCHASED, self::PARTIAL_PURCHASE];

    /**
     * Recalcular e gravar o status do pedido.
     *
     * @param bool $afterApproval true ao aprovar uma OC (ativa o comportamento
     *                            antigo para OCs sem vínculo: vai para COMPRADO)
     *
     * @return int|null Novo status, ou null se não mudou
     */
    public function recalculate(int $orderId, bool $afterApproval = false): ?int
    {
        $ordersRepository = new OrdersRepository();
        $coverage = $ordersRepository->getPurchaseCoverage($orderId);

        if (!$coverage || !in_array($coverage['status_id'], self::MANAGED_STATUSES, true)) {
            return null;
        }

        $newStatus = null;

        if ($coverage['total'] > 0 && $coverage['covered'] >= $coverage['total']) {

            $newStatus = self::PURCHASED;

        } elseif ($coverage['covered'] > 0) {

            $newStatus = self::PARTIAL_PURCHASE;

        } elseif ($coverage['legacy_active'] > 0) {

            // Só OCs antigas, sem vínculo: não dá para saber o que cobrem
            $newStatus = $afterApproval ? self::PURCHASED : null;

        } else {

            $newStatus = self::ANALYSIS;
        }

        if ($newStatus === null || $newStatus === $coverage['status_id']) {
            return null;
        }

        if (!$ordersRepository->setOrderStatus($orderId, $newStatus)) {
            GenerateLog::generateLog("error", "Status do pedido não atualizado após compra", [
                'order_id' => $orderId,
                'status' => $newStatus,
            ]);
            return null;
        }

        $this->registerHistory($orderId, $coverage['status_id'], $newStatus);

        return $newStatus;
    }

    /**
     * Registrar a mudança no histórico do pedido ("alterou o status de X para Y").
     */
    private function registerHistory(int $orderId, int $oldStatus, int $newStatus): void
    {
        $statusRepository = new StatusRepository();

        $oldName = ($statusRepository->getStatus($oldStatus) ?: [])['name'] ?? (string) $oldStatus;
        $newName = ($statusRepository->getStatus($newStatus) ?: [])['name'] ?? (string) $newStatus;

        (new OrderCommentsRepository())->insertMultipleComments([[
            'order_id' => $orderId,
            'user_id' => $_SESSION['user_id'] ?? null,
            'type' => 'auto',
            'action' => 'update_status',
            'field' => 'status',
            'old_value' => $oldName,
            'new_value' => $newName,
            'comment' => null,
            'item_id' => null,
        ]]);
    }
}
