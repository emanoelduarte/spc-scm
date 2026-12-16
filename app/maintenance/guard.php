<?php

/**
 * Modo manutenção.
 *
 * Roda na PRIMEIRA linha do index.php, antes do Composer, do .env, da sessão e
 * do banco. Por isso ele continua de pé mesmo se, no meio da atualização, a
 * pasta vendor/ ou algum arquivo do sistema estiver pela metade.
 *
 * Como funciona:
 * - Existe o arquivo storage/maintenance.json  -> manutenção LIGADA.
 *   Não existe                                  -> sistema normal.
 * - Quem acessa vê a tela de manutenção (HTTP 503, que diz aos navegadores e
 *   ao Google que é temporário).
 * - Quem abre o link secreto (?manutencao=CHAVE) recebe um cookie e passa a
 *   usar o sistema normalmente para testar. Cada vez que a manutenção é ligada
 *   nasce uma chave nova, então links antigos não valem mais.
 *
 * Ligar/desligar: php bin/manutencao.php on|off|status (veja docs/MANUTENCAO.md)
 *
 * Este arquivo não usa nenhuma classe do sistema de propósito: só PHP puro.
 */

(static function (): void {

    $flagFile = dirname(__DIR__, 2) . '/storage/maintenance.json';

    if (PHP_SAPI === 'cli' || !is_file($flagFile)) {
        return;
    }

    // Arquivo vazio ou inválido também conta como manutenção ligada (só que sem link de liberação)
    $config = json_decode((string) @file_get_contents($flagFile), true);
    $config = is_array($config) ? $config : [];

    // secret_hash: gravado pelo bin/manutencao.php.
    // secret: alternativa para quem cria o arquivo à mão pelo Gerenciador de Arquivos (sem SSH).
    $secretHash = null;

    if (isset($config['secret_hash']) && is_string($config['secret_hash'])) {
        $secretHash = $config['secret_hash'];
    } elseif (isset($config['secret']) && is_string($config['secret']) && strlen($config['secret']) >= 16) {
        $secretHash = hash('sha256', $config['secret']);
    }

    $cookieName = 'spcscm_manutencao';
    $isHttps = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
        || (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https');

    $matches = static function ($value) use ($secretHash): bool {
        return $secretHash !== null
            && is_string($value)
            && $value !== ''
            && hash_equals($secretHash, hash('sha256', $value));
    };

    // 1) Abriu o link secreto: grava o cookie e recarrega a mesma página SEM a chave na URL
    //    (assim ela não fica no histórico do navegador nem vaza no Referer).
    if (isset($_GET['manutencao']) && $matches($_GET['manutencao'])) {

        setcookie($cookieName, (string) $_GET['manutencao'], [
            'expires' => time() + 12 * 3600,
            'path' => '/',
            'httponly' => true,
            'secure' => $isHttps,
            'samesite' => 'Lax',
        ]);

        $uri = (string) ($_SERVER['REQUEST_URI'] ?? '/');
        $path = (string) strtok($uri, '?');
        parse_str((string) parse_url($uri, PHP_URL_QUERY), $query);
        unset($query['manutencao']);

        header('Cache-Control: no-store');
        header('Location: ' . $path . ($query ? '?' . http_build_query($query) : ''), true, 302);
        exit;
    }

    // 2) Já tem o cookie certo: segue para o sistema normalmente
    if ($matches($_COOKIE[$cookieName] ?? null)) {
        define('SPCSCM_MAINTENANCE_BYPASS', true);
        return;
    }

    // 3) Todo o resto: tela de manutenção
    http_response_code(503);
    header('Retry-After: 900');
    header('Cache-Control: no-store, no-cache, must-revalidate');
    header('X-Robots-Tag: noindex');

    // Requisições feitas por JavaScript (fetch/AJAX) recebem JSON em vez da página inteira
    $accept = (string) ($_SERVER['HTTP_ACCEPT'] ?? '');
    $isAjax = strtolower((string) ($_SERVER['HTTP_X_REQUESTED_WITH'] ?? '')) === 'xmlhttprequest';

    if ($isAjax || (str_contains($accept, 'application/json') && !str_contains($accept, 'text/html'))) {
        header('Content-Type: application/json; charset=UTF-8');
        echo json_encode(['error' => 'Sistema em manutenção. Tente novamente em alguns minutos.']);
        exit;
    }

    header('Content-Type: text/html; charset=UTF-8');

    $maintenance = [
        'until' => isset($config['until']) && is_string($config['until']) ? $config['until'] : null,
        'message' => isset($config['message']) && is_string($config['message']) ? $config['message'] : null,
    ];

    require __DIR__ . '/page.php';
    exit;
})();
