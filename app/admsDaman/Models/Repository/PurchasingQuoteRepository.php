<?php

namespace App\admsDaman\Models\Repository;

use App\admsDaman\Helpers\GenerateLog;
use App\admsDaman\Helpers\NormalizeDecimal;
use App\admsDaman\Models\Services\DbConnection;
use DateTime;
use Exception;
use PDO;

class PurchasingQuoteRepository extends DbConnection
{

    /**
     * Recuperar todos as compras com paginação.
     *
     * Este método retorna uma lista de compras da tabela `adms_daman_purchasing`, com suporte à paginação.
     *
     * @param int $page Número da página para recuperação de compras (começa do 1).
     * @param int $limitResult Número máximo de resultados por página.
     * @return array Lista de compras recuperados do banco de dados.
     */
    public function getAllPurchasingsQuotes(int $page = 1, int $limitResult = 10, ?array $filters = []): array|false
    {

        // Calcular o registro inicial de cada página exemplo:
        // 2(caso pagina 2) - 1 = 1 * $limite por página = 10
        $offset = max(0, ($page - 1) * $limitResult);

        [$where, $params] = $this->buildPendingQuotesFilters($filters ?? []);

        $sql = "SELECT adpq.id, adpq.adms_daman_order_id,
                adp.name AS project_name,
                ads.trade_name,
                adu.name AS buyer_name
                FROM adms_daman_purchasing_quotes AS adpq
                INNER JOIN adms_daman_suppliers AS ads ON ads.id = adpq.adms_daman_supplier_id
                INNER JOIN adms_daman_projects AS adp ON adp.id = adpq.adms_daman_project_id
                INNER JOIN adms_daman_users AS adu ON adu.id = adpq.adms_daman_user_id

                {$where}
                ORDER BY adpq.id DESC
                LIMIT :limit OFFSET :offset";

        // Preparar a query
        $stmt = $this->getConnection()->prepare($sql);

        foreach ($params as $key => $value) {
            $stmt->bindValue(":{$key}", $value);
        }

        // Substituir o link da QUERY pelo valor
        $stmt->bindValue(':limit', $limitResult, PDO::PARAM_INT);
        $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);

        // Executar a Query
        $stmt->execute();

        return  $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Quantidade de cotações PENDENTES para a paginação.
     *
     * Usa exatamente os mesmos filtros e JOINs da listagem (getAllPurchasingsQuotes).
     * Antes contava todas as cotações (aprovadas e rejeitadas também) e ignorava os
     * filtros, por isso aparecia uma "página 2" vazia.
     */
    public function getAmountPurchasingQuotes(?array $filters = []): int
    {
        [$where, $params] = $this->buildPendingQuotesFilters($filters ?? []);

        $sql = "SELECT COUNT(adpq.id) AS amount_records
                FROM adms_daman_purchasing_quotes AS adpq
                INNER JOIN adms_daman_suppliers AS ads ON ads.id = adpq.adms_daman_supplier_id
                INNER JOIN adms_daman_projects AS adp ON adp.id = adpq.adms_daman_project_id
                INNER JOIN adms_daman_users AS adu ON adu.id = adpq.adms_daman_user_id
                {$where}";

        $stmt = $this->getConnection()->prepare($sql);

        foreach ($params as $key => $value) {
            $stmt->bindValue(":{$key}", $value);
        }

        $stmt->execute();

        return (int) $stmt->fetchColumn();
    }

    /**
     * Montar o WHERE da lista de cotações pendentes (usado na listagem e na contagem).
     *
     * @return array{0: string, 1: array} [cláusula WHERE, parâmetros]
     */
    private function buildPendingQuotesFilters(array $filters): array
    {
        // Sempre buscar apenas pendentes
        $conditions = ["adpq.status = :status"];
        $params = ['status' => 'pending'];

        // Mapeamento campo form → coluna banco
        $map = [
            'purchasing_number' => 'adpq.id',
            'order_number' => 'adpq.adms_daman_order_id',
            'adms_daman_project_id' => 'adpq.adms_daman_project_id',
        ];

        foreach ($map as $field => $column) {
            if (!empty($filters[$field])) {
                $conditions[] = "{$column} = :{$field}";
                $params[$field] = $filters[$field];
            }
        }

        // Filtro por intervalo de datas
        if (!empty($filters['data_inicio'])) {
            $conditions[] = "adpq.created_at >= :data_inicio";
            $params['data_inicio'] = $filters['data_inicio'] . ' 00:00:00';
        }

        if (!empty($filters['data_fim'])) {
            $conditions[] = "adpq.created_at <= :data_fim";
            $params['data_fim'] = $filters['data_fim'] . ' 23:59:59';
        }

        // Pesquisar por Fornecedor
        if (!empty($filters['legal_name'])) {
            $conditions[] = "EXISTS (
                SELECT 1
                FROM adms_daman_suppliers ads_f
                WHERE ads_f.id = adpq.adms_daman_supplier_id
                AND ads_f.legal_name LIKE :legal_name
            )";
            $params['legal_name'] = '%' . $filters['legal_name'] . '%';
        }

        return ['WHERE ' . implode(' AND ', $conditions), $params];
    }

    public function createQuote(array $data): int|bool
    {
        try {
            $formatedDate = DateTime::createFromFormat('!d/m/Y', (string) ($data['expected_receipt_date'] ?? ''));

            if (!$formatedDate) {
                throw new Exception('Prazo de entrega inválido.');
            }

            $formatedDate = $formatedDate->format('Y-m-d');

            $this->getConnection()->beginTransaction();

            $sql = 'INSERT INTO adms_daman_purchasing_quotes
                    (adms_daman_supplier_id, adms_daman_user_id, adms_daman_acquisition_types_id,
                     status, expected_receipt_date, adms_daman_order_id, adms_daman_project_id,
                     service, delivery_address, adms_daman_payment_methods_id, created_at';

            if (!$data['delivery_value'] == '') {
                $sql .= ', delivery_value';
            }

            if (!$data['discount_value'] == '') {
                $sql .= ', discount';
            }

            $sql .= ') VALUES (
                     :adms_daman_supplier_id, :adms_daman_user_id, :adms_daman_acquisition_types_id,
                     :status, :expected_receipt_date, :adms_daman_order_id, :adms_daman_project_id,
                     :service, :delivery_address, :adms_daman_payment_methods_id, :created_at';

            if (!$data['delivery_value'] == '') {
                $sql .= ', :delivery_value';
            }

            if (!$data['discount_value'] == '') {
                $sql .= ', :discount';
            }

            $sql .= ')';

            $stmt = $this->getConnection()->prepare($sql);

            $stmt->bindValue(':adms_daman_supplier_id',          $data['adms_daman_supplier_id'],         PDO::PARAM_INT);
            $stmt->bindValue(':adms_daman_user_id',              $data['adms_daman_user_id'],             PDO::PARAM_INT);
            $stmt->bindValue(':adms_daman_acquisition_types_id', $data['adms_daman_acquisition_types_id'], PDO::PARAM_INT);
            $stmt->bindValue(':status',                          'pending',                               PDO::PARAM_STR);
            $stmt->bindValue(':expected_receipt_date',           $formatedDate);
            $stmt->bindValue(':adms_daman_order_id',             $data['adms_daman_order_id'],            PDO::PARAM_INT);
            $stmt->bindValue(':adms_daman_project_id',           $data['adms_daman_project_id'],          PDO::PARAM_INT);
            $stmt->bindValue(':service',                         $data['service'],                        PDO::PARAM_STR);
            $stmt->bindValue(':delivery_address',                $data['delivery_address'],               PDO::PARAM_STR);
            $stmt->bindValue(':adms_daman_payment_methods_id',   $data['adms_daman_payment_methods_id'],  PDO::PARAM_INT);
            $stmt->bindValue(':created_at',                      date("Y-m-d H:i:s"));

            if (!$data['delivery_value'] == '') {
                $stmt->bindValue(':delivery_value', NormalizeDecimal::normalizeDecimal($data['delivery_value']));
            }

            if (!$data['discount_value'] == '') {
                $stmt->bindValue(':discount', NormalizeDecimal::normalizeDecimal($data['discount_value']));
            }

            $result = $stmt->execute();

            if ($result) {
                $quoteId = $this->getConnection()->lastInsertId();
                $this->createQuoteItems($data, $quoteId);
            }

            $this->getConnection()->commit();

            return (int) $quoteId;
        } catch (\Throwable $e) {
            if ($this->getConnection()->inTransaction()) {
                $this->getConnection()->rollBack();
            }
            GenerateLog::generateLog("error", "Cotação não cadastrada.", [
                'name'  => $_SESSION['user_name'],
                'error' => $e->getMessage()
            ]);
            return false;
        }
    }

    /**
     * Gravar os itens da cotação.
     *
     * $dataForm['items'] vem do controller já montado a partir do BANCO
     * (descrição, quantidade e preço do item do pedido), nunca do formulário:
     * os campos da tela são só exibição e podem ser alterados pelo inspetor.
     *
     * Cada item guarda o adms_daman_order_item_id de origem, para a tela
     * "Gerar compra" saber que ele já está numa cotação/compra.
     *
     * Não captura erros: roda dentro da transação de createQuote(), que
     * desfaz a cotação inteira se um item falhar (antes ficava cotação vazia).
     */
    private function createQuoteItems(array $dataForm, int $quoteId): void
    {
        $sql = 'INSERT INTO adms_daman_purchasing_quote_items
                    (adms_daman_purchasing_quotes_id, adms_daman_order_item_id, description, adms_daman_measurement_units_id,
                     purchased_quantity, unit_price, created_at)
                VALUES
                    (:adms_daman_purchasing_quotes_id, :adms_daman_order_item_id, :description, :adms_daman_measurement_units_id,
                     :purchased_quantity, :unit_price, :created_at)';

        $inserted = 0;

        foreach ($dataForm['items'] ?? [] as $item) {

            if (empty($item['selected_item'])) {
                continue;
            }

            $stmt = $this->getConnection()->prepare($sql);

            $stmt->bindValue(':adms_daman_purchasing_quotes_id', $quoteId, PDO::PARAM_INT);
            $stmt->bindValue(':adms_daman_order_item_id', !empty($item['item_id']) ? (int) $item['item_id'] : null, !empty($item['item_id']) ? PDO::PARAM_INT : PDO::PARAM_NULL);
            $stmt->bindValue(':description', $item['description'], PDO::PARAM_STR);
            $stmt->bindValue(':adms_daman_measurement_units_id', $item['adms_daman_measurement_units_id'], PDO::PARAM_INT);
            $stmt->bindValue(':purchased_quantity', NormalizeDecimal::normalizeDecimal($item['purchased_quantity'] ?? null));
            $stmt->bindValue(':unit_price', NormalizeDecimal::normalizeDecimal($item['unit_price'] ?? null));
            $stmt->bindValue(':created_at', date("Y-m-d H:i:s"));

            $stmt->execute();
            $inserted++;
        }

        if ($inserted === 0) {
            throw new Exception('Cotação sem itens selecionados.');
        }
    }

    /**
     * Itens de um pedido que já estão numa cotação pendente ou numa
     * compra ativa (não cancelada). Usado para travar esses itens na
     * tela "Gerar compra", evitando o mesmo item em duas ordens de compra.
     *
     * Itens de cotações rejeitadas ou de compras canceladas ficam livres.
     * Cotações/compras anteriores ao vínculo (sem adms_daman_order_item_id)
     * não aparecem aqui.
     *
     * @return array [order_item_id => ['kind' => 'quote'|'purchasing', 'id' => 45]]
     */
    public function getOrderItemsInActivePurchase(int $orderId): array
    {
        $sql = "SELECT qi.adms_daman_order_item_id AS order_item_id, 'quote' AS kind, q.id AS ref_id
                FROM adms_daman_purchasing_quote_items AS qi
                INNER JOIN adms_daman_purchasing_quotes AS q ON q.id = qi.adms_daman_purchasing_quotes_id
                WHERE q.adms_daman_order_id = :order_id_quote
                  AND q.status = 'pending'
                  AND qi.adms_daman_order_item_id IS NOT NULL

                UNION ALL

                SELECT pi.adms_daman_order_item_id AS order_item_id, 'purchasing' AS kind, p.id AS ref_id
                FROM adms_daman_purchasing_items AS pi
                INNER JOIN adms_daman_purchasings AS p ON p.id = pi.adms_daman_purchasing_id
                WHERE p.adms_daman_order_id = :order_id_purchasing
                  AND p.adms_daman_acquisition_purchasing_status_id <> 2
                  AND pi.adms_daman_order_item_id IS NOT NULL";

        $stmt = $this->getConnection()->prepare($sql);

        // Prepares nativos (sem emulação): o mesmo parâmetro não pode aparecer duas vezes
        $stmt->bindValue(':order_id_quote', $orderId, PDO::PARAM_INT);
        $stmt->bindValue(':order_id_purchasing', $orderId, PDO::PARAM_INT);
        $stmt->execute();

        $map = [];

        foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $row) {

            $itemId = (int) $row['order_item_id'];

            // Compra vale mais que cotação pendente (mostra o número da OC)
            if (!isset($map[$itemId]) || $row['kind'] === 'purchasing') {
                $map[$itemId] = ['kind' => $row['kind'], 'id' => (int) $row['ref_id']];
            }
        }

        return $map;
    }

    /**
     * Recuperar uma compra pendente de aprovação específica com seus respectivos itens
     * 
     * @return array|bool compra pendente recuperada do banco de dados
     */

    public function getPurchasingQuote(int $idPurchasing): array|bool
    {

        try {
            $sql = 'SELECT adpq.id, adpq.status, adpq.adms_daman_supplier_id, adpq.adms_daman_payment_methods_id, adpq.adms_daman_acquisition_types_id, adpq.adms_daman_user_id, adpq.adms_daman_order_id, adpq.adms_daman_project_id, adpq.adms_daman_approved_by, adpq.rejection_reason, adpq.expected_receipt_date, adpq.service, adpq.delivery_address, adpq.delivery_value, adpq.delivery_value, adpq.discount, adpq.created_at, adpq.updated_at,
                 adp.name AS project_name,
                 ads.legal_name,
                 adu.name AS buyer_name,
                 adpm.name AS payment_method,
                 adat.name AS acquisition_type
         FROM adms_daman_purchasing_quotes AS adpq
         INNER JOIN adms_daman_suppliers AS ads ON ads.id = adpq.adms_daman_supplier_id
         INNER JOIN adms_daman_projects AS adp ON adp.id = adpq.adms_daman_project_id
         INNER JOIN adms_daman_orders AS ado ON ado.id = adpq.adms_daman_order_id
         INNER JOIN adms_daman_users AS adu ON adu.id = adpq.adms_daman_user_id 
         INNER JOIN adms_daman_payment_methods AS adpm ON adpm.id = adpq.adms_daman_payment_methods_id 
         INNER JOIN adms_daman_acquisition_types AS adat ON adat.id = adpq.adms_daman_acquisition_types_id 
         WHERE adpq.id = :id';

            // Preparar a query
            $stmt = $this->getConnection()->prepare($sql);

            //Substituir Links
            $stmt->bindValue(':id', $idPurchasing, PDO::PARAM_INT);

            // Executar a Query
            $stmt->execute();

            return $stmt->fetch(PDO::FETCH_ASSOC);
        } catch (Exception $err) {
            GenerateLog::generateLog("error", "Compra pendente não encontrada", ['id' => (int) $idPurchasing]);
            die("Compra pendente não encontrada!" . $err->getMessage());
        }
        return false;
    }

    /**
     * Método para buscar os itens da Compra Pendente
     */
    public function getItemsQuote(int $idPurchasing): array|bool
    {

        try {

            $sql = "SELECT adpqi.adms_daman_purchasing_quotes_id, adpqi.adms_daman_order_item_id, adpqi.adms_daman_measurement_units_id, adpqi.description, adpqi.purchased_quantity, adpqi.unit_price, adpqi.created_at, adpqi.updated_at,
                admu.name AS measurement_unit
                FROM adms_daman_purchasing_quote_items AS adpqi
                INNER JOIN adms_daman_measurement_units AS admu ON admu.id=adpqi.adms_daman_measurement_units_id
                WHERE adms_daman_purchasing_quotes_id = :idPurchasing";

            $stmt = $this->getConnection()->prepare($sql);

            $stmt->bindValue(':idPurchasing', $idPurchasing, PDO::PARAM_INT);

            $stmt->execute();

            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (Exception $e) { // Acessa o catch quando houver erro no try

            // Chamar o método para salvar o log
            GenerateLog::generateLog("error", "A compra pendente não possui itens.", ['name' => $_SESSION['user_name'], 'error' => $e->getMessage()]);

            return false;
        }

        return false;
    }

    /**
     * Metodo para mudar status automático do pedido a gerar uma compra.
     */
    public function updateStatusPurchasingQuote(array $data): bool
    {

        try {

            $sql = "UPDATE adms_daman_purchasing_quotes SET status = :status, rejection_reason = :rejection_reason, adms_daman_approved_by = :approveUser
                    WHERE id = :id";

            $newRejectionReason = $data['new_rejection_reason'] ?? null;

            $data['status'] = $newRejectionReason ? 'rejected' : 'approved';

            // Preparar a QUERY
            $stmt = $this->getConnection()->prepare($sql);

            // Substituir os links da QUERY pelo valor
            $stmt->bindValue(':status', $data['status'], PDO::PARAM_STR);
            $stmt->bindValue(':approveUser', $data['approveUser'], PDO::PARAM_STR);
            $stmt->bindValue(':id', $data['id'], PDO::PARAM_INT);

            if ($newRejectionReason) {
                $stmt->bindValue(':rejection_reason', $newRejectionReason, PDO::PARAM_STR);
            } else {
                $stmt->bindValue(':rejection_reason', null, PDO::PARAM_NULL);
            }

            // Executar a QUERY
            $stmt->execute();

            // Verificar o número de linhas afetadas
            if ($stmt->rowCount() > 0) {
                return true;
            } else {

                // Chamar o método para salvar o log
                GenerateLog::generateLog("error", "Status da compra pendente não editado.", ['id_compra' => $data['id']]);

                return false;
            }
        } catch (Exception $e) {
            // Chamar o método para salvar o log
            GenerateLog::generateLog("error", "Status da compra pendente não editado.", ['name' => $_SESSION['user_name'], 'error' => $e->getMessage()]);

            return false;
        }
    }
}
