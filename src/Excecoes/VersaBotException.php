<?php

declare(strict_types=1);

namespace Versa\VersaBot\Excecoes;

use Illuminate\Http\Client\Response;
use RuntimeException;
use Throwable;

abstract class VersaBotException extends RuntimeException
{
    private const CODIGOS_TEMPORARIOS = ['channel_not_connected', 'idempotency_in_progress', 'outbound_paused'];

    /** @param array<string, mixed> $detalhes */
    final public function __construct(
        string $mensagem,
        public readonly ?int $status = null,
        public readonly ?string $codigo = null,
        public readonly array $detalhes = [],
        public readonly ?int $esperarSegundos = null,
        ?Throwable $anterior = null,
    ) {
        parent::__construct($mensagem, $status ?? 0, $anterior);
    }

    public static function daResposta(Response $resposta): self
    {
        $corpo = $resposta->json();
        $corpo = is_array($corpo) ? $corpo : [];
        $codigo = is_string($corpo['code'] ?? null) ? $corpo['code'] : null;
        $espera = $resposta->header('Retry-After');
        $tipo = self::ehTemporaria($resposta->status(), $codigo) ? FalhaTemporaria::class : RequisicaoRecusada::class;

        return new $tipo(
            mensagem: self::mensagemDe($corpo, $resposta->status()),
            status: $resposta->status(),
            codigo: $codigo,
            detalhes: $corpo,
            esperarSegundos: ctype_digit($espera) ? (int) $espera : null,
        );
    }

    private static function ehTemporaria(int $status, ?string $codigo): bool
    {
        return $status === 429 || $status >= 500 || in_array($codigo, self::CODIGOS_TEMPORARIOS, true);
    }

    /** @param array<string, mixed> $corpo */
    private static function mensagemDe(array $corpo, int $status): string
    {
        if ($status === 401) {
            return 'Token do Versa Bot inválido, expirado ou revogado.';
        }

        $mensagem = $corpo['detail'] ?? $corpo['title'] ?? null;

        return is_string($mensagem) && $mensagem !== '' ? $mensagem : "O Versa Bot respondeu com erro (HTTP {$status}).";
    }
}
