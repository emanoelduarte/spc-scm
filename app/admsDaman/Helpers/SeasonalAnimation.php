<?php

declare(strict_types=1);

namespace App\admsDaman\Helpers;

use App\admsDaman\Models\Repository\SeasonalAnimationViewsRepository;

/**
 * Animações sazonais dentro do sistema (área logada).
 *
 * O período vem do SeasonalTheme (mesmo do gorro na navbar e do
 * tema do login). Este helper só decide QUAL animação o usuário vê
 * neste carregamento de página.
 *
 * Regras, por usuário e por dia, configuradas em EVENTS:
 *   - main:      1 exibição, sorteada entre as opções (no Natal:
 *                'sparkles' = "Feliz Natal!" com faíscas, OU
 *                'gift' = presente com "Feliz Natal, equipe!").
 *   - secondary: 1 exibição, pelo menos gap_hours depois da main
 *                (no Natal: 'snow', neve de 10 segundos).
 *   - confetti_on_approval: confete na página seguinte à
 *                aprovação de uma compra. Sem limite.
 *
 * Para outra comemoração, basta acrescentar o evento em EVENTS
 * (a chave é o valor de SeasonalTheme::current()) e, se for uma
 * animação nova, desenhá-la em public/admsDaman/js/seasonal-animations.js.
 *
 * Controle opcional pelo .env:
 *   SEASONAL_ANIMATIONS=auto      (padrão) segue as regras acima
 *   SEASONAL_ANIMATIONS=off       desliga todas
 *   SEASONAL_ANIMATIONS=sparkles  força uma animação em TODA página,
 *                                 sem gravar no banco (para testar).
 *                                 Vale também gift, snow e confetti.
 */
class SeasonalAnimation
{
    private const EVENTS = [
        'natal' => [
            'main' => ['sparkles', 'gift'],
            'secondary' => ['snow'],
            'gap_hours' => 4,
            'confetti_on_approval' => true,
        ],
        // 'reveillon' => [
        //     'main' => ['fireworks'],
        //     'secondary' => [],
        //     'gap_hours' => 4,
        //     'confetti_on_approval' => true,
        // ],
    ];

    public const ANIMATIONS = ['sparkles', 'gift', 'snow', 'confetti'];

    private const CONFETTI_FLAG = 'seasonal_confetti';

    /**
     * Animações para tocar neste carregamento de página.
     *
     * Grava a exibição no banco: chamar só na renderização
     * da página inteira (layout main.php), nunca em AJAX.
     *
     * @return string[]
     */
    public static function forCurrentPage(): array
    {
        $event = SeasonalTheme::current();

        if ($event === null || !isset(self::EVENTS[$event]) || empty($_SESSION['user_id'])) {
            return [];
        }

        $mode = strtolower(trim((string) ($_ENV['SEASONAL_ANIMATIONS'] ?? 'auto')));

        if ($mode === 'off') {
            return [];
        }

        if (in_array($mode, self::ANIMATIONS, true)) {
            return [$mode];
        }

        // Página logo após aprovar uma compra: só o confete, sem gastar as vagas do dia
        if (!empty($_SESSION[self::CONFETTI_FLAG])) {
            unset($_SESSION[self::CONFETTI_FLAG]);

            return ['confetti'];
        }

        $config = self::EVENTS[$event];
        $userId = (int) $_SESSION['user_id'];
        $repository = new SeasonalAnimationViewsRepository();

        if (!empty($config['main'])) {
            $main = self::pick($config['main']);

            if ($repository->claimMainSlot($userId, $event, $main)) {
                return [$main];
            }
        }

        if (!empty($config['secondary'])) {
            $secondary = self::pick($config['secondary']);

            if ($repository->claimSecondarySlot($userId, $event, $secondary, (int) $config['gap_hours'])) {
                return [$secondary];
            }
        }

        return [];
    }

    /**
     * Marcar que a próxima página deve soltar confete.
     * Chamar depois de uma aprovação bem-sucedida, antes do redirect.
     */
    public static function celebrateApproval(): void
    {
        $event = SeasonalTheme::current();

        if ($event !== null && !empty(self::EVENTS[$event]['confetti_on_approval'])) {
            $_SESSION[self::CONFETTI_FLAG] = true;
        }
    }

    /**
     * As animações que escrevem texto usam a fonte cursiva.
     *
     * @param string[] $animations
     */
    public static function needsScriptFont(array $animations): bool
    {
        return array_intersect($animations, ['sparkles', 'gift']) !== [];
    }

    /**
     * @param string[] $options
     */
    private static function pick(array $options): string
    {
        return $options[random_int(0, count($options) - 1)];
    }
}
