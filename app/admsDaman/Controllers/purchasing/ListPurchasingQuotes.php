<?php

namespace App\admsDaman\Controllers\purchasing;

use App\admsDaman\Controllers\Services\PageLayoutService;
use App\admsDaman\Controllers\Services\PaginationService;
use App\admsDaman\Models\Repository\ProjectsRepository;
use App\admsDaman\Models\Repository\PurchasingQuoteRepository;
use App\admsDaman\Views\Services\LoadViewService;

class ListPurchasingQuotes
{
    /** @var array|string|null $dados Recebe os dados que devem ser enviados para a View */
    private array|string|null $data = null;

    /** @var int $page Recebe a quantidade de registros que deve retornar do banco de dados para ser usado na paginação*/
    private int $limitResult = 10;

    public function index(string|int $page = 1): void
    {
        // Filtros vêm do POST (ao filtrar) ou do GET (ao trocar de página, pelo link da paginação)
        $this->data['search'] = ($_SERVER['REQUEST_METHOD'] === 'POST'
            ? filter_input_array(INPUT_POST, FILTER_UNSAFE_RAW)
            : filter_input_array(INPUT_GET, FILTER_UNSAFE_RAW)) ?? [];

        // Campos internos que não são filtros
        unset($this->data['search']['url'], $this->data['search']['csrf_token'], $this->data['search']['submit']);

        $listPurchasingsQuotes = new PurchasingQuoteRepository();

        $this->data['purchasingsQuote'] = $listPurchasingsQuotes->getAllPurchasingsQuotes(
            (int) $page,
            (int) $this->limitResult,
            $this->data['search']
        );

        // A contagem usa os MESMOS filtros da listagem (só pendentes)
        $this->data['pagination'] = PaginationService::generatePagination(
            $listPurchasingsQuotes->getAmountPurchasingQuotes($this->data['search']),
            (int) $this->limitResult,
            (int) $page,
            'list-purchasing-quotes',
            $this->data['search']
        );

        $this->data['purchasing_number'] = $this->data['search'];

        // Instanciar o repositório para preencher os selects.
        $getAllProjectsSelect = new ProjectsRepository();
        $this->data['getAllProjectsSelect'] = $getAllProjectsSelect->getAllProjectsSelect();

        // Configurar os elementos da página
        $pageElements = [
            'title_head' => "Listar Compras",
            'menu' => "list-purchasing-quotes",
            'buttonPermissions' => ["ViewPurchasingQuote"],
        ];

        $pageLayoutService = new PageLayoutService();
        $this->data = array_merge($this->data, $pageLayoutService->configurePageElements($pageElements));

        // Carregar a VIEW
        $loadView = new LoadViewService("admsDaman/Views/purchasing/listQuotes", $this->data);
        $loadView->loadView();
    }
}
