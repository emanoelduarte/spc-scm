<?php

declare(strict_types=1);

namespace App\admsDaman\Models\Services;

use App\admsDaman\Helpers\GenerateLog;
use PDO;
use Throwable;

/**
 * ============================================================
 * LIMITE DE TENTATIVAS (login, recuperação de senha, ...)
 * ============================================================
 *
 * Cada AÇÃO tem dois limites numa janela de tempo:
 *
 * - por e-mail/usuário -> protege uma conta específica;
 * - por IP             -> pega quem testa várias contas.
 *
 *   login            5 por e-mail, 20 por IP, em 15 min
 *                    (conta só as tentativas ERRADAS)
 *   forgot_password  3 por e-mail, 10 por IP, em 60 min
 *                    (conta TODO pedido: cada um envia e-mail)
 *
 * A janela é deslizante: o bloqueio termina quando a tentativa
 * mais antiga da janela sai dela. Login certo apaga as falhas
 * daquele usuário.
 *
 * Para limitar outra tela: acrescente a ação em LIMITS e use
 * new LoginThrottleService('nome_da_acao').
 *
 * A mensagem é a mesma exista o usuário ou não, para não
 * revelar quais e-mails estão cadastrados.
 */
class LoginThrottleService extends DbConnection
{
    /**
     * action => [por e-mail, por IP, janela em minutos]
     */
    public const LIMITS = [
        'login' => [5, 20, 15],
        'forgot_password' => [3, 10, 60],
        // Senha pedida para aprovar e assinar a OC (por usuário, por IP, janela)
        'sign_purchasing' => [5, 20, 15],
    ];


    private string $action;

    private int $maxPerLogin;

    private int $maxPerIp;

    private int $windowMinutes;


    public function __construct(string $action = 'login')
    {
        if (!isset(self::LIMITS[$action])) {
            throw new \InvalidArgumentException("Ação de limite desconhecida: {$action}");
        }

        $this->action = $action;

        [$this->maxPerLogin, $this->maxPerIp, $this->windowMinutes] = self::LIMITS[$action];
    }


    /**
     * O login está bloqueado agora?
     *
     * @return array{blocked: bool, minutes: int}
     */
    public function check(string $login, string $ip): array
    {
        try {

            $secondsLeft = max(
                $this->secondsUntilUnlock('login', $this->normalize($login), $this->maxPerLogin),
                $this->secondsUntilUnlock('ip_address', $ip, $this->maxPerIp)
            );

        } catch (Throwable $exception) {

            /*
             * Se a tabela não existir (migration não rodada) ou
             * o banco falhar aqui, o login continua funcionando:
             * melhor sem limite do que ninguém conseguir entrar.
             */
            GenerateLog::generateLog('error', 'Falha ao verificar limite de login.', [
                'error' => $exception->getMessage(),
            ]);

            return ['blocked' => false, 'minutes' => 0];
        }

        return [
            'blocked' => $secondsLeft > 0,
            'minutes' => $secondsLeft > 0 ? (int) ceil($secondsLeft / 60) : 0,
        ];
    }


    /**
     * Registrar uma tentativa.
     *
     * login: chamar só quando ERRA (senha errada ou usuário
     * inexistente). forgot_password: chamar em todo pedido.
     */
    public function registerFailure(string $login, string $ip): void
    {
        $this->register($login, $ip);
    }


    public function register(string $login, string $ip): void
    {
        try {

            $connection = $this->getConnection();

            $connection->prepare("
                INSERT INTO adms_daman_login_attempts (action, login, ip_address, attempted_at)
                VALUES (:action, :login, :ip_address, NOW())
            ")->execute([
                ':action' => $this->action,
                ':login' => $this->normalize($login),
                ':ip_address' => $ip,
            ]);

            // Faxina: nada com mais de 1 dia é necessário.
            $connection->exec("
                DELETE FROM adms_daman_login_attempts
                WHERE attempted_at < DATE_SUB(NOW(), INTERVAL 1 DAY)
            ");

        } catch (Throwable $exception) {

            GenerateLog::generateLog('error', 'Falha ao registrar tentativa de login.', [
                'error' => $exception->getMessage(),
            ]);
        }
    }


    /**
     * Login certo: zera as falhas daquele usuário.
     */
    public function clear(string $login): void
    {
        try {

            $this->getConnection()->prepare("
                DELETE FROM adms_daman_login_attempts
                WHERE action = :action
                  AND login = :login
            ")->execute([
                ':action' => $this->action,
                ':login' => $this->normalize($login),
            ]);

        } catch (Throwable) {
            // Não impede o login.
        }
    }


    /**
     * IP de quem está acessando.
     *
     * Usa REMOTE_ADDR de propósito: cabeçalhos como
     * X-Forwarded-For podem ser inventados por quem ataca,
     * o que permitiria driblar o bloqueio por IP.
     */
    public static function clientIp(): string
    {
        return mb_substr((string) ($_SERVER['REMOTE_ADDR'] ?? '0.0.0.0'), 0, 45);
    }


    /**
     * Segundos até liberar, considerando as falhas da janela.
     *
     * Bloqueado quando há $max falhas ou mais na janela. Libera
     * quando a falha que "estoura" o limite sai da janela.
     */
    private function secondsUntilUnlock(string $column, string $value, int $max): int
    {
        if ($value === '') {
            return 0;
        }

        $stmt = $this->getConnection()->prepare("
            SELECT attempted_at
            FROM adms_daman_login_attempts
            WHERE action = :action
              AND {$column} = :value
              AND attempted_at >= DATE_SUB(NOW(), INTERVAL " . $this->windowMinutes . " MINUTE)
            ORDER BY attempted_at DESC
            LIMIT {$max}
        ");

        $stmt->execute([':action' => $this->action, ':value' => $value]);

        $attempts = $stmt->fetchAll(PDO::FETCH_COLUMN);

        if (count($attempts) < $max) {
            return 0;
        }

        /*
         * A mais antiga entre as $max mais recentes: quando ela
         * completar a janela, sobram menos de $max falhas.
         */
        $oldestRelevant = (string) end($attempts);

        $seconds = (int) $this->getConnection()->query(
            "SELECT TIMESTAMPDIFF(SECOND, NOW(), DATE_ADD(" . $this->getConnection()->quote($oldestRelevant)
            . ", INTERVAL " . $this->windowMinutes . " MINUTE))"
        )->fetchColumn();

        return max(0, $seconds);
    }


    private function normalize(string $login): string
    {
        return mb_substr(mb_strtolower(trim($login)), 0, 255);
    }
}
