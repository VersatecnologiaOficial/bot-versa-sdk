<?php

declare(strict_types=1);

namespace Versa\VersaBot\Tests;

use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Sleep;
use Orchestra\Testbench\TestCase;
use Versa\VersaBot\VersaBotServiceProvider;

abstract class CasoDeTeste extends TestCase
{
    protected const URL = 'https://bot.teste/api/v1';

    protected function setUp(): void
    {
        parent::setUp();
        Http::preventStrayRequests();
        Sleep::fake();
    }

    protected function getPackageProviders($app): array
    {
        return [VersaBotServiceProvider::class];
    }

    protected function defineEnvironment($app): void
    {
        $app['config']->set('versabot.url', self::URL.'/');
        $app['config']->set('versabot.token', 'token-padrao');
    }

    protected function ultimaRequisicao(): Request
    {
        return Http::recorded()->last()[0];
    }
}
