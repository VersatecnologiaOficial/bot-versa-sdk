<?php

declare(strict_types=1);

namespace Versa\VersaBot\Dados;

use Carbon\CarbonImmutable;

final readonly class Conversa
{
    public function __construct(
        public int $id,
        public string $status,
        public ?string $referencia,
        public ?int $contato,
        public string $nome,
        public ?int $fluxo,
        public int $respostas,
        public bool $temFalha,
        public CarbonImmutable $iniciadaEm,
        public ?CarbonImmutable $encerradaEm,
        public array $variaveis,
        public array $escolhas,
    ) {}

    /** @param array<string, mixed> $dados */
    public static function deArray(array $dados): self
    {
        return new self(
            id: $dados['id'],
            status: $dados['status'],
            referencia: $dados['externalRef'] ?? null,
            contato: $dados['contact']['id'] ?? null,
            nome: $dados['contact']['name'] ?? '',
            fluxo: $dados['flow']['id'] ?? null,
            respostas: $dados['replyCount'] ?? 0,
            temFalha: $dados['hasFailedMessage'] ?? false,
            iniciadaEm: CarbonImmutable::parse($dados['startedAt']),
            encerradaEm: isset($dados['finishedAt']) ? CarbonImmutable::parse($dados['finishedAt']) : null,
            variaveis: array_column($dados['variables'] ?? [], 'value', 'name'),
            escolhas: array_column($dados['answers'] ?? [], 'portId', 'nodeId'),
        );
    }
}
