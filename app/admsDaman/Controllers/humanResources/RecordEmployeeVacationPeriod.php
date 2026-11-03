<?php
namespace App\admsDaman\Controllers\humanResources;

class RecordEmployeeVacationPeriod extends EmployeePage
{
    public function index(string|int $id): void { $this->record((int) $id, 'period'); }
}
