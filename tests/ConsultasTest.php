<?php

declare(strict_types=1);

namespace Versa\VersaBot\Tests;

use Illuminate\Support\Facades\Http;
use Versa\VersaBot\Facades\VersaBot;

final class ConsultasTest extends CasoDeTeste
{
    public function test_lista_templates_do_canal_com_as_variaveis_do_texto(): void
    {
        Http::fake(['*' => Http::response(['items' => [[
            'id' => 4, 'name' => 'lembrete', 'language' => 'pt_BR', 'category' => 'UTILITY',
            'body' => 'Olá, {{contato.nome}}! Dia {{agendamento.data}}, {{contato.nome}}.', 'buttons' => ['Sim'],
        ]]])]);

        [$template] = VersaBot::templates()->listar(canal: 1, origem: 'MANUAL');

        self::assertSame(self::URL.'/templates?channelId=1&origin=MANUAL', $this->ultimaRequisicao()->url());
        self::assertSame(['contato.nome', 'agendamento.data'], $template->variaveis());
        self::assertSame(['Sim'], $template->botoes);
    }

    public function test_pagina_de_fluxos_pode_ser_percorrida(): void
    {
        Http::fake(['*' => Http::response([
            'items' => [['id' => 12, 'name' => 'Confirmação', 'publishedVersionNumber' => 3]],
            'total' => 21, 'page' => 1, 'pageSize' => 20,
        ])]);

        $pagina = VersaBot::fluxos()->listar(canal: 1);

        self::assertCount(1, $pagina);
        self::assertTrue($pagina->temMais());
        foreach ($pagina as $fluxo) {
            self::assertSame([12, 'Confirmação', 3], [$fluxo->id, $fluxo->nome, $fluxo->versaoPublicada]);
        }
    }

    public function test_filtro_booleano_vai_como_texto(): void
    {
        Http::fake(['*' => Http::response(['items' => [], 'total' => 0, 'page' => 1, 'pageSize' => 20])]);

        VersaBot::disparos()->listar(respondido: false);

        self::assertStringContainsString('responded=false', $this->ultimaRequisicao()->url());
    }
}
