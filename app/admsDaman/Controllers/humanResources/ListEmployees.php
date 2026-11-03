<?php
namespace App\admsDaman\Controllers\humanResources;

class ListEmployees extends EmployeePage
{
    public function index(string|int $page = 1): void
    {
        $page = max(1, (int) $page);
        $search = is_string($_GET['search'] ?? null) ? trim($_GET['search']) : '';
        $status = is_string($_GET['status'] ?? null) ? $_GET['status'] : '';
        if (!in_array($status, ['', 'ativo', 'afastado', 'desligado'], true)) $status = '';
        $this->data = array_merge($this->data, (new \App\admsDaman\Models\Repository\EmployeesRepository())->listing($search, $status, $page));
        $this->data['search'] = $search; $this->data['status'] = $status; $this->data['page'] = $page;
        $this->render('list', 'Funcionários');
    }
}
