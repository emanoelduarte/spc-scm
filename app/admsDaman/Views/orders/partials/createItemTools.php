<?php
/*
 * Ferramentas de itens da tela "Cadastrar pedido":
 *   - Colar lista de itens (WhatsApp, Excel, texto)
 *   - Copiar itens de pedido anterior
 *
 * Os campos ficam fora do <form> principal e se ligam a ele pelo
 * atributo form="form-create-order". Os botões enviam o formulário
 * inteiro com form_action (paste_list, copy_search, copy_order); o
 * controller CreateOrder preenche os itens e devolve a tela. Nada é
 * gravado até a pessoa clicar em "Cadastrar".
 *
 * "formnovalidate" deixa buscar/colar mesmo com o pedido ainda incompleto.
 */

$copy = $this->data['copy'] ?? ['scope' => 'obra', 'q' => '', 'has_project' => false, 'orders' => []];
$copySearch = (string) $copy['q'];
$selectedCopyId = (int) ($this->data['form']['copy_from_order_id'] ?? 0);

$e = static fn ($value): string => htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
?>

<!-- ===================== COLAR LISTA ===================== -->
<div class="modal fade" id="pasteListModal" tabindex="-1" aria-labelledby="pasteListModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered">
        <div class="modal-content">

            <div class="modal-header">
                <h5 class="modal-title" id="pasteListModalLabel"><i class="fa-solid fa-paste"></i> Colar lista de itens</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Fechar"></button>
            </div>

            <div class="modal-body">
                <p class="text-muted small mb-2">
                    Cole a lista do WhatsApp, do Excel ou de um bloco de notas, um item por linha.
                    Os itens entram no pedido para você conferir antes de cadastrar.
                </p>

                <textarea class="form-control font-monospace" name="paste_list" form="form-create-order" rows="9"
                    placeholder="10 sc cimento CP-II 50kg&#10;3 m³ areia média&#10;Tubo PVC 25mm - 12 barras&#10;50 un tijolo 8 furos"><?= $e($this->data['form']['paste_list'] ?? '') ?></textarea>

                <p class="text-muted small mt-2 mb-0">
                    Linhas sem quantidade ou com unidade não reconhecida ficam destacadas em amarelo para você completar.
                </p>
            </div>

            <div class="modal-footer">
                <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Cancelar</button>
                <button type="submit" form="form-create-order" name="form_action" value="paste_list"
                    class="btn btn-primary btn-sm" formnovalidate>
                    <i class="fa-solid fa-wand-magic-sparkles"></i> Interpretar lista
                </button>
            </div>

        </div>
    </div>
</div>

<!-- ===================== COPIAR DE PEDIDO ANTERIOR ===================== -->
<div class="modal fade" id="copyOrderModal" tabindex="-1" aria-labelledby="copyOrderModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable">
        <div class="modal-content">

            <div class="modal-header">
                <h5 class="modal-title" id="copyOrderModalLabel"><i class="fa-solid fa-copy"></i> Copiar de pedido anterior</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Fechar"></button>
            </div>

            <div class="modal-body">

                <div class="d-flex flex-wrap gap-2 mb-2">
                    <input type="text" class="form-control form-control-sm flex-grow-1" style="min-width: 200px; width: auto;"
                        id="copy_q" name="copy_q" form="form-create-order"
                        value="<?= $e($copySearch) ?>" placeholder="Buscar por item: cimento, tubo, tijolo...">

                    <select class="form-select form-select-sm" style="width: auto;" name="copy_scope" form="form-create-order">
                        <option value="obra" <?= $copy['scope'] === 'obra' ? 'selected' : '' ?>>Só desta obra</option>
                        <option value="todas" <?= $copy['scope'] === 'todas' ? 'selected' : '' ?>>Todas as minhas obras</option>
                    </select>

                    <button type="submit" form="form-create-order" name="form_action" value="copy_search"
                        id="copy_search_btn" class="btn btn-outline-primary btn-sm" formnovalidate>
                        <i class="fa-solid fa-magnifying-glass"></i> Buscar
                    </button>
                </div>

                <p class="text-muted small mb-2">
                    <?php if ($copy['scope'] === 'obra' && !$copy['has_project']): ?>
                        Escolha a obra no formulário para ver só os pedidos dela. Mostrando todas as suas obras.
                    <?php else: ?>
                        <?= count($copy['orders']) ?> pedido(s), mais recentes primeiro<?= $copySearch !== '' ? ', com "' . $e($copySearch) . '"' : '' ?>.
                    <?php endif; ?>
                </p>

                <?php if (empty($copy['orders'])): ?>

                    <p class="text-muted my-4 text-center">
                        Nenhum pedido encontrado<?= $copySearch !== '' ? ' com esse item' : '' ?>.
                        Tente outra palavra ou "Todas as minhas obras".
                    </p>

                <?php else: ?>

                    <div class="list-group">
                        <?php foreach ($copy['orders'] as $order): ?>
                            <?php $orderId = (int) $order['id']; ?>

                            <label class="list-group-item list-group-item-action d-flex gap-2" style="cursor: pointer;">
                                <input class="form-check-input flex-shrink-0 mt-1" type="radio"
                                    name="copy_from_order_id" form="form-create-order" value="<?= $orderId ?>"
                                    <?= $selectedCopyId === $orderId ? 'checked' : '' ?>>

                                <span class="w-100">
                                    <span class="d-flex flex-wrap justify-content-between gap-1 small">
                                        <strong>
                                            Pedido <?= $orderId ?> · <?= $e($order['category_name']) ?>
                                            <?php if ($copy['scope'] === 'todas' || !$copy['has_project']): ?>
                                                · <?= $e($order['project_name']) ?>
                                            <?php endif; ?>
                                        </strong>
                                        <span class="text-muted">
                                            <?= $e(date('d/m/Y', strtotime($order['created_at']))) ?>
                                            · <?= $e($order['user_name']) ?>
                                            · <?= $e($order['status_name']) ?>
                                        </span>
                                    </span>

                                    <span class="d-block small text-muted mt-1">
                                        <?php
                                        $parts = [];

                                        foreach ($order['items'] as $item) {

                                            $text = $e(
                                                \App\admsDaman\Helpers\NormalizeDecimal::toInput($item['quantity'], true)
                                                . ' ' . $item['measurement_unit'] . ' ' . $item['description']
                                            );

                                            // Destacar o item que bateu com a busca
                                            if ($copySearch !== '' && mb_stripos($item['description'], $copySearch, 0, 'UTF-8') !== false) {
                                                $text = '<mark class="text-body">' . $text . '</mark>';
                                            }

                                            $parts[] = $text;
                                        }

                                        echo $parts ? implode(' · ', $parts) : 'Sem itens';
                                        ?>
                                    </span>
                                </span>
                            </label>

                        <?php endforeach; ?>
                    </div>

                <?php endif; ?>
            </div>

            <div class="modal-footer justify-content-between">
                <div class="form-check small">
                    <input class="form-check-input" type="checkbox" name="copy_append" value="1" id="copy_append"
                        form="form-create-order" <?= !empty($this->data['form']['copy_append']) ? 'checked' : '' ?>>
                    <label class="form-check-label" for="copy_append">Somar aos itens que já estão no formulário</label>
                </div>

                <div>
                    <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Cancelar</button>
                    <button type="submit" form="form-create-order" name="form_action" value="copy_order"
                        class="btn btn-primary btn-sm" formnovalidate>
                        <i class="fa-solid fa-check"></i> Usar itens
                    </button>
                </div>
            </div>

        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function () {

    // Enter na busca: buscar (sem isso, o Enter acionaria "Cadastrar")
    var copySearch = document.getElementById('copy_q');

    if (copySearch) {
        copySearch.addEventListener('keydown', function (event) {
            if (event.key === 'Enter') {
                event.preventDefault();
                document.getElementById('copy_search_btn').click();
            }
        });
    }

    // Reabrir a janela depois de buscar, ou quando faltou escolher algo
    <?php if (!empty($this->data['copy_modal_open'])): ?>
    bootstrap.Modal.getOrCreateInstance(document.getElementById('copyOrderModal')).show();
    <?php elseif (!empty($this->data['paste_modal_open'])): ?>
    bootstrap.Modal.getOrCreateInstance(document.getElementById('pasteListModal')).show();
    <?php endif; ?>
});
</script>
