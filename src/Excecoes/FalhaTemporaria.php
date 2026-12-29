<?php

declare(strict_types=1);

namespace Versa\VersaBot\Excecoes;

use Throwable;

final class FalhaTemporaria extends VersaBotException
{
    public static function semResposta(Throwable $anterior): self
    {
        return new self('Não foi possível falar com o Versa Bot. Tente de novo em instantes.', anterior: $anterior);
    }

    public static function respostaInvalida(int $status): self
    {
        return new self('O Versa Bot devolveu uma resposta que não é JSON. Confira a VERSABOT_URL.', $status);
    }
}
