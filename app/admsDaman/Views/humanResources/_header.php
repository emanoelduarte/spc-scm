<?php
use App\admsDaman\Helpers\CSRFHelper;
$h = static fn($value) => htmlspecialchars((string) ($value ?? ''), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
$url = $_ENV['URL_ADM'];
$can = fn($controller) => in_array($controller, $this->data['buttonPermissions'] ?? [], true);
$date = static fn($value) => $value ? date('d/m/Y', strtotime($value)) : '—';
?>
<div class="container-fluid px-4">
<h2 class="mt-3">Recursos Humanos</h2>
<div class="d-flex gap-2 mb-3 flex-wrap">
<?php foreach (['ListEmployees' => ['list-employees', 'Funcionários', 'primary', 'users', 'Listar funcionários'], 'CreateEmployee' => ['create-employee', 'Cadastrar', 'success', 'circle-plus', 'Cadastrar funcionário'], 'EmployeeAlerts' => ['employee-alerts', 'Vencimentos', 'warning', 'bell', 'Consultar pendências e vencimentos']] as $permission => [$path, $label, $color, $icon, $title]): if ($can($permission)): ?>
<a class="btn btn-<?= $h($color) ?> btn-sm" href="<?= $h($url . $path) ?>" title="<?= $h($title) ?>" aria-label="<?= $h($title) ?>"><i class="fa-solid fa-<?= $h($icon) ?> me-1" aria-hidden="true"></i><?= $h($label) ?></a>
<?php endif; endforeach; ?>
</div>
<?php include './app/admsDaman/Views/partials/alerts.php'; ?>
