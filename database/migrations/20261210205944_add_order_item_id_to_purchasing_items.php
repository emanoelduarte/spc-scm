<?php

declare(strict_types=1);

use Phinx\Migration\AbstractMigration;

/**
 * Vínculo do item da cotação / da compra com o item do pedido de origem.
 *
 * Antes a cotação copiava só a descrição, a quantidade e o preço, sem saber
 * de qual item do pedido vieram. Com o vínculo, a tela "Gerar compra" sabe
 * quais itens já estão numa cotação pendente ou numa compra ativa e impede
 * que o mesmo item entre em duas ordens de compra.
 *
 * A coluna aceita NULL: cotações e compras antigas ficam sem vínculo.
 * Sem chave estrangeira de propósito: apagar um item do pedido não pode
 * ser bloqueado pelo histórico de compras.
 */
final class AddOrderItemIdToPurchasingItems extends AbstractMigration
{
    private const TABLES = [
        'adms_daman_purchasing_quote_items' => 'adms_daman_purchasing_quotes_id',
        'adms_daman_purchasing_items' => 'adms_daman_purchasing_id',
    ];

    public function up(): void
    {
        foreach (self::TABLES as $tableName => $afterColumn) {

            $table = $this->table($tableName);

            if ($table->hasColumn('adms_daman_order_item_id')) {
                continue;
            }

            $table
                ->addColumn('adms_daman_order_item_id', 'integer', [
                    'null' => true,
                    'signed' => false,
                    'after' => $afterColumn,
                    'comment' => 'Item do pedido de origem',
                ])
                ->addIndex(['adms_daman_order_item_id'], ['name' => "idx_{$tableName}_order_item"])
                ->update();
        }
    }

    public function down(): void
    {
        foreach (array_keys(self::TABLES) as $tableName) {

            $table = $this->table($tableName);

            if ($table->hasColumn('adms_daman_order_item_id')) {
                $table
                    ->removeIndexByName("idx_{$tableName}_order_item")
                    ->removeColumn('adms_daman_order_item_id')
                    ->update();
            }
        }
    }
}
