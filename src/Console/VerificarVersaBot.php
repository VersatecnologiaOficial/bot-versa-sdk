<?php

declare(strict_types=1);

namespace Versa\VersaBot\Console;

use Illuminate\Console\Command;
use InvalidArgumentException;
use Versa\VersaBot\Excecoes\VersaBotException;
use Versa\VersaBot\VersaBot;

final class VerificarVersaBot extends Command
{
    protected $signature = 'versabot:verificar {--canal= : Lista também os templates deste canal}';

    protected $description = 'Confere o endereço e o token do Versa Bot, sem enviar mensagem';

    public function handle(): int
    {
        try {
            $this->verificar($this->laravel->make(VersaBot::class));
        } catch (VersaBotException|InvalidArgumentException $falha) {
            $this->components->error($falha->getMessage());

            return self::FAILURE;
        }

        return self::SUCCESS;
    }

    private function verificar(VersaBot $bot): void
    {
        $bot->verificarServidor();
        $this->components->info('O servidor respondeu.');

        if (! $this->laravel->make('config')->get('versabot.token')) {
            $this->components->warn('VERSABOT_TOKEN está vazio: use VersaBot::comToken() em cada envio.');

            return;
        }

        $this->components->info("Token aceito. Fluxos disponíveis: {$bot->fluxos()->listar()->total}.");
        $this->listarTemplates($bot);
    }

    private function listarTemplates(VersaBot $bot): void
    {
        $canal = $this->option('canal');
        if ($canal === null) {
            return;
        }

        if (! ctype_digit($canal)) {
            throw new InvalidArgumentException('Informe o número do canal, ex.: --canal=1');
        }

        $this->table(['Id', 'Template', 'Variáveis'], array_map(
            static fn ($template): array => [$template->id, $template->nome, implode(', ', $template->variaveis())],
            $bot->templates()->listar((int) $canal),
        ));
    }
}
