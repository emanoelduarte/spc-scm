<?php
namespace App\admsDaman\Controllers\humanResources;

class ViewEmployee extends EmployeePage
{
    public function index(string|int $id): void
    {
        $employee = $this->employee((int) $id); if (!$employee) return;
        $this->data['employee'] = $employee;
        $this->data = array_merge($this->data, (new \App\admsDaman\Models\Repository\EmployeesRepository())->history((int) $id));
        $this->render('view', 'Ficha do funcionário');
    }
}
