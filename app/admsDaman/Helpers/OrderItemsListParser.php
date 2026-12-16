<?php

namespace App\admsDaman\Helpers;

/**
 * Lê uma lista de itens colada (WhatsApp, Excel, bloco de notas)
 * e transforma em linhas de item do pedido.
 *
 * Cada linha do texto vira um item. Formatos entendidos:
 *
 *   "10 sc cimento CP-II 50kg"     quantidade + unidade + descrição
 *   "- 3 m³ areia média"           marcadores do WhatsApp são ignorados
 *   "2,5 m3 de brita 1"            vírgula decimal; o "de" é descartado
 *   "50 tijolos 8 furos"           quantidade sem unidade
 *   "Tubo PVC 25mm - 12 barras"    descrição + separador + quantidade (+ unidade)
 *   "Joelho 90 PVC 25mm 20 pç"     descrição + quantidade + unidade no fim
 *   "Cimento;10;sc"                colunas do Excel (tab ou ponto e vírgula)
 *
 * Ele não adivinha: o que não reconhecer com segurança fica para a
 * pessoa conferir (review = true), e nada é gravado por aqui — só
 * preenche o formulário.
 *
 * As unidades vêm da tabela adms_daman_measurement_units; os apelidos
 * abaixo ligam o que as pessoas escrevem ao nome cadastrado.
 */
class OrderItemsListParser
{
    /** Máximo de linhas lidas por vez */
    public const MAX_LINES = 100;

    /**
     * Apelidos por nome de unidade cadastrada (em maiúsculas).
     * Unidade cadastrada que não estiver aqui é reconhecida pelo próprio nome.
     */
    private const ALIASES = [
        'UN' => ['un', 'und', 'unid', 'unidade', 'unidades', 'u'],
        'BD' => ['bd', 'balde', 'baldes'],
        'CT' => ['ct', 'cento', 'centos'],
        'DZ' => ['dz', 'duzia', 'dúzia', 'duzias', 'dúzias'],
        'GL' => ['gl', 'galao', 'galão', 'galoes', 'galões'],
        'KG' => ['kg', 'kgs', 'quilo', 'quilos'],
        'LT' => ['lt', 'l', 'litro', 'litros'],
        'LATA' => ['lata', 'latas'],
        'M' => ['m', 'mt', 'mts', 'metro', 'metros'],
        'M²' => ['m²', 'm2'],
        'M³' => ['m³', 'm3'],
        'PAR' => ['par', 'pares'],
        'PÇ' => ['pç', 'pc', 'pcs', 'peca', 'peça', 'pecas', 'peças'],
        'PCT' => ['pct', 'pacote', 'pacotes'],
        'KIT' => ['kit', 'kits'],
        'CX' => ['cx', 'caixa', 'caixas'],
    ];

    /**
     * Palavras que são unidade, mas que não existem no cadastro.
     * A quantidade é aproveitada e a unidade fica para a pessoa escolher,
     * com a palavra lida mostrada como dica.
     */
    private const UNREGISTERED_UNITS = [
        'sc', 'saco', 'sacos', 'br', 'barra', 'barras', 'rl', 'rolo', 'rolos',
        'tb', 'mil', 'milheiro', 'cj', 'conjunto', 'conjuntos', 'fd', 'fardo', 'fardos',
    ];

    /** Mapa apelido => id da unidade */
    private array $unitMap = [];

    /**
     * @param array $units Unidades cadastradas: [['id' => 1, 'name' => 'Un'], ...]
     */
    public function __construct(array $units)
    {
        foreach ($units as $unit) {

            $name = mb_strtoupper(trim((string) $unit['name']), 'UTF-8');
            $id = (int) $unit['id'];

            $this->unitMap[mb_strtolower($name, 'UTF-8')] = $id;

            foreach (self::ALIASES[$name] ?? [] as $alias) {
                $this->unitMap[$alias] = $id;
            }
        }
    }

    /**
     * Ler o texto colado.
     *
     * @return array Lista de itens:
     *   [
     *     'description' => 'CIMENTO CP-II 50KG',
     *     'quantity' => '10',            // como foi digitado ("2,5", "1.250")
     *     'adms_daman_measurement_units_id' => 3 | '',
     *     'unit_hint' => 'sc',           // palavra de unidade lida e não cadastrada
     *     'review' => true|false,        // falta quantidade ou unidade
     *   ]
     */
    public function parse(string $text): array
    {
        $lines = preg_split('/\R/u', $text) ?: [];
        $items = [];

        foreach ($lines as $line) {

            if (count($items) >= self::MAX_LINES) {
                break;
            }

            $item = $this->parseLine($line);

            if ($item !== null) {
                $items[] = $item;
            }
        }

        return $items;
    }

    /**
     * Ler uma linha. Devolve null para linha vazia.
     */
    private function parseLine(string $line): ?array
    {
        // Marcadores de lista e espaços nas pontas: "- ", "• ", "* ", "> "
        $line = trim(preg_replace('/^[\s\-–—•*·>]+/u', '', $line));

        if ($line === '') {
            return null;
        }

        // Colunas do Excel / CSV: "descrição;quantidade;unidade" (em qualquer ordem)
        if (preg_match('/[\t;]/', $line)) {
            return $this->parseColumns(preg_split('/[\t;]+/', $line));
        }

        $qty = '(\d+(?:[.,]\d+)*)';

        // 1) Começa pela quantidade: "10 sc cimento", "10sc cimento", "2,5 m3 de brita", "10x cimento"
        // O número não pode ser parte de uma medida: "3/4 joelho", "25mm tubo"
        if (preg_match('/^' . $qty . '(?![\/\d])(\s*)(?:x\s+|x(?=\s))?(.+)$/iu', $line, $m)) {

            $glued = $m[2] === '';
            $rest = trim($m[3]);
            $parts = preg_split('/\s+/u', $rest, 2);
            $token = $parts[0];
            $after = trim($parts[1] ?? '');

            $unit = $this->matchUnit($token);

            // "10sc cimento" vale; "25mm tubo" não ("mm" não é unidade de pedido)
            if ($glued && $unit === null && !preg_match('/^x\s/iu', substr($line, strlen($m[1])))) {
                return $this->build($line, '', '', '');
            }

            // Primeira palavra é unidade (cadastrada ou não) e há descrição depois dela
            if ($unit !== null && $after !== '') {
                return $this->build(
                    preg_replace('/^de\s+/iu', '', $after),
                    $m[1],
                    $unit['id'],
                    $unit['hint']
                );
            }

            // Unidade sem descrição depois ("10 sc"): não dá para saber o item
            if ($unit !== null) {
                return $this->build($line, '', '', '');
            }

            // Sem unidade: tudo depois da quantidade é descrição
            return $this->build(preg_replace('/^de\s+/iu', '', $rest), $m[1], '', '');
        }

        // 2) Termina na quantidade + unidade: "Joelho 90 PVC 25mm 20 pç", "Tubo PVC - 12 barras"
        if (preg_match('/^(.+?)\s*[-–:=]?\s+' . $qty . '\s*([^\s\d]+)$/u', $line, $m)) {

            $unit = $this->matchUnit($m[3]);

            if ($unit !== null) {
                return $this->build($m[1], $m[2], $unit['id'], $unit['hint']);
            }
        }

        // 3) Termina na quantidade, mas só com separador explícito: "Areia - 3".
        //    Sem separador ("cabo 2,5") o número costuma ser medida, não quantidade.
        if (preg_match('/^(.+?)\s*[-–:=]\s*' . $qty . '$/u', $line, $m)) {
            return $this->build($m[1], $m[2], '', '');
        }

        // 4) Não deu para separar com segurança: descrição inteira, para conferir
        return $this->build($line, '', '', '');
    }

    /**
     * Linha em colunas: a coluna numérica é a quantidade, a coluna que é
     * unidade vira unidade, o resto (a maior) é a descrição.
     */
    private function parseColumns(array $columns): ?array
    {
        $columns = array_values(array_filter(array_map('trim', $columns), fn ($c) => $c !== ''));

        if (empty($columns)) {
            return null;
        }

        $quantity = '';
        $unitId = '';
        $hint = '';
        $texts = [];

        foreach ($columns as $column) {

            if ($quantity === '' && preg_match('/^\d+(?:[.,]\d+)*$/', $column)) {
                $quantity = $column;
                continue;
            }

            $unit = $this->matchUnit($column);

            if ($unitId === '' && $hint === '' && $unit !== null) {
                $unitId = $unit['id'];
                $hint = $unit['hint'];
                continue;
            }

            $texts[] = $column;
        }

        return $this->build(implode(' ', $texts), $quantity, $unitId, $hint);
    }

    /**
     * Ver se a palavra é unidade.
     *
     * @return array|null ['id' => int|'' , 'hint' => ''|palavra] ou null se não for unidade
     */
    private function matchUnit(string $token): ?array
    {
        $key = mb_strtolower(rtrim(trim($token), '.'), 'UTF-8');

        if (isset($this->unitMap[$key])) {
            return ['id' => $this->unitMap[$key], 'hint' => ''];
        }

        if (in_array($key, self::UNREGISTERED_UNITS, true)) {
            return ['id' => '', 'hint' => $key];
        }

        return null;
    }

    private function build(string $description, string $quantity, int|string $unitId, string $hint): ?array
    {
        $description = trim(preg_replace('/\s+/u', ' ', $description));

        if ($description === '') {
            return null;
        }

        return [
            'description' => mb_strtoupper($description, 'UTF-8'),
            'quantity' => $quantity,
            'adms_daman_measurement_units_id' => $unitId,
            'unit_hint' => $hint,
            'review' => $quantity === '' || $unitId === '',
        ];
    }
}
