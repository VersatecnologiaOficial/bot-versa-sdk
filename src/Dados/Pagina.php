<?php

declare(strict_types=1);

namespace Versa\VersaBot\Dados;

use ArrayIterator;
use Closure;
use Countable;
use IteratorAggregate;
use Traversable;

/**
 * @template T
 *
 * @implements IteratorAggregate<int, T>
 */
final readonly class Pagina implements Countable, IteratorAggregate
{
    /** @param list<T> $itens */
    public function __construct(
        public array $itens,
        public int $total,
        public int $pagina,
        public int $porPagina,
    ) {}

    /**
     * @template U
     *
     * @param  array<string, mixed>  $dados
     * @param  Closure(array<string, mixed>): U  $converter
     * @return self<U>
     */
    public static function deArray(array $dados, Closure $converter): self
    {
        return new self(array_map($converter, $dados['items']), $dados['total'], $dados['page'], $dados['pageSize']);
    }

    public function temMais(): bool
    {
        return $this->pagina * $this->porPagina < $this->total;
    }

    public function count(): int
    {
        return count($this->itens);
    }

    public function getIterator(): Traversable
    {
        return new ArrayIterator($this->itens);
    }
}
