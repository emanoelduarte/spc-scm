<?php
/*
 * Animações sazonais da área logada (Natal: mensagem do dia,
 * neve e confete ao aprovar compra).
 *
 * Quem decide o que tocar é o PHP (Helpers/SeasonalAnimation.php).
 * Quando não há nada para mostrar, este arquivo não imprime nada:
 * nenhum CSS, JS ou fonte é carregado.
 *
 * Desenho: public/admsDaman/js/seasonal-animations.js
 * Estilos: public/admsDaman/css/seasonal-animations.css
 */

use App\admsDaman\Helpers\SeasonalAnimation;

$seasonalAnimations = SeasonalAnimation::forCurrentPage();

if ($seasonalAnimations === []) {
    return;
}
?>

<?php if (SeasonalAnimation::needsScriptFont($seasonalAnimations)): ?>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Great+Vibes&display=swap">
<?php endif; ?>

<link rel="stylesheet" href="<?= $_ENV['URL_ADM']; ?>public/admsDaman/css/seasonal-animations.css">

<div
    id="seasonalFx"
    class="seasonal-fx"
    aria-hidden="true"
    data-animations="<?= htmlspecialchars(json_encode($seasonalAnimations), ENT_QUOTES, 'UTF-8'); ?>">
    <div class="seasonal-fx__text"></div>
    <canvas class="seasonal-fx__canvas"></canvas>
</div>

<script src="<?= $_ENV['URL_ADM']; ?>public/admsDaman/js/seasonal-animations.js" defer></script>
