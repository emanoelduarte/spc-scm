<?php

declare(strict_types=1);

use Phinx\Migration\AbstractMigration;

final class CreateAdmsDamanDigitalCertificatesTable extends AbstractMigration
{
    /**
     * Certificados digitais A1 (e-CNPJ) da empresa.
     *
     * - O arquivo PFX é guardado CRIPTOGRAFADO (AES-256-GCM com a
     *   APP_KEY do .env). Nunca em texto puro, nunca em pasta pública.
     * - A senha original digitada pelo usuário NÃO é guardada: o
     *   sistema regrava o certificado com uma senha interna aleatória,
     *   que também fica criptografada.
     * - Apenas um certificado fica ativo. Ao substituir, o anterior é
     *   desativado e o conteúdo dele é APAGADO (ficam só os dados de
     *   identificação, para histórico).
     */
    public function up(): void
    {
        if ($this->hasTable('adms_daman_digital_certificates')) {
            return;
        }

        $this->table('adms_daman_digital_certificates')

            // Identificação (vem do próprio certificado)
            ->addColumn('cnpj', 'string', ['limit' => 14])
            ->addColumn('holder_name', 'string', ['limit' => 255])
            ->addColumn('issuer_name', 'string', ['limit' => 255, 'null' => true])
            ->addColumn('serial_number', 'string', ['limit' => 128, 'null' => true])
            ->addColumn('fingerprint_sha256', 'string', ['limit' => 64])
            ->addColumn('valid_from', 'datetime')
            ->addColumn('valid_to', 'datetime')

            // Configuração SEFAZ ligada a este certificado
            ->addColumn('uf', 'string', ['limit' => 2])

            // Conteúdo criptografado (NULL depois de substituído)
            ->addColumn('pfx_encrypted', 'text', [
                'null' => true,
                'limit' => \Phinx\Db\Adapter\MysqlAdapter::TEXT_MEDIUM,
            ])
            ->addColumn('password_encrypted', 'text', ['null' => true])

            // O arquivo original estava no formato antigo e foi convertido
            ->addColumn('was_converted', 'boolean', ['default' => false])

            ->addColumn('is_active', 'boolean', ['default' => false])

            ->addColumn('created_by', 'integer', ['null' => true, 'signed' => false])
            ->addColumn('created_at', 'datetime', ['default' => 'CURRENT_TIMESTAMP'])
            ->addColumn('deactivated_by', 'integer', ['null' => true, 'signed' => false])
            ->addColumn('deactivated_at', 'datetime', ['null' => true])

            ->addIndex(['is_active'])
            ->addIndex(['cnpj'])
            ->addIndex(['valid_to'])

            ->create();
    }


    public function down(): void
    {
        if ($this->hasTable('adms_daman_digital_certificates')) {
            $this->table('adms_daman_digital_certificates')->drop()->save();
        }
    }
}
