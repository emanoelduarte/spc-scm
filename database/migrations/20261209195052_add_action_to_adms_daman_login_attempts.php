<?php

declare(strict_types=1);

use Phinx\Migration\AbstractMigration;

/**
 * Tipo da ação limitada: 'login', 'forgot_password', ...
 *
 * Permite reaproveitar o mesmo controle de tentativas em
 * outras telas, cada uma com seus próprios limites.
 * Registros já existentes ficam como 'login'.
 */
final class AddActionToAdmsDamanLoginAttempts extends AbstractMigration
{
    public function up(): void
    {
        $table = $this->table('adms_daman_login_attempts');

        if (!$table->hasColumn('action')) {

            $table
                ->addColumn('action', 'string', [
                    'limit' => 40,
                    'default' => 'login',
                    'after' => 'id',
                ])
                ->addIndex(['action', 'login', 'attempted_at'], ['name' => 'idx_attempts_action_login'])
                ->addIndex(['action', 'ip_address', 'attempted_at'], ['name' => 'idx_attempts_action_ip'])
                ->update();
        }
    }


    public function down(): void
    {
        $table = $this->table('adms_daman_login_attempts');

        if ($table->hasColumn('action')) {
            $table
                ->removeIndexByName('idx_attempts_action_login')
                ->removeIndexByName('idx_attempts_action_ip')
                ->removeColumn('action')
                ->update();
        }
    }
}
