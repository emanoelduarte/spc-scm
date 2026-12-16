<?php

namespace App\admsDaman\Controllers\Services;

use App\admsDaman\Helpers\NormalizeDecimal;
use App\admsDaman\Models\Repository\CategoriesRepository;
use App\admsDaman\Models\Repository\OrdersRepository;
use App\admsDaman\Models\Repository\ProjectsRepository;
use App\admsDaman\Models\Repository\StatusRepository;

class OrderCommentService
{
    /** @var array|null $data recebe os dados enviados para a classe */
    private array|null $data = null;

    public function logBatch(array $data): array
    {
        $this->data = $data;

        $orderRepo = new OrdersRepository();

        $orderOld = $orderRepo->getOrder($this->data['id']);
        $orderOldItems = $orderRepo->getItems($this->data['id']);

        $userId = $_SESSION['user_id'] ?? null;

        $changes = [];

        // indexar itens antigos
        $oldItemsIndexed = [];
        foreach ($orderOldItems as $oi) {
            $oldItemsIndexed[$oi['item_id']] = $oi;
        }

        // STATUS
        if ($orderOld['order_status_id'] != $this->data['adms_daman_acquisition_status_id']) {

            $statusRepo = new StatusRepository();

            $oldStatus = $statusRepo->getStatus($orderOld['order_status_id']);
            $newStatus = $statusRepo->getStatus($data['adms_daman_acquisition_status_id']);

            $changes[] = [
                'order_id' => $this->data['id'],
                'user_id' => $userId,
                'type' => 'auto',
                'action' => 'update_status',
                'field' => 'status',
                'old_value' => $oldStatus['name'],
                'new_value' =>  $newStatus['name'],
                'comment' => null,
                'item_id' => null
            ];
        }

        // OBRAS
        if ($orderOld['order_project_id'] != $this->data['adms_daman_project_id']) {

            $projectsRepo = new ProjectsRepository();

            $oldProject = $projectsRepo->getProject($orderOld['order_project_id']);
            $newProject = $projectsRepo->getProject($data['adms_daman_project_id']);

            $changes[] = [
                'order_id' => $data['id'],
                'user_id' => $userId,
                'type' => 'auto',
                'action' => 'update_project',
                'field' => 'project',
                'old_value' => $oldProject['name'] ?? null,
                'new_value' => $newProject['name'] ?? null,
                'comment' => null,
                'item_id' => null
            ];
        }

        // CATEGORIAS
        if ($orderOld['adms_daman_category_id'] != $this->data['adms_daman_category_id']) {

            $categoriesRepo = new CategoriesRepository();

            $oldCategorie = $categoriesRepo->getCategory($orderOld['adms_daman_category_id']);
            $newCategorie = $categoriesRepo->getCategory($data['adms_daman_category_id']);

            $changes[] = [
                'order_id' => $data['id'],
                'user_id' => $userId,
                'type' => 'auto',
                'action' => 'update_categorie',
                'field' => 'categorie',
                'old_value' => $oldCategorie['name'] ?? null,
                'new_value' => $newCategorie['name'] ?? null,
                'comment' => null,
                'item_id' => null
            ];
        }

        // DESCRIÇÃO DO SERVIÇO
        if ($orderOld['service'] != $this->data['service']) {

            $changes[] = [
                'order_id' => $this->data['id'],
                'user_id' => $userId,
                'type' => 'auto',
                'action' => 'update_service',
                'field' => 'service',
                'old_value' => $orderOld['service'],
                'new_value' => $this->data['service'],
                'comment' => null,
                'item_id' => null
            ];
        }

        // OBSERVAÇÃO DO PEDIDO
        if ($orderOld['observation'] != $this->data['observation']) {

            $changes[] = [
                'order_id' => $this->data['id'],
                'user_id' => $userId,
                'type' => 'auto',
                'action' => 'update_observation',
                'field' => 'observation',
                'old_value' => $orderOld['observation'],
                'new_value' => $this->data['observation'],
                'comment' => null,
                'item_id' => null
            ];
        }

        // CAMPOS A VERIFICAR
        $fieldsToCheck = [
            'quantity' => 'quantity',
            'purchased_quantity' => 'purchased_quantity',
            'rented_quantity' => 'rented_quantity',
            'returned_quantity' => 'returned_quantity',
            'unit_price' => 'unit_price',
            'description' => 'description',
        ];

        // CONTROLE de itens novos (para detectar removidos depois)
        foreach ($this->data['items'] as $item) {

            // ITEM NOVO
            if (!empty($item['is_new']) && (int) $item['is_new'] === 1) {

                $changes[] = [
                    'order_id' => $this->data['id'],
                    'user_id' => $userId,
                    'type' => 'auto',
                    'action' => 'add_item',
                    'field' => null,
                    'old_value' => null,
                    'new_value' => json_encode([
                        'description' => $item['description'] ?? null,
                        'quantity' => $item['quantity'] ?? null,
                        'purchased_quantity' => $item['purchased_quantity'] ?? null,
                        'rented_quantity' => $item['rented_quantity'] ?? null,
                        'returned_quantity' => $item['returned_quantity'] ?? null,
                        'unit_price' => $item['unit_price'] ?? null,
                    ]),
                    'comment' => null,
                    'item_id' => null,

                    'temp_id' => $item['temp_id'] ?? null
                ];

                continue;
            }

            // marca como existente
            if (!empty($item['item_id'])) {
                $newItemsIds[] = (int) $item['item_id'];
            }

            $oldItem = $oldItemsIndexed[$item['item_id']] ?? null;

            if (!$oldItem) continue;

            // 🔥 UPDATE
            foreach ($fieldsToCheck as $field => $label) {

                // Campo que não veio no formulário (ex.: quantidade locada num pedido
                // de compra) não foi editado: não há o que comparar
                if (!array_key_exists($field, $item)) {
                    continue;
                }

                $oldValue = $oldItem[$field] ?? null;
                $newValue = $item[$field] ?? null;

                if ($field === 'description') {

                    // A descrição é gravada em MAIÚSCULAS: diferença só de maiúscula/minúscula
                    // ou de espaços nas pontas não é alteração
                    $oldText = mb_strtoupper(trim((string) $oldValue), 'UTF-8');
                    $newText = mb_strtoupper(trim((string) $newValue), 'UTF-8');

                    if ($oldText === $newText) {
                        continue;
                    }

                    $oldValue = $oldText;
                    $newValue = $newText;

                } else {

                    // Números: o banco guarda "4.00" e a tela mostra "4" ou "19,00".
                    // Comparar como texto registrava alteração sem nada ter mudado.
                    $oldNumber = round(NormalizeDecimal::parse($oldValue) ?? 0.0, 2);
                    $newNumber = round(NormalizeDecimal::parse($newValue) ?? 0.0, 2);

                    if (abs($oldNumber - $newNumber) < 0.005) {
                        continue;
                    }

                    // Guardar no formato do banco (ponto decimal), que é o que o histórico lê
                    $oldValue = number_format($oldNumber, 2, '.', '');
                    $newValue = number_format($newNumber, 2, '.', '');
                }

                $changes[] = [
                    'order_id' => $this->data['id'],
                    'user_id' => $userId,
                    'type' => 'auto',
                    'action' => 'update_item',
                    'field' => $label,
                    'old_value' => $oldValue,
                    'new_value' => $newValue,
                    'comment' => null,
                    'item_id' => $item['item_id']
                ];
            }
        }

        return $changes;
    }

    public function logBatchUserComment(array $data): array
    {
        $this->data = $data;

        $userId = $_SESSION['user_id'] ?? null;

        $changes = [];

        // USER COMMENTS
        if (isset($this->data['new_user_comment'])) {

            if (empty($this->data['new_user_comment'])) {

                $_SESSION['error'] = 'O comentário não pode ser vazio.';
                return [];
            }

            $changes[] = [
                'order_id' => $this->data['id'],
                'user_id' => $userId,
                'type' => 'manual',
                'action' => 'comment_user',
                'field' => 'user',
                'old_value' => null,
                'new_value' => null,
                'comment' =>  $this->data['new_user_comment'],
                'item_id' => null
            ];
        }

        return $changes;
    }

    public function commentPresenter(array $arrayComments): array
    {

        $result = [];

        foreach ($arrayComments as $comment) {

            $comment['user_name'] = $comment['type'] === 'auto' ? 'Sistema' : $comment['user_buyer'];

            $item = [
                'title' => '',
                'message' => '',
                'icon' => 'bi-chat',
                'color' => 'secondary',
                'created_at' => $comment['created_at'],
                'user_approved' => isset($comment['user_approved']) ? $comment['user_approved'] : '',
                'user_buyer' => $comment['user_buyer'] ?? '',
                'user_name' => $comment['user_name'],
            ];

            switch ($comment['action']) {

                case 'comment_user':
                    $item['title'] = 'Comentário';
                    $item['message'] = $this->formatCommentUser($comment);
                    $item['icon'] = 'fa-comment';
                    $item['color'] = 'primary';
                    break;

                case 'rejected':
                    $item['title'] = 'Compra não aprovada';
                    $item['message'] = $this->formatRejected($comment);
                    $item['icon'] = 'fa-ban';
                    $item['color'] = 'danger';
                    break;

                case 'purchased_in':
                    $item['title'] = 'Compra';
                    $item['message'] = $this->formatCommentPurchased($comment);
                    $item['icon'] = 'fa-basket-shopping';
                    $item['color'] = 'success';
                    break;

                case 'update_item':
                    $item['title'] = 'Item Editado';
                    $item['message'] = $this->formatUpdateItem($comment);
                    $item['icon'] = 'fa-pencil';
                    $item['color'] = 'warning';
                    break;

                case 'update_status':
                    $item['title'] = 'Status do pedido editado';
                    $item['message'] = $this->formatUpdateStatus($comment);
                    $item['icon'] = 'fa-pencil';
                    $item['color'] = 'warning';
                    break;

                case 'update_service':
                    $item['title'] = 'Descrição Editada';
                    $item['message'] = $this->formatUpdateService($comment);
                    $item['icon'] = 'fa-align-left';
                    $item['color'] = 'warning';
                    break;

                case 'update_categorie':
                    $item['title'] = 'Categoria Editada';
                    $item['message'] = $this->formatUpdateCategorie($comment);
                    $item['icon'] = 'fa-pencil';
                    $item['color'] = 'warning';
                    break;

                case 'update_project':
                    $item['title'] = 'Obra Editada';
                    $item['message'] = $this->formatUpdateProject($comment);
                    $item['icon'] = 'fa-pencil';
                    $item['color'] = 'warning';
                    break;

                case 'update_observation':
                    $item['title'] = 'Observação Editada';
                    $item['message'] = $this->formatUpdateObservation($comment);
                    $item['icon'] = 'fa-pencil';
                    $item['color'] = 'warning';
                    break;

                case 'add_item':
                    $item['title'] = 'Novo item adicionado';
                    $item['message'] = $this->formatAddItem($comment);
                    $item['icon'] = 'fa-circle-plus';
                    $item['color'] = 'info';
                    break;
            }

            $result[] = $item;
        }

        return $result;
    }

    private function formatUpdateItem(array $c): string
    {
        $fieldNames = [
            'quantity' => 'quantidade',
            'purchased_quantity' => 'quantidade comprada',
            'unit_price' => 'valor unitário',
            'description' => 'descrição',
            'rented_quantity' => 'quantidade locada',
            'returned_quantity' => 'quantidade devolvida'
        ];

        $field = $fieldNames[$c['field']] ?? $c['field'];

        if ($field == 'valor unitário') {
            $oldValue = NormalizeDecimal::toInput($c['old_value'] ?? 0) ?: '0,00';
            $newValue = NormalizeDecimal::toInput($c['new_value'] ?? 0) ?: '0,00';

            return $c['user_buyer'] . ", alterou {$field} de {$oldValue} para {$newValue}";
        }

        if ($field == 'descrição') {
            return $c['user_buyer'] . ", alterou {$field} de {$c['old_value']} para {$c['new_value']}";
        }

        // Quantidades: "4.00" aparece como "4" e "2.50" como "2,5"
        $qtyOld = NormalizeDecimal::toInput($c['old_value'] ?? 0, true) ?: '0';
        $qtyNew = NormalizeDecimal::toInput($c['new_value'] ?? 0, true) ?: '0';

        return $c['user_buyer'] . ", alterou {$field} de {$qtyOld} para {$qtyNew}";
    }

    private function formatUpdateStatus(array $c): string
    {
        return  $c['user_buyer'] . ", alterou o status de {$c['old_value']} para {$c['new_value']}";
    }

    private function formatUpdateService(array $c): string
    {
        return $c['user_buyer'] . ", alterou a descrição do serviço de {$c['old_value']} para {$c['new_value']}";
    }

    private function formatCommentPurchased(array $c): string
    {
        return $c['user_approved'] . ", autorizou uma compra deste pedido, solicitado por " . $c['user_buyer'];
    }

    private function formatRejected(array $c): string
    {
        $comment = $c['comment']; // Vem do banco formulado
        return "$comment";
    }

    private function formatUpdateProject(array $c): string
    {
        return  $c['user_buyer'] . ", alterou a obra de destino do pedido de {$c['old_value']} para {$c['new_value']}";
    }

    private function formatUpdateCategorie(array $c): string
    {
        return  $c['user_buyer'] . ", alterou a categoria do pedido de {$c['old_value']} para {$c['new_value']}";
    }

    private function formatCommentUser(array $c): string
    {
        return "{$c['comment']}";
    }

    private function formatUpdateObservation(array $c): string
    {
        return  $c['user_buyer'] . ", editou a observação do pedido de {$c['old_value']} para {$c['new_value']}";
    }

    private function formatAddItem(array $c): string
    {
        $data = json_decode($c['new_value'], true);

        $desc = $data['description'] ?? '—';
        $qty  = $data['quantity'] ?? '—';
        $price = $data['unit_price'] ?? '—';

        return  $c['user_buyer'] . ", adicionou um novo item: {$desc} (Qtd: {$qty})";
    }

    private function formatDeleteItem(array $c): string
    {
        $data = json_decode($c['old_value'], true);

        $desc = $data['description'] ?? 'Item removido';

        return "Removeu o item: {$desc}";
    }
}
