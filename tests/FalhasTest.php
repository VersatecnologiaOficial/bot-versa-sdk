<?php

declare(strict_types=1);

namespace Versa\VersaBot\Tests;

use GuzzleHttp\Promise\PromiseInterface;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use PHPUnit\Framework\Attributes\DataProvider;
use Versa\VersaBot\Excecoes\FalhaTemporaria;
use Versa\VersaBot\Excecoes\RequisicaoRecusada;
use Versa\VersaBot\Excecoes\VersaBotException;
use Versa\VersaBot\Facades\VersaBot;

final class FalhasTest extends CasoDeTeste
{
    private const ACEITO = ['messageId' => 1, 'externalRef' => null, 'status' => 'QUEUED', 'contactId' => null];

    public function test_repete_a_mesma_chave_quando_o_servidor_oscila(): void
    {
        Http::fake(['*' => Http::sequence()->push('', 502)->push(self::ACEITO, 201)]);

        self::assertSame(1, $this->disparar()->id);

        $chaves = Http::recorded()->map(static fn (array $par): string => $par[0]->header('Idempotency-Key')[0]);
        self::assertSame(['k', 'k'], $chaves->all());
        self::assertEsperas([1]);
    }

    public function test_repete_quando_a_conexao_cai(): void
    {
        $tentativas = 0;
        Http::fake(function () use (&$tentativas): PromiseInterface {
            return ++$tentativas === 1 ? throw new ConnectionException('caiu') : Http::response(self::ACEITO, 201);
        });

        self::assertSame(1, $this->disparar()->id);
        self::assertSame(2, $tentativas);
    }

    public function test_desiste_depois_do_limite_de_tentativas(): void
    {
        Http::fake(['*' => Http::response(['title' => 'Fora do ar'], 503)]);

        $falha = $this->falhaDe(fn () => $this->disparar());

        self::assertInstanceOf(FalhaTemporaria::class, $falha);
        Http::assertSentCount(3);
    }

    public function test_espera_longa_fica_para_a_fila(): void
    {
        Http::fake(['*' => Http::response(['title' => 'Aguarde', 'code' => 'rate_limited'], 429, ['Retry-After' => '40'])]);

        $falha = $this->falhaDe(fn () => $this->disparar());

        self::assertInstanceOf(FalhaTemporaria::class, $falha);
        self::assertSame(40, $falha->esperarSegundos);
        Http::assertSentCount(1);
        self::assertEsperas([]);
    }

    /** @dataProvider respostasDefinitivas */
    #[DataProvider('respostasDefinitivas')]
    public function test_recusa_definitiva_nao_e_repetida(int $status, string $codigo): void
    {
        Http::fake(['*' => Http::response(['title' => 'Recusado', 'code' => $codigo], $status)]);

        $falha = $this->falhaDe(fn () => $this->disparar());

        self::assertInstanceOf(RequisicaoRecusada::class, $falha);
        $mensagem = $status === 401 ? 'Token do Versa Bot inválido, expirado ou revogado.' : 'Recusado';
        self::assertSame([$status, $codigo, $mensagem], [$falha->status, $falha->codigo, $falha->getMessage()]);
        Http::assertSentCount(1);
    }

    /** @return array<string, array{int, string}> */
    public static function respostasDefinitivas(): array
    {
        return [
            'token inválido' => [401, 'invalid_token'],
            'canal não permitido' => [403, 'channel_not_allowed'],
            'contato descadastrado' => [409, 'contact_opted_out'],
            'conversa ativa' => [409, 'active_conversation'],
            'redirecionamento' => [302, 'redirect'],
        ];
    }

    /** @dataProvider situacoesDemoradas */
    #[DataProvider('situacoesDemoradas')]
    public function test_situacao_demorada_vai_direto_para_a_fila(int $status, string $codigo): void
    {
        Http::fake(['*' => Http::response(['title' => 'Agora não', 'code' => $codigo], $status)]);

        self::assertInstanceOf(FalhaTemporaria::class, $this->falhaDe(fn () => $this->disparar()));
        Http::assertSentCount(1);
    }

    /** @return array<string, array{int, string}> */
    public static function situacoesDemoradas(): array
    {
        return ['canal desconectado' => [409, 'channel_not_connected'], 'envio pausado' => [503, 'outbound_paused']];
    }

    public function test_diz_quais_variaveis_estao_erradas(): void
    {
        Http::fake(['*' => Http::response([
            'title' => 'Faltam dados', 'code' => 'missing_variables',
            'missing' => ['agendamento.data'], 'unknown' => ['sobra'], 'invalid' => [['name' => 'cpf', 'reason' => 'x']],
        ], 422)]);

        $falha = $this->falhaDe(fn () => $this->disparar());

        self::assertInstanceOf(RequisicaoRecusada::class, $falha);
        self::assertSame(['agendamento.data'], $falha->variaveisFaltando());
        self::assertSame(['sobra'], $falha->variaveisSobrando());
        self::assertSame(['cpf'], $falha->variaveisInvalidas());
    }

    public function test_referencia_repetida_e_reconhecida_como_ja_enviada(): void
    {
        Http::fake(['*' => Http::response(['title' => 'Já existe', 'code' => 'duplicate_external_ref'], 409)]);

        $falha = $this->falhaDe(fn () => $this->disparar());

        self::assertInstanceOf(RequisicaoRecusada::class, $falha);
        self::assertTrue($falha->jaEnviado());
    }

    public function test_pagina_html_no_lugar_da_api_vira_erro_claro(): void
    {
        Http::fake(['*' => Http::response('<html></html>')]);

        self::assertStringContainsString('VERSABOT_URL', $this->falhaDe(fn () => $this->disparar())->getMessage());
    }

    private function disparar(): \Versa\VersaBot\Dados\Envio
    {
        return VersaBot::templates()->disparar(4, chave: 'k', canal: 1, telefone: '5533999999999');
    }

    private function falhaDe(callable $acao): VersaBotException
    {
        try {
            $acao();
        } catch (VersaBotException $falha) {
            return $falha;
        }
        self::fail('Nenhuma falha foi lançada.');
    }
}
