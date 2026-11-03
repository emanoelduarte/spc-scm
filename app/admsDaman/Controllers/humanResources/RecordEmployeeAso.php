<?php
namespace App\admsDaman\Controllers\humanResources;

class RecordEmployeeAso extends EmployeePage
{
    public function index(string|int $id): void { $this->record((int) $id, 'aso'); }
}
