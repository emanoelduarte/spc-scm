<?php

use App\admsDaman\Helpers\CSRFHelper;


$purchaseDocument =
    $this->data['purchaseDocument']
    ?? [];

$installments =
    $this->data['installments']
    ?? [];

$allocations =
    $this->data['allocations']
    ?? [];

$buyers =
    $this->data['getPurchaseUsersSelect']
    ?? [];

$form =
    $this->data['form']
    ?? [];

$hasPost =
    !empty($form);

$postedInstallments =
    is_array(
        $form['installments']
        ?? null
    )
        ? $form['installments']
        : [];

$isPaymentSchedulePending =
    (
        $purchaseDocument['payment_schedule_status']
        ?? 'confirmed'
    ) === 'pending';

$hasFinancialMovement =
    !empty(
        $this->data['hasFinancialMovement']
    );

$documentOrigin =
    (string) (
        $purchaseDocument['document_origin']
        ?? ''
    );

/*
 * Lançamento manual (compra avulsa ou obrigação financeira):
 * os dados do documento podem ser editados.
 * NF-e e renegociação: só o rateio.
 */
$canEditDocumentData =
    !empty($this->data['canEditDocumentData']);

$originLabels = [
    'MANUAL' => 'Compra avulsa',
    'FINANCIAL_OBLIGATION' => 'Obrigação financeira',
    'RENEGOTIATION' => 'Renegociação',
    'NFE' => 'NF-e',
];

$projects =
    $this->data['getAllProjectsSelectActive']
    ?? [];

$suppliers =
    $this->data['getAllSuppliersSelect']
    ?? [];

$obligationSupplierIds =
    $this->data['obligationSupplierIds']
    ?? [];

$paymentMethods =
    $this->data['getAllPaymentSelect']
    ?? [];

$documentTypes = [
    'CUPOM' => 'Cupom Fiscal',
    'RECIBO' => 'Recibo',
    'NOTA' => 'Nota Fiscal',
    'OUTRO' => 'Outro',
    'SEM_DOCUMENTO' => 'Sem Documento',
];

/*
 * Valores atuais dos campos do documento
 * (após erro de validação, mantém o que foi digitado).
 */
$currentEntryType =
    (string) (
        $form['financial_entry_type']
        ?? $purchaseDocument['financial_entry_type']
        ?? 'purchase'
    );

$currentSupplierId =
    (int) (
        $form['adms_daman_supplier_id']
        ?? $purchaseDocument['adms_daman_supplier_id']
        ?? 0
    );

$currentDocumentType =
    (string) (
        $form['document_type']
        ?? $purchaseDocument['document_type']
        ?? ''
    );

$currentDocumentNumber =
    (string) (
        $form['document_number']
        ?? $purchaseDocument['document_number']
        ?? ''
    );

$currentDocumentDate =
    (string) (
        $form['document_date']
        ?? $purchaseDocument['document_date']
        ?? ''
    );

$currentPaymentMethodId =
    (int) (
        $form['adms_daman_payment_method_id']
        ?? $purchaseDocument['adms_daman_payment_method_id']
        ?? 0
    );

$currentTotalValue =
    (string) (
        $form['total_value']
        ?? number_format(
            (float) ($purchaseDocument['total_value'] ?? 0),
            2,
            ',',
            '.'
        )
    );


/*
 * ============================================================
 * RATEIO
 * ============================================================
 *
 * A obra principal é sempre a primeira linha do rateio
 * (o JS de rateio usa o select "Obra" como primeira linha).
 */
$currentProjectId =
    (int) (
        $form['adms_daman_project_id']
        ?? $purchaseDocument['adms_daman_project_id']
        ?? 0
    );

if ($hasPost) {

    $hasProration =
        !empty($form['has_proration']);

    $allocationsForJs =
        is_array($form['allocations'] ?? null)
            ? array_values($form['allocations'])
            : [];

} else {

    $hasProration =
        count($allocations) > 1;

    // Obra principal primeiro, depois as demais na ordem gravada
    usort(
        $allocations,
        static fn (array $a, array $b): int =>
            ((int) $b['adms_daman_project_id'] === $currentProjectId)
            <=> ((int) $a['adms_daman_project_id'] === $currentProjectId)
    );

    $allocationsForJs =
        $hasProration
            ? array_map(
                static fn (array $allocation): array => [
                    'adms_daman_project_id' => (int) $allocation['adms_daman_project_id'],
                    'allocated_amount' => number_format((float) $allocation['allocated_amount'], 2, ',', '.'),
                    'observation' => (string) ($allocation['observation'] ?? ''),
                ],
                $allocations
            )
            : [];
}

/*
 * Obras do rateio atual que foram desativadas continuam na lista,
 * para não sumirem da tela.
 */
$activeProjectIds =
    array_map(
        'intval',
        array_column($projects, 'id')
    );

foreach ($allocations as $allocation) {

    $allocationProjectId =
        (int) ($allocation['adms_daman_project_id'] ?? 0);

    if (
        $allocationProjectId > 0
        &&
        !in_array($allocationProjectId, $activeProjectIds, true)
    ) {
        $projects[] = [
            'id' => $allocationProjectId,
            'name' => ($allocation['project_name'] ?? 'Obra') . ' (inativa)',
        ];

        $activeProjectIds[] = $allocationProjectId;
    }
}

$jsonFlags =
    JSON_UNESCAPED_UNICODE
    | JSON_UNESCAPED_SLASHES
    | JSON_HEX_TAG
    | JSON_HEX_AMP
    | JSON_HEX_APOS
    | JSON_HEX_QUOT;


$currentBuyerId =
    (int) (
        $form['adms_daman_user_id']
        ?? $purchaseDocument['adms_daman_user_id']
        ?? 0
    );

$currentPurchaseDate =
    (string) (
        $form['purchase_date']
        ?? $purchaseDocument['purchase_date']
        ?? ''
    );

$currentObservation =
    (string) (
        $form['observation']
        ?? $purchaseDocument['observation']
        ?? ''
    );


/*
 * ============================================================
 * STATUS DINÂMICO
 * ============================================================
 */
$getInstallmentStatus =
    function (
        string $nature,
        ?string $dueDate,
        string $storedStatus = 'AV'
    ): string {

        $storedStatus =
            strtoupper(
                trim(
                    $storedStatus
                )
            );


        if ($storedStatus === 'OK') {
            return 'OK';
        }


        if ($storedStatus === 'RN') {
            return 'RN';
        }


        if ($nature === 'AP') {
            return 'AP';
        }


        if (empty($dueDate)) {
            return 'AV';
        }


        $today =
            new DateTimeImmutable(
                'today'
            );


        $date =
            new DateTimeImmutable(
                $dueDate
            );


        if ($date < $today) {
            return 'ON';
        }


        $days =
            (int) $today
                ->diff($date)
                ->days;


        if ($days <= 7) {
            return 'AT';
        }


        return 'AV';
    };


$statusMeta = [

    'AV' => [
        'label' => 'A Vencer',
        'class' => 'bg-primary',
    ],

    'AT' => [
        'label' => 'Atenção',
        'class' => 'bg-warning text-dark',
    ],

    'ON' => [
        'label' => 'Vencida',
        'class' => 'bg-danger',
    ],

    'OK' => [
        'label' => 'Pago',
        'class' => 'bg-success',
    ],

    'AP' => [
        'label' => 'Permuta',
        'class' => 'bg-info text-dark',
    ],

    'RN' => [
        'label' => 'Renegociada',
        'class' => 'bg-secondary',
    ],
];


$totalValue =
    (float) (
        $purchaseDocument['total_value']
        ?? 0
    );

$totalValueCents =
    (int) round(
        $totalValue * 100
    );


/*
 * ============================================================
 * INDEXAR POST POR ID EXISTENTE
 * ============================================================
 */
$postedExistingById = [];

$postedNewItems = [];


foreach (
    $postedInstallments
    as $formKey => $postedInstallment
) {

    if (!is_array($postedInstallment)) {
        continue;
    }


    $postedId =
        (int) (
            $postedInstallment['id']
            ?? 0
        );


    if ($postedId > 0) {

        $postedExistingById[$postedId] = [
            'form_key' =>
                (string) $formKey,

            'data' =>
                $postedInstallment,
        ];

    } else {

        $postedNewItems[] = [
            'form_key' =>
                (string) $formKey,

            'data' =>
                $postedInstallment,
        ];
    }
}


/*
 * ============================================================
 * MONTAR ITENS DA TELA
 * ============================================================
 *
 * Em erro de validação:
 *
 * - parcela editável removida do POST permanece visualmente
 *   excluída;
 * - parcela bloqueada sempre reaparece;
 * - novas parcelas informadas são restauradas.
 */
$displayInstallments = [];


foreach ($installments as $installment) {

    $installmentId =
        (int) (
            $installment['id']
            ?? 0
        );


    $isLocked =
        !empty(
            $installment['edit_locked']
        );


    if (
        $hasPost
        &&
        !$isLocked
        &&
        !isset(
            $postedExistingById[$installmentId]
        )
    ) {

        /*
         * Parcela livre removida antes de uma validação falhar.
         */
        continue;
    }


    $postedData =
        $postedExistingById[$installmentId]['data']
        ?? [];


    $formKey =
        $postedExistingById[$installmentId]['form_key']
        ?? (string) $installmentId;


    $storedStatus =
        strtoupper(
            (string) (
                $installment['status']
                ?? 'AV'
            )
        );


    if ($isLocked) {

        $nature =
            $storedStatus === 'AP'
                ? 'AP'
                : 'NORMAL';

        $dueDate =
            (string) (
                $installment['due_date']
                ?? ''
            );

        $amount =
            number_format(
                (float) (
                    $installment['original_amount']
                    ?? 0
                ),
                2,
                ',',
                '.'
            );

    } else {

        $nature =
            strtoupper(
                (string) (
                    $postedData['nature']
                    ?? (
                        $storedStatus === 'AP'
                            ? 'AP'
                            : 'NORMAL'
                    )
                )
            );

        $dueDate =
            (string) (
                $postedData['due_date']
                ?? $installment['due_date']
                ?? ''
            );

        $amount =
            (string) (
                $postedData['original_amount']
                ?? number_format(
                    (float) (
                        $installment['original_amount']
                        ?? 0
                    ),
                    2,
                    ',',
                    '.'
                )
            );
    }


    $displayStatus =
        $getInstallmentStatus(
            $nature,
            $dueDate !== ''
                ? $dueDate
                : null,
            $storedStatus
        );


    $displayInstallments[] = [
        'form_key' =>
            $formKey,

        'id' =>
            $installmentId,

        'is_new' =>
            false,

        'is_locked' =>
            $isLocked,

        'installment_number' =>
            (int) (
                $installment['installment_number']
                ?? 0
            ),

        'nature' =>
            $nature,

        'due_date' =>
            $dueDate,

        'original_amount' =>
            $amount,

        'display_status' =>
            $displayStatus,

        'payment_history_count' =>
            (int) (
                $installment['payment_history_count']
                ?? 0
            ),
    ];
}


/*
 * Restaurar novas parcelas após erro.
 */
foreach ($postedNewItems as $postedNewItem) {

    $postedData =
        $postedNewItem['data'];


    $nature =
        strtoupper(
            (string) (
                $postedData['nature']
                ?? 'NORMAL'
            )
        );


    $dueDate =
        (string) (
            $postedData['due_date']
            ?? ''
        );


    $amount =
        (string) (
            $postedData['original_amount']
            ?? '0,00'
        );


    $displayInstallments[] = [
        'form_key' =>
            $postedNewItem['form_key'],

        'id' =>
            0,

        'is_new' =>
            true,

        'is_locked' =>
            false,

        'installment_number' =>
            null,

        'nature' =>
            $nature,

        'due_date' =>
            $dueDate,

        'original_amount' =>
            $amount,

        'display_status' =>
            $getInstallmentStatus(
                $nature,
                $dueDate !== ''
                    ? $dueDate
                    : null
            ),

        'payment_history_count' =>
            0,
    ];
}


/*
 * ============================================================
 * COMPRADOR ATUAL
 * ============================================================
 */
$currentBuyerExists =
    false;


foreach ($buyers as $buyer) {

    if (
        (int) (
            $buyer['id']
            ?? 0
        )
        === $currentBuyerId
    ) {

        $currentBuyerExists =
            true;

        break;
    }
}


/*
 * Próximo índice para novas parcelas criadas via JS.
 */
$nextNewIndex =
    1;


foreach ($postedNewItems as $postedNewItem) {

    if (
        preg_match(
            '/new_(\d+)/',
            $postedNewItem['form_key'],
            $matches
        )
    ) {

        $nextNewIndex =
            max(
                $nextNewIndex,
                ((int) $matches[1]) + 1
            );
    }
}

?>


<div class="container-fluid px-4">


    <div
        class="mb-1 d-flex flex-column flex-sm-row gap-2">

        <div>

            <h2 class="mt-3 mb-1">
                Editar Lançamento
            </h2>

            <p class="text-muted mb-3">
                Alterar dados administrativos e organizar parcelas ainda não movimentadas
            </p>

        </div>


        <ol
            class="breadcrumb mb-3 mt-0 mt-sm-3 ms-auto">

            <li class="breadcrumb-item">

                <a
                    class="text-decoration-none"
                    href="<?= $_ENV['URL_ADM']; ?>dashboard">

                    Dashboard

                </a>

            </li>


            <li class="breadcrumb-item">

                <a
                    class="text-decoration-none"
                    href="<?= $_ENV['URL_ADM']; ?>list-purchase-documents">

                    Compras

                </a>

            </li>


            <li
                class="breadcrumb-item active"
                aria-current="page">

                Editar

            </li>

        </ol>

    </div>


    <?php

    include './app/admsDaman/Views/partials/alerts.php';

    ?>


    <form
        method="POST"
        action=""
        id="editPurchaseDocumentForm"
        data-total-cents="<?= $totalValueCents; ?>"
        data-payment-schedule-status="<?= htmlspecialchars(
            $purchaseDocument['payment_schedule_status']
            ?? 'confirmed'
        ); ?>">

        <input
            type="hidden"
            name="csrf_token"
            value="<?= htmlspecialchars(
                        CSRFHelper::generateCSRFToken(
                            'form_edit_purchase_document'
                        )
                    ); ?>">


        <!-- ================================================== -->
        <!-- LANÇAMENTO                                         -->
        <!-- ================================================== -->

        <div class="card mb-4 border-light shadow">

            <div class="card-header hstack gap-2">

                <span>

                    <i class="fa-solid fa-file-pen me-2"></i>

                    <strong>
                        Lançamento
                    </strong>

                </span>


                <span class="ms-auto">

                    <?php if ($hasFinancialMovement): ?>

                        <span class="badge bg-warning text-dark">

                            <i class="fa-solid fa-lock me-1"></i>

                            Possui movimentação financeira

                        </span>

                    <?php else: ?>

                        <span class="badge bg-success">

                            <i class="fa-solid fa-unlock me-1"></i>

                            Sem movimentação financeira

                        </span>

                    <?php endif; ?>

                </span>

            </div>


            <div class="card-body">

                <div class="row g-3">


                    <?php if ($canEditDocumentData): ?>

                        <!-- Lançamento manual: dados do documento editáveis -->
                        <div class="col-xl-3 col-md-6">
                            <label for="financial_entry_type" class="form-label">
                                Origem <span class="text-danger">*</span>
                            </label>
                            <select name="financial_entry_type" id="financial_entry_type" class="form-select">
                                <option value="purchase" <?= $currentEntryType === 'purchase' ? 'selected' : ''; ?>>
                                    Compra avulsa
                                </option>
                                <option value="financial_obligation" <?= $currentEntryType === 'financial_obligation' ? 'selected' : ''; ?>>
                                    Obrigação financeira
                                </option>
                            </select>
                        </div>

                        <div class="col-xl-3 col-md-6 js-purchase-only">
                            <label for="document_type" class="form-label">
                                Tipo do Documento
                            </label>
                            <select name="document_type" id="document_type" class="form-select">
                                <option value="">Selecione</option>
                                <?php foreach ($documentTypes as $value => $label): ?>
                                    <option value="<?= $value; ?>" <?= $currentDocumentType === $value ? 'selected' : ''; ?>>
                                        <?= $label; ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>

                        <div class="col-xl-3 col-md-6">
                            <label for="document_number" class="form-label">
                                <span class="js-purchase-only">Número do Documento</span>
                                <span class="js-obligation-only">Número / Referência <span class="text-danger">*</span></span>
                            </label>
                            <input type="text" name="document_number" id="document_number" class="form-control"
                                maxlength="60" placeholder="Ex: 001234"
                                value="<?= htmlspecialchars($currentDocumentNumber); ?>">
                        </div>

                        <div class="col-xl-3 col-md-6 js-purchase-only">
                            <label for="document_date" class="form-label">
                                Data do Documento
                            </label>
                            <input type="date" name="document_date" id="document_date" class="form-control"
                                value="<?= htmlspecialchars($currentDocumentDate); ?>">
                        </div>

                        <div class="col-xl-6 col-md-6">
                            <label for="adms_daman_supplier_id" class="form-label">
                                Fornecedor <span class="text-danger">*</span>
                            </label>
                            <select name="adms_daman_supplier_id" id="adms_daman_supplier_id" class="form-select">
                                <option value="">Selecione</option>
                                <?php foreach ($suppliers as $supplier): ?>
                                    <?php $supplierOptionId = (int) ($supplier['id'] ?? 0); ?>
                                    <option value="<?= $supplierOptionId; ?>"
                                        data-obligation="<?= in_array($supplierOptionId, $obligationSupplierIds, true) ? '1' : '0'; ?>"
                                        <?= $supplierOptionId === $currentSupplierId ? 'selected' : ''; ?>>
                                        <?= htmlspecialchars($supplier['legal_name'] ?? ''); ?>
                                        <?php if (!empty($supplier['cnpj'])): ?>
                                            - <?= htmlspecialchars($supplier['cnpj']); ?>
                                        <?php endif; ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                            <div class="form-text js-obligation-only">
                                Na obrigação financeira aparecem só fornecedores do tipo Obrigação Financeira.
                            </div>
                        </div>

                        <div class="col-xl-3 col-md-6">
                            <label for="total_value" class="form-label">
                                Valor Total <span class="text-danger">*</span>
                            </label>
                            <div class="input-group">
                                <span class="input-group-text">R$</span>
                                <input type="text" name="total_value" id="total_value" class="form-control fw-bold"
                                    inputmode="decimal" placeholder="0,00"
                                    value="<?= htmlspecialchars($currentTotalValue); ?>">
                            </div>
                            <?php if ($hasFinancialMovement): ?>
                                <div class="form-text">
                                    Parcelas pagas não mudam: a diferença vai para as parcelas em aberto.
                                </div>
                            <?php endif; ?>
                        </div>

                        <div class="col-xl-3 col-md-6">
                            <label for="adms_daman_payment_method_id" class="form-label">
                                Condição de Pagamento
                                <?php if (!$isPaymentSchedulePending): ?>
                                    <span class="text-danger">*</span>
                                <?php endif; ?>
                            </label>
                            <select name="adms_daman_payment_method_id" id="adms_daman_payment_method_id" class="form-select">
                                <option value=""><?= $isPaymentSchedulePending ? 'FB - Falta boleto' : 'Selecione'; ?></option>
                                <?php foreach ($paymentMethods as $paymentMethod): ?>
                                    <option value="<?= (int) $paymentMethod['id']; ?>"
                                        <?= (int) $paymentMethod['id'] === $currentPaymentMethodId ? 'selected' : ''; ?>>
                                        <?= htmlspecialchars($paymentMethod['name'] ?? ''); ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>

                    <?php else: ?>

                        <!-- NF-e / renegociação: dados do documento vêm da nota e não mudam -->
                        <div class="col-md-2">
                            <label class="form-label text-muted">
                                Origem
                            </label>
                            <input type="text" class="form-control" readonly
                                value="<?= htmlspecialchars($originLabels[$documentOrigin] ?? $documentOrigin); ?>">
                        </div>

                        <div class="col-md-3">
                            <label class="form-label text-muted">
                                Documento
                            </label>
                            <input type="text" class="form-control" readonly
                                value="<?= htmlspecialchars(trim(
                                    (string) ($purchaseDocument['document_type'] ?? '')
                                    . ' '
                                    . ($purchaseDocument['document_number'] ?? '')
                                )); ?>">
                        </div>

                        <div class="col-md-4">
                            <label class="form-label text-muted">
                                Fornecedor
                            </label>
                            <input type="text" class="form-control" readonly
                                value="<?= htmlspecialchars(
                                    $purchaseDocument['supplier_name']
                                    ?? $purchaseDocument['issuer_name']
                                    ?? '-'
                                ); ?>">
                        </div>

                        <div class="col-md-3">
                            <label class="form-label text-muted">
                                Valor Total
                            </label>
                            <!-- id="total_value" sem name: o rateio lê o valor daqui; o servidor não usa -->
                            <div class="input-group">
                                <span class="input-group-text">R$</span>
                                <input type="text" class="form-control fw-bold" readonly
                                    id="total_value"
                                    value="<?= number_format($totalValue, 2, ',', '.'); ?>">
                            </div>
                        </div>

                        <div class="col-md-5">
                            <label class="form-label text-muted">
                                Condição de Pagamento
                            </label>
                            <input type="text" class="form-control" readonly
                                value="<?= htmlspecialchars(
                                    $purchaseDocument['payment_method_name']
                                    ?? ($isPaymentSchedulePending ? 'FB - Falta boleto' : '-')
                                ); ?>">
                        </div>

                    <?php endif; ?>
                    <div class="col-md-4">

                        <label
                            for="adms_daman_user_id"
                            class="form-label">

                            Comprador

                        </label>


                        <select
                            name="adms_daman_user_id"
                            id="adms_daman_user_id"
                            class="form-select">

                            <option value="">
                                Selecione
                            </option>


                            <?php if (
                                $currentBuyerId > 0
                                &&
                                !$currentBuyerExists
                            ): ?>

                                <option
                                    value="<?= $currentBuyerId; ?>"
                                    selected>

                                    <?= htmlspecialchars(
                                        $purchaseDocument['buyer_name']
                                        ?? 'Comprador atual'
                                    ); ?>

                                </option>

                            <?php endif; ?>


                            <?php foreach ($buyers as $buyer): ?>

                                <option
                                    value="<?= (int) (
                                                $buyer['id']
                                                ?? 0
                                            ); ?>"
                                    <?= (
                                        (int) (
                                            $buyer['id']
                                            ?? 0
                                        )
                                        === $currentBuyerId
                                    )
                                        ? 'selected'
                                        : ''; ?>>

                                    <?= htmlspecialchars(
                                        $buyer['name']
                                        ?? ''
                                    ); ?>

                                </option>

                            <?php endforeach; ?>

                        </select>

                    </div>


                    <div class="col-md-3">

                        <label
                            for="purchase_date"
                            class="form-label">

                            Data da Compra

                        </label>

                        <input
                            type="date"
                            name="purchase_date"
                            id="purchase_date"
                            class="form-control"
                            value="<?= htmlspecialchars(
                                        $currentPurchaseDate
                                    ); ?>">

                    </div>


                    <div class="col-12">

                        <label
                            for="observation"
                            class="form-label">

                            Observação

                        </label>

                        <textarea
                            name="observation"
                            id="observation"
                            class="form-control"
                            rows="3"><?= htmlspecialchars(
                                        $currentObservation
                                    ); ?></textarea>

                    </div>

                </div>

            </div>

        </div>


        <!-- ================================================== -->
        <!-- OBRA E RATEIO                                      -->
        <!-- ================================================== -->
        <!--
            Mesmos IDs da tela de lançamento manual: o mesmo JS
            (purchase_document_allocations.js) monta as linhas do rateio.
        -->
        <input type="hidden" name="allocations_editor" value="1">

        <div class="card mb-4 border-light shadow">

            <div class="card-header hstack gap-2">
                <span>
                    <i class="fa-solid fa-code-branch me-2"></i>
                    <strong>
                        Obra e Rateio
                    </strong>
                </span>
            </div>

            <div class="card-body">

                <div class="row g-3">

                    <div class="col-xl-4 col-md-6">
                        <label for="adms_daman_project_id" class="form-label">
                            Obra <span class="text-danger">*</span>
                        </label>
                        <select name="adms_daman_project_id" id="adms_daman_project_id" class="form-select">
                            <option value="">Selecione</option>
                            <?php foreach ($projects as $project): ?>
                                <option value="<?= (int) $project['id']; ?>"
                                    <?= (int) $project['id'] === $currentProjectId ? 'selected' : ''; ?>>
                                    <?= htmlspecialchars($project['name'] ?? ''); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>

                        <div class="form-check mt-2">
                            <input type="checkbox" class="form-check-input"
                                name="has_proration" id="has_proration" value="1"
                                <?= $hasProration ? 'checked' : ''; ?>>
                            <label class="form-check-label" for="has_proration">
                                Existe rateio entre obras
                            </label>
                        </div>
                    </div>

                    <div id="purchaseAllocationSection" class="col-12 <?= $hasProration ? '' : 'd-none'; ?>">
                        <div class="border rounded p-3">

                            <div class="d-flex flex-column flex-md-row align-items-md-center gap-2 mb-3">
                                <div>
                                    <div class="fw-semibold">
                                        <i class="fa-solid fa-code-branch me-1"></i>
                                        Rateio entre obras
                                    </div>
                                    <div class="small text-muted">
                                        A primeira linha é a obra selecionada acima.
                                        A soma precisa fechar com o valor total.
                                    </div>
                                </div>

                                <button type="button" id="btnAddPurchaseAllocation"
                                    class="btn btn-outline-primary btn-sm ms-md-auto">
                                    <i class="fa-solid fa-plus me-1"></i>
                                    Adicionar obra
                                </button>
                            </div>

                            <!-- Linhas montadas pelo JavaScript -->
                            <div id="purchaseAllocationRows" class="d-flex flex-column gap-2"></div>

                            <hr class="my-3">

                            <div class="row">
                                <div class="col-md-6 col-lg-5 ms-auto">
                                    <div class="d-flex justify-content-between align-items-center mb-2">
                                        <span class="text-muted">Valor do Documento:</span>
                                        <strong id="purchaseAllocationDocumentTotal">R$ 0,00</strong>
                                    </div>
                                    <div class="d-flex justify-content-between align-items-center mb-2">
                                        <span class="text-muted">Total Rateado:</span>
                                        <strong id="purchaseAllocationTotal" class="text-success">R$ 0,00</strong>
                                    </div>
                                    <div class="d-flex justify-content-between align-items-center">
                                        <span class="text-muted">Diferença:</span>
                                        <strong id="purchaseAllocationDifference" class="text-danger">R$ 0,00</strong>
                                    </div>
                                </div>
                            </div>

                        </div>
                    </div>

                </div>

            </div>
        </div>

        <script type="application/json" id="purchaseAllocationsOldData"><?= json_encode($allocationsForJs, $jsonFlags); ?></script>
        <!-- ================================================== -->
        <!-- PARCELAS                                           -->
        <!-- ================================================== -->

        <div class="card mb-4 border-light shadow">

            <div class="card-header hstack gap-2">

                <span>

                    <i class="fa-solid fa-calendar-days me-2"></i>

                    <strong>
                        Parcelas
                    </strong>

                </span>


                <span
                    class="badge bg-secondary ms-auto"
                    id="editInstallmentCount">

                    <?= count($displayInstallments); ?>

                    parcela<?= count($displayInstallments) !== 1
                                ? 's'
                                : ''; ?>

                </span>


                <?php if (!$isPaymentSchedulePending): ?>

                    <button
                        type="button"
                        id="btnAddEditInstallment"
                        class="btn btn-success btn-sm">

                        <i class="fa-solid fa-plus me-1"></i>

                        Adicionar Parcela

                    </button>

                <?php endif; ?>

            </div>


            <div class="card-body">


                <?php if ($isPaymentSchedulePending): ?>

                    <div class="alert alert-warning mb-0">

                        <i class="fa-solid fa-clock me-1"></i>

                        Este lançamento ainda está como FB.
                        As parcelas devem ser definidas pelo fluxo
                        <strong>Confirmar Parcelas</strong>.

                    </div>


                <?php else: ?>

                    <div
                        class="row g-3"
                        id="editInstallmentsContainer"
                        data-next-new-index="<?= $nextNewIndex; ?>">

                        <?php foreach (
                            $displayInstallments
                            as $item
                        ): ?>

                            <?php
                            include './app/admsDaman/Views/accountsPayable/partials/edit_installment_card.php';
                            ?>

                        <?php endforeach; ?>

                    </div>


                    <div
                        class="alert alert-warning mt-3 d-none"
                        id="editNoInstallmentsWarning">

                        O lançamento precisa permanecer
                        com ao menos uma parcela.

                    </div>


                    <hr class="my-4">


                    <div class="row">

                        <div class="col-lg-5 col-xl-4 ms-auto">


                            <div
                                class="d-flex justify-content-between mb-2">

                                <span class="text-muted">
                                    Valor do Documento:
                                </span>

                                <strong id="editInstallmentsDocumentTotal">

                                    R$
                                    <?= number_format(
                                        $totalValue,
                                        2,
                                        ',',
                                        '.'
                                    ); ?>

                                </strong>

                            </div>


                            <div
                                class="d-flex justify-content-between mb-2">

                                <span class="text-muted">
                                    Soma das Parcelas:
                                </span>

                                <strong
                                    id="editInstallmentsTotal">

                                    R$ 0,00

                                </strong>

                            </div>


                            <div
                                class="d-flex justify-content-between">

                                <span class="text-muted">
                                    Diferença:
                                </span>

                                <strong
                                    id="editInstallmentsDifference">

                                    R$ 0,00

                                </strong>

                            </div>


                            <div class="form-text mt-2">

                                Parcelas movimentadas ficam congeladas.
                                As demais podem ser redistribuídas, excluídas
                                ou substituídas por novas parcelas.

                            </div>

                        </div>

                    </div>

                <?php endif; ?>

            </div>

        </div>


        <div
            class="d-flex flex-wrap justify-content-end gap-2 mb-4">

            <a
                href="<?= $_ENV['URL_ADM']; ?>view-purchase-document/<?= (int) (
                            $purchaseDocument['id']
                            ?? 0
                        ); ?>"
                class="btn btn-outline-secondary">

                <i class="fa-solid fa-arrow-left me-1"></i>

                Cancelar

            </a>


            <button
                type="submit"
                class="btn btn-success"
                id="btnSaveEditPurchaseDocument">

                <i class="fa-solid fa-floppy-disk me-1"></i>

                Salvar Alterações

            </button>

        </div>

    </form>

</div>
