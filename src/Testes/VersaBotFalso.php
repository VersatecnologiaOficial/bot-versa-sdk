<?php

declare(strict_types=1);

namespace Versa\VersaBot\Testes;

use Closure;
use GuzzleHttp\Promise\PromiseInterface;
use Illuminate\Http\Client\Factory;
use Illuminate\Http\Client\Request;
use PHPUnit\Framework\Assert;
use Versa\VersaBot\Configuracao;
use Versa\VersaBot\VersaBot;

final class VersaBotFalso
{
    private const URL = 'https://versabot.falso/api/v1';

    private const PAGINA_VAZIA = ['items' => [], 'variables' => [], 'total' => 0, 'page' => 1, 'pageSize' => 20];

    private const LISTAS = ['templates', 'flows', 'conversations', 'template-dispatches'];

    public readonly VersaBot $cliente;

    /** @var array<string, EnvioFeito> */
    private array $envios = [];

    /** @var array<string, array<string, mixed>> */
    private array $consultas = [];

    /** @var array{status: int, corpo: array<string, mixed>}|null */
    private ?array $erroNosEnvios = null;

    public function __construct()
    {
        $http = new Factory;
        $http->fake(fn (Request $requisicao): PromiseInterface => $this->responder($requisicao));
        $this->cliente = new VersaBot($http, new Configuracao(self::URL, 'token-falso', tentativas: 1));
    }

    /** @param array<string, mixed> $corpo */
    public function aoConsultar(string $caminho, array $corpo): self
    {
        $this->consultas[trim($caminho, '/')] = $corpo + self::PAGINA_VAZIA;

        return $this;
    }

    /** @param array<string, mixed> $detalhes */
    public function recusarEnvios(string $codigo, int $status = 422, array $detalhes = []): self
    {
        $this->erroNosEnvios = ['status' => $status, 'corpo' => ['code' => $codigo] + $detalhes];

        return $this;
    }

    public function falharEnvios(): self
    {
        return $this->recusarEnvios('outbound_paused', 503);
    }

    public function aceitarEnvios(): self
    {
        $this->erroNosEnvios = null;

        return $this;
    }

    /** @return list<EnvioFeito> */
    public function envios(): array
    {
        return array_values($this->envios);
    }

    /** @param (Closure(EnvioFeito): bool)|null $condicao */
    public function assertTemplateDisparado(int $template, ?Closure $condicao = null): void
    {
        $this->assertAlgumEnvio(
            static fn (EnvioFeito $envio): bool => $envio->template === $template,
            $condicao,
            "O template {$template} não foi disparado como esperado.",
        );
    }

    /** @param (Closure(EnvioFeito): bool)|null $condicao */
    public function assertConversaIniciada(int $fluxo, ?Closure $condicao = null): void
    {
        $this->assertAlgumEnvio(
            static fn (EnvioFeito $envio): bool => $envio->fluxo === $fluxo,
            $condicao,
            "O fluxo {$fluxo} não foi iniciado como esperado.",
        );
    }

    public function assertQuantidadeDeEnvios(int $quantidade): void
    {
        Assert::assertCount($quantidade, $this->envios, 'Quantidade de envios ao Versa Bot diferente da esperada.');
    }

    public function assertNadaEnviado(): void
    {
        $this->assertQuantidadeDeEnvios(0);
    }

    private function assertAlgumEnvio(Closure $doAlvo, ?Closure $condicao, string $mensagem): void
    {
        $achados = array_filter(
            $this->envios,
            static fn (EnvioFeito $envio): bool => $doAlvo($envio) && ($condicao === null || $condicao($envio)),
        );

        Assert::assertNotEmpty($achados, $mensagem);
    }

    private function responder(Request $requisicao): PromiseInterface
    {
        return $requisicao->method() === 'POST' ? $this->responderEnvio($requisicao) : $this->responderConsulta($requisicao);
    }

    private function responderEnvio(Request $requisicao): PromiseInterface
    {
        if ($this->erroNosEnvios !== null) {
            return Factory::response($this->erroNosEnvios['corpo'], $this->erroNosEnvios['status']);
        }

        if ($requisicao->data()['dryRun'] ?? false) {
            return Factory::response(['wouldSend' => [
                'template' => 'template-falso', 'language' => 'pt_BR', 'body' => '', 'parameters' => [], 'messages' => [],
            ]]);
        }

        $id = $this->registrar(EnvioFeito::daRequisicao($requisicao));

        return Factory::response([
            'messageId' => $id,
            'conversationId' => $id,
            'contactId' => 1,
            'externalRef' => $requisicao->data()['externalRef'] ?? null,
            'status' => 'QUEUED',
        ], 201);
    }

    private function registrar(EnvioFeito $envio): int
    {
        $identidade = "{$envio->token}|{$envio->chave}";
        $this->envios[$identidade] ??= $envio;

        return array_search($identidade, array_keys($this->envios), true) + 1;
    }

    private function responderConsulta(Request $requisicao): PromiseInterface
    {
        $caminho = substr((string) strtok($requisicao->url(), '?'), strlen(self::URL) + 1);

        return match (true) {
            isset($this->consultas[$caminho]) => Factory::response($this->consultas[$caminho]),
            $caminho === 'health' => Factory::response(['status' => 'ok']),
            in_array($caminho, self::LISTAS, true) => Factory::response(self::PAGINA_VAZIA),
            default => Factory::response([
                'code' => 'consulta_sem_resposta_no_teste',
                'detail' => "Defina a resposta com aoConsultar('{$caminho}', [...]).",
            ], 404),
        };
    }
}
