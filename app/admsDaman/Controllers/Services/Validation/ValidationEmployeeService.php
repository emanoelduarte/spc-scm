<?php
namespace App\admsDaman\Controllers\Services\Validation;

/** Validação independente de dados de fornecedores. */
class ValidationEmployeeService
{
    public static function date(string $value): bool
    {
        $date = \DateTimeImmutable::createFromFormat('!Y-m-d', $value);
        return $date && $date->format('Y-m-d') === $value;
    }

    public function validate(array &$data): array
    {
        $errors = [];
        foreach (['full_name' => 'Nome completo', 'cpf' => 'CPF', 'admission_date' => 'Data de admissão'] as $key => $label) {
            if (trim((string) ($data[$key] ?? '')) === '') $errors[] = "$label é obrigatório.";
        }
        $data['cpf'] = preg_replace('/\D/', '', (string) ($data['cpf'] ?? ''));
        $cpf = $data['cpf'];
        $valid = strlen($cpf) === 11 && !preg_match('/^(\d)\1{10}$/', $cpf);
        if ($valid) {
            for ($t = 9; $t < 11; $t++) {
                $sum = 0;
                for ($i = 0; $i < $t; $i++) $sum += (int) $cpf[$i] * ($t + 1 - $i);
                $digit = ($sum * 10) % 11;
                if (($digit === 10 ? 0 : $digit) !== (int) $cpf[$t]) $valid = false;
            }
        }
        if (!$valid) $errors[] = 'Informe um CPF válido.';
        foreach (['birth_date', 'admission_date', 'cnh_expiry', 'dismissal_date'] as $key) {
            if (!empty($data[$key]) && !self::date((string) $data[$key])) $errors[] = 'Data inválida: ' . $key;
        }
        if (!empty($data['birth_date']) && $data['birth_date'] > date('Y-m-d')) $errors[] = 'Nascimento não pode estar no futuro.';
        if (!empty($data['birth_date']) && !empty($data['admission_date']) && $data['birth_date'] >= $data['admission_date']) $errors[] = 'Admissão deve ser posterior ao nascimento.';
        if (!empty($data['dismissal_date']) && $data['dismissal_date'] < ($data['admission_date'] ?? '')) $errors[] = 'Desligamento anterior à admissão.';
        if (!in_array($data['employee_status'] ?? '', ['ativo', 'afastado', 'desligado'], true)) $errors[] = 'Situação inválida.';
        if (($data['employee_status'] ?? '') === 'desligado' && empty($data['dismissal_date'])) $errors[] = 'Informe a data de desligamento.';
        foreach (['children_count' => 0, 'alert_days' => 30] as $key => $min) {
            $value = $data[$key] ?? ($key === 'alert_days' ? '30' : '0');
            if ($value === '' && $key === 'children_count') $value = '0';
            if (filter_var($value, FILTER_VALIDATE_INT) === false || (int) $value < $min || (int) $value > 3650) $errors[] = 'Número inválido: ' . $key;
            $data[$key] = $value;
        }
        $salary = trim((string) ($data['salary'] ?? ''));
        if (str_contains($salary, ',')) $salary = str_replace(',', '.', str_replace('.', '', $salary));
        if ($salary !== '' && !preg_match('/^\d{1,11}(\.\d{1,2})?$/', $salary)) $errors[] = 'Salário inválido. Exemplo: 2.500,00.';
        $data['salary'] = $salary;
        if (!empty($data['email']) && !filter_var($data['email'], FILTER_VALIDATE_EMAIL)) $errors[] = 'E-mail inválido.';
        foreach (['state', 'birth_state'] as $key) {
            $data[$key] = strtoupper(trim((string) ($data[$key] ?? '')));
            if ($data[$key] !== '' && !in_array($data[$key], explode(' ', 'AC AL AP AM BA CE DF ES GO MA MT MS MG PA PB PR PE PI RJ RN RS RO RR SC SP SE TO'), true)) $errors[] = 'UF inválida.';
        }
        if (!empty($data['zip_code']) && !preg_match('/^\d{5}-?\d{3}$/', $data['zip_code'])) $errors[] = 'CEP inválido.';
        return $errors;
    }
}
