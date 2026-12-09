<?php

/*
 * ============================================================
 * AVISO: NF-e CANCELADA COM LANÇAMENTO NO FINANCEIRO
 * ============================================================
 *
 * A SEFAZ informou o cancelamento de uma NF-e que já está no
 * contas a pagar. Sem este aviso, as parcelas continuariam na
 * provisão e prontas para pagamento.
 *
 * Uso:
 *   - Lista geral (NF-e, contas a pagar, provisão):
 *       include '.../cancelledNfeAlert.php';
 *   - Um lançamento só (tela do lançamento):
 *       $cancelledNfeDocumentId = 123;
 *       include '.../cancelledNfeAlert.php';
 *
 * A baixa dessas parcelas é bloqueada no
 * PurchaseInstallmentPaymentService.
 */

use App\admsDaman\Models\Repository\NfeRepository;

$cancelledNfeRows = [];

try {
    $cancelledNfeRows =
        (new NfeRepository())->getCancelledWithPurchaseDocument(
            isset($cancelledNfeDocumentId) && (int) $cancelledNfeDocumentId > 0
                ? (int) $cancelledNfeDocumentId
                : null
        );
} catch (Throwable) {
    // Não deixa um erro no aviso derrubar a tela.
    $cancelledNfeRows = [];
}

$cancelledNfeSingle = isset($cancelledNfeDocumentId) && (int) $cancelledNfeDocumentId > 0;

unset($cancelledNfeDocumentId);

if (!empty($cancelledNfeRows)):

    $cancelledNfeMoney =
        static fn(float $value): string =>
            'R$ ' . number_format($value, 2, ',', '.');
?>

    <div class="alert alert-danger mb-4" role="alert">

        <div class="d-flex align-items-start gap-2">

            <i class="fa-solid fa-ban mt-1"></i>

            <div class="flex-grow-1">

                <strong>
                    <?php if ($cancelledNfeSingle): ?>
                        A NF-e deste lançamento foi cancelada pelo emissor na SEFAZ.
                    <?php else: ?>
                        <?= count($cancelledNfeRows); ?>
                        NF-e cancelada(s) pelo emissor ainda está(ão) no contas a pagar.
                    <?php endif; ?>
                </strong>

                <div class="small mb-2">
                    As parcelas em aberto estão bloqueadas para baixa.
                    Exclua o lançamento ou, se o fornecedor emitiu uma nota substituta,
                    lance a nota nova. Valores já pagos precisam ser tratados com o fornecedor.
                </div>

                <ul class="mb-0 small">

                    <?php foreach ($cancelledNfeRows as $cancelledNfe): ?>

                        <li class="mb-1">

                            NF-e <strong><?= htmlspecialchars((string) $cancelledNfe['nfe_number']); ?></strong>
                            · <?= htmlspecialchars((string) $cancelledNfe['issuer_name']); ?>
                            · <?= $cancelledNfeMoney((float) $cancelledNfe['total_value']); ?>

                            <?php if (!empty($cancelledNfe['cancelled_at'])): ?>
                                · cancelada em <?= date('d/m/Y', strtotime($cancelledNfe['cancelled_at'])); ?>
                            <?php endif; ?>

                            <?php if ((float) $cancelledNfe['paid_amount'] > 0): ?>
                                · <span class="fw-bold">
                                    <?= $cancelledNfeMoney((float) $cancelledNfe['paid_amount']); ?> já pago
                                </span>
                            <?php endif; ?>

                            <?php if (!$cancelledNfeSingle): ?>
                                · <a
                                    class="alert-link"
                                    href="<?= $_ENV['URL_ADM']; ?>view-purchase-document/<?= (int) $cancelledNfe['purchase_document_id']; ?>">
                                    Ver lançamento
                                </a>
                            <?php endif; ?>

                        </li>

                    <?php endforeach; ?>

                </ul>

            </div>

        </div>

    </div>

<?php
endif;
