<?php

declare(strict_types=1);

namespace Versa\VersaBot\Dados;

final readonly class Template
{
    public function __construct(
        public int $id,
        public string $nome,
        public string $idioma,
        public string $categoria,
        public string $corpo,
        public array $botoes,
    ) {}

    /** @param array<string, mixed> $dados */
    public static function deArray(array $dados): self
    {
        return new self(
            id: $dados['id'],
            nome: $dados['name'],
            idioma: $dados['language'],
            categoria: $dados['category'],
            corpo: $dados['body'],
            botoes: $dados['buttons'] ?? [],
        );
    }

    /** @return list<string> */
    public function variaveis(): array
    {
        preg_match_all('/\{\{\s*([^{}]+?)\s*\}\}/u', $this->corpo, $achadas);

        return array_values(array_unique($achadas[1]));
    }
}
