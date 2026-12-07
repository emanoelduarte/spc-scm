<?php

declare(strict_types=1);

namespace App\admsDaman\Controllers\accountsPayable;

use App\admsDaman\Controllers\Services\PageLayoutService;
use App\admsDaman\Helpers\PaymentProvisionFilters;
use App\admsDaman\Models\Repository\AccountsPayableReportsRepository;
use App\admsDaman\Models\Repository\ProjectsRepository;
use App\admsDaman\Models\Repository\PurchaseDocumentsRepository;
use App\admsDaman\Views\Services\LoadViewService;
use DateTimeImmutable;

class PaymentProvision
{
    /**
     * Dados enviados para a View.
     */
    private array|string|null $data = null;


    /**
     * ============================================================
     * PROVISÃO DE PAGAMENTOS
     * ============================================================
     */
    public function index(): void
    {
        /*
         * =====================================================
         * FILTROS
         * =====================================================
         */
        /*
         * Leitura/validação centralizada (mesma usada no PDF e
         * no Excel). A data é normalizada para a terça-feira
         * da semana financeira.
         */
        $filters =
            PaymentProvisionFilters::fromRequest();

        $this->data['filters'] =
            $filters;


        /*
         * =====================================================
         * GERAR PROVISÃO
         * =====================================================
         */
        $reportsRepository =
            new AccountsPayableReportsRepository();


        $provision =
            $reportsRepository
                ->getPaymentProvisionByWeeks(
                    $filters['start_date'],
                    $filters['weeks'],
                    PaymentProvisionFilters::toRepositoryFilters(
                        $filters
                    )
                );


        $this->data['provision'] =
            $provision;

        $this->data['allowedWeeks'] =
            PaymentProvisionFilters::ALLOWED_WEEKS;

        $this->data['exportQuery'] =
            PaymentProvisionFilters::toQueryString(
                $filters
            );


        /*
         * =====================================================
         * DADOS AUXILIARES
         * =====================================================
         */
        $this->loadFilterOptions();


        /*
         * =====================================================
         * INFORMAÇÕES DA SEMANA FINANCEIRA
         * =====================================================
         */
        $this->data['financialWeekLabel'] =
            'Terça-feira a Segunda-feira';


        $this->data['projectionPeriodLabel'] =
            $this->formatDateBr(
                $provision['start_date']
            )
            .
            ' a '
            .
            $this->formatDateBr(
                $provision['end_date']
            );


        /*
         * =====================================================
         * PÁGINA
         * =====================================================
         */
        $this->configurePage();

        $this->loadView();
    }


    /**
     * ============================================================
     * OPÇÕES DOS FILTROS
     * ============================================================
     */
    private function loadFilterOptions(): void
    {
        /*
         * Obras.
         */
        $projectsRepository =
            new ProjectsRepository();


        $this->data['projects'] =
            $projectsRepository
                ->getAllProjectsSelect();


        /*
         * Fornecedores.
         *
         * Reutilizamos exatamente a identidade
         * tax:CNPJ / supplier:ID já utilizada
         * pelo módulo financeiro.
         */
        $purchaseDocumentsRepository =
            new PurchaseDocumentsRepository();


        $this->data['suppliers'] =
            $purchaseDocumentsRepository
                ->getPurchaseSuppliersSelect();
    }


    /**
     * Formatar data.
     */
    private function formatDateBr(
        string $date
    ): string {

        $dateObject =
            DateTimeImmutable::createFromFormat(
                '!Y-m-d',
                $date
            );


        if ($dateObject === false) {
            return $date;
        }


        return
            $dateObject->format(
                'd/m/Y'
            );
    }


    /**
     * Configuração da página.
     */
    private function configurePage(): void
    {
        $pageElements = [

            'title_head' =>
                'Provisão de Pagamentos',

            'menu' =>
                'payment-provision',

            'buttonPermissions' =>
                [],
        ];


        $pageLayoutService =
            new PageLayoutService();


        $this->data =
            array_merge(

                $this->data,

                $pageLayoutService
                    ->configurePageElements(
                        $pageElements
                    )
            );
    }


    /**
     * Carregar View.
     */
    private function loadView(): void
    {
        $loadView =
            new LoadViewService(

                'admsDaman/Views/accountsPayable/paymentProvision',

                $this->data
            );


        $loadView->loadView();
    }
}