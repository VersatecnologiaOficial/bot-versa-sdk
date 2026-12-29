<?php

declare(strict_types=1);

namespace Versa\VersaBot\Dados;

final readonly class VariavelDoFluxo
{
    public function __construct(
        public string $nome,
        public bool $obrigatoria,
        public string $campo,
    ) {}

    /** @param array<string, mixed> $dados */
    public static function deArray(array $dados): self
    {
        return new self(
            nome: $dados['name'],
            obrigatoria: $dados['required'],
            campo: $dados['field'] ?? 'variables',
        );
    }

    public function vaiNoNomeDoContato(): bool
    {
        return $this->campo === 'contactName';
    }
}
