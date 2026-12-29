<?php

declare(strict_types=1);

namespace Versa\VersaBot\Recursos;

use Versa\VersaBot\Dados\Envio;
use Versa\VersaBot\Dados\SimulacaoDeTemplate;
use Versa\VersaBot\Dados\Template;
use Versa\VersaBot\Transporte;

final readonly class Templates
{
    public function __construct(private Transporte $transporte) {}

    /** @return list<Template> */
    public function listar(int $canal, ?string $origem = null, bool $versoesAntigas = false): array
    {
        $resposta = $this->transporte->buscar('templates', [
            'channelId' => $canal,
            'origin' => $origem,
            'includeOlderVersions' => $versoesAntigas ?: null,
        ]);

        return array_map(Template::deArray(...), $resposta['items']);
    }

    public function buscar(int $template, int $canal): Template
    {
        return Template::deArray($this->transporte->buscar("templates/{$template}", ['channelId' => $canal]));
    }

    /** @param  array<string, string|int|float>  $variaveis */
    public function disparar(
        int $template,
        string $chave,
        int $canal,
        string $telefone,
        array $variaveis = [],
        ?string $nome = null,
        ?string $referencia = null,
    ): Envio {
        $corpo = self::corpo($canal, $telefone, $variaveis, $nome, $referencia);

        return Envio::deTemplate($this->transporte->enviar("templates/{$template}/dispatch", $corpo, $chave));
    }

    /** @param  array<string, string|int|float>  $variaveis */
    public function simular(
        int $template,
        int $canal,
        string $telefone,
        array $variaveis = [],
        ?string $nome = null,
    ): SimulacaoDeTemplate {
        $corpo = ['dryRun' => true] + self::corpo($canal, $telefone, $variaveis, $nome, null);

        return SimulacaoDeTemplate::deArray(
            $this->transporte->enviar("templates/{$template}/dispatch", $corpo, ChaveDeSimulacao::nova()),
        );
    }

    /**
     * @param  array<string, string|int|float>  $variaveis
     * @return array<string, mixed>
     */
    private static function corpo(int $canal, string $telefone, array $variaveis, ?string $nome, ?string $referencia): array
    {
        return [
            'channelId' => $canal,
            'phone' => $telefone,
            'contactName' => $nome,
            'externalRef' => $referencia,
            'variables' => array_map(strval(...), $variaveis),
        ];
    }
}
