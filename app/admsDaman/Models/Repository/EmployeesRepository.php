<?php
namespace App\admsDaman\Models\Repository;

use App\admsDaman\Models\Services\DbConnection;
use App\admsDaman\Controllers\Services\Validation\ValidationEmployeeService as V;
use PDO;
use DomainException;

class EmployeesRepository extends DbConnection
{
    private const FIELDS = ['full_name', 'father_name', 'mother_name', 'birth_date', 'nationality', 'marital_status', 'birth_city', 'birth_state', 'education', 'children_count', 'ctps', 'ctps_series', 'rg', 'rg_issuer', 'cpf', 'cnh', 'cnh_category', 'cnh_expiry', 'phone', 'email', 'zip_code', 'street', 'number', 'complement', 'neighborhood', 'city', 'state', 'employer', 'allocation', 'admission_date', 'job_title', 'salary', 'payment_method', 'dismissal_date', 'alert_days', 'notes', 'employee_status'];
    public function get(int $id): array|false
    {
        $stmt = $this->getConnection()->prepare('SELECT * FROM adms_employees WHERE id = ?');
        $stmt->execute([$id]);
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }
    public function listing(string $search, string $status, int $page): array
    {
        $where = 'WHERE (full_name LIKE :search OR cpf LIKE :cpf)';
        $params = ['search' => '%' . $search . '%', 'cpf' => '%' . $search . '%'];
        if ($status !== '') { $where .= ' AND employee_status = :status'; $params['status'] = $status; }
        $db = $this->getConnection();
        $stmt = $db->prepare('SELECT COUNT(*) FROM adms_employees ' . $where);
        $stmt->execute($params); $total = (int) $stmt->fetchColumn();
        $offset = (max(1, $page) - 1) * 20;
        $stmt = $db->prepare('SELECT id, full_name, job_title, allocation, employee_status FROM adms_employees ' . $where . ' ORDER BY full_name LIMIT 20 OFFSET ' . $offset);
        $stmt->execute($params);
        return ['rows' => $stmt->fetchAll(PDO::FETCH_ASSOC), 'total' => $total];
    }
    public function save(array $data, ?int $id): int
    {
        $values = [];
        foreach (self::FIELDS as $field) $values[$field] = isset($data[$field]) && $data[$field] !== '' ? trim((string) $data[$field]) : null;
        $db = $this->getConnection();
        if ($id !== null) {
            if (!$this->get($id)) throw new DomainException('Funcionário não encontrado.');
            $set = implode(', ', array_map(fn($f) => "$f = :$f", self::FIELDS));
            $stmt = $db->prepare("UPDATE adms_employees SET $set, updated_at = NOW() WHERE id = :id");
            $values['id'] = $id;
        } else {
            $columns = implode(', ', self::FIELDS);
            $binds = ':' . implode(', :', self::FIELDS);
            $stmt = $db->prepare("INSERT INTO adms_employees ($columns, created_at) VALUES ($binds, NOW())");
        }
        $stmt->execute($values);
        return $id ?? (int) $db->lastInsertId();
    }
    public function history(int $employeeId): array
    {
        $db = $this->getConnection(); $result = [];
        foreach (['asos' => 'SELECT * FROM adms_employee_asos WHERE employee_id = ? ORDER BY exam_date DESC, id DESC',
                  'periods' => 'SELECT p.*, COALESCE((SELECT SUM(v.days_count) FROM adms_employee_vacations v WHERE v.period_id = p.id AND v.cancelled_at IS NULL), 0) AS used_days FROM adms_employee_vacation_periods p WHERE employee_id = ? ORDER BY acquisition_start DESC',
                  'vacations' => 'SELECT v.*, p.acquisition_start, p.acquisition_end FROM adms_employee_vacations v INNER JOIN adms_employee_vacation_periods p ON p.id = v.period_id WHERE p.employee_id = ? ORDER BY v.start_date DESC'] as $key => $sql) {
            $stmt = $db->prepare($sql); $stmt->execute([$employeeId]); $result[$key] = $stmt->fetchAll(PDO::FETCH_ASSOC);
        }
        return $result;
    }
    private function checkDates(array $data, array $keys): void
    {
        foreach ($keys as $key) if (!V::date((string) ($data[$key] ?? ''))) throw new DomainException('Preencha corretamente todas as datas.');
    }
    private function integer(array $data, string $key, int $min, int $max): int
    {
        $value = filter_var($data[$key] ?? null, FILTER_VALIDATE_INT);
        if ($value === false || $value === null || $value < $min || $value > $max) throw new DomainException('Quantidade inválida: ' . $key);
        return $value;
    }
    /** Lock do funcionário serializa alterações de saldo e sobreposições. */
    public function record(int $employeeId, string $action, array $data): void
    {
        $db = $this->getConnection(); $db->beginTransaction();
        try {
            $stmt = $db->prepare('SELECT id FROM adms_employees WHERE id = ? FOR UPDATE');
            $stmt->execute([$employeeId]);
            if (!$stmt->fetchColumn()) throw new DomainException('Funcionário não encontrado.');
            $notes = trim((string) ($data['notes'] ?? ''));
            if ($action === 'aso') {
                $this->checkDates($data, ['exam_date', 'due_date']);
                $type = trim((string) ($data['exam_type'] ?? ''));
                if ($data['exam_date'] > date('Y-m-d')) throw new DomainException('Registre somente exames já realizados.');
                if (!in_array($type, ['Admissional', 'Periódico', 'Retorno ao trabalho', 'Mudança de riscos ocupacionais', 'Demissional', 'Outro'], true)) throw new DomainException('Selecione o tipo de exame.');
                if ($data['due_date'] < $data['exam_date']) throw new DomainException('Vencimento anterior ao exame.');
                $stmt = $db->prepare('INSERT INTO adms_employee_asos (employee_id, exam_type, exam_date, due_date, notes, created_at) VALUES (?, ?, ?, ?, ?, NOW())');
                $stmt->execute([$employeeId, $type, $data['exam_date'], $data['due_date'], $notes]);
            } elseif ($action === 'period') {
                $this->checkDates($data, ['acquisition_start', 'acquisition_end', 'concession_deadline']);
                if ($data['acquisition_start'] > $data['acquisition_end'] || $data['concession_deadline'] < $data['acquisition_end']) throw new DomainException('Ordem das datas do período inválida.');
                $entitled = $this->integer($data, 'entitled_days', 1, 30);
                $allowance = $this->integer($data, 'allowance_days', 0, $entitled);
                $stmt = $db->prepare('SELECT id FROM adms_employee_vacation_periods WHERE employee_id = ? AND cancelled_at IS NULL AND acquisition_start <= ? AND acquisition_end >= ?');
                $stmt->execute([$employeeId, $data['acquisition_end'], $data['acquisition_start']]);
                if ($stmt->fetchColumn()) throw new DomainException('Já existe período aquisitivo sobreposto.');
                $stmt = $db->prepare('INSERT INTO adms_employee_vacation_periods (employee_id, acquisition_start, acquisition_end, concession_deadline, entitled_days, allowance_days, notes, created_at) VALUES (?, ?, ?, ?, ?, ?, ?, NOW())');
                $stmt->execute([$employeeId, $data['acquisition_start'], $data['acquisition_end'], $data['concession_deadline'], $entitled, $allowance, $notes]);
            } elseif ($action === 'vacation') {
                $this->checkDates($data, ['start_date', 'end_date']);
                if ($data['start_date'] > $data['end_date']) throw new DomainException('Fim anterior ao início das férias.');
                if ($data['end_date'] > date('Y-m-d')) throw new DomainException('Registre somente férias já gozadas. Agendamento não faz parte desta versão.');
                $days = (new \DateTimeImmutable($data['start_date']))->diff(new \DateTimeImmutable($data['end_date']))->days + 1;
                $periodId = $this->integer($data, 'period_id', 1, PHP_INT_MAX);
                $stmt = $db->prepare('SELECT * FROM adms_employee_vacation_periods WHERE id = ? AND employee_id = ? AND cancelled_at IS NULL');
                $stmt->execute([$periodId, $employeeId]); $period = $stmt->fetch(PDO::FETCH_ASSOC);
                if (!$period) throw new DomainException('Período aquisitivo inválido.');
                $stmt = $db->prepare('SELECT COALESCE(SUM(days_count),0) FROM adms_employee_vacations WHERE period_id = ? AND cancelled_at IS NULL');
                $stmt->execute([$periodId]);
                if ($days + (int) $stmt->fetchColumn() + (int) $period['allowance_days'] > (int) $period['entitled_days']) throw new DomainException('Dias excedem o saldo do período.');
                $stmt = $db->prepare('SELECT v.id FROM adms_employee_vacations v INNER JOIN adms_employee_vacation_periods p ON p.id = v.period_id WHERE p.employee_id = ? AND v.cancelled_at IS NULL AND v.start_date <= ? AND v.end_date >= ?');
                $stmt->execute([$employeeId, $data['end_date'], $data['start_date']]);
                if ($stmt->fetchColumn()) throw new DomainException('Férias sobrepostas a outro registro.');
                $stmt = $db->prepare('INSERT INTO adms_employee_vacations (period_id, start_date, end_date, days_count, notes, created_at) VALUES (?, ?, ?, ?, ?, NOW())');
                $stmt->execute([$periodId, $data['start_date'], $data['end_date'], $days, $notes]);
            } elseif ($action === 'cancel') {
                $recordId = $this->integer($data, 'record_id', 1, PHP_INT_MAX);
                $type = $data['record_type'] ?? '';
                if ($type === 'aso') {
                    $stmt = $db->prepare('UPDATE adms_employee_asos SET cancelled_at = NOW() WHERE id = ? AND employee_id = ? AND cancelled_at IS NULL');
                } elseif ($type === 'vacation') {
                    $stmt = $db->prepare('UPDATE adms_employee_vacations v INNER JOIN adms_employee_vacation_periods p ON p.id = v.period_id SET v.cancelled_at = NOW() WHERE v.id = ? AND p.employee_id = ? AND v.cancelled_at IS NULL');
                } elseif ($type === 'period') {
                    $stmt = $db->prepare('SELECT id FROM adms_employee_vacations WHERE period_id = ? AND cancelled_at IS NULL'); $stmt->execute([$recordId]);
                    if ($stmt->fetchColumn()) throw new DomainException('Cancele primeiro os gozos vinculados ao período.');
                    $stmt = $db->prepare('UPDATE adms_employee_vacation_periods SET cancelled_at = NOW() WHERE id = ? AND employee_id = ? AND cancelled_at IS NULL');
                } else throw new DomainException('Tipo de registro inválido.');
                $stmt->execute([$recordId, $employeeId]);
                if (!$stmt->rowCount()) throw new DomainException('Registro não encontrado ou já cancelado.');
            } else throw new DomainException('Operação inválida.');
            $db->commit();
        } catch (\Throwable $error) { if ($db->inTransaction()) $db->rollBack(); throw $error; }
    }
    public function alerts(): array
    {
        // ASO vigente: exame mais recente, desempate pelo ID. Histórico antigo não gera alertas duplicados.
        $sql = "SELECT e.id, e.full_name, e.allocation, e.alert_days, 'ASO' AS kind, a.due_date, NULL AS balance
                FROM adms_employees e INNER JOIN adms_employee_asos a ON a.employee_id = e.id
                WHERE e.employee_status <> 'desligado' AND a.cancelled_at IS NULL
                AND NOT EXISTS (SELECT 1 FROM adms_employee_asos newer WHERE newer.employee_id = e.id AND newer.cancelled_at IS NULL AND (newer.exam_date > a.exam_date OR (newer.exam_date = a.exam_date AND newer.id > a.id)))
                AND a.due_date <= DATE_ADD(CURDATE(), INTERVAL e.alert_days DAY)
                UNION ALL
                SELECT e.id, e.full_name, e.allocation, e.alert_days, 'Férias' AS kind, p.concession_deadline AS due_date,
                       p.entitled_days - p.allowance_days - COALESCE((SELECT SUM(v.days_count) FROM adms_employee_vacations v WHERE v.period_id = p.id AND v.cancelled_at IS NULL),0) AS balance
                FROM adms_employees e INNER JOIN adms_employee_vacation_periods p ON p.employee_id = e.id
                WHERE e.employee_status <> 'desligado' AND p.cancelled_at IS NULL
                AND p.concession_deadline <= DATE_ADD(CURDATE(), INTERVAL e.alert_days DAY)
                HAVING balance > 0
                ORDER BY due_date, full_name";
        return $this->getConnection()->query($sql)->fetchAll(PDO::FETCH_ASSOC);
    }
    public function missing(): array
    {
        return $this->getConnection()->query("SELECT e.id, e.full_name,
          NOT EXISTS (SELECT 1 FROM adms_employee_asos a WHERE a.employee_id=e.id AND a.cancelled_at IS NULL) AS missing_aso,
          NOT EXISTS (SELECT 1 FROM adms_employee_vacation_periods p WHERE p.employee_id=e.id AND p.cancelled_at IS NULL) AS missing_period
          FROM adms_employees e WHERE e.employee_status <> 'desligado' HAVING missing_aso=1 OR missing_period=1 ORDER BY e.full_name")->fetchAll(PDO::FETCH_ASSOC);
    }
}
