<?php

/**
 * Tela de manutenção (chamada pelo guard.php).
 *
 * Tudo fica dentro deste arquivo (CSS, desenho e logo), sem depender de
 * public/, do Bootstrap ou de fontes externas: durante a atualização esses
 * arquivos podem estar sendo substituídos.
 *
 * Para outro cliente: troque --brand e o texto de $company.
 *
 * @var array{until: ?string, message: ?string} $maintenance
 */

$company = 'SPCSCM';
$esc = static fn (string $text): string => htmlspecialchars($text, ENT_QUOTES, 'UTF-8');

// "Previsão de volta" a partir do horário gravado pelo bin/manutencao.php
$forecast = null;

if (!empty($maintenance['until'])) {
    try {
        $until = new DateTimeImmutable($maintenance['until']);
        $now = new DateTimeImmutable('now', $until->getTimezone());

        if ($until > $now) {
            $day = $until->format('Y-m-d') === $now->format('Y-m-d')
                ? 'hoje'
                : ($until->format('Y-m-d') === $now->modify('+1 day')->format('Y-m-d') ? 'amanhã' : 'em ' . $until->format('d/m'));
            $forecast = "Previsão de volta: <strong>{$day} às {$until->format('H:i')}</strong>";
        } else {
            $forecast = 'Estamos finalizando os últimos ajustes. <strong>Falta pouco!</strong>';
        }
    } catch (Exception) {
        $forecast = null;
    }
}

$message = $maintenance['message'] ?? null;
?>
<!DOCTYPE html>
<html lang="pt-BR">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="robots" content="noindex">
    <!-- Recarrega sozinha a cada minuto: quando a manutenção acabar, a pessoa cai direto no sistema -->
    <meta http-equiv="refresh" content="60">
    <title>Em manutenção · <?= $esc($company) ?></title>

    <style>
        :root {
            --brand: #F3C710;
            --bg: #161616;
            --card: #222222;
            --text: #f1f1f1;
            --muted: #a3a3a3;
            --brick: #C8643B;
            --brick-dark: #A44E2C;
        }

        * { margin: 0; padding: 0; box-sizing: border-box; }

        body {
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 24px;
            background:
                radial-gradient(circle at 50% 0%, rgba(243, 199, 16, .10), transparent 55%),
                repeating-linear-gradient(135deg, transparent 0 22px, rgba(255, 255, 255, .015) 22px 44px),
                var(--bg);
            color: var(--text);
            font-family: system-ui, -apple-system, "Segoe UI", Roboto, Arial, sans-serif;
        }

        .card {
            position: relative;
            width: 100%;
            max-width: 520px;
            padding: 36px 36px 28px;
            border-radius: 18px;
            background: var(--card);
            box-shadow: 0 20px 50px rgba(0, 0, 0, .45);
            text-align: center;
            overflow: hidden;
        }

        /* Faixa zebrada de obra no topo do cartão */
        .card::before {
            content: "";
            position: absolute;
            inset: 0 0 auto 0;
            height: 10px;
            border-radius: 18px 18px 0 0;
            background: repeating-linear-gradient(135deg, var(--brand) 0 16px, #1a1a1a 16px 32px);
            animation: stripes 1.2s linear infinite;
            background-size: 45.25px 10px;
        }

        @keyframes stripes { to { background-position: 45.25px 0; } }

        .mascot { width: 230px; height: auto; margin: 6px auto 4px; display: block; }

        .badge {
            display: inline-block;
            margin-bottom: 12px;
            padding: 4px 12px;
            border-radius: 999px;
            background: rgba(243, 199, 16, .12);
            color: var(--brand);
            font-size: 13px;
            font-weight: 600;
            letter-spacing: .04em;
            text-transform: uppercase;
        }

        h1 { font-size: 26px; margin-bottom: 10px; }

        p { color: var(--muted); font-size: 16px; line-height: 1.6; }

        .note { margin-top: 12px; color: var(--text); }

        .forecast {
            margin: 20px auto 0;
            padding: 12px 16px;
            border-radius: 12px;
            background: #1b1b1b;
            border: 1px dashed rgba(243, 199, 16, .45);
            font-size: 15px;
        }

        .forecast strong { color: var(--brand); }

        .footer {
            margin-top: 22px;
            font-size: 13px;
            color: #7a7a7a;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
        }

        .dot {
            width: 8px; height: 8px; border-radius: 50%;
            background: var(--brand);
            animation: pulse 1.6s ease-in-out infinite;
        }

        @keyframes pulse { 50% { opacity: .25; } }

        /* Animações do mascote */
        .gear { transform-origin: 178px 62px; animation: spin 6s linear infinite; }
        .gear-small { transform-origin: 206px 92px; animation: spin 4s linear infinite reverse; }
        .body { animation: bob 2.4s ease-in-out infinite; }
        .wrench-arm { transform-origin: 156px 140px; animation: work 1.1s ease-in-out infinite; }
        .eyes { transform-origin: 110px 128px; animation: blink 4.5s infinite; }
        .spark { transform-origin: 222px 84px; animation: spark 1.1s ease-out infinite; }

        @keyframes spin { to { transform: rotate(360deg); } }
        @keyframes bob { 50% { transform: translateY(-4px); } }
        @keyframes work { 0%, 100% { transform: rotate(0deg); } 50% { transform: rotate(-12deg); } }
        @keyframes blink { 0%, 92%, 100% { transform: scaleY(1); } 95% { transform: scaleY(.1); } }
        @keyframes spark { 0%, 55% { opacity: 0; transform: scale(.4); } 70% { opacity: 1; transform: scale(1); } 100% { opacity: 0; transform: scale(1.3); } }

        @media (prefers-reduced-motion: reduce) {
            *, *::before { animation: none !important; }
        }

        @media (max-width: 480px) {
            .card { padding: 30px 22px 22px; }
            h1 { font-size: 22px; }
            .mascot { width: 190px; }
        }
    </style>
</head>

<body>
    <main class="card" role="main">

        <!-- Mascote: o Tijolinho trabalhando -->
        <svg class="mascot" viewBox="0 0 240 210" role="img" aria-label="Um tijolinho de capacete apertando parafusos">
            <!-- engrenagens ao fundo -->
            <g class="gear" fill="#3a3a3a">
                <circle cx="178" cy="62" r="22" />
                <g>
                    <rect x="173" y="32" width="10" height="12" rx="2" />
                    <rect x="173" y="80" width="10" height="12" rx="2" />
                    <rect x="148" y="57" width="12" height="10" rx="2" />
                    <rect x="196" y="57" width="12" height="10" rx="2" />
                    <rect x="173" y="32" width="10" height="12" rx="2" transform="rotate(45 178 62)" />
                    <rect x="173" y="80" width="10" height="12" rx="2" transform="rotate(45 178 62)" />
                    <rect x="148" y="57" width="12" height="10" rx="2" transform="rotate(45 178 62)" />
                    <rect x="196" y="57" width="12" height="10" rx="2" transform="rotate(45 178 62)" />
                </g>
                <circle cx="178" cy="62" r="8" fill="#222" />
            </g>
            <g class="gear-small" fill="#4a4a4a">
                <circle cx="206" cy="92" r="11" />
                <rect x="203" y="76" width="6" height="7" rx="1.5" />
                <rect x="203" y="101" width="6" height="7" rx="1.5" />
                <rect x="190" y="89" width="7" height="6" rx="1.5" />
                <rect x="215" y="89" width="7" height="6" rx="1.5" />
                <circle cx="206" cy="92" r="4" fill="#222" />
            </g>

            <!-- chão -->
            <ellipse cx="112" cy="196" rx="78" ry="7" fill="#000" opacity=".35" />

            <!-- cone -->
            <g transform="translate(18 146)">
                <path d="M18 0 L34 46 H2 Z" fill="#F57C1F" />
                <path d="M12 17 H24 L27 26 H9 Z" fill="#fff" />
                <rect x="-4" y="44" width="44" height="6" rx="2" fill="#E0661A" />
            </g>

            <g class="body">
                <!-- pernas -->
                <rect x="88" y="172" width="12" height="20" rx="5" fill="#2f2f2f" />
                <rect x="122" y="172" width="12" height="20" rx="5" fill="#2f2f2f" />
                <rect x="83" y="186" width="20" height="8" rx="4" fill="#1d1d1d" />
                <rect x="119" y="186" width="20" height="8" rx="4" fill="#1d1d1d" />

                <!-- corpo de tijolo -->
                <rect x="66" y="92" width="92" height="84" rx="16" fill="var(--brick)" />
                <g stroke="var(--brick-dark)" stroke-width="3" stroke-linecap="round" opacity=".7">
                    <line x1="70" y1="150" x2="154" y2="150" />
                    <line x1="96" y1="150" x2="96" y2="172" />
                    <line x1="128" y1="150" x2="128" y2="172" />
                </g>

                <!-- rosto -->
                <g class="eyes" fill="#1a1a1a">
                    <ellipse cx="96" cy="126" rx="6" ry="7.5" />
                    <ellipse cx="126" cy="126" rx="6" ry="7.5" />
                    <circle cx="98" cy="123" r="2" fill="#fff" />
                    <circle cx="128" cy="123" r="2" fill="#fff" />
                </g>
                <circle cx="84" cy="138" r="5" fill="#F0907A" opacity=".55" />
                <circle cx="138" cy="138" r="5" fill="#F0907A" opacity=".55" />
                <path d="M102 138 Q111 146 120 138" fill="none" stroke="#1a1a1a" stroke-width="3" stroke-linecap="round" />

                <!-- capacete -->
                <path d="M68 100 Q70 62 111 60 Q152 62 154 100 Z" fill="var(--brand)" />
                <rect x="60" y="96" width="102" height="10" rx="5" fill="#DDB40B" />
                <rect x="106" y="62" width="10" height="36" rx="4" fill="#DDB40B" />

                <!-- braço esquerdo, apoiado -->
                <path d="M68 132 Q52 142 58 160" fill="none" stroke="var(--brick-dark)" stroke-width="9" stroke-linecap="round" />

                <!-- braço direito com a chave inglesa, apertando a engrenagem pequena -->
                <g class="wrench-arm">
                    <path d="M155 140 Q172 140 184 128" fill="none" stroke="var(--brick-dark)" stroke-width="9" stroke-linecap="round" />
                    <g transform="translate(186 126) rotate(40)">
                        <rect x="-3.5" y="-32" width="7" height="34" rx="3" fill="#B8BEC6" />
                        <circle cx="0" cy="-38" r="9" fill="#B8BEC6" />
                        <rect x="-3" y="-50" width="6" height="12" fill="var(--card)" />
                    </g>
                    <circle cx="186" cy="126" r="6" fill="var(--brick-dark)" />
                </g>
            </g>

            <!-- faíscas do trabalho -->
            <g class="spark" fill="var(--brand)">
                <path d="M222 74 l3 7 7 3 -7 3 -3 7 -3 -7 -7 -3 7 -3 z" />
            </g>
        </svg>

        <span class="badge">Em manutenção</span>

        <h1>Estamos melhorando o sistema</h1>

        <p>O Tijolinho está apertando os últimos parafusos. Em breve tudo volta a funcionar normalmente.</p>

        <?php if ($message): ?>
            <p class="note"><?= $esc($message) ?></p>
        <?php endif; ?>

        <?php if ($forecast): ?>
            <div class="forecast"><?= $forecast ?></div>
        <?php endif; ?>

        <div class="footer">
            <span class="dot"></span>
            Esta página recarrega sozinha. Obrigado pela paciência!
        </div>
    </main>
</body>

</html>
