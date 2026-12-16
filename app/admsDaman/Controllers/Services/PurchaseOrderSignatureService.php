<?php

namespace App\admsDaman\Controllers\Services;

use App\admsDaman\Controllers\pdfs\GeneratePdfPurchasing;
use App\admsDaman\Helpers\GenerateLog;
use App\admsDaman\Helpers\GeneratePdfHelper;
use App\admsDaman\Models\Repository\GeneratePdfPurchasingRepository;
use App\admsDaman\Models\Repository\PurchasingSignaturesRepository;
use App\admsDaman\Models\Services\CertificateException;
use App\admsDaman\Models\Services\DigitalCertificateService;
use DateTimeImmutable;
use Throwable;

/**
 * Assinatura digital do PDF da OC com o certificado da empresa (e-CNPJ A1),
 * o mesmo cadastrado no módulo de NF-e.
 *
 * Fluxo (chamado na aprovação, depois de confirmada a senha do usuário):
 *   1. gera o PDF da OC (Dompdf), com o selo "Documento assinado digitalmente";
 *   2. importa o PDF e aplica a assinatura (TCPDF + FPDI);
 *   3. guarda o arquivo em storage/ (bloqueado pela URL) e registra no banco,
 *      com o SHA-256 para conferir depois que o arquivo não foi trocado.
 *
 * A chave privada só existe em memória durante a assinatura.
 *
 * Requer (Composer): tecnickcom/tcpdf e setasign/fpdi
 */
class PurchaseOrderSignatureService
{
    /** Pasta dos PDFs assinados, relativa à raiz do sistema */
    public const STORAGE_DIR = 'storage/signed-purchasing-orders';

    /**
     * Raiz do sistema (onde ficam index.php e storage/).
     */
    public static function rootPath(): string
    {
        // .../app/admsDaman/Controllers/Services -> 4 níveis acima
        return dirname(__DIR__, 4);
    }

    public static function absolutePath(string $relativePath): string
    {
        return self::rootPath() . '/' . ltrim($relativePath, '/');
    }

    /**
     * As bibliotecas de assinatura estão instaladas?
     */
    public static function librariesAvailable(): bool
    {
        return class_exists('TCPDF') && class_exists('setasign\Fpdi\Tcpdf\Fpdi');
    }

    /**
     * Está tudo pronto para assinar? (para avisar na tela ANTES de aprovar)
     * Não abre o certificado: só confere bibliotecas, cadastro e validade.
     *
     * @return array{ready: bool, message: ?string, certificate: ?array}
     *   certificate: holder_name, cnpj (formatado), valid_to (d/m/Y)
     */
    public function readiness(): array
    {
        if (!self::librariesAvailable()) {
            return ['ready' => false, 'certificate' => null,
                'message' => 'As bibliotecas de assinatura (TCPDF e FPDI) não estão instaladas no servidor.'];
        }

        try {
            $service = new DigitalCertificateService();
            $summary = $service->getActiveSummary();
        } catch (Throwable) {
            $summary = null;
        }

        if (!$summary) {
            return ['ready' => false, 'certificate' => null,
                'message' => 'Nenhum certificado digital da empresa cadastrado (NF-e > Certificado digital).'];
        }

        $certificate = [
            'holder_name' => (string) $summary['holder_name'],
            'cnpj' => $service->formatCnpj((string) $summary['cnpj']),
            'valid_to' => date('d/m/Y', strtotime((string) $summary['valid_to'])),
        ];

        if ($service->getExpiryStatus($summary)['level'] === 'expired') {
            return ['ready' => false, 'certificate' => $certificate,
                'message' => 'O certificado digital da empresa está vencido.'];
        }

        return ['ready' => true, 'certificate' => $certificate, 'message' => null];
    }

    /**
     * Assinatura registrada de uma compra (ou null).
     */
    public function getSignature(int $purchasingId): ?array
    {
        try {
            return (new PurchasingSignaturesRepository())->findByPurchasingId($purchasingId);
        } catch (\PDOException) {
            // Tabela ainda não migrada: comporta-se como "sem assinatura"
            return null;
        }
    }

    /**
     * Gerar, assinar e guardar o PDF da OC.
     *
     * Nunca lança exceção: a aprovação da compra não pode ficar pela metade
     * por causa da assinatura. Quem chama mostra a mensagem se falhar.
     *
     * @return array{success: bool, message: string}
     */
    public function signAndStore(int $purchasingId, int $userId, string $userName): array
    {
        try {

            if (!self::librariesAvailable()) {
                throw new CertificateException('as bibliotecas de assinatura não estão instaladas no servidor (TCPDF e FPDI).');
            }

            if ($this->getSignature($purchasingId)) {
                return ['success' => true, 'message' => 'A OC já estava assinada.'];
            }

            $purchasing = (new GeneratePdfPurchasingRepository())->getPurchasing($purchasingId);

            if (!$purchasing) {
                throw new CertificateException('compra não encontrada para assinar.');
            }

            $certificateService = new DigitalCertificateService();
            $certificate = $certificateService->getActiveForSigning();

            $signedAt = new DateTimeImmutable();

            // 1. PDF com o selo visível
            $html = GeneratePdfPurchasing::renderHtml($purchasing, $purchasing['items'] ?? [], [
                'holder' => $certificate['holder_name'],
                'cnpj' => $certificateService->formatCnpj($certificate['cnpj']),
                'approved_by' => $userName,
                'signed_at' => $signedAt->format('d/m/Y H:i'),
            ]);

            $pdf = (new GeneratePdfHelper())->renderToString($html);

            // 2. Assinatura
            $signedPdf = $this->signPdf(
                $pdf,
                $certificate,
                "Aprovação da OC {$purchasingId} por {$userName}",
                "Ordem de Compra {$purchasingId}"
            );

            // 3. Guardar fora do alcance da URL
            $relativePath = self::STORAGE_DIR . '/' . $signedAt->format('Y/m')
                . '/OC-' . $purchasingId . '-' . bin2hex(random_bytes(6)) . '.pdf';

            $this->writeFile($relativePath, $signedPdf);

            (new PurchasingSignaturesRepository())->create([
                'purchasing_id' => $purchasingId,
                'file_path' => $relativePath,
                'file_hash' => hash('sha256', $signedPdf),
                'signed_by' => $userId,
                'signed_at' => $signedAt->format('Y-m-d H:i:s'),
                'certificate_cnpj' => $certificate['cnpj'],
                'certificate_holder' => $certificate['holder_name'],
            ]);

            return ['success' => true, 'message' => 'OC assinada digitalmente.'];

        } catch (Throwable $exception) {

            GenerateLog::generateLog("error", "Falha ao assinar o PDF da compra", [
                'purchasing_id' => $purchasingId,
                'error' => $exception->getMessage(),
            ]);

            // Mensagem do certificado é segura para mostrar; erro técnico vai só para o log
            $message = $exception instanceof CertificateException
                ? $exception->getMessage()
                : 'erro técnico ao assinar (detalhes no log do sistema).';

            return ['success' => false, 'message' => $message];
        }
    }

    /**
     * Importar o PDF do Dompdf e aplicar a assinatura digital (PKCS#7 destacada,
     * o formato que o Adobe valida no painel "Assinaturas").
     */
    private function signPdf(string $pdf, array $certificate, string $reason, string $title): string
    {
        $fpdi = new \setasign\Fpdi\Tcpdf\Fpdi('P', 'mm', 'A4', true, 'UTF-8', false);

        $fpdi->setPrintHeader(false);
        $fpdi->setPrintFooter(false);
        $fpdi->SetMargins(0, 0, 0);
        $fpdi->SetAutoPageBreak(false, 0);
        $fpdi->SetCreator('SPCSCM');
        $fpdi->SetAuthor($certificate['holder_name']);
        $fpdi->SetTitle($title);

        // Copiar as páginas exatamente como o Dompdf gerou
        $pageCount = $fpdi->setSourceFile(\setasign\Fpdi\PdfParser\StreamReader::createByString($pdf));

        for ($page = 1; $page <= $pageCount; $page++) {
            $template = $fpdi->importPage($page);
            $size = $fpdi->getTemplateSize($template);

            $fpdi->AddPage($size['orientation'], [$size['width'], $size['height']]);
            $fpdi->useTemplate($template);
        }

        // Cadeia do certificado (autoridades certificadoras): o OpenSSL exige um arquivo
        $chainFile = '';

        if (!empty($certificate['extracerts'])) {
            $chainFile = (string) tempnam(sys_get_temp_dir(), 'oc-chain-');
            file_put_contents($chainFile, implode("\n", $certificate['extracerts']));
        }

        try {
            $fpdi->setSignature(
                $certificate['cert'],
                $certificate['key'],
                '',
                $chainFile,
                2, // permite preencher formulários/assinar depois; impede outras alterações
                [
                    'Name' => $certificate['holder_name'],
                    'Reason' => $reason,
                    'Location' => '',
                    'ContactInfo' => '',
                ]
            );

            return $fpdi->Output('', 'S');

        } finally {
            if ($chainFile !== '' && is_file($chainFile)) {
                @unlink($chainFile);
            }
        }
    }

    /**
     * Gravar o arquivo e garantir que a pasta storage/ está bloqueada pela URL
     * (segunda camada, além do .htaccess da raiz).
     */
    private function writeFile(string $relativePath, string $content): void
    {
        $storageRoot = self::absolutePath('storage');
        $absolutePath = self::absolutePath($relativePath);
        $directory = dirname($absolutePath);

        if (!is_dir($directory) && !mkdir($directory, 0750, true) && !is_dir($directory)) {
            throw new CertificateException('não foi possível criar a pasta dos PDFs assinados (verifique as permissões de storage/).');
        }

        if (!is_file($storageRoot . '/.htaccess')) {
            file_put_contents($storageRoot . '/.htaccess', "Require all denied\n");
        }

        if (file_put_contents($absolutePath, $content, LOCK_EX) === false) {
            throw new CertificateException('não foi possível gravar o PDF assinado (verifique as permissões de storage/).');
        }
    }
}
