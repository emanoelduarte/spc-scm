<?php

declare(strict_types=1);

use Phinx\Migration\AbstractMigration;

/** Cria a tabela adms_employees do módulo Recursos Humanos. */
final class AdmsEmployees extends AbstractMigration
{
    public function up(): void
    {
        // Preserva tabelas que já tenham sido criadas anteriormente.
        if (!$this->hasTable('adms_employees')) {
            $table = $this->table('adms_employees', [
                'id' => false,
                'primary_key' => ['id'],
                'engine' => 'InnoDB',
                'encoding' => 'utf8mb4',
                'collation' => 'utf8mb4_unicode_ci',
            ]);

            // ID e vínculos usam INT UNSIGNED, como na estrutura do módulo.
            $table->addColumn('id', 'integer', ['identity' => true, 'signed' => false, 'null' => false])
                ->addColumn('full_name', 'string', ['null' => false, 'limit' => 255])
                ->addColumn('father_name', 'string', ['null' => true, 'limit' => 255])
                ->addColumn('mother_name', 'string', ['null' => true, 'limit' => 255])
                ->addColumn('birth_date', 'date', ['null' => true])
                ->addColumn('nationality', 'string', ['null' => true, 'limit' => 100])
                ->addColumn('marital_status', 'string', ['null' => true, 'limit' => 60])
                ->addColumn('birth_city', 'string', ['null' => true, 'limit' => 100])
                ->addColumn('birth_state', 'string', ['null' => true, 'limit' => 2])
                ->addColumn('education', 'string', ['null' => true, 'limit' => 100])
                ->addColumn('children_count', 'integer', ['null' => true, 'signed' => false])
                ->addColumn('ctps', 'string', ['null' => true, 'limit' => 30])
                ->addColumn('ctps_series', 'string', ['null' => true, 'limit' => 20])
                ->addColumn('rg', 'string', ['null' => true, 'limit' => 30])
                ->addColumn('rg_issuer', 'string', ['null' => true, 'limit' => 30])
                ->addColumn('cpf', 'string', ['null' => false, 'limit' => 14])
                ->addColumn('cnh', 'string', ['null' => true, 'limit' => 20])
                ->addColumn('cnh_category', 'string', ['null' => true, 'limit' => 5])
                ->addColumn('cnh_expiry', 'date', ['null' => true])
                ->addColumn('phone', 'string', ['null' => true, 'limit' => 30])
                ->addColumn('email', 'string', ['null' => true, 'limit' => 255])
                ->addColumn('zip_code', 'string', ['null' => true, 'limit' => 9])
                ->addColumn('street', 'string', ['null' => true, 'limit' => 150])
                ->addColumn('number', 'string', ['null' => true, 'limit' => 10])
                ->addColumn('complement', 'string', ['null' => true, 'limit' => 100])
                ->addColumn('neighborhood', 'string', ['null' => true, 'limit' => 100])
                ->addColumn('city', 'string', ['null' => true, 'limit' => 100])
                ->addColumn('state', 'string', ['null' => true, 'limit' => 2])
                ->addColumn('employer', 'string', ['null' => true, 'limit' => 255])
                ->addColumn('allocation', 'string', ['null' => true, 'limit' => 255])
                ->addColumn('admission_date', 'date', ['null' => false])
                ->addColumn('job_title', 'string', ['null' => true, 'limit' => 150])
                ->addColumn('salary', 'decimal', ['null' => true, 'precision' => 13, 'scale' => 2])
                ->addColumn('payment_method', 'string', ['null' => true, 'limit' => 100])
                ->addColumn('dismissal_date', 'date', ['null' => true])
                ->addColumn('alert_days', 'integer', ['null' => false, 'signed' => false])
                ->addColumn('notes', 'text', ['null' => true])
                ->addColumn('employee_status', 'string', ['null' => false, 'limit' => 20, 'default' => 'ativo'])
                ->addColumn('created_at', 'datetime', ['null' => false])
                ->addColumn('updated_at', 'datetime', ['null' => true])
                ->addIndex(['cpf'], ['name' => 'uq_employee_cpf', 'unique' => true])
                ->addIndex(['full_name'], ['name' => 'idx_employee_name'])
                ->addIndex(['employee_status'], ['name' => 'idx_employee_status'])
                ->create();
        }
    }

    /** Reverte a criação; o Phinx aplica o rollback na ordem inversa. */
    public function down(): void
    {
        if ($this->hasTable('adms_employees')) {
            $this->table('adms_employees')->drop()->save();
        }
    }
}
