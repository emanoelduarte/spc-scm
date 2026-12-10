<?php

declare(strict_types=1);

use Phinx\Migration\AbstractMigration;

final class CreateAdmsDamanSeasonalAnimationViewsTable extends AbstractMigration
{
    /**
     * Registro das animações sazonais já exibidas para cada usuário.
     *
     * - Uma linha por exibição. Serve para qualquer comemoração
     *   (Natal, Réveillon...): o evento fica na coluna "event".
     * - "slot" é a vaga do dia: 'main' (mensagem do dia) ou
     *   'secondary' (efeito extra, ex.: neve).
     * - O índice único (usuário + dia + evento + vaga) garante que
     *   cada vaga só seja ocupada UMA vez por dia, mesmo com duas
     *   abas abertas ao mesmo tempo.
     * - O confete ao aprovar compra não é gravado aqui (não tem limite).
     */
    public function up(): void
    {
        if ($this->hasTable('adms_daman_seasonal_animation_views')) {
            return;
        }

        $this->table('adms_daman_seasonal_animation_views')

            ->addColumn('adms_daman_user_id', 'integer', ['null' => false, 'signed' => false])
            ->addForeignKey('adms_daman_user_id', 'adms_daman_users', 'id', [
                'delete' => 'CASCADE',
                'update' => 'CASCADE',
            ])

            ->addColumn('view_date', 'date')
            ->addColumn('event', 'string', ['limit' => 30, 'comment' => 'Valor de SeasonalTheme::current()'])
            ->addColumn('slot', 'string', ['limit' => 20, 'comment' => 'main ou secondary'])
            ->addColumn('animation', 'string', ['limit' => 30, 'comment' => 'Animação sorteada para a vaga'])
            ->addColumn('shown_at', 'datetime')

            ->addIndex(['adms_daman_user_id', 'view_date', 'event', 'slot'], [
                'unique' => true,
                'name' => 'uq_seasonal_animation_views_user_day_slot',
            ])

            ->create();
    }


    public function down(): void
    {
        if ($this->hasTable('adms_daman_seasonal_animation_views')) {
            $this->table('adms_daman_seasonal_animation_views')->drop()->save();
        }
    }
}
