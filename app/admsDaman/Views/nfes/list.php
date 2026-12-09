<?php

use App\admsDaman\Helpers\CSRFHelper;
use App\admsDaman\Models\Services\NfeDistributionService;

/*
 * ================================================================
 * DADOS
 * ================================================================
 */
$nfes = $this->data['nfes'] ?? [];
$section = $this->data['section'] ?? 'pending';
$filters = $this->data['filters'] ?? [];
$situations = $this->data['situations'] ?? [];
$counters = $this->data['counters'] ?? [];
$totals = $this->data['totals'] ?? ['pending' => 0, 'checked' => 0];
$pagination = $this->data['pagination'] ?? ['current_page' => 1, 'total_pages' => 1, 'total_records' => 0];
$nfeSync = $this->data['nfe_sync'] ?? null;

$currentPage = (int) ($pagination['current_page'] ?? 1);
$totalPages = (int) ($pagination['total_pages'] ?? 1);

$hasFilters =
    ($filters['q'] ?? '') !== ''
    || !empty($filters['date_from'])
    || !empty($filters['date_to'])
    || ($filters['situation'] ?? '') !== '';


/*
 * Tokens (uma vez por página; cada um vale para um envio).
 */
$csrfManifestNfe = CSRFHelper::generateCSRFToken('form_manifest_nfe_awareness');
$csrfCheckNfe = CSRFHelper::generateCSRFToken('form_check_nfe');
$csrfUncheckNfe = CSRFHelper::generateCSRFToken('form_uncheck_nfe');


/*
 * ================================================================
 * AUXILIARES
 * ================================================================
 */

/**
 * URL da listagem mantendo os filtros atuais.
 */
$listUrl = static function (array $changes = []) use ($filters, $section): string {

    $params = array_merge(
        [
            'section' => $section,
            'q' => $filters['q'] ?? '',
            'date_from' => $filters['date_from'] ?? '',
            'date_to' => $filters['date_to'] ?? '',
            'situation' => $filters['situation'] ?? '',
        ],
        $changes
    );

    $params = array_filter(
        $params,
        static fn(mixed $value): bool => $value !== null && $value !== '' && $value !== 1
    );

    return $_ENV['URL_ADM'] . 'list-nfes' . (!empty($params) ? '?' . http_build_query($params) : '');
};

$formatMoney = static fn(float $value): string => 'R$ ' . number_format($value, 2, ',', '.');

$formatCnpj = static function (?string $cnpj): string {
    $digits = preg_replace('/\D/', '', (string) $cnpj) ?? '';

    return strlen($digits) === 14
        ? substr($digits, 0, 2) . '.' . substr($digits, 2, 3) . '.' . substr($digits, 5, 3)
            . '/' . substr($digits, 8, 4) . '-' . substr($digits, 12, 2)
        : (string) $cnpj;
};

$formatKey = static fn(?string $key): string => trim(chunk_split((string) $key, 4, ' '));

/**
 * Atributos data-confirm-* lidos pelo script_admin.js
 * (confirmação padrão com SweetAlert2).
 */
$confirmAttributes = static function (?array $confirm): string {

    if (empty($confirm)) {
        return '';
    }

    $attributes = [
        'data-confirm-title' => $confirm['title'] ?? 'Confirmar?',
        'data-confirm-text' => $confirm['text'] ?? '',
        'data-confirm-button' => $confirm['button'] ?? 'Confirmar',
        'data-confirm-icon' => $confirm['icon'] ?? 'warning',
        'data-confirm-color' => $confirm['color'] ?? '',
        'data-confirm-loading' => !empty($confirm['loading']) ? '1' : '',
    ];

    $html = [];

    foreach ($attributes as $name => $value) {
        if ($value !== '') {
            $html[] = $name . '="' . htmlspecialchars((string) $value, ENT_QUOTES) . '"';
        }
    }

    return implode(' ', $html);
};

/**
 * Etapa da NF-e: o que já aconteceu e o que falta.
 *
 * @return array{label: string, class: string, detail: ?string, detail_class: string}
 */
$getStage = static function (array $nfe): array {

    $status = $nfe['status'] ?? '';
    $hasXml = (int) ($nfe['has_xml'] ?? 0) === 1;
    $hasAwareness = (int) ($nfe['has_awareness'] ?? 0) === 1;
    $launched = !empty($nfe['purchase_document_id']);
    $checked = (int) ($nfe['is_checked'] ?? 0) === 1;

    if ($status === 'cancelled') {
        return [
            'label' => 'Cancelada',
            'class' => 'bg-danger',
            'detail' => $launched
                ? 'Já lançada no financeiro: resolver o lançamento'
                : (!empty($nfe['cancelled_at']) ? 'em ' . date('d/m/Y', strtotime($nfe['cancelled_at'])) : null),
            'detail_class' => $launched ? 'text-danger fw-semibold' : 'text-muted',
        ];
    }

    if ($launched) {
        return ['label' => 'Lançada', 'class' => 'bg-success', 'detail' => null, 'detail_class' => 'text-muted'];
    }

    if ($hasXml) {
        return $checked
            ? ['label' => 'Aguardando lançamento', 'class' => 'bg-primary', 'detail' => null, 'detail_class' => 'text-muted']
            : ['label' => 'XML completo', 'class' => 'bg-info text-dark', 'detail' => 'Pronta para conferir', 'detail_class' => 'text-muted'];
    }

    if ($hasAwareness) {
        return [
            'label' => 'Aguardando XML',
            'class' => 'bg-info text-dark',
            'detail' => 'Ciência registrada: use Solicitar XML',
            'detail_class' => 'text-muted',
        ];
    }

    $deadline = NfeDistributionService::awarenessDeadline($nfe['issue_date'] ?? null);

    if (NfeDistributionService::isAwarenessExpired($nfe['issue_date'] ?? null)) {
        return [
            'label' => 'Prazo de ciência encerrado',
            'class' => 'bg-secondary',
            'detail' => 'Peça o XML ao fornecedor',
            'detail_class' => 'text-muted',
        ];
    }

    $daysLeft = $deadline !== null
        ? (int) (new DateTimeImmutable('today'))->diff($deadline->setTime(0, 0))->format('%r%a')
        : null;

    return [
        'label' => 'Sem XML',
        'class' => 'bg-warning text-dark',
        'detail' => $deadline !== null ? 'Ciência até ' . $deadline->format('d/m/Y') : null,
        'detail_class' => $daysLeft !== null && $daysLeft <= 3 ? 'text-danger fw-semibold' : 'text-muted',
    ];
};

/*
 * Situação financeira (notas lançadas).
 */
$financialStatusMeta = [
    'pending' => ['label' => 'FB', 'class' => 'bg-warning text-dark', 'title' => 'Parcelas a confirmar'],
    'open' => ['label' => 'Em aberto', 'class' => 'bg-primary', 'title' => 'Possui saldo a pagar'],
    'paid' => ['label' => 'Quitado', 'class' => 'bg-success', 'title' => 'Documento encerrado'],
    'renegotiated' => ['label' => 'Renegociado', 'class' => 'bg-secondary', 'title' => 'Saldo transferido para renegociação'],
];

/*
 * Contadores do topo: situação => [ícone, cor].
 */
$counterCards = [
    'ciencia_vencendo' => ['fa-hourglass-half', 'danger'],
    'sem_xml' => ['fa-file-circle-question', 'warning'],
    'aguardando_xml' => ['fa-file-arrow-down', 'info'],
    'nao_lancada' => ['fa-dollar-sign', 'primary'],
    'cancelada' => ['fa-ban', 'secondary'],
];

?>

<style>
    .nfe-key > summary {
        cursor: pointer;
        list-style: none;
    }

    .nfe-key > summary::-webkit-details-marker {
        display: none;
    }

    .nfe-key code {
        user-select: all;
        white-space: normal;
        word-spacing: 2px;
    }

    .nfe-table td {
        vertical-align: middle;
    }
</style>

<div class="container-fluid px-4">

    <!-- ====================================================== -->
    <!-- TÍTULO                                                 -->
    <!-- ====================================================== -->

    <div class="mb-1 d-flex flex-column flex-sm-row gap-2">

        <h2 class="mt-3">NF-e Recebidas</h2>

        <ol class="breadcrumb mb-3 mt-0 mt-sm-3 ms-auto">
            <li class="breadcrumb-item">
                <a class="text-decoration-none" href="<?= $_ENV['URL_ADM']; ?>dashboard">Dashboard</a>
            </li>
            <li class="breadcrumb-item active" aria-current="page">NF-e Recebidas</li>
        </ol>

    </div>

    <?php
    include './app/admsDaman/Views/partials/alerts.php';

    // NF-e canceladas na SEFAZ que já foram lançadas no financeiro
    include './app/admsDaman/Views/partials/cancelledNfeAlert.php';
    ?>


    <!-- ====================================================== -->
    <!-- SINCRONIZAÇÃO                                          -->
    <!-- ====================================================== -->

    <div class="card mb-3 border-light shadow">

        <div class="card-header hstack gap-2 flex-wrap">

            <span>
                <i class="fa-solid fa-file-invoice me-1"></i>
                Monitoramento de NF-e
            </span>

            <span class="ms-auto d-flex align-items-center gap-3">

                <small class="text-muted">
                    Última atualização:
                    <strong>
                        <?= !empty($nfeSync['last_sync_at'])
                            ? date('d/m/Y H:i', strtotime($nfeSync['last_sync_at']))
                            : 'Nunca'; ?>
                    </strong>
                </small>

                <a href="<?= $_ENV['URL_ADM']; ?>sync-nfes" class="btn btn-primary btn-sm">
                    <i class="fa-solid fa-rotate me-1"></i>
                    Atualizar NF-e
                </a>

            </span>

        </div>

    </div>


    <!-- ====================================================== -->
    <!-- CONTADORES (o que pede ação)                           -->
    <!-- ====================================================== -->

    <div class="d-flex flex-wrap gap-2 mb-3">

        <?php foreach ($counterCards as $situationKey => [$icon, $color]): ?>

            <?php
            $count = (int) ($counters[$situationKey] ?? 0);
            $isActive = ($filters['situation'] ?? '') === $situationKey;
            ?>

            <a
                href="<?= htmlspecialchars($listUrl([
                    'situation' => $isActive ? '' : $situationKey,
                    'section' => $situationKey === 'nao_lancada' ? 'checked' : $section,
                    'page' => 1,
                ])); ?>"
                class="btn btn-sm <?= $isActive ? "btn-{$color}" : "btn-outline-{$color}"; ?> <?= $count === 0 ? 'opacity-50' : ''; ?>"
                title="<?= $isActive ? 'Remover filtro' : 'Filtrar'; ?>">

                <i class="fa-solid <?= $icon; ?> me-1"></i>
                <?= htmlspecialchars($situations[$situationKey] ?? $situationKey); ?>
                <span class="badge bg-dark bg-opacity-50 ms-1"><?= $count; ?></span>

            </a>

        <?php endforeach; ?>

    </div>


    <!-- ====================================================== -->
    <!-- BUSCA E FILTROS                                        -->
    <!-- ====================================================== -->

    <form method="GET" action="<?= $_ENV['URL_ADM']; ?>list-nfes" class="card shadow-sm mb-3">

        <input type="hidden" name="section" value="<?= htmlspecialchars($section); ?>">

        <div class="card-body row g-2 align-items-end">

            <div class="col-lg-4 col-md-6">
                <label for="q" class="form-label small mb-1">Buscar</label>
                <input
                    type="search"
                    class="form-control form-control-sm"
                    id="q"
                    name="q"
                    value="<?= htmlspecialchars($filters['q'] ?? ''); ?>"
                    placeholder="Número, fornecedor, CNPJ ou chave">
            </div>

            <div class="col-lg-2 col-md-3 col-6">
                <label for="date_from" class="form-label small mb-1">Emissão de</label>
                <input type="date" class="form-control form-control-sm" id="date_from" name="date_from"
                    value="<?= htmlspecialchars($filters['date_from'] ?? ''); ?>">
            </div>

            <div class="col-lg-2 col-md-3 col-6">
                <label for="date_to" class="form-label small mb-1">até</label>
                <input type="date" class="form-control form-control-sm" id="date_to" name="date_to"
                    value="<?= htmlspecialchars($filters['date_to'] ?? ''); ?>">
            </div>

            <div class="col-lg-2 col-md-6">
                <label for="situation" class="form-label small mb-1">Situação</label>
                <select class="form-select form-select-sm" id="situation" name="situation">
                    <option value="">Todas</option>
                    <?php foreach ($situations as $key => $label): ?>
                        <option value="<?= $key; ?>" <?= ($filters['situation'] ?? '') === $key ? 'selected' : ''; ?>>
                            <?= htmlspecialchars($label); ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="col-lg-2 col-md-6 d-flex gap-2">
                <button type="submit" class="btn btn-primary btn-sm flex-grow-1">
                    <i class="fa-solid fa-magnifying-glass me-1"></i>
                    Filtrar
                </button>
                <?php if ($hasFilters): ?>
                    <a href="<?= $_ENV['URL_ADM']; ?>list-nfes?section=<?= $section; ?>" class="btn btn-outline-secondary btn-sm" title="Limpar filtros">
                        <i class="fa-solid fa-eraser"></i>
                    </a>
                <?php endif; ?>
            </div>

        </div>

    </form>


    <!-- ====================================================== -->
    <!-- ABAS                                                   -->
    <!-- ====================================================== -->

    <ul class="nav nav-tabs">

        <li class="nav-item">
            <a
                class="nav-link <?= $section === 'pending' ? 'active fw-semibold' : ''; ?>"
                href="<?= htmlspecialchars($listUrl(['section' => 'pending', 'page' => 1])); ?>">
                <i class="fa-solid fa-triangle-exclamation me-1"></i>
                Pendentes de conferência
                <span class="badge bg-warning text-dark ms-1"><?= (int) $totals['pending']; ?></span>
            </a>
        </li>

        <li class="nav-item">
            <a
                class="nav-link <?= $section === 'checked' ? 'active fw-semibold' : ''; ?>"
                href="<?= htmlspecialchars($listUrl(['section' => 'checked', 'page' => 1])); ?>">
                <i class="fa-solid fa-circle-check me-1"></i>
                Conferidas
                <span class="badge bg-success ms-1"><?= (int) $totals['checked']; ?></span>
            </a>
        </li>

    </ul>


    <!-- ====================================================== -->
    <!-- LISTA                                                  -->
    <!-- ====================================================== -->

    <div class="card border-top-0 rounded-top-0 shadow-sm mb-4">

        <div class="card-body p-0">

            <?php if (empty($nfes)): ?>

                <div class="text-center text-muted py-5">
                    <i class="fa-solid fa-inbox fs-2 mb-2 d-block"></i>
                    <?= $hasFilters
                        ? 'Nenhuma NF-e encontrada com esses filtros.'
                        : ($section === 'checked' ? 'Nenhuma NF-e conferida.' : 'Nenhuma NF-e pendente de conferência.'); ?>
                </div>

            <?php else: ?>

                <div class="table-responsive">

                    <table class="table table-hover mb-0 nfe-table">

                        <thead>
                            <tr class="small text-muted">
                                <th>Emissão</th>
                                <th>NF-e</th>
                                <th>Fornecedor</th>
                                <th class="text-end">Valor</th>
                                <th>Situação</th>
                                <th class="text-end">Ações</th>
                            </tr>
                        </thead>

                        <tbody>

                            <?php foreach ($nfes as $nfe): ?>

                                <?php
                                $nfeId = (int) $nfe['id'];
                                $stage = $getStage($nfe);
                                $hasXml = (int) ($nfe['has_xml'] ?? 0) === 1;
                                $hasAwareness = (int) ($nfe['has_awareness'] ?? 0) === 1;
                                $isAuthorized = ($nfe['status'] ?? '') === 'authorized';
                                $isCancelled = ($nfe['status'] ?? '') === 'cancelled';
                                $awarenessExpired = NfeDistributionService::isAwarenessExpired($nfe['issue_date'] ?? null);
                                $purchaseDocumentId = (int) ($nfe['purchase_document_id'] ?? 0);
                                $financial = $nfe['financial'] ?? null;
                                $financialMeta = $financial ? ($financialStatusMeta[$financial['financial_status'] ?? ''] ?? null) : null;

                                /*
                                 * Ações: a principal fica visível e as demais
                                 * vão para o menu "Mais".
                                 *
                                 * Cada ação: ['type' => 'link'|'form', ...]
                                 */
                                $actionDanfe = ['type' => 'link', 'label' => 'Visualizar DANFE', 'icon' => 'fa-file-pdf', 'href' => "view-nfe-danfe/{$nfeId}", 'target' => '_blank'];
                                $actionXml = ['type' => 'link', 'label' => 'Baixar XML', 'icon' => 'fa-file-code', 'href' => "download-nfe-xml/{$nfeId}"];
                                $actionRequestXml = ['type' => 'link', 'label' => 'Solicitar XML', 'icon' => 'fa-file-arrow-down', 'href' => "request-nfe-xml/{$nfeId}"];
                                $actionCheck = ['type' => 'form', 'label' => 'Conferir', 'icon' => 'fa-check', 'action' => "check-nfe/{$nfeId}", 'token' => $csrfCheckNfe, 'class' => 'btn-success'];
                                $actionUncheck = ['type' => 'form', 'label' => 'Desfazer conferência', 'icon' => 'fa-rotate-left', 'action' => "uncheck-nfe/{$nfeId}", 'token' => $csrfUncheckNfe, 'class' => 'btn-outline-secondary'];
                                $actionAwareness = [
                                    'type' => 'form',
                                    'label' => 'Ciência da Emissão',
                                    'icon' => 'fa-file-signature',
                                    'action' => 'manifest-nfe-awareness',
                                    'token' => $csrfManifestNfe,
                                    'fields' => ['nfe_id' => $nfeId],
                                    'class' => 'btn-warning',
                                    'confirm' => [
                                        'title' => 'Registrar Ciência da Emissão?',
                                        'text' => 'NF-e ' . $nfe['nfe_number'] . ' de ' . $nfe['issuer_name'] . '. '
                                            . 'Isso informa à SEFAZ que a empresa tomou ciência da nota e libera o XML completo. '
                                            . 'Não confirma o recebimento da mercadoria nem a operação.',
                                        'button' => 'Sim, registrar ciência',
                                        'icon' => 'question',
                                        'loading' => true,
                                    ],
                                ];
                                $actionLaunch = ['type' => 'link', 'label' => 'Lançar Compra', 'icon' => 'fa-dollar-sign', 'href' => "create-purchase-document/{$nfeId}", 'class' => 'btn-primary'];
                                $actionViewLaunch = ['type' => 'link', 'label' => 'Ver lançamento', 'icon' => 'fa-eye', 'href' => "view-purchase-document/{$purchaseDocumentId}", 'class' => $isCancelled ? 'btn-danger' : 'btn-outline-primary'];

                                $xmlActions = $hasXml ? [$actionDanfe, $actionXml] : [$actionRequestXml];

                                if ($section === 'pending') {

                                    if ($isAuthorized && !$hasXml && !$hasAwareness && !$awarenessExpired) {
                                        $primary = $actionAwareness;
                                        $more = [$actionRequestXml, $actionCheck];
                                    } elseif (!$hasXml && $hasAwareness) {
                                        $primary = $actionRequestXml + ['class' => 'btn-outline-primary'];
                                        $more = [$actionCheck];
                                    } else {
                                        $primary = $actionCheck;
                                        $more = $xmlActions;
                                    }

                                } else {

                                    if ($purchaseDocumentId > 0) {
                                        $primary = $actionViewLaunch;
                                        $more = $hasXml ? [$actionDanfe, $actionXml] : [];
                                    } elseif ($isCancelled) {
                                        // Nota cancelada não é lançada.
                                        $primary = null;
                                        $more = array_merge($hasXml ? [$actionDanfe, $actionXml] : [], [$actionUncheck]);
                                    } else {
                                        $primary = $actionLaunch;
                                        $more = array_merge($xmlActions, [$actionUncheck]);
                                    }
                                }
                                ?>

                                <tr>

                                    <!-- Emissão -->
                                    <td class="text-nowrap">
                                        <?= !empty($nfe['issue_date']) ? date('d/m/Y H:i', strtotime($nfe['issue_date'])) : '-'; ?>

                                        <?php if (!empty($nfe['checked_at'])): ?>
                                            <div class="small text-muted">
                                                Conferida <?= date('d/m/Y', strtotime($nfe['checked_at'])); ?>
                                                <?php if (!empty($nfe['checked_by_name'])): ?>
                                                    <br>por <?= htmlspecialchars($nfe['checked_by_name']); ?>
                                                <?php endif; ?>
                                            </div>
                                        <?php endif; ?>
                                    </td>

                                    <!-- NF-e -->
                                    <td class="text-nowrap">
                                        <span class="fw-semibold"><?= htmlspecialchars((string) $nfe['nfe_number']); ?></span>
                                        <?php if (!empty($nfe['series'])): ?>
                                            <span class="small text-muted">série <?= htmlspecialchars((string) $nfe['series']); ?></span>
                                        <?php endif; ?>

                                        <details class="nfe-key small">
                                            <summary class="text-muted">
                                                <i class="fa-solid fa-key me-1"></i>chave
                                            </summary>
                                            <code><?= htmlspecialchars($formatKey($nfe['access_key'] ?? '')); ?></code>
                                        </details>
                                    </td>

                                    <!-- Fornecedor -->
                                    <td>
                                        <div class="fw-semibold"><?= htmlspecialchars((string) $nfe['issuer_name']); ?></div>
                                        <div class="small text-muted"><?= htmlspecialchars($formatCnpj($nfe['issuer_cnpj'] ?? '')); ?></div>
                                    </td>

                                    <!-- Valor -->
                                    <td class="text-end fw-bold text-nowrap">
                                        <?= $formatMoney((float) $nfe['total_value']); ?>
                                    </td>

                                    <!-- Situação -->
                                    <td>
                                        <span class="badge <?= $stage['class']; ?>"><?= htmlspecialchars($stage['label']); ?></span>

                                        <?php if ($financialMeta !== null): ?>
                                            <span class="badge <?= $financialMeta['class']; ?>" title="<?= htmlspecialchars($financialMeta['title']); ?>">
                                                <?= $financialMeta['label']; ?>
                                            </span>
                                        <?php endif; ?>

                                        <?php if (!empty($stage['detail'])): ?>
                                            <div class="small <?= $stage['detail_class']; ?>"><?= htmlspecialchars($stage['detail']); ?></div>
                                        <?php endif; ?>

                                        <?php if ($financial !== null && ($financial['financial_status'] ?? '') !== 'pending'): ?>
                                            <div class="small text-muted">
                                                <?= (int) ($financial['installments_count'] ?? 0); ?> parcela(s)
                                                · pago <?= $formatMoney((float) ($financial['paid_amount'] ?? 0)); ?>
                                                <?php if ((float) ($financial['remaining_amount'] ?? 0) > 0): ?>
                                                    · saldo <?= $formatMoney((float) $financial['remaining_amount']); ?>
                                                <?php endif; ?>
                                            </div>
                                        <?php endif; ?>
                                    </td>

                                    <!-- Ações -->
                                    <td class="text-end text-nowrap">

                                        <div class="d-inline-flex align-items-center gap-1">

                                            <?php if ($primary !== null): ?>

                                                <?php if ($primary['type'] === 'form'): ?>

                                                    <form
                                                        action="<?= $_ENV['URL_ADM'] . $primary['action']; ?>"
                                                        method="POST"
                                                        class="d-inline"
                                                        <?= $confirmAttributes($primary['confirm'] ?? null); ?>>
                                                        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($primary['token']); ?>">
                                                        <?php foreach ($primary['fields'] ?? [] as $fieldName => $fieldValue): ?>
                                                            <input type="hidden" name="<?= $fieldName; ?>" value="<?= htmlspecialchars((string) $fieldValue); ?>">
                                                        <?php endforeach; ?>
                                                        <button
                                                            type="submit"
                                                            class="btn btn-sm <?= $primary['class'] ?? 'btn-outline-primary'; ?>">
                                                            <i class="fa-solid <?= $primary['icon']; ?> me-1"></i>
                                                            <?= $primary['label']; ?>
                                                        </button>
                                                    </form>

                                                <?php else: ?>

                                                    <a
                                                        href="<?= $_ENV['URL_ADM'] . $primary['href']; ?>"
                                                        class="btn btn-sm <?= $primary['class'] ?? 'btn-outline-primary'; ?>"
                                                        <?= !empty($primary['target']) ? 'target="_blank" rel="noopener"' : ''; ?>>
                                                        <i class="fa-solid <?= $primary['icon']; ?> me-1"></i>
                                                        <?= $primary['label']; ?>
                                                    </a>

                                                <?php endif; ?>

                                            <?php endif; ?>


                                            <?php if (!empty($more)): ?>

                                                <div class="dropdown">

                                                    <button
                                                        class="btn btn-sm btn-outline-secondary dropdown-toggle"
                                                        type="button"
                                                        data-bs-toggle="dropdown"
                                                        aria-expanded="false"
                                                        title="Mais ações">
                                                        Mais
                                                    </button>

                                                    <ul class="dropdown-menu dropdown-menu-end">

                                                        <?php foreach ($more as $action): ?>

                                                            <li>
                                                                <?php if ($action['type'] === 'form'): ?>

                                                                    <form
                                                                        action="<?= $_ENV['URL_ADM'] . $action['action']; ?>"
                                                                        method="POST"
                                                                        <?= $confirmAttributes($action['confirm'] ?? null); ?>>
                                                                        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($action['token']); ?>">
                                                                        <?php foreach ($action['fields'] ?? [] as $fieldName => $fieldValue): ?>
                                                                            <input type="hidden" name="<?= $fieldName; ?>" value="<?= htmlspecialchars((string) $fieldValue); ?>">
                                                                        <?php endforeach; ?>
                                                                        <button type="submit" class="dropdown-item">
                                                                            <i class="fa-solid <?= $action['icon']; ?> me-2"></i>
                                                                            <?= $action['label']; ?>
                                                                        </button>
                                                                    </form>

                                                                <?php else: ?>

                                                                    <a
                                                                        class="dropdown-item"
                                                                        href="<?= $_ENV['URL_ADM'] . $action['href']; ?>"
                                                                        <?= !empty($action['target']) ? 'target="_blank" rel="noopener"' : ''; ?>>
                                                                        <i class="fa-solid <?= $action['icon']; ?> me-2"></i>
                                                                        <?= $action['label']; ?>
                                                                    </a>

                                                                <?php endif; ?>
                                                            </li>

                                                        <?php endforeach; ?>

                                                    </ul>

                                                </div>

                                            <?php endif; ?>

                                        </div>

                                    </td>

                                </tr>

                            <?php endforeach; ?>

                        </tbody>

                    </table>

                </div>

            <?php endif; ?>

        </div>


        <!-- ================================================== -->
        <!-- PAGINAÇÃO                                          -->
        <!-- ================================================== -->

        <?php if ($totalPages > 1): ?>

            <?php
            $firstPage = max(1, min($currentPage - 2, $totalPages - 4));
            $lastPage = min($totalPages, $firstPage + 4);
            ?>

            <div class="card-footer d-flex justify-content-between align-items-center flex-wrap gap-2">

                <small class="text-muted">
                    <?= (int) $pagination['total_records']; ?> nota(s) · página <?= $currentPage; ?> de <?= $totalPages; ?>
                </small>

                <ul class="pagination pagination-sm mb-0">

                    <li class="page-item <?= $currentPage <= 1 ? 'disabled' : ''; ?>">
                        <a class="page-link" href="<?= htmlspecialchars($listUrl(['page' => max(1, $currentPage - 1)])); ?>">Anterior</a>
                    </li>

                    <?php for ($pageNumber = $firstPage; $pageNumber <= $lastPage; $pageNumber++): ?>
                        <li class="page-item <?= $pageNumber === $currentPage ? 'active' : ''; ?>">
                            <a class="page-link" href="<?= htmlspecialchars($listUrl(['page' => $pageNumber])); ?>"><?= $pageNumber; ?></a>
                        </li>
                    <?php endfor; ?>

                    <li class="page-item <?= $currentPage >= $totalPages ? 'disabled' : ''; ?>">
                        <a class="page-link" href="<?= htmlspecialchars($listUrl(['page' => min($totalPages, $currentPage + 1)])); ?>">Próxima</a>
                    </li>

                </ul>

            </div>

        <?php endif; ?>

    </div>

</div>
