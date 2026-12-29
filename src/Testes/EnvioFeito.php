<?php

declare(strict_types=1);

namespace Versa\VersaBot\Testes;

use Illuminate\Http\Client\Request;

final readonly class EnvioFeito
{
    /** @param array<string, string> $variaveis */
    private function __construct(
        public ?int $template,
        public ?int $fluxo,
        public string $chave,
        public string $token,
        public int $canal,
        public string $telefone,
        public array $variaveis,
        public ?string $nome,
        public ?string $referencia,
        public bool $substituirAtiva,
    ) {}

    public static function daRequisicao(Request $requisicao): self
    {
        $corpo = $requisicao->data();

        return new self(
            template: self::templateDe($requisicao),
            fluxo: $corpo['flowId'] ?? null,
            chave: $requisicao->header('Idempotency-Key')[0],
            token: substr($requisicao->header('Authorization')[0], strlen('Bearer ')),
            canal: $corpo['channelId'],
            telefone: $corpo['phone'],
            variaveis: $corpo['variables'] ?? [],
            nome: $corpo['contactName'] ?? null,
            referencia: $corpo['externalRef'] ?? null,
            substituirAtiva: ($corpo['onActiveConversation'] ?? null) === 'replace',
        );
    }

    private static function templateDe(Request $requisicao): ?int
    {
        return preg_match('#/templates/(\d+)/dispatch$#', $requisicao->url(), $achado) === 1 ? (int) $achado[1] : null;
    }
}
