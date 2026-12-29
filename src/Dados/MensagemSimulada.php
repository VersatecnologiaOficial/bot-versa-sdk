<?php

declare(strict_types=1);

namespace Versa\VersaBot\Dados;

final readonly class MensagemSimulada
{
    public function __construct(
        public string $tipo,
        public string $texto,
        public ?string $template,
        public array $opcoes,
    ) {}

    /** @param array<string, mixed> $dados */
    public static function deArray(array $dados): self
    {
        return new self(
            tipo: $dados['type'],
            texto: $dados['body'],
            template: $dados['template'] ?? null,
            opcoes: $dados['options'] ?? [],
        );
    }
}
