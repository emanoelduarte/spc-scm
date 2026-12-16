<?php

/**
 * Ligar e desligar o modo manutenção pelo terminal.
 *
 *   php bin/manutencao.php on                  liga (sem previsão de volta)
 *   php bin/manutencao.php on 15:00            liga com "Previsão de volta: hoje às 15:00"
 *   php bin/manutencao.php on 15:00 "Texto"    idem, com um recado na tela
 *   php bin/manutencao.php off                 desliga
 *   php bin/manutencao.php status              mostra se está ligado
 *
 * Ao ligar, aparece o LINK DE LIBERAÇÃO: abra ele no seu navegador para usar
 * o sistema normalmente enquanto todo mundo vê a tela de manutenção.
 * A chave é nova a cada "on" e só fica guardada como hash (SHA-256).
 */

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

$root = dirname(__DIR__);
$flagFile = $root . '/storage/maintenance.json';

/** Lê só a variável pedida do .env (sem carregar o resto) */
$readEnv = static function (string $key) use ($root): ?string {
    $file = $root . '/.env';

    if (!is_file($file)) {
        return null;
    }

    foreach (file($file, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) as $line) {
        if (preg_match('/^\s*' . preg_quote($key, '/') . '\s*=\s*(.*)$/', $line, $m)) {
            return trim(trim($m[1]), "\"'");
        }
    }

    return null;
};

$timezone = $readEnv('APP_TIMEZONE') ?: 'America/Sao_Paulo';
date_default_timezone_set($timezone);

$action = strtolower($argv[1] ?? 'status');

switch ($action) {

    case 'on':
        $until = null;

        if (!empty($argv[2])) {
            if (!preg_match('/^([01]?\d|2[0-3]):([0-5]\d)$/', $argv[2], $m)) {
                fwrite(STDERR, "Horário inválido: use HH:MM (ex.: 15:00)\n");
                exit(1);
            }

            $dt = (new DateTimeImmutable('now'))->setTime((int) $m[1], (int) $m[2]);

            // Se o horário já passou hoje, entende que é amanhã
            if ($dt <= new DateTimeImmutable('now')) {
                $dt = $dt->modify('+1 day');
            }

            $until = $dt->format(DATE_ATOM);
        }

        $secret = bin2hex(random_bytes(16));

        $config = [
            'started_at' => (new DateTimeImmutable('now'))->format(DATE_ATOM),
            'until' => $until,
            'message' => isset($argv[3]) ? trim($argv[3]) : null,
            'secret_hash' => hash('sha256', $secret),
        ];

        if (!is_dir(dirname($flagFile))) {
            mkdir(dirname($flagFile), 0750, true);
        }

        // Grava num arquivo temporário e renomeia: o site nunca lê um JSON pela metade
        $tmp = $flagFile . '.tmp';
        file_put_contents($tmp, json_encode($config, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
        rename($tmp, $flagFile);

        $url = rtrim((string) ($readEnv('URL_ADM') ?: 'https://SEU-DOMINIO/'), '/') . '/';

        echo "\nManutenção LIGADA.\n";
        echo $until ? "Previsão de volta: " . (new DateTimeImmutable($until))->format('d/m/Y H:i') . "\n" : '';
        echo "\nSeu link de liberação (não compartilhe):\n\n  {$url}?manutencao={$secret}\n\n";
        echo "Abra no seu navegador para usar o sistema normalmente.\n";
        echo "Para desligar: php bin/manutencao.php off\n\n";
        break;

    case 'off':
        if (is_file($flagFile)) {
            unlink($flagFile);
            echo "Manutenção DESLIGADA. O sistema voltou para todos.\n";
        } else {
            echo "A manutenção já estava desligada.\n";
        }
        break;

    case 'status':
        if (!is_file($flagFile)) {
            echo "Manutenção desligada.\n";
            break;
        }

        $config = json_decode((string) file_get_contents($flagFile), true) ?: [];
        echo "Manutenção LIGADA";
        echo !empty($config['started_at']) ? ' desde ' . (new DateTimeImmutable($config['started_at']))->format('d/m/Y H:i') : '';
        echo !empty($config['until']) ? ' · previsão ' . (new DateTimeImmutable($config['until']))->format('d/m/Y H:i') : '';
        echo "\n(O link de liberação só aparece ao ligar. Perdeu? Rode \"on\" de novo para gerar outro.)\n";
        break;

    default:
        fwrite(STDERR, "Uso: php bin/manutencao.php on [HH:MM] [\"recado\"] | off | status\n");
        exit(1);
}
