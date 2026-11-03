<?php
namespace App\admsDaman\Controllers\humanResources;

class EmployeeAlerts extends EmployeePage
{
    public function index(): void
    {
        $repository = new \App\admsDaman\Models\Repository\EmployeesRepository();
        $this->data['alerts'] = $repository->alerts(); $this->data['missing'] = $repository->missing();
        $this->render('alerts', 'RH — Pendências e vencimentos', 'employee-alerts');
    }
}
