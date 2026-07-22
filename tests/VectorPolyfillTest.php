<?php

declare(strict_types=1);

use RobertGDev\DsVectorPolyfill\VectorPolyfill;
use RobertGDev\DsVectorPolyfill\VectorPolyfillInterface;

dataset('backends', function (): array {
    $backends = ['array' => VectorPolyfill::BACKEND_ARRAY];

    if (class_exists(\Ds\Vector::class)) {
        $backends['vector'] = VectorPolyfill::BACKEND_VECTOR;
    }

    return $backends;
});

function make(iterable $values, string $backend): VectorPolyfill
{
    return VectorPolyfill::createForced($values, $backend);
}

test('create returns VectorPolyfillInterface')
    ->with('backends')
    ->expect(fn (string $backend) => VectorPolyfill::create())
    ->toBeInstanceOf(VectorPolyfillInterface::class);

test('create with values seeds the series')
    ->with('backends')
    ->expect(fn (string $backend) => make(['a', 'b', 'c'], $backend))
    ->count()->toBe(3)
    ->toArray()->toBe(['a', 'b', 'c']);

test('create from Traversable')
    ->with('backends')
    ->expect(function (string $backend) {
        $gen = (function () {
            yield 'x';
            yield 'y';
        })();

        return make($gen, $backend);
    })
    ->toArray()->toBe(['x', 'y']);

test('append')
    ->with('backends')
    ->expect(function (string $backend) {
        $series = make([], $backend);
        $series->append('a');
        $series->append('b');

        return $series;
    })
    ->toArray()->toBe(['a', 'b'])
    ->count()->toBe(2);

test('get returns value at index')
    ->with('backends')
    ->expect(function (string $backend) {
        $series = make(['a', 'b', 'c'], $backend);

        return [$series->get(0), $series->get(1), $series->get(2)];
    })
    ->toBe(['a', 'b', 'c']);

test('get throws on out of bounds')
    ->with('backends')
    ->expect(function (string $backend) {
        try {
            make([], $backend)->get(0);

            return 'no-exception';
        } catch (\Throwable $e) {
            return get_class($e);
        }
    })
    ->toBe(OutOfRangeException::class);

test('get throws on out of bounds with values')
    ->with('backends')
    ->expect(function (string $backend) {
        try {
            make(['a'], $backend)->get(5);

            return 'no-exception';
        } catch (\Throwable $e) {
            return get_class($e);
        }
    })
    ->toBe(OutOfRangeException::class);

test('count')
    ->with('backends')
    ->expect(function (string $backend) {
        return [make([], $backend)->count(), make([1, 2, 3], $backend)->count()];
    })
    ->toBe([0, 3]);

test('toArray')
    ->with('backends')
    ->expect(function (string $backend) {
        return [make([], $backend)->toArray(), make([1, 2, 3], $backend)->toArray()];
    })
    ->toBe([[], [1, 2, 3]]);

test('toArray returns a copy, not a reference')
    ->with('backends')
    ->expect(function (string $backend) {
        $series = make([1, 2, 3], $backend);
        $arr = $series->toArray();
        $arr[0] = 999;

        return $series->get(0);
    })
    ->toBe(1);

test('first')
    ->with('backends')
    ->expect(function (string $backend) {
        return [make(['a', 'b', 'c'], $backend)->first(), make([], $backend)->first()];
    })
    ->toBe(['a', null]);

test('last')
    ->with('backends')
    ->expect(function (string $backend) {
        return [make(['a', 'b', 'c'], $backend)->last(), make([], $backend)->last()];
    })
    ->toBe(['c', null]);

test('isEmpty')
    ->with('backends')
    ->expect(function (string $backend) {
        return [make([], $backend)->isEmpty(), make([1], $backend)->isEmpty()];
    })
    ->toBe([true, false]);

test('clear')
    ->with('backends')
    ->expect(function (string $backend) {
        $series = make([1, 2, 3], $backend);
        $series->clear();

        return [$series->isEmpty(), $series->count(), $series->toArray()];
    })
    ->toBe([true, 0, []]);

test('filter with callback')
    ->with('backends')
    ->expect(function (string $backend) {
        $series = make([1, 2, 3, 4, 5], $backend);
        $filtered = $series->filter(fn (int $v) => $v > 3);

        return [$filtered->toArray(), $series->toArray()];
    })
    ->toBe([[4, 5], [1, 2, 3, 4, 5]]);

test('filter with null callback removes falsy values')
    ->with('backends')
    ->expect(fn (string $backend) => make([0, 1, false, true, '', 'hello', null, 2], $backend)->filter()->toArray())
    ->toBe([1, true, 'hello', 2]);

test('filter returns new instance')
    ->with('backends')
    ->expect(function (string $backend) {
        $series = make([1, 2, 3], $backend);

        return $series !== $series->filter(fn () => true);
    })
    ->toBeTrue();

test('contains returns true when value found')
    ->with('backends')
    ->expect(function (string $backend) {
        $series = make(['a', 'b', 'c'], $backend);

        return [$series->contains('b'), $series->contains('a', 'c')];
    })
    ->toBe([true, true]);

test('contains returns false when value missing')
    ->with('backends')
    ->expect(function (string $backend) {
        $series = make(['a', 'b', 'c'], $backend);

        return [$series->contains('x'), $series->contains('a', 'x')];
    })
    ->toBe([false, false]);

test('map applies callback to each value')
    ->with('backends')
    ->expect(function (string $backend) {
        $series = make([1, 2, 3], $backend);
        $mapped = $series->map(fn (int $v) => $v * 2);

        return [$mapped->toArray(), $series->toArray()];
    })
    ->toBe([[2, 4, 6], [1, 2, 3]]);

test('reduce')
    ->with('backends')
    ->expect(function (string $backend) {
        $series = make([1, 2, 3, 4], $backend);

        $sum = $series->reduce(fn (int $carry, int $v) => $carry + $v, 0);
        $product = $series->reduce(fn (int $carry, int $v) => $carry * $v, 1);

        return [$sum, $product];
    })
    ->toBe([10, 24]);

test('reduce without initial value')
    ->with('backends')
    ->expect(function (string $backend) {
        $series = make([1, 2, 3], $backend);

        return $series->reduce(fn (mixed $carry, int $v) => ((int) $carry) + $v);
    })
    ->toBe(6);

test('slice')
    ->with('backends')
    ->expect(function (string $backend) {
        $series = make(['a', 'b', 'c', 'd', 'e'], $backend);

        return [
            $series->slice(1, 2)->toArray(),
            $series->slice(2)->toArray(),
            $series->slice(0, 0)->toArray(),
        ];
    })
    ->toBe([['b', 'c'], ['c', 'd', 'e'], []]);

test('slice returns new instance')
    ->with('backends')
    ->expect(function (string $backend) {
        $series = make([1, 2, 3], $backend);

        return $series !== $series->slice(0, 2);
    })
    ->toBeTrue();

test('contains with strict comparison')
    ->with('backends')
    ->expect(fn (string $backend) => make([1, 2, 3], $backend)->contains('1'))
    ->toBeFalse();

test('remove removes and returns value')
    ->with('backends')
    ->expect(function (string $backend) {
        $series = make(['a', 'b', 'c'], $backend);
        $removed = $series->remove(1);

        return [$removed, $series->toArray(), $series->count()];
    })
    ->toBe(['b', ['a', 'c'], 2]);

test('remove on first element')
    ->with('backends')
    ->expect(function (string $backend) {
        $series = make(['a', 'b', 'c'], $backend);
        $removed = $series->remove(0);

        return [$removed, $series->toArray()];
    })
    ->toBe(['a', ['b', 'c']]);

test('remove on last element')
    ->with('backends')
    ->expect(function (string $backend) {
        $series = make(['a', 'b', 'c'], $backend);
        $removed = $series->remove(2);

        return [$removed, $series->toArray()];
    })
    ->toBe(['c', ['a', 'b']]);

test('remove throws on out of bounds empty')
    ->with('backends')
    ->expect(function (string $backend) {
        try {
            make([], $backend)->remove(0);

            return 'no-exception';
        } catch (\Throwable $e) {
            return get_class($e);
        }
    })
    ->toBe(OutOfRangeException::class);

test('remove throws on out of bounds beyond range')
    ->with('backends')
    ->expect(function (string $backend) {
        try {
            make(['a'], $backend)->remove(5);

            return 'no-exception';
        } catch (\Throwable $e) {
            return get_class($e);
        }
    })
    ->toBe(OutOfRangeException::class);

test('insert at beginning')
    ->with('backends')
    ->expect(function (string $backend) {
        $series = make(['b', 'c'], $backend);
        $series->insert(0, 'a');

        return $series->toArray();
    })
    ->toBe(['a', 'b', 'c']);

test('insert at middle')
    ->with('backends')
    ->expect(function (string $backend) {
        $series = make(['a', 'c'], $backend);
        $series->insert(1, 'b');

        return $series->toArray();
    })
    ->toBe(['a', 'b', 'c']);

test('insert at end')
    ->with('backends')
    ->expect(function (string $backend) {
        $series = make(['a', 'b'], $backend);
        $series->insert(2, 'c');

        return $series->toArray();
    })
    ->toBe(['a', 'b', 'c']);

test('insert multiple values')
    ->with('backends')
    ->expect(function (string $backend) {
        $series = make(['a', 'd'], $backend);
        $series->insert(1, 'b', 'c');

        return $series->toArray();
    })
    ->toBe(['a', 'b', 'c', 'd']);

test('insert throws OutOfRangeException for negative index')
    ->with('backends')
    ->expect(function (string $backend) {
        try {
            make(['a'], $backend)->insert(-1, 'x');

            return 'no-exception';
        } catch (\Throwable $e) {
            return get_class($e);
        }
    })
    ->toBe(OutOfRangeException::class);

test('insert throws OutOfRangeException for index beyond length')
    ->with('backends')
    ->expect(function (string $backend) {
        try {
            make(['a'], $backend)->insert(999, 'x');

            return 'no-exception';
        } catch (\Throwable $e) {
            return get_class($e);
        }
    })
    ->toBe(OutOfRangeException::class);

test('set updates value at index')
    ->with('backends')
    ->expect(function (string $backend) {
        $series = make(['a', 'b', 'c'], $backend);
        $series->set(0, 'X');
        $series->set(2, 'Z');

        return $series->toArray();
    })
    ->toBe(['X', 'b', 'Z']);

test('set throws on out of bounds')
    ->with('backends')
    ->expect(function (string $backend) {
        try {
            make([], $backend)->set(0, 'x');

            return 'no-exception';
        } catch (\Throwable $e) {
            return get_class($e);
        }
    })
    ->toBe(OutOfRangeException::class);

test('pop removes and returns last value')
    ->with('backends')
    ->expect(function (string $backend) {
        $series = make(['a', 'b', 'c'], $backend);

        return [$series->pop(), $series->toArray(), $series->pop(), $series->pop()];
    })
    ->toBe(['c', ['a', 'b'], 'b', 'a']);

test('pop throws when empty')
    ->with('backends')
    ->expect(function (string $backend) {
        try {
            make([], $backend)->pop();

            return 'no-exception';
        } catch (\Throwable $e) {
            return get_class($e);
        }
    })
    ->toContain('Exception');

test('shift removes and returns first value')
    ->with('backends')
    ->expect(function (string $backend) {
        $series = make(['a', 'b', 'c'], $backend);

        return [$series->shift(), $series->toArray(), $series->shift(), $series->shift()];
    })
    ->toBe(['a', ['b', 'c'], 'b', 'c']);

test('shift throws when empty')
    ->with('backends')
    ->expect(function (string $backend) {
        try {
            make([], $backend)->shift();

            return 'no-exception';
        } catch (\Throwable $e) {
            return get_class($e);
        }
    })
    ->toContain('Exception');

test('unshift adds values to front')
    ->with('backends')
    ->expect(function (string $backend) {
        $series = make(['c'], $backend);
        $series->unshift('b');
        $series->unshift('a');

        return $series->toArray();
    })
    ->toBe(['a', 'b', 'c']);

test('unshift multiple values')
    ->with('backends')
    ->expect(function (string $backend) {
        $series = make(['c'], $backend);
        $series->unshift('a', 'b');

        return $series->toArray();
    })
    ->toBe(['a', 'b', 'c']);

test('reverse in place')
    ->with('backends')
    ->expect(function (string $backend) {
        $series = make([1, 2, 3, 4, 5], $backend);
        $series->reverse();

        return $series->toArray();
    })
    ->toBe([5, 4, 3, 2, 1]);

test('reverse on empty series')
    ->with('backends')
    ->expect(function (string $backend) {
        $series = make([], $backend);
        $series->reverse();

        return $series->isEmpty();
    })
    ->toBeTrue();

test('reversed returns new instance')
    ->with('backends')
    ->expect(function (string $backend) {
        $series = make([1, 2, 3], $backend);
        $reversed = $series->reversed();

        return [$reversed->toArray(), $series->toArray()];
    })
    ->toBe([[3, 2, 1], [1, 2, 3]]);

test('rotate by positive amount')
    ->with('backends')
    ->expect(function (string $backend) {
        $series = make([1, 2, 3, 4, 5], $backend);
        $series->rotate(2);

        return $series->toArray();
    })
    ->toBe([3, 4, 5, 1, 2]);

test('rotate by negative amount')
    ->with('backends')
    ->expect(function (string $backend) {
        $series = make([1, 2, 3, 4, 5], $backend);
        $series->rotate(-2);

        return $series->toArray();
    })
    ->toBe([4, 5, 1, 2, 3]);

test('rotate by amount larger than count')
    ->with('backends')
    ->expect(function (string $backend) {
        $series = make([1, 2, 3], $backend);
        $series->rotate(5);

        return $series->toArray();
    })
    ->toBe([3, 1, 2]);

test('rotate by zero is noop')
    ->with('backends')
    ->expect(function (string $backend) {
        $series = make([1, 2, 3], $backend);
        $series->rotate(0);

        return $series->toArray();
    })
    ->toBe([1, 2, 3]);

test('rotate on empty series is noop')
    ->with('backends')
    ->expect(function (string $backend) {
        $series = make([], $backend);
        $series->rotate(5);

        return $series->isEmpty();
    })
    ->toBeTrue();

test('sort ascending default')
    ->with('backends')
    ->expect(function (string $backend) {
        $series = make([3, 1, 4, 1, 5], $backend);
        $series->sort();

        return $series->toArray();
    })
    ->toBe([1, 1, 3, 4, 5]);

test('sort with custom comparator')
    ->with('backends')
    ->expect(function (string $backend) {
        $series = make([3, 1, 4, 1, 5], $backend);
        $series->sort(fn (int $a, int $b) => $b <=> $a);

        return $series->toArray();
    })
    ->toBe([5, 4, 3, 1, 1]);

test('sorted returns new sorted instance')
    ->with('backends')
    ->expect(function (string $backend) {
        $series = make([3, 1, 2], $backend);
        $sorted = $series->sorted();

        return [$sorted->toArray(), $series->toArray()];
    })
    ->toBe([[1, 2, 3], [3, 1, 2]]);

test('sorted with custom comparator')
    ->with('backends')
    ->expect(function (string $backend) {
        $series = make([1, 2, 3], $backend);

        return $series->sorted(fn (int $a, int $b) => $b <=> $a)->toArray();
    })
    ->toBe([3, 2, 1]);

test('sum of integers')
    ->with('backends')
    ->expect(fn (string $backend) => make([1, 2, 3, 4], $backend)->sum())
    ->toBe(10);

test('sum with floats')
    ->with('backends')
    ->expect(fn (string $backend) => make([1.5, 2.5, 3.0], $backend)->sum())
    ->toBe(7.0);

test('sum of empty series is zero')
    ->with('backends')
    ->expect(fn (string $backend) => make([], $backend)->sum())
    ->toBe(0);

test('find returns index of value')
    ->with('backends')
    ->expect(fn (string $backend) => make(['a', 'b', 'c', 'b'], $backend)->find('b'))
    ->toBe(1);

test('find returns null when not found')
    ->with('backends')
    ->expect(fn (string $backend) => make(['a', 'b', 'c'], $backend)->find('x'))
    ->toBeNull();

test('join with glue')
    ->with('backends')
    ->expect(fn (string $backend) => make(['a', 'b', 'c'], $backend)->join(','))
    ->toBe('a,b,c');

test('join without glue')
    ->with('backends')
    ->expect(fn (string $backend) => make(['a', 'b', 'c'], $backend)->join())
    ->toBe('abc');

test('copy returns independent instance')
    ->with('backends')
    ->expect(function (string $backend) {
        $series = make([1, 2, 3], $backend);
        $copy = $series->copy();
        $copy->append(4);

        return [$series->count(), $copy->count(), $series->toArray(), $copy->toArray()];
    })
    ->toBe([3, 4, [1, 2, 3], [1, 2, 3, 4]]);

test('capacity returns non negative value')
    ->with('backends')
    ->expect(function (string $backend) {
        return [
            make([], $backend)->capacity() >= 0,
            make([1, 2, 3], $backend)->capacity() >= 3,
        ];
    })
    ->toBe([true, true]);

test('allocate and capacity')
    ->with('backends')
    ->expect(function (string $backend) {
        $series = make([], $backend);
        $before = $series->capacity();
        $series->allocate(100);
        $after = $series->capacity();

        if ($backend === VectorPolyfill::BACKEND_ARRAY) {
            return $after === $before;
        }

        return $after >= 100;
    })
    ->toBeTrue();

test('apply mutates each value in place')
    ->with('backends')
    ->expect(function (string $backend) {
        $series = make([1, 2, 3], $backend);
        $series->apply(fn (int $v) => $v * 2);

        return $series->toArray();
    })
    ->toBe([2, 4, 6]);

test('merge with array')
    ->with('backends')
    ->expect(function (string $backend) {
        $series = make([1, 2], $backend);
        $merged = $series->merge([3, 4]);

        return [$merged->toArray(), $series->toArray()];
    })
    ->toBe([[1, 2, 3, 4], [1, 2]]);

test('merge with Traversable')
    ->with('backends')
    ->expect(function (string $backend) {
        $series = make([1, 2], $backend);
        $gen = (function () {
            yield 3;
            yield 4;
        })();
        $merged = $series->merge($gen);

        return $merged->toArray();
    })
    ->toBe([1, 2, 3, 4]);

test('jsonSerialize works with json_encode')
    ->with('backends')
    ->expect(fn (string $backend) => json_encode(make([1, 'two', 3.0], $backend)))
    ->toBe('[1,"two",3]');

test('jsonSerialize on empty series')
    ->with('backends')
    ->expect(fn (string $backend) => json_encode(make([], $backend)))
    ->toBe('[]');

test('iteration with foreach')
    ->with('backends')
    ->expect(function (string $backend) {
        $series = make(['a', 'b', 'c'], $backend);
        $items = [];

        foreach ($series as $value) {
            $items[] = $value;
        }

        return $items;
    })
    ->toBe(['a', 'b', 'c']);

test('iteration on empty series')
    ->with('backends')
    ->expect(function (string $backend) {
        $series = make([], $backend);
        $items = [];

        foreach ($series as $value) {
            $items[] = $value;
        }

        return $items;
    })
    ->toBe([]);

test('countable interface')
    ->with('backends')
    ->expect(fn (string $backend) => count(make([1, 2, 3], $backend)))
    ->toBe(3);

test('large dataset')
    ->with('backends')
    ->expect(function (string $backend) {
        $values = range(1, 10000);
        $series = make($values, $backend);

        return [
            $series->count(),
            $series->first(),
            $series->last(),
            $series->get(5000),
            $series->sum(),
        ];
    })
    ->toBe([10000, 1, 10000, 5001, 50005000]);

test('chained operations')
    ->with('backends')
    ->expect(fn (string $backend) => make([1, 2, 3, 4, 5], $backend)
        ->filter(fn (int $v) => $v > 2)
        ->map(fn (int $v) => $v * 10)
        ->reversed()
        ->toArray()
    )
    ->toBe([50, 40, 30]);

test('null values are preserved')
    ->with('backends')
    ->expect(function (string $backend) {
        $series = make([null, 'a', null, 'b'], $backend);
        $series->append(null);

        return [$series->toArray(), $series->count(), $series->first(), $series->last()];
    })
    ->toBe([[null, 'a', null, 'b', null], 5, null, null]);

test('filter preserves false as value')
    ->with('backends')
    ->expect(function (string $backend) {
        $series = make([null, 'a', null, 'b', false, 'c'], $backend);
        $filtered = $series->filter(fn (mixed $v) => $v !== null);

        return $filtered->toArray();
    })
    ->toBe(['a', 'b', false, 'c']);

test('apply can handle null values')
    ->with('backends')
    ->expect(function (string $backend) {
        $series = make([1, null, 3], $backend);
        $series->apply(fn (mixed $v) => $v === null ? 0 : $v * 2);

        return $series->toArray();
    })
    ->toBe([2, 0, 6]);

test('contains with null values')
    ->with('backends')
    ->expect(function (string $backend) {
        $series = make([1, null, 3], $backend);

        return [$series->contains(null), $series->contains(2)];
    })
    ->toBe([true, false]);

test('find with null values')
    ->with('backends')
    ->expect(fn (string $backend) => make([1, null, 3], $backend)->find(null))
    ->toBe(1);

test('isExtensionAvailable returns true for vector')
    ->expect(fn () => make([], VectorPolyfill::BACKEND_VECTOR)->isExtensionAvailable())
    ->toBeTrue()
    ->skip(! class_exists(\Ds\Vector::class), 'Ds\Vector extension not available');

test('isExtensionAvailable returns false for array')
    ->expect(fn () => make([], VectorPolyfill::BACKEND_ARRAY)->isExtensionAvailable())
    ->toBeFalse();
