<?php

declare(strict_types=1);

namespace Versa\VersaBot\Tests;

use Illuminate\Support\Facades\Http;
use Versa\VersaBot\Facades\VersaBot;

final class EnviosTest extends CasoDeTeste
{
    public function test_dispara_template_com_chave_e_token(): void
    {
        Http::fake(['*' => Http::response(['messageId' => 311, 'externalRef' => 'c-1', 'status' => 'QUEUED', 'contactId' => 52], 201)]);

        $envio = VersaBot::templates()->disparar(
            4,
            chave: 'consulta-8842',
            canal: 1,
            telefone: '5533999999999',
            variaveis: ['agendamento.data' => '20/07', 'agendamento.id' => 889],
            nome: 'Maria',
            referencia: 'c-1',
        );

        $requisicao = $this->ultimaRequisicao();
        self::assertSame('POST', $requisicao->method());
        self::assertSame(self::URL.'/templates/4/dispatch', $requisicao->url());
        self::assertTrue($requisicao->hasHeader('Idempotency-Key', 'consulta-8842'));
        self::assertTrue($requisicao->hasHeader('Authorization', 'Bearer token-padrao'));
        self::assertSame([
            'channelId' => 1,
            'phone' => '5533999999999',
            'contactName' => 'Maria',
            'externalRef' => 'c-1',
            'variables' => ['agendamento.data' => '20/07', 'agendamento.id' => '889'],
        ], $requisicao->data());
        self::assertSame([311, 'QUEUED', 'c-1', 52], [$envio->id, $envio->status, $envio->referencia, $envio->contato]);
    }

    public function test_simulacao_pede_dry_run_e_nao_usa_chave_do_envio(): void
    {
        Http::fake(['*' => Http::response(['valid' => true, 'wouldSend' => [
            'template' => 'lembrete', 'language' => 'pt_BR', 'parameters' => ['Maria'], 'body' => 'Olá, Maria!',
        ]])]);

        $simulacao = VersaBot::templates()->simular(4, canal: 1, telefone: '5533999999999', nome: 'Maria');

        self::assertSame('Olá, Maria!', $simulacao->texto);
        self::assertTrue($this->ultimaRequisicao()->data()['dryRun']);
        self::assertStringStartsWith('simulacao-', $this->ultimaRequisicao()->header('Idempotency-Key')[0]);
    }

    public function test_inicia_conversa_sem_atropelar_a_ativa_por_padrao(): void
    {
        Http::fake(['*' => Http::response(['conversationId' => 9, 'externalRef' => null, 'status' => 'QUEUED', 'contactId' => 1], 201)]);

        $envio = VersaBot::conversas()->iniciar(12, chave: 'k', canal: 3, telefone: '5511987654321');

        self::assertSame(9, $envio->id);
        self::assertSame(
            ['flowId' => 12, 'channelId' => 3, 'phone' => '5511987654321', 'onActiveConversation' => 'reject'],
            $this->ultimaRequisicao()->data(),
        );

        VersaBot::conversas()->iniciar(12, chave: 'k2', canal: 3, telefone: '5511987654321', substituirAtiva: true);
        self::assertSame('replace', $this->ultimaRequisicao()->data()['onActiveConversation']);
    }

    public function test_cada_municipio_usa_o_proprio_token(): void
    {
        Http::fake(['*' => Http::response(['items' => []])]);

        $municipioA = VersaBot::comToken('token-a');
        $municipioB = VersaBot::comToken('token-b');
        $municipioA->templates()->listar(canal: 1);
        self::assertTrue($this->ultimaRequisicao()->hasHeader('Authorization', 'Bearer token-a'));
        $municipioB->templates()->listar(canal: 1);
        self::assertTrue($this->ultimaRequisicao()->hasHeader('Authorization', 'Bearer token-b'));
        VersaBot::templates()->listar(canal: 1);
        self::assertTrue($this->ultimaRequisicao()->hasHeader('Authorization', 'Bearer token-padrao'));
    }
}
