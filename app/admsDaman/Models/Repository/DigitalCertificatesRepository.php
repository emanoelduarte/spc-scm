<?php

declare(strict_types=1);

namespace App\admsDaman\Models\Repository;

use App\admsDaman\Helpers\GenerateLog;
use App\admsDaman\Models\Services\DbConnection;
use PDO;
use Throwable;

/**
 * Certificados digitais A1 da empresa.
 *
 * Este repository só lida com o banco. Ler, validar e
 * criptografar o certificado é papel do
 * DigitalCertificateService.
 */
class DigitalCertificatesRepository extends DbConnection
{
    /**
     * Certificado ativo, COM o conteúdo criptografado.
     * Uso interno (comunicação com a SEFAZ).
     */
    public function getActiveWithSecrets(): ?array
    {
        $stmt = $this->getConnection()->query("
            SELECT *
            FROM adms_daman_digital_certificates
            WHERE is_active = 1
            ORDER BY id DESC
            LIMIT 1
        ");

        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        return $row ?: null;
    }


    /**
     * Certificado ativo SEM o conteúdo criptografado.
     * Uso em telas e alertas.
     */
    public function getActiveSummary(): ?array
    {
        $stmt = $this->getConnection()->query("
            SELECT " . $this->summaryColumns() . "
            FROM adms_daman_digital_certificates
                AS certificate
            LEFT JOIN adms_daman_users
                AS user
                ON user.id = certificate.created_by
            WHERE certificate.is_active = 1
            ORDER BY certificate.id DESC
            LIMIT 1
        ");

        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        return $row ?: null;
    }


    /**
     * Histórico (sem conteúdo criptografado).
     */
    public function getHistory(int $limit = 20): array
    {
        $stmt = $this->getConnection()->prepare("
            SELECT " . $this->summaryColumns() . "
            FROM adms_daman_digital_certificates
                AS certificate
            LEFT JOIN adms_daman_users
                AS user
                ON user.id = certificate.created_by
            ORDER BY certificate.id DESC
            LIMIT :limit_result
        ");

        $stmt->bindValue(':limit_result', $limit, PDO::PARAM_INT);

        $stmt->execute();

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }


    /**
     * Gravar o novo certificado como ATIVO e desativar o anterior,
     * apagando o conteúdo dele. Tudo numa transação: ou troca tudo,
     * ou nada muda (a SEFAZ nunca fica sem certificado no meio).
     *
     * Também garante a linha de controle de sincronização da NF-e
     * (adms_daman_nfe_sync) para o CNPJ, que antes era criada à mão.
     */
    public function activateNew(array $data, int $userId): int
    {
        $connection = $this->getConnection();

        try {
            $connection->beginTransaction();


            $connection->prepare("
                UPDATE adms_daman_digital_certificates
                SET
                    is_active = 0,
                    pfx_encrypted = NULL,
                    password_encrypted = NULL,
                    deactivated_by = :user_id,
                    deactivated_at = NOW()
                WHERE is_active = 1
            ")->execute([
                ':user_id' => $userId,
            ]);


            $connection->prepare("
                INSERT INTO adms_daman_digital_certificates (
                    cnpj,
                    holder_name,
                    issuer_name,
                    serial_number,
                    fingerprint_sha256,
                    valid_from,
                    valid_to,
                    uf,
                    pfx_encrypted,
                    password_encrypted,
                    was_converted,
                    is_active,
                    created_by,
                    created_at
                ) VALUES (
                    :cnpj,
                    :holder_name,
                    :issuer_name,
                    :serial_number,
                    :fingerprint_sha256,
                    :valid_from,
                    :valid_to,
                    :uf,
                    :pfx_encrypted,
                    :password_encrypted,
                    :was_converted,
                    1,
                    :created_by,
                    NOW()
                )
            ")->execute([
                ':cnpj' => $data['cnpj'],
                ':holder_name' => $data['holder_name'],
                ':issuer_name' => $data['issuer_name'],
                ':serial_number' => $data['serial_number'],
                ':fingerprint_sha256' => $data['fingerprint_sha256'],
                ':valid_from' => $data['valid_from'],
                ':valid_to' => $data['valid_to'],
                ':uf' => $data['uf'],
                ':pfx_encrypted' => $data['pfx_encrypted'],
                ':password_encrypted' => $data['password_encrypted'],
                ':was_converted' => $data['was_converted'] ? 1 : 0,
                ':created_by' => $userId,
            ]);

            $certificateId = (int) $connection->lastInsertId();


            /*
             * Controle de NSU da SEFAZ: cria se não existir.
             * Se já existir (renovação), mantém o último NSU,
             * para não baixar tudo de novo.
             */
            $exists = $connection->prepare("
                SELECT 1
                FROM adms_daman_nfe_sync
                WHERE cnpj = :cnpj
                LIMIT 1
            ");

            $exists->execute([':cnpj' => $data['cnpj']]);

            if (!$exists->fetchColumn()) {

                /*
                 * ult_nsu / max_nsu ficam com o padrão da tabela
                 * (000000000000000): começa do início.
                 */
                $connection->prepare("
                    INSERT INTO adms_daman_nfe_sync (
                        cnpj
                    ) VALUES (
                        :cnpj
                    )
                ")->execute([
                    ':cnpj' => $data['cnpj'],
                ]);
            }


            $connection->commit();

            return $certificateId;

        } catch (Throwable $exception) {

            if ($connection->inTransaction()) {
                $connection->rollBack();
            }

            GenerateLog::generateLog(
                'error',
                'Falha ao ativar certificado digital.',
                [
                    // Nunca registrar conteúdo nem senha no log.
                    'cnpj' => $data['cnpj'] ?? null,
                    'fingerprint' => $data['fingerprint_sha256'] ?? null,
                    'error' => $exception->getMessage(),
                ]
            );

            throw $exception;
        }
    }


    private function summaryColumns(): string
    {
        return "
            certificate.id,
            certificate.cnpj,
            certificate.holder_name,
            certificate.issuer_name,
            certificate.serial_number,
            certificate.fingerprint_sha256,
            certificate.valid_from,
            certificate.valid_to,
            certificate.uf,
            certificate.was_converted,
            certificate.is_active,
            certificate.created_at,
            certificate.deactivated_at,
            user.name AS created_by_name
        ";
    }
}
