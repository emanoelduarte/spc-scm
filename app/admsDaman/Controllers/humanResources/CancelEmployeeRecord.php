<?php
namespace App\admsDaman\Controllers\humanResources;

class CancelEmployeeRecord extends EmployeePage
{
    public function index(string|int $id): void { $this->record((int) $id, 'cancel'); }
}
