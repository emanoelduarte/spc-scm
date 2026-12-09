<?php

declare(strict_types=1);

namespace App\admsDaman\Helpers;

/**
 * ============================================================
 * HOST CANÔNICO (com ou sem www) = o do URL_ADM
 * ============================================================
 *
 * O cookie de sessão pertence ao host exato em que foi criado:
 * para o navegador, damanarqeng.com.br e www.damanarqeng.com.br
 * são sites diferentes.
 *
 * Sem esta regra, quem abria o sistema por um host e era
 * redirecionado (login -> dashboard, via URL_ADM) para o outro
 * chegava sem sessão e voltava para o login: era preciso logar
 * duas vezes.
 *
 * Só corrige a diferença de "www." de propósito: comparar
 * qualquer host poderia causar loop de redirecionamento atrás
 * de proxy (onde o host recebido é o interno).
 *
 * Deve rodar ANTES do session_start().
 */
class CanonicalHost
{
    public static function enforce(): void
    {
        $canonicalUrl = (string) ($_ENV['URL_ADM'] ?? '');

        $canonicalHost = strtolower((string) parse_url($canonicalUrl, PHP_URL_HOST));

        $canonicalScheme = strtolower((string) (parse_url($canonicalUrl, PHP_URL_SCHEME) ?: 'https'));

        $canonicalPort = parse_url($canonicalUrl, PHP_URL_PORT);

        $requestHost = strtolower(
            (string) preg_replace('/:\d+$/', '', (string) ($_SERVER['HTTP_HOST'] ?? ''))
        );

        if ($canonicalHost === '' || $requestHost === '' || $requestHost === $canonicalHost) {
            return;
        }

        $isWwwVariant =
            $requestHost === 'www.' . $canonicalHost
            || $canonicalHost === 'www.' . $requestHost;

        if (!$isWwwVariant) {
            return;
        }

        $target =
            $canonicalScheme . '://' . $canonicalHost
            . ($canonicalPort ? ':' . $canonicalPort : '')
            . (string) ($_SERVER['REQUEST_URI'] ?? '/');

        /*
         * 302/307 (temporários): o navegador não guarda o
         * redirecionamento para sempre, caso o URL_ADM mude.
         * 307 mantém o método e os dados de um POST.
         */
        $method = strtoupper((string) ($_SERVER['REQUEST_METHOD'] ?? 'GET'));

        header('Location: ' . $target, true, in_array($method, ['GET', 'HEAD'], true) ? 302 : 307);

        exit;
    }


    /**
     * A requisição atual chegou por HTTPS?
     * (considera proxy que informa X-Forwarded-Proto)
     */
    public static function isHttps(): bool
    {
        if (!empty($_SERVER['HTTPS']) && strtolower((string) $_SERVER['HTTPS']) !== 'off') {
            return true;
        }

        if (strtolower((string) ($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '')) === 'https') {
            return true;
        }

        return (int) ($_SERVER['SERVER_PORT'] ?? 0) === 443;
    }
}
