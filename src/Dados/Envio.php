<?php

declare(strict_types=1);

namespace Versa\VersaBot\Dados;

final readonly class Envio
{
    public function __construct(
        public int $id,
        public string $status,
        public ?string $referencia,
        public ?int $contato,
    ) {}

    /** @param array<string, mixed> $dados */
    public static function deTemplate(array $dados): self
    {
        return self::com($dados['messageId'], $dados);
    }

    /** @param array<string, mixed> $dados */
    public static function deConversa(array $dados): self
    {
        return self::com($dados['conversationId'], $dados);
    }

    /** @param array<string, mixed> $dados */
    private static function com(int $id, array $dados): self
    {
        return new self($id, $dados['status'], $dados['externalRef'] ?? null, $dados['contactId'] ?? null);
    }
}
