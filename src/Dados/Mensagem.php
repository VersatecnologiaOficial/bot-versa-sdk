<?php

declare(strict_types=1);

namespace Versa\VersaBot\Dados;

use Carbon\CarbonImmutable;

final readonly class Mensagem
{
    public function __construct(
        public int $id,
        public bool $doContato,
        public string $tipo,
        public ?string $texto,
        public string $status,
        public ?string $erro,
        public CarbonImmutable $criadaEm,
    ) {}

    /** @param array<string, mixed> $dados */
    public static function deArray(array $dados): self
    {
        return new self(
            id: $dados['id'],
            doContato: $dados['direction'] === 'IN',
            tipo: $dados['content']['kind'],
            texto: $dados['content']['body'] ?? $dados['content']['text'] ?? $dados['content']['caption'] ?? null,
            status: $dados['status'],
            erro: $dados['lastError'] ?? null,
            criadaEm: CarbonImmutable::parse($dados['createdAt']),
        );
    }
}
