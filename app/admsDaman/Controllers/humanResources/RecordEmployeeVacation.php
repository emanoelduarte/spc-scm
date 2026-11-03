<?php
namespace App\admsDaman\Controllers\humanResources;

class RecordEmployeeVacation extends EmployeePage
{
    public function index(string|int $id): void { $this->record((int) $id, 'vacation'); }
}
