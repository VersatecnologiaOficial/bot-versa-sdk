<?php

declare(strict_types=1);

namespace Versa\VersaBot\Dados;

use Carbon\CarbonImmutable;

final readonly class Disparo
{
    public function __construct(
        public int $id,
        public string $template,
        public string $texto,
        public ?string $telefone,
        public ?string $nome,
        public string $status,
        public ?string $erro,
        public ?string $motivoDoBloqueio,
        public int $respostas,
        public CarbonImmutable $criadoEm,
        public CarbonImmutable $atualizadoEm,
    ) {}

    /** @param array<string, mixed> $dados */
    public static function deArray(array $dados): self
    {
        return new self(
            id: $dados['id'],
            template: $dados['template'],
            texto: $dados['body'],
            telefone: $dados['phone'] ?? $dados['phoneMasked'] ?? null,
            nome: $dados['contactName'] ?? null,
            status: $dados['status'],
            erro: $dados['lastError'] ?? null,
            motivoDoBloqueio: $dados['blockReason'] ?? null,
            respostas: $dados['replyCount'] ?? 0,
            criadoEm: CarbonImmutable::parse($dados['createdAt']),
            atualizadoEm: CarbonImmutable::parse($dados['updatedAt']),
        );
    }
}
