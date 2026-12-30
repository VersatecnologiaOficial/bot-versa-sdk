<?php

declare(strict_types=1);

namespace Versa\VersaBot;

use Closure;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Factory;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Sleep;
use Versa\VersaBot\Excecoes\FalhaTemporaria;
use Versa\VersaBot\Excecoes\RequisicaoRecusada;
use Versa\VersaBot\Excecoes\VersaBotException;

final readonly class Transporte
{
    private const ESPERA_MAXIMA_SEGUNDOS = 5;

    private const CODIGOS_QUE_PASSAM_LOGO = ['idempotency_in_progress'];

    private const STATUS_QUE_PASSAM_LOGO = [429, 500, 502, 503, 504];

    private const CODIGOS_QUE_DEMORAM = ['outbound_paused'];

    public function __construct(private Factory $http, private Configuracao $configuracao) {}

    /**
     * @param  array<string, mixed>  $filtros
     * @return array<string, mixed>
     */
    public function buscar(string $caminho, array $filtros = []): array
    {
        $query = array_map(
            static fn (mixed $valor): mixed => is_bool($valor) ? ($valor ? 'true' : 'false') : $valor,
            self::semVazios($filtros),
        );

        return $this->insistir(fn (): Response => $this->autenticado()->get($caminho, $query));
    }

    /**
     * @param  array<string, mixed>  $corpo
     * @return array<string, mixed>
     */
    public function enviar(string $caminho, array $corpo, string $chave): array
    {
        return $this->insistir(fn (): Response => $this->autenticado()
            ->withHeaders(['Idempotency-Key' => $chave])
            ->post($caminho, self::semVazios($corpo)));
    }

    public function verificarServidor(): void
    {
        $this->insistir(fn (): Response => $this->requisicao()->get('health'));
    }

    /**
     * @param  Closure(): Response  $chamada
     * @return array<string, mixed>
     */
    private function insistir(Closure $chamada): array
    {
        for ($tentativa = 1; ; $tentativa++) {
            try {
                return $this->corpoDe($chamada);
            } catch (FalhaTemporaria $falha) {
                $espera = $falha->esperarSegundos ?? 2 ** ($tentativa - 1);
                if ($tentativa >= $this->configuracao->tentativas || ! self::passaLogo($falha, $espera)) {
                    throw $falha;
                }
                self::esperar($espera);
            }
        }
    }

    /**
     * @param  Closure(): Response  $chamada
     * @return array<string, mixed>
     */
    private function corpoDe(Closure $chamada): array
    {
        try {
            $resposta = $chamada();
        } catch (ConnectionException $falha) {
            throw FalhaTemporaria::semResposta($falha);
        }

        if (! $resposta->successful()) {
            throw VersaBotException::daResposta($resposta);
        }

        $corpo = $resposta->json();

        return is_array($corpo) ? $corpo : throw FalhaTemporaria::respostaInvalida($resposta->status());
    }

    private static function passaLogo(FalhaTemporaria $falha, int $espera): bool
    {
        if ($espera > self::ESPERA_MAXIMA_SEGUNDOS || in_array($falha->codigo, self::CODIGOS_QUE_DEMORAM, true)) {
            return false;
        }

        return $falha->status === null
            || in_array($falha->status, self::STATUS_QUE_PASSAM_LOGO, true)
            || in_array($falha->codigo, self::CODIGOS_QUE_PASSAM_LOGO, true);
    }

    private function autenticado(): PendingRequest
    {
        if ($this->configuracao->token === '') {
            throw RequisicaoRecusada::semToken();
        }

        return $this->requisicao()->withToken($this->configuracao->token);
    }

    private function requisicao(): PendingRequest
    {
        return $this->http
            ->baseUrl($this->configuracao->url)
            ->acceptJson()
            ->asJson()
            ->withoutRedirecting()
            ->timeout($this->configuracao->timeout)
            ->connectTimeout($this->configuracao->connectTimeout);
    }

    /**
     * @param  array<string, mixed>  $dados
     * @return array<string, mixed>
     */
    private static function semVazios(array $dados): array
    {
        return array_filter($dados, static fn (mixed $valor): bool => $valor !== null && $valor !== []);
    }

    /** O Sleep só existe a partir do Laravel 10.10. Onde existe, é ele que permite usar Sleep::fake() nos testes. */
    private static function esperar(int $segundos): void
    {
        if (class_exists(Sleep::class)) {
            Sleep::for($segundos)->seconds();

            return;
        }

        sleep($segundos);
    }
}
