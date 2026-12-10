<?php

namespace App\admsDaman\Helpers;

/**
 * Conversão de números digitados no formulário para o banco (e de volta).
 *
 * Por que existe: o banco (DECIMAL) e o PHP só entendem PONTO como
 * separador decimal. Quando o valor "1,5" chega cru:
 *   - (float) "1,5"   vira 1    (o PHP para de ler na vírgula);
 *   - MySQL não estrito grava 1.00 (descarta depois da vírgula);
 *   - MySQL estrito recusa ("Data truncated") e o cadastro falha.
 * Por isso TODO valor decimal vindo de formulário deve passar por aqui
 * antes de ir ao banco ou entrar em conta.
 *
 * Regras de leitura:
 *   "1,5"        -> 1.5      vírgula é decimal (padrão brasileiro)
 *   "1.234,56"   -> 1234.56  com vírgula, o ponto é milhar
 *   "1.5"        -> 1.5      só um ponto e até 2 casas: decimal
 *   "1.500"      -> 1500     ponto seguido de 3 dígitos: milhar
 *                            (o banco guarda 2 casas, então 3 casas nunca é decimal)
 *   "1.234.567"  -> 1234567  vários pontos: milhar
 *   "R$ 15,50"   -> 15.5     R$, %, espaços são ignorados
 *   "abc", ""    -> null     (normalizeDecimal devolve 0.0 nesses casos)
 *
 * Números que já são int/float (ex.: resultado de um cálculo) passam direto.
 */
class NormalizeDecimal
{
    /**
     * Converter para float. Vazio ou inválido vira 0.0
     * (mesmo comportamento do antigo (float), para não mudar o que já funciona).
     */
    public static function normalizeDecimal(mixed $value): float
    {
        return self::parse($value) ?? 0.0;
    }

    /**
     * Converter para float, devolvendo null quando vazio ou inválido.
     */
    public static function parse(mixed $value): ?float
    {
        if (is_int($value) || is_float($value)) {
            return (float) $value;
        }

        if ($value === null) {
            return null;
        }

        // Manter só dígitos, vírgula, ponto e sinal (remove "R$", "%", espaços...)
        $value = preg_replace('/[^\d,.\-]/', '', (string) $value);

        if ($value === '' || $value === '-') {
            return null;
        }

        $hasComma = str_contains($value, ',');
        $hasDot = str_contains($value, '.');

        if ($hasComma && $hasDot && strrpos($value, '.') > strrpos($value, ',')) {
            // Formato americano colado de outro lugar: 1,234.56
            $value = str_replace(',', '', $value);
        } elseif ($hasComma) {
            // Formato brasileiro: 1.234,56
            if (substr_count($value, ',') > 1) {
                return null;
            }

            $value = str_replace('.', '', $value);   // remove milhar
            $value = str_replace(',', '.', $value);  // vírgula vira ponto decimal
        } elseif (substr_count($value, '.') > 1 || preg_match('/^-?\d{1,3}\.\d{3}$/', $value)) {
            // Só pontos, usados como milhar: 1.234.567 ou 1.500
            $value = str_replace('.', '', $value);
        }

        return is_numeric($value) ? (float) $value : null;
    }

    /**
     * O valor preenchido é um número válido?
     */
    public static function isValid(mixed $value): bool
    {
        return self::parse($value) !== null;
    }

    /**
     * Formatar para exibir dentro de um <input>, no padrão brasileiro.
     *
     * Assim o usuário vê "1,50" (e não "1.50" como vem do banco),
     * e o valor que volta no POST segue o mesmo padrão que ele digita.
     *
     * @param bool $trimZeros true para quantidades: "10,00" vira "10" e "1,50" vira "1,5".
     *                        false para dinheiro: mantém sempre 2 casas.
     */
    public static function toInput(mixed $value, bool $trimZeros = false, int $decimals = 2): string
    {
        $number = self::parse($value);

        if ($number === null) {
            return '';
        }

        $formatted = number_format($number, $decimals, ',', '.');

        if ($trimZeros && str_contains($formatted, ',')) {
            $formatted = rtrim(rtrim($formatted, '0'), ',');
        }

        return $formatted;
    }
}
