<?php

declare(strict_types=1);

use Phinx\Migration\AbstractMigration;

/** Cria a tabela adms_employee_vacations do módulo Recursos Humanos. */
final class AdmsEmployeeVacations extends AbstractMigration
{
    public function up(): void
    {
        // Preserva tabelas que já tenham sido criadas anteriormente.
        if (!$this->hasTable('adms_employee_vacations')) {
            $table = $this->table('adms_employee_vacations', [
                'id' => false,
                'primary_key' => ['id'],
                'engine' => 'InnoDB',
                'encoding' => 'utf8mb4',
                'collation' => 'utf8mb4_unicode_ci',
            ]);

            // ID e vínculos usam INT UNSIGNED, como na estrutura do módulo.
            $table->addColumn('id', 'integer', ['identity' => true, 'signed' => false, 'null' => false])
                ->addColumn('period_id', 'integer', ['null' => false, 'signed' => false])
                ->addColumn('start_date', 'date', ['null' => false])
                ->addColumn('end_date', 'date', ['null' => false])
                ->addColumn('days_count', 'integer', ['null' => false, 'signed' => false])
                ->addColumn('notes', 'text', ['null' => true])
                ->addColumn('cancelled_at', 'datetime', ['null' => true])
                ->addColumn('created_at', 'datetime', ['null' => false])
                ->addForeignKey('period_id', 'adms_employee_vacation_periods', 'id', ['constraint' => 'fk_rh_vacation_period', 'delete' => 'RESTRICT', 'update' => 'RESTRICT'])
                ->create();
        }
    }

    /** Reverte a criação; o Phinx aplica o rollback na ordem inversa. */
    public function down(): void
    {
        if ($this->hasTable('adms_employee_vacations')) {
            $this->table('adms_employee_vacations')->drop()->save();
        }
    }
}
