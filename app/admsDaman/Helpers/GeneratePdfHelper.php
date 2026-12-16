<?php

namespace App\admsDaman\Helpers;

// reference the Dompdf namespace
use Dompdf\Dompdf;

/**
 * Classe genérica para gerar PDF
 */
class GeneratePdfHelper
{
    /** @var array|string|null $dados Recebe os dados que devem ser incluidos no PDF */
    private string|null $data = null;

    /**
     * Método recebe o conteúdo para o PDF
     * @param string|null $data Dados a serem incluídos no PDF
     * @return void
     */
    /**
     * @param string|null $edgeText Texto repetido nas duas bordas compridas de
     *                              todas as páginas (ex.: 'CANCELADA'). null = sem marca.
     */
    public function generatePdfHelper(string|null $data, string $fileName = 'ordem-de-compra', ?string $edgeText = null): void
    {
        $dompdf = $this->renderDompdf((string) $data, $edgeText);

        // Gerar Pdf com o nome do arquivo
        $dompdf->stream($fileName . '.pdf', [
            'Attachment' => false // false = abre no navegador | true = força download
        ]);
    }

    /**
     * Gerar o PDF e devolver o CONTEÚDO (bytes), sem enviar ao navegador.
     * Usado para assinar digitalmente e guardar o arquivo.
     */
    public function renderToString(string $html, ?string $edgeText = null): string
    {
        return $this->renderDompdf($html, $edgeText)->output();
    }

    /**
     * Enviar ao navegador um PDF já pronto (ex.: o arquivo assinado guardado).
     */
    public static function streamFile(string $absolutePath, string $fileName): void
    {
        header('Content-Type: application/pdf');
        header('Content-Disposition: inline; filename="' . str_replace('"', '', $fileName) . '.pdf"');
        header('Content-Length: ' . filesize($absolutePath));
        header('Cache-Control: private, no-store');
        header('X-Content-Type-Options: nosniff');

        readfile($absolutePath);
    }

    private function renderDompdf(string $html, ?string $edgeText): Dompdf
    {
        $dompdf = new Dompdf();
        $dompdf->loadHtml($html);
        $dompdf->setPaper('A4', 'portrait');
        $dompdf->render();

        if ($edgeText !== null && $edgeText !== '') {
            $this->addEdgeText($dompdf, $edgeText);
        }

        return $dompdf;
    }

    /**
     * Escrever um texto repetido, na vertical, nas margens esquerda e direita
     * de todas as páginas (as bordas do lado maior da folha em retrato).
     *
     * Usa o page_text() do próprio Dompdf: o texto é desenhado por cima do
     * documento já pronto, em posição fixa, igual em todas as páginas, sem
     * depender do HTML/CSS do modelo.
     *
     * Posição: cada cópia é colocada longe das pontas da folha e no meio da
     * margem, para ficar dentro dela qualquer que seja o sentido da rotação.
     */
    private function addEdgeText(Dompdf $dompdf, string $text): void
    {
        $canvas = $dompdf->getCanvas();
        $fontMetrics = $dompdf->getFontMetrics();

        $font = $fontMetrics->getFont('DejaVu Sans', 'bold');
        $size = 11;
        $color = [0.80, 0.10, 0.10];
        $charSpace = 2.0;

        $pageWidth = $canvas->get_width();
        $pageHeight = $canvas->get_height();

        // Largura da palavra (com o espaçamento entre letras) e distância entre cópias
        $textWidth = $fontMetrics->getTextWidth($text, $font, $size, 0.0, $charSpace);
        $gap = 28;
        $step = $textWidth + $gap;

        // Faixa de cada lado: ~6 mm da borda (dentro da margem de ~1 cm do modelo)
        $sideOffset = 17;

        // Cópias distribuídas ao longo da altura, longe das pontas
        $start = 30 + $textWidth;
        $end = $pageHeight - 30 - $textWidth;

        for ($y = $start; $y <= $end; $y += $step) {

            // Esquerda: lida de baixo para cima
            $canvas->page_text($sideOffset, $y, $text, $font, $size, $color, 0.0, $charSpace, -90);

            // Direita: lida de cima para baixo
            $canvas->page_text($pageWidth - $sideOffset, $y - $textWidth, $text, $font, $size, $color, 0.0, $charSpace, 90);
        }
    }
}
