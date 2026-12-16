<?php

namespace App\admsDaman\Controllers\purchasing;

use App\admsDaman\Controllers\Services\PageLayoutService;
use App\admsDaman\Controllers\Services\PurchaseOrderGenerationService;
use App\admsDaman\Helpers\GenerateLog;
use App\admsDaman\Models\Repository\PaymentMethodsRepository;
use App\admsDaman\Models\Repository\SuppliersRepository;
use App\admsDaman\Views\Services\LoadViewService;

/**
 * Controller da tela "Gerar compra" a partir de um pedido.
 *
 * Só exibe a tela. O envio para aprovação é feito pelo CreatePurchasingQuote.
 * As regras (acesso à obra, pedido cancelado, itens travados) ficam no
 * PurchaseOrderGenerationService, compartilhado pelos dois controllers.
 *
 * @author Emanoel <emanoel.c.duarte@hotmail.com>
 * @package App\admsDaman\Controllers\purchasing
 */
class GeneratePurchasing
{
    /** @var array $data Dados enviados para a VIEW */
    private array $data = [];

    public function index(int|string $orderId): void
    {
        $orderId = (int) $orderId;
        $userId = (int) $_SESSION['user_id'];

        $loaded = (new PurchaseOrderGenerationService())->load($orderId, $userId);

        if (isset($loaded['error'])) {

            if (!empty($loaded['log'])) {
                GenerateLog::generateLog("error", "Tentativa de gerar compra de pedido sem acesso", [
                    'user_id' => $userId,
                    'order_id' => $orderId,
                ]);
            }

            $_SESSION['error'] = $loaded['error'];
            header("Location: {$_ENV['URL_ADM']}list-orders");
            return;
        }

        $this->data['getOrder'] = $loaded['order'];
        $this->data['items'] = $loaded['items'];

        // Prazo de entrega sugerido: a previsão de recebimento do pedido, se ainda não passou
        $expected = $loaded['order']['expected_receipt_date'] ?? null;

        $this->data['form'] = [
            'expected_receipt_date' => ($expected && date('Y-m-d', strtotime($expected)) >= date('Y-m-d'))
                ? date('d/m/Y', strtotime($expected))
                : '',
            'service' => $loaded['order']['service'] ?? '',
            'delivery_address' => $loaded['order']['project_adrress'] ?? '',
        ];

        self::loadView($this->data);
    }

    /**
     * Carregar a tela (também usada pelo CreatePurchasingQuote ao voltar com erro).
     */
    public static function loadView(array $data): void
    {
        $data['getPaymentsSelect'] = (new PaymentMethodsRepository())->getAllPaymentSelect();
        $data['getAllSuppliersSelectActive'] = (new SuppliersRepository())->getAllSuppliersSelectActive();

        $pageElements = [
            'title_head' => "Gerar Compra",
            'menu' => "list-purchasings",
            'buttonPermissions' => ["ListPurchasings"],
        ];

        $data = array_merge($data, (new PageLayoutService())->configurePageElements($pageElements));

        $loadView = new LoadViewService("admsDaman/Views/purchasing/generate", $data);
        $loadView->loadView();
    }
}
