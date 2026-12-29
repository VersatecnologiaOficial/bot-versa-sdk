<?php

declare(strict_types=1);

namespace Versa\VersaBot\Dados;

final readonly class Fluxo
{
    public function __construct(
        public int $id,
        public string $nome,
        public int $versaoPublicada,
    ) {}

    /** @param array<string, mixed> $dados */
    public static function deArray(array $dados): self
    {
        return new self(
            id: $dados['id'],
            nome: $dados['name'],
            versaoPublicada: $dados['publishedVersionNumber'],
        );
    }
}
