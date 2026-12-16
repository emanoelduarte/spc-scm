<?php

use App\admsDaman\Helpers\CSRFHelper;
use App\admsDaman\Helpers\NormalizeDecimal;

/*
 * Tela "Gerar compra" a partir de um pedido.
 *
 * Os itens chegam prontos do PurchaseOrderGenerationService (do banco), com:
 *   lock       => null ou ['kind', 'id', 'label'] quando o item não pode ser comprado agora
 *   selectable => se pode ser marcado
 *   line_total => quantidade x preço
 *
 * Do formulário, o servidor só aproveita QUAIS itens foram marcados
 * (items[ID_DO_ITEM][selected_item]); descrição, quantidade e preço são
 * lidos de novo no banco ao enviar.
 */

$e = static fn ($value): string => htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');

$order = $this->data['getOrder'] ?? [];
$form = $this->data['form'] ?? [];
$items = $this->data['items'] ?? [];
$selectedItems = $this->data['selected_items'] ?? [];

$selectableCount = count(array_filter($items, fn ($item) => $item['selectable']));
?>
<div class="container-fluid px-4">

    <div class="mb-1 hstack gap-2">
        <h2 class="mt-3">Compras</h2>

        <ol class="breadcrumb mb-3 mt-3 ms-auto">
            <li class="breadcrumb-item">
                <a href="<?= $_ENV['URL_ADM']; ?>dashboard" class="text-decoration-none">Dashboard</a>
            </li>
            <li class="breadcrumb-item">
                <a href="<?= $_ENV['URL_ADM']; ?>list-purchasings" class="text-decoration-none">Compras</a>
            </li>
            <li class="breadcrumb-item">Gerar Compra</li>
        </ol>

    </div>

    <div class="card mb-4 border-light shadow">

        <div class="card-header hstack gap-2">
            <span>Gerar compra do pedido <?= (int) ($order['id'] ?? 0) ?></span>

            <span class="ms-auto d-sm-flex flex-row">
                <a href="<?= $_ENV['URL_ADM'] . 'view-order/' . (int) ($order['id'] ?? 0); ?>" class="btn btn-secondary btn-sm me-1 mb-1">
                    <i class="fa-solid fa-eye"></i> Ver pedido
                </a>
                <?php if (in_array("ListPurchasings", $this->data['buttonPermissions'])): ?>
                <a href="<?= $_ENV['URL_ADM'] . 'list-purchasings'; ?>" class="btn btn-info btn-sm me-1 mb-1"><i
                        class="fa-solid fa-list"></i> Listar</a>
                <?php endif; ?>
            </span>

        </div>
        <div class="card-body">
            <?php include './app/admsDaman/Views/partials/alerts.php'; ?>

            <form action="<?= $_ENV['URL_ADM'] ?>create-purchasing-quote" method="POST" class="row g-3" id="form-generate-purchasing">
                <input type="hidden" name="csrf_token"
                    value="<?= CSRFHelper::generateCSRFToken('form_generate_purchasing_quote'); ?>">
                <input type="hidden" name="adms_daman_order_id" value="<?= (int) ($order['id'] ?? 0) ?>">

                <!-- ========== Fornecedor (com busca) ========== -->
                <div class="col-lg-5 col-md-6 col-sm-12">
                    <label for="adms_daman_supplier_id" class="form-label">Fornecedor</label>

                    <input type="search" class="form-control form-control-sm mb-1" id="supplier_search" autocomplete="off"
                        placeholder="Buscar por nome, nome fantasia ou CNPJ...">

                    <select name="adms_daman_supplier_id" class="form-select" id="adms_daman_supplier_id">
                        <option value="">Selecione</option>
                        <?php foreach (($this->data['getAllSuppliersSelectActive'] ?: []) as $supplier): ?>
                            <?php
                            // Texto de busca sem acentos: "avila" encontra "D'ÁVILA"
                            $search = mb_strtolower(
                                ($supplier['legal_name'] ?? '') . ' ' . ($supplier['trade_name'] ?? ''),
                                'UTF-8'
                            );
                            $search = strtr($search, [
                                'á' => 'a', 'à' => 'a', 'â' => 'a', 'ã' => 'a', 'ä' => 'a', 'é' => 'e', 'ê' => 'e', 'è' => 'e',
                                'í' => 'i', 'î' => 'i', 'ó' => 'o', 'ô' => 'o', 'õ' => 'o', 'ö' => 'o', 'ú' => 'u', 'ü' => 'u', 'ç' => 'c',
                            ]) . ' ' . preg_replace('/\D/', '', (string) ($supplier['cnpj'] ?? ''));
                            $isSelected = (string) ($form['adms_daman_supplier_id'] ?? '') === (string) $supplier['id'];
                            ?>
                            <option value="<?= (int) $supplier['id'] ?>" data-search="<?= $e($search) ?>" <?= $isSelected ? 'selected' : '' ?>>
                                <?= $e($supplier['legal_name']) ?><?= !empty($supplier['trade_name']) && $supplier['trade_name'] !== $supplier['legal_name'] ? ' (' . $e($supplier['trade_name']) . ')' : '' ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <!-- ========== Prazo de entrega ========== -->
                <div class="col-lg-2 col-md-6 col-sm-12">
                    <label for="expected_receipt_date" class="form-label">Prazo de Entrega</label>
                    <?php
                    // type="text" e não "date": o campo recebe a data em dd/mm/aaaa ao voltar
                    // de um erro, e um type="date" descarta qualquer valor fora de aaaa-mm-dd.
                    ?>
                    <input type="text" class="form-control" id="expected_receipt_date" name="expected_receipt_date"
                        autocomplete="off" placeholder="dd/mm/aaaa" value="<?= $e($form['expected_receipt_date'] ?? '') ?>">
                    <small class="text-muted">Sugerido: previsão do pedido</small>

                    <script>
                    flatpickr("#expected_receipt_date", {
                        dateFormat: "d/m/Y",
                        locale: "pt",
                        minDate: "today"
                    });
                    </script>
                </div>

                <!-- ========== Pagamento ========== -->
                <div class="col-lg-3 col-md-6 col-sm-12">
                    <label for="adms_daman_payment_methods_id" class="form-label">Forma de Pagamento</label>
                    <select name="adms_daman_payment_methods_id" class="form-select" id="adms_daman_payment_methods_id">
                        <option value="">Selecione</option>
                        <?php foreach (($this->data['getPaymentsSelect'] ?: []) as $payment): ?>
                            <option value="<?= (int) $payment['id'] ?>"
                                <?= (string) ($form['adms_daman_payment_methods_id'] ?? '') === (string) $payment['id'] ? 'selected' : '' ?>>
                                <?= $e($payment['name']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="col-lg-2 col-md-6 col-sm-12">
                    <label class="form-label">Solicitante</label>
                    <input type="text" class="form-control" value="<?= $e($_SESSION['user_name'] ?? '') ?>" disabled>
                </div>

                <!-- ========== Dados do pedido (só leitura: o servidor usa os do banco) ========== -->
                <div class="col-lg-3 col-md-6 col-sm-12">
                    <label class="form-label">Pedido · Obra</label>
                    <input type="text" class="form-control" disabled
                        value="<?= (int) ($order['id'] ?? 0) ?> · <?= $e($order['project_name'] ?? '') ?>">
                </div>

                <div class="col-lg-2 col-md-6 col-sm-12">
                    <label class="form-label">Tipo</label>
                    <input type="text" class="form-control" disabled value="<?= $e($order['order_name_type'] ?? '') ?>">
                </div>

                <div class="col-lg-3 col-md-6 col-sm-12">
                    <label for="service" class="form-label">Descrição do serviço</label>
                    <input type="text" class="form-control" id="service" name="service"
                        value="<?= $e($form['service'] ?? '') ?>" placeholder="Descrição do serviço">
                </div>

                <div class="col-lg-4 col-md-6 col-sm-12">
                    <label for="delivery_address" class="form-label">End. Entrega</label>
                    <input type="text" class="form-control" id="delivery_address" name="delivery_address"
                        value="<?= $e($form['delivery_address'] ?? '') ?>" placeholder="Endereço de entrega">
                </div>

                <!-- ========== Itens ========== -->
                <div class="col-12">

                    <?php if (!empty($items)): ?>

                    <div class="table-responsive">
                        <table class="table table-striped align-middle mb-0">
                            <thead class="table-dark">
                                <tr>
                                    <th style="width: 40px;">
                                        <input type="checkbox" class="form-check-input" id="select_all_items"
                                            title="Selecionar todos" aria-label="Selecionar todos os itens"
                                            <?= $selectableCount === 0 ? 'disabled' : '' ?>>
                                    </th>
                                    <th style="width: 40px;">#</th>
                                    <th>Descrição</th>
                                    <th>Un.</th>
                                    <th class="text-end">Qtd</th>
                                    <th class="text-end">Preço Unit.</th>
                                    <th class="text-end">Total</th>
                                </tr>
                            </thead>

                            <tbody>
                                <?php foreach ($items as $position => $item): ?>
                                    <?php
                                    $itemId = (int) $item['item_id'];
                                    $lock = $item['lock'];
                                    $checked = $item['selectable'] && !empty($selectedItems[$itemId]);
                                    ?>
                                    <tr class="<?= $item['selectable'] ? '' : 'text-muted' ?>">
                                        <td>
                                            <input type="checkbox" class="form-check-input purchase-item-check"
                                                name="items[<?= $itemId ?>][selected_item]" value="1"
                                                data-total="<?= $e(number_format($item['line_total'], 2, '.', '')) ?>"
                                                aria-label="Selecionar item"
                                                <?= $item['selectable'] ? '' : 'disabled' ?> <?= $checked ? 'checked' : '' ?>>
                                        </td>
                                        <td><?= $position + 1 ?></td>
                                        <td>
                                            <?= $e($item['description']) ?>

                                            <?php if ($lock): ?>
                                                <?php
                                                $badge = match ($lock['kind']) {
                                                    'purchasing' => 'text-bg-primary',
                                                    'quote' => 'text-bg-info',
                                                    'canceled' => 'text-bg-secondary',
                                                    default => 'text-bg-warning',
                                                };
                                                $link = match ($lock['kind']) {
                                                    'purchasing' => $_ENV['URL_ADM'] . 'view-purchasing/' . (int) $lock['id'],
                                                    'quote' => $_ENV['URL_ADM'] . 'view-purchasing-quote/' . (int) $lock['id'],
                                                    default => null,
                                                };
                                                ?>
                                                <?php if ($link): ?>
                                                    <a href="<?= $e($link) ?>" class="badge <?= $badge ?> text-decoration-none ms-1"><?= $e($lock['label']) ?></a>
                                                <?php else: ?>
                                                    <span class="badge <?= $badge ?> ms-1"><?= $e($lock['label']) ?></span>
                                                <?php endif; ?>
                                            <?php endif; ?>
                                        </td>
                                        <td><?= $e($item['measurement_units']) ?></td>
                                        <td class="text-end text-nowrap"><?= $e(NormalizeDecimal::toInput($item['purchased_quantity'], true) ?: '—') ?></td>
                                        <td class="text-end text-nowrap"><?= $item['price_number'] > 0 ? $e(NormalizeDecimal::toInput($item['unit_price'])) : '—' ?></td>
                                        <td class="text-end text-nowrap"><?= $item['line_total'] > 0 ? $e(number_format($item['line_total'], 2, ',', '.')) : '—' ?></td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>

                    <?php if ($selectableCount === 0): ?>
                        <div class="alert alert-warning mt-3 mb-0">
                            Nenhum item disponível para compra neste pedido. Veja os avisos ao lado de cada item.
                        </div>
                    <?php endif; ?>

                    <?php else: ?>
                    <div class="alert alert-danger" role="alert">Pedido sem itens para exibir.</div>
                    <?php endif; ?>
                </div>

                <!-- ========== Frete, desconto e resumo ========== -->
                <div class="col-lg-2 col-md-4 col-sm-6">
                    <label for="delivery_value" class="form-label">Frete (R$)</label>
                    <input type="text" class="form-control" id="delivery_value" name="delivery_value" inputmode="decimal"
                        value="<?= $e($form['delivery_value'] ?? '') ?>" placeholder="0,00">
                </div>

                <div class="col-lg-3 col-md-4 col-sm-6">
                    <label for="discount_value" class="form-label">Desconto</label>
                    <div class="input-group">
                        <input type="text" class="form-control" id="discount_value" name="discount_value" inputmode="decimal"
                            value="<?= $e($form['discount_value'] ?? '') ?>" placeholder="0,00">

                        <input type="radio" class="btn-check" name="discount_type" id="discount_type_fixed" value="fixed"
                            <?= ($form['discount_type'] ?? '') === 'fixed' ? 'checked' : '' ?>>
                        <label class="btn btn-outline-secondary" for="discount_type_fixed">R$</label>

                        <input type="radio" class="btn-check" name="discount_type" id="discount_type_percent" value="percent"
                            <?= ($form['discount_type'] ?? '') === 'percent' ? 'checked' : '' ?>>
                        <label class="btn btn-outline-secondary" for="discount_type_percent">%</label>
                    </div>
                </div>

                <div class="col-lg-7 col-md-12">
                    <div class="d-flex justify-content-lg-end">
                        <table class="table table-sm table-borderless mb-0" style="max-width: 320px;">
                            <tr><td class="text-muted">Itens selecionados</td><td class="text-end" id="sum_count">0 de <?= $selectableCount ?></td></tr>
                            <tr><td class="text-muted">Subtotal</td><td class="text-end" id="sum_subtotal">R$ 0,00</td></tr>
                            <tr><td class="text-muted">Frete</td><td class="text-end" id="sum_delivery">R$ 0,00</td></tr>
                            <tr><td class="text-muted">Desconto</td><td class="text-end" id="sum_discount">− R$ 0,00</td></tr>
                            <tr class="border-top"><td class="fw-bold">Total da compra</td><td class="text-end fw-bold" id="sum_total">R$ 0,00</td></tr>
                        </table>
                    </div>
                    <p class="text-muted small text-lg-end mb-0">Prévia para conferência. Os valores são recalculados novamente ao enviar.</p>
                </div>

                <div class="col-12">
                    <button type="submit" class="btn btn-primary btn-sm" onclick="showLoading()" <?= $selectableCount === 0 ? 'disabled' : '' ?>>
                        <i class="fa-solid fa-clock"></i> Enviar para Aprovação
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function () {

    var form = document.getElementById('form-generate-purchasing');

    if (!form) {
        return;
    }

    // ---------- Selecionar todos ----------
    var selectAll = document.getElementById('select_all_items');
    var checks = Array.prototype.slice.call(form.querySelectorAll('.purchase-item-check:not(:disabled)'));

    // ---------- Resumo (prévia; o servidor recalcula ao enviar) ----------
    function toNumber(text) {
        text = String(text || '').replace(/[^\d,.\-]/g, '');
        if (text.indexOf(',') !== -1) {
            text = text.replace(/\./g, '').replace(',', '.');
        }
        return parseFloat(text) || 0;
    }

    function brl(value) {
        return 'R$ ' + value.toLocaleString('pt-BR', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
    }

    function updateSummary() {
        var selected = checks.filter(function (c) { return c.checked; });
        var subtotal = selected.reduce(function (sum, c) { return sum + parseFloat(c.dataset.total || 0); }, 0);
        var delivery = toNumber(document.getElementById('delivery_value').value);
        var discountValue = toNumber(document.getElementById('discount_value').value);
        var percent = document.getElementById('discount_type_percent').checked;
        var fixed = document.getElementById('discount_type_fixed').checked;
        var discount = percent ? subtotal * discountValue / 100 : (fixed ? discountValue : 0);

        discount = Math.round(discount * 100) / 100;

        document.getElementById('sum_count').textContent = selected.length + ' de ' + checks.length;
        document.getElementById('sum_subtotal').textContent = brl(subtotal);
        document.getElementById('sum_delivery').textContent = brl(delivery);
        document.getElementById('sum_discount').textContent = '− ' + brl(discount);
        document.getElementById('sum_total').textContent = brl(Math.round((subtotal + delivery - discount) * 100) / 100);

        if (selectAll) {
            selectAll.checked = checks.length > 0 && selected.length === checks.length;
            selectAll.indeterminate = selected.length > 0 && selected.length < checks.length;
        }
    }

    if (selectAll) {
        selectAll.addEventListener('change', function () {
            checks.forEach(function (c) { c.checked = selectAll.checked; });
            updateSummary();
        });
    }

    checks.forEach(function (c) { c.addEventListener('change', updateSummary); });

    ['delivery_value', 'discount_value', 'discount_type_fixed', 'discount_type_percent'].forEach(function (id) {
        var el = document.getElementById(id);
        if (el) {
            el.addEventListener('input', updateSummary);
            el.addEventListener('change', updateSummary);
        }
    });

    updateSummary();

    // ---------- Busca de fornecedor: filtra as opções da lista ----------
    var search = document.getElementById('supplier_search');
    var supplier = document.getElementById('adms_daman_supplier_id');

    if (search && supplier) {
        search.addEventListener('input', function () {
            // Sem acentos, igual ao texto de busca montado no PHP
            var term = search.value.trim().toLowerCase().normalize('NFD').replace(/[\u0300-\u036f]/g, '');
            var termDigits = term.replace(/\D/g, '');
            var firstMatch = null;

            Array.prototype.forEach.call(supplier.options, function (option) {
                if (!option.value) {
                    return;
                }
                var haystack = option.dataset.search || '';
                var match = term === '' || haystack.indexOf(term) !== -1 || (termDigits.length >= 3 && haystack.indexOf(termDigits) !== -1);
                option.hidden = !match;
                if (match && !firstMatch) {
                    firstMatch = option;
                }
            });

            // Uma busca que deixa só um fornecedor já o seleciona
            var visible = Array.prototype.filter.call(supplier.options, function (o) { return o.value && !o.hidden; });
            if (term !== '' && visible.length === 1) {
                supplier.value = visible[0].value;
            }
        });
    }
});
</script>
