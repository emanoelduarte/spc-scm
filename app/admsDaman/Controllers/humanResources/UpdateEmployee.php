<?php
namespace App\admsDaman\Controllers\humanResources;

class UpdateEmployee extends EmployeePage
{
    public function index(string|int $id): void { $this->form((int) $id); }
}
