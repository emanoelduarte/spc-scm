<?php

declare(strict_types=1);

namespace App\admsDaman\Models\Services;

use App\admsDaman\Helpers\GenerateLog;
use App\admsDaman\Helpers\LegacyPkcs12PasswordException;
use App\admsDaman\Helpers\LegacyPkcs12Reader;
use App\admsDaman\Helpers\SecretBox;
use App\admsDaman\Models\Repository\DigitalCertificatesRepository;
use DateTimeImmutable;
use RuntimeException;
use Throwable;

/**
 * ============================================================
 * CERTIFICADO DIGITAL A1 DA EMPRESA
 * ============================================================
 *
 * Fluxo de cadastro / renovação:
 *
 * 1. Ler o PFX com a senha informada.
 *    - Formato antigo (RC2-40 / 3DES) que o OpenSSL 3 recusa
 *      ("digital envelope routines::unsupported"): lido em PHP
 *      puro (LegacyPkcs12Reader), sem depender do servidor.
 *      Último recurso: `openssl pkcs12 -legacy`, se existir.
 * 2. Validar: chave privada x certificado, validade, CNPJ.
 * 3. Regravar o PFX no formato moderno (AES-256) com uma senha
 *    interna aleatória. A senha original não é guardada.
 * 4. Criptografar com a APP_KEY e gravar como certificado ativo.
 *
 * A comunicação com a SEFAZ (NfeDistributionService) pega o
 * certificado daqui; nada é escrito no .env.
 */
class DigitalCertificateService
{
    /** PFX de e-CNPJ A1 tem poucos KB. */
    public const MAX_FILE_BYTES = 100 * 1024;

    /** A partir de quantos dias antes do vencimento avisar. */
    public const EXPIRY_WARNING_DAYS = 30;

    public const EXPIRY_DANGER_DAYS = 7;

    public const UFS = [
        'AC', 'AL', 'AM', 'AP', 'BA', 'CE', 'DF', 'ES', 'GO',
        'MA', 'MG', 'MS', 'MT', 'PA', 'PB', 'PE', 'PI', 'PR',
        'RJ', 'RN', 'RO', 'RR', 'RS', 'SC', 'SE', 'SP', 'TO',
    ];

    /**
     * OID ICP-Brasil do CNPJ da pessoa jurídica
     * (2.16.76.1.3.3) codificado em DER.
     */
    private const OID_CNPJ_DER = "\x06\x05\x60\x4C\x01\x03\x03";


    private DigitalCertificatesRepository $repository;


    public function __construct()
    {
        $this->repository = new DigitalCertificatesRepository();
    }


    /*
     * =========================================================
     * CADASTRAR / SUBSTITUIR
     * =========================================================
     */

    /**
     * @return array{success: bool, message: string}
     */
    public function register(
        string $pfxContent,
        string $password,
        string $uf,
        int $userId
    ): array {

        if (!SecretBox::isConfigured()) {
            return $this->fail(
                'A chave de criptografia (APP_KEY) não está configurada no servidor. '
                . 'Ela é criada uma única vez na instalação.'
            );
        }

        $uf = strtoupper(trim($uf));

        if (!in_array($uf, self::UFS, true)) {
            return $this->fail('Selecione a UF da empresa.');
        }

        if ($pfxContent === '' || strlen($pfxContent) > self::MAX_FILE_BYTES) {
            return $this->fail('Arquivo inválido. Envie o certificado A1 (.pfx ou .p12).');
        }


        try {

            /*
             * 1. Ler (convertendo se for formato antigo).
             */
            $read = $this->readPfx($pfxContent, $password);


            /*
             * 2. Extrair e validar os dados.
             */
            $info = $this->inspectCertificate($read['cert'], $read['key']);

            $now = new DateTimeImmutable();

            if ($info['valid_to'] <= $now) {
                return $this->fail(
                    'Este certificado venceu em '
                    . $info['valid_to']->format('d/m/Y')
                    . '. Envie o certificado renovado.'
                );
            }

            $active = $this->repository->getActiveSummary();

            if (
                $active !== null
                &&
                hash_equals(
                    (string) $active['fingerprint_sha256'],
                    $info['fingerprint_sha256']
                )
            ) {
                return $this->fail('Este certificado já é o certificado ativo.');
            }

            /*
             * Impede trocar, por engano, pelo certificado de outra
             * empresa: o CNPJ precisa ser o mesmo já configurado.
             */
            $configuredCnpj = $this->getCompanyCnpj();

            if ($configuredCnpj !== '' && $configuredCnpj !== $info['cnpj']) {
                return $this->fail(
                    'Este certificado é do CNPJ ' . $this->formatCnpj($info['cnpj'])
                    . ', mas o sistema está configurado para o CNPJ '
                    . $this->formatCnpj($configuredCnpj) . '.'
                );
            }


            /*
             * 3. Regravar no formato moderno com senha interna.
             */
            $internalPassword = bin2hex(random_bytes(24));

            $normalizedPfx = '';

            $exported = openssl_pkcs12_export(
                $read['cert'],
                $normalizedPfx,
                $read['key'],
                $internalPassword,
                ['extracerts' => $read['extracerts']]
            );

            if (
                !$exported
                ||
                !openssl_pkcs12_read($normalizedPfx, $check, $internalPassword)
            ) {
                throw new RuntimeException(
                    'Falha ao regravar o certificado: ' . $this->opensslErrors()
                );
            }


            /*
             * 4. Criptografar e ativar.
             */
            $this->repository->activateNew(
                [
                    'cnpj' => $info['cnpj'],
                    'holder_name' => $info['holder_name'],
                    'issuer_name' => $info['issuer_name'],
                    'serial_number' => $info['serial_number'],
                    'fingerprint_sha256' => $info['fingerprint_sha256'],
                    'valid_from' => $info['valid_from']->format('Y-m-d H:i:s'),
                    'valid_to' => $info['valid_to']->format('Y-m-d H:i:s'),
                    'uf' => $uf,
                    'pfx_encrypted' => SecretBox::encrypt($normalizedPfx),
                    'password_encrypted' => SecretBox::encrypt($internalPassword),
                    'was_converted' => $read['was_converted'],
                ],
                $userId
            );


            GenerateLog::generateLog(
                'info',
                'Certificado digital cadastrado.',
                [
                    'cnpj' => $info['cnpj'],
                    'valid_to' => $info['valid_to']->format('Y-m-d'),
                    'fingerprint' => $info['fingerprint_sha256'],
                    'was_converted' => $read['was_converted'],
                    'user_id' => $userId,
                ]
            );


            return [
                'success' => true,
                'message' =>
                    'Certificado de ' . $info['holder_name']
                    . ' cadastrado. Válido até '
                    . $info['valid_to']->format('d/m/Y') . '.'
                    . ($read['was_converted']
                        ? ' O arquivo estava no formato antigo e foi convertido automaticamente.'
                        : ''),
            ];

        } catch (CertificateException $exception) {

            // Erro esperado, com mensagem para o usuário.
            return $this->fail($exception->getMessage());

        } catch (Throwable $exception) {

            GenerateLog::generateLog(
                'error',
                'Falha inesperada ao cadastrar certificado digital.',
                ['error' => $exception->getMessage()]
            );

            return $this->fail(
                'Não foi possível cadastrar o certificado. Detalhes no log do sistema.'
            );
        }
    }


    /*
     * =========================================================
     * USO PELA SEFAZ
     * =========================================================
     */

    /**
     * Certificado ativo pronto para o NFePHP.
     *
     * @return array{pfx: string, password: string, cnpj: string, holder_name: string, uf: string}|null
     */
    public function getActiveForSefaz(): ?array
    {
        try {
            $active = $this->repository->getActiveWithSecrets();
        } catch (\PDOException) {
            /*
             * Tabela ainda não migrada: devolve null para a SEFAZ
             * continuar usando o .env antigo.
             *
             * Falha ao DESCRIPTOGRAFAR (abaixo) não entra aqui de
             * propósito: com um certificado cadastrado, voltar
             * calado para o .env esconderia o problema.
             */
            return null;
        }

        if (
            $active === null
            ||
            empty($active['pfx_encrypted'])
            ||
            empty($active['password_encrypted'])
        ) {
            return null;
        }

        return [
            'pfx' => SecretBox::decrypt((string) $active['pfx_encrypted']),
            'password' => SecretBox::decrypt((string) $active['password_encrypted']),
            'cnpj' => (string) $active['cnpj'],
            'holder_name' => (string) $active['holder_name'],
            'uf' => (string) $active['uf'],
        ];
    }


    /**
     * Certificado ativo pronto para ASSINAR documentos (ex.: PDF da OC).
     *
     * Abre o .pfx guardado (mesma leitura usada no cadastro, que aceita o
     * formato antigo) e devolve o certificado e a chave em PEM, só em memória.
     * Quem chama não deve guardar a chave em lugar nenhum.
     *
     * @return array{cert: string, key: string, extracerts: string[], cnpj: string, holder_name: string, valid_to: string}
     *
     * @throws CertificateException sem certificado cadastrado, vencido ou ilegível
     */
    public function getActiveForSigning(): array
    {
        $active = $this->getActiveForSefaz();

        if ($active === null) {
            throw new CertificateException('Nenhum certificado digital cadastrado. Cadastre em NF-e > Certificado digital.');
        }

        $summary = $this->repository->getActiveSummary();

        if ($summary !== null && $this->getExpiryStatus($summary)['level'] === 'expired') {
            throw new CertificateException('O certificado digital da empresa está vencido. Cadastre o novo em NF-e > Certificado digital.');
        }

        $read = $this->readPfx($active['pfx'], $active['password']);

        return [
            'cert' => $read['cert'],
            'key' => $read['key'],
            'extracerts' => $read['extracerts'],
            'cnpj' => $active['cnpj'],
            'holder_name' => $active['holder_name'],
            'valid_to' => (string) ($summary['valid_to'] ?? ''),
        ];
    }


    /**
     * CNPJ da empresa: do certificado ativo; se ainda não há
     * certificado cadastrado pelo sistema, do .env (instalações
     * antigas).
     */
    public function getCompanyCnpj(): string
    {
        try {
            $active = $this->repository->getActiveSummary();
        } catch (Throwable) {
            // Tabela ainda não migrada.
            $active = null;
        }

        if ($active !== null) {
            return (string) $active['cnpj'];
        }

        return preg_replace('/\D/', '', (string) ($_ENV['NFE_CNPJ'] ?? '')) ?? '';
    }


    /*
     * =========================================================
     * TELA / ALERTAS
     * =========================================================
     */

    public function getActiveSummary(): ?array
    {
        return $this->repository->getActiveSummary();
    }


    public function getHistory(): array
    {
        return $this->repository->getHistory();
    }


    /**
     * Situação do vencimento.
     *
     * @return array{level: string, days: int, label: string}
     *         level: ok | warning | danger | expired
     */
    public function getExpiryStatus(array $certificate): array
    {
        $validTo = new DateTimeImmutable((string) $certificate['valid_to']);

        $today = new DateTimeImmutable('today');

        $days = (int) $today->diff($validTo->setTime(0, 0))->format('%r%a');

        if ($validTo <= new DateTimeImmutable()) {
            return ['level' => 'expired', 'days' => $days, 'label' => 'Vencido'];
        }

        if ($days <= self::EXPIRY_DANGER_DAYS) {
            return ['level' => 'danger', 'days' => $days, 'label' => 'Vence em ' . $days . ' dia(s)'];
        }

        if ($days <= self::EXPIRY_WARNING_DAYS) {
            return ['level' => 'warning', 'days' => $days, 'label' => 'Vence em ' . $days . ' dias'];
        }

        return ['level' => 'ok', 'days' => $days, 'label' => 'Válido'];
    }


    /**
     * O programa openssl externo está disponível? Só é usado como
     * último recurso: o formato antigo é lido em PHP puro.
     * (precisa do proc_open e do programa openssl 3.x)
     */
    public function canConvertLegacy(): bool
    {
        return $this->procOpenAvailable() && $this->findOpensslBinary() !== null;
    }


    public function formatCnpj(string $cnpj): string
    {
        $cnpj = preg_replace('/\D/', '', $cnpj) ?? '';

        if (strlen($cnpj) !== 14) {
            return $cnpj;
        }

        return substr($cnpj, 0, 2) . '.' . substr($cnpj, 2, 3) . '.'
            . substr($cnpj, 5, 3) . '/' . substr($cnpj, 8, 4) . '-'
            . substr($cnpj, 12, 2);
    }


    /*
     * =========================================================
     * LEITURA DO PFX
     * =========================================================
     */

    /**
     * @return array{cert: string, key: string, extracerts: string[], was_converted: bool}
     */
    private function readPfx(string $pfxContent, string $password): array
    {
        $this->clearOpensslErrors();

        $certs = [];

        if (openssl_pkcs12_read($pfxContent, $certs, $password)) {
            return [
                'cert' => (string) $certs['cert'],
                'key' => (string) $certs['pkey'],
                'extracerts' => array_values($certs['extracerts'] ?? []),
                'was_converted' => false,
            ];
        }

        $errors = $this->opensslErrors();

        if (stripos($errors, 'mac verify') !== false) {
            throw new CertificateException('Senha do certificado incorreta.');
        }

        /*
         * Formato antigo recusado pelo OpenSSL 3.
         *
         * 1º leitor em PHP puro: funciona em qualquer hospedagem.
         * 2º programa openssl externo, se o 1º não suportar
         *    alguma variante rara do arquivo.
         */
        if (stripos($errors, 'unsupported') !== false) {

            try {

                $legacy = LegacyPkcs12Reader::read($pfxContent, $password);

                return $legacy + ['was_converted' => true];

            } catch (LegacyPkcs12PasswordException) {

                throw new CertificateException('Senha do certificado incorreta.');

            } catch (Throwable $exception) {

                if ($this->canConvertLegacy()) {
                    return $this->convertLegacyPfx($pfxContent, $password);
                }

                GenerateLog::generateLog(
                    'error',
                    'Certificado no formato antigo não pôde ser lido.',
                    ['error' => $exception->getMessage()]
                );

                throw new CertificateException(
                    'Não foi possível ler este certificado no formato antigo. '
                    . 'Confira a senha. Se estiver correta, peça à certificadora o arquivo em formato atual.'
                );
            }
        }

        throw new CertificateException(
            'Não foi possível ler o arquivo. Confirme se é um certificado A1 (.pfx/.p12) e se a senha está correta.'
        );
    }


    /**
     * Converter PFX antigo com `openssl pkcs12 -legacy`.
     *
     * Segurança:
     * - Comando em array: não passa por shell (sem injeção).
     * - O PFX entra pelo stdin e o resultado sai pelo stdout:
     *   nenhum arquivo temporário com a chave em disco.
     * - A senha vai por variável de ambiente do processo filho,
     *   não pela linha de comando (que outros usuários do
     *   servidor poderiam ver no `ps`).
     */
    private function convertLegacyPfx(string $pfxContent, string $password): array
    {
        $binary = $this->findOpensslBinary();

        if (!$this->procOpenAvailable() || $binary === null) {
            throw new CertificateException(
                'Este certificado está num formato antigo que o servidor não lê diretamente, '
                . 'e a conversão automática não está disponível nesta hospedagem. '
                . 'Peça à certificadora o arquivo em formato atual ou converta-o uma vez num computador com OpenSSL 3.'
            );
        }

        $process = proc_open(
            [$binary, 'pkcs12', '-legacy', '-nodes', '-passin', 'env:SPCSCM_PFX_PASSWORD'],
            [
                0 => ['pipe', 'r'],
                1 => ['pipe', 'w'],
                2 => ['pipe', 'w'],
            ],
            $pipes,
            null,
            [
                'SPCSCM_PFX_PASSWORD' => $password,
                'PATH' => (string) (getenv('PATH') ?: '/usr/local/bin:/usr/bin:/bin'),
            ]
        );

        if (!is_resource($process)) {
            throw new CertificateException('Não foi possível iniciar a conversão do certificado.');
        }

        fwrite($pipes[0], $pfxContent);
        fclose($pipes[0]);

        $pem = (string) stream_get_contents($pipes[1]);
        fclose($pipes[1]);

        $stderr = (string) stream_get_contents($pipes[2]);
        fclose($pipes[2]);

        $exitCode = proc_close($process);

        if ($exitCode !== 0) {

            if (stripos($stderr, 'mac verify') !== false || stripos($stderr, 'invalid password') !== false) {
                throw new CertificateException('Senha do certificado incorreta.');
            }

            GenerateLog::generateLog(
                'error',
                'Falha ao converter certificado no formato antigo.',
                ['exit_code' => $exitCode, 'stderr' => mb_substr($stderr, 0, 500)]
            );

            throw new CertificateException(
                'Não foi possível converter o certificado no formato antigo. Detalhes no log do sistema.'
            );
        }

        /*
         * Separar chave e certificados do PEM.
         */
        preg_match(
            '/-----BEGIN (?:RSA |EC )?PRIVATE KEY-----.+?-----END (?:RSA |EC )?PRIVATE KEY-----/s',
            $pem,
            $keyMatch
        );

        preg_match_all(
            '/-----BEGIN CERTIFICATE-----.+?-----END CERTIFICATE-----/s',
            $pem,
            $certMatches
        );

        $key = $keyMatch[0] ?? '';

        $allCerts = $certMatches[0] ?? [];

        if ($key === '' || empty($allCerts)) {
            throw new CertificateException('O arquivo convertido não contém chave e certificado.');
        }

        /*
         * O certificado da empresa é o que casa com a chave;
         * os demais são a cadeia da certificadora.
         */
        $leaf = null;

        $chain = [];

        foreach ($allCerts as $certificate) {
            if ($leaf === null && openssl_x509_check_private_key($certificate, $key)) {
                $leaf = $certificate;
            } else {
                $chain[] = $certificate;
            }
        }

        if ($leaf === null) {
            throw new CertificateException('A chave privada não corresponde a nenhum certificado do arquivo.');
        }

        return [
            'cert' => $leaf,
            'key' => $key,
            'extracerts' => $chain,
            'was_converted' => true,
        ];
    }


    /**
     * @return array{cnpj: string, holder_name: string, issuer_name: ?string, serial_number: ?string, fingerprint_sha256: string, valid_from: DateTimeImmutable, valid_to: DateTimeImmutable}
     */
    private function inspectCertificate(string $certPem, string $keyPem): array
    {
        if (!openssl_x509_check_private_key($certPem, $keyPem)) {
            throw new CertificateException('A chave privada não corresponde ao certificado.');
        }

        $parsed = openssl_x509_parse($certPem);

        if ($parsed === false) {
            throw new CertificateException('Não foi possível ler os dados do certificado.');
        }

        $commonName = (string) ($parsed['subject']['CN'] ?? '');

        $cnpj = $this->extractCnpj($certPem, $commonName);

        if ($cnpj === null) {
            throw new CertificateException(
                'Não foi encontrado CNPJ neste certificado. Use um e-CNPJ A1 da empresa (não e-CPF).'
            );
        }

        /*
         * ICP-Brasil: CN = "RAZAO SOCIAL:CNPJ".
         */
        $holderName = trim(explode(':', $commonName)[0]);

        if ($holderName === '') {
            $holderName = (string) ($parsed['subject']['O'] ?? 'Empresa');
        }

        return [
            'cnpj' => $cnpj,
            'holder_name' => mb_substr($holderName, 0, 255),
            'issuer_name' => isset($parsed['issuer']['CN'])
                ? mb_substr((string) $parsed['issuer']['CN'], 0, 255)
                : null,
            'serial_number' => isset($parsed['serialNumberHex'])
                ? (string) $parsed['serialNumberHex']
                : (isset($parsed['serialNumber']) ? (string) $parsed['serialNumber'] : null),
            'fingerprint_sha256' => (string) openssl_x509_fingerprint($certPem, 'sha256'),
            'valid_from' => (new DateTimeImmutable())->setTimestamp((int) $parsed['validFrom_time_t']),
            'valid_to' => (new DateTimeImmutable())->setTimestamp((int) $parsed['validTo_time_t']),
        ];
    }


    /**
     * CNPJ: primeiro pelo OID ICP-Brasil 2.16.76.1.3.3 (campo
     * oficial), depois pelo CN "RAZAO SOCIAL:CNPJ".
     */
    private function extractCnpj(string $certPem, string $commonName): ?string
    {
        $der = base64_decode(
            preg_replace('/-----[^-]+-----|\s+/', '', $certPem) ?? '',
            true
        );

        if ($der !== false) {

            $position = strpos($der, self::OID_CNPJ_DER);

            if (
                $position !== false
                &&
                preg_match(
                    '/\d{14}/',
                    substr($der, $position + strlen(self::OID_CNPJ_DER), 40),
                    $match
                )
                &&
                $this->isValidCnpj($match[0])
            ) {
                return $match[0];
            }
        }

        if (preg_match('/:(\d{14})\s*$/', $commonName, $match) && $this->isValidCnpj($match[1])) {
            return $match[1];
        }

        return null;
    }


    private function isValidCnpj(string $cnpj): bool
    {
        if (!preg_match('/^\d{14}$/', $cnpj) || preg_match('/^(\d)\1{13}$/', $cnpj)) {
            return false;
        }

        foreach ([12, 13] as $length) {

            $weights = $length === 12
                ? [5, 4, 3, 2, 9, 8, 7, 6, 5, 4, 3, 2]
                : [6, 5, 4, 3, 2, 9, 8, 7, 6, 5, 4, 3, 2];

            $sum = 0;

            for ($i = 0; $i < $length; $i++) {
                $sum += (int) $cnpj[$i] * $weights[$i];
            }

            $digit = $sum % 11 < 2 ? 0 : 11 - $sum % 11;

            if ((int) $cnpj[$length] !== $digit) {
                return false;
            }
        }

        return true;
    }


    /*
     * =========================================================
     * AUXILIARES
     * =========================================================
     */

    private function procOpenAvailable(): bool
    {
        if (!function_exists('proc_open')) {
            return false;
        }

        $disabled = array_map('trim', explode(',', (string) ini_get('disable_functions')));

        return !in_array('proc_open', $disabled, true);
    }


    /**
     * Programa openssl: OPENSSL_BIN do .env (opcional) ou
     * caminhos comuns.
     */
    private function findOpensslBinary(): ?string
    {
        $candidates = array_filter([
            (string) ($_ENV['OPENSSL_BIN'] ?? ''),
            '/usr/bin/openssl',
            '/usr/local/bin/openssl',
            '/opt/homebrew/bin/openssl',
            'C:\\Program Files\\Git\\usr\\bin\\openssl.exe',
            'C:\\Program Files\\OpenSSL-Win64\\bin\\openssl.exe',
        ]);

        foreach ($candidates as $candidate) {
            if (@is_file($candidate) && @is_executable($candidate)) {
                return $candidate;
            }
        }

        return null;
    }


    private function opensslErrors(): string
    {
        $errors = [];

        while (($error = openssl_error_string()) !== false) {
            $errors[] = $error;
        }

        return implode(' | ', $errors);
    }


    private function clearOpensslErrors(): void
    {
        while (openssl_error_string() !== false) {
        }
    }


    private function fail(string $message): array
    {
        return ['success' => false, 'message' => $message];
    }
}

