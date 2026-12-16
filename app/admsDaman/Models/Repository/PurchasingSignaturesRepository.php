<?php

namespace App\admsDaman\Models\Repository;

use App\admsDaman\Models\Services\DbConnection;
use PDO;

/**
 * Registro do PDF assinado de cada compra (OC).
 */
class PurchasingSignaturesRepository extends DbConnection
{
    /**
     * Assinatura de uma compra, com o nome de quem assinou.
     */
    public function findByPurchasingId(int $purchasingId): ?array
    {
        $stmt = $this->getConnection()->prepare(
            'SELECT sig.*, adu.name AS signed_by_name
             FROM adms_daman_purchasing_signatures AS sig
             INNER JOIN adms_daman_users AS adu ON adu.id = sig.signed_by
             WHERE sig.adms_daman_purchasing_id = :purchasing_id
             LIMIT 1'
        );
        $stmt->bindValue(':purchasing_id', $purchasingId, PDO::PARAM_INT);
        $stmt->execute();

        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        return $row ?: null;
    }

    public function create(array $data): bool
    {
        $stmt = $this->getConnection()->prepare(
            'INSERT INTO adms_daman_purchasing_signatures
                (adms_daman_purchasing_id, file_path, file_hash, signed_by, signed_at, certificate_cnpj, certificate_holder)
             VALUES
                (:purchasing_id, :file_path, :file_hash, :signed_by, :signed_at, :certificate_cnpj, :certificate_holder)'
        );

        $stmt->bindValue(':purchasing_id', (int) $data['purchasing_id'], PDO::PARAM_INT);
        $stmt->bindValue(':file_path', $data['file_path']);
        $stmt->bindValue(':file_hash', $data['file_hash']);
        $stmt->bindValue(':signed_by', (int) $data['signed_by'], PDO::PARAM_INT);
        $stmt->bindValue(':signed_at', $data['signed_at']);
        $stmt->bindValue(':certificate_cnpj', $data['certificate_cnpj']);
        $stmt->bindValue(':certificate_holder', $data['certificate_holder']);

        return $stmt->execute();
    }
}
