<?php

declare(strict_types=1);

namespace App\admsDaman\Models\Services;

use RuntimeException;

/**
 * Erro de validação do certificado digital, com mensagem
 * pronta para mostrar ao usuário.
 */
class CertificateException extends RuntimeException
{
}
