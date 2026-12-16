<?php

declare(strict_types=1);

use Phinx\Migration\AbstractMigration;

/**
 * PDF assinado digitalmente de cada compra (OC).
 *
 * O PDF é assinado UMA vez, na aprovação, com o certificado da empresa
 * (o mesmo do módulo de NF-e), e o arquivo fica guardado em storage/
 * (bloqueado para acesso pela URL). O "Gerar PDF" passa a entregar
 * exatamente esse arquivo: documento assinado não pode ser regerado.
 *
 * file_hash (SHA-256) permite conferir depois que o arquivo não foi trocado.
 */
final class CreateAdmsDamanPurchasingSignaturesTable extends AbstractMigration
{
    public function up(): void
    {
        if ($this->hasTable('adms_daman_purchasing_signatures')) {
            return;
        }

        $this->table('adms_daman_purchasing_signatures')
            ->addColumn('adms_daman_purchasing_id', 'integer', ['signed' => false, 'null' => false])
            ->addColumn('file_path', 'string', ['limit' => 255, 'null' => false, 'comment' => 'Caminho relativo à raiz do sistema'])
            ->addColumn('file_hash', 'string', ['limit' => 64, 'null' => false, 'comment' => 'SHA-256 do PDF assinado'])
            ->addColumn('signed_by', 'integer', ['signed' => false, 'null' => false, 'comment' => 'Usuário que aprovou e confirmou com a senha'])
            ->addColumn('signed_at', 'datetime', ['null' => false])
            ->addColumn('certificate_cnpj', 'string', ['limit' => 14, 'null' => false])
            ->addColumn('certificate_holder', 'string', ['limit' => 255, 'null' => false])
            ->addColumn('created_at', 'timestamp', ['default' => 'CURRENT_TIMESTAMP'])
            ->addIndex(['adms_daman_purchasing_id'], ['unique' => true, 'name' => 'uq_purchasing_signature'])
            ->addForeignKey('adms_daman_purchasing_id', 'adms_daman_purchasings', 'id', ['delete' => 'CASCADE', 'update' => 'CASCADE'])
            ->create();
    }

    public function down(): void
    {
        if ($this->hasTable('adms_daman_purchasing_signatures')) {
            $this->table('adms_daman_purchasing_signatures')->drop()->save();
        }
    }
}
