<?php

declare(strict_types=1);

namespace Versa\VersaBot\Excecoes;

final class RequisicaoRecusada extends VersaBotException
{
    public static function semToken(): self
    {
        return new self('Informe o token do Versa Bot em VERSABOT_TOKEN ou com VersaBot::comToken().');
    }

    public function tokenInvalido(): bool
    {
        return $this->status === 401;
    }

    public function jaEnviado(): bool
    {
        return $this->codigo === 'duplicate_external_ref';
    }

    public function contatoEmConversa(): bool
    {
        return $this->codigo === 'active_conversation';
    }

    public function contatoNaoRecebe(): bool
    {
        return in_array($this->codigo, ['contact_opted_out', 'contact_unanswered_limit'], true);
    }

    /** @return list<string> */
    public function variaveisFaltando(): array
    {
        return self::nomesDe($this->detalhes['missing'] ?? []);
    }

    /** @return list<string> */
    public function variaveisSobrando(): array
    {
        return self::nomesDe($this->detalhes['unknown'] ?? []);
    }

    /** @return list<string> */
    public function variaveisInvalidas(): array
    {
        return self::nomesDe($this->detalhes['invalid'] ?? []);
    }

    /** @return list<string> */
    private static function nomesDe(mixed $itens): array
    {
        $nomes = array_map(
            static fn (mixed $item): mixed => is_array($item) ? ($item['name'] ?? null) : $item,
            is_array($itens) ? $itens : [],
        );

        return array_values(array_filter($nomes, is_string(...)));
    }
}
