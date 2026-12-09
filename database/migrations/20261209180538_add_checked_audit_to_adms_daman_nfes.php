<?php

declare(strict_types=1);

use Phinx\Migration\AbstractMigration;

/**
 * Registrar QUEM conferiu a NF-e e QUANDO.
 *
 * NF-e conferidas antes desta migration ficam com os dois
 * campos vazios (a informação não existia).
 */
final class AddCheckedAuditToAdmsDamanNfes extends AbstractMigration
{
    public function up(): void
    {
        $table = $this->table('adms_daman_nfes');

        if (!$table->hasColumn('checked_by')) {
            $table->addColumn('checked_by', 'integer', [
                'null' => true,
                'signed' => false,
                'after' => 'is_checked',
                'comment' => 'Usuário que conferiu a NF-e',
            ]);
        }

        if (!$table->hasColumn('checked_at')) {
            $table->addColumn('checked_at', 'datetime', [
                'null' => true,
                'after' => 'checked_by',
                'comment' => 'Data e hora da conferência',
            ]);
        }

        $table->update();
    }


    public function down(): void
    {
        $table = $this->table('adms_daman_nfes');

        if ($table->hasColumn('checked_at')) {
            $table->removeColumn('checked_at');
        }

        if ($table->hasColumn('checked_by')) {
            $table->removeColumn('checked_by');
        }

        $table->update();
    }
}
