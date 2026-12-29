<?php

declare(strict_types=1);

namespace Versa\VersaBot;

use Illuminate\Contracts\Foundation\Application;
use Illuminate\Http\Client\Factory;
use Illuminate\Support\ServiceProvider;
use Versa\VersaBot\Console\VerificarVersaBot;

final class VersaBotServiceProvider extends ServiceProvider
{
    private const CONFIG = __DIR__.'/../config/versabot.php';

    public function register(): void
    {
        $this->mergeConfigFrom(self::CONFIG, 'versabot');

        $this->app->bind(VersaBot::class, static fn (Application $app): VersaBot => new VersaBot(
            $app->make(Factory::class),
            Configuracao::deArray((array) $app->make('config')->get('versabot')),
        ));
    }

    public function boot(): void
    {
        $this->publishes([self::CONFIG => $this->app->configPath('versabot.php')], 'versabot-config');
        $this->commands([VerificarVersaBot::class]);
    }
}
