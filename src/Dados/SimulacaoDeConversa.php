<?php

declare(strict_types=1);

namespace Versa\VersaBot\Dados;

final readonly class SimulacaoDeConversa
{
    /** @param list<MensagemSimulada> $mensagens */
    public function __construct(public array $mensagens) {}

    /** @param array<string, mixed> $dados */
    public static function deArray(array $dados): self
    {
        return new self(array_map(MensagemSimulada::deArray(...), $dados['wouldSend']['messages']));
    }
}
