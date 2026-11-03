<?php include __DIR__ . '/_header.php'; ?>
<form class="row g-2 mb-3" method="get">
<div class="col-md-6"><input class="form-control" name="search" placeholder="Nome ou CPF sem pontuação" value="<?= $h($this->data['search']) ?>"></div>
<div class="col-md-3"><select class="form-select" name="status"><option value="">Todas as situações</option>
<?php foreach (['ativo', 'afastado', 'desligado'] as $status): ?><option <?= $this->data['status'] === $status ? 'selected' : '' ?> value="<?= $h($status) ?>"><?= $h(ucfirst($status)) ?></option><?php endforeach; ?>
</select></div><div class="col-md-3"><button class="btn btn-success"><i class="fa-solid fa-magnifying-glass me-1" aria-hidden="true"></i>Buscar</button></div></form>
<div class="table-responsive"><table class="table table-striped"><thead><tr><th>Nome</th><th>Cargo</th><th>Obra/lotação</th><th>Situação</th><th>Ações</th></tr></thead><tbody>
<?php foreach ($this->data['rows'] as $row): ?><tr><td><?= $h($row['full_name']) ?></td><td><?= $h($row['job_title']) ?></td><td><?= $h($row['allocation']) ?></td><td><?= $h($row['employee_status']) ?></td><td>
<?php if ($can('ViewEmployee')): ?><a class="btn btn-primary btn-sm" href="<?= $h($url . 'view-employee/' . $row['id']) ?>" title="Visualizar ficha do funcionário"><i class="fa-solid fa-eye me-1" aria-hidden="true"></i>Visualizar</a><?php endif; ?>
<?php if ($can('UpdateEmployee')): ?> <a class="btn btn-warning btn-sm" href="<?= $h($url . 'update-employee/' . $row['id']) ?>" title="Editar funcionário"><i class="fa-solid fa-pen-to-square me-1" aria-hidden="true"></i>Editar</a><?php endif; ?></td></tr><?php endforeach; ?>
<?php if (!$this->data['rows']): ?><tr><td colspan="5">Nenhum funcionário encontrado.</td></tr><?php endif; ?></tbody></table></div>
<p><?= (int) $this->data['total'] ?> funcionário(s) — página <?= (int) $this->data['page'] ?></p>
<?php $query = '?' . http_build_query(['search' => $this->data['search'], 'status' => $this->data['status']]); ?>
<?php if ($this->data['page'] > 1): ?><a class="btn btn-secondary btn-sm" href="<?= $h($url . 'list-employees/' . ($this->data['page']-1) . $query) ?>"><i class="fa-solid fa-chevron-left me-1" aria-hidden="true"></i>Anterior</a><?php endif; ?>
<?php if ($this->data['page'] * 20 < $this->data['total']): ?><a class="btn btn-secondary btn-sm" href="<?= $h($url . 'list-employees/' . ($this->data['page']+1) . $query) ?>">Próxima <i class="fa-solid fa-chevron-right ms-1" aria-hidden="true"></i></a><?php endif; ?></div>
