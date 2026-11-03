<?php include __DIR__ . '/_header.php'; $form = $this->data['form'] ?? []; ?>
<div class="card shadow-sm mb-4"><div class="card-header"><?= $this->data['editing'] ? 'Editar funcionário' : 'Cadastrar funcionário' ?></div><div class="card-body">
<form method="post" class="row g-3">
<input type="hidden" name="csrf_token" value="<?= $h(\App\admsDaman\Helpers\CSRFHelper::generateCSRFToken($this->data['tokenKey'])) ?>">
<h5 class="col-12 mt-4">Dados pessoais</h5>
<div class="col-md-4"><label class="form-label" for="rh_full_name">Nome completo</label>
<input class="form-control" type="text" id="rh_full_name" name="full_name" value="<?= $h($form['full_name'] ?? '') ?>" maxlength="255" required></div>
<div class="col-md-4"><label class="form-label" for="rh_father_name">Nome do pai</label>
<input class="form-control" type="text" id="rh_father_name" name="father_name" value="<?= $h($form['father_name'] ?? '') ?>" maxlength="255"></div>
<div class="col-md-4"><label class="form-label" for="rh_mother_name">Nome da mãe</label>
<input class="form-control" type="text" id="rh_mother_name" name="mother_name" value="<?= $h($form['mother_name'] ?? '') ?>" maxlength="255"></div>
<div class="col-md-4"><label class="form-label" for="rh_birth_date">Data de nascimento</label>
<input class="form-control" type="date" id="rh_birth_date" name="birth_date" value="<?= $h($form['birth_date'] ?? '') ?>"></div>
<div class="col-md-4"><label class="form-label" for="rh_nationality">Nacionalidade</label>
<input class="form-control" type="text" id="rh_nationality" name="nationality" value="<?= $h($form['nationality'] ?? '') ?>" maxlength="100"></div>
<div class="col-md-4"><label class="form-label" for="rh_marital_status">Estado civil</label>
<input class="form-control" type="text" id="rh_marital_status" name="marital_status" value="<?= $h($form['marital_status'] ?? '') ?>" maxlength="60"></div>
<div class="col-md-4"><label class="form-label" for="rh_birth_city">Cidade de nascimento</label>
<input class="form-control" type="text" id="rh_birth_city" name="birth_city" value="<?= $h($form['birth_city'] ?? '') ?>" maxlength="100"></div>
<div class="col-md-4"><label class="form-label" for="rh_birth_state">UF de nascimento</label>
<input class="form-control" type="text" id="rh_birth_state" name="birth_state" value="<?= $h($form['birth_state'] ?? '') ?>" maxlength="2"></div>
<div class="col-md-4"><label class="form-label" for="rh_education">Grau de escolaridade</label>
<input class="form-control" type="text" id="rh_education" name="education" value="<?= $h($form['education'] ?? '') ?>" maxlength="100"></div>
<div class="col-md-4"><label class="form-label" for="rh_children_count">Número de filhos</label>
<input class="form-control" type="number" id="rh_children_count" name="children_count" value="<?= $h($form['children_count'] ?? '') ?>" min="0" max="3650"></div>
<h5 class="col-12 mt-4">Documentos</h5>
<div class="col-md-4"><label class="form-label" for="rh_ctps">CTPS</label>
<input class="form-control" type="text" id="rh_ctps" name="ctps" value="<?= $h($form['ctps'] ?? '') ?>" maxlength="30"></div>
<div class="col-md-4"><label class="form-label" for="rh_ctps_series">Série da CTPS</label>
<input class="form-control" type="text" id="rh_ctps_series" name="ctps_series" value="<?= $h($form['ctps_series'] ?? '') ?>" maxlength="20"></div>
<div class="col-md-4"><label class="form-label" for="rh_rg">RG</label>
<input class="form-control" type="text" id="rh_rg" name="rg" value="<?= $h($form['rg'] ?? '') ?>" maxlength="30"></div>
<div class="col-md-4"><label class="form-label" for="rh_rg_issuer">Órgão expedidor/UF</label>
<input class="form-control" type="text" id="rh_rg_issuer" name="rg_issuer" value="<?= $h($form['rg_issuer'] ?? '') ?>" maxlength="30"></div>
<div class="col-md-4"><label class="form-label" for="rh_cpf">CPF</label>
<input class="form-control" type="text" id="rh_cpf" name="cpf" value="<?= $h($form['cpf'] ?? '') ?>" maxlength="14" required></div>
<div class="col-md-4"><label class="form-label" for="rh_cnh">CNH</label>
<input class="form-control" type="text" id="rh_cnh" name="cnh" value="<?= $h($form['cnh'] ?? '') ?>" maxlength="20"></div>
<div class="col-md-4"><label class="form-label" for="rh_cnh_category">Categoria da CNH</label>
<input class="form-control" type="text" id="rh_cnh_category" name="cnh_category" value="<?= $h($form['cnh_category'] ?? '') ?>" maxlength="5"></div>
<div class="col-md-4"><label class="form-label" for="rh_cnh_expiry">Validade da CNH</label>
<input class="form-control" type="date" id="rh_cnh_expiry" name="cnh_expiry" value="<?= $h($form['cnh_expiry'] ?? '') ?>"></div>
<h5 class="col-12 mt-4">Contato</h5>
<div class="col-md-4"><label class="form-label" for="rh_phone">Telefone</label>
<input class="form-control" type="text" id="rh_phone" name="phone" value="<?= $h($form['phone'] ?? '') ?>" maxlength="30"></div>
<div class="col-md-4"><label class="form-label" for="rh_email">E-mail</label>
<input class="form-control" type="email" id="rh_email" name="email" value="<?= $h($form['email'] ?? '') ?>" maxlength="255"></div>
<h5 class="col-12 mt-4">Endereço</h5>
<div class="col-md-4"><label class="form-label" for="rh_zip_code">CEP</label>
<input class="form-control" type="text" id="rh_zip_code" name="zip_code" value="<?= $h($form['zip_code'] ?? '') ?>" maxlength="9"></div>
<div class="col-md-4"><label class="form-label" for="rh_street">Logradouro</label>
<input class="form-control" type="text" id="rh_street" name="street" value="<?= $h($form['street'] ?? '') ?>" maxlength="150"></div>
<div class="col-md-4"><label class="form-label" for="rh_number">Número</label>
<input class="form-control" type="text" id="rh_number" name="number" value="<?= $h($form['number'] ?? '') ?>" maxlength="10"></div>
<div class="col-md-4"><label class="form-label" for="rh_complement">Complemento</label>
<input class="form-control" type="text" id="rh_complement" name="complement" value="<?= $h($form['complement'] ?? '') ?>" maxlength="100"></div>
<div class="col-md-4"><label class="form-label" for="rh_neighborhood">Bairro</label>
<input class="form-control" type="text" id="rh_neighborhood" name="neighborhood" value="<?= $h($form['neighborhood'] ?? '') ?>" maxlength="100"></div>
<div class="col-md-4"><label class="form-label" for="rh_city">Cidade</label>
<input class="form-control" type="text" id="rh_city" name="city" value="<?= $h($form['city'] ?? '') ?>" maxlength="100"></div>
<div class="col-md-4"><label class="form-label" for="rh_state">UF</label>
<input class="form-control" type="text" id="rh_state" name="state" value="<?= $h($form['state'] ?? '') ?>" maxlength="2"></div>
<h5 class="col-12 mt-4">Dados profissionais</h5>
<div class="col-md-4"><label class="form-label" for="rh_employer">Empresa contratante</label>
<input class="form-control" type="text" id="rh_employer" name="employer" value="<?= $h($form['employer'] ?? '') ?>" maxlength="255"></div>
<div class="col-md-4"><label class="form-label" for="rh_allocation">Obra/lotação</label>
<input class="form-control" type="text" id="rh_allocation" name="allocation" value="<?= $h($form['allocation'] ?? '') ?>" maxlength="255"></div>
<div class="col-md-4"><label class="form-label" for="rh_admission_date">Data de admissão</label>
<input class="form-control" type="date" id="rh_admission_date" name="admission_date" value="<?= $h($form['admission_date'] ?? '') ?>" required></div>
<div class="col-md-4"><label class="form-label" for="rh_job_title">Cargo</label>
<input class="form-control" type="text" id="rh_job_title" name="job_title" value="<?= $h($form['job_title'] ?? '') ?>" maxlength="150"></div>
<div class="col-md-4"><label class="form-label" for="rh_salary">Salário (R$)</label>
<input class="form-control" type="text" id="rh_salary" name="salary" value="<?= $h(isset($form['salary']) && $form['salary'] !== '' ? number_format((float) $form['salary'], 2, ',', '.') : '') ?>" maxlength="30"></div>
<div class="col-md-4"><label class="form-label" for="rh_payment_method">Forma de pagamento</label>
<input class="form-control" type="text" id="rh_payment_method" name="payment_method" value="<?= $h($form['payment_method'] ?? '') ?>" maxlength="100"></div>
<div class="col-md-4"><label class="form-label" for="rh_dismissal_date">Data de desligamento</label>
<input class="form-control" type="date" id="rh_dismissal_date" name="dismissal_date" value="<?= $h($form['dismissal_date'] ?? '') ?>"></div>
<div class="col-md-4"><label class="form-label" for="rh_alert_days">Antecedência dos alertas (mínimo 30 dias)</label>
<input class="form-control" type="number" id="rh_alert_days" name="alert_days" value="<?= $h($form['alert_days'] ?? '') ?>" min="30" max="3650" required></div>
<h5 class="col-12 mt-4">Observações</h5>
<div class="col-md-12"><label class="form-label" for="rh_notes">Observações</label>
<textarea class="form-control" id="rh_notes" name="notes" rows="3"><?= $h($form['notes'] ?? '') ?></textarea></div>
<div class="col-md-4"><label class="form-label">Situação</label><select class="form-select" name="employee_status">
<?php foreach (['ativo' => 'Ativo', 'afastado' => 'Afastado', 'desligado' => 'Desligado'] as $value => $label): ?>
<option value="<?= $h($value) ?>" <?= ($form['employee_status'] ?? '') === $value ? 'selected' : '' ?>><?= $h($label) ?></option>
<?php endforeach; ?></select></div>
<p class="col-12 text-muted">Alertas acompanham as datas cadastradas nos históricos de ASO e férias. Cadastre esses históricos após salvar o funcionário.</p>
<div class="col-12"><button class="btn btn-success"><i class="fa-solid fa-floppy-disk me-1" aria-hidden="true"></i>Salvar funcionário</button></div>
</form></div></div></div>
<script src="<?= $h($url) ?>public/admsDaman/js/human_resources.js" defer></script>
