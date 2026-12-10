<?php
/*
 * Gorro de Papai Noel em cima do logo da navbar (só no Natal).
 *
 * A posição é sorteada no PHP a cada carregamento de página:
 * no símbolo, no "D", nos "A", no meio, no fim, ou pendurado
 * no "N" por um fio. Nunca repete a posição anterior.
 * Com a página parada, ele só balança de leve (CSS).
 *
 * Medidas em px sobre o logo com height="40".
 * Estilos: public/admsDaman/css/seasonal-navbar.css
 */

$hatPositions = [
    'simbolo' => ['x' => 12.8, 'y' => 7.5, 'r' => -10],
    'd' => ['x' => 36.5, 'y' => 7.5, 'r' => -12],
    'a1' => ['x' => 49.8, 'y' => 7.5, 'r' => 0],
    'meio' => ['x' => 68.0, 'y' => 7.5, 'r' => 5],
    'a2' => ['x' => 85.3, 'y' => 7.5, 'r' => -4],
    'fim' => ['x' => 102.6, 'y' => 7.5, 'r' => 14],
    'pendurado' => ['x' => 111.0, 'y' => 7.8, 'r' => 0],
];

// Sorteia uma posição diferente da última mostrada nesta sessão
$hatOptions = array_keys($hatPositions);
$hatLast = $_SESSION['santa_hat_last'] ?? null;

if ($hatLast !== null && count($hatOptions) > 1) {
    $hatOptions = array_values(array_diff($hatOptions, [$hatLast]));
}

$hatKey = $hatOptions[random_int(0, count($hatOptions) - 1)];
$_SESSION['santa_hat_last'] = $hatKey;

$hat = $hatPositions[$hatKey];

// Desenho do gorro (viewBox 0 0 42 34; base no ponto 18.5,32)
$hatShape = '<path d="M5 27 C6 15 13 6 23 5 C29.5 4.4 34.5 7 36.5 12.5 C33 11 30 11.5 28 13.5 C30.3 17.5 31.4 22 32 27 Z" fill="#C8102E"/>'
    . '<path d="M23 5 C29.5 4.4 34.5 7 36.5 12.5 C33 11 30 11.5 28 13.5 C27 10.5 25.5 7.5 23 5Z" fill="#9E0B22"/>'
    . '<path d="M10 25 C11 17 15 10 21 7.5" fill="none" stroke="#E2354F" stroke-width="1.6" stroke-linecap="round" opacity=".7"/>'
    . '<rect x="2.5" y="24" width="32" height="8" rx="4" fill="#F5F1E8"/>'
    . '<circle cx="36.5" cy="13" r="3.8" fill="#F5F1E8"/>';
?>
<span
    class="santa-hat santa-hat--<?= $hatKey; ?>"
    style="--x: <?= $hat['x']; ?>px; --y: <?= $hat['y']; ?>px; --r: <?= $hat['r']; ?>deg;"
    aria-hidden="true">

    <?php if ($hatKey === 'pendurado'): ?>

        <!-- Amarrado no canto do "N": fio + gorro pendurado pelo pompom -->
        <svg class="santa-hat__swing" width="1" height="1" overflow="visible">
            <line x1="0" y1="0" x2="0" y2="6" stroke="#F5F1E8" stroke-width=".9" opacity=".8"/>
            <circle cx="0" cy="0" r="1.1" fill="#F5F1E8"/>
            <g transform="translate(0 7.6) scale(.476) rotate(-45) translate(-36.5 -13)"><?= $hatShape; ?></g>
        </svg>

    <?php else: ?>

        <svg class="santa-hat__body" viewBox="0 0 42 34" width="20" height="16.2"><?= $hatShape; ?></svg>

    <?php endif; ?>

</span>
