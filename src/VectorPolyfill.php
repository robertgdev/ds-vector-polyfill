<?php

declare(strict_types=1);

namespace RobertGDev\DsVectorPolyfill;

use Ds\Vector;
use OutOfRangeException;
use RuntimeException;
use Traversable;
use UnderflowException;

/**
 * @template TValue
 * @implements VectorPolyfillInterface<TValue>
 * @implements \IteratorAggregate<int, TValue>
 */
final class VectorPolyfill implements VectorPolyfillInterface, \IteratorAggregate, \Countable, \JsonSerializable
{
    /**
     * @param Vector<TValue>|array<int, TValue> $data
     */
    private function __construct(
        private Vector|array $data,
        private readonly bool $isVector,
    ) {
    }

    public const string BACKEND_VECTOR = 'vector';

    public const string BACKEND_ARRAY = 'array';

    /**
     * @param iterable<TValue> $values
     * @param self::BACKEND_* $backend
     * @return self<TValue>
     */
    public static function createForced(iterable $values, string $backend): self
    {
        if ($backend === self::BACKEND_VECTOR) {
            if (! class_exists(Vector::class)) {
                throw new RuntimeException('Ds\Vector extension is not available. Cannot force vector backend.');
            }

            return new self(
                new Vector($values instanceof Traversable ? iterator_to_array($values) : $values),
                true,
            );
        }

        return new self(
            $values instanceof Traversable ? iterator_to_array($values) : (array) $values,
            false,
        );
    }

    /**
     * @param iterable<TValue> $values
     * @return self<TValue>
     */
    public static function create(iterable $values = []): self
    {
        if (class_exists(Vector::class)) {
            return new self(
                new Vector($values instanceof Traversable ? iterator_to_array($values) : $values),
                true,
            );
        }

        return new self(
            $values instanceof Traversable ? iterator_to_array($values) : (array) $values,
            false,
        );
    }

    public function allocate(int $capacity): void
    {
        if ($this->isVector) {
            assert($this->data instanceof Vector);
            $this->data->allocate($capacity);
        }
    }

    public function apply(callable $callback): void
    {
        if ($this->isVector) {
            assert($this->data instanceof Vector);
            $this->data->apply($callback);

            return;
        }

        assert(is_array($this->data));
        foreach ($this->data as $i => $value) {
            $this->data[$i] = $callback($value);
        }
    }

    public function capacity(): int
    {
        if ($this->isVector) {
            assert($this->data instanceof Vector);

            return $this->data->capacity();
        }

        assert(is_array($this->data));

        return count($this->data);
    }

    public function append(mixed $value): void
    {
        if ($this->isVector) {
            assert($this->data instanceof Vector);
            $this->data->push($value);

            return;
        }

        assert(is_array($this->data));
        $this->data[] = $value;
    }

    public function clear(): void
    {
        if ($this->isVector) {
            assert($this->data instanceof Vector);
            $this->data->clear();

            return;
        }

        $this->data = [];
    }

    public function contains(mixed ...$values): bool
    {
        if ($this->isVector) {
            assert($this->data instanceof Vector);

            return $this->data->contains(...$values);
        }

        assert(is_array($this->data));
        foreach ($values as $value) {
            if (! in_array($value, $this->data, true)) {
                return false;
            }
        }

        return true;
    }

    /**
     * @return self<TValue>
     */
    public function copy(): self
    {
        if ($this->isVector) {
            assert($this->data instanceof Vector);
            /** @var Vector<TValue> $copy */
            $copy = $this->data->copy();

            return new self($copy, true);
        }

        assert(is_array($this->data));

        return new self($this->data, false);
    }

    public function count(): int
    {
        if ($this->isVector) {
            assert($this->data instanceof Vector);

            return $this->data->count();
        }

        assert(is_array($this->data));

        return count($this->data);
    }

    /**
     * @return self<TValue>
     */
    public function filter(?callable $callback = null): self
    {
        if ($callback === null) {
            $callback = static fn (mixed $v): bool => (bool) $v;
        }

        if ($this->isVector) {
            assert($this->data instanceof Vector);
            /** @var Vector<TValue> $filtered */
            $filtered = $this->data->filter($callback);

            return new self($filtered, true);
        }

        assert(is_array($this->data));
        $filtered = array_values(array_filter($this->data, $callback));

        return new self($filtered, false);
    }

    public function find(mixed $value): mixed
    {
        if ($this->isVector) {
            assert($this->data instanceof Vector);
            $result = $this->data->find($value);

            return $result !== false ? $result : null;
        }

        assert(is_array($this->data));
        $index = array_search($value, $this->data, true);

        return $index !== false ? $index : null;
    }

    /**
     * @return TValue|null
     */
    public function first(): mixed
    {
        if ($this->isVector) {
            assert($this->data instanceof Vector);
            try {
                /** @var TValue */
                return $this->data->first();
            } catch (UnderflowException) {
                return null;
            }
        }

        assert(is_array($this->data));

        return $this->data[0] ?? null;
    }

    public function get(int $index): mixed
    {
        if ($this->isVector) {
            assert($this->data instanceof Vector);
            /** @var TValue */
            return $this->data->get($index);
        }

        assert(is_array($this->data));
        if (! array_key_exists($index, $this->data)) {
            throw new OutOfRangeException("Index {$index} out of bounds.");
        }

        return $this->data[$index];
    }

    public function insert(int $index, mixed ...$values): void
    {
        if ($this->isVector) {
            assert($this->data instanceof Vector);
            $this->data->insert($index, ...$values);

            return;
        }

        assert(is_array($this->data));
        $count = count($this->data);
        if ($index < 0 || $index > $count) {
            throw new OutOfRangeException("Index {$index} out of range.");
        }

        array_splice($this->data, $index, 0, $values);
    }

    public function isEmpty(): bool
    {
        if ($this->isVector) {
            assert($this->data instanceof Vector);

            return $this->data->isEmpty();
        }

        assert(is_array($this->data));

        return $this->data === [];
    }

    public function isExtensionAvailable(): bool
    {
        return $this->isVector;
    }

    public function join(?string $glue = null): string
    {
        if ($this->isVector) {
            assert($this->data instanceof Vector);
            if ($glue !== null) {
                return $this->data->join($glue);
            }

            return $this->data->join();
        }

        assert(is_array($this->data));
        /** @var list<string> $strings */
        $strings = [];
        foreach ($this->data as $v) {
            $strings[] = strval(match (true) {
                is_scalar($v), is_null($v) => $v,
                default => throw new RuntimeException('Cannot convert value to string for joining.'),
            });
        }

        if ($glue === null) {
            return implode('', $strings);
        }

        return implode($glue, $strings);
    }

    /**
     * @return TValue|null
     */
    public function last(): mixed
    {
        if ($this->isVector) {
            assert($this->data instanceof Vector);
            try {
                /** @var TValue */
                return $this->data->last();
            } catch (UnderflowException) {
                return null;
            }
        }

        assert(is_array($this->data));
        $count = count($this->data);

        return $count > 0 ? $this->data[$count - 1] : null;
    }

    /**
     * @return self<TValue>
     */
    public function map(callable $callback): self
    {
        if ($this->isVector) {
            assert($this->data instanceof Vector);
            /** @var Vector<TValue> $mapped */
            $mapped = $this->data->map($callback);

            return new self($mapped, true);
        }

        assert(is_array($this->data));
        $mapped = array_map($callback, $this->data);

        return new self(array_values($mapped), false);
    }

    /**
     * @return self<TValue>
     */
    public function merge(iterable $values): self
    {
        if ($this->isVector) {
            assert($this->data instanceof Vector);
            /** @var Vector<TValue> $merged */
            $merged = $this->data->merge($values);

            return new self($merged, true);
        }

        assert(is_array($this->data));
        if (is_array($values)) {
            return new self(array_merge($this->data, array_values($values)), false);
        }

        $result = $this->data;
        foreach ($values as $value) {
            $result[] = $value;
        }

        return new self($result, false);
    }

    /**
     * @return TValue|null
     */
    public function pop(): mixed
    {
        if ($this->isVector) {
            assert($this->data instanceof Vector);
            /** @var TValue */
            return $this->data->pop();
        }

        assert(is_array($this->data));
        if ($this->data === []) {
            throw new RuntimeException('Cannot pop from an empty series.');
        }

        return array_pop($this->data);
    }

    public function reduce(callable $callback, mixed $initial = null): mixed
    {
        if ($this->isVector) {
            assert($this->data instanceof Vector);

            return $this->data->reduce($callback, $initial);
        }

        assert(is_array($this->data));

        return array_reduce($this->data, $callback, $initial);
    }

    public function remove(int $index): mixed
    {
        if ($this->isVector) {
            assert($this->data instanceof Vector);
            /** @var TValue */
            return $this->data->remove($index);
        }

        assert(is_array($this->data));
        if (! array_key_exists($index, $this->data)) {
            throw new OutOfRangeException("Index {$index} out of bounds.");
        }

        $removed = $this->data[$index];
        array_splice($this->data, $index, 1);

        return $removed;
    }

    public function reverse(): void
    {
        if ($this->isVector) {
            assert($this->data instanceof Vector);
            $this->data->reverse();

            return;
        }

        assert(is_array($this->data));
        $this->data = array_reverse($this->data);
    }

    /**
     * @return self<TValue>
     */
    public function reversed(): self
    {
        if ($this->isVector) {
            assert($this->data instanceof Vector);
            /** @var Vector<TValue> $reversed */
            $reversed = $this->data->reversed();

            return new self($reversed, true);
        }

        assert(is_array($this->data));

        return new self(array_reverse($this->data), false);
    }

    public function rotate(int $rotations): void
    {
        if ($this->data === [] || $rotations === 0) {
            return;
        }

        if ($this->isVector) {
            assert($this->data instanceof Vector);
            $this->data->rotate($rotations);

            return;
        }

        assert(is_array($this->data));
        $count = count($this->data);
        $rotations = ($rotations % $count + $count) % $count;

        if ($rotations === 0) {
            return;
        }

        $this->data = array_merge(
            array_slice($this->data, $rotations),
            array_slice($this->data, 0, $rotations),
        );
    }

    public function set(int $index, mixed $value): void
    {
        if ($this->isVector) {
            assert($this->data instanceof Vector);
            $this->data->set($index, $value);

            return;
        }

        assert(is_array($this->data));
        if (! array_key_exists($index, $this->data)) {
            throw new OutOfRangeException("Index {$index} out of bounds.");
        }

        $this->data[$index] = $value;
    }

    /**
     * @return TValue|null
     */
    public function shift(): mixed
    {
        if ($this->isVector) {
            assert($this->data instanceof Vector);
            /** @var TValue */
            return $this->data->shift();
        }

        assert(is_array($this->data));
        if ($this->data === []) {
            throw new RuntimeException('Cannot shift from an empty series.');
        }

        return array_shift($this->data);
    }

    /**
     * @return self<TValue>
     */
    public function slice(int $index, ?int $length = null): self
    {
        if ($this->isVector) {
            assert($this->data instanceof Vector);
            /** @var Vector<TValue> $sliced */
            $sliced = $this->data->slice($index, $length);

            return new self($sliced, true);
        }

        assert(is_array($this->data));
        $sliced = array_slice($this->data, $index, $length);

        return new self(array_values($sliced), false);
    }

    public function sort(?callable $comparator = null): void
    {
        if ($this->isVector) {
            assert($this->data instanceof Vector);
            if ($comparator !== null) {
                $this->data->sort($comparator);
            } else {
                $this->data->sort();
            }

            return;
        }

        assert(is_array($this->data));
        if ($comparator !== null) {
            usort($this->data, $comparator);

            return;
        }

        sort($this->data);
    }

    /**
     * @return self<TValue>
     */
    public function sorted(?callable $comparator = null): self
    {
        if ($this->isVector) {
            assert($this->data instanceof Vector);
            if ($comparator !== null) {
                /** @var Vector<TValue> $sorted */
                $sorted = $this->data->sorted($comparator);
            } else {
                /** @var Vector<TValue> $sorted */
                $sorted = $this->data->sorted();
            }

            return new self($sorted, true);
        }

        assert(is_array($this->data));
        $copy = $this->data;

        if ($comparator !== null) {
            usort($copy, $comparator);
        } else {
            sort($copy);
        }

        return new self($copy, false);
    }

    public function sum(): int|float
    {
        if ($this->isVector) {
            assert($this->data instanceof Vector);

            return $this->data->sum();
        }

        assert(is_array($this->data));

        return array_sum($this->data);
    }

    /**
     * @return array<int, TValue>
     */
    public function toArray(): array
    {
        if ($this->isVector) {
            assert($this->data instanceof Vector);

            return $this->data->toArray();
        }

        assert(is_array($this->data));

        return $this->data;
    }

    public function unshift(mixed ...$values): void
    {
        if ($this->isVector) {
            assert($this->data instanceof Vector);
            $this->data->unshift(...$values);

            return;
        }

        assert(is_array($this->data));
        array_unshift($this->data, ...$values);
    }

    /**
     * @return array<int, TValue>
     */
    public function jsonSerialize(): array
    {
        return $this->toArray();
    }

    /**
     * @return Traversable<int, TValue>
     */
    public function getIterator(): Traversable
    {
        if ($this->isVector) {
            assert($this->data instanceof Vector);
            /** @var Traversable<int, TValue> */
            return $this->data->getIterator();
        }

        assert(is_array($this->data));

        return new \ArrayIterator($this->data);
    }
}
