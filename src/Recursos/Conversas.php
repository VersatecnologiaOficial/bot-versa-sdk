<?php

declare(strict_types=1);

namespace Versa\VersaBot\Recursos;

use Versa\VersaBot\Dados\Conversa;
use Versa\VersaBot\Dados\Envio;
use Versa\VersaBot\Dados\Pagina;
use Versa\VersaBot\Dados\SimulacaoDeConversa;
use Versa\VersaBot\Transporte;

final readonly class Conversas
{
    public function __construct(private Transporte $transporte) {}

    /** @param  array<string, string|int|float>  $variaveis */
    public function iniciar(
        int $fluxo,
        string $chave,
        int $canal,
        string $telefone,
        array $variaveis = [],
        ?string $nome = null,
        ?string $referencia = null,
        bool $substituirAtiva = false,
    ): Envio {
        $corpo = self::corpo($fluxo, $canal, $telefone, $variaveis, $nome, $referencia, $substituirAtiva);

        return Envio::deConversa($this->transporte->enviar('conversations', $corpo, $chave));
    }

    /** @param  array<string, string|int|float>  $variaveis */
    public function simular(
        int $fluxo,
        int $canal,
        string $telefone,
        array $variaveis = [],
        ?string $nome = null,
    ): SimulacaoDeConversa {
        $corpo = ['dryRun' => true] + self::corpo($fluxo, $canal, $telefone, $variaveis, $nome, null, false);

        return SimulacaoDeConversa::deArray(
            $this->transporte->enviar('conversations', $corpo, ChaveDeSimulacao::nova()),
        );
    }

    /** @return Pagina<Conversa> */
    public function listar(
        ?string $referencia = null,
        ?string $status = null,
        ?bool $respondida = null,
        int $pagina = 1,
        int $porPagina = 20,
    ): Pagina {
        $resposta = $this->transporte->buscar('conversations', [
            'externalRef' => $referencia,
            'status' => $status,
            'responded' => $respondida,
            'page' => $pagina,
            'pageSize' => $porPagina,
        ]);

        return Pagina::deArray($resposta, Conversa::deArray(...));
    }

    public function buscar(int $conversa): Conversa
    {
        return Conversa::deArray($this->transporte->buscar("conversations/{$conversa}"));
    }

    /**
     * @param  array<string, string|int|float>  $variaveis
     * @return array<string, mixed>
     */
    private static function corpo(
        int $fluxo,
        int $canal,
        string $telefone,
        array $variaveis,
        ?string $nome,
        ?string $referencia,
        bool $substituirAtiva,
    ): array {
        return [
            'flowId' => $fluxo,
            'channelId' => $canal,
            'phone' => $telefone,
            'contactName' => $nome,
            'externalRef' => $referencia,
            'variables' => array_map(strval(...), $variaveis),
            'onActiveConversation' => $substituirAtiva ? 'replace' : 'reject',
        ];
    }
}
