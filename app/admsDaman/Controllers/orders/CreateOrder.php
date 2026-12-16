<?php

namespace App\admsDaman\Controllers\orders;

use App\admsDaman\Controllers\Services\PageLayoutService;
use App\admsDaman\Controllers\Services\Validation\ValidationOrderItemnsService;
use App\admsDaman\Controllers\Services\Validation\ValidationOrderService;
use App\admsDaman\Helpers\CSRFHelper;
use App\admsDaman\Models\Repository\CategoriesRepository;
use App\admsDaman\Models\Repository\OrdersRepository;
use App\admsDaman\Models\Repository\ProjectsRepository;
use App\admsDaman\Views\Services\LoadViewService;
use App\admsDaman\Controllers\Services\ProjectAccessService;
use App\admsDaman\Helpers\GenerateLog;
use App\admsDaman\Helpers\NormalizeDecimal;
use App\admsDaman\Helpers\OrderItemsListParser;

/**
 * Controller para criação de pedido
 *
 * Esta classe é responsável pelo processo de criação de novos pedidos. Ela lida com a recepção dos dados do
 * formulário, validação dos mesmos, e criação do pedido no sistema. Além disso, é responsável por carregar
 * a visualização apropriada com mensagens de sucesso ou erro.
 * 
 * @author Emanoel <emanoel.c.duarte@hotmail.com>
 * @package App\admsDaman\Controllers\orders
 */
class CreateOrder
{
    /** @var array|string|null $dados Recebe os dados que devem ser enviados para a VIEW */
    private array|string|null $data = null;

    /**
     * Método principal que gerencia a criação do pedido.
     *
     * Este método é chamado para processar a criação de um novo pedido. Ele verifica a validade do token CSRF,
     * valida os dados do formulário e, se tudo estiver correto, cria o pedido. Caso contrário, carrega a
     * visualização de criação de pedido com mensagens de erro.
     * 
     * @return void
     */
    public function index()
    {
        // Receber os dados do formulário de cadastro de pedido
        $this->data['form'] = filter_input_array(INPUT_POST, FILTER_UNSAFE_RAW);

        // Acessa o IF se existir o CSRF e for válido o CSRF
        if (isset($this->data['form']['csrf_token']) and CSRFHelper::validateCSRFToken('form_create_order', $this->data['form']['csrf_token'])) {

            /*
             * O mesmo formulário tem três botões que não salvam:
             * "Interpretar lista" (colar itens) e, na janela de copiar,
             * "Buscar" e "Usar itens". Eles reenviam o formulário inteiro
             * (nada do que foi digitado se perde), o PHP preenche as
             * linhas de item e a tela volta para a pessoa conferir.
             */
            switch ($this->data['form']['form_action'] ?? 'save') {

                case 'paste_list':
                    $this->applyPastedList();
                    $this->viewOrder();
                    break;

                case 'copy_search':
                    $this->data['copy_modal_open'] = true;
                    $this->viewOrder();
                    break;

                case 'copy_order':
                    $this->applyCopiedOrder();
                    $this->viewOrder();
                    break;

                default:
                    // Chamar método cadastrar passando pelas validações necessárias
                    $this->addOrder();
            }

        } else {
            // Chamar o método carregar a view
            $this->viewOrder();
        }
    }

    /**
     * Carregar a visualização de criação de Pedido.
     * 
     * Este método configura os dados necessários e carrega a view para a criação de um novo pedido.
     * 
     * @return void
     */
    private function viewOrder(): void
    {
        // Recuperar as obras que o usuário possui acesso
        $projectAccessService = new ProjectAccessService();
        $accessibleProjectIds = $projectAccessService->getAccessibleProjectIds((int) $_SESSION['user_id']);

        // Recuperar somente as obras ativas permitidas ao usuário
        $projectsRepository = new ProjectsRepository();
        $this->data['getAllProjectsSelectActive'] = $projectsRepository->getProjectsSelectByIds($accessibleProjectIds, true);

        // Instanciar o repositório para preencher os selects.
        $getProjectSelect = new CategoriesRepository();
        $this->data['getAllCategoriesSelect'] = $getProjectSelect->getAllCategoriesSelect();

        // Instanciar o repositório para preencher os selects.
        $getMeasurementUnits = new OrdersRepository();
        $this->data['getAllMeasurementUnitsSelect'] = $getMeasurementUnits->getAllMeasurementUnitsSelect();

        // Sugestões para o campo descrição dos itens (descrições já usadas)
        $this->data['item_suggestions'] = $getMeasurementUnits->getItemDescriptionSuggestions();

        // Pedidos para a janela "Copiar de pedido anterior"
        $this->loadCopySources($accessibleProjectIds);

        // Configurar os elementos da página
        $pageElements = [
            'title_head' => "Cadastrar Pedido",
            'menu' => "list-orders",
            'buttonPermissions' => ["ListOrders"],
        ];

        $pageLayoutService = new PageLayoutService();
        $this->data = array_merge($this->data, $pageLayoutService->configurePageElements($pageElements));

        // Garantir que exista pelo menos uma linha no array, para evitar erro em que o php esconda os campos iniciais
        if (empty($this->data['form']['description'])) {
            $this->data['form']['description'] = [''];
            $this->data['form']['quantity']    = [''];
            $this->data['form']['adms_daman_measurement_units_id']        = [''];
        }

        // Carregar a VIEW
        $loadView = new LoadViewService("admsDaman/Views/orders/create", $this->data);
        $loadView->loadView();
    }

    /**
     * Adicionar um novo pedido ao sistema.
     * 
     * Este método valida os dados do formulário usando a classe de validação `ValidationUserRakitService` e,
     * se não houver erros, cria o pedido no banco de dados usando o `OrdersRepository`. Caso contrário, ele
     * recarrega a visualização de criação com mensagens de erro.
     * 
     * @return void
     */
    private function addOrder(): void
    {

        // Garantir que o solicitante seja sempre o usuário logado
        $this->data['form']['adms_daman_user_id'] = (int) $_SESSION['user_id'];

        // Instaciar a classe que valida os dados do formulário de dados gerais do pedido com Rakit
        $validationOrder = new ValidationOrderService();
        $this->data['errors'] = $validationOrder->validate($this->data['form']);

        // Acessa o if quando existir algum campo com dados incorretos
        if (!empty($this->data['errors'])) {

            // Chamar o método carregar a view
            $this->viewOrder();

            return;
        }

        // Verificar se a obra selecionada está ativa e disponível para o usuário
        $projectAccessService = new ProjectAccessService();
        $accessibleProjectIds = $projectAccessService->getAccessibleProjectIds((int) $_SESSION['user_id']);

        $projectsRepository = new ProjectsRepository();
        $activeProjects = $projectsRepository->getProjectsSelectByIds($accessibleProjectIds, true);
        $activeProjectIds = array_map('intval', array_column($activeProjects, 'id'));

        $projectId = (int) ($this->data['form']['adms_daman_project_id'] ?? 0);

        if (!in_array($projectId, $activeProjectIds, true)) {
            GenerateLog::generateLog("error", "Tentativa de cadastrar pedido em obra sem acesso", [
                'user_id' => (int) $_SESSION['user_id'],
                'project_id' => $projectId
            ]);

            $this->data['errors'][] = "Você não possui acesso à obra selecionada!";
            $this->viewOrder();
            return;
        }

        // Instaciar a classe que valida os dados do formulário de itens do pedido com Rakit
        $validationItemns = new ValidationOrderItemnsService();
        $this->data['errors'] = $validationItemns->validate($this->data['form']);

        // Acessa o if quando existir algum campo com dados incorretos
        if (!empty($this->data['errors'])) {

            // Chamar o método carregar a view
            $this->viewOrder();

            return;
        }

        // Instanciar o Repository para cadastrar o Pedido
        $orderCreate = new OrdersRepository();
        $result = $orderCreate->createOrder($this->data['form']);

        // Acesso o IF se o repository retornou true
        if ($result) {
            // Criar a mensagem de sucesso ao cadastrar
            $_SESSION['success'] = "Pedido cadastrado com sucesso!";

            // Redirecionar o usuário para a página de visualizar o pedido recem criado
            header("Location: {$_ENV['URL_ADM']}view-order/$result");

            return;
        } else {
            // Criar a mensagem de erro ao tentar cadastrar
            $this->data['errors'][] = "Pedido não cadastrado!";

            // Chamar o método carregar a view
            $this->viewOrder();
        }
    }

    /**
     * Itens do formulário sem as linhas vazias, reindexados (0, 1, 2...).
     */
    private function filledFormItems(): array
    {
        $items = [];

        foreach ($this->data['form']['items'] ?? [] as $item) {

            if (!is_array($item)) {
                continue;
            }

            $description = trim((string) ($item['description'] ?? ''));
            $quantity = trim((string) ($item['quantity'] ?? ''));

            if ($description === '' && $quantity === '') {
                continue;
            }

            $items[] = [
                'description' => $description,
                'quantity' => $quantity,
                'adms_daman_measurement_units_id' => $item['adms_daman_measurement_units_id'] ?? '',
            ];
        }

        return $items;
    }

    /**
     * "Colar lista de itens": lê o texto colado e acrescenta as linhas
     * ao formulário. Nada é gravado; a pessoa confere e cadastra.
     */
    private function applyPastedList(): void
    {
        $text = (string) ($this->data['form']['paste_list'] ?? '');

        $ordersRepository = new OrdersRepository();
        $parser = new OrderItemsListParser($ordersRepository->getAllMeasurementUnitsSelect() ?: []);
        $parsed = $parser->parse($text);

        if (empty($parsed)) {
            $this->data['errors'][] = 'Cole pelo menos uma linha com um item.';
            $this->data['paste_modal_open'] = true;
            return;
        }

        $this->data['form']['items'] = array_merge($this->filledFormItems(), $parsed);

        // Texto já usado: não volta para a janela
        unset($this->data['form']['paste_list']);

        $toReview = count(array_filter($parsed, fn ($item) => $item['review']));

        $_SESSION['info'] = count($parsed) . ' itens adicionados da lista.'
            . ($toReview ? " {$toReview} precisam de conferência (destacados em amarelo)." : ' Confira antes de cadastrar.');
    }

    /**
     * "Copiar de pedido anterior": copia os itens do pedido escolhido
     * (descrição, quantidade solicitada e unidade). Nada é gravado.
     */
    private function applyCopiedOrder(): void
    {
        $orderId = (int) ($this->data['form']['copy_from_order_id'] ?? 0);

        if ($orderId <= 0) {
            $this->data['errors'][] = 'Escolha um pedido na lista.';
            $this->data['copy_modal_open'] = true;
            return;
        }

        $ordersRepository = new OrdersRepository();
        $order = $ordersRepository->getOrder($orderId);

        // Só copia pedido de obra que o usuário acessa (o ID pode ser alterado no HTML)
        $projectAccessService = new ProjectAccessService();

        if (!$order || !$projectAccessService->canAccessProject((int) $_SESSION['user_id'], (int) $order['adms_daman_project_id'])) {

            GenerateLog::generateLog("error", "Tentativa de copiar itens de pedido sem acesso", [
                'user_id' => (int) $_SESSION['user_id'],
                'order_id' => $orderId,
            ]);

            $this->data['errors'][] = 'Pedido não encontrado.';
            return;
        }

        $copied = [];

        foreach ($ordersRepository->getCopyItemsByOrderIds([$orderId])[$orderId] ?? [] as $item) {
            $copied[] = [
                'description' => $item['description'],
                'quantity' => NormalizeDecimal::toInput($item['quantity'], true),
                'adms_daman_measurement_units_id' => $item['adms_daman_measurement_units_id'],
            ];
        }

        // Substitui os itens do formulário, ou soma a eles se a caixinha foi marcada
        $keep = !empty($this->data['form']['copy_append']) ? $this->filledFormItems() : [];

        $this->data['form']['items'] = array_merge($keep, $copied);

        $_SESSION['info'] = count($copied) . " itens copiados do pedido {$orderId}. Confira as quantidades antes de cadastrar.";
    }

    /**
     * Carregar os pedidos da janela "Copiar de pedido anterior".
     *
     * Por padrão, os 20 mais recentes da obra escolhida no formulário
     * (ou de todas as obras do usuário, se nenhuma foi escolhida).
     */
    private function loadCopySources(?array $accessibleProjectIds): void
    {
        $scope = ($this->data['form']['copy_scope'] ?? 'obra') === 'todas' ? 'todas' : 'obra';
        $search = trim((string) ($this->data['form']['copy_q'] ?? ''));
        $projectId = (int) ($this->data['form']['adms_daman_project_id'] ?? 0);

        $ordersRepository = new OrdersRepository();

        $this->data['copy'] = [
            'scope' => $scope,
            'q' => $search,
            'has_project' => $projectId > 0,
            'orders' => $ordersRepository->getCopySourceOrders(
                $accessibleProjectIds,
                ($scope === 'obra' && $projectId > 0) ? $projectId : null,
                $search
            ),
        ];
    }
}
