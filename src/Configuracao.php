<?php

declare(strict_types=1);

namespace Versa\VersaBot;

use InvalidArgumentException;
use SensitiveParameter;

final readonly class Configuracao
{
    private const ENDERECOS_LOCAIS = ['localhost', '127.0.0.1', '[::1]', 'host.docker.internal'];

    public string $url;

    public function __construct(
        string $url,
        #[SensitiveParameter]
        public string $token = '',
        public int $timeout = 10,
        public int $connectTimeout = 5,
        public int $tentativas = 3,
    ) {
        $this->url = self::urlSegura($url);
    }

    /** @param array<string, mixed> $config */
    public static function deArray(#[SensitiveParameter] array $config): self
    {
        return new self(
            url: (string) ($config['url'] ?? ''),
            token: (string) ($config['token'] ?? ''),
            timeout: (int) ($config['timeout'] ?? 10),
            connectTimeout: (int) ($config['connect_timeout'] ?? 5),
            tentativas: max(1, (int) ($config['tentativas'] ?? 3)),
        );
    }

    public function comToken(#[SensitiveParameter] string $token): self
    {
        return new self($this->url, $token, $this->timeout, $this->connectTimeout, $this->tentativas);
    }

    /** @return array<string, mixed> */
    public function __debugInfo(): array
    {
        return ['url' => $this->url, 'token' => $this->token === '' ? '' : '[oculto]'];
    }

    private static function urlSegura(string $url): string
    {
        $limpa = rtrim(trim($url), '/');
        $protocolo = parse_url($limpa, PHP_URL_SCHEME);
        $endereco = parse_url($limpa, PHP_URL_HOST);

        if (! is_string($endereco) || ! in_array($protocolo, ['http', 'https'], true)) {
            throw new InvalidArgumentException('Configure VERSABOT_URL com o endereço da API, ex.: https://bot.suaempresa.com.br/api/v1');
        }

        if ($protocolo === 'http' && ! in_array($endereco, self::ENDERECOS_LOCAIS, true)) {
            throw new InvalidArgumentException('VERSABOT_URL precisa usar https: o token vai em toda requisição.');
        }

        return $limpa;
    }
}
