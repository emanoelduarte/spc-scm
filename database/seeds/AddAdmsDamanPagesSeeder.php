<?php

declare(strict_types=1);

use Phinx\Seed\AbstractSeed;

class AddAdmsDamanPagesSeeder extends AbstractSeed
{
    /**
     * Cadastra pagina na tabela `adms_daman_pages` se ainda não existirem.
     *
     * Este método é executado para popular a tabela `adms_daman_pages` com registros iniciais dos paginas.
     * Primeiro, verifica se já existe pagina na tabela com base no name. 
     * Se o pagina não existir, os dados são inseridos na tabela.
     * 
     * @return void
     */
    public function run(): void
    {

        // Variável para receber os dados a serem inseridos
        $data = [];

        // Variável para receber os dados que devem ser validados antes de cadastrar
        $pages = [
            ['name' => 'Dashboard', 'controller' => 'Dashboard', 'controller_url' => 'dashboard', 'directory' => 'dashboard', 'obs' => 'Página inicial do administrativo.', 'public_page' => 0, 'page_status' => 1, 'adms_daman_packages_page_id' => 1, 'adms_daman_groups_page_id' => 1],

            ['name' => 'Cadastrar Usuário', 'controller' => 'CreateUser', 'controller_url' => 'create-user', 'directory' => 'users', 'obs' => 'Página com o formulário cadastrar usuário.', 'public_page' => 0, 'page_status' => 1, 'adms_daman_packages_page_id' => 1, 'adms_daman_groups_page_id' => 2],
            ['name' => 'Listar Usuários', 'controller' => 'ListUsers', 'controller_url' => 'list-users', 'directory' => 'users', 'obs' => 'Página para listar o usuários.', 'public_page' => 0, 'page_status' => 1, 'adms_daman_packages_page_id' => 1, 'adms_daman_groups_page_id' => 2],
            ['name' => 'Visualizar Usuário', 'controller' => 'ViewUser', 'controller_url' => 'view-user', 'directory' => 'users', 'obs' => 'Página apresentar os detalhes do usuário.', 'public_page' => 0, 'page_status' => 1, 'adms_daman_packages_page_id' => 1, 'adms_daman_groups_page_id' => 2],
            ['name' => 'Editar Usuário', 'controller' => 'UpdateUser', 'controller_url' => 'update-user', 'directory' => 'users', 'obs' => 'Página com o formulário editar usuário.', 'public_page' => 0, 'page_status' => 1, 'adms_daman_packages_page_id' => 1, 'adms_daman_groups_page_id' => 2],
            ['name' => 'Editar Senha do Usuário', 'controller' => 'UpdatePasswordUser', 'controller_url' => 'update-password-user', 'directory' => 'users', 'obs' => 'Página com o formulário editar senha do usuário.', 'public_page' => 0, 'page_status' => 1, 'adms_daman_packages_page_id' => 1, 'adms_daman_groups_page_id' => 2],
            ['name' => 'Visualizar Perfil', 'controller' => 'ViewProfile', 'controller_url' => 'view-profile', 'directory' => 'users', 'obs' => 'Página para visualizar o perfil do usuário.', 'public_page' => 0, 'page_status' => 1, 'adms_daman_packages_page_id' => 1, 'adms_daman_groups_page_id' => 2],
            ['name' => 'Apagar Usuário', 'controller' => 'DeleteUser', 'controller_url' => 'delete-user', 'directory' => 'users', 'obs' => 'Página para apagar o usuário do banco de dados.', 'public_page' => 0, 'page_status' => 1, 'adms_daman_packages_page_id' => 1, 'adms_daman_groups_page_id' => 2],

            ['name' => 'Cadastrar Nível de Acesso', 'controller' => 'CreateAccessLevel', 'controller_url' => 'create-access-level', 'directory' => 'accessLevels', 'obs' => 'Página com o formulário cadastrar nível de acesso.', 'public_page' => 0, 'page_status' => 1, 'adms_daman_packages_page_id' => 1, 'adms_daman_groups_page_id' => 3],
            ['name' => 'Listar Níveis de Acesso', 'controller' => 'ListAccessLevels', 'controller_url' => 'list-access-levels', 'directory' => 'accessLevels', 'obs' => 'Página para listar o níveis de acesso.', 'public_page' => 0, 'page_status' => 1, 'adms_daman_packages_page_id' => 1, 'adms_daman_groups_page_id' => 3],
            ['name' => 'Visualizar Nível de Acesso', 'controller' => 'ViewAccessLevel', 'controller_url' => 'view-access-level', 'directory' => 'accessLevels', 'obs' => 'Página apresentar os detalhes do nível de acesso.', 'public_page' => 0, 'page_status' => 1, 'adms_daman_packages_page_id' => 1, 'adms_daman_groups_page_id' => 3],
            ['name' => 'Editar Nível de Acesso', 'controller' => 'UpdateAccessLevel', 'controller_url' => 'update-access-level', 'directory' => 'accessLevels', 'obs' => 'Página com o formulário editar nível de acesso.', 'public_page' => 0, 'page_status' => 1, 'adms_daman_packages_page_id' => 1, 'adms_daman_groups_page_id' => 3],
            ['name' => 'Apagar Nível de Acesso', 'controller' => 'DeleteAccessLevel', 'controller_url' => 'delete-access-level', 'directory' => 'accessLevels', 'obs' => 'Página para apagar o nível de acessodo banco de dados.', 'public_page' => 0, 'page_status' => 1, 'adms_daman_packages_page_id' => 1, 'adms_daman_groups_page_id' => 3],
            ['name' => 'Editar Nível de Acesso do Usuário', 'controller' => 'UpdateUserAccessLevels', 'controller_url' => 'update-user-access-levels', 'directory' => 'accessLevels', 'obs' => 'Página com o checkbox editar nível de acesso.', 'public_page' => 0, 'page_status' => 1, 'adms_daman_packages_page_id' => 1, 'adms_daman_groups_page_id' => 3],
            ['name' => 'Sincronizar páginas', 'controller' => 'AccessLevelPageSync', 'controller_url' => 'access-level-page-sync', 'directory' => 'accessLevels', 'obs' => 'Controller responsável pela sincronização de páginas', 'public_page' => 0, 'page_status' => 1, 'adms_daman_packages_page_id' => 1, 'adms_daman_groups_page_id' => 3],


            ['name' => 'Cadastrar Pacote', 'controller' => 'CreatePackage', 'controller_url' => 'create-package', 'directory' => 'packages', 'obs' => 'Página com o formulário cadastrar pacote.', 'public_page' => 0, 'page_status' => 1, 'adms_daman_packages_page_id' => 1, 'adms_daman_groups_page_id' => 4],
            ['name' => 'Listar Pacotes', 'controller' => 'ListPackages', 'controller_url' => 'list-packages', 'directory' => 'packages', 'obs' => 'Página para listar o pacotes.', 'public_page' => 0, 'page_status' => 1, 'adms_daman_packages_page_id' => 1, 'adms_daman_groups_page_id' => 4],
            ['name' => 'Visualizar Pacote', 'controller' => 'ViewPackage', 'controller_url' => 'view-package', 'directory' => 'packages', 'obs' => 'Página apresentar os detalhes do pacote.', 'public_page' => 0, 'page_status' => 1, 'adms_daman_packages_page_id' => 1, 'adms_daman_groups_page_id' => 4],
            ['name' => 'Editar Pacote', 'controller' => 'UpdatePackage', 'controller_url' => 'update-package', 'directory' => 'packages', 'obs' => 'Página com o formulário editar pacote.', 'public_page' => 0, 'page_status' => 1, 'adms_daman_packages_page_id' => 1, 'adms_daman_groups_page_id' => 4],
            ['name' => 'Apagar Pacote', 'controller' => 'DeletePackage', 'controller_url' => 'delete-package', 'directory' => 'packages', 'obs' => 'Página para apagar o pacote do banco de dados.', 'public_page' => 0, 'page_status' => 1, 'adms_daman_packages_page_id' => 1, 'adms_daman_groups_page_id' => 4],

            ['name' => 'Cadastrar Grupo de Página', 'controller' => 'CreateGroupPage', 'controller_url' => 'create-group-page', 'directory' => 'groupsPages', 'obs' => 'Página com o formulário cadastrar grupo de página.', 'public_page' => 0, 'page_status' => 1, 'adms_daman_packages_page_id' => 1, 'adms_daman_groups_page_id' => 5],
            ['name' => 'Listar Grupos de Páginas', 'controller' => 'ListGroupsPages', 'controller_url' => 'list-groups-pages', 'directory' => 'groupsPages', 'obs' => 'Página para listar o grupos de páginas.', 'public_page' => 0, 'page_status' => 1, 'adms_daman_packages_page_id' => 1, 'adms_daman_groups_page_id' => 5],
            ['name' => 'Visualizar Grupo de Página', 'controller' => 'ViewGroupPage', 'controller_url' => 'view-group-page', 'directory' => 'groupsPages', 'obs' => 'Página apresentar os detalhes do grupo de página.', 'public_page' => 0, 'page_status' => 1, 'adms_daman_packages_page_id' => 1, 'adms_daman_groups_page_id' => 5],
            ['name' => 'Editar Grupo de Página', 'controller' => 'UpdateGroupPage', 'controller_url' => 'update-group-page', 'directory' => 'groupsPages', 'obs' => 'Página com o formulário editar grupo de página.', 'public_page' => 0, 'page_status' => 1, 'adms_daman_packages_page_id' => 1, 'adms_daman_groups_page_id' => 5],
            ['name' => 'Apagar Grupo de Página', 'controller' => 'DeleteGroupPage', 'controller_url' => 'delete-group-page', 'directory' => 'groupsPages', 'obs' => 'Página para apagar o grupo de página do banco de dados.', 'public_page' => 0, 'page_status' => 1, 'adms_daman_packages_page_id' => 1, 'adms_daman_groups_page_id' => 5],

            ['name' => 'Cadastrar Página', 'controller' => 'CreatePage', 'controller_url' => 'create-page', 'directory' => 'pages', 'obs' => 'Página com o formulário cadastrar página.', 'public_page' => 0, 'page_status' => 1, 'adms_daman_packages_page_id' => 1, 'adms_daman_groups_page_id' => 6],
            ['name' => 'Listar Páginas', 'controller' => 'ListPages', 'controller_url' => 'list-pages', 'directory' => 'pages', 'obs' => 'Página para listar o páginas.', 'public_page' => 0, 'page_status' => 1, 'adms_daman_packages_page_id' => 1, 'adms_daman_groups_page_id' => 6],
            ['name' => 'Visualizar Página', 'controller' => 'ViewPage', 'controller_url' => 'view-group-page', 'directory' => 'pages', 'obs' => 'Página apresentar os detalhes do página.', 'public_page' => 0, 'page_status' => 1, 'adms_daman_packages_page_id' => 1, 'adms_daman_groups_page_id' => 6],
            ['name' => 'Editar Página', 'controller' => 'UpdatePage', 'controller_url' => 'update-group-page', 'directory' => 'pages', 'obs' => 'Página com o formulário editar página.', 'public_page' => 0, 'page_status' => 1, 'adms_daman_packages_page_id' => 1, 'adms_daman_groups_page_id' => 6],
            ['name' => 'Apagar Página', 'controller' => 'DeletePage', 'controller_url' => 'delete-group-page', 'directory' => 'pages', 'obs' => 'Página para apagar o página do banco de dados.', 'public_page' => 0, 'page_status' => 1, 'adms_daman_packages_page_id' => 1, 'adms_daman_groups_page_id' => 6],

            ['name' => 'Página de Login', 'controller' => 'Login', 'controller_url' => 'login', 'directory' => 'login', 'obs' => 'Página com o formulário de login.', 'public_page' => 1, 'page_status' => 1, 'adms_daman_packages_page_id' => 1, 'adms_daman_groups_page_id' => 7],
            ['name' => 'Recuperar Senha', 'controller' => 'ForgotPassword', 'controller_url' => 'forgot-password', 'directory' => 'login', 'obs' => 'Página com o formulário para recuperar a senha.', 'public_page' => 1, 'page_status' => 1, 'adms_daman_packages_page_id' => 1, 'adms_daman_groups_page_id' => 7],
            ['name' => 'Cadastrar Nova Senha', 'controller' => 'ResetPassword', 'controller_url' => 'reset-password', 'directory' => 'login', 'obs' => 'Página com o formulário cadastrar nova senha no login.', 'public_page' => 1, 'page_status' => 1, 'adms_daman_packages_page_id' => 1, 'adms_daman_groups_page_id' => 7],
            ['name' => 'Sair do Administrativo', 'controller' => 'Logout', 'controller_url' => 'logout', 'directory' => 'login', 'obs' => 'Deslogar do sistema administrativo.', 'public_page' => 1, 'page_status' => 1, 'adms_daman_packages_page_id' => 1, 'adms_daman_groups_page_id' => 7],

            // Páginas de Erro
            ['name' => 'Erro 403', 'controller' => 'Error403', 'controller_url' => 'logout', 'directory' => 'errors', 'obs' => 'Erro que deve apresentado quando não encontrar a página.', 'public_page' => 1, 'page_status' => 1, 'adms_daman_packages_page_id' => 1, 'adms_daman_groups_page_id' => 8],
            ['name' => 'Acesso Negado à Páginas', 'controller' => 'AccessDeniedController', 'controller_url' => 'access-denied-controller', 'directory' => 'errors', 'obs' => 'Exibe mensagem de erro conforme o erro gerado', 'public_page' => 1, 'page_status' => 1, 'adms_daman_packages_page_id' => 1, 'adms_daman_groups_page_id' => 8],

            // Páginas Fornecedores
            ['name' => 'Cadastrar Fornecedor', 'controller' => 'CreateSupplier', 'controller_url' => 'create-supplier', 'directory' => 'suppliers', 'obs' => 'Página para cadastrar fornecedor', 'public_page' => 0, 'page_status' => 1, 'adms_daman_packages_page_id' => 1, 'adms_daman_groups_page_id' => 9],
            ['name' => 'Listar Fornecedores', 'controller' => 'ListSuppliers', 'controller_url' => 'list-suppliers', 'directory' => 'suppliers', 'obs' => 'Página para listar fornecedores', 'public_page' => 0, 'page_status' => 1, 'adms_daman_packages_page_id' => 1, 'adms_daman_groups_page_id' => 9],
            ['name' => 'Visualizar Fornecedor', 'controller' => 'ViewSupplier', 'controller_url' => 'view-supplier', 'directory' => 'suppliers', 'obs' => 'Página para visualizar fornecedor', 'public_page' => 0, 'page_status' => 1, 'adms_daman_packages_page_id' => 1, 'adms_daman_groups_page_id' => 9],
            ['name' => 'Editar Fornecedor', 'controller' => 'UpdateSupplier', 'controller_url' => 'update-supplier', 'directory' => 'suppliers', 'obs' => 'Página para atualizar fornecedor', 'public_page' => 0, 'page_status' => 1, 'adms_daman_packages_page_id' => 1, 'adms_daman_groups_page_id' => 9],
            ['name' => 'Apagar Fornecedor', 'controller' => 'DeleteSupplier', 'controller_url' => 'delete-supplier', 'directory' => 'suppliers', 'obs' => 'Página para apagar fornecedor', 'public_page' => 0, 'page_status' => 1, 'adms_daman_packages_page_id' => 1, 'adms_daman_groups_page_id' => 9],

            // Páginas Pedidos
            ['name' => 'Criar Pedidos', 'controller' => 'CreateOrder', 'controller_url' => 'create-order', 'directory' => 'orders', 'obs' => 'Página para criar pedido', 'public_page' => 0, 'page_status' => 1, 'adms_daman_packages_page_id' => 1, 'adms_daman_groups_page_id' => 10],
            ['name' => 'Listar Pedidos', 'controller' => 'ListOrders', 'controller_url' => 'list-orders', 'directory' => 'orders', 'obs' => 'Página para listar pedidos', 'public_page' => 0, 'page_status' => 1, 'adms_daman_packages_page_id' => 1, 'adms_daman_groups_page_id' => 10],
            ['name' => 'Visualizar Pedido', 'controller' => 'ViewOrder', 'controller_url' => 'view-order', 'directory' => 'orders', 'obs' => 'Página para visualizar pedido', 'public_page' => 0, 'page_status' => 1, 'adms_daman_packages_page_id' => 1, 'adms_daman_groups_page_id' => 10],
            ['name' => 'Editar Pedido Compra', 'controller' => 'UpdateOrder', 'controller_url' => 'update-order', 'directory' => 'orders', 'obs' => 'Página para editar pedido do tipo compra', 'public_page' => 0, 'page_status' => 1, 'adms_daman_packages_page_id' => 1, 'adms_daman_groups_page_id' => 10],
            ['name' => 'Editar Pedido Locação', 'controller' => 'UpdateRentalOrder', 'controller_url' => 'update-rental-order', 'directory' => 'orders', 'obs' => 'Página para editar pedido do tipo locação', 'public_page' => 0, 'page_status' => 1, 'adms_daman_packages_page_id' => 1, 'adms_daman_groups_page_id' => 10],
            ['name' => 'Apagar Pedido', 'controller' => 'DeleteOrder', 'controller_url' => 'delete-order', 'directory' => 'orders', 'obs' => 'Página para deletar pedido', 'public_page' => 0, 'page_status' => 1, 'adms_daman_packages_page_id' => 1, 'adms_daman_groups_page_id' => 10],
            ['name' => 'Apagar Item do Pedido', 'controller' => 'DeleteItem', 'controller_url' => 'delete-item', 'directory' => 'orders', 'obs' => 'Página para deletar pedido', 'public_page' => 0, 'page_status' => 1, 'adms_daman_packages_page_id' => 1, 'adms_daman_groups_page_id' => 10],

            // Páginas Categorias
            ['name' => 'Criar Categoria', 'controller' => 'CreateCategory', 'controller_url' => 'create-category', 'directory' => 'categories', 'obs' => 'Página para criar categoria', 'public_page' => 0, 'page_status' => 1, 'adms_daman_packages_page_id' => 1, 'adms_daman_groups_page_id' => 11],
            ['name' => 'Listar Categorias', 'controller' => 'ListCategories', 'controller_url' => 'list-categories', 'directory' => 'categories', 'obs' => 'Página para listar categorias', 'public_page' => 0, 'page_status' => 1, 'adms_daman_packages_page_id' => 1, 'adms_daman_groups_page_id' => 11],
            ['name' => 'Visualizar Categoria', 'controller' => 'ViewCategory', 'controller_url' => 'view-category', 'directory' => 'categories', 'obs' => 'Página para visualizar Categoria', 'public_page' => 0, 'page_status' => 1, 'adms_daman_packages_page_id' => 1, 'adms_daman_groups_page_id' => 11],
            ['name' => 'Editar Categoria', 'controller' => 'UpdateCategory', 'controller_url' => 'update-category', 'directory' => 'categories', 'obs' => 'Página para editar categoria', 'public_page' => 0, 'page_status' => 1, 'adms_daman_packages_page_id' => 1, 'adms_daman_groups_page_id' => 11],
            ['name' => 'Apagar Categoria', 'controller' => 'DeleteCategory', 'controller_url' => 'delete-category', 'directory' => 'categories', 'obs' => 'Página para deletar categoria', 'public_page' => 0, 'page_status' => 1, 'adms_daman_packages_page_id' => 1, 'adms_daman_groups_page_id' => 11],

            // Páginas Projetos
            ['name' => 'Criar Obra', 'controller' => 'CreateProject', 'controller_url' => 'create-project', 'directory' => 'projects', 'obs' => 'Página para criar obra', 'public_page' => 0, 'page_status' => 1, 'adms_daman_packages_page_id' => 1, 'adms_daman_groups_page_id' => 12],
            ['name' => 'Listar Obras', 'controller' => 'ListProjects', 'controller_url' => 'list-projects', 'directory' => 'projects', 'obs' => 'Página para listar obras', 'public_page' => 0, 'page_status' => 1, 'adms_daman_packages_page_id' => 1, 'adms_daman_groups_page_id' => 12],
            ['name' => 'Visualizar Obra', 'controller' => 'ViewProject', 'controller_url' => 'view-project', 'directory' => 'projects', 'obs' => 'Página para visualizar Obra', 'public_page' => 0, 'page_status' => 1, 'adms_daman_packages_page_id' => 1, 'adms_daman_groups_page_id' => 12],
            ['name' => 'Editar Obra', 'controller' => 'UpdateProject', 'controller_url' => 'update-project', 'directory' => 'projects', 'obs' => 'Página para editar Obra', 'public_page' => 0, 'page_status' => 1, 'adms_daman_packages_page_id' => 1, 'adms_daman_groups_page_id' => 12],
            ['name' => 'Apagar Obra', 'controller' => 'DeleteProject', 'controller_url' => 'delete-project', 'directory' => 'projects', 'obs' => 'Página para deletar Obra', 'public_page' => 0, 'page_status' => 1, 'adms_daman_packages_page_id' => 1, 'adms_daman_groups_page_id' => 12],
            ['name' => 'Editar Obras Associadas ao Usuário', 'controller' => 'UpdateUserProjectAssociate', 'controller_url' => 'update-user-project-associate', 'directory' => 'projects', 'obs' => 'Página para editar a obra associada ao usuário', 'public_page' => 0, 'page_status' => 1, 'adms_daman_packages_page_id' => 1, 'adms_daman_groups_page_id' => 12],

            


            // Páginas Compras
            ['name' => 'Gerar Compra', 'controller' => 'GeneratePurchasing', 'controller_url' => 'generate-purchasing', 'directory' => 'purchasing', 'obs' => 'Página para gerar compra', 'public_page' => 0, 'page_status' => 1, 'adms_daman_packages_page_id' => 1, 'adms_daman_groups_page_id' => 13],
            ['name' => 'Cancelar Compra', 'controller' => 'CancelPurchasing', 'controller_url' => 'cancel-purchasing', 'directory' => 'purchasing', 'obs' => 'Página para cancelar compra', 'public_page' => 0, 'page_status' => 1, 'adms_daman_packages_page_id' => 1, 'adms_daman_groups_page_id' => 13],
            ['name' => 'Listar Compras', 'controller' => 'ListPurchasings', 'controller_url' => 'list-purchasings', 'directory' => 'purchasing', 'obs' => 'Página para listar compras', 'public_page' => 0, 'page_status' => 1, 'adms_daman_packages_page_id' => 1, 'adms_daman_groups_page_id' => 13],
            ['name' => 'Visualizar Compra', 'controller' => 'ViewPurchasing', 'controller_url' => 'view-purchasing', 'directory' => 'purchasing', 'obs' => 'Página para visualizar compra', 'public_page' => 0, 'page_status' => 1, 'adms_daman_packages_page_id' => 1, 'adms_daman_groups_page_id' => 13],
            ['name' => 'Apagar Compra', 'controller' => 'DeletePurchasing', 'controller_url' => 'delete-purchasing', 'directory' => 'purchasing', 'obs' => 'Página para deletar compra', 'public_page' => 0, 'page_status' => 1, 'adms_daman_packages_page_id' => 1, 'adms_daman_groups_page_id' => 13],
            ['name' => 'Criar Compra para aprovação', 'controller' => 'CreatePurchasingQuote', 'controller_url' => 'create-purchasing-quote', 'directory' => 'purchasing', 'obs' => 'Página para cadastrar compra na área de espera.', 'public_page' => 0, 'page_status' => 1, 'adms_daman_packages_page_id' => 1, 'adms_daman_groups_page_id' => 13],
            ['name' => 'Listar Compras Pendendes', 'controller' => 'ListPurchasingQuotes', 'controller_url' => 'list-purchasing-quotes', 'directory' => 'purchasing', 'obs' => 'Página listar as compras pendendes de aprovação.', 'public_page' => 0, 'page_status' => 1, 'adms_daman_packages_page_id' => 1, 'adms_daman_groups_page_id' => 13],
            ['name' => 'Visualizar Compras Pendendes', 'controller' => 'ViewPurchasingQuote', 'controller_url' => 'view-purchasing-quote', 'directory' => 'purchasing', 'obs' => 'Página visualizar os detalhes de uma compra pendende de aprovação.', 'public_page' => 0, 'page_status' => 1, 'adms_daman_packages_page_id' => 1, 'adms_daman_groups_page_id' => 13],
            ['name' => 'Aprovar Compra', 'controller' => 'ApprovePurchasingQuote', 'controller_url' => 'approve-pruchasing-quote', 'directory' => 'purchasing', 'obs' => 'Controller de aprovação de compras', 'public_page' => 0, 'page_status' => 1, 'adms_daman_packages_page_id' => 1, 'adms_daman_groups_page_id' => 13],
            ['name' => 'Rejeitar Compra', 'controller' => 'RejectPurchasingQuote', 'controller_url' => 'reject-pruchasing-quote', 'directory' => 'purchasing', 'obs' => 'Controller de rejeição de compras', 'public_page' => 0, 'page_status' => 1, 'adms_daman_packages_page_id' => 1, 'adms_daman_groups_page_id' => 13],

            // Permissions
            ['name' => 'Editar Permissão', 'controller' => 'ListAccessLevelsPermissions', 'controller_url' => 'list-access-levels-permissions', 'directory' => 'permission', 'obs' => 'Página para editar permissão', 'public_page' => 0, 'page_status' => 1, 'adms_daman_packages_page_id' => 1, 'adms_daman_groups_page_id' => 14],

            // Pdfs
            ['name' => 'Gerar PDF Compra', 'controller' => 'GeneratePdfPurchasing', 'controller_url' => 'generate-pdf-purchasing', 'directory' => 'pdfs', 'obs' => 'Página para gerar PDF de Compras', 'public_page' => 0, 'page_status' => 1, 'adms_daman_packages_page_id' => 1, 'adms_daman_groups_page_id' => 15],

            // Páginas Estoque
            ['name' => 'Criar Item de Material de Estoque', 'controller' => 'CreateMaterialStock', 'controller_url' => 'create-material-stock', 'directory' => 'materialstock', 'obs' => 'Página para cadastrar novo item no estoque', 'public_page' => 0, 'page_status' => 1, 'adms_daman_packages_page_id' => 1, 'adms_daman_groups_page_id' => 16],
            ['name' => 'Criar Movimentação de Material do Estoque', 'controller' => 'CreateStockMovement', 'controller_url' => 'create-stock-movement', 'directory' => 'materialstock', 'obs' => 'Página para cadastrar nova movimentação no estoque', 'public_page' => 0, 'page_status' => 1, 'adms_daman_packages_page_id' => 1, 'adms_daman_groups_page_id' => 16],
            ['name' => 'Listar Materiais do Estoque', 'controller' => 'ListMaterialStock', 'controller_url' => 'list-material-stock', 'directory' => 'materialstock', 'obs' => 'Página para listar itens do estoque', 'public_page' => 0, 'page_status' => 1, 'adms_daman_packages_page_id' => 1, 'adms_daman_groups_page_id' => 16],
            ['name' => 'Editar Materiais do Estoque', 'controller' => 'UpdateMaterialStock', 'controller_url' => 'update-material-stock', 'directory' => 'materialstock', 'obs' => 'Página para editar itens do estoque', 'public_page' => 0, 'page_status' => 1, 'adms_daman_packages_page_id' => 1, 'adms_daman_groups_page_id' => 16],
            ['name' => 'Visualizar Materiais do Estoque', 'controller' => 'ViewMaterialStock', 'controller_url' => 'view-material-stock', 'directory' => 'materialstock', 'obs' => 'Página para visualizar itens do estoque', 'public_page' => 0, 'page_status' => 1, 'adms_daman_packages_page_id' => 1, 'adms_daman_groups_page_id' => 16],

            // Conteúdos especificos por nível de acesso
            ['name' => 'Conteúdo Solicitante de compra', 'controller' => 'PurchaseContent', 'controller_url' => 'purchase-content', 'directory' => 'content', 'obs' => 'Conteúdo exclusivo para solicitantes de compra e usuários com permissão', 'public_page' => 0, 'page_status' => 1, 'adms_daman_packages_page_id' => 1, 'adms_daman_groups_page_id' => 17],

            ['name' => 'Conteúdo Comprador', 'controller' => 'BuyerContent', 'controller_url' => 'buyer-content', 'directory' => 'content', 'obs' => 'Conteúdo exclusivo do comprador e de usuários com permissão', 'public_page' => 0, 'page_status' => 1, 'adms_daman_packages_page_id' => 1, 'adms_daman_groups_page_id' => 17],

            // Orçamentos de obras
            ['name' => 'Listar Orçamento de Obra', 'controller' => 'ListBudgets', 'controller_url' => 'list-budgets', 'directory' => 'budgets', 'obs' => 'Página de listagem de orçamento de obras', 'public_page' => 0, 'page_status' => 1, 'adms_daman_packages_page_id' => 1, 'adms_daman_groups_page_id' => 18],
            ['name' => 'Criar Orçamento de Obra', 'controller' => 'CreateBudget', 'controller_url' => 'create-budget', 'directory' => 'budgets', 'obs' => 'Página de criação de orçamento de obras', 'public_page' => 0, 'page_status' => 1, 'adms_daman_packages_page_id' => 1, 'adms_daman_groups_page_id' => 18],
            ['name' => 'Criar Item da Etapas', 'controller' => 'CreateBudgetItems', 'controller_url' => 'create-budget-items', 'directory' => 'budgets', 'obs' => 'Página de criação de itens de orçamento de etapas', 'public_page' => 0, 'page_status' => 1, 'adms_daman_packages_page_id' => 1, 'adms_daman_groups_page_id' => 18],

            // NFes
            ['name' => 'Listar Nfe', 'controller' => 'ListNfes', 'controller_url' => 'list-nfes', 'directory' => 'nfes', 'obs' => 'Página de listagem de NF-e', 'public_page' => 0, 'page_status' => 1, 'adms_daman_packages_page_id' => 1, 'adms_daman_groups_page_id' => 19],
            ['name' => 'Certificado Digital', 'controller' => 'DigitalCertificate', 'controller_url' => 'digital-certificate', 'directory' => 'nfes', 'obs' => 'Cadastrar e substituir o certificado digital A1 (e-CNPJ) usado na SEFAZ.', 'public_page' => 0, 'page_status' => 1, 'adms_daman_packages_page_id' => 1, 'adms_daman_groups_page_id' => 19],
            ['name' => 'Checar Nfe e dar como conferida', 'controller' => 'CheckNfe', 'controller_url' => 'check-nfe', 'directory' => 'nfes', 'obs' => 'Página para marcar NF-e como conferida', 'public_page' => 0, 'page_status' => 1, 'adms_daman_packages_page_id' => 1, 'adms_daman_groups_page_id' => 19],
            ['name' => 'Desfazer Conferência da Nfe', 'controller' => 'UncheckNfe', 'controller_url' => 'uncheck-nfe', 'directory' => 'nfes', 'obs' => 'Página para desfazer a conferência da NF-e', 'public_page' => 0, 'page_status' => 1, 'adms_daman_packages_page_id' => 1, 'adms_daman_groups_page_id' => 19],
            ['name' => 'Sincronizar Nfe', 'controller' => 'SyncNfes', 'controller_url' => 'sync-nfes', 'directory' => 'nfes', 'obs' => 'Página para sincronizar NF-e com a SEFAZ', 'public_page' => 0, 'page_status' => 1, 'adms_daman_packages_page_id' => 1, 'adms_daman_groups_page_id' => 19],
            ['name' => 'Solicitar XML da Nfe', 'controller' => 'RequestNfeXml', 'controller_url' => 'request-nfe-xml', 'directory' => 'nfes', 'obs' => 'Página para solicitar o XML completo da NF-e junto à SEFAZ', 'public_page' => 0, 'page_status' => 1, 'adms_daman_packages_page_id' => 1, 'adms_daman_groups_page_id' => 19],
            ['name' => 'Registrar Ciência da Emissão da Nfe', 'controller' => 'ManifestNfeAwareness', 'controller_url' => 'manifest-nfe-awareness', 'directory' => 'nfes', 'obs' => 'Página para registrar Ciência da Emissão da NF-e', 'public_page' => 0, 'page_status' => 1, 'adms_daman_packages_page_id' => 1, 'adms_daman_groups_page_id' => 19],
            ['name' => 'Visualizar DANFE da Nfe', 'controller' => 'ViewNfeDanfe', 'controller_url' => 'view-nfe-danfe', 'directory' => 'nfes', 'obs' => 'Página para gerar e visualizar o DANFE da NF-e', 'public_page' => 0, 'page_status' => 1, 'adms_daman_packages_page_id' => 1, 'adms_daman_groups_page_id' => 19],
            ['name' => 'Baixar XML da Nfe', 'controller' => 'DownloadNfeXml', 'controller_url' => 'download-nfe-xml', 'directory' => 'nfes', 'obs' => 'Página para realizar download do XML completo da NF-e', 'public_page' => 0, 'page_status' => 1, 'adms_daman_packages_page_id' => 1, 'adms_daman_groups_page_id' => 19],

            // Pagamentos
            ['name' => 'Página de Listagem de Compras', 'controller' => 'ListPurchaseDocuments', 'controller_url' => 'list-purchase-documents', 'directory' => 'accountsPayable', 'obs' => 'Página de listagem de documentos de compra', 'public_page' => 0, 'page_status' => 1, 'adms_daman_packages_page_id' => 1, 'adms_daman_groups_page_id' => 20],
            ['name' => 'Criar Documento de Compra', 'controller' => 'CreatePurchaseDocument', 'controller_url' => 'create-purchase-document', 'directory' => 'accountsPayable', 'obs' => 'Página de criação de documento de compra', 'public_page' => 0, 'page_status' => 1, 'adms_daman_packages_page_id' => 1, 'adms_daman_groups_page_id' => 20],
            ['name' => 'Criar Documento de Compra Manual', 'controller' => 'CreateManualPurchaseDocument', 'controller_url' => 'create-manual-purchase-document', 'directory' => 'accountsPayable', 'obs' => 'Página de criação de documento de compra manual', 'public_page' => 0, 'page_status' => 1, 'adms_daman_packages_page_id' => 1, 'adms_daman_groups_page_id' => 20],
            ['name' => 'Criar Condição de pagamento de Compra', 'controller' => 'GetPaymentMethodItems', 'controller_url' => 'get-payment-method-items', 'directory' => 'accountsPayable', 'obs' => 'Página de criação de parcela de compra', 'public_page' => 0, 'page_status' => 1, 'adms_daman_packages_page_id' => 1, 'adms_daman_groups_page_id' => 20],
            ['name' => 'Visualizar Documento de Compra', 'controller' => 'ViewPurchaseDocument', 'controller_url' => 'view-purchase-document', 'directory' => 'accountsPayable', 'obs' => 'Página para visualizar Documento de compra.', 'public_page' => 0, 'page_status' => 1, 'adms_daman_packages_page_id' => 1, 'adms_daman_groups_page_id' => 20],
            ['name' => 'Baixar Parcela de Compra', 'controller' => 'CreatePurchaseInstallmentPayment', 'controller_url' => 'create-purchase-installment-payment', 'directory' => 'accountsPayable', 'obs' => 'Página para baixar parcela de compra.', 'public_page' => 0, 'page_status' => 1, 'adms_daman_packages_page_id' => 1, 'adms_daman_groups_page_id' => 20],
            ['name' => 'Estornar Parcela de Compra', 'controller' => 'ReversePurchaseInstallmentPayment', 'controller_url' => 'reverse-purchase-installment-payment', 'directory' => 'accountsPayable', 'obs' => 'Página para estornar parcela de compra.', 'public_page' => 0, 'page_status' => 1, 'adms_daman_packages_page_id' => 1, 'adms_daman_groups_page_id' => 20],
            ['name' => 'Confirmar Cronograma de Compra FB', 'controller' => 'ConfirmPurchasePaymentSchedule', 'controller_url' => 'confirm-purchase-payment-schedule', 'directory' => 'accountsPayable', 'obs' => 'Página para confirmar o cronograma de compras que estavam como FB.', 'public_page' => 0, 'page_status' => 1, 'adms_daman_packages_page_id' => 1, 'adms_daman_groups_page_id' => 20],
            ['name' => 'Editar Lançamentos', 'controller' => 'EditPurchaseDocument', 'controller_url' => 'dit-purchase-document', 'directory' => 'accountsPayable', 'obs' => 'Página para editar os lançamentos para pagamento.', 'public_page' => 0, 'page_status' => 1, 'adms_daman_packages_page_id' => 1, 'adms_daman_groups_page_id' => 20],
            ['name' => 'Página Deletar Lançamentos', 'controller' => 'DeletePurchaseDocument', 'controller_url' => 'delete-purchase-document', 'directory' => 'accountsPayable', 'obs' => 'Página para deletar lançamentos.', 'public_page' => 0, 'page_status' => 1, 'adms_daman_packages_page_id' => 1, 'adms_daman_groups_page_id' => 20],
            //financial desembolso
            ['name' => 'Criar Despesa Direta', 'controller' => 'CreateDirectExpense', 'controller_url' => 'create-direct-expense', 'directory' => 'financial', 'obs' => 'Página para cadastrar despesas diretas realizadas pela obra.', 'public_page' => 0, 'page_status' => 1, 'adms_daman_packages_page_id' => 1, 'adms_daman_groups_page_id' => 20],
            ['name' => 'Listar Despesas Diretas', 'controller' => 'ListDirectExpenses', 'controller_url' => 'list-direct-expenses', 'directory' => 'financial', 'obs' => 'Página para listar despesas diretas realizadas pelas obras', 'public_page' => 0, 'page_status' => 1, 'adms_daman_packages_page_id' => 1, 'adms_daman_groups_page_id' => 20],
            ['name' => 'Editar Despesa Direta', 'controller' => 'EditDirectExpense', 'controller_url' => 'edit-direct-expenses', 'directory' => 'financial', 'obs' => 'Página para editar despesas diretas realizadas pelas obras', 'public_page' => 0, 'page_status' => 1, 'adms_daman_packages_page_id' => 1, 'adms_daman_groups_page_id' => 20],
            ['name' => 'Cancelar Despesa Direta', 'controller' => 'CancelDirectExpense', 'controller_url' => 'cancel-direct-expenses', 'directory' => 'financial', 'obs' => 'Página para cancelar despesas diretas realizadas pelas obras', 'public_page' => 0, 'page_status' => 1, 'adms_daman_packages_page_id' => 1, 'adms_daman_groups_page_id' => 20],
            ['name' => 'Listar Desembolsos de Obras', 'controller' => 'ListFinancialDisbursements', 'controller_url' => 'list-financial-disbursements', 'directory' => 'financial', 'obs' => 'Visão consolidada dos desembolsos efetivamente realizados nas obras', 'public_page' => 0, 'page_status' => 1,  'adms_daman_packages_page_id' => 1, 'adms_daman_groups_page_id' => 20],
            ['name' => 'Exportar Desembolso de Obras - Excel', 'controller' => 'ExportFinancialDisbursementsExcel', 'controller_url' => 'export-financial-disbursements-excel', 'directory' => 'financial', 'obs' => 'Exporta o relatório consolidado de desembolsos em Excel.', 'public_page' => 0, 'page_status' => 1, 'adms_daman_packages_page_id' => 1, 'adms_daman_groups_page_id' => 20],
            //responsabilidade financeira
            ['name' => 'Criar Obrigação Financeira', 'controller' => 'CreateFinancialObligation', 'controller_url' => 'create-financial-obligation', 'directory' => 'accountsPayable', 'obs' => 'Página para cadastrar obrigação financeira no contas a pagar.', 'public_page' => 0, 'page_status' => 1, 'adms_daman_packages_page_id' => 1, 'adms_daman_groups_page_id' => 20],
            // relatórios financeiros
            ['name' => 'Relatórios de Contas a Pagar', 'controller' => 'ReportsAccountsPayable', 'controller_url' => 'reports-accounts-payable', 'directory' => 'accountsPayable', 'obs' => 'Página para exibir relatórios de contas a pagar por fornecedor e por obra.', 'public_page' => 0, 'page_status' => 1, 'adms_daman_packages_page_id' => 1, 'adms_daman_groups_page_id' => 20],
            ['name' => 'Exportar PDF de Relatório Contas a Pagar', 'controller' => 'ExportAccountsPayablePdf', 'controller_url' => 'export-accounts-payable-pdf', 'directory' => 'accountsPayable', 'obs' => 'Página responsável por exportar os dados do relatório do contas a pagar para PDF.', 'public_page' => 0, 'page_status' => 1, 'adms_daman_packages_page_id' => 1, 'adms_daman_groups_page_id' => 20],
            ['name' => 'Exportar PDF Completo de Relatório Contas a Pagar', 'controller' => 'ExportAccountsPayableCompletePdf', 'controller_url' => 'export-accounts-payable-complete-pdf', 'directory' => 'accountsPayable', 'obs' => 'Página responsável por exportar os dados do relatório do contas a pagar para PDF Completo.', 'public_page' => 0, 'page_status' => 1, 'adms_daman_packages_page_id' => 1, 'adms_daman_groups_page_id' => 20],
            ['name' => 'Exportar Planilha Excel de Relatório Contas a Pagar', 'controller' => 'ExportAccountsPayableExcel', 'controller_url' => 'export-accounts-payable-excel', 'directory' => 'accountsPayable', 'obs' => 'Página responsável por exportar os dados do relatório do contas a pagar para planilha Excel.', 'public_page' => 0, 'page_status' => 1, 'adms_daman_packages_page_id' => 1, 'adms_daman_groups_page_id' => 20],
            ['name' => 'Exportar Planilha Excel Completo de Relatório Contas a Pagar', 'controller' => 'ExportAccountsPayableCompleteExcel', 'controller_url' => 'export-accounts-payable-complete-excel', 'directory' => 'accountsPayable', 'obs' => 'Página responsável por exportar os dados do relatório do contas a pagar para planilha Excel Completo.', 'public_page' => 0, 'page_status' => 1, 'adms_daman_packages_page_id' => 1, 'adms_daman_groups_page_id' => 20],
            ['name' => 'Provisão de Pagamento Relatório Contas a Pagar', 'controller' => 'PaymentProvision', 'controller_url' => 'payment-provision', 'directory' => 'accountsPayable', 'obs' => 'Página responsável por exibir os dados do relatório de provisão de contas a pagar por semana do contas a pagar ', 'public_page' => 0, 'page_status' => 1, 'adms_daman_packages_page_id' => 1, 'adms_daman_groups_page_id' => 20],
            ['name' => 'Exportar Planilha Excel de Relatório Provisão de Pagamento', 'controller' => 'ExportPaymentProvisionExcel', 'controller_url' => 'export-payment-provision-excel', 'directory' => 'accountsPayable', 'obs' => 'Página responsável por exportar os dados do relatório do contas a pagar para planilha Excel.', 'public_page' => 0, 'page_status' => 1, 'adms_daman_packages_page_id' => 1, 'adms_daman_groups_page_id' => 20],
            ['name' => 'Exportar PDF de Relatório Provisão de Pagamento', 'controller' => 'ExportPaymentProvisionPdf', 'controller_url' => 'export-payment-provision-pdf', 'directory' => 'accountsPayable', 'obs' => 'Página responsável por exportar os dados do relatório do contas a pagar para PDF Completo.', 'public_page' => 0, 'page_status' => 1, 'adms_daman_packages_page_id' => 1, 'adms_daman_groups_page_id' => 20],
            // financial renegociação financeira
            ['name' => 'Listar Parcelas Disponíveis para Renegociação', 'controller' => 'GetFinancialRenegotiationInstallments', 'controller_url' => 'get-financial-renegotiation-installments', 'directory' => 'accountsPayable', 'obs' => 'Endpoint interno para carregar parcelas elegíveis de um fornecedor. financeira.', 'public_page' => 0, 'page_status' => 1, 'adms_daman_packages_page_id' => 1, 'adms_daman_groups_page_id' => 20],
            ['name' => 'Criar Renegociação Financeira', 'controller' => 'CreateFinancialRenegotiation', 'controller_url' => 'create-financial-renegotiation', 'directory' => 'accountsPayable', 'obs' => 'Página para consolidar parcelas existentes em uma renegociação financeira.', 'public_page' => 0, 'page_status' => 1, 'adms_daman_packages_page_id' => 1, 'adms_daman_groups_page_id' => 20],
            ['name' => 'Listar Funcionários', 'controller' => 'ListEmployees', 'controller_url' => 'list-employees', 'directory' => 'humanResources', 'obs' => 'Listar Funcionários', 'public_page' => 0, 'page_status' => 1, 'adms_daman_packages_page_id' => 1, 'adms_daman_groups_page_id' => 21],
            // Páginas Recursos Humanos
            ['name' => 'Cadastrar Funcionário', 'controller' => 'CreateEmployee', 'controller_url' => 'create-employee', 'directory' => 'humanResources', 'obs' => 'Cadastrar Funcionário', 'public_page' => 0, 'page_status' => 1, 'adms_daman_packages_page_id' => 1, 'adms_daman_groups_page_id' => 21],
            ['name' => 'Editar Funcionário', 'controller' => 'UpdateEmployee', 'controller_url' => 'update-employee', 'directory' => 'humanResources', 'obs' => 'Editar Funcionário', 'public_page' => 0, 'page_status' => 1, 'adms_daman_packages_page_id' => 1, 'adms_daman_groups_page_id' => 21],
            ['name' => 'Ficha do Funcionário', 'controller' => 'ViewEmployee', 'controller_url' => 'view-employee', 'directory' => 'humanResources', 'obs' => 'Ficha do Funcionário', 'public_page' => 0, 'page_status' => 1, 'adms_daman_packages_page_id' => 1, 'adms_daman_groups_page_id' => 21],
            ['name' => 'Pendências e Vencimentos RH', 'controller' => 'EmployeeAlerts', 'controller_url' => 'employee-alerts', 'directory' => 'humanResources', 'obs' => 'Pendências e Vencimentos RH', 'public_page' => 0, 'page_status' => 1, 'adms_daman_packages_page_id' => 1, 'adms_daman_groups_page_id' => 21],
            ['name' => 'Registrar ASO', 'controller' => 'RecordEmployeeAso', 'controller_url' => 'record-employee-aso', 'directory' => 'humanResources', 'obs' => 'Registrar ASO', 'public_page' => 0, 'page_status' => 1, 'adms_daman_packages_page_id' => 1, 'adms_daman_groups_page_id' => 21],
            ['name' => 'Cadastrar Período de Férias', 'controller' => 'RecordEmployeeVacationPeriod', 'controller_url' => 'record-employee-vacation-period', 'directory' => 'humanResources', 'obs' => 'Cadastrar Período de Férias', 'public_page' => 0, 'page_status' => 1, 'adms_daman_packages_page_id' => 1, 'adms_daman_groups_page_id' => 21],
            ['name' => 'Registrar Férias Gozadas', 'controller' => 'RecordEmployeeVacation', 'controller_url' => 'record-employee-vacation', 'directory' => 'humanResources', 'obs' => 'Registrar Férias Gozadas', 'public_page' => 0, 'page_status' => 1, 'adms_daman_packages_page_id' => 1, 'adms_daman_groups_page_id' => 21],
            ['name' => 'Cancelar Registro do RH', 'controller' => 'CancelEmployeeRecord', 'controller_url' => 'cancel-employee-record', 'directory' => 'humanResources', 'obs' => 'Cancelar Registro do RH', 'public_page' => 0, 'page_status' => 1, 'adms_daman_packages_page_id' => 1, 'adms_daman_groups_page_id' => 21],

        ];

        // Percorrer o array com dados que devem ser validados antes de cadastrar
        foreach ($pages as $page) {

            // Verifica se a página com o name especificado já existe
            $existingRecord = $this->query('SELECT id FROM adms_daman_pages WHERE name=:name', ['name' => $page['name']])->fetch();

            // Se a página não existir, adiciona seus dados ao array $data
            if (!$existingRecord) {
                $data[] = [
                    'name' => $page['name'],
                    'controller' => $page['controller'],
                    'controller_url' => $page['controller_url'],
                    'directory' => $page['directory'],
                    'obs' => $page['obs'],
                    'public_page' => $page['public_page'],
                    'page_status' => $page['page_status'],
                    'adms_daman_packages_page_id' => $page['adms_daman_packages_page_id'],
                    'adms_daman_groups_page_id' => $page['adms_daman_groups_page_id'],
                    'created_at' => date("Y-m-d H:i:s"),
                ];
            }
        }

        // Obtém a tabela 'adms_daman_pages' para inserir os registros
        $adms_daman_pages = $this->table('adms_daman_pages');

        // Insere os registros na tabela
        $adms_daman_pages->insert($data)->save();
    }
}
