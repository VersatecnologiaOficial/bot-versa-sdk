<?php

declare(strict_types=1);

namespace Versa\VersaBot\Tests;

use InvalidArgumentException;
use PHPUnit\Framework\Attributes\DataProvider;
use Versa\VersaBot\Configuracao;
use Versa\VersaBot\Excecoes\RequisicaoRecusada;
use Versa\VersaBot\Facades\VersaBot;

final class ConfiguracaoTest extends CasoDeTeste
{
    /** @dataProvider enderecosRuins */
    #[DataProvider('enderecosRuins')]
    public function test_recusa_endereco_ausente_ou_sem_https(string $url): void
    {
        $this->expectException(InvalidArgumentException::class);
        new Configuracao($url);
    }

    /** @return array<string, array{string}> */
    public static function enderecosRuins(): array
    {
        return ['vazio' => [''], 'sem protocolo' => ['bot.teste'], 'http na internet' => ['http://bot.teste/api/v1']];
    }

    public function test_aceita_http_na_maquina_local(): void
    {
        self::assertSame('http://localhost:3001/api/v1', (new Configuracao('http://localhost:3001/api/v1/'))->url);
    }

    public function test_o_token_nao_aparece_ao_inspecionar(): void
    {
        self::assertStringNotContainsString('segredo', print_r(new Configuracao(self::URL, 'segredo'), true));
    }

    public function test_sem_token_avisa_antes_de_chamar_a_api(): void
    {
        config(['versabot.token' => null]);

        $this->expectException(RequisicaoRecusada::class);
        VersaBot::fluxos()->listar();
    }
}
