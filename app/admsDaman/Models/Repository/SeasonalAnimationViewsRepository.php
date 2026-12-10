<?php

namespace App\admsDaman\Models\Repository;

use App\admsDaman\Helpers\GenerateLog;
use App\admsDaman\Models\Services\DbConnection;
use PDO;
use Throwable;

/**
 * Vagas de animação sazonal por usuário e por dia.
 *
 * "Ocupar a vaga" é um único INSERT IGNORE: o índice único
 * (usuário + dia + evento + vaga) faz o próprio banco recusar a
 * segunda tentativa. Se rowCount() for 1, esta requisição ganhou
 * a vaga e a animação deve aparecer; se for 0, já foi usada hoje.
 *
 * NOW() e CURDATE() são seguros aqui porque a DbConnection
 * alinha o fuso do MySQL com o APP_TIMEZONE.
 *
 * Qualquer falha retorna false: uma animação nunca pode
 * derrubar a página.
 */
class SeasonalAnimationViewsRepository extends DbConnection
{
    /**
     * Ocupar a vaga principal do dia (mensagem).
     */
    public function claimMainSlot(int $userId, string $event, string $animation): bool
    {
        $sql = "INSERT IGNORE INTO adms_daman_seasonal_animation_views
                    (adms_daman_user_id, view_date, event, slot, animation, shown_at)
                VALUES
                    (:user_id, CURDATE(), :event, 'main', :animation, NOW())";

        try {
            $stmt = $this->getConnection()->prepare($sql);

            $stmt->bindValue(':user_id', $userId, PDO::PARAM_INT);
            $stmt->bindValue(':event', $event);
            $stmt->bindValue(':animation', $animation);

            $stmt->execute();

            return $stmt->rowCount() === 1;
        } catch (Throwable $err) {
            $this->logFailure('main', $err);

            return false;
        }
    }

    /**
     * Ocupar a vaga secundária do dia (ex.: neve).
     *
     * Só insere se a vaga principal de hoje já foi usada
     * há pelo menos $gapHours horas: o SELECT não devolve
     * linha nenhuma antes disso, e aí nada é inserido.
     */
    public function claimSecondarySlot(int $userId, string $event, string $animation, int $gapHours): bool
    {
        $sql = "INSERT IGNORE INTO adms_daman_seasonal_animation_views
                    (adms_daman_user_id, view_date, event, slot, animation, shown_at)
                SELECT :user_id, CURDATE(), :event, 'secondary', :animation, NOW()
                  FROM adms_daman_seasonal_animation_views
                 WHERE adms_daman_user_id = :main_user_id
                   AND view_date = CURDATE()
                   AND event = :main_event
                   AND slot = 'main'
                   AND shown_at <= NOW() - INTERVAL :gap_hours HOUR";

        try {
            $stmt = $this->getConnection()->prepare($sql);

            // Prepared statements nativos não aceitam repetir o mesmo nome
            $stmt->bindValue(':user_id', $userId, PDO::PARAM_INT);
            $stmt->bindValue(':event', $event);
            $stmt->bindValue(':animation', $animation);
            $stmt->bindValue(':main_user_id', $userId, PDO::PARAM_INT);
            $stmt->bindValue(':main_event', $event);
            $stmt->bindValue(':gap_hours', $gapHours, PDO::PARAM_INT);

            $stmt->execute();

            return $stmt->rowCount() === 1;
        } catch (Throwable $err) {
            $this->logFailure('secondary', $err);

            return false;
        }
    }

    private function logFailure(string $slot, Throwable $err): void
    {
        GenerateLog::generateLog(
            "warning",
            "Falha ao registrar animação sazonal.",
            [
                'slot' => $slot,
                'error' => $err->getMessage(),
            ]
        );
    }
}
