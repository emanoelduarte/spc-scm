<?php

namespace App\admsDaman\Models\Repository;

use App\admsDaman\Helpers\GenerateLog;
use App\admsDaman\Helpers\NormalizeDecimal;
use App\admsDaman\Models\Services\DbConnection;
use DateTime;
use Exception;
use PDO;

class OrdersRepository extends DbConnection
{
    /**
     * Status que nunca contam como "atrasado": o material já chegou
     * ou o pedido foi encerrado.
     *   5 ENTREGE · 7 LOCADO (equipamento já na obra) · 8 DEVOLVIDO
     *   9 DEV. PARCIAL (equipamento já veio) · 10 CANCELADO
     */
    public const NOT_LATE_STATUS_IDS = [5, 7, 8, 9, 10];

    /**
     * Condição SQL de "pedido atrasado": previsão de recebimento já passou
     * e o status ainda não indica recebimento/encerramento.
     */
    private static function lateCondition(): string
    {
        return '(DATE(ado.expected_receipt_date) < CURDATE()
            AND ado.adms_daman_acquisition_status_id NOT IN (' . implode(', ', self::NOT_LATE_STATUS_IDS) . '))';
    }


    /**
     * Montar as condições utilizadas na listagem e
     * na contagem dos pedidos.
     *
     * $accessibleProjectIds:
     *
     * null
     *     Usuário possui acesso global.
     *
     * []
     *     Usuário não possui acesso a nenhuma obra.
     *
     * [1, 5, 8]
     *     Usuário pode acessar somente essas obras.
     */
    private function buildOrderConditions(
        ?array $filters = [],
        ?array $accessibleProjectIds = null
    ): array {

        $conditions = [];
        $params = [];

        $filters = $filters ?? [];


        /*
        * =====================================================
        * ACESSO POR OBRA
        * =====================================================
        */
        if ($accessibleProjectIds !== null) {

            /*
            * Usuário comum sem nenhuma obra vinculada.
            *
            * A condição sempre falsa garante que nenhum
            * pedido seja recuperado.
            */
            if (empty($accessibleProjectIds)) {

                $conditions[] = '1 = 0';
            } else {

                $projectPlaceholders = [];

                foreach (
                    array_values($accessibleProjectIds)
                    as $index => $projectId
                ) {

                    $paramName =
                        "access_project_{$index}";

                    $projectPlaceholders[] =
                        ":{$paramName}";

                    $params[$paramName] =
                        (int) $projectId;
                }


                $conditions[] =
                    'ado.adms_daman_project_id IN (' .
                    implode(
                        ', ',
                        $projectPlaceholders
                    ) .
                    ')';
            }
        }


        /*
        * =====================================================
        * FILTROS DA TELA
        * =====================================================
        */
        $map = [
            'order_number'
            => 'ado.id',

            'adms_daman_project_id'
            => 'ado.adms_daman_project_id',

            'adms_daman_acquisition_status_id'
            => 'ado.adms_daman_acquisition_status_id',

            'adms_daman_category_id'
            => 'ado.adms_daman_category_id',

            'adms_daman_acquisition_types_id'
            => 'ado.adms_daman_acquisition_types_id',
        ];


        foreach ($map as $field => $column) {

            if (!empty($filters[$field])) {

                $conditions[] =
                    "{$column} = :{$field}";

                $params[$field] =
                    (int) $filters[$field];
            }
        }


        /*
        * =====================================================
        * INTERVALO DE DATAS
        * =====================================================
        */
        if (!empty($filters['data_inicio'])) {

            $conditions[] =
                'ado.created_at >= :data_inicio';

            $params['data_inicio'] =
                $filters['data_inicio']
                . ' 00:00:00';
        }


        if (!empty($filters['data_fim'])) {

            $conditions[] =
                'ado.created_at <= :data_fim';

            $params['data_fim'] =
                $filters['data_fim']
                . ' 23:59:59';
        }


        /*
        * =====================================================
        * PESQUISA PELOS ITENS DO PEDIDO
        * =====================================================
        */
        if (!empty($filters['description'])) {

            $conditions[] = "
            EXISTS (
                SELECT 1
                FROM adms_daman_order_items AS aoi
                WHERE
                    aoi.adms_daman_order_id = ado.id
                    AND
                    aoi.description LIKE :description
            )
        ";

            $params['description'] =
                '%' . $filters['description'] . '%';
        }

        // Filtrar pedidos que estão no status atual há mais de determinada quantidade de dias
        if (!empty($filters['status_older_than_days'])) {
            $days = max(1, (int) $filters['status_older_than_days']);

            $conditions[] = "COALESCE(ado.status_date, ado.created_at) < DATE_SUB(NOW(), INTERVAL {$days} DAY)";
        }

        // Somente pedidos atrasados (previsão vencida e ainda não recebidos)
        if (!empty($filters['late_only'])) {
            $conditions[] = self::lateCondition();
        }

        // Filtrar locações ativas com informações obrigatórias incompletas
        if (!empty($filters['rental_incomplete'])) {
                $conditions[] = "ado.adms_daman_acquisition_status_id IN (7, 9)";

                $conditions[] = "(
                    ado.adms_daman_supplier_id IS NULL
                    OR ado.adms_daman_supplier_id = 0
                    OR ado.rental_contract IS NULL
                    OR TRIM(ado.rental_contract) = ''
                )";
        }


        $where =
            !empty($conditions)
            ? 'WHERE ' . implode(
                ' AND ',
                $conditions
            )
            : '';


        return [
            'where' => $where,
            'params' => $params,
        ];
    }
    /**
     * Recuperar todos os pedidos com paginação respeitando os filtros e as obras acessíveis ao usuário.
     *
     * Este método retorna uma lista de pedidos da tabela `adms_daman_orders`, com suporte à paginação.
     *
     * @param int $page Número da página para recuperação de pedidos (começa do 1).
     * @param int $limitResult Número máximo de resultados por página.
     * @return array Lista de pedidos recuperados do banco de dados.
     */
    public function getAllOrders(int $page = 1, int $limitResult = 10, ?array $filters = [], ?array $accessibleProjectIds = null): array
    {
        $offset = max(0, ($page - 1) * $limitResult);

        $queryData =
            $this->buildOrderConditions(
                $filters,
                $accessibleProjectIds
            );


        $where =
            $queryData['where'];

        $params =
            $queryData['params'];

        $late = self::lateCondition();
        $notLateIds = implode(', ', self::NOT_LATE_STATUS_IDS);

        $sql = "SELECT 
                    ado.id AS pedido_id, 
                    ado.adms_daman_acquisition_types_id, 
                    ado.adms_daman_project_id, 
                    ado.adms_daman_acquisition_status_id, 
                    ado.created_at,
                    ado.expected_receipt_date,

                    -- Dias de atraso (0 = em dia) e se vence hoje
                    CASE WHEN {$late}
                        THEN DATEDIFF(CURDATE(), DATE(ado.expected_receipt_date))
                        ELSE 0
                    END AS days_late,

                    CASE WHEN DATE(ado.expected_receipt_date) = CURDATE()
                        AND ado.adms_daman_acquisition_status_id NOT IN ({$notLateIds})
                        THEN 1 ELSE 0
                    END AS due_today,

                    adp.name AS project_name,

                    ados.id AS status_id,
                    ados.name AS status_name,

                    adot.name AS name_tape,

                    adc.name AS category_name, 
                    adc.id AS categoria_id

                FROM adms_daman_orders AS ado
                INNER JOIN adms_daman_projects AS adp ON adp.id = ado.adms_daman_project_id
                INNER JOIN adms_daman_acquisition_status AS ados ON ados.id = ado.adms_daman_acquisition_status_id
                INNER JOIN adms_daman_acquisition_types AS adot ON adot.id=ado.adms_daman_acquisition_types_id
                INNER JOIN adms_daman_categories AS adc ON adc.id=ado.adms_daman_category_id
                {$where}
                ORDER BY pedido_id DESC
                LIMIT :limit OFFSET :offset
            ";

        $stmt = $this->getConnection()->prepare($sql);

        foreach ($params as $key => $value) {
            $stmt->bindValue(":{$key}", $value, is_int($value) ? PDO::PARAM_INT : PDO::PARAM_STR);
        }

        $stmt->bindValue(':limit', $limitResult, PDO::PARAM_INT);
        $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);

        $stmt->execute();

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Recuperar a quantidade total de pedidos para paginação utilizando exatamente as mesmas regras da listagem.
     *
     * Este método retorna a quantidade total de pedidos na tabela `adms_daman_orders`, útil para a paginação.
     *
     * @return int Quantidade total de pedidos encontrados no banco de dados.
     */
    public function getAmountOrders(?array $filters = [], ?array $accessibleProjectIds = null): int
    {
        $queryData =
            $this->buildOrderConditions(
                $filters,
                $accessibleProjectIds
            );

        $where =
            $queryData['where'];

        $params =
            $queryData['params'];

        $sql = "SELECT COUNT(ado.id) AS amount_records
            FROM adms_daman_orders AS ado
            {$where}";

        $stmt = $this->getConnection()->prepare($sql);

        foreach ($params as $key => $value) {
            $stmt->bindValue(":{$key}", $value, is_int($value) ? PDO::PARAM_INT : PDO::PARAM_STR);
        }

        $stmt->execute();

        return ($stmt->fetch(PDO::FETCH_ASSOC)['amount_records'] ?? 0);
    }

    /**
     * Sugestões para o campo "descrição" dos itens.
     *
     * As descrições já usadas em pedidos, das mais usadas para as menos,
     * com quantas vezes foram usadas e a unidade da última vez. Ajuda a
     * padronizar os nomes ("CIMENTO CP-II 50KG" sempre igual), o que
     * depois permite comparar preços do mesmo item.
     *
     * @return array [['description' => ..., 'uses' => 14, 'unit_id' => 1, 'unit_name' => 'Un'], ...]
     */
    public function getItemDescriptionSuggestions(int $limit = 500): array
    {
        $limit = max(1, min(2000, $limit));

        // Unidade da última vez: o item mais recente de cada descrição
        $sql = "SELECT grouped.description, grouped.uses, last_item.adms_daman_measurement_units_id AS unit_id, admu.name AS unit_name
            FROM (
                SELECT UPPER(TRIM(description)) AS description, COUNT(*) AS uses, MAX(id) AS last_id
                FROM adms_daman_order_items
                WHERE TRIM(description) <> ''
                GROUP BY UPPER(TRIM(description))
                ORDER BY uses DESC, last_id DESC
                LIMIT {$limit}
            ) AS grouped
            INNER JOIN adms_daman_order_items AS last_item ON last_item.id = grouped.last_id
            LEFT JOIN adms_daman_measurement_units AS admu ON admu.id = last_item.adms_daman_measurement_units_id
            ORDER BY grouped.description ASC";

        $stmt = $this->getConnection()->prepare($sql);
        $stmt->execute();

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Quantidade de pedidos atrasados nas obras do usuário
     * (aviso no topo da listagem, independente dos filtros aplicados).
     */
    public function countLateOrders(?array $accessibleProjectIds = null): int
    {
        $queryData = $this->buildOrderConditions(['late_only' => 1], $accessibleProjectIds);

        $stmt = $this->getConnection()->prepare(
            "SELECT COUNT(ado.id) FROM adms_daman_orders AS ado {$queryData['where']}"
        );

        foreach ($queryData['params'] as $key => $value) {
            $stmt->bindValue(":{$key}", $value, is_int($value) ? PDO::PARAM_INT : PDO::PARAM_STR);
        }

        $stmt->execute();

        return (int) $stmt->fetchColumn();
    }

    /**
     * Recuperar um pedido específico com seus respectivos itens
     * 
     * @return array|bool Pedido recuperado do banco de dados
     */
    public function getOrder(int $orderId): array|bool
    {
        try {
            // Consultar pedido e itens de compra
            $order = 'SELECT ado.id, ado.adms_daman_supplier_id, ado.adms_daman_acquisition_types_id, ado.adms_daman_category_id, ado.adms_daman_user_id, 
                ado.adms_daman_project_id, ado.service, ado.expected_receipt_date, ado.observation, ado.adms_daman_acquisition_status_id, ado.status_date, ado.created_at, ado.updated_at, ado.rental_contract, ado.rental_period,

                adot.id AS oder_type_id, adot.name AS order_name_type,
                adc.name AS category_name,
                adu.name AS usr_name,
                adp.name AS project_name, adp.address AS project_adrress, adp.id AS order_project_id,
                ados.id AS order_status_id,
                ads.trade_name AS supplier_name,
                ados.name AS order_status

                FROM adms_daman_orders AS ado
                INNER JOIN adms_daman_acquisition_types AS adot ON adot.id=ado.adms_daman_acquisition_types_id
                INNER JOIN adms_daman_categories AS adc ON adc.id=ado.adms_daman_category_id
                INNER JOIN adms_daman_users AS adu ON adu.id=ado.adms_daman_user_id
                INNER JOIN adms_daman_projects AS adp ON adp.id=ado.adms_daman_project_id
                LEFT JOIN adms_daman_suppliers AS ads ON ads.id = ado.adms_daman_supplier_id
                INNER JOIN adms_daman_acquisition_status AS ados ON ados.id=ado.adms_daman_acquisition_status_id
                WHERE ado.id = :id';

            $stmt_order = $this->getConnection()->prepare($order);
            $stmt_order->bindValue(':id', $orderId, PDO::PARAM_INT);

            $stmt_order->execute();

            return $stmt_order->fetch(PDO::FETCH_ASSOC);
        } catch (Exception $err) {
            GenerateLog::generateLog("error", "Pedido não encontrado", ['id' => (int) $orderId, 'error' => $err->getMessage()]);
            die("Pedido não encontrado" . $err->getMessage());
        }
        return false;
    }

    /**
     * Pedidos para "Copiar de pedido anterior" (tela de cadastro).
     *
     * Traz os pedidos mais recentes já com os itens, para a pessoa
     * escolher vendo o conteúdo, sem abrir pedido por pedido.
     *
     * @param array|null $accessibleProjectIds Obras que o usuário acessa (null = todas)
     * @param int|null   $projectId            Só desta obra (null = todas as acessíveis)
     * @param string     $search               Trecho de descrição de item ("cimento")
     * @param int        $limit                Quantidade de pedidos
     *
     * @return array Pedidos com a chave 'items' (descrição, quantidade, unidade)
     */
    public function getCopySourceOrders(?array $accessibleProjectIds, ?int $projectId, string $search = '', int $limit = 20): array
    {
        $conditions = [];
        $params = [];

        // Restrição de obras do usuário (null = acesso a todas)
        if ($accessibleProjectIds !== null) {

            $accessibleProjectIds = array_values(array_unique(array_filter(array_map('intval', $accessibleProjectIds))));

            if (empty($accessibleProjectIds)) {
                return [];
            }

            $placeholders = [];

            foreach ($accessibleProjectIds as $i => $id) {
                $placeholders[] = ":access_{$i}";
                $params["access_{$i}"] = [$id, PDO::PARAM_INT];
            }

            $conditions[] = 'ado.adms_daman_project_id IN (' . implode(', ', $placeholders) . ')';
        }

        if ($projectId) {
            $conditions[] = 'ado.adms_daman_project_id = :project_id';
            $params['project_id'] = [$projectId, PDO::PARAM_INT];
        }

        // Busca por item: pedidos que têm algum item com o trecho na descrição
        $search = trim($search);

        if ($search !== '') {
            $conditions[] = 'EXISTS (
                SELECT 1 FROM adms_daman_order_items AS search_item
                WHERE search_item.adms_daman_order_id = ado.id
                AND search_item.description LIKE :search
            )';
            $params['search'] = ['%' . addcslashes($search, '%_\\') . '%', PDO::PARAM_STR];
        }

        $where = $conditions ? 'WHERE ' . implode(' AND ', $conditions) : '';
        $limit = max(1, min(50, $limit));

        $sql = "SELECT ado.id, ado.created_at, ado.adms_daman_project_id,
                adp.name AS project_name,
                adc.name AS category_name,
                adu.name AS user_name,
                ados.name AS status_name
            FROM adms_daman_orders AS ado
            INNER JOIN adms_daman_projects AS adp ON adp.id = ado.adms_daman_project_id
            INNER JOIN adms_daman_categories AS adc ON adc.id = ado.adms_daman_category_id
            INNER JOIN adms_daman_users AS adu ON adu.id = ado.adms_daman_user_id
            INNER JOIN adms_daman_acquisition_status AS ados ON ados.id = ado.adms_daman_acquisition_status_id
            {$where}
            ORDER BY ado.created_at DESC, ado.id DESC
            LIMIT {$limit}";

        $stmt = $this->getConnection()->prepare($sql);

        foreach ($params as $key => [$value, $type]) {
            $stmt->bindValue(':' . $key, $value, $type);
        }

        $stmt->execute();

        $orders = $stmt->fetchAll(PDO::FETCH_ASSOC);

        if (empty($orders)) {
            return [];
        }

        // Itens de todos os pedidos listados, numa consulta só
        $itemsByOrder = $this->getCopyItemsByOrderIds(array_column($orders, 'id'));

        foreach ($orders as &$order) {
            $order['items'] = $itemsByOrder[(int) $order['id']] ?? [];
        }
        unset($order);

        return $orders;
    }

    /**
     * Itens (descrição, quantidade solicitada, unidade) de vários pedidos.
     *
     * @return array [order_id => [itens...]]
     */
    public function getCopyItemsByOrderIds(array $orderIds): array
    {
        $orderIds = array_values(array_unique(array_filter(array_map('intval', $orderIds))));

        if (empty($orderIds)) {
            return [];
        }

        $placeholders = [];

        foreach ($orderIds as $i => $id) {
            $placeholders[] = ":order_{$i}";
        }

        $sql = 'SELECT adoi.adms_daman_order_id, adoi.description, adoi.quantity,
                adoi.adms_daman_measurement_units_id, admu.name AS measurement_unit
            FROM adms_daman_order_items AS adoi
            INNER JOIN adms_daman_measurement_units AS admu ON admu.id = adoi.adms_daman_measurement_units_id
            WHERE adoi.adms_daman_order_id IN (' . implode(', ', $placeholders) . ')
            ORDER BY adoi.id ASC';

        $stmt = $this->getConnection()->prepare($sql);

        foreach ($orderIds as $i => $id) {
            $stmt->bindValue(":order_{$i}", $id, PDO::PARAM_INT);
        }

        $stmt->execute();

        $grouped = [];

        foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $row) {
            $grouped[(int) $row['adms_daman_order_id']][] = $row;
        }

        return $grouped;
    }

    /**
     * Método para buscar os itens do pedido
     */
    public function getItems(int $orderId): array|bool
    {

        // Consultar Itens de Compra
        $items = 'SELECT adoi.id AS item_id, adoi.description, adoi.adms_daman_measurement_units_id, adoi.quantity, adoi.purchased_quantity, adoi.unit_price, adoi.rented_quantity, adoi.returned_quantity, adoi.adms_daman_acquisition_status_id, ados.name AS item_status_name, admu.name AS measurement_units
                
            FROM adms_daman_order_items AS adoi
            INNER JOIN adms_daman_acquisition_status AS ados ON ados.id=adoi.adms_daman_acquisition_status_id
            INNER JOIN adms_daman_measurement_units AS admu ON admu.id=adoi.adms_daman_measurement_units_id
            WHERE adoi.adms_daman_order_id = :id';

        $stmt_items = $this->getConnection()->prepare($items);

        $stmt_items->bindValue(':id', $orderId, PDO::PARAM_INT);

        $stmt_items->execute();

        $itemsData = $stmt_items->fetchAll(PDO::FETCH_ASSOC);

        return $itemsData;
    }

    /**
     * Criar pedido com seus itens.
     *
     * Pedido e itens são gravados numa única transação: se qualquer
     * item falhar, nada é gravado (antes ficava um pedido pela metade
     * e o usuário recebia "cadastrado com sucesso").
     *
     * @return int|false ID do pedido criado ou false em caso de erro
     */
    public function createOrder(array $data): bool|int
    {
        $connection = $this->getConnection();

        try {

            // Data já validada no formato d/m/Y; checagem extra para nunca gravar data inválida
            $expectedDate = DateTime::createFromFormat('!d/m/Y', (string) ($data['expected_receipt_date'] ?? ''));

            if (!$expectedDate) {
                throw new Exception('Previsão de recebimento inválida.');
            }

            $isRental = (int) $data['adms_daman_acquisition_types_id'] === 2;

            $sql = 'INSERT INTO adms_daman_orders 
                (adms_daman_acquisition_types_id, adms_daman_category_id, adms_daman_user_id, adms_daman_project_id, service, expected_receipt_date, observation, adms_daman_acquisition_status_id, created_at'
                . ($isRental ? ', rental_period' : '')
                . ') VALUES (:adms_daman_acquisition_types_id, :adms_daman_category_id, :adms_daman_user_id, :adms_daman_project_id, :service, :expected_receipt_date, 
                :observation, :adms_daman_acquisition_status_id, :created_at'
                . ($isRental ? ', :rental_period' : '')
                . ')';

            $connection->beginTransaction();

            $stmt = $connection->prepare($sql);

            $stmt->bindValue(':adms_daman_acquisition_types_id', $data['adms_daman_acquisition_types_id'], PDO::PARAM_INT);
            $stmt->bindValue(':adms_daman_category_id', $data['adms_daman_category_id'], PDO::PARAM_INT);
            $stmt->bindValue(':adms_daman_user_id', $data['adms_daman_user_id'], PDO::PARAM_INT);
            $stmt->bindValue(':adms_daman_project_id', $data['adms_daman_project_id'], PDO::PARAM_INT);
            $stmt->bindValue(':service', $data['service'], PDO::PARAM_STR);
            $stmt->bindValue(':expected_receipt_date', $expectedDate->format('Y-m-d'));
            $stmt->bindValue(':observation', $data['observation'], PDO::PARAM_STR);
            $stmt->bindValue(':adms_daman_acquisition_status_id', 1, PDO::PARAM_INT);
            $stmt->bindValue(':created_at', date("Y-m-d H:i:s"));

            if ($isRental) {
                $stmt->bindValue(':rental_period', (int) $data['rental_period'], PDO::PARAM_INT);
            }

            $stmt->execute();

            $orderId = (int) $connection->lastInsertId();

            // Lança exceção se algum item falhar (desfaz tudo no catch)
            $this->createItems($data, $orderId);

            $connection->commit();

            return $orderId;
        } catch (\Throwable $e) {

            if ($connection->inTransaction()) {
                $connection->rollBack();
            }

            GenerateLog::generateLog("error", "Pedido não cadastrado.", ['name' => $_SESSION['user_name'] ?? '', 'error' => $e->getMessage()]);

            return false;
        }
    }

    /**
     * Gravar os itens novos (sem item_id) de um pedido.
     *
     * Não captura erros: quem chama (createOrder / updateOrder) está
     * dentro de uma transação e desfaz tudo se algo falhar.
     *
     * A descrição é gravada toda em MAIÚSCULAS, sem espaços nas pontas:
     * padroniza a lista e preserva siglas e bitolas ("CP-II", "PVC 3/4").
     *
     * @return array Mapa temp_id => id real dos itens criados
     */
    private function createItems(array $data, int $orderId): array
    {
        $newItemsMap = [];

        $sql = 'INSERT INTO adms_daman_order_items 
            (adms_daman_order_id, description, adms_daman_measurement_units_id, quantity, adms_daman_acquisition_status_id, created_at) 
            VALUES (:adms_daman_order_id, :description, :adms_daman_measurement_units_id, :quantity, :adms_daman_acquisition_status_id, :created_at)';

        foreach ($data['items'] ?? [] as $item) {

            // Item com ID já existe; é atualizado em updateItems()
            if (!empty($item['item_id'])) {
                continue;
            }

            $stmt = $this->getConnection()->prepare($sql);

            $stmt->bindValue(':adms_daman_order_id', $orderId, PDO::PARAM_INT);
            $stmt->bindValue(':description', mb_convert_case(trim((string) ($item['description'] ?? '')), MB_CASE_UPPER, 'UTF-8'), PDO::PARAM_STR);
            $stmt->bindValue(':adms_daman_measurement_units_id', $item['adms_daman_measurement_units_id'] ?? null, PDO::PARAM_INT);
            $stmt->bindValue(':quantity', NormalizeDecimal::normalizeDecimal($item['quantity'] ?? null));
            $stmt->bindValue(':adms_daman_acquisition_status_id', 1, PDO::PARAM_INT);
            $stmt->bindValue(':created_at', date("Y-m-d H:i:s"));

            $stmt->execute();

            $tempId = $item['temp_id'] ?? null;

            if ($tempId) {
                $newItemsMap[$tempId] = (int) $this->getConnection()->lastInsertId();
            }
        }

        return $newItemsMap;
    }

    /**
     * Atualizar o pedido e seus itens.
     *
     * Tudo numa única transação: ou grava pedido + itens, ou nada.
     *
     * @return array|false ['success' => true, 'newItemsMap' => [...]] ou false em caso de erro
     */
    public function updateOrder(array $data): array|bool
    {
        $connection = $this->getConnection();

        try {

            $isRental = (int) $data['adms_daman_acquisition_types_id'] === 2;

            $sql = 'UPDATE adms_daman_orders SET
                status_date = CASE
                    WHEN adms_daman_acquisition_status_id <> :current_status_id
                    THEN :status_date
                    ELSE status_date
                END,
                adms_daman_acquisition_status_id = :adms_daman_acquisition_status_id,
                adms_daman_project_id = :adms_daman_project_id,
                adms_daman_category_id = :adms_daman_category_id,
                service = :service,
                observation = :observation,
                updated_at = :updated_at,
                adms_daman_acquisition_types_id = :adms_daman_acquisition_types_id';

            // Locação: período, contrato e fornecedor
            if ($isRental) {
                $sql .= ', adms_daman_supplier_id = :adms_daman_supplier_id, rental_period = :rental_period, rental_contract = :rental_contract';
            }

            $sql .= ' WHERE id = :id';

            $now = date("Y-m-d H:i:s");

            $connection->beginTransaction();

            $stmt = $connection->prepare($sql);

            $stmt->bindValue(':current_status_id', (int) $data['adms_daman_acquisition_status_id'], PDO::PARAM_INT);
            $stmt->bindValue(':status_date', $now);
            $stmt->bindValue(':adms_daman_acquisition_status_id', $data['adms_daman_acquisition_status_id'], PDO::PARAM_INT);
            $stmt->bindValue(':adms_daman_project_id', $data['adms_daman_project_id'], PDO::PARAM_INT);
            $stmt->bindValue(':adms_daman_category_id', $data['adms_daman_category_id'], PDO::PARAM_INT);
            $stmt->bindValue(':service', $data['service'], PDO::PARAM_STR);
            $stmt->bindValue(':observation', $data['observation'], PDO::PARAM_STR);
            $stmt->bindValue(':updated_at', $now);
            $stmt->bindValue(':adms_daman_acquisition_types_id', $data['adms_daman_acquisition_types_id'], PDO::PARAM_INT);
            $stmt->bindValue(':id', $data['id'], PDO::PARAM_INT);

            if ($isRental) {
                $stmt->bindValue(':adms_daman_supplier_id', $data['adms_daman_supplier_id'], PDO::PARAM_INT);
                $stmt->bindValue(':rental_period', $data['rental_period'], PDO::PARAM_INT);
                $stmt->bindValue(':rental_contract', $data['rental_contract']);
            }

            $stmt->execute();

            $newItemsMap = $this->updateItems($data);

            $connection->commit();

            return [
                'success' => true,
                'newItemsMap' => $newItemsMap
            ];
        } catch (\Throwable $e) {

            if ($connection->inTransaction()) {
                $connection->rollBack();
            }

            GenerateLog::generateLog("error", "Pedido não editado.", ['id' => $data['id'] ?? null, 'name' => $_SESSION['user_name'] ?? '', 'error' => $e->getMessage()]);

            // Antes devolvia ['fail' => false]: um array não vazio é "verdadeiro"
            // no if do controller, e o erro aparecia como "editado com sucesso".
            return false;
        }
    }

    /**
     * Atualizar os itens existentes e criar os novos de um pedido.
     *
     * Só atualiza itens que pertencem a ESTE pedido: um item_id de outro
     * pedido (por exemplo, alterado no HTML pelo inspetor do navegador)
     * cancela a edição inteira.
     *
     * Não captura erros: roda dentro da transação de updateOrder().
     *
     * @return array Mapa temp_id => id real dos itens criados
     */
    private function updateItems(array $data): array
    {
        $orderId = (int) $data['id'];
        $typeId = (int) $data['adms_daman_acquisition_types_id'];

        // IDs dos itens que realmente pertencem a este pedido
        $stmtIds = $this->getConnection()->prepare(
            'SELECT id FROM adms_daman_order_items WHERE adms_daman_order_id = :order_id'
        );
        $stmtIds->bindValue(':order_id', $orderId, PDO::PARAM_INT);
        $stmtIds->execute();

        $orderItemIds = array_map('intval', $stmtIds->fetchAll(PDO::FETCH_COLUMN));

        $sql = 'UPDATE adms_daman_order_items SET description = :description, quantity = :quantity, adms_daman_measurement_units_id = :adms_daman_measurement_units_id, unit_price = :unit_price, adms_daman_acquisition_status_id = :adms_daman_acquisition_status_id, updated_at = :updated_at';

        if ($typeId === 1) {
            $sql .= ', purchased_quantity = :purchased_quantity';
        } elseif ($typeId === 2) {
            $sql .= ', rented_quantity = :rented_quantity, returned_quantity = :returned_quantity, rental_start_date = :rental_start_date';
        }

        // Trava extra no próprio SQL: o item tem que ser deste pedido
        $sql .= ' WHERE id = :item_id AND adms_daman_order_id = :order_id';

        foreach ($data['items'] ?? [] as $item) {

            // Sem ID: item novo, gravado em createItems()
            if (empty($item['item_id'])) {
                continue;
            }

            $itemId = (int) $item['item_id'];

            if (!in_array($itemId, $orderItemIds, true)) {
                throw new Exception("Item {$itemId} não pertence ao pedido {$orderId}.");
            }

            $stmt = $this->getConnection()->prepare($sql);

            $stmt->bindValue(':description', mb_convert_case(trim((string) ($item['description'] ?? '')), MB_CASE_UPPER, 'UTF-8'), PDO::PARAM_STR);
            $stmt->bindValue(':adms_daman_measurement_units_id', $item['adms_daman_measurement_units_id'], PDO::PARAM_INT);
            $stmt->bindValue(':quantity', NormalizeDecimal::normalizeDecimal($item['quantity'] ?? null));
            $stmt->bindValue(':unit_price', NormalizeDecimal::normalizeDecimal($item['unit_price'] ?? null));
            $stmt->bindValue(':adms_daman_acquisition_status_id', $item['adms_daman_acquisition_status_id'], PDO::PARAM_INT);
            $stmt->bindValue(':updated_at', date("Y-m-d H:i:s"));
            $stmt->bindValue(':item_id', $itemId, PDO::PARAM_INT);
            $stmt->bindValue(':order_id', $orderId, PDO::PARAM_INT);

            if ($typeId === 1) {
                $stmt->bindValue(':purchased_quantity', NormalizeDecimal::normalizeDecimal($item['purchased_quantity'] ?? null));
            } elseif ($typeId === 2) {
                $stmt->bindValue(':rented_quantity', NormalizeDecimal::normalizeDecimal($item['rented_quantity'] ?? null));
                $stmt->bindValue(':returned_quantity', NormalizeDecimal::normalizeDecimal($item['returned_quantity'] ?? null));
                $stmt->bindValue(':rental_start_date', $item['rental_start_date'] ?? null);
            }

            $stmt->execute();
        }

        return $this->createItems($data, $orderId);
    }

    /**
     * Quanto do pedido está coberto por compras (OCs) ativas.
     *
     * Usado para recalcular o status do pedido ao aprovar, cancelar ou
     * apagar uma OC (OrderPurchaseStatusService).
     *
     * @return array|null [
     *   'status_id'     => status atual do pedido,
     *   'total'         => itens do pedido (sem os cancelados),
     *   'covered'       => desses, quantos estão numa OC não cancelada,
     *   'legacy_active' => itens de OCs ativas sem vínculo com o item do pedido
     *                      (OCs anteriores ao vínculo; não dá para saber quais itens cobrem)
     * ] ou null se o pedido não existir
     */
    public function getPurchaseCoverage(int $orderId): ?array
    {
        $stmt = $this->getConnection()->prepare(
            'SELECT adms_daman_acquisition_status_id FROM adms_daman_orders WHERE id = :order_id'
        );
        $stmt->bindValue(':order_id', $orderId, PDO::PARAM_INT);
        $stmt->execute();
        $statusId = $stmt->fetchColumn();

        if ($statusId === false) {
            return null;
        }

        // Itens que contam (item cancelado não precisa ser comprado)
        $stmt = $this->getConnection()->prepare(
            'SELECT COUNT(*) FROM adms_daman_order_items
             WHERE adms_daman_order_id = :order_id AND adms_daman_acquisition_status_id <> 10'
        );
        $stmt->bindValue(':order_id', $orderId, PDO::PARAM_INT);
        $stmt->execute();
        $total = (int) $stmt->fetchColumn();

        // Itens cobertos por OC ativa (status da compra 2 = CANCELADO)
        $stmt = $this->getConnection()->prepare(
            'SELECT COUNT(DISTINCT oi.id)
             FROM adms_daman_order_items AS oi
             INNER JOIN adms_daman_purchasing_items AS pi ON pi.adms_daman_order_item_id = oi.id
             INNER JOIN adms_daman_purchasings AS p ON p.id = pi.adms_daman_purchasing_id
             WHERE oi.adms_daman_order_id = :order_id
               AND oi.adms_daman_acquisition_status_id <> 10
               AND p.adms_daman_acquisition_purchasing_status_id <> 2'
        );
        $stmt->bindValue(':order_id', $orderId, PDO::PARAM_INT);
        $stmt->execute();
        $covered = (int) $stmt->fetchColumn();

        // Itens de OCs ativas antigas, sem vínculo
        $stmt = $this->getConnection()->prepare(
            'SELECT COUNT(*)
             FROM adms_daman_purchasing_items AS pi
             INNER JOIN adms_daman_purchasings AS p ON p.id = pi.adms_daman_purchasing_id
             WHERE p.adms_daman_order_id = :order_id
               AND p.adms_daman_acquisition_purchasing_status_id <> 2
               AND pi.adms_daman_order_item_id IS NULL'
        );
        $stmt->bindValue(':order_id', $orderId, PDO::PARAM_INT);
        $stmt->execute();
        $legacy = (int) $stmt->fetchColumn();

        return [
            'status_id' => (int) $statusId,
            'total' => $total,
            'covered' => $covered,
            'legacy_active' => $legacy,
        ];
    }

    /**
     * Mudar o status do pedido (e a data do status).
     */
    public function setOrderStatus(int $orderId, int $statusId): bool
    {
        $stmt = $this->getConnection()->prepare(
            'UPDATE adms_daman_orders
             SET adms_daman_acquisition_status_id = :status_id, status_date = :status_date
             WHERE id = :order_id'
        );
        $stmt->bindValue(':status_id', $statusId, PDO::PARAM_INT);
        $stmt->bindValue(':status_date', date('Y-m-d H:i:s'));
        $stmt->bindValue(':order_id', $orderId, PDO::PARAM_INT);

        return $stmt->execute();
    }

    /**
     * Metodo para mudar status automático do pedido a gerar uma compra.
     */
    public function updateAutomaticOrderStatus(int $idOrder): bool
    {
        try {

            $sql = "UPDATE adms_daman_orders SET adms_daman_acquisition_status_id = :adms_daman_acquisition_status_id, status_date = :status_date
                    WHERE id = :id";

            // Preparar a QUERY
            $stmt = $this->getConnection()->prepare($sql);

            // Substituir os links da QUERY pelo valor
            $stmt->bindValue(':adms_daman_acquisition_status_id', 3, PDO::PARAM_INT);
            $stmt->bindValue(':status_date', date("Y-m-d H:i:s"));
            $stmt->bindValue(':id', $idOrder, PDO::PARAM_INT);

            // Executar a QUERY
            $stmt->execute();

            // Verificar o número de linhas afetadas
            if ($stmt->rowCount() > 0) {
                return true;
            } else {

                // Chamar o método para salvar o log
                GenerateLog::generateLog("error", "Status de pedido não editado.", ['id_compra' => $idOrder]);

                return false;
            }
        } catch (Exception $e) {
            // Chamar o método para salvar o log
            GenerateLog::generateLog("error", "Status de pedido não editado.", ['name' => $_SESSION['user_name'], 'error' => $e->getMessage()]);

            return false;
        }
    }

    /**
     * Deletar um pedido pelo ID.
     *
     * Este método remove um pedido específico da tabela `adms_daman_orders' caso de erro, um log é gerado.
     *
     * @param int $id ID do pedido a ser deletado.
     * @return bool `true` se o pedido foi deletado com sucesso ou `false` em caso de erro.
     */
    public function deleteOrder(int $id): bool
    {
        // Usar o try e catch para gerenciar exceção/erro
        try {

            // Query para deletar o pedido
            $sql = 'DELETE FROM adms_daman_orders  WHERE id = :id LIMIT 1';

            // Preparar a Query
            $stmt = $this->getConnection()->prepare($sql);

            // Substiruir os links pelo valor
            $stmt->bindParam(':id', $id, PDO::PARAM_INT);

            // Executar a Query
            $stmt->execute();

            // Verificar o número de linhas afetadas
            $affectedRows = $stmt->rowCount();

            if ($affectedRows > 0) {
                return true;
            } else {
                // Chamar o método para salvar o log
                GenerateLog::generateLog("error", "Pedido não apagado.", ['id' => $id]);
                return false;
            }
        } catch (Exception $e) {

            // Chamar o método para salvar o log
            GenerateLog::generateLog("error", "Pedido não apagado.", ['id' => $id, 'error' => $e->getMessage()]);

            return false;
        }
    }

    /**
     * Deletar um item do pedido pelo ID.
     *
     * Este método remove um item do pedido específico da tabela `adms_daman_orders' caso de erro, um log é gerado.
     *
     * @param int $id ID do item do pedido a ser deletado.
     * @return bool `true` se o pedido foi deletado com sucesso ou `false` em caso de erro.
     */
    public function deleteItem(int $id): bool
    {
        // Usar o try e catch para gerenciar exceção/erro
        try {

            // Query para deletar o Item
            $sql = 'DELETE FROM adms_daman_order_items  WHERE id = :id LIMIT 1';

            // Preparar a Query
            $stmt = $this->getConnection()->prepare($sql);

            // Substiruir os links pelo valor
            $stmt->bindParam(':id', $id, PDO::PARAM_INT);

            // Executar a Query
            $stmt->execute();

            // Verificar o número de linhas afetadas
            $affectedRows = $stmt->rowCount();

            if ($affectedRows > 0) {
                return true;
            } else {
                // Chamar o método para salvar o log
                GenerateLog::generateLog("error", "Item não apagado.", ['id' => $id]);
                return false;
            }
        } catch (Exception $e) {

            // Chamar o método para salvar o log
            GenerateLog::generateLog("error", "Item não apagado.", ['id' => $id, 'error' => $e->getMessage()]);

            return false;
        }
    }

    /**
     * Recuperar uma Unidade de medida específica
     * 
     * @return array|bool Unidade de medida recuperada do banco de dados
     */
    public function getAllMeasurementUnitsSelect(): array|bool
    {
        // QUERY para recuperar os registros do banco de dados
        $sql = 'SELECT id, name 
                FROM adms_daman_measurement_units
                ORDER BY name ASC';

        // Preparar a QUERY
        $stmt = $this->getConnection()->prepare($sql);

        // Executar a QUERY
        $stmt->execute();

        // Ler os registros e retornar 
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Método exlcusivo para buscar quais obras tem pedido em análise e rankear a obra com mais pedidos em análise para para a que tem menos pedidos nesse status.
     */
    /**
     * Recuperar as obras com pedidos em análise respeitando
     * as obras que o usuário possui acesso.
     */
    public function rankProjectsStatusAnalisys(?array $accessibleProjectIds = null): array
    {
        $queryData = $this->buildOrderConditions(
            ['adms_daman_acquisition_status_id' => 1],
            $accessibleProjectIds
        );

        $where = $queryData['where'];
        $params = $queryData['params'];

        $sql = "SELECT
                adp.id,
                adp.name AS project_name,
                COUNT(ado.id) AS total
            FROM adms_daman_orders AS ado
            INNER JOIN adms_daman_projects AS adp ON adp.id = ado.adms_daman_project_id
            {$where}
            GROUP BY adp.id, adp.name
            ORDER BY total DESC";

        $stmt = $this->getConnection()->prepare($sql);

        foreach ($params as $key => $value) {
            $stmt->bindValue(":{$key}", $value, is_int($value) ? PDO::PARAM_INT : PDO::PARAM_STR);
        }

        $stmt->execute();

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
}
