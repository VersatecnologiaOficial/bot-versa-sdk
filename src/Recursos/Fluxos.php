<?php

declare(strict_types=1);

namespace Versa\VersaBot\Recursos;

use Versa\VersaBot\Dados\Fluxo;
use Versa\VersaBot\Dados\Pagina;
use Versa\VersaBot\Dados\VariavelDoFluxo;
use Versa\VersaBot\Transporte;

final readonly class Fluxos
{
    public function __construct(private Transporte $transporte) {}

    /** @return Pagina<Fluxo> */
    public function listar(?int $canal = null, int $pagina = 1, int $porPagina = 20): Pagina
    {
        $resposta = $this->transporte->buscar('flows', [
            'status' => 'ACTIVE',
            'channelId' => $canal,
            'page' => $pagina,
            'pageSize' => $porPagina,
        ]);

        return Pagina::deArray($resposta, Fluxo::deArray(...));
    }

    /** @return list<VariavelDoFluxo> */
    public function variaveis(int $fluxo, ?int $canal = null): array
    {
        $resposta = $this->transporte->buscar("flows/{$fluxo}/variables", ['channelId' => $canal]);

        return array_map(VariavelDoFluxo::deArray(...), $resposta['variables']);
    }
}
