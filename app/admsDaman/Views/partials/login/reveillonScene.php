<?php
/*
 * Cena de Ano Novo da tela de login (só SVG + CSS, sem JavaScript).
 *
 * O ano é desenhado como um traço de projeto (dígitos angulares,
 * no estilo do logo), que se "desenha" e depois acende em luzes.
 * Abaixo, uma linha de cota com "Feliz Ano Novo".
 *
 * O ano vem do PHP: SeasonalTheme::newYear() (em dezembro já é o próximo).
 * Estilos: public/admsDaman/css/login-reveillon.css
 */

$nyYear = (string) \App\admsDaman\Helpers\SeasonalTheme::newYear();

// Dígitos em coordenadas de 0 a 1 (x, y). Cada dígito pode ter mais de um traço.
$nyDigits = [
    '0' => [[[.28, 0], [1, 0], [1, 1], [0, 1], [0, .28], [.28, 0]]],
    '1' => [[[.15, .22], [.6, 0], [.6, 1]]],
    '2' => [[[0, 0], [1, 0], [1, .45], [0, 1], [1, 1]]],
    '3' => [[[0, 0], [1, 0], [.45, .42], [1, .6], [1, 1], [0, 1]]],
    '4' => [[[.75, 1], [.75, 0], [0, .68], [1, .68]]],
    '5' => [[[1, 0], [0, 0], [0, .45], [1, .45], [1, 1], [0, 1]]],
    '6' => [[[1, 0], [0, 0], [0, 1], [1, 1], [1, .5], [0, .5]]],
    '7' => [[[0, 0], [1, 0], [.3, 1]]],
    '8' => [[[0, 0], [1, 0], [1, 1], [0, 1], [0, 0]], [[0, .5], [1, .5]]],
    '9' => [[[1, .5], [0, .5], [0, 0], [1, 0], [1, 1], [0, 1]]],
];

// Medidas no viewBox 1410 x 944
$nyW = 150;
$nyH = 230;
$nyGap = 52;
$nyTop = 190;
$nyCount = strlen($nyYear);
$nyLeft = 705 - ($nyCount * $nyW + ($nyCount - 1) * $nyGap) / 2;
$nyRight = 1410 - $nyLeft;

$nyColors = ['#F3C710', '#FFF1BF', '#FFB648', '#F3C710', '#FFE7A0'];

// Sorteio fixo: a cena é sempre igual (sem "pulos" entre acessos)
mt_srand(2027);
$nyRand = fn (float $min, float $max): float => $min + mt_rand() / mt_getrandmax() * ($max - $min);

$nyStrokes = '';
$nyBulbs = '';
$nyBulbIndex = 0;

foreach (str_split($nyYear) as $i => $char) {

    $x0 = $nyLeft + $i * ($nyW + $nyGap);

    foreach ($nyDigits[$char] ?? [] as $j => $line) {

        $points = array_map(
            fn ($p) => [round($x0 + $p[0] * $nyW, 1), round($nyTop + $p[1] * $nyH, 1)],
            $line
        );

        // Traço técnico que se desenha (atraso por dígito)
        $delay = number_format($i * .35 + $j * .2, 2, '.', '');
        $nyStrokes .= '<polyline pathLength="1" style="animation-delay:' . $delay . 's" points="'
            . implode(' ', array_map(fn ($p) => $p[0] . ',' . $p[1], $points)) . '"/>';

        // Lâmpadas ao longo do traço, acendendo na ordem do desenho
        $walked = 0.0;

        for ($k = 0; $k < count($points) - 1; $k++) {

            [$ax, $ay] = $points[$k];
            [$bx, $by] = $points[$k + 1];

            $length = hypot($bx - $ax, $by - $ay);
            $steps = max(1, (int) round($length / 24));

            for ($s = ($k === 0 ? 0 : 1); $s <= $steps; $s++) {

                $t = $s / $steps;
                $cx = round($ax + ($bx - $ax) * $t, 1);
                $cy = round($ay + ($by - $ay) * $t, 1);

                $on = number_format(1.2 + $i * .35 + ($walked + $length * $t) / 900, 2, '.', '');
                $color = $nyColors[$nyBulbIndex % count($nyColors)];
                $twinkle = number_format(fmod($nyBulbIndex * .17, 3.3), 2, '.', '');

                $nyBulbs .= '<g class="ny-bulb" style="--c:' . $color . ';--on:' . $on . 's;--tw:' . $twinkle . 's">'
                    . '<circle class="glow" cx="' . $cx . '" cy="' . $cy . '" r="11"/>'
                    . '<circle class="core" cx="' . $cx . '" cy="' . $cy . '" r="3.6"/></g>';

                $nyBulbIndex++;
            }

            $walked += $length;
        }
    }
}

// Linha de cota abaixo do ano
$nyDimY = $nyTop + $nyH + 62;

// Fogos de traço fino (poucos, lentos, só dourado)
$nyBursts = [
    ['x' => 215, 'y' => 100, 'r' => 62, 'delay' => 0.6, 'desktop' => false],
    ['x' => 1195, 'y' => 105, 'r' => 72, 'delay' => 2.4, 'desktop' => false],
    ['x' => 1170, 'y' => 650, 'r' => 58, 'delay' => 4.1, 'desktop' => true],
    ['x' => 245, 'y' => 640, 'r' => 54, 'delay' => 3.2, 'desktop' => true],
];

$nyFireworks = '';

foreach ($nyBursts as $b) {

    $rays = '';

    for ($r = 0; $r < 18; $r++) {

        $angle = deg2rad($r * 20 + $nyRand(-4, 4));
        $len = $b['r'] * $nyRand(.75, 1.05);

        $x2 = round($b['x'] + cos($angle) * $len, 1);
        $y2 = round($b['y'] + sin($angle) * $len, 1);

        $rays .= '<line pathLength="1" x1="' . $b['x'] . '" y1="' . $b['y'] . '" x2="' . $x2 . '" y2="' . $y2 . '"/>'
            . '<circle cx="' . $x2 . '" cy="' . $y2 . '" r="1.8"/>';
    }

    $nyFireworks .= '<g class="ny-burst' . ($b['desktop'] ? ' desktop-only' : '') . '" style="--delay:' . $b['delay'] . 's;--c:'
        . ($b['delay'] > 3 ? '#FFE7A0' : '#F3C710') . '">' . $rays . '</g>';
}

// Brilhos de quatro pontas
$nySparkles = '';

foreach ([[420, 120, 9], [985, 105, 7], [1260, 300, 8], [140, 330, 7], [640, 760, 6], [1090, 720, 8], [330, 700, 6]] as $n => [$sx, $sy, $ss]) {

    $nySparkles .= '<path class="ny-sparkle" style="animation-delay:' . ($n * .45) . 's" d="M' . $sx . ' ' . ($sy - $ss)
        . ' Q' . $sx . ' ' . $sy . ' ' . ($sx + $ss) . ' ' . $sy . ' Q' . $sx . ' ' . $sy . ' ' . $sx . ' ' . ($sy + $ss)
        . ' Q' . $sx . ' ' . $sy . ' ' . ($sx - $ss) . ' ' . $sy . ' Q' . $sx . ' ' . $sy . ' ' . $sx . ' ' . ($sy - $ss) . 'Z"/>';
}

// Bolhas de champanhe subindo (metade só no desktop)
$nyBubbles = '';

for ($n = 0; $n < 30; $n++) {

    $nyBubbles .= '<circle' . ($n % 2 ? ' class="desktop-only"' : '') . ' cx="' . round($nyRand(80, 1330)) . '" cy="970" r="'
        . number_format($nyRand(1.6, 4.4), 1, '.', '') . '" style="animation-duration:' . number_format($nyRand(11, 19), 1, '.', '')
        . 's;animation-delay:-' . number_format($nyRand(0, 19), 1, '.', '') . 's"/>';
}

// Luzes desfocadas de fundo
$nyBokeh = '';

for ($n = 0; $n < 16; $n++) {

    $nyBokeh .= '<circle cx="' . round($nyRand(60, 1350)) . '" cy="' . round($nyRand(60, 900)) . '" r="' . round($nyRand(12, 42))
        . '" style="opacity:' . number_format($nyRand(.06, .17), 2, '.', '') . '"/>';
}
?>
<svg class="ny-scene" viewBox="0 0 1410 944" preserveAspectRatio="xMidYMid slice" aria-hidden="true">
  <defs>
    <radialGradient id="nyBg" cx="50%" cy="36%" r="70%">
      <stop offset="0" stop-color="#3b321c"/><stop offset=".45" stop-color="#1a1813"/><stop offset="1" stop-color="#0b0b0b"/>
    </radialGradient>
    <pattern id="nyGrid" width="47" height="47" patternUnits="userSpaceOnUse">
      <path d="M47 0H0V47" fill="none" stroke="#F3C710" stroke-width="1"/>
    </pattern>
    <filter id="nySoft" x="-1" y="-1" width="3" height="3"><feGaussianBlur stdDeviation="9"/></filter>
    <filter id="nyBlur" x="-1" y="-1" width="3" height="3"><feGaussianBlur stdDeviation="4"/></filter>
  </defs>

  <rect width="1410" height="944" fill="url(#nyBg)"/>
  <rect class="ny-grid" width="1410" height="944" fill="url(#nyGrid)"/>

  <g class="ny-bokeh" filter="url(#nySoft)"><?= $nyBokeh; ?></g>
  <g class="ny-fireworks"><?= $nyFireworks; ?></g>
  <g class="ny-sparkles"><?= $nySparkles; ?></g>
  <g class="ny-bubbles"><?= $nyBubbles; ?></g>

  <g class="ny-strokes"><?= $nyStrokes; ?></g>
  <g class="ny-bulbs"><?= $nyBulbs; ?></g>

  <g class="ny-dimension">
    <line x1="<?= $nyLeft; ?>" y1="<?= $nyDimY; ?>" x2="<?= 705 - 150; ?>" y2="<?= $nyDimY; ?>"/>
    <line x1="<?= 705 + 150; ?>" y1="<?= $nyDimY; ?>" x2="<?= $nyRight; ?>" y2="<?= $nyDimY; ?>"/>
    <line x1="<?= $nyLeft; ?>" y1="<?= $nyDimY - 14; ?>" x2="<?= $nyLeft; ?>" y2="<?= $nyDimY + 14; ?>"/>
    <line x1="<?= $nyRight; ?>" y1="<?= $nyDimY - 14; ?>" x2="<?= $nyRight; ?>" y2="<?= $nyDimY + 14; ?>"/>
    <line x1="<?= $nyLeft - 7; ?>" y1="<?= $nyDimY + 7; ?>" x2="<?= $nyLeft + 7; ?>" y2="<?= $nyDimY - 7; ?>"/>
    <line x1="<?= $nyRight - 7; ?>" y1="<?= $nyDimY + 7; ?>" x2="<?= $nyRight + 7; ?>" y2="<?= $nyDimY - 7; ?>"/>
    <text x="705" y="<?= $nyDimY + 7; ?>" text-anchor="middle">FELIZ ANO NOVO</text>
  </g>

  <image class="ny-logo" href="<?= $_ENV['URL_ADM']; ?>public/admsDaman/image/login/logo-daman.png"
         x="<?= 705 - 724 * .62 / 2; ?>" y="<?= $nyDimY + 78; ?>" width="<?= 724 * .62; ?>" height="<?= 198 * .62; ?>"/>
</svg>
