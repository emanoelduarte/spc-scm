<?php

declare(strict_types=1);

namespace App\admsDaman\Helpers;

use DateTimeImmutable;

/**
 * Tema sazonal da tela de login.
 *
 * Decide no servidor (pela data) qual cena a tela de login
 * mostra. Sem JavaScript, sem botão: no período liga sozinho,
 * fora dele some sozinho.
 *
 *   01/12 a 30/12  -> 'natal'
 *   31/12 a 06/01  -> 'reveillon'
 *
 * Controle opcional pelo .env:
 *   LOGIN_SEASONAL_THEME=auto       (padrão) liga pela data
 *   LOGIN_SEASONAL_THEME=off        nunca mostra
 *   LOGIN_SEASONAL_THEME=natal      força o Natal (para testar)
 *   LOGIN_SEASONAL_THEME=reveillon  força o Ano Novo (para testar)
 */
class SeasonalTheme
{
    /**
     * Períodos no formato mês-dia (MM-DD).
     * O Ano Novo atravessa a virada: de 31/12 até 06/01 (Dia de Reis).
     */
    private const CHRISTMAS_START = '12-01';
    private const CHRISTMAS_END = '12-30';
    private const NEW_YEAR_START = '12-31';
    private const NEW_YEAR_END = '01-06';

    public const THEMES = ['natal', 'reveillon'];

    /**
     * Tema ativo agora: 'natal', 'reveillon' ou null.
     */
    public static function current(?DateTimeImmutable $now = null): ?string
    {
        $mode = strtolower(trim((string) ($_ENV['LOGIN_SEASONAL_THEME'] ?? 'auto')));

        if ($mode === 'off') {
            return null;
        }

        if (in_array($mode, self::THEMES, true)) {
            return $mode;
        }

        $today = ($now ?? new DateTimeImmutable())->format('m-d');

        if ($today >= self::CHRISTMAS_START && $today <= self::CHRISTMAS_END) {
            return 'natal';
        }

        // Período que cruza o ano: vale se for depois do início OU antes do fim
        if ($today >= self::NEW_YEAR_START || $today <= self::NEW_YEAR_END) {
            return 'reveillon';
        }

        return null;
    }

    /**
     * Ano que está chegando: em dezembro já é o próximo.
     */
    public static function newYear(?DateTimeImmutable $now = null): int
    {
        $now ??= new DateTimeImmutable();

        $year = (int) $now->format('Y');

        return $now->format('m') === '12' ? $year + 1 : $year;
    }

    /**
     * Texto pequeno acima do título do login.
     */
    public static function eyebrow(string $default): string
    {
        return match (self::current()) {
            'natal' => 'Boas festas',
            'reveillon' => 'Feliz ' . self::newYear(),
            default => $default,
        };
    }
}
