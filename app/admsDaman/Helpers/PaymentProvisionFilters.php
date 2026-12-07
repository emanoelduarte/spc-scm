<?php

declare(strict_types=1);

namespace App\admsDaman\Helpers;

use DateTimeImmutable;

/**
 * ============================================================
 * FILTROS DA PROVISÃO DE PAGAMENTOS
 * ============================================================
 *
 * Ponto único de leitura/validação dos filtros usados pela
 * tela (PaymentProvision) e pelas exportações (PDF / Excel).
 *
 * Antes cada controller tinha a sua própria cópia, e elas
 * divergiram (as exportações só aceitavam 4/5/6/8/12 semanas,
 * a tela aceitava até 52). Centralizar evita isso.
 *
 * Filtro de fornecedor:
 *
 * supplier_mode = all     -> todos os fornecedores
 * supplier_mode = include -> SOMENTE os fornecedores marcados
 * supplier_mode = exclude -> todos, EXCETO os marcados
 *
 * supplier_keys[] = tax:CNPJ | supplier:ID
 *
 * Compatibilidade: links antigos com excluded_supplier_keys[]
 * continuam funcionando (viram modo "exclude").
 *
 * project_ids[] = obras (seleção múltipla). Vazio = todas.
 * Links antigos com project_id continuam funcionando.
 *
 * include_overdue = 1|0 -> incluir parcelas vencidas antes da
 * Semana 1 e ainda em aberto (bloco "Em atraso").
 * Ausente = 1 (padrão ligado). O formulário envia um hidden
 * com 0 antes do checkbox, para que desmarcar funcione.
 */
class PaymentProvisionFilters
{
    public const MODE_ALL = 'all';

    public const MODE_INCLUDE = 'include';

    public const MODE_EXCLUDE = 'exclude';


    /**
     * Quantidades de semanas oferecidas na interface.
     */
    public const ALLOWED_WEEKS = [
        4,
        8,
        12,
        16,
        20,
        24,
        36,
        52,
    ];


    public const DEFAULT_WEEKS = 4;


    /**
     * Ler e validar os filtros da query string.
     */
    public static function fromRequest(): array
    {
        $get =
            filter_input_array(
                INPUT_GET,
                FILTER_UNSAFE_RAW
            ) ?? [];


        /*
         * Data de referência (hoje, se vazia/inválida).
         */
        $referenceDate =
            self::normalizeDate(
                $get['reference_date'] ?? null
            )
            ?? (new DateTimeImmutable())->format('Y-m-d');


        /*
         * Semanas.
         */
        $weeks =
            isset($get['weeks'])
                ? (int) $get['weeks']
                : self::DEFAULT_WEEKS;

        if (!in_array($weeks, self::ALLOWED_WEEKS, true)) {
            $weeks = self::DEFAULT_WEEKS;
        }


        /*
         * Obras (seleção múltipla).
         *
         * Compatibilidade: project_id (uma obra) vira
         * project_ids = [id].
         */
        $projectIds =
            self::normalizeProjectIds(
                $get['project_ids']
                    ?? (
                        isset($get['project_id'])
                            ? [$get['project_id']]
                            : []
                    )
            );


        /*
         * Fornecedores.
         */
        $supplierKeys =
            self::normalizeSupplierKeys(
                $get['supplier_keys'] ?? []
            );

        $supplierMode =
            (string) ($get['supplier_mode'] ?? '');


        /*
         * Compatibilidade com o parâmetro antigo.
         */
        if (
            $supplierMode === ''
            &&
            empty($supplierKeys)
            &&
            !empty($get['excluded_supplier_keys'])
        ) {
            $supplierMode = self::MODE_EXCLUDE;

            $supplierKeys =
                self::normalizeSupplierKeys(
                    $get['excluded_supplier_keys']
                );
        }

        if (
            !in_array(
                $supplierMode,
                [self::MODE_ALL, self::MODE_INCLUDE, self::MODE_EXCLUDE],
                true
            )
        ) {
            $supplierMode = self::MODE_ALL;
        }

        /*
         * "Somente" ou "Exceto" sem nenhum fornecedor marcado
         * equivale a "Todos". Evita gerar provisão vazia por
         * engano no modo "Somente".
         */
        if (empty($supplierKeys)) {
            $supplierMode = self::MODE_ALL;
        }

        if ($supplierMode === self::MODE_ALL) {
            $supplierKeys = [];
        }


        /*
         * Vencidos em aberto (padrão: incluir).
         */
        $includeOverdue =
            !isset($get['include_overdue'])
            ||
            (string) $get['include_overdue'] !== '0';


        return [

            'reference_date' => $referenceDate,

            'start_date' =>
                self::normalizeToFinancialWeekTuesday(
                    $referenceDate
                ),

            'weeks' => $weeks,

            'project_ids' => $projectIds,

            'supplier_mode' => $supplierMode,

            'supplier_keys' => $supplierKeys,

            'include_overdue' => $includeOverdue,
        ];
    }


    /**
     * Filtros no formato esperado pelo Repository.
     */
    public static function toRepositoryFilters(
        array $filters
    ): array {

        return [
            'project_ids' => $filters['project_ids'] ?? [],

            'supplier_mode' =>
                $filters['supplier_mode'] ?? self::MODE_ALL,

            'supplier_keys' => $filters['supplier_keys'] ?? [],

            'include_overdue' =>
                (bool) ($filters['include_overdue'] ?? true),
        ];
    }


    /**
     * Query string para os links de PDF / Excel.
     */
    public static function toQueryString(
        array $filters
    ): string {

        $query = [
            'reference_date' => $filters['reference_date'] ?? null,
            'weeks' => $filters['weeks'] ?? self::DEFAULT_WEEKS,
            'project_ids' => $filters['project_ids'] ?? [],

            /*
             * Sempre explícito, para a exportação sair igual
             * à tela.
             */
            'include_overdue' =>
                ($filters['include_overdue'] ?? true) ? '1' : '0',
        ];

        if (
            ($filters['supplier_mode'] ?? self::MODE_ALL)
            !== self::MODE_ALL
        ) {
            $query['supplier_mode'] = $filters['supplier_mode'];
            $query['supplier_keys'] = $filters['supplier_keys'] ?? [];
        }

        return http_build_query(
            array_filter(
                $query,
                static fn(mixed $value): bool =>
                    $value !== null && $value !== '' && $value !== []
            )
        );
    }


    /**
     * Rótulo do filtro de fornecedor para cabeçalhos
     * de PDF / Excel / tela.
     *
     * @param array $suppliers Lista de getPurchaseSuppliersSelect()
     *
     * @return array{label: string, names: string[], text: string}
     */
    public static function describeSupplierFilter(
        array $filters,
        array $suppliers
    ): array {

        $mode = $filters['supplier_mode'] ?? self::MODE_ALL;

        $keys = $filters['supplier_keys'] ?? [];

        $names = [];

        if ($mode !== self::MODE_ALL) {

            foreach ($suppliers as $supplier) {

                if (
                    in_array(
                        (string) ($supplier['supplier_key'] ?? ''),
                        $keys,
                        true
                    )
                ) {
                    $names[] = (string) $supplier['supplier_name'];
                }
            }
        }

        $label = match ($mode) {
            self::MODE_INCLUDE => 'Somente fornecedores:',
            self::MODE_EXCLUDE => 'Fornecedores excluídos:',
            default => 'Fornecedores:',
        };

        $text =
            $mode === self::MODE_ALL
                ? 'Todos'
                : (!empty($names) ? implode(', ', $names) : 'Nenhum');

        return [
            'label' => $label,
            'names' => $names,
            'text' => $text,
        ];
    }


    /**
     * Rótulo do filtro de obras para cabeçalhos de PDF / Excel.
     *
     * @param array $projects Lista de getAllProjectsSelect()
     */
    public static function describeProjectFilter(
        array $filters,
        array $projects
    ): string {

        $projectIds = $filters['project_ids'] ?? [];

        if (empty($projectIds)) {
            return 'Todas as obras';
        }

        $names = [];

        foreach ($projects as $project) {

            if (in_array((int) $project['id'], $projectIds, true)) {
                $names[] = (string) $project['name'];
            }
        }

        return !empty($names)
            ? implode(', ', $names)
            : 'Todas as obras';
    }


    /**
     * IDs de obra: inteiros > 0, sem repetição.
     */
    public static function normalizeProjectIds(
        mixed $projectIds
    ): array {

        if (!is_array($projectIds)) {
            return [];
        }

        $normalized = [];

        foreach ($projectIds as $projectId) {

            $projectId = (int) $projectId;

            if ($projectId > 0) {
                $normalized[] = $projectId;
            }
        }

        return array_values(array_unique($normalized));
    }


    /**
     * Aceita somente tax:CNPJ (dígitos) e supplier:ID (> 0).
     */
    public static function normalizeSupplierKeys(
        mixed $supplierKeys
    ): array {

        if (!is_array($supplierKeys)) {
            return [];
        }

        $normalized = [];

        foreach ($supplierKeys as $supplierKey) {

            $supplierKey = trim((string) $supplierKey);

            if (str_starts_with($supplierKey, 'tax:')) {

                $taxId =
                    preg_replace('/\D/', '', substr($supplierKey, 4));

                if ($taxId !== '') {
                    $normalized[] = 'tax:' . $taxId;
                }

                continue;
            }

            if (str_starts_with($supplierKey, 'supplier:')) {

                $supplierId = (int) substr($supplierKey, 9);

                if ($supplierId > 0) {
                    $normalized[] = 'supplier:' . $supplierId;
                }
            }
        }

        return array_values(array_unique($normalized));
    }


    /**
     * Validar Y-m-d.
     */
    public static function normalizeDate(
        mixed $date
    ): ?string {

        $date = trim((string) $date);

        if ($date === '') {
            return null;
        }

        $dateObject =
            DateTimeImmutable::createFromFormat('!Y-m-d', $date);

        if (
            $dateObject === false
            ||
            $dateObject->format('Y-m-d') !== $date
        ) {
            return null;
        }

        return $date;
    }


    /**
     * Converter qualquer data para a terça-feira da
     * respectiva semana financeira (terça a segunda).
     */
    public static function normalizeToFinancialWeekTuesday(
        string $date
    ): string {

        $dateObject =
            DateTimeImmutable::createFromFormat('!Y-m-d', $date);

        if ($dateObject === false) {
            throw new \InvalidArgumentException(
                'Data de referência inválida.'
            );
        }

        /*
         * ISO: segunda = 1 ... domingo = 7.
         * Dias a voltar até a terça: terça 0 ... segunda 6.
         */
        $daysSinceTuesday =
            ((int) $dateObject->format('N') - 2 + 7) % 7;

        if ($daysSinceTuesday > 0) {
            $dateObject =
                $dateObject->modify('-' . $daysSinceTuesday . ' days');
        }

        return $dateObject->format('Y-m-d');
    }
}
