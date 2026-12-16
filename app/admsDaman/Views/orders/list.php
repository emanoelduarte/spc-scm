<?php

use App\admsDaman\Helpers\CSRFHelper;

// Gerar o token CSRF para validar o usuário
$csrf_token = CSRFHelper::generateCSRFToken('form_delete_order');
?>
<div class="container-fluid px-4">

    <div class="mb-1 hstack gap-2">
        <h2 class="mt-3">Pedidos</h2>

        <ol class="breadcrumb mb-3 mt-3 ms-auto">
            <li class="breadcrumb-item">
                <a class="text-decoration-none" href="<?= $_ENV['URL_ADM'] ?>dashboard">Dashboard</a>
            </li>
            <li class="breadcrumb-item active" aria-current="page">Pedidos</li>
            </li>
        </ol>
    </div>

    <div class="card mb-4 border-light shadow">
        <div class="card-header hstack gap-2">
            <span>Filtrar</span>
        </div>

        <div class="card-body">

            <?php  // Formulário para buscar pedido por item 
            ?>
            <form action="<?= $_ENV['URL_ADM'] ?>list-orders/1" method="GET">
                <div class="d-flex flex-column flex-sm-row gap-2 align-items-stretch align-items-sm-center">

                    <input type="text" class="form-control flex-grow-1" name="description"
                        value="<?= htmlspecialchars((string) ($this->data['search']['description'] ?? ''), ENT_QUOTES, 'UTF-8') ?>" placeholder="Pesquise por item">

                    <div class="d-flex gap-2">
                        <button type="submit" class="btn btn-success text-nowrap flex-grow-1 flex-sm-grow-0">
                            <i class="fa-solid fa-magnifying-glass"></i> Buscar
                        </button>

                        <a href="<?= $_ENV['URL_ADM'] . 'list-orders'; ?>"
                            class="btn btn-secondary text-nowrap flex-grow-1 flex-sm-grow-0">
                            <i class="fa-solid fa-filter-circle-xmark"></i> Limpar
                        </a>
                    </div>

                </div>
            </form>

            <div class="d-flex justify-content-end">
                <button id="openFilter" class="btn btn-outline-secondary mt-2">
                    <i class="fa-solid fa-filter"></i> Filtros
                </button>
            </div>

        </div>
    </div>

    <div class="card mb-4 border-light shadow">
        <div class="card-header hstack gap-2">
            <span>Listar</span>

            <?php
            // Aviso de pedidos atrasados (previsão vencida e ainda não recebidos)
            $lateCount = (int) ($this->data['late_count'] ?? 0);
            $lateOnly = !empty($this->data['search']['late_only']);
            ?>

            <?php if ($lateOnly): ?>
                <a href="<?= $_ENV['URL_ADM'] . 'list-orders'; ?>" class="btn btn-danger btn-sm">
                    <i class="fa-solid fa-triangle-exclamation"></i> Mostrando só atrasados · ver todos
                </a>
            <?php elseif ($lateCount > 0): ?>
                <a href="<?= $_ENV['URL_ADM'] . 'list-orders/1?late_only=1'; ?>" class="btn btn-outline-danger btn-sm">
                    <i class="fa-solid fa-triangle-exclamation"></i>
                    <?= $lateCount ?> <?= $lateCount === 1 ? 'pedido atrasado' : 'pedidos atrasados' ?> · ver só atrasados
                </a>
            <?php endif; ?>

            <span class="ms-auto">
                <?php if (in_array("CreateOrder", $this->data['buttonPermissions'])): ?>
                <a href="<?= $_ENV['URL_ADM'] . 'create-order'; ?>" class="btn btn-success btn-sm"><i
                        class="fa-solid fa-circle-plus"></i> Cadastrar</a>
                <?php endif; ?>
            </span>
        </div>

        <div class="card-body">
            <?php // Incluir arquivo responsável por alerta
            include './app/admsDaman/Views/partials/alerts.php';
            // Acessa o IF quando encontrar o elemento no array orders
            if ($this->data['orders'] ?? false) {
            ?>

            <table class="table table-striped table-hover">
                <thead>
                    <tr>
                        <th scope="col">Pedido</th>
                        <th scope="col">Obra</th>
                        <th scope="col" class="d-none d-md-table-cell">Status</th>
                        <th scope="col" class="d-none d-md-table-cell">Tipo</th>
                        <th scope="col" class="d-none d-md-table-cell">Prev. Receb.</th>
                        <th scope="col" class="d-none d-md-table-cell">Data do Pedido</th>
                        <th scope="col" class="text-center">Ações</th>
                    </tr>
                </thead>
                <tbody>
                    <?php
                        // Percorrer o array de Pedidos
                        foreach ($this->data['orders'] as $order) {
                            extract($order);

                            $created = ($created_at ? date('d/m/Y', strtotime($created_at)) : "");
                        ?>

                    <?php
                            // Verificar o Status e aplicar a cor na borda do pedido
                            switch ($status_id) {
                                case 1:
                                    $highlightClass = "highlight-analysis";
                                    break;
                                case 2:
                                    $highlightClass = "highlight-budget";
                                    break;
                                case 3:
                                    $highlightClass = "highlight-purchased";
                                    break;
                                case 4:
                                    $highlightClass = "highlight-partial-purchase";
                                    break;
                                case 5:
                                    $highlightClass = "highlight-delivered";
                                    break;
                                case 6:
                                    $highlightClass = "highlight-partial-delivery";
                                    break;
                                case 7:
                                    $highlightClass = "highlight-rented";
                                    break;
                                case 8:
                                    $highlightClass = "highlight-returned";
                                    break;
                                case 9:
                                    $highlightClass = "highlight-partial-return";
                                    break;
                                case 10:
                                    $highlightClass = "highlight-canceled";
                                    break;
                                default:
                                    $highlightClass = "highlight-analysis";
                            }
                            ?>

                    <tr class="<?= htmlspecialchars((string) ($highlightClass ?? ''), ENT_QUOTES, 'UTF-8') ?>">
                        <td><?= htmlspecialchars((string) ($pedido_id ?? ''), ENT_QUOTES, 'UTF-8') ?></td>
                        <td><?= htmlspecialchars((string) ($project_name ?? ''), ENT_QUOTES, 'UTF-8') ?></td>
                        <td class="d-none d-md-table-cell"><?= htmlspecialchars((string) ($status_name ?? ''), ENT_QUOTES, 'UTF-8') ?></td>
                        <td class="d-none d-md-table-cell"><?= htmlspecialchars((string) ($name_tape ?? ''), ENT_QUOTES, 'UTF-8') ?></td>

                        <td class="d-none d-md-table-cell text-nowrap">
                            <?php
                            $expected = !empty($expected_receipt_date) ? date('d/m/Y', strtotime($expected_receipt_date)) : '';
                            $daysLate = (int) ($days_late ?? 0);
                            ?>
                            <?php if ($daysLate > 0): ?>
                                <span class="text-danger fw-semibold"><?= $expected ?></span>
                                <span class="badge text-bg-danger ms-1" title="Previsão de recebimento vencida">
                                    <?= $daysLate ?> <?= $daysLate === 1 ? 'dia' : 'dias' ?>
                                </span>
                            <?php elseif (!empty($due_today)): ?>
                                <?= $expected ?> <span class="badge text-bg-warning ms-1">hoje</span>
                            <?php else: ?>
                                <?= $expected ?>
                            <?php endif; ?>
                        </td>
                        <td class="d-none d-md-table-cell"><?= htmlspecialchars((string) ($created ?? ''), ENT_QUOTES, 'UTF-8') ?></td>
                        <td class="text-center">
                            <?php if (in_array("ViewOrder", $this->data['buttonPermissions'])): ?>
                            <a href="<?= $_ENV['URL_ADM'] . 'view-order/' . $pedido_id; ?>"
                                class="btn btn-primary btn-sm me-1 mb-1"><i class="fa-solid fa-eye"></i> Visualizar</a>
                            <?php endif; ?>

                            <?php if (($order) and ($order['adms_daman_acquisition_types_id'] == 1)): ?>

                            <?php if (in_array("UpdateOrder", $this->data['buttonPermissions'])): ?>
                            <a href="<?= $_ENV['URL_ADM'] . 'update-order/' . $pedido_id; ?>"
                                class="btn btn-warning btn-sm me-1 mb-1"><i class="fa-regular fa-pen-to-square"></i>
                                Editar</a>
                            <?php endif; ?>

                            <?php else: ?>

                            <?php if (in_array("UpdateRentalOrder", $this->data['buttonPermissions'])): ?>
                            <a href="<?= $_ENV['URL_ADM'] . 'update-rental-order/' . $pedido_id; ?>"
                                class="btn btn-warning btn-sm me-1 mb-1"><i class="fa-regular fa-pen-to-square"></i>
                                Editar</a>

                            <?php endif; ?>
                            <?php endif; ?>


                            <?php if (in_array("DeleteOrder", $this->data['buttonPermissions'])): ?>
                            <?php  // Formulário para envio dos dados para deletar Pedido 
                                        // 
                                        ?>
                            <form id="formDelete<?= htmlspecialchars((string) ($pedido_id ?? ''), ENT_QUOTES, 'UTF-8') ?>" action="<?= $_ENV['URL_ADM'] ?>delete-order"
                                method="POST" class="d-inline">

                                <input type="hidden" name="csrf_token" value="<?= htmlspecialchars((string) ($csrf_token ?? ''), ENT_QUOTES, 'UTF-8') ?>">

                                <input type="hidden" name="id" id="id" value="<?= htmlspecialchars((string) ($pedido_id ?? ''), ENT_QUOTES, 'UTF-8') ?>">

                                <button type="submit" class="btn btn-danger btn-sm me-1 mb-1"
                                    onclick="confirmDeletion(event, <?= htmlspecialchars((string) ($pedido_id ?? ''), ENT_QUOTES, 'UTF-8') ?>)"> <i
                                        class="fa-solid fa-trash"></i> Apagar</button>

                            </form>
                            <?php endif; ?>

                        </td>
                    </tr>
                    <?php } ?>
                </tbody>
            </table>

            <?php
                // Adiconar o arquivo de paginação
                require_once './app/admsDaman/Views/partials/pagination.php';
            } else {
                echo "<div class='alert alert-danger' role='alert'>Nenhum Pedido encontrado</div>";
            }
            ?>
        </div>
    </div>
</div>

<!-- Overlay -->
<div id="overlay"></div>

<!-- Sidebar de Filtro -->
<div id="filterSidebar">
    <h5>Filtrar Pedidos</h5>

    <?php // Inclui o action para o formulário sempre submeter e começar da página 1?>
    <form action="<?= $_ENV['URL_ADM'] ?>list-orders/1" method="GET" id="filterForm">

        <?php // Campo para pesquisar pedido por numero 
        ?>
        <div class="mb-2">
            <label class="mt-4 fw-bold">Nº Pedido</label>
            <input type="text" class="form-control" id="order_number"
                value="<?= htmlspecialchars((string) ($this->data['search']['order_number'] ?? ''), ENT_QUOTES, 'UTF-8') ?>" name="order_number"
                placeholder="Número do pedido">
        </div>

        <div class="mb-2">
            <label class="fw-bold">Obra</label>

            <select name="adms_daman_project_id" class="form-select" id="adms_daman_project_id">
                <option value="" selected>Selecione</option>

                <?php
                // Verificar se existe pacotes
                if ($this->data['getAllProjectsSelect'] ?? false) {

                    // Percorrer array de pacotes
                    foreach ($this->data['getAllProjectsSelect'] as $getAllProjectsSelect) {
                        extract($getAllProjectsSelect);

                        // Verificar se deve manter selecionada a opção
                        $selected = isset($this->data['search']['adms_daman_project_id']) && $this->data['search']['adms_daman_project_id'] == $id ? 'selected' : '';

                        echo "<option value='$id' $selected>$name</option>";
                    }
                }
                ?>
            </select>
        </div>

        <div class="mb-2">
            <label class="fw-bold">Status</label>
            <select name="adms_daman_acquisition_status_id" class="form-select" id="adms_daman_acquisition_status_id">
                <option value="" selected>Selecione</option>

                <?php
                // Verificar se existe pacotes
                if ($this->data['getAllStatusSelect'] ?? false) {

                    // Percorrer array de pacotes
                    foreach ($this->data['getAllStatusSelect'] as $getAllStatusSelect) {
                        extract($getAllStatusSelect);

                        // Verificar se deve manter selecionada a opção
                        $selected = isset($this->data['search']['adms_daman_acquisition_status_id']) && $this->data['search']['adms_daman_acquisition_status_id'] == $id ? 'selected' : '';

                        echo "<option value='$id' $selected>$name</option>";
                    }
                }
                ?>
            </select>
        </div>

        <div class="mb-2">
            <label class="fw-bold">Categoria</label>
            <select name="adms_daman_category_id" class="form-select" id="adms_daman_category_id">
                <option value="" selected>Selecione</option>

                <?php
                // Verificar se existe pacotes
                if ($this->data['getAllCategoriesSelect'] ?? false) {

                    // Percorrer array de pacotes
                    foreach ($this->data['getAllCategoriesSelect'] as $getAllCategoriesSelect) {
                        extract($getAllCategoriesSelect);

                        // Verificar se deve manter selecionada a opção
                        $selected = isset($this->data['search']['adms_daman_category_id']) && $this->data['search']['adms_daman_category_id'] == $id ? 'selected' : '';

                        echo "<option value='$id' $selected>$name</option>";
                    }
                }
                ?>
            </select>
        </div>

        <div class="mb-2">
            <label class="fw-bold">Data Inicial</label>
            <input type="date" name="data_inicio" class="form-control"
                value="<?= htmlspecialchars((string) ($this->data['search']['data_inicio'] ?? ''), ENT_QUOTES, 'UTF-8') ?>">
        </div>

        <div class="mb-2">
            <label class="fw-bold">Data Final</label>
            <input type="date" name="data_fim" class="form-control"
                value="<?= htmlspecialchars((string) ($this->data['search']['data_fim'] ?? ''), ENT_QUOTES, 'UTF-8') ?>">
        </div>

        <div class="form-check mt-3">
            <input class="form-check-input" type="checkbox" name="late_only" value="1" id="late_only"
                <?= !empty($this->data['search']['late_only']) ? 'checked' : '' ?>>
            <label class="form-check-label fw-bold" for="late_only">Somente atrasados</label>
        </div>

        <button type="submit" class="btn btn-success w-100 mt-3"><i class="fa-solid fa-filter"></i>
            Filtrar
        </button>
        <a href="<?= $_ENV['URL_ADM'] . 'list-orders'; ?>" class="btn btn-secondary w-100 mt-3">
            <i class="fa-solid fa-filter-circle-xmark"></i> Limpar
        </a>

    </form>
</div>