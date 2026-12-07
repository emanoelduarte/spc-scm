<?php

declare(strict_types=1);

namespace App\admsDaman\Controllers\accountsPayable;

use App\admsDaman\Helpers\PaymentProvisionFilters;
use App\admsDaman\Models\Repository\AccountsPayableReportsRepository;
use App\admsDaman\Models\Repository\ProjectsRepository;
use App\admsDaman\Models\Repository\PurchaseDocumentsRepository;
use DateTimeImmutable;
use Dompdf\Dompdf;
use Dompdf\Options;

class ExportPaymentProvisionPdf
{
    public function index(): void
    {
        /*
         * =====================================================
         * FILTROS
         * =====================================================
         */
        $filters =
            PaymentProvisionFilters::fromRequest();


        /*
         * =====================================================
         * SEMANA FINANCEIRA
         * =====================================================
         */
        $startDate =
            $filters['start_date'];


        /*
         * =====================================================
         * PROVISÃO
         * =====================================================
         */
        $repository =
            new AccountsPayableReportsRepository();


        $provision =
            $repository
                ->getPaymentProvisionByWeeks(
                    $startDate,
                    $filters['weeks'],
                    PaymentProvisionFilters::toRepositoryFilters(
                        $filters
                    )
                );


        /*
         * =====================================================
         * LABELS DOS FILTROS
         * =====================================================
         */
        $filterLabels =
            $this->getFilterLabels(
                $filters
            );


        /*
         * =====================================================
         * EXCLUÍDO POR SEMANA
         * =====================================================
         */
        $excludedByWeek =
            $this->calculateExcludedByWeek(
                $provision['weeks']
                ?? [],

                $provision['excluded_items']
                ?? []
            );


        /*
         * =====================================================
         * DADOS DA VIEW
         * =====================================================
         */
        $data = [

            'filters' =>
                $filters,

            'filterLabels' =>
                $filterLabels,

            'provision' =>
                $provision,

            'excludedByWeek' =>
                $excludedByWeek,

            'generatedAt' =>
                new DateTimeImmutable(),

        ];


        /*
         * =====================================================
         * HTML
         * =====================================================
         */
        $html =
            $this->renderPdfView(
                $data
            );


        /*
         * =====================================================
         * DOMPDF
         * =====================================================
         */
        $options =
            new Options();


        $options->set(
            'isHtml5ParserEnabled',
            true
        );


        $dompdf =
            new Dompdf(
                $options
            );


        $dompdf->loadHtml(
            $html,
            'UTF-8'
        );


        /*
         * Paisagem porque temos 7 colunas
         * no detalhamento.
         */
        $dompdf->setPaper(
            'A4',
            'landscape'
        );


        $dompdf->render();


        /*
         * =====================================================
         * NOME DO ARQUIVO
         * =====================================================
         */
        $fileName =
            'provisao-pagamentos-'
            .
            $provision['start_date']
            .
            '-'
            .
            $provision['end_date']
            .
            '.pdf';


        $dompdf->stream(
            $fileName,
            [
                'Attachment' =>
                    true,
            ]
        );


        exit;
    }


    /**
     * ============================================================
     * RENDERIZAR VIEW
     * ============================================================
     */
    private function renderPdfView(
        array $data
    ): string {

        $viewPath =
            dirname(
                __DIR__,
                2
            )
            .
            '/Views/accountsPayable/paymentProvisionPdf.php';


        if (!is_file($viewPath)) {

            throw new \RuntimeException(
                'View do PDF da provisão não encontrada.'
            );
        }


        ob_start();


        require $viewPath;


        $html =
            ob_get_clean();


        if ($html === false) {

            throw new \RuntimeException(
                'Não foi possível renderizar o PDF da provisão.'
            );
        }


        return $html;
    }


    /**
     * ============================================================
     * VALORES EXCLUÍDOS POR SEMANA
     * ============================================================
     */
    private function calculateExcludedByWeek(
        array $weeks,
        array $excludedItems
    ): array {

        $totals = [];


        foreach ($weeks as $week) {

            $weekNumber =
                (int) (
                    $week['week_number']
                    ?? 0
                );


            $totals[$weekNumber] =
                0.0;
        }


        foreach ($excludedItems as $item) {

            $dueDate =
                $item['due_date']
                ?? null;


            if (empty($dueDate)) {
                continue;
            }


            foreach ($weeks as $week) {

                if (
                    $dueDate
                    >=
                    $week['start_date']
                    &&
                    $dueDate
                    <=
                    $week['end_date']
                ) {

                    $weekNumber =
                        (int) $week[
                            'week_number'
                        ];


                    $totals[$weekNumber] +=
                        (float) (
                            $item[
                                'provision_amount'
                            ]
                            ?? 0
                        );


                    break;
                }
            }
        }


        foreach (
            $totals as $weekNumber => $total
        ) {

            $totals[$weekNumber] =
                round(
                    $total,
                    2
                );
        }


        return $totals;
    }


    /**
     * ============================================================
     * NOMES DOS FILTROS
     * ============================================================
     */
    private function getFilterLabels(
        array $filters
    ): array {

        /*
         * Obra.
         */
        $projectName =
            PaymentProvisionFilters::describeProjectFilter(
                $filters,
                (new ProjectsRepository())
                    ->getAllProjectsSelect()
            );


        /*
         * Fornecedores (Somente / Exceto / Todos).
         */
        $supplierFilter =
            PaymentProvisionFilters::describeSupplierFilter(
                $filters,
                (new PurchaseDocumentsRepository())
                    ->getPurchaseSuppliersSelect()
            );

        $isExclude =
            ($filters['supplier_mode'] ?? '')
            === PaymentProvisionFilters::MODE_EXCLUDE;


        return [

            'project_name' =>
                $projectName,

            'supplier_filter_label' =>
                $supplierFilter['label'],

            'supplier_filter_text' =>
                $supplierFilter['text'],

            /*
             * Mantido para os trechos que listam somente
             * os excluídos.
             */
            'excluded_supplier_names' =>
                $isExclude
                    ? $supplierFilter['names']
                    : [],
        ];
    }






}