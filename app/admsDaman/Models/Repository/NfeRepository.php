<?php

namespace App\admsDaman\Models\Repository;

use App\admsDaman\Helpers\GenerateLog;
use App\admsDaman\Models\Services\DbConnection;
use PDO;
use PDOException;

/**
 * Repository responsável pelas operações
 * relacionadas às NF-e no banco de dados.
 */
class NfeRepository extends DbConnection
{

    /**
     * Listar as NF-e cadastradas.
     *
     * @return array
     */
    public function getAllNfes(): array
    {
        $conn = $this->getConnection();

        $sql = "
        SELECT
            nfe.id,
            nfe.nsu,
            nfe.access_key,
            nfe.nfe_number,
            nfe.series,
            nfe.issuer_cnpj,
            nfe.issuer_name,
            nfe.issue_date,
            nfe.total_value,
            nfe.status,
            nfe.cancelled_at,
            nfe.is_checked,
            nfe.xml_schema_name,
            nfe.xml_received_at,

            CASE
                WHEN nfe.xml_content IS NOT NULL
                THEN 1
                ELSE 0
            END AS has_xml,

            CASE
                WHEN EXISTS (
                    SELECT 1

                    FROM adms_daman_nfe_manifestations AS manifestation

                    WHERE
                        manifestation.adms_daman_nfe_id = nfe.id

                        AND manifestation.event_type = '210210'

                        AND manifestation.status = 'registered'
                )
                THEN 1
                ELSE 0
            END AS has_awareness,

            pd.id AS purchase_document_id

        FROM adms_daman_nfes AS nfe

        LEFT JOIN adms_daman_purchase_documents pd
        ON pd.adms_daman_nfe_id = nfe.id

        ORDER BY nfe.issue_date DESC, nfe.id DESC
    ";

        $stmt = $conn->prepare($sql);
        $stmt->execute();

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }


    /**
     * ============================================================
     * LISTAGEM COM FILTROS
     * ============================================================
     *
     * Filtros aceitos ($filters):
     *
     *   q          número, fornecedor, CNPJ ou chave de acesso
     *   date_from  emissão a partir de (Y-m-d)
     *   date_to    emissão até (Y-m-d)
     *   situation  uma das chaves de SITUATIONS
     */
    public const SITUATIONS = [
        'sem_xml' => 'Sem XML (ciência no prazo)',
        'ciencia_vencendo' => 'Ciência vence em até 3 dias',
        'aguardando_xml' => 'Ciência registrada, aguardando XML',
        'prazo_encerrado' => 'Prazo de ciência encerrado',
        'nao_lancada' => 'Sem lançamento no financeiro',
        'lancada' => 'Lançada no financeiro',
        'cancelada' => 'Cancelada pelo emissor',
    ];


    /**
     * Prazo de 10 dias da Ciência da Emissão, em SQL
     * (mesma regra de NfeDistributionService::awarenessDeadline).
     */
    private const SQL_AWARENESS_DEADLINE =
        "DATE_ADD(DATE(nfe.issue_date), INTERVAL 10 DAY)";

    private const SQL_HAS_AWARENESS = "
        EXISTS (
            SELECT 1
            FROM adms_daman_nfe_manifestations AS manifestation
            WHERE manifestation.adms_daman_nfe_id = nfe.id
              AND manifestation.event_type = '210210'
              AND manifestation.status = 'registered'
        )
    ";


    /**
     * Condição SQL de cada situação.
     */
    private function situationCondition(string $situation): ?string
    {
        $deadline = self::SQL_AWARENESS_DEADLINE;

        $hasAwareness = self::SQL_HAS_AWARENESS;

        $withoutXml = "nfe.status = 'authorized' AND nfe.xml_content IS NULL";

        return match ($situation) {
            'sem_xml' =>
                "({$withoutXml} AND NOT {$hasAwareness} AND {$deadline} >= CURDATE())",
            'ciencia_vencendo' =>
                "({$withoutXml} AND NOT {$hasAwareness} AND {$deadline} BETWEEN CURDATE() AND DATE_ADD(CURDATE(), INTERVAL 3 DAY))",
            'aguardando_xml' =>
                "({$withoutXml} AND {$hasAwareness})",
            'prazo_encerrado' =>
                "({$withoutXml} AND NOT {$hasAwareness} AND {$deadline} < CURDATE())",
            'nao_lancada' =>
                "(nfe.status = 'authorized' AND pd.id IS NULL)",
            'lancada' =>
                "(pd.id IS NOT NULL)",
            'cancelada' =>
                "(nfe.status = 'cancelled')",
            default => null,
        };
    }


    /**
     * WHERE e parâmetros dos filtros da listagem.
     *
     * @return array{0: string[], 1: array}
     */
    private function buildListConditions(?int $isChecked, array $filters): array
    {
        $conditions = [];

        $params = [];

        if ($isChecked !== null) {
            $conditions[] = 'nfe.is_checked = :is_checked';
            $params['is_checked'] = $isChecked;
        }


        /*
         * Busca única: o texto procura no nome do fornecedor;
         * os dígitos procuram no número, CNPJ e chave.
         */
        $query = trim((string) ($filters['q'] ?? ''));

        if ($query !== '') {

            $searchParts = ['nfe.issuer_name LIKE :q_text'];

            $params['q_text'] = '%' . $query . '%';

            $digits = preg_replace('/\D/', '', $query) ?? '';

            if ($digits !== '') {

                $searchParts[] = 'nfe.nfe_number = :q_number';
                $searchParts[] = 'nfe.issuer_cnpj LIKE :q_cnpj';
                $searchParts[] = 'nfe.access_key LIKE :q_key';

                $params['q_number'] = ltrim($digits, '0') !== '' ? ltrim($digits, '0') : '0';
                $params['q_cnpj'] = '%' . $digits . '%';
                $params['q_key'] = '%' . $digits . '%';
            }

            $conditions[] = '(' . implode(' OR ', $searchParts) . ')';
        }


        if (!empty($filters['date_from'])) {
            $conditions[] = 'nfe.issue_date >= :date_from';
            $params['date_from'] = $filters['date_from'] . ' 00:00:00';
        }

        if (!empty($filters['date_to'])) {
            $conditions[] = 'nfe.issue_date <= :date_to';
            $params['date_to'] = $filters['date_to'] . ' 23:59:59';
        }


        $situationCondition =
            $this->situationCondition((string) ($filters['situation'] ?? ''));

        if ($situationCondition !== null) {
            $conditions[] = $situationCondition;
        }

        return [$conditions, $params];
    }


    /**
     * Listar NF-e por situação de conferência, com filtros.
     *
     * @param int $isChecked 0 = pendente | 1 = conferida
     */
    public function getNfesByCheckedStatus(
        int $isChecked,
        int $page = 1,
        int $limitResult = 10,
        array $filters = []
    ): array {

        $page = max(1, $page);

        $limitResult = max(1, $limitResult);

        $offset = ($page - 1) * $limitResult;

        [$conditions, $params] = $this->buildListConditions($isChecked, $filters);

        $hasAwareness = self::SQL_HAS_AWARENESS;

        $deadline = self::SQL_AWARENESS_DEADLINE;

        $sql = "
            SELECT
                nfe.id,
                nfe.nsu,
                nfe.access_key,
                nfe.nfe_number,
                nfe.series,
                nfe.issuer_cnpj,
                nfe.issuer_name,
                nfe.issue_date,
                nfe.total_value,
                nfe.status,
                nfe.cancelled_at,
                nfe.is_checked,
                nfe.checked_at,
                checked_user.name AS checked_by_name,
                nfe.xml_schema_name,
                nfe.xml_received_at,

                CASE
                    WHEN nfe.xml_content IS NOT NULL
                    THEN 1
                    ELSE 0
                END AS has_xml,

                CASE
                    WHEN {$hasAwareness}
                    THEN 1
                    ELSE 0
                END AS has_awareness,

                {$deadline} AS awareness_deadline,

                pd.id AS purchase_document_id

            FROM adms_daman_nfes AS nfe

            LEFT JOIN adms_daman_purchase_documents AS pd
                ON pd.adms_daman_nfe_id = nfe.id

            LEFT JOIN adms_daman_users AS checked_user
                ON checked_user.id = nfe.checked_by

            WHERE " . implode(' AND ', $conditions) . "

            ORDER BY
                nfe.issue_date DESC,
                nfe.id DESC

            LIMIT :limit_result
            OFFSET :offset
        ";

        $stmt = $this->getConnection()->prepare($sql);

        foreach ($params as $key => $value) {
            $stmt->bindValue(
                ':' . $key,
                $value,
                is_int($value) ? PDO::PARAM_INT : PDO::PARAM_STR
            );
        }

        $stmt->bindValue(':limit_result', $limitResult, PDO::PARAM_INT);

        $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);

        $stmt->execute();

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }


    /**
     * Contar NF-e por situação de conferência, com filtros.
     *
     * @param int $isChecked 0 = pendente | 1 = conferida
     */
    public function countNfesByCheckedStatus(
        int $isChecked,
        array $filters = []
    ): int {

        [$conditions, $params] = $this->buildListConditions($isChecked, $filters);

        $sql = "
            SELECT COUNT(DISTINCT nfe.id)

            FROM adms_daman_nfes AS nfe

            LEFT JOIN adms_daman_purchase_documents AS pd
                ON pd.adms_daman_nfe_id = nfe.id

            WHERE " . implode(' AND ', $conditions);

        $stmt = $this->getConnection()->prepare($sql);

        foreach ($params as $key => $value) {
            $stmt->bindValue(
                ':' . $key,
                $value,
                is_int($value) ? PDO::PARAM_INT : PDO::PARAM_STR
            );
        }

        $stmt->execute();

        return (int) $stmt->fetchColumn();
    }


    /**
     * Contadores das situações que pedem ação (topo da tela).
     * Consideram todas as NF-e, sem os filtros da busca.
     *
     * @return array<string, int>
     */
    public function getSituationCounters(): array
    {
        $parts = [];

        foreach (['sem_xml', 'ciencia_vencendo', 'aguardando_xml', 'nao_lancada', 'cancelada'] as $situation) {
            $parts[] =
                'COALESCE(SUM(CASE WHEN ' . $this->situationCondition($situation)
                . " THEN 1 ELSE 0 END), 0) AS {$situation}";
        }

        $sql = "
            SELECT " . implode(",\n", $parts) . "
            FROM adms_daman_nfes AS nfe
            LEFT JOIN adms_daman_purchase_documents AS pd
                ON pd.adms_daman_nfe_id = nfe.id
        ";

        $row = $this->getConnection()->query($sql)->fetch(PDO::FETCH_ASSOC) ?: [];

        return array_map('intval', $row);
    }


    /**
     * Contar a quantidade total de NF-e cadastradas.
     *
     * Utilizado pela sincronização para distinguir
     * documentos DF-e processados de NF-e realmente novas.
     *
     * @return int
     */
    public function countNfes(): int
    {
        $conn = $this->getConnection();

        $sql = "
            SELECT COUNT(*)
            FROM adms_daman_nfes
        ";

        $stmt = $conn->prepare($sql);
        $stmt->execute();

        return (int) $stmt->fetchColumn();
    }

    /**
     * Recuperar os dados atuais de sincronização do CNPJ.
     *
     * @param string $cnpj
     * @return array|null
     */
    public function getSyncData(string $cnpj): ?array
    {
        $conn = $this->getConnection();

        $sql = "
            SELECT
                ult_nsu,
                max_nsu,
                last_cstat,
                last_message,
                last_sync_at
            FROM adms_daman_nfe_sync
            WHERE cnpj = :cnpj
            LIMIT 1
        ";

        $stmt = $conn->prepare($sql);

        $stmt->execute([
            ':cnpj' => $cnpj
        ]);

        $result = $stmt->fetch(PDO::FETCH_ASSOC);

        return $result ?: null;
    }

    /**
     * Atualizar os dados de sincronização do CNPJ.
     */
    public function updateSyncData(
        string $cnpj,
        string $ultNsu,
        string $maxNsu,
        ?string $cStat,
        ?string $message
    ): bool {
        $conn = $this->getConnection();

        $sql = "
        UPDATE adms_daman_nfe_sync
        SET
            ult_nsu = :ult_nsu,
            max_nsu = :max_nsu,
            last_cstat = :last_cstat,
            last_message = :last_message,
            last_sync_at = NOW()
        WHERE cnpj = :cnpj
    ";

        $stmt = $conn->prepare($sql);

        return $stmt->execute([
            ':ult_nsu' => $ultNsu,
            ':max_nsu' => $maxNsu,
            ':last_cstat' => $cStat,
            ':last_message' => $message,
            ':cnpj' => $cnpj,
        ]);
    }

    /**
     * Verificar se uma nova consulta à SEFAZ pode ser realizada.
     */
    public function canSynchronize(string $cnpj): bool
    {
        $conn = $this->getConnection();

        $sql = "
        SELECT
            CASE

                -- Nunca consultou.
                WHEN last_sync_at IS NULL THEN 1

                -- Ainda existem NSUs pendentes.
                WHEN last_cstat = '138'
                    AND ult_nsu <> max_nsu
                THEN 1

                -- Caso contrário, aguardar 1 hora.
                WHEN TIMESTAMPDIFF(
                    SECOND,
                    last_sync_at,
                    NOW()
                ) >= 3600
                THEN 1

                ELSE 0

            END AS can_sync

        FROM adms_daman_nfe_sync

        WHERE cnpj = :cnpj

        LIMIT 1
    ";

        $stmt = $conn->prepare($sql);

        $stmt->execute([
            ':cnpj' => $cnpj
        ]);

        $result = $stmt->fetch(PDO::FETCH_ASSOC);

        return isset($result['can_sync'])
            && (int) $result['can_sync'] === 1;
    }

    /**
     * Cadastrar uma NF-e localizada na distribuição DF-e.
     *
     * @param array $data Dados da NF-e
     * @return bool
     */
    public function createNfe(array $data): bool
    {
        $conn = $this->getConnection();

        $sql = "
        INSERT INTO adms_daman_nfes (
            nsu,
            access_key,
            nfe_number,
            series,
            issuer_cnpj,
            issuer_name,
            issue_date,
            total_value,
            schema_name,
            status
        ) VALUES (
            :nsu,
            :access_key,
            :nfe_number,
            :series,
            :issuer_cnpj,
            :issuer_name,
            :issue_date,
            :total_value,
            :schema_name,
            :status
        )
        ON DUPLICATE KEY UPDATE
            issuer_name = VALUES(issuer_name),
            issue_date = VALUES(issue_date),
            total_value = VALUES(total_value),
            status = VALUES(status)
    ";

        $stmt = $conn->prepare($sql);

        return $stmt->execute([
            ':nsu'          => $data['nsu'],
            ':access_key'   => $data['access_key'],
            ':nfe_number'   => $data['nfe_number'],
            ':series'       => $data['series'],
            ':issuer_cnpj'  => $data['issuer_cnpj'],
            ':issuer_name'  => $data['issuer_name'],
            ':issue_date'   => $data['issue_date'],
            ':total_value'  => $data['total_value'],
            ':schema_name'  => $data['schema_name'],
            ':status'       => $data['status'],
        ]);
    }

    /**
     * Marcar uma NF-e como conferida, registrando quem e quando.
     *
     * Só altera se ainda não estiver conferida (um segundo clique
     * não sobrescreve o autor da conferência).
     *
     * @param int $id ID da NF-e
     * @param int $userId Usuário que conferiu
     * @return bool true se a NF-e passou a conferida
     */
    public function markAsChecked(int $id, int $userId): bool
    {
        $conn = $this->getConnection();

        $sql = "
        UPDATE adms_daman_nfes
        SET
            is_checked = 1,
            checked_by = :checked_by,
            checked_at = NOW()
        WHERE id = :id
          AND is_checked = 0
    ";

        $stmt = $conn->prepare($sql);

        $stmt->execute([
            ':id' => $id,
            ':checked_by' => $userId,
        ]);

        return $stmt->rowCount() > 0;
    }

    /**
     * Marcar uma NF-e como não conferida.
     *
     * @param int $id ID da NF-e
     * @return bool
     */
    public function markAsUnchecked(int $id): bool
    {
        $conn = $this->getConnection();

        $sql = "
        UPDATE adms_daman_nfes
        SET
            is_checked = 0,
            checked_by = NULL,
            checked_at = NULL
        WHERE id = :id
    ";

        $stmt = $conn->prepare($sql);

        return $stmt->execute([
            ':id' => $id
        ]);
    }

    /**
     * Atualizar o status de uma NF-e pela chave de acesso.
     *
     * @param string $accessKey Chave de acesso da NF-e
     * @param string $status Novo status
     * @param string|null $cancelledAt Data/hora do cancelamento
     * @return bool
     */
    public function updateNfeStatus(
        string $accessKey,
        string $status,
        ?string $cancelledAt = null
    ): bool {
        $conn = $this->getConnection();

        $sql = "
        UPDATE adms_daman_nfes
        SET
            status = :status,
            cancelled_at = :cancelled_at
        WHERE access_key = :access_key
    ";

        $stmt = $conn->prepare($sql);

        return $stmt->execute([
            ':status' => $status,
            ':cancelled_at' => $cancelledAt,
            ':access_key' => $accessKey,
        ]);
    }

    /**
     * Recuperar uma NF-e pelo ID.
     *
     * @param int $id ID da NF-e
     * @return array|bool
     */
    public function getNfeById(int $id): array|bool
    {
        try {

            $sql = 'SELECT
                    id,
                    nsu,
                    access_key,
                    nfe_number,
                    series,
                    issuer_cnpj,
                    issuer_name,
                    issue_date,
                    total_value,
                    status,
                    cancelled_at,
                    is_checked,
                    xml_schema_name,
                    xml_received_at,
                    CASE
                        WHEN xml_content IS NOT NULL
                        THEN 1
                        ELSE 0
                    END AS has_xml
                FROM adms_daman_nfes
                WHERE id = :id
                LIMIT 1';

            $stmt = $this->getConnection()->prepare($sql);

            $stmt->bindValue(
                ':id',
                $id,
                PDO::PARAM_INT
            );

            $stmt->execute();

            return $stmt->fetch(PDO::FETCH_ASSOC);
        } catch (PDOException $err) {

            GenerateLog::generateLog(
                'error',
                'Erro ao recuperar NF-e.',
                [
                    'nfe_id' => $id,
                    'error' => $err->getMessage(),
                ]
            );

            throw $err;
        }
    }


    /**
     * Salvar o XML completo/protocolado de uma NF-e.
     *
     * A chave de acesso é a identidade fiscal da nota.
     * Se o resumo já existir, o mesmo registro é atualizado.
     * Se o XML completo chegar antes do resumo, o registro
     * também pode ser criado com os dados do próprio procNFe.
     *
     * Em registro já existente não sobrescrevemos status,
     * is_checked ou cancelled_at.
     */
    public function saveFullNfe(array $data): bool
    {
        try {

            $sql = "
                INSERT INTO adms_daman_nfes
                (
                    nsu,
                    access_key,
                    nfe_number,
                    series,
                    issuer_cnpj,
                    issuer_name,
                    issue_date,
                    total_value,
                    schema_name,
                    status,
                    xml_content,
                    xml_schema_name,
                    xml_received_at
                )
                VALUES
                (
                    :nsu,
                    :access_key,
                    :nfe_number,
                    :series,
                    :issuer_cnpj,
                    :issuer_name,
                    :issue_date,
                    :total_value,
                    :schema_name,
                    :status,
                    :xml_content,
                    :xml_schema_name,
                    NOW()
                )

                ON DUPLICATE KEY UPDATE

                    nfe_number =
                        VALUES(nfe_number),

                    series =
                        VALUES(series),

                    issuer_cnpj =
                        VALUES(issuer_cnpj),

                    issuer_name =
                        VALUES(issuer_name),

                    issue_date =
                        VALUES(issue_date),

                    total_value =
                        VALUES(total_value),

                    xml_content =
                        VALUES(xml_content),

                    xml_schema_name =
                        VALUES(xml_schema_name),

                    xml_received_at =
                        COALESCE(
                            xml_received_at,
                            NOW()
                        )
            ";


            $stmt =
                $this->getConnection()
                ->prepare($sql);


            return $stmt->execute([
                ':nsu' =>
                $data['nsu']
                    ?? null,

                ':access_key' =>
                $data['access_key'],

                ':nfe_number' =>
                $data['nfe_number']
                    ?? null,

                ':series' =>
                $data['series']
                    ?? null,

                ':issuer_cnpj' =>
                $data['issuer_cnpj']
                    ?? null,

                ':issuer_name' =>
                $data['issuer_name']
                    ?? null,

                ':issue_date' =>
                $data['issue_date']
                    ?? null,

                ':total_value' =>
                $data['total_value']
                    ?? null,

                ':schema_name' =>
                $data['xml_schema_name']
                    ?? null,

                ':status' =>
                $data['status']
                    ?? 'authorized',

                ':xml_content' =>
                $data['xml_content'],

                ':xml_schema_name' =>
                $data['xml_schema_name']
                    ?? null,
            ]);
        } catch (PDOException $err) {

            GenerateLog::generateLog(
                'error',
                'Erro ao salvar XML completo da NF-e.',
                [
                    'access_key' =>
                    $data['access_key']
                        ?? null,

                    'nsu' =>
                    $data['nsu']
                        ?? null,

                    'error' =>
                    $err->getMessage(),
                ]
            );


            throw $err;
        }
    }


    /**
     * Recuperar somente o XML completo de uma NF-e.
     *
     * Esta consulta fica separada de getNfeById()
     * para não carregar LONGTEXT nas telas comuns.
     */
    public function getNfeXmlById(
        int $id
    ): array|bool {

        try {

            $sql = "
                SELECT
                    id,
                    access_key,
                    nfe_number,
                    xml_content,
                    xml_schema_name,
                    xml_received_at

                FROM
                    adms_daman_nfes

                WHERE
                    id = :id

                LIMIT 1
            ";


            $stmt =
                $this->getConnection()
                ->prepare($sql);


            $stmt->bindValue(
                ':id',
                $id,
                PDO::PARAM_INT
            );


            $stmt->execute();


            return $stmt->fetch(
                PDO::FETCH_ASSOC
            );
        } catch (PDOException $err) {

            GenerateLog::generateLog(
                'error',
                'Erro ao recuperar XML da NF-e.',
                [
                    'nfe_id' =>
                    $id,

                    'error' =>
                    $err->getMessage(),
                ]
            );


            throw $err;
        }
    }

    /**
     * Salvar uma manifestação do destinatário.
     *
     * A combinação NF-e + tipo do evento é única.
     * Caso já exista, os dados retornados pela SEFAZ
     * são atualizados.
     *
     * @param int $nfeId
     * @param array $data
     * @return bool
     */
    public function saveManifestation(
        int $nfeId,
        array $data
    ): bool {

        try {

            $sql = "
            INSERT INTO adms_daman_nfe_manifestations
            (
                adms_daman_nfe_id,
                event_type,
                status,
                cstat,
                message,
                protocol,
                registered_at,
                created_at,
                updated_at
            )
            VALUES
            (
                :adms_daman_nfe_id,
                :event_type,
                :status,
                :cstat,
                :message,
                :protocol,
                :registered_at,
                NOW(),
                NOW()
            )

            ON DUPLICATE KEY UPDATE

                status =
                    VALUES(status),

                cstat =
                    VALUES(cstat),

                message =
                    VALUES(message),

                protocol =
                    COALESCE(
                        VALUES(protocol),
                        protocol
                    ),

                registered_at =
                    COALESCE(
                        VALUES(registered_at),
                        registered_at
                    ),

                updated_at =
                    NOW()
        ";


            $stmt =
                $this->getConnection()
                ->prepare($sql);


            return $stmt->execute([
                ':adms_daman_nfe_id' =>
                $nfeId,

                ':event_type' =>
                $data['event_type'],

                ':status' =>
                $data['status']
                    ?? 'registered',

                ':cstat' =>
                $data['cstat']
                    ?? null,

                ':message' =>
                $data['message']
                    ?? null,

                ':protocol' =>
                $data['protocol']
                    ?? null,

                ':registered_at' =>
                $data['registered_at']
                    ?? null,
            ]);
        } catch (PDOException $err) {

            GenerateLog::generateLog(
                'error',
                'Erro ao salvar manifestação da NF-e.',
                [
                    'nfe_id' => $nfeId,
                    'event_type' =>
                    $data['event_type']
                        ?? null,
                    'error' =>
                    $err->getMessage(),
                ]
            );


            throw $err;
        }
    }


    /**
     * ============================================================
     * NF-e CANCELADAS QUE JÁ TÊM LANÇAMENTO NO FINANCEIRO
     * ============================================================
     *
     * A SEFAZ informa o cancelamento (evento 110111) e a NF-e é
     * marcada como 'cancelled'. Se ela já foi lançada no contas a
     * pagar, as parcelas continuariam sendo pagas sem aviso.
     *
     * Retorna as que ainda pedem uma decisão: o lançamento existe
     * e há parcela não quitada / não renegociada, ou já houve
     * pagamento (precisa ser tratado com o fornecedor).
     *
     * @param int|null $purchaseDocumentId Filtrar um lançamento
     */
    public function getCancelledWithPurchaseDocument(
        ?int $purchaseDocumentId = null
    ): array {

        $sql = "
            SELECT
                nfe.id AS nfe_id,
                nfe.nfe_number,
                nfe.issuer_name,
                nfe.issuer_cnpj,
                nfe.total_value,
                nfe.cancelled_at,

                pd.id AS purchase_document_id,

                (
                    SELECT COUNT(*)
                    FROM adms_daman_purchase_installments AS pi
                    WHERE pi.adms_daman_purchase_document_id = pd.id
                      AND pi.status NOT IN ('OK', 'RN')
                ) AS open_installments,

                (
                    SELECT COALESCE(SUM(payment.principal_amount), 0)
                    FROM adms_daman_purchase_installment_payments AS payment
                    INNER JOIN adms_daman_purchase_installments AS paid_pi
                        ON paid_pi.id = payment.adms_daman_purchase_installment_id
                    WHERE paid_pi.adms_daman_purchase_document_id = pd.id
                      AND payment.status = 'active'
                ) AS paid_amount

            FROM adms_daman_nfes AS nfe

            INNER JOIN adms_daman_purchase_documents AS pd
                ON pd.adms_daman_nfe_id = nfe.id

            WHERE
                nfe.status = 'cancelled'
                " . ($purchaseDocumentId !== null ? 'AND pd.id = :purchase_document_id' : '') . "

            ORDER BY
                nfe.cancelled_at DESC,
                nfe.id DESC
        ";

        $stmt =
            $this->getConnection()
                ->prepare($sql);

        if ($purchaseDocumentId !== null) {
            $stmt->bindValue(
                ':purchase_document_id',
                $purchaseDocumentId,
                PDO::PARAM_INT
            );
        }

        $stmt->execute();

        /*
         * Fica na lista enquanto houver parcela em aberto ou
         * dinheiro pago a tratar.
         */
        return array_values(
            array_filter(
                $stmt->fetchAll(PDO::FETCH_ASSOC),
                static fn(array $row): bool =>
                    (int) $row['open_installments'] > 0
                    || (float) $row['paid_amount'] > 0
            )
        );
    }


    /**
     * NF-e vinculada a uma parcela do contas a pagar (se houver).
     *
     * Usado para bloquear baixa de parcela de NF-e cancelada.
     */
    public function getNfeByInstallmentId(
        int $installmentId
    ): ?array {

        $stmt =
            $this->getConnection()
                ->prepare("
                    SELECT
                        nfe.id,
                        nfe.nfe_number,
                        nfe.status,
                        nfe.cancelled_at
                    FROM adms_daman_purchase_installments AS pi
                    INNER JOIN adms_daman_purchase_documents AS pd
                        ON pd.id = pi.adms_daman_purchase_document_id
                    INNER JOIN adms_daman_nfes AS nfe
                        ON nfe.id = pd.adms_daman_nfe_id
                    WHERE pi.id = :installment_id
                    LIMIT 1
                ");

        $stmt->execute([
            ':installment_id' => $installmentId,
        ]);

        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        return $row ?: null;
    }
}
