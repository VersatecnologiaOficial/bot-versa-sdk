<?php

declare(strict_types=1);

namespace Versa\VersaBot\Tests;

use PHPUnit\Framework\AssertionFailedError;
use Versa\VersaBot\Excecoes\FalhaTemporaria;
use Versa\VersaBot\Excecoes\RequisicaoRecusada;
use Versa\VersaBot\Facades\VersaBot;
use Versa\VersaBot\Testes\EnvioFeito;
use Versa\VersaBot\VersaBot as Cliente;

final class FalsoTest extends CasoDeTeste
{
    public function test_registra_o_template_disparado_com_o_token_do_municipio(): void
    {
        $bot = VersaBot::fake();

        VersaBot::comToken('token-a')->templates()->disparar(4, chave: 'c1', canal: 1, telefone: '5533999999999', variaveis: ['dia' => 20]);

        $bot->assertTemplateDisparado(4, fn (EnvioFeito $envio): bool => $envio->token === 'token-a' && $envio->variaveis === ['dia' => '20']);
        $this->assertFalha(fn () => $bot->assertTemplateDisparado(5));
        $this->assertFalha(fn () => $bot->assertTemplateDisparado(4, fn (EnvioFeito $envio): bool => $envio->canal === 9));
        $this->assertFalha(fn () => $bot->assertNadaEnviado());
    }

    public function test_vale_para_quem_recebe_o_cliente_por_injecao(): void
    {
        $bot = VersaBot::fake();

        $this->app->make(Cliente::class)->conversas()->iniciar(12, chave: 'c1', canal: 1, telefone: '5533999999999', substituirAtiva: true);

        $bot->assertConversaIniciada(12, fn (EnvioFeito $envio): bool => $envio->substituirAtiva);
    }

    public function test_repetir_a_chave_conta_um_envio_e_devolve_o_mesmo_id(): void
    {
        $bot = VersaBot::fake();
        $disparar = fn (string $chave): int => VersaBot::templates()->disparar(4, chave: $chave, canal: 1, telefone: '5533999999999')->id;

        $this->assertSame([1, 2, 1], [$disparar('a'), $disparar('b'), $disparar('a')]);
        $bot->assertQuantidadeDeEnvios(2);
    }

    public function test_simular_nao_conta_como_envio(): void
    {
        $bot = VersaBot::fake();

        VersaBot::templates()->simular(4, canal: 1, telefone: '5533999999999');
        VersaBot::conversas()->simular(12, canal: 1, telefone: '5533999999999');

        $bot->assertNadaEnviado();
    }

    public function test_simula_recusa_falha_e_volta(): void
    {
        $bot = VersaBot::fake()->recusarEnvios('contact_opted_out', 409);
        $disparar = fn () => VersaBot::templates()->disparar(4, chave: 'a', canal: 1, telefone: '5533999999999');

        try {
            $disparar();
            $this->fail('Deveria recusar.');
        } catch (RequisicaoRecusada $recusa) {
            $this->assertTrue($recusa->contatoNaoRecebe());
            $this->assertFalse($recusa->contatoEmConversa());
        }

        $bot->falharEnvios();
        try {
            $disparar();
            $this->fail('Deveria falhar.');
        } catch (FalhaTemporaria $falha) {
            $this->assertSame(503, $falha->status);
        }

        $bot->assertNadaEnviado();
        $bot->aceitarEnvios();
        $disparar();
        $bot->assertQuantidadeDeEnvios(1);
    }

    public function test_consultas_vazias_por_padrao_e_configuraveis(): void
    {
        $bot = VersaBot::fake();
        $this->assertCount(0, VersaBot::fluxos()->listar());

        $bot->aoConsultar('flows', ['items' => [['id' => 12, 'name' => 'Lembrete', 'publishedVersionNumber' => 3]], 'total' => 1]);
        $this->assertSame('Lembrete', VersaBot::fluxos()->listar(canal: 1)->itens[0]->nome);

        $this->expectException(RequisicaoRecusada::class);
        $this->expectExceptionMessage("aoConsultar('conversations/9'");
        VersaBot::conversas()->buscar(9);
    }

    private function assertFalha(callable $verificacao): void
    {
        try {
            $verificacao();
        } catch (AssertionFailedError) {
            return;
        }
        $this->fail('A verificação deveria ter falhado.');
    }
}
