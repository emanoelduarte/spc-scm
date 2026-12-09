<?php

declare(strict_types=1);

use Phinx\Migration\AbstractMigration;

/**
 * Tentativas de login que FALHARAM, para bloquear quem tenta
 * adivinhar senhas (força bruta).
 *
 * Só guarda falhas recentes: o próprio sistema apaga registros
 * com mais de 1 dia. Nunca guarda a senha digitada.
 */
final class CreateAdmsDamanLoginAttemptsTable extends AbstractMigration
{
    public function up(): void
    {
        if ($this->hasTable('adms_daman_login_attempts')) {
            return;
        }

        $this->table('adms_daman_login_attempts')

            // E-mail/usuário digitado (minúsculo), exista ou não
            ->addColumn('login', 'string', ['limit' => 255])

            ->addColumn('ip_address', 'string', ['limit' => 45])

            ->addColumn('attempted_at', 'datetime', ['default' => 'CURRENT_TIMESTAMP'])

            ->addIndex(['login', 'attempted_at'])
            ->addIndex(['ip_address', 'attempted_at'])
            ->addIndex(['attempted_at'])

            ->create();
    }


    public function down(): void
    {
        if ($this->hasTable('adms_daman_login_attempts')) {
            $this->table('adms_daman_login_attempts')->drop()->save();
        }
    }
}
