<?php

declare(strict_types=1);

namespace App\admsDaman\Helpers;

use RuntimeException;

/**
 * ============================================================
 * CRIPTOGRAFIA DE SEGREDOS GUARDADOS NO BANCO
 * ============================================================
 *
 * AES-256-GCM com a chave APP_KEY do .env.
 *
 * Por que assim:
 * - Um backup ou vazamento do banco sozinho não expõe o
 *   certificado: sem a APP_KEY (que fica só no servidor), o
 *   conteúdo é ilegível.
 * - GCM também detecta adulteração: um valor alterado no banco
 *   falha ao abrir em vez de virar lixo silencioso.
 *
 * A APP_KEY é criada UMA vez na instalação e nunca muda:
 *
 *   php -r "echo 'base64:' . base64_encode(random_bytes(32)), PHP_EOL;"
 *
 * Trocar ou perder a APP_KEY torna ilegíveis os certificados
 * guardados (basta enviar o certificado de novo).
 */
class SecretBox
{
    private const CIPHER = 'aes-256-gcm';

    private const IV_LENGTH = 12;

    private const TAG_LENGTH = 16;

    private const VERSION = 'v1';


    /**
     * A APP_KEY está configurada corretamente?
     */
    public static function isConfigured(): bool
    {
        try {
            self::key();

            return true;
        } catch (RuntimeException) {
            return false;
        }
    }


    public static function encrypt(string $plaintext): string
    {
        $iv = random_bytes(self::IV_LENGTH);

        $tag = '';

        $ciphertext = openssl_encrypt(
            $plaintext,
            self::CIPHER,
            self::key(),
            OPENSSL_RAW_DATA,
            $iv,
            $tag,
            self::VERSION,
            self::TAG_LENGTH
        );

        if ($ciphertext === false) {
            throw new RuntimeException('Falha ao criptografar o dado.');
        }

        return self::VERSION . ':' . base64_encode($iv . $tag . $ciphertext);
    }


    public static function decrypt(string $payload): string
    {
        [$version, $encoded] = array_pad(explode(':', $payload, 2), 2, '');

        $raw = base64_decode($encoded, true);

        if (
            $version !== self::VERSION
            ||
            $raw === false
            ||
            strlen($raw) <= self::IV_LENGTH + self::TAG_LENGTH
        ) {
            throw new RuntimeException('Dado criptografado em formato inválido.');
        }

        $plaintext = openssl_decrypt(
            substr($raw, self::IV_LENGTH + self::TAG_LENGTH),
            self::CIPHER,
            self::key(),
            OPENSSL_RAW_DATA,
            substr($raw, 0, self::IV_LENGTH),
            substr($raw, self::IV_LENGTH, self::TAG_LENGTH),
            self::VERSION
        );

        if ($plaintext === false) {
            throw new RuntimeException(
                'Não foi possível abrir o dado criptografado. '
                . 'A APP_KEY foi alterada ou o dado foi modificado.'
            );
        }

        return $plaintext;
    }


    /**
     * APP_KEY no formato "base64:<32 bytes em base64>".
     */
    private static function key(): string
    {
        $appKey = (string) ($_ENV['APP_KEY'] ?? '');

        if (str_starts_with($appKey, 'base64:')) {
            $appKey = substr($appKey, 7);
        }

        $key = base64_decode($appKey, true);

        if ($key === false || strlen($key) !== 32) {
            throw new RuntimeException(
                'APP_KEY ausente ou inválida no .env. '
                . 'Gere uma com: php -r "echo \'base64:\' . base64_encode(random_bytes(32)), PHP_EOL;"'
            );
        }

        return $key;
    }
}
