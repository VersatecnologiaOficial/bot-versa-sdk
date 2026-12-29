<?php

declare(strict_types=1);

namespace Versa\VersaBot\Tests;

use Illuminate\Support\Facades\Http;
use Versa\VersaBot\Facades\VersaBot;

final class VerificarTest extends CasoDeTeste
{
    public function test_confere_o_servidor_o_token_e_lista_os_templates(): void
    {
        VersaBot::fake()->aoConsultar('templates', ['items' => [[
            'id' => 4, 'name' => 'lembrete', 'language' => 'pt_BR', 'category' => 'UTILITY', 'body' => 'Dia {{agendamento.data}}',
        ]]]);

        $this->artisan('versabot:verificar', ['--canal' => '1'])
            ->expectsOutputToContain('Token aceito')
            ->expectsTable(['Id', 'Template', 'Variáveis'], [[4, 'lembrete', 'agendamento.data']])
            ->assertSuccessful();
    }

    public function test_avisa_que_o_token_foi_recusado(): void
    {
        Http::fake([
            '*/health' => Http::response(['status' => 'ok']),
            '*' => Http::response(['code' => 'unauthorized', 'detail' => 'Sessão inválida ou expirada.'], 401),
        ]);

        $this->artisan('versabot:verificar')->expectsOutputToContain('Token do Versa Bot inválido')->assertFailed();
    }

    public function test_sem_token_confere_so_o_servidor(): void
    {
        config(['versabot.token' => '']);
        Http::fake(['*/health' => Http::response(['status' => 'ok'])]);

        $this->artisan('versabot:verificar')->expectsOutputToContain('VERSABOT_TOKEN está vazio')->assertSuccessful();
        Http::assertSentCount(1);
    }

    public function test_explica_endereco_faltando_e_canal_invalido(): void
    {
        VersaBot::fake();
        $this->artisan('versabot:verificar', ['--canal' => 'abc'])->expectsOutputToContain('--canal=1')->assertFailed();

        $this->app->forgetInstance(\Versa\VersaBot\VersaBot::class);
        config(['versabot.url' => '']);
        $this->artisan('versabot:verificar')->expectsOutputToContain('VERSABOT_URL')->assertFailed();
    }
}
