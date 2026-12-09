<?php

/*
 * Aviso de vencimento do certificado digital, em todas as telas,
 * só para quem tem acesso à página Certificado Digital.
 * Aparece a partir de 30 dias antes do vencimento.
 */

use App\admsDaman\Models\Services\DigitalCertificateService;

if (
    in_array('DigitalCertificate', $this->data['menuPermission'] ?? [], true)
    &&
    ($this->data['menu'] ?? '') !== 'digital-certificate'
) {

    try {

        $certificateService = new DigitalCertificateService();

        $activeCertificate = $certificateService->getActiveSummary();

        $certificateStatus =
            $activeCertificate !== null
                ? $certificateService->getExpiryStatus($activeCertificate)
                : null;

    } catch (Throwable) {
        // Tabela ainda não migrada: não atrapalha o resto do sistema.
        $certificateStatus = null;
    }


    if (
        $certificateStatus !== null
        &&
        in_array($certificateStatus['level'], ['warning', 'danger', 'expired'], true)
    ):
?>

        <div class="container-fluid px-4 pt-3">

            <div class="alert <?= $certificateStatus['level'] === 'warning' ? 'alert-warning' : 'alert-danger'; ?> d-flex align-items-center gap-2 mb-0">

                <i class="fa-solid fa-certificate"></i>

                <div class="flex-grow-1">

                    <?php if ($certificateStatus['level'] === 'expired'): ?>
                        <strong>Certificado digital vencido.</strong>
                        A busca de NF-e na SEFAZ está parada.
                    <?php else: ?>
                        <strong>Certificado digital vence em <?= (int) $certificateStatus['days']; ?> dia(s)</strong>
                        (<?= date('d/m/Y', strtotime($activeCertificate['valid_to'])); ?>).
                    <?php endif; ?>

                </div>

                <a href="<?= $_ENV['URL_ADM']; ?>digital-certificate" class="btn btn-sm <?= $certificateStatus['level'] === 'warning' ? 'btn-warning' : 'btn-danger'; ?> text-nowrap">
                    Enviar certificado novo
                </a>

            </div>

        </div>

<?php
    endif;
}
