<?php

namespace App\admsDaman\Controllers\pdfs;

use App\admsDaman\Helpers\GenerateLog;
use App\admsDaman\Helpers\GeneratePdfHelper;
use App\admsDaman\Controllers\Services\PurchaseOrderSignatureService;
use App\admsDaman\Models\Repository\GeneratePdfPurchasingRepository;

class GeneratePdfPurchasing
{
    /** 
     * Este método é responsável por gerar um PDF com os detalhes de uma compra específica. Ele utiliza a biblioteca Dompdf para criar o documento PDF, formatar o conteúdo e enviar o arquivo para download. O método recupera os dados da compra, formata as informações e as organiza em um layout legível antes de gerar o PDF.
    
     * @return void
     **/
    public function index(string|int $id): void
    {
        // Acessa o IF se o id for valor do tipo inteiro
        if (!(int) $id) {
            // Chamar o método para salvar o log
            GenerateLog::generateLog("error", "Compra não encontrada", ['id' => (int) $id]);

            // Criar a mensagem de erro
            $_SESSION['error'] = "Compra não encontrada!";

            // Redirecionar o usuário para a página listar
            header("Location: {$_ENV['URL_ADM']}list-purchasings");

            return;
        }

        // Instanciar o Repository para recuperar os registros do banco de dados
        $viewPurchasing = new GeneratePdfPurchasingRepository();
        $purchasing = $viewPurchasing->getPurchasing((int) $id);

        // Verificar se encontrou o registro no banco de dados
        if (!$purchasing) {
            // Chamar o método para salvar o log
            GenerateLog::generateLog("error", "Compra não encontrada", ['id' => (int) $id]);

            // Criar a mensagem de erro
            $_SESSION['error'] = "Compra não encontrada!";

            // Redirecionar o usuário para a página listar
            header("Location: {$_ENV['URL_ADM']}list-purchasings");

            return;
        }

        $this->generatePdf($purchasing, $purchasing['items']);
    }


    private function generatePdf($data, $items): bool
    {
        // Monta o nome do arquivo aqui
        $fileName = 'ORDEM_DE_COMPRA-' . $data['id'] . '-OS' . $data['project_id'] . '-' . date('d-m-Y');

        // Compra cancelada (status 2): "CANCELADA" repetido nas duas bordas compridas da folha
        $isCanceled = (int) ($data['purchasing_status_id'] ?? 0) === 2;

        /*
         * OC assinada digitalmente: entregar SEMPRE o arquivo assinado guardado
         * (documento assinado não pode ser regerado: qualquer mudança invalida a assinatura).
         * Se a OC foi cancelada, o assinado continua arquivado e aqui sai uma cópia de
         * consulta, sem assinatura, com a marca "CANCELADA".
         */
        $signature = (new PurchaseOrderSignatureService())->getSignature((int) $data['id']);

        if ($signature && !$isCanceled) {

            $absolutePath = PurchaseOrderSignatureService::absolutePath($signature['file_path']);

            if (is_file($absolutePath) && hash_file('sha256', $absolutePath) === $signature['file_hash']) {
                GeneratePdfHelper::streamFile($absolutePath, $fileName . '-ASSINADA');
                return true;
            }

            // Arquivo sumiu ou foi alterado: não entregar como se fosse o assinado
            GenerateLog::generateLog("error", "PDF assinado da compra ausente ou alterado", [
                'purchasing_id' => (int) $data['id'],
                'file' => $signature['file_path'],
            ]);
        }

        // Sem arquivo assinado: PDF como antes (linhas para assinatura à mão)
        $html_data = self::renderHtml($data, $items);

        if ($isCanceled) {
            $fileName .= '-CANCELADA';
        }

        $generatePdf = new GeneratePdfHelper();
        $generatePdf->generatePdfHelper($html_data, $fileName, $isCanceled ? 'CANCELADA' : null);

        return true;
    }

    /**
     * HTML da OC (modelo Views/pdfs/viewpdf.php).
     *
     * @param array|null $signatureStamp Dados do selo de assinatura digital; null = linhas
     *                                   para assinatura à mão (como era antes)
     */
    public static function renderHtml(array $data, array $items, ?array $signatureStamp = null): string
    {
        $dataPdf = $data;
        $itemsPdf = $items;

        ob_start();
        require __DIR__ . '/../../Views/pdfs/viewpdf.php';

        return (string) ob_get_clean();
    }
}
