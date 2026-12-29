<?php

declare(strict_types=1);

namespace Versa\VersaBot;

use Illuminate\Http\Client\Factory;
use SensitiveParameter;
use Versa\VersaBot\Recursos\Conversas;
use Versa\VersaBot\Recursos\Disparos;
use Versa\VersaBot\Recursos\Fluxos;
use Versa\VersaBot\Recursos\Templates;

final readonly class VersaBot
{
    private Transporte $transporte;

    public function __construct(private Factory $http, private Configuracao $configuracao)
    {
        $this->transporte = new Transporte($http, $configuracao);
    }

    public function comToken(#[SensitiveParameter] string $token): self
    {
        return new self($this->http, $this->configuracao->comToken($token));
    }

    public function templates(): Templates
    {
        return new Templates($this->transporte);
    }

    public function fluxos(): Fluxos
    {
        return new Fluxos($this->transporte);
    }

    public function conversas(): Conversas
    {
        return new Conversas($this->transporte);
    }

    public function disparos(): Disparos
    {
        return new Disparos($this->transporte);
    }

    public function verificarServidor(): void
    {
        $this->transporte->verificarServidor();
    }
}
