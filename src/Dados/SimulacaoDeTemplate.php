<?php

declare(strict_types=1);

namespace Versa\VersaBot\Dados;

final readonly class SimulacaoDeTemplate
{
    public function __construct(
        public string $template,
        public string $idioma,
        public string $texto,
        public array $parametros,
    ) {}

    /** @param array<string, mixed> $dados */
    public static function deArray(array $dados): self
    {
        return new self(
            template: $dados['wouldSend']['template'],
            idioma: $dados['wouldSend']['language'],
            texto: $dados['wouldSend']['body'],
            parametros: $dados['wouldSend']['parameters'],
        );
    }
}
