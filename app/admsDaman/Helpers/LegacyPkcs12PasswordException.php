<?php

declare(strict_types=1);

namespace App\admsDaman\Helpers;

use RuntimeException;

/**
 * Senha incorreta ao abrir um PFX no formato antigo
 * (o MAC do arquivo não confere).
 */
class LegacyPkcs12PasswordException extends RuntimeException
{
}
