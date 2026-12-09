<?php

use App\admsDaman\Helpers\CSRFHelper;

$certificate = $this->data['certificate'] ?? null;
$expiryStatus = $this->data['expiry_status'] ?? null;
$history = $this->data['history'] ?? [];
$tableReady = (bool) ($this->data['table_ready'] ?? false);
$appKeyReady = (bool) ($this->data['app_key_ready'] ?? false);
$legacyReady = (bool) ($this->data['legacy_conversion_ready'] ?? false);
$usingEnvFallback = (bool) ($this->data['using_env_fallback'] ?? false);
$ufs = $this->data['ufs'] ?? [];
$selectedUf = (string) ($this->data['selected_uf'] ?? '');
$maxFileKb = (int) ($this->data['max_file_kb'] ?? 100);
$formatCnpj = $this->data['format_cnpj'] ?? static fn(string $cnpj): string => $cnpj;

$formatDate =
    static fn(?string $date): string =>
        !empty($date) ? date('d/m/Y', strtotime($date)) : '-';

$statusClasses = [
    'ok' => ['border' => 'border-success', 'badge' => 'bg-success', 'icon' => 'fa-circle-check text-success'],
    'warning' => ['border' => 'border-warning', 'badge' => 'bg-warning text-dark', 'icon' => 'fa-triangle-exclamation text-warning'],
    'danger' => ['border' => 'border-danger', 'badge' => 'bg-danger', 'icon' => 'fa-triangle-exclamation text-danger'],
    'expired' => ['border' => 'border-danger', 'badge' => 'bg-danger', 'icon' => 'fa-circle-xmark text-danger'],
];

$level = $expiryStatus['level'] ?? 'ok';
$classes = $statusClasses[$level] ?? $statusClasses['ok'];

$canUpload = $tableReady && $appKeyReady;

?>

<div class="container-fluid px-4">

    <!-- ====================================================== -->
    <!-- TÍTULO E BREADCRUMB                                    -->
    <!-- ====================================================== -->

    <div class="mb-1 d-flex flex-column flex-sm-row gap-2">

        <h2 class="mt-3">Certificado Digital</h2>

        <ol class="breadcrumb mb-3 mt-0 mt-sm-3 ms-auto">
            <li class="breadcrumb-item">
                <a class="text-decoration-none" href="<?= $_ENV['URL_ADM']; ?>dashboard">Dashboard</a>
            </li>
            <li class="breadcrumb-item active" aria-current="page">Certificado Digital</li>
        </ol>

    </div>

    <p class="text-muted mb-4">
        Certificado A1 (e-CNPJ) usado para buscar as NF-e na SEFAZ.
        Quando renovar, basta enviar o arquivo novo aqui.
    </p>


    <?php include './app/admsDaman/Views/partials/alerts.php'; ?>


    <!-- ====================================================== -->
    <!-- PENDÊNCIAS DE INSTALAÇÃO                               -->
    <!-- ====================================================== -->

    <?php if (!$tableReady): ?>

        <div class="alert alert-danger">
            <i class="fa-solid fa-database me-1"></i>
            A tabela de certificados ainda não existe. Execute as migrations do sistema.
        </div>

    <?php elseif (!$appKeyReady): ?>

        <div class="alert alert-danger">
            <i class="fa-solid fa-key me-1"></i>
            A chave de criptografia <code>APP_KEY</code> não está configurada no servidor.
            Ela é criada uma única vez na instalação e protege o certificado guardado no banco.
        </div>

    <?php endif; ?>


    <div class="row g-4">

        <!-- ================================================== -->
        <!-- CERTIFICADO ATIVO                                  -->
        <!-- ================================================== -->

        <div class="col-lg-6">

            <?php if ($certificate !== null): ?>

                <div class="card shadow-sm h-100 border-2 <?= $classes['border']; ?>">

                    <div class="card-header d-flex justify-content-between align-items-center">

                        <span>
                            <i class="fa-solid fa-certificate me-1"></i>
                            Certificado ativo
                        </span>

                        <span class="badge <?= $classes['badge']; ?>">
                            <?= htmlspecialchars($expiryStatus['label'] ?? ''); ?>
                        </span>

                    </div>

                    <div class="card-body">

                        <h5 class="mb-1">
                            <?= htmlspecialchars($certificate['holder_name']); ?>
                        </h5>

                        <div class="text-muted mb-3">
                            CNPJ <?= htmlspecialchars($formatCnpj((string) $certificate['cnpj'])); ?>
                            · UF <?= htmlspecialchars($certificate['uf']); ?>
                        </div>


                        <div class="row g-3">

                            <div class="col-sm-6">
                                <div class="small text-muted">Válido de</div>
                                <div><?= $formatDate($certificate['valid_from']); ?></div>
                            </div>

                            <div class="col-sm-6">
                                <div class="small text-muted">Válido até</div>
                                <div class="fw-bold">
                                    <i class="fa-solid <?= $classes['icon']; ?> me-1"></i>
                                    <?= $formatDate($certificate['valid_to']); ?>
                                </div>
                            </div>

                            <div class="col-sm-6">
                                <div class="small text-muted">Emitido por</div>
                                <div><?= htmlspecialchars($certificate['issuer_name'] ?? '-'); ?></div>
                            </div>

                            <div class="col-sm-6">
                                <div class="small text-muted">Cadastrado em</div>
                                <div>
                                    <?= $formatDate($certificate['created_at']); ?>
                                    <?php if (!empty($certificate['created_by_name'])): ?>
                                        por <?= htmlspecialchars($certificate['created_by_name']); ?>
                                    <?php endif; ?>
                                </div>
                            </div>

                        </div>


                        <?php if (!empty($certificate['was_converted'])): ?>

                            <div class="small text-muted mt-3">
                                <i class="fa-solid fa-rotate me-1"></i>
                                O arquivo enviado estava no formato antigo e foi convertido automaticamente.
                            </div>

                        <?php endif; ?>


                        <?php if (in_array($level, ['warning', 'danger', 'expired'], true)): ?>

                            <div class="alert <?= $level === 'warning' ? 'alert-warning' : 'alert-danger'; ?> mt-3 mb-0">
                                <?= $level === 'expired'
                                    ? 'O certificado venceu. A busca de NF-e na SEFAZ não funciona até enviar o certificado renovado.'
                                    : 'Providencie a renovação com a certificadora e envie o arquivo novo ao lado.'; ?>
                            </div>

                        <?php endif; ?>

                    </div>

                </div>

            <?php else: ?>

                <div class="card shadow-sm h-100">

                    <div class="card-body d-flex flex-column justify-content-center text-center py-5">

                        <i class="fa-solid fa-certificate fs-1 text-muted mb-3"></i>

                        <h5>Nenhum certificado cadastrado</h5>

                        <?php if ($usingEnvFallback): ?>

                            <p class="text-muted mb-0">
                                A SEFAZ está usando o certificado configurado manualmente no servidor (.env).
                                Envie o certificado aqui para passar a gerenciá-lo pelo sistema.
                            </p>

                        <?php else: ?>

                            <p class="text-muted mb-0">
                                Envie o certificado A1 da empresa para ativar a busca de NF-e na SEFAZ.
                            </p>

                        <?php endif; ?>

                    </div>

                </div>

            <?php endif; ?>

        </div>


        <!-- ================================================== -->
        <!-- ENVIAR / SUBSTITUIR                                -->
        <!-- ================================================== -->

        <div class="col-lg-6">

            <div class="card shadow-sm h-100">

                <div class="card-header">
                    <i class="fa-solid fa-upload me-1"></i>
                    <?= $certificate !== null ? 'Substituir certificado' : 'Enviar certificado'; ?>
                </div>

                <div class="card-body">

                    <form
                        method="POST"
                        action="<?= $_ENV['URL_ADM']; ?>digital-certificate"
                        enctype="multipart/form-data"
                        autocomplete="off">

                        <input
                            type="hidden"
                            name="csrf_token"
                            value="<?= CSRFHelper::generateCSRFToken('form_digital_certificate'); ?>">


                        <div class="mb-3">

                            <label for="certificate_file" class="form-label">
                                Arquivo do certificado A1
                            </label>

                            <input
                                type="file"
                                class="form-control"
                                id="certificate_file"
                                name="certificate_file"
                                accept=".pfx,.p12,application/x-pkcs12"
                                required
                                <?= $canUpload ? '' : 'disabled'; ?>>

                            <div class="form-text">
                                .pfx ou .p12, até <?= $maxFileKb; ?> KB.
                            </div>

                        </div>


                        <div class="mb-3">

                            <label for="certificate_password" class="form-label">
                                Senha do certificado
                            </label>

                            <input
                                type="password"
                                class="form-control"
                                id="certificate_password"
                                name="certificate_password"
                                autocomplete="new-password"
                                required
                                <?= $canUpload ? '' : 'disabled'; ?>>

                            <div class="form-text">
                                Usada só para abrir o arquivo. Ela não fica guardada no sistema.
                            </div>

                        </div>


                        <div class="mb-3">

                            <label for="uf" class="form-label">
                                UF da empresa
                            </label>

                            <select
                                class="form-select"
                                id="uf"
                                name="uf"
                                required
                                <?= $canUpload ? '' : 'disabled'; ?>>

                                <option value="">Selecione</option>

                                <?php foreach ($ufs as $uf): ?>
                                    <option value="<?= $uf; ?>" <?= $uf === $selectedUf ? 'selected' : ''; ?>>
                                        <?= $uf; ?>
                                    </option>
                                <?php endforeach; ?>

                            </select>

                        </div>


                        <ul class="small text-muted ps-3">
                            <li>O CNPJ, a razão social e a validade são lidos do próprio certificado.</li>
                            <li>Certificados no formato antigo são convertidos automaticamente.</li>
                            <li>O certificado atual só é substituído se o novo for válido e do mesmo CNPJ.</li>
                        </ul>


                        <button
                            type="submit"
                            class="btn btn-primary"
                            <?= $canUpload ? '' : 'disabled'; ?>>

                            <i class="fa-solid fa-shield-halved me-1"></i>
                            <?= $certificate !== null ? 'Validar e substituir' : 'Validar e cadastrar'; ?>

                        </button>

                    </form>

                </div>

            </div>

        </div>

    </div>


    <!-- ====================================================== -->
    <!-- HISTÓRICO                                              -->
    <!-- ====================================================== -->

    <?php if (!empty($history)): ?>

        <div class="card shadow-sm mt-4 mb-4">

            <div class="card-header">
                <i class="fa-solid fa-clock-rotate-left me-1"></i>
                Histórico
            </div>

            <div class="card-body p-0">

                <div class="table-responsive">

                    <table class="table table-hover align-middle mb-0">

                        <thead>
                            <tr>
                                <th>Titular</th>
                                <th>CNPJ</th>
                                <th>Validade</th>
                                <th>Cadastrado</th>
                                <th>Situação</th>
                            </tr>
                        </thead>

                        <tbody>

                            <?php foreach ($history as $item): ?>

                                <tr>
                                    <td><?= htmlspecialchars($item['holder_name']); ?></td>
                                    <td class="text-nowrap"><?= htmlspecialchars($formatCnpj((string) $item['cnpj'])); ?></td>
                                    <td class="text-nowrap">
                                        <?= $formatDate($item['valid_from']); ?> a <?= $formatDate($item['valid_to']); ?>
                                    </td>
                                    <td class="text-nowrap">
                                        <?= $formatDate($item['created_at']); ?>
                                        <?php if (!empty($item['created_by_name'])): ?>
                                            <div class="small text-muted"><?= htmlspecialchars($item['created_by_name']); ?></div>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <?php if (!empty($item['is_active'])): ?>
                                            <span class="badge bg-success">Ativo</span>
                                        <?php else: ?>
                                            <span class="badge bg-secondary">Substituído</span>
                                            <div class="small text-muted"><?= $formatDate($item['deactivated_at']); ?></div>
                                        <?php endif; ?>
                                    </td>
                                </tr>

                            <?php endforeach; ?>

                        </tbody>

                    </table>

                </div>

            </div>

        </div>

    <?php endif; ?>

</div>
