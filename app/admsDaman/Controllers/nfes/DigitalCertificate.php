<?php

declare(strict_types=1);

namespace App\admsDaman\Controllers\nfes;

use App\admsDaman\Controllers\Services\PageLayoutService;
use App\admsDaman\Helpers\CSRFHelper;
use App\admsDaman\Helpers\SecretBox;
use App\admsDaman\Models\Services\DigitalCertificateService;
use App\admsDaman\Views\Services\LoadViewService;
use Throwable;

/**
 * ============================================================
 * CERTIFICADO DIGITAL DA EMPRESA
 * ============================================================
 *
 * GET  -> mostra o certificado ativo, vencimento e histórico.
 * POST -> recebe um novo .pfx/.p12 e substitui o ativo.
 *
 * Todo o trabalho com o certificado (conversão do formato
 * antigo, validação, criptografia) fica no
 * DigitalCertificateService. Nada é escrito no .env.
 */
class DigitalCertificate
{
    private const CSRF_FORM = 'form_digital_certificate';

    private array|string|null $data = null;


    public function index(): void
    {
        if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {

            $this->handleUpload();

            return;
        }


        $service = new DigitalCertificateService();

        $active = null;

        $history = [];

        $tableReady = true;

        try {
            $active = $service->getActiveSummary();

            $history = $service->getHistory();

        } catch (Throwable) {
            // Migration ainda não executada.
            $tableReady = false;
        }


        $this->data['certificate'] = $active;

        $this->data['expiry_status'] =
            $active !== null
                ? $service->getExpiryStatus($active)
                : null;

        $this->data['history'] = $history;

        $this->data['table_ready'] = $tableReady;

        $this->data['app_key_ready'] = SecretBox::isConfigured();

        $this->data['legacy_conversion_ready'] = $service->canConvertLegacy();

        $this->data['company_cnpj'] = $service->formatCnpj($service->getCompanyCnpj());

        $this->data['ufs'] = DigitalCertificateService::UFS;

        $this->data['selected_uf'] =
            (string) ($active['uf'] ?? ($_ENV['NFE_UF'] ?? ''));

        $this->data['using_env_fallback'] =
            $active === null && !empty($_ENV['NFE_CERTIFICATE_PATH']);

        $this->data['max_file_kb'] =
            (int) (DigitalCertificateService::MAX_FILE_BYTES / 1024);

        $this->data['format_cnpj'] =
            static fn(string $cnpj): string => $service->formatCnpj($cnpj);


        $pageLayoutService = new PageLayoutService();

        $this->data = array_merge(
            $this->data,
            $pageLayoutService->configurePageElements([
                'title_head' => 'Certificado Digital',
                'menu' => 'digital-certificate',
                'buttonPermissions' => [],
            ])
        );

        (new LoadViewService(
            'admsDaman/Views/nfes/digitalCertificate',
            $this->data
        ))->loadView();
    }


    private function handleUpload(): void
    {
        $form = filter_input_array(INPUT_POST, FILTER_UNSAFE_RAW) ?? [];


        if (
            empty($form['csrf_token'])
            ||
            !CSRFHelper::validateCSRFToken(self::CSRF_FORM, (string) $form['csrf_token'])
        ) {
            $_SESSION['error'] = 'Token de segurança inválido ou expirado. Tente novamente.';

            $this->redirect();
        }


        $userId = (int) ($_SESSION['user_id'] ?? 0);

        if ($userId <= 0) {
            $_SESSION['error'] = 'Usuário não identificado.';

            $this->redirect();
        }


        /*
         * Arquivo.
         */
        $file = $_FILES['certificate_file'] ?? null;

        if (
            !is_array($file)
            ||
            ($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK
            ||
            !is_uploaded_file((string) $file['tmp_name'])
        ) {
            $_SESSION['error'] = $this->uploadErrorMessage((int) ($file['error'] ?? UPLOAD_ERR_NO_FILE));

            $this->redirect();
        }

        $extension = strtolower(pathinfo((string) $file['name'], PATHINFO_EXTENSION));

        if (!in_array($extension, ['pfx', 'p12'], true)) {
            $_SESSION['error'] = 'Envie o arquivo do certificado A1 (.pfx ou .p12).';

            $this->redirect();
        }

        if ((int) $file['size'] > DigitalCertificateService::MAX_FILE_BYTES) {
            $_SESSION['error'] = 'Arquivo grande demais para um certificado A1.';

            $this->redirect();
        }


        /*
         * Senha: sem trim (pode ter espaços de propósito).
         */
        $password = (string) ($form['certificate_password'] ?? '');

        if ($password === '') {
            $_SESSION['error'] = 'Informe a senha do certificado.';

            $this->redirect();
        }


        /*
         * O conteúdo é lido direto do arquivo temporário do PHP,
         * que é apagado automaticamente no fim da requisição.
         * Nada é gravado em pasta do sistema.
         */
        $result = (new DigitalCertificateService())->register(
            (string) file_get_contents((string) $file['tmp_name']),
            $password,
            (string) ($form['uf'] ?? ''),
            $userId
        );

        unset($password, $form);


        $_SESSION[$result['success'] ? 'success' : 'error'] = $result['message'];

        $this->redirect();
    }


    private function uploadErrorMessage(int $error): string
    {
        return match ($error) {
            UPLOAD_ERR_NO_FILE => 'Selecione o arquivo do certificado.',
            UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE => 'Arquivo grande demais.',
            default => 'Falha no envio do arquivo. Tente novamente.',
        };
    }


    private function redirect(): never
    {
        header('Location: ' . $_ENV['URL_ADM'] . 'digital-certificate');

        exit;
    }
}
