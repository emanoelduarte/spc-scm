<?php
namespace App\admsDaman\Controllers\humanResources;

use App\admsDaman\Controllers\Services\PageLayoutService;
use App\admsDaman\Controllers\Services\Validation\ValidationEmployeeService;
use App\admsDaman\Helpers\CSRFHelper;
use App\admsDaman\Helpers\GenerateLog;
use App\admsDaman\Models\Repository\EmployeesRepository;
use App\admsDaman\Views\Services\LoadViewService;

/** Funções comuns; cada ação pública tem rota e permissão próprias. */
abstract class EmployeePage
{
    protected array $data = [];
    protected function render(string $view, string $title, string $menu = 'list-employees'): void
    {
        $layout = (new PageLayoutService())->configurePageElements([
            'title_head' => $title, 'menu' => $menu,
            'buttonPermissions' => ['ListEmployees', 'CreateEmployee', 'UpdateEmployee', 'ViewEmployee', 'EmployeeAlerts', 'RecordEmployeeAso', 'RecordEmployeeVacationPeriod', 'RecordEmployeeVacation', 'CancelEmployeeRecord'],
        ]);
        $this->data = array_merge($this->data, $layout);
        (new LoadViewService('admsDaman/Views/humanResources/' . $view, $this->data))->loadView();
    }
    protected function redirect(string $path): void
    {
        header('Location: ' . $_ENV['URL_ADM'] . $path);
    }
    protected function employee(int $id): array|false
    {
        $employee = (new EmployeesRepository())->get($id);
        if (!$employee) { $_SESSION['error'] = 'Funcionário não encontrado.'; $this->redirect('list-employees'); }
        return $employee;
    }
    protected function form(?int $id): void
    {
        if ($id !== null && !($existing = $this->employee($id))) return;
        $this->data['form'] = $id === null ? ['alert_days' => 30, 'children_count' => 0, 'employee_status' => 'ativo'] : $existing;
        $tokenKey = $id === null ? 'form_create_employee' : 'form_update_employee_' . $id;
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $post = $_POST;
            foreach ($post as $value) {
                if (!is_scalar($value)) { $this->data['errors'] = ['Dados inválidos.']; $post = []; break; }
            }
            $this->data['form'] = array_merge($this->data['form'], $post);
            if (!isset($post['csrf_token']) || !CSRFHelper::validateCSRFToken($tokenKey, (string) $post['csrf_token'])) {
                $this->data['errors'] = ['Formulário expirado. Recarregue e tente novamente.'];
            } else {
                $errors = (new ValidationEmployeeService())->validate($post);
                if (mb_strlen((string) ($post['full_name'] ?? ''), 'UTF-8') > 255) $errors[] = 'Campo excede o limite: Nome completo (255).';
                if (mb_strlen((string) ($post['father_name'] ?? ''), 'UTF-8') > 255) $errors[] = 'Campo excede o limite: Nome do pai (255).';
                if (mb_strlen((string) ($post['mother_name'] ?? ''), 'UTF-8') > 255) $errors[] = 'Campo excede o limite: Nome da mãe (255).';
                if (mb_strlen((string) ($post['nationality'] ?? ''), 'UTF-8') > 100) $errors[] = 'Campo excede o limite: Nacionalidade (100).';
                if (mb_strlen((string) ($post['marital_status'] ?? ''), 'UTF-8') > 60) $errors[] = 'Campo excede o limite: Estado civil (60).';
                if (mb_strlen((string) ($post['birth_city'] ?? ''), 'UTF-8') > 100) $errors[] = 'Campo excede o limite: Cidade de nascimento (100).';
                if (mb_strlen((string) ($post['birth_state'] ?? ''), 'UTF-8') > 2) $errors[] = 'Campo excede o limite: UF de nascimento (2).';
                if (mb_strlen((string) ($post['education'] ?? ''), 'UTF-8') > 100) $errors[] = 'Campo excede o limite: Grau de escolaridade (100).';
                if (mb_strlen((string) ($post['ctps'] ?? ''), 'UTF-8') > 30) $errors[] = 'Campo excede o limite: CTPS (30).';
                if (mb_strlen((string) ($post['ctps_series'] ?? ''), 'UTF-8') > 20) $errors[] = 'Campo excede o limite: Série da CTPS (20).';
                if (mb_strlen((string) ($post['rg'] ?? ''), 'UTF-8') > 30) $errors[] = 'Campo excede o limite: RG (30).';
                if (mb_strlen((string) ($post['rg_issuer'] ?? ''), 'UTF-8') > 30) $errors[] = 'Campo excede o limite: Órgão expedidor/UF (30).';
                if (mb_strlen((string) ($post['cpf'] ?? ''), 'UTF-8') > 14) $errors[] = 'Campo excede o limite: CPF (14).';
                if (mb_strlen((string) ($post['cnh'] ?? ''), 'UTF-8') > 20) $errors[] = 'Campo excede o limite: CNH (20).';
                if (mb_strlen((string) ($post['cnh_category'] ?? ''), 'UTF-8') > 5) $errors[] = 'Campo excede o limite: Categoria da CNH (5).';
                if (mb_strlen((string) ($post['phone'] ?? ''), 'UTF-8') > 30) $errors[] = 'Campo excede o limite: Telefone (30).';
                if (mb_strlen((string) ($post['email'] ?? ''), 'UTF-8') > 255) $errors[] = 'Campo excede o limite: E-mail (255).';
                if (mb_strlen((string) ($post['zip_code'] ?? ''), 'UTF-8') > 9) $errors[] = 'Campo excede o limite: CEP (9).';
                if (mb_strlen((string) ($post['street'] ?? ''), 'UTF-8') > 150) $errors[] = 'Campo excede o limite: Logradouro (150).';
                if (mb_strlen((string) ($post['number'] ?? ''), 'UTF-8') > 10) $errors[] = 'Campo excede o limite: Número (10).';
                if (mb_strlen((string) ($post['complement'] ?? ''), 'UTF-8') > 100) $errors[] = 'Campo excede o limite: Complemento (100).';
                if (mb_strlen((string) ($post['neighborhood'] ?? ''), 'UTF-8') > 100) $errors[] = 'Campo excede o limite: Bairro (100).';
                if (mb_strlen((string) ($post['city'] ?? ''), 'UTF-8') > 100) $errors[] = 'Campo excede o limite: Cidade (100).';
                if (mb_strlen((string) ($post['state'] ?? ''), 'UTF-8') > 2) $errors[] = 'Campo excede o limite: UF (2).';
                if (mb_strlen((string) ($post['employer'] ?? ''), 'UTF-8') > 255) $errors[] = 'Campo excede o limite: Empresa contratante (255).';
                if (mb_strlen((string) ($post['allocation'] ?? ''), 'UTF-8') > 255) $errors[] = 'Campo excede o limite: Obra/lotação (255).';
                if (mb_strlen((string) ($post['job_title'] ?? ''), 'UTF-8') > 150) $errors[] = 'Campo excede o limite: Cargo (150).';
                if (mb_strlen((string) ($post['payment_method'] ?? ''), 'UTF-8') > 100) $errors[] = 'Campo excede o limite: Forma de pagamento (100).';
                $this->data['form'] = $post;
                $this->data['errors'] = $errors;
                if (!$errors) {
                    try {
                        $savedId = (new EmployeesRepository())->save($post, $id);
                        $_SESSION['success'] = 'Funcionário salvo com sucesso.';
                        $this->redirect('view-employee/' . $savedId); return;
                    } catch (\Throwable $error) {
                        // Não registrar CPF, salário ou conteúdo de exames no log.
                        GenerateLog::generateLog('error', 'Falha ao salvar funcionário RH.', ['employee_id' => $id, 'code' => $error->getCode()]);
                        $this->data['errors'] = [(string) $error->getCode() === '23000' ? 'CPF já cadastrado ou vínculo inválido.' : 'Não foi possível salvar. Confira o banco e o log.'];
                    }
                }
            }
        }
        $this->data['tokenKey'] = $tokenKey;
        $this->data['editing'] = $id !== null;
        $this->render('form', $id === null ? 'Cadastrar funcionário' : 'Editar funcionário');
    }
    protected function record(int $id, string $action): void
    {
        if (!$this->employee($id)) return;
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') { http_response_code(405); echo 'Operação exige POST.'; return; }
        foreach ($_POST as $value) if (!is_scalar($value)) { http_response_code(400); echo 'Dados inválidos.'; return; }
        if (!CSRFHelper::validateCSRFToken('employee_record_' . $id, (string) ($_POST['csrf_token'] ?? ''))) {
            $_SESSION['error'] = 'Formulário expirado. Tente novamente.';
        } else {
            try {
                (new EmployeesRepository())->record($id, $action, $_POST);
                $_SESSION['success'] = 'Histórico atualizado.';
            } catch (\DomainException $error) {
                $_SESSION['error'] = $error->getMessage();
            } catch (\Throwable $error) {
                GenerateLog::generateLog('error', 'Falha no histórico RH.', ['employee_id' => $id, 'code' => $error->getCode()]);
                $_SESSION['error'] = 'Não foi possível salvar. Verifique duplicidade do período e a estrutura do banco.';
            }
        }
        $this->redirect('view-employee/' . $id);
    }
}
