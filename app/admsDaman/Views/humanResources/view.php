<?php include __DIR__ . '/_header.php';
$employee = $this->data['employee']; $id = (int) $employee['id'];
$token = \App\admsDaman\Helpers\CSRFHelper::generateCSRFToken('employee_record_' . $id);
$cancel = static function($type, $recordId) use ($can, $h, $url, $id, $token) {
    if (!$can('CancelEmployeeRecord')) return;
    ?><form method="post" action="<?= $h($url . 'cancel-employee-record/' . $id) ?>" onsubmit="return confirm('Cancelar este registro? O histórico será preservado.');">
    <input type="hidden" name="csrf_token" value="<?= $h($token) ?>"><input type="hidden" name="record_type" value="<?= $h($type) ?>"><input type="hidden" name="record_id" value="<?= (int) $recordId ?>"><button class="btn btn-danger btn-sm"><i class="fa-solid fa-ban me-1" aria-hidden="true"></i>Cancelar</button></form><?php
}; ?>
<h3><?= $h($employee['full_name']) ?></h3>
<?php if ($can('UpdateEmployee')): ?><a class="btn btn-warning btn-sm mb-3" href="<?= $h($url . 'update-employee/' . $id) ?>"><i class="fa-solid fa-pen-to-square me-1" aria-hidden="true"></i>Editar cadastro</a><?php endif; ?>
<details class="card mb-3"><summary class="card-header">Dados cadastrais completos</summary><div class="card-body"><dl class="row">
<dt class="col-md-4">Nome completo</dt><dd class="col-md-8"><?= $h($employee['full_name']) ?></dd>
<dt class="col-md-4">Nome do pai</dt><dd class="col-md-8"><?= $h($employee['father_name']) ?></dd>
<dt class="col-md-4">Nome da mãe</dt><dd class="col-md-8"><?= $h($employee['mother_name']) ?></dd>
<dt class="col-md-4">Data de nascimento</dt><dd class="col-md-8"><?= $h($date($employee['birth_date'])) ?></dd>
<dt class="col-md-4">Nacionalidade</dt><dd class="col-md-8"><?= $h($employee['nationality']) ?></dd>
<dt class="col-md-4">Estado civil</dt><dd class="col-md-8"><?= $h($employee['marital_status']) ?></dd>
<dt class="col-md-4">Cidade de nascimento</dt><dd class="col-md-8"><?= $h($employee['birth_city']) ?></dd>
<dt class="col-md-4">UF de nascimento</dt><dd class="col-md-8"><?= $h($employee['birth_state']) ?></dd>
<dt class="col-md-4">Grau de escolaridade</dt><dd class="col-md-8"><?= $h($employee['education']) ?></dd>
<dt class="col-md-4">Número de filhos</dt><dd class="col-md-8"><?= $h($employee['children_count']) ?></dd>
<dt class="col-md-4">CTPS</dt><dd class="col-md-8"><?= $h($employee['ctps']) ?></dd>
<dt class="col-md-4">Série da CTPS</dt><dd class="col-md-8"><?= $h($employee['ctps_series']) ?></dd>
<dt class="col-md-4">RG</dt><dd class="col-md-8"><?= $h($employee['rg']) ?></dd>
<dt class="col-md-4">Órgão expedidor/UF</dt><dd class="col-md-8"><?= $h($employee['rg_issuer']) ?></dd>
<dt class="col-md-4">CPF</dt><dd class="col-md-8"><?= $h($employee['cpf']) ?></dd>
<dt class="col-md-4">CNH</dt><dd class="col-md-8"><?= $h($employee['cnh']) ?></dd>
<dt class="col-md-4">Categoria da CNH</dt><dd class="col-md-8"><?= $h($employee['cnh_category']) ?></dd>
<dt class="col-md-4">Validade da CNH</dt><dd class="col-md-8"><?= $h($date($employee['cnh_expiry'])) ?></dd>
<dt class="col-md-4">Telefone</dt><dd class="col-md-8"><?= $h($employee['phone']) ?></dd>
<dt class="col-md-4">E-mail</dt><dd class="col-md-8"><?= $h($employee['email']) ?></dd>
<dt class="col-md-4">CEP</dt><dd class="col-md-8"><?= $h($employee['zip_code']) ?></dd>
<dt class="col-md-4">Logradouro</dt><dd class="col-md-8"><?= $h($employee['street']) ?></dd>
<dt class="col-md-4">Número</dt><dd class="col-md-8"><?= $h($employee['number']) ?></dd>
<dt class="col-md-4">Complemento</dt><dd class="col-md-8"><?= $h($employee['complement']) ?></dd>
<dt class="col-md-4">Bairro</dt><dd class="col-md-8"><?= $h($employee['neighborhood']) ?></dd>
<dt class="col-md-4">Cidade</dt><dd class="col-md-8"><?= $h($employee['city']) ?></dd>
<dt class="col-md-4">UF</dt><dd class="col-md-8"><?= $h($employee['state']) ?></dd>
<dt class="col-md-4">Empresa contratante</dt><dd class="col-md-8"><?= $h($employee['employer']) ?></dd>
<dt class="col-md-4">Obra/lotação</dt><dd class="col-md-8"><?= $h($employee['allocation']) ?></dd>
<dt class="col-md-4">Data de admissão</dt><dd class="col-md-8"><?= $h($date($employee['admission_date'])) ?></dd>
<dt class="col-md-4">Cargo</dt><dd class="col-md-8"><?= $h($employee['job_title']) ?></dd>
<dt class="col-md-4">Salário (R$)</dt><dd class="col-md-8"><?= $h($employee['salary'] === null ? '—' : 'R$ ' . number_format((float) $employee['salary'], 2, ',', '.')) ?></dd>
<dt class="col-md-4">Forma de pagamento</dt><dd class="col-md-8"><?= $h($employee['payment_method']) ?></dd>
<dt class="col-md-4">Data de desligamento</dt><dd class="col-md-8"><?= $h($date($employee['dismissal_date'])) ?></dd>
<dt class="col-md-4">Antecedência dos alertas (mínimo 30 dias)</dt><dd class="col-md-8"><?= $h($employee['alert_days']) ?></dd>
<dt class="col-md-4">Observações</dt><dd class="col-md-8"><?= $h($employee['notes']) ?></dd>
<dt class="col-md-4">Situação</dt><dd class="col-md-8"><?= $h($employee['employee_status']) ?></dd></dl></div></details>
<h4>ASO — histórico</h4><p class="text-muted">O exame com data mais recente e não cancelado determina o próximo vencimento. Informe a data indicada pelo responsável ocupacional.</p>
<div class="table-responsive"><table class="table table-bordered"><thead><tr><th>Tipo</th><th>Exame</th><th>Vencimento</th><th>Observações</th><th>Situação</th></tr></thead><tbody>
<?php foreach ($this->data['asos'] as $row): ?><tr><td><?= $h($row['exam_type']) ?></td><td><?= $h($date($row['exam_date'])) ?></td><td><?= $h($date($row['due_date'])) ?></td><td><?= $h($row['notes']) ?></td><td><?php if ($row['cancelled_at']): ?>Cancelado<?php else: $cancel('aso', $row['id']); endif; ?></td></tr><?php endforeach; ?>
<?php if (!$this->data['asos']): ?><tr><td colspan="5">Nenhum ASO registrado.</td></tr><?php endif; ?></tbody></table></div>
<h4>Férias — períodos aquisitivos</h4>
<div class="table-responsive"><table class="table table-bordered"><thead><tr><th>Período</th><th>Limite para concessão</th><th>Direito</th><th>Abono</th><th>Gozados</th><th>Saldo</th><th>Observações / situação</th></tr></thead><tbody>
<?php foreach ($this->data['periods'] as $row): ?><tr><td><?= $h($date($row['acquisition_start'])) ?> a <?= $h($date($row['acquisition_end'])) ?></td><td><?= $h($date($row['concession_deadline'])) ?></td><td><?= (int) $row['entitled_days'] ?></td><td><?= (int) $row['allowance_days'] ?></td><td><?= (int) $row['used_days'] ?></td><td><?= $row['cancelled_at'] ? '—' : (int) $row['entitled_days'] - (int) $row['allowance_days'] - (int) $row['used_days'] ?></td><td><?= $h($row['notes']) ?><?php if ($row['cancelled_at']): ?> Cancelado<?php else: $cancel('period', $row['id']); endif; ?></td></tr><?php endforeach; ?>
<?php if (!$this->data['periods']): ?><tr><td colspan="7">Cadastre os períodos aquisitivos e seus prazos.</td></tr><?php endif; ?></tbody></table></div>
<h4>Férias gozadas</h4>
<div class="table-responsive"><table class="table table-bordered"><thead><tr><th>Período aquisitivo</th><th>Início</th><th>Fim</th><th>Dias</th><th>Observações / situação</th></tr></thead><tbody>
<?php foreach ($this->data['vacations'] as $row): ?><tr><td><?= $h($date($row['acquisition_start'])) ?> a <?= $h($date($row['acquisition_end'])) ?></td><td><?= $h($date($row['start_date'])) ?></td><td><?= $h($date($row['end_date'])) ?></td><td><?= (int) $row['days_count'] ?></td><td><?= $h($row['notes']) ?><?php if ($row['cancelled_at']): ?> Cancelado<?php else: $cancel('vacation', $row['id']); endif; ?></td></tr><?php endforeach; ?>
<?php if (!$this->data['vacations']): ?><tr><td colspan="5">Nenhum gozo registrado.</td></tr><?php endif; ?></tbody></table></div>
<?php if ($can('RecordEmployeeAso')): ?><details class="card mb-3"><summary class="card-header">Registrar ASO</summary><div class="card-body"><form method="post" class="row g-3" action="<?= $h($url . 'record-employee-aso/' . $id) ?>"><input type="hidden" name="csrf_token" value="<?= $h($token) ?>"><div class="col-md-4"><label class="form-label">Tipo de exame</label><select name="exam_type" class="form-select" required><?php foreach (['Admissional', 'Periódico', 'Retorno ao trabalho', 'Mudança de riscos ocupacionais', 'Demissional', 'Outro'] as $type): ?><option><?= $h($type) ?></option><?php endforeach; ?></select></div><div class="col-md-4"><label class="form-label">Data do exame</label><input class="form-control" name="exam_date" type="date" required></div><div class="col-md-4"><label class="form-label">Próximo vencimento</label><input class="form-control" name="due_date" type="date" required></div><div class="col-12"><label class="form-label">Observações</label><textarea name="notes" class="form-control" rows="2"></textarea></div><div class="col-12"><button class="btn btn-success"><i class="fa-solid fa-floppy-disk me-1" aria-hidden="true"></i>Salvar registro</button></div></form></div></details><?php endif; ?><?php if ($can('RecordEmployeeVacationPeriod')): ?><details class="card mb-3"><summary class="card-header">Cadastrar período de férias</summary><div class="card-body"><form method="post" class="row g-3" action="<?= $h($url . 'record-employee-vacation-period/' . $id) ?>"><input type="hidden" name="csrf_token" value="<?= $h($token) ?>"><div class="col-md-4"><label class="form-label">Início aquisitivo</label><input class="form-control" name="acquisition_start" type="date" required></div><div class="col-md-4"><label class="form-label">Fim aquisitivo</label><input class="form-control" name="acquisition_end" type="date" required></div><div class="col-md-4"><label class="form-label">Data limite para concessão</label><input class="form-control" name="concession_deadline" type="date" required></div><div class="col-md-4"><label class="form-label">Dias de direito</label><input class="form-control" name="entitled_days" type="number" min="1" max="30" value="30" required></div><div class="col-md-4"><label class="form-label">Dias de abono</label><input class="form-control" name="allowance_days" type="number" min="0" max="30" value="0" required></div><div class="col-12"><label class="form-label">Observações</label><textarea name="notes" class="form-control" rows="2"></textarea></div><div class="col-12"><button class="btn btn-success"><i class="fa-solid fa-floppy-disk me-1" aria-hidden="true"></i>Salvar registro</button></div></form></div></details><?php endif; ?><?php if ($can('RecordEmployeeVacation')): ?><details class="card mb-3"><summary class="card-header">Registrar férias já gozadas</summary><div class="card-body"><form method="post" class="row g-3" action="<?= $h($url . 'record-employee-vacation/' . $id) ?>"><input type="hidden" name="csrf_token" value="<?= $h($token) ?>"><div class="col-md-4"><label class="form-label">Período aquisitivo</label><select name="period_id" class="form-select" required><option value="">Selecione</option><?php foreach ($this->data['periods'] as $period): if ($period['cancelled_at']) continue; ?><option value="<?= (int) $period['id'] ?>"><?= $h($date($period['acquisition_start']) . ' a ' . $date($period['acquisition_end'])) ?></option><?php endforeach; ?></select></div><div class="col-md-4"><label class="form-label">Início do gozo</label><input class="form-control" name="start_date" type="date" required></div><div class="col-md-4"><label class="form-label">Fim do gozo (inclusive)</label><input class="form-control" name="end_date" type="date" max="<?= date('Y-m-d') ?>" required></div><div class="col-12"><label class="form-label">Observações</label><textarea name="notes" class="form-control" rows="2"></textarea></div><div class="col-12"><button class="btn btn-success"><i class="fa-solid fa-floppy-disk me-1" aria-hidden="true"></i>Salvar registro</button></div></form></div></details><?php endif; ?><p class="text-muted">Dias de gozo incluem início e fim. Esta versão registra períodos e prazos informados pelo RH; não calcula folha, afastamentos ou regras trabalhistas automaticamente. Corrija lançamentos por cancelamento e novo registro.</p></div>