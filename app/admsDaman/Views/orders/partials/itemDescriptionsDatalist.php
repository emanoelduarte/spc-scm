<?php
/*
 * Sugestões para o campo "descrição" dos itens (cadastro e edição de pedido).
 *
 * Os campos de descrição apontam para esta lista com list="order-item-descriptions".
 * O navegador mostra as sugestões enquanto a pessoa digita; dá para ignorar
 * e escrever algo novo normalmente.
 *
 * data-unit: unidade usada da última vez. O script_admin.js seleciona essa
 * unidade ao escolher a sugestão, se a unidade da linha ainda estiver vazia.
 *
 * Dados: OrdersRepository::getItemDescriptionSuggestions(), carregados
 * pelo controller em $this->data['item_suggestions'].
 */

$itemSuggestions = $this->data['item_suggestions'] ?? [];
?>
<datalist id="order-item-descriptions">
    <?php foreach ($itemSuggestions as $suggestion): ?>
        <?php
        $uses = (int) $suggestion['uses'];
        $label = 'usado ' . $uses . ($uses === 1 ? ' vez' : ' vezes')
            . (!empty($suggestion['unit_name']) ? ' · ' . $suggestion['unit_name'] : '');
        ?>
        <option value="<?= htmlspecialchars((string) $suggestion['description'], ENT_QUOTES, 'UTF-8') ?>"
            label="<?= htmlspecialchars($label, ENT_QUOTES, 'UTF-8') ?>"
            data-unit="<?= (int) ($suggestion['unit_id'] ?? 0) ?>"></option>
    <?php endforeach; ?>
</datalist>
