<?php

namespace App\admsDaman\Controllers\Services;

use App\admsDaman\Models\Repository\ButtonPermissionUserRepository;
use App\admsDaman\Models\Repository\MenuPermissionUserRepository;
use App\admsDaman\Models\Repository\UsersAccessLevelsRepository;

/**
 * Serviço responsável por configurar os elementos da página, como título, menu ativo e permissões de botões, com base no nível de acesso do usuário.
 */
class PageLayoutService
{
    public function configurePageElements(array $data): array
    {
        // Array com os itens de menu
        $menu = ['ListEmployees', 'EmployeeAlerts', 'Dashboard', 'ListUsers', 'ListOrders', 'ListPurchasings', 'ListProjects', 'ListSuppliers', 'ListAccessLevels', 'ListCategories', 'ListPackages', 'ListGroupsPages', 'ListPages', 'ListMaterialStock', 'ListBudgets','ListNfes', 'ListPurchaseDocuments', 'ListDirectExpenses', 'ListFinancialDisbursements', 'ReportsAccountsPayable', 'PaymentProvision', 'DigitalCertificate'];

        // Verificar se o usuário tem o nível de acesso Super Administrador.
        // Nivel de acesso Super Administrador tem acesso a todas as páginas/funcionalidades do sistema, então não é necessário verificar as permissões de botões para este nível de acesso.
        $usersAccessLevels = new UsersAccessLevelsRepository(); // Instanciar o repositório para verificar o nível de acesso do usuário

        $userLevels = $usersAccessLevels->getUserAccessLevelsArray($_SESSION['user_id']);

        if (is_array($userLevels) && in_array(1, $userLevels)) { // Verificar se o usuário tem o nível de acesso Super Administrador (id 1)
            return array_merge($data, ['menuPermission' => $menu]);
        }

        // Definir o título da página
        $pageElements['title_head'] = $data['title_head'] ?? '';

        // Ativar o item de menu
        $pageElements['menu'] = $data['menu'] ?? '';

        // Apresentar ou ocultar botão
        $buttonPermission = new ButtonPermissionUserRepository();
        $pageElements['buttonPermissions'] = $buttonPermission->buttonPermission($data['buttonPermissions'] ?? []);

        $menuPermission = new MenuPermissionUserRepository();
        $pageElements['menuPermission'] = $menuPermission->menuPermission($menu);

        return $pageElements;
    }
}
