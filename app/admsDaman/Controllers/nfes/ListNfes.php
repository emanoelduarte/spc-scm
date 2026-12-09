<?php

namespace App\admsDaman\Controllers\nfes;

use App\admsDaman\Controllers\Services\PageLayoutService;
use App\admsDaman\Models\Repository\NfeRepository;
use App\admsDaman\Models\Services\DigitalCertificateService;
use App\admsDaman\Models\Repository\PurchaseDocumentsRepository;
use App\admsDaman\Views\Services\LoadViewService;
use DateTimeImmutable;

/**
 * Controller para listar as NF-e recebidas.
 *
 * Duas abas (pendentes / conferidas) com os mesmos filtros:
 *
 *   section    pending | checked
 *   page       página da aba atual
 *   q          número, fornecedor, CNPJ ou chave
 *   date_from  emissão a partir de (Y-m-d)
 *   date_to    emissão até (Y-m-d)
 *   situation  ver NfeRepository::SITUATIONS
 *
 * @author Emanoel
 */
class ListNfes
{
    private const LIMIT_RESULT = 15;

    /**
     * Dados enviados para a View.
     *
     * @var array|string|null
     */
    private array|string|null $data = null;


    public function index(): void
    {
        $get = filter_input_array(INPUT_GET, FILTER_UNSAFE_RAW) ?? [];


        /*
         * =====================================================
         * FILTROS
         * =====================================================
         */
        $filters = [
            'q' => mb_substr(trim((string) ($get['q'] ?? '')), 0, 100),
            'date_from' => $this->normalizeDate($get['date_from'] ?? null),
            'date_to' => $this->normalizeDate($get['date_to'] ?? null),
            'situation' => array_key_exists((string) ($get['situation'] ?? ''), NfeRepository::SITUATIONS)
                ? (string) $get['situation']
                : '',
        ];

        $section =
            ($get['section'] ?? '') === 'checked'
                ? 'checked'
                : 'pending';

        $page = max(1, (int) ($get['page'] ?? 1));


        $nfeRepository = new NfeRepository();


        /*
         * Última sincronização com a SEFAZ.
         */
        $this->data['nfe_sync'] =
            $nfeRepository->getSyncData(
                (new DigitalCertificateService())->getCompanyCnpj()
            );


        /*
         * =====================================================
         * TOTAIS DAS ABAS (com os filtros)
         * =====================================================
         */
        $pendingTotal = $nfeRepository->countNfesByCheckedStatus(0, $filters);

        $checkedTotal = $nfeRepository->countNfesByCheckedStatus(1, $filters);

        $total = $section === 'checked' ? $checkedTotal : $pendingTotal;

        $totalPages = max(1, (int) ceil($total / self::LIMIT_RESULT));

        $page = min($page, $totalPages);


        /*
         * =====================================================
         * NF-e DA ABA ATUAL
         * =====================================================
         */
        $nfes = $nfeRepository->getNfesByCheckedStatus(
            $section === 'checked' ? 1 : 0,
            $page,
            self::LIMIT_RESULT,
            $filters
        );


        /*
         * Resumo financeiro só das notas da página que têm
         * lançamento (evita carregar o financeiro inteiro).
         */
        $launchedIds = array_values(array_filter(
            array_map(
                static fn(array $nfe): int => !empty($nfe['purchase_document_id']) ? (int) $nfe['id'] : 0,
                $nfes
            )
        ));

        $financialSummaryByNfeId =
            !empty($launchedIds)
                ? (new PurchaseDocumentsRepository())->getFinancialSummaryByNfeIds($launchedIds)
                : [];

        foreach ($nfes as &$nfe) {
            $nfe['financial'] = $financialSummaryByNfeId[(int) $nfe['id']] ?? null;
        }

        unset($nfe);


        /*
         * =====================================================
         * DADOS DA VIEW
         * =====================================================
         */
        $this->data['nfes'] = $nfes;

        $this->data['section'] = $section;

        $this->data['filters'] = $filters;

        $this->data['situations'] = NfeRepository::SITUATIONS;

        $this->data['counters'] = $nfeRepository->getSituationCounters();

        $this->data['totals'] = [
            'pending' => $pendingTotal,
            'checked' => $checkedTotal,
        ];

        $this->data['pagination'] = [
            'current_page' => $page,
            'total_pages' => $totalPages,
            'total_records' => $total,
            'limit' => self::LIMIT_RESULT,
        ];


        $pageLayoutService = new PageLayoutService();

        $this->data = array_merge(
            $this->data,
            $pageLayoutService->configurePageElements([
                'title_head' => 'NF-e Recebidas',
                'menu' => 'list-nfes',
                'buttonPermissions' => [],
            ])
        );

        (new LoadViewService(
            'admsDaman/Views/nfes/list',
            $this->data
        ))->loadView();
    }


    /**
     * Aceitar somente datas válidas Y-m-d.
     */
    private function normalizeDate(mixed $date): ?string
    {
        $date = trim((string) $date);

        if ($date === '') {
            return null;
        }

        $parsed = DateTimeImmutable::createFromFormat('!Y-m-d', $date);

        return $parsed !== false && $parsed->format('Y-m-d') === $date
            ? $date
            : null;
    }
}
