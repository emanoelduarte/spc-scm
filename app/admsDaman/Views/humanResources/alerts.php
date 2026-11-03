<?php
include __DIR__ . '/_header.php';
$alerts = $this->data['alerts'] ?? [];
$missing = $this->data['missing'] ?? [];
$today = new DateTimeImmutable('today');
$overdue = 0;
foreach ($alerts as $alert) {
    if ($alert['due_date'] < $today->format('Y-m-d')) {
        $overdue++;
    }
}
$upcoming = count($alerts) - $overdue;
?>

<div class="mb-4">
    <h3 class="mb-2">ASO e férias: prazos e cadastros pendentes</h3>
    <p class="text-muted mb-0">Acompanhe os funcionários ativos e afastados. Funcionários desligados não aparecem nesta tela.</p>
</div>

<div class="row g-3 mb-4">
    <div class="col-md-4">
        <div class="card h-100 border-danger">
            <div class="card-body">
                <div class="text-danger fw-bold"><i class="fa-solid fa-circle-exclamation me-1" aria-hidden="true"></i>Prazos vencidos</div>
                <div class="fs-3 fw-bold"><?= $overdue ?></div>
                <div class="small text-muted">Avisos com data anterior a hoje.</div>
            </div>
        </div>
    </div>
    <div class="col-md-4">
        <div class="card h-100 border-warning">
            <div class="card-body">
                <div class="fw-bold"><i class="fa-solid fa-bell text-warning me-1" aria-hidden="true"></i>Prazos próximos</div>
                <div class="fs-3 fw-bold"><?= $upcoming ?></div>
                <div class="small text-muted">Avisos que vencem hoje ou nos próximos dias.</div>
            </div>
        </div>
    </div>
    <div class="col-md-4">
        <div class="card h-100 border-info">
            <div class="card-body">
                <div class="fw-bold"><i class="fa-solid fa-user-pen text-info me-1" aria-hidden="true"></i>Funcionários com dados pendentes</div>
                <div class="fs-3 fw-bold"><?= count($missing) ?></div>
                <div class="small text-muted">Sem ASO ou sem período de férias cadastrado.</div>
            </div>
        </div>
    </div>
</div>

<section class="card shadow-sm mb-4" aria-labelledby="rh-deadlines-title">
    <div class="card-header">
        <h4 id="rh-deadlines-title" class="h5 mb-0"><i class="fa-solid fa-calendar-days me-2" aria-hidden="true"></i>Vencimentos que precisam de atenção</h4>
    </div>
    <div class="card-body">
        <p class="mb-2">Os avisos aparecem com a antecedência definida no cadastro de cada funcionário, de pelo menos <strong>30 dias</strong>, e continuam visíveis enquanto houver pendência.</p>
        <p class="small text-muted mb-3">A contagem acima é de avisos: um funcionário pode aparecer por ASO e por férias.</p>

        <?php if ($alerts): ?>
        <div class="table-responsive">
            <table class="table table-striped align-middle">
                <caption class="visually-hidden">Prazos de ASO e férias dentro do intervalo de aviso ou já vencidos.</caption>
                <thead>
                    <tr>
                        <th scope="col">Funcionário</th>
                        <th scope="col">Obra / lotação</th>
                        <th scope="col">O que acompanhar</th>
                        <th scope="col">Data do prazo</th>
                        <th scope="col">Situação</th>
                        <th scope="col">Dias de férias a gozar</th>
                        <?php if ($can('ViewEmployee')): ?><th scope="col">Ação</th><?php endif; ?>
                    </tr>
                </thead>
                <tbody>
                <?php foreach ($alerts as $row):
                    $days = (int) $today->diff(new DateTimeImmutable($row['due_date']))->format('%r%a');
                    $isAso = $row['kind'] === 'ASO';
                    $color = $days < 0 ? 'danger' : ($days <= 30 ? 'warning text-dark' : 'info text-dark');
                    $status = $days < 0
                        ? 'Vencido há ' . abs($days) . ' dia(s)'
                        : ($days === 0 ? 'Vence hoje' : 'Faltam ' . $days . ' dia(s)');
                ?>
                    <tr>
                        <th scope="row" class="fw-normal"><?= $h($row['full_name']) ?></th>
                        <td><?= $h(trim((string) ($row['allocation'] ?? '')) ?: 'Não informada') ?></td>
                        <td>
                            <span class="fw-semibold"><i class="fa-solid fa-<?= $isAso ? 'briefcase-medical' : 'umbrella-beach' ?> me-1" aria-hidden="true"></i><?= $isAso ? 'ASO' : 'Férias' ?></span>
                            <div class="small text-muted"><?= $isAso ? 'Próximo vencimento cadastrado' : 'Limite para concessão das férias' ?></div>
                        </td>
                        <td><?= $h($date($row['due_date'])) ?></td>
                        <td><span class="badge bg-<?= $color ?>"><?= $h($status) ?></span></td>
                        <td><?= $isAso ? 'Não se aplica' : (int) $row['balance'] . ' dia(s)' ?></td>
                        <?php if ($can('ViewEmployee')): ?>
                        <td><a class="btn btn-primary btn-sm text-nowrap" href="<?= $h($url . 'view-employee/' . (int) $row['id']) ?>" aria-label="<?= $h('Abrir ficha de ' . $row['full_name']) ?>"><i class="fa-solid fa-eye me-1" aria-hidden="true"></i>Abrir ficha</a></td>
                        <?php endif; ?>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <?php else: ?>
        <div class="alert alert-success mb-3" role="status"><i class="fa-solid fa-circle-check me-1" aria-hidden="true"></i>Nenhum prazo vencido ou próximo entre os registros cadastrados.</div>
        <?php endif; ?>

        <div class="border rounded p-3 small">
            <p class="mb-2"><strong>ASO:</strong> a data corresponde ao próximo vencimento informado na ficha. Ao realizar um novo exame, registre o novo ASO e o próximo prazo.</p>
            <p class="mb-0"><strong>Férias:</strong> a data corresponde ao limite para concessão informado no período aquisitivo. Os dias exibidos são o saldo que ainda falta gozar, já descontados os dias de abono e as férias registradas. Planeje o início considerando o saldo completo.</p>
        </div>
    </div>
</section>

<section class="card shadow-sm mb-4" aria-labelledby="rh-missing-title">
    <div class="card-header">
        <h4 id="rh-missing-title" class="h5 mb-0"><i class="fa-solid fa-clipboard-list me-2" aria-hidden="true"></i>Funcionários com informações pendentes</h4>
    </div>
    <div class="card-body">
        <p>Esta lista mostra quem ainda está <strong>sem ASO registrado</strong> ou <strong>sem período de férias cadastrado</strong>. Sem essas informações, o sistema não consegue acompanhar os respectivos prazos.</p>
        <?php if ($missing): ?>
        <div class="table-responsive">
            <table class="table table-striped align-middle mb-0">
                <caption class="visually-hidden">Funcionários que precisam do cadastro inicial de ASO ou período de férias.</caption>
                <thead><tr><th scope="col">Funcionário</th><th scope="col">O que falta cadastrar</th><?php if ($can('ViewEmployee')): ?><th scope="col">Ação</th><?php endif; ?></tr></thead>
                <tbody>
                <?php foreach ($missing as $row): ?>
                    <tr>
                        <th scope="row" class="fw-normal"><?= $h($row['full_name']) ?></th>
                        <td>
                            <?php if ($row['missing_aso']): ?><span class="badge bg-warning text-dark me-1 mb-1"><i class="fa-solid fa-briefcase-medical me-1" aria-hidden="true"></i>ASO não cadastrado</span><?php endif; ?>
                            <?php if ($row['missing_period']): ?><span class="badge bg-warning text-dark me-1 mb-1"><i class="fa-solid fa-umbrella-beach me-1" aria-hidden="true"></i>Período de férias não cadastrado</span><?php endif; ?>
                        </td>
                        <?php if ($can('ViewEmployee')): ?>
                        <td><a class="btn btn-primary btn-sm text-nowrap" href="<?= $h($url . 'view-employee/' . (int) $row['id']) ?>" aria-label="<?= $h('Abrir ficha de ' . $row['full_name']) ?>"><i class="fa-solid fa-eye me-1" aria-hidden="true"></i>Abrir ficha</a></td>
                        <?php endif; ?>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <?php else: ?>
        <div class="alert alert-success mb-2" role="status"><i class="fa-solid fa-circle-check me-1" aria-hidden="true"></i>Nenhum funcionário com essas informações faltando.</div>
        <p class="small text-muted mb-0">Os funcionários acompanhados possuem pelo menos um ASO e um período de férias cadastrados. Isso não confirma que estejam em dia; confira os vencimentos acima e mantenha os períodos atualizados.</p>
        <?php endif; ?>
    </div>
</section>
</div>
