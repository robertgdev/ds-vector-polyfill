<?php

declare(strict_types=1);

namespace RobertGDev\DsVectorPolyfill;

/**
 * @template TValue
 */
interface VectorPolyfillInterface
{
    public function allocate(int $capacity): void;

    /**
     * @param callable(TValue): mixed $callback
     */
    public function apply(callable $callback): void;

    public function capacity(): int;

    /**
     * @param TValue $value
     */
    public function append(mixed $value): void;

    public function clear(): void;

    /**
     * @param mixed ...$values
     */
    public function contains(mixed ...$values): bool;

    /**
     * @return self<TValue>
     */
    public function copy(): self;

    public function count(): int;

    /**
     * @param callable(TValue): bool $callback
     * @return self<TValue>
     */
    public function filter(?callable $callback = null): self;

    /**
     * @return int|null
     */
    public function find(mixed $value): mixed;

    /**
     * @return TValue|null
     */
    public function first(): mixed;

    /**
     * @return TValue
     */
    public function get(int $index): mixed;

    /**
     * @param TValue ...$values
     */
    public function insert(int $index, mixed ...$values): void;

    public function isEmpty(): bool;

    public function isExtensionAvailable(): bool;

    public function join(?string $glue = null): string;

    /**
     * @return TValue|null
     */
    public function last(): mixed;

    /**
     * @param callable(TValue): TValue $callback
     * @return self<TValue>
     */
    public function map(callable $callback): self;

    /**
     * @param iterable<TValue> $values
     * @return self<TValue>
     */
    public function merge(iterable $values): self;

    /**
     * @return TValue|null
     */
    public function pop(): mixed;

    /**
     * @template TAccumulator
     * @param callable(TAccumulator, TValue): TAccumulator $callback
     * @param TAccumulator $initial
     * @return TAccumulator
     */
    public function reduce(callable $callback, mixed $initial = null): mixed;

    /**
     * @return TValue
     */
    public function remove(int $index): mixed;

    public function reverse(): void;

    /**
     * @return self<TValue>
     */
    public function reversed(): self;

    public function rotate(int $rotations): void;

    /**
     * @param TValue $value
     */
    public function set(int $index, mixed $value): void;

    /**
     * @return TValue|null
     */
    public function shift(): mixed;

    /**
     * @return self<TValue>
     */
    public function slice(int $index, ?int $length = null): self;

    /**
     * @param callable(TValue, TValue): int $comparator
     */
    public function sort(?callable $comparator = null): void;

    /**
     * @param callable(TValue, TValue): int $comparator
     * @return self<TValue>
     */
    public function sorted(?callable $comparator = null): self;

    public function sum(): int|float;

    /**
     * @return array<int, TValue>
     */
    public function toArray(): array;

    /**
     * @param TValue ...$values
     */
    public function unshift(mixed ...$values): void;

    /**
     * @return list<TValue>
     */
    public function jsonSerialize(): array;
}
