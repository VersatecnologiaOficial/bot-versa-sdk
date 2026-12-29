<?php

declare(strict_types=1);

namespace Versa\VersaBot\Facades;

use Illuminate\Support\Facades\Facade;
use Versa\VersaBot\Testes\VersaBotFalso;
use Versa\VersaBot\VersaBot as Cliente;

/**
 * @method static Cliente comToken(string $token)
 * @method static \Versa\VersaBot\Recursos\Templates templates()
 * @method static \Versa\VersaBot\Recursos\Fluxos fluxos()
 * @method static \Versa\VersaBot\Recursos\Conversas conversas()
 * @method static \Versa\VersaBot\Recursos\Disparos disparos()
 * @method static void verificarServidor()
 *
 * @see Cliente
 */
final class VersaBot extends Facade
{
    public static function fake(): VersaBotFalso
    {
        $falso = new VersaBotFalso;
        self::swap($falso->cliente);

        return $falso;
    }

    protected static function getFacadeAccessor(): string
    {
        return Cliente::class;
    }
}
