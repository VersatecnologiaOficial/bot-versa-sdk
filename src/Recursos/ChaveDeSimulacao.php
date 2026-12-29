<?php

declare(strict_types=1);

namespace Versa\VersaBot\Recursos;

use Illuminate\Support\Str;

final class ChaveDeSimulacao
{
    public static function nova(): string
    {
        return 'simulacao-'.Str::uuid()->toString();
    }
}
