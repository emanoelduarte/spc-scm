<?php

declare(strict_types=1);

use Phinx\Migration\AbstractMigration;

/** Cria a tabela adms_employee_vacation_periods do módulo Recursos Humanos. */
final class AdmsEmployeeVacationPeriods extends AbstractMigration
{
    public function up(): void
    {
        // Preserva tabelas que já tenham sido criadas anteriormente.
        if (!$this->hasTable('adms_employee_vacation_periods')) {
            $table = $this->table('adms_employee_vacation_periods', [
                'id' => false,
                'primary_key' => ['id'],
                'engine' => 'InnoDB',
                'encoding' => 'utf8mb4',
                'collation' => 'utf8mb4_unicode_ci',
            ]);

            // ID e vínculos usam INT UNSIGNED, como na estrutura do módulo.
            $table->addColumn('id', 'integer', ['identity' => true, 'signed' => false, 'null' => false])
                ->addColumn('employee_id', 'integer', ['null' => false, 'signed' => false])
                ->addColumn('acquisition_start', 'date', ['null' => false])
                ->addColumn('acquisition_end', 'date', ['null' => false])
                ->addColumn('concession_deadline', 'date', ['null' => false])
                ->addColumn('entitled_days', 'integer', ['null' => false, 'signed' => false, 'default' => 30])
                ->addColumn('allowance_days', 'integer', ['null' => false, 'signed' => false, 'default' => 0])
                ->addColumn('notes', 'text', ['null' => true])
                ->addColumn('cancelled_at', 'datetime', ['null' => true])
                ->addColumn('created_at', 'datetime', ['null' => false])
                ->addIndex(['employee_id', 'acquisition_start'], ['name' => 'idx_rh_acquisition'])
                ->addIndex(['concession_deadline'], ['name' => 'idx_rh_vacation_deadline'])
                ->addForeignKey('employee_id', 'adms_employees', 'id', ['constraint' => 'fk_rh_period_employee', 'delete' => 'RESTRICT', 'update' => 'RESTRICT'])
                ->create();
        }
    }

    /** Reverte a criação; o Phinx aplica o rollback na ordem inversa. */
    public function down(): void
    {
        if ($this->hasTable('adms_employee_vacation_periods')) {
            $this->table('adms_employee_vacation_periods')->drop()->save();
        }
    }
}
