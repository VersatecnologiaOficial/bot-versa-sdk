<?php

declare(strict_types=1);

namespace Versa\VersaBot\Recursos;

use Versa\VersaBot\Dados\Disparo;
use Versa\VersaBot\Dados\Mensagem;
use Versa\VersaBot\Dados\Pagina;
use Versa\VersaBot\Transporte;

final readonly class Disparos
{
    public function __construct(private Transporte $transporte) {}

    /** @return Pagina<Disparo> */
    public function listar(
        ?string $status = null,
        ?bool $respondido = null,
        int $pagina = 1,
        int $porPagina = 20,
    ): Pagina {
        $resposta = $this->transporte->buscar('template-dispatches', [
            'status' => $status,
            'responded' => $respondido,
            'page' => $pagina,
            'pageSize' => $porPagina,
        ]);

        return Pagina::deArray($resposta, Disparo::deArray(...));
    }

    /** @return Pagina<Mensagem> */
    public function mensagens(int $disparo): Pagina
    {
        return Pagina::deArray($this->transporte->buscar("template-dispatches/{$disparo}/messages"), Mensagem::deArray(...));
    }
}
