<?php

declare(strict_types=1);

use Phinx\Migration\AbstractMigration;

/** Cria a tabela adms_employee_asos do módulo Recursos Humanos. */
final class AdmsEmployeeAsos extends AbstractMigration
{
    public function up(): void
    {
        // Preserva tabelas que já tenham sido criadas anteriormente.
        if (!$this->hasTable('adms_employee_asos')) {
            $table = $this->table('adms_employee_asos', [
                'id' => false,
                'primary_key' => ['id'],
                'engine' => 'InnoDB',
                'encoding' => 'utf8mb4',
                'collation' => 'utf8mb4_unicode_ci',
            ]);

            // ID e vínculos usam INT UNSIGNED, como na estrutura do módulo.
            $table->addColumn('id', 'integer', ['identity' => true, 'signed' => false, 'null' => false])
                ->addColumn('employee_id', 'integer', ['null' => false, 'signed' => false])
                ->addColumn('exam_type', 'string', ['null' => false, 'limit' => 80])
                ->addColumn('exam_date', 'date', ['null' => false])
                ->addColumn('due_date', 'date', ['null' => false])
                ->addColumn('notes', 'text', ['null' => true])
                ->addColumn('cancelled_at', 'datetime', ['null' => true])
                ->addColumn('created_at', 'datetime', ['null' => false])
                ->addIndex(['due_date'], ['name' => 'idx_aso_due'])
                ->addForeignKey('employee_id', 'adms_employees', 'id', ['constraint' => 'fk_rh_aso_employee', 'delete' => 'RESTRICT', 'update' => 'RESTRICT'])
                ->create();
        }
    }

    /** Reverte a criação; o Phinx aplica o rollback na ordem inversa. */
    public function down(): void
    {
        if ($this->hasTable('adms_employee_asos')) {
            $this->table('adms_employee_asos')->drop()->save();
        }
    }
}
