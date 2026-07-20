<?php

declare(strict_types=1);

require __DIR__ . '/../vendor/autoload.php';

use RobertGDev\DsVectorPolyfill\VectorPolyfill;
use function Safe\hrtime;

const N = 1_000_000;

function fmt(int $bytes): string
{
    return sprintf('%7.2f MB', $bytes / (1024 * 1024));
}

$operations = [
    'append'       => fn (VectorPolyfill $s) => $s->append(42),
    'random access' => fn (VectorPolyfill $s) => $s->get(random_int(0, N - 1)),
    'first'         => fn (VectorPolyfill $s) => $s->first(),
    'last'          => fn (VectorPolyfill $s) => $s->last(),
    'remove (end)'  => fn (VectorPolyfill $s) => $s->remove(N - 1),
    'sort'          => fn (VectorPolyfill $s) => $s->sort(),
    'sum'           => fn (VectorPolyfill $s) => $s->sum(),
    'filter (>50%)' => fn (VectorPolyfill $s) => $s->filter(static fn (mixed $v): bool => $v > 50),
    'map (*2)'      => fn (VectorPolyfill $s) => $s->map(static fn (mixed $v): mixed => (is_int($v) ? $v : throw new \RuntimeException('Expected int')) * 2),
];

$backends = [
    'Ds\\Vector' => VectorPolyfill::BACKEND_VECTOR,
    'array'      => VectorPolyfill::BACKEND_ARRAY,
];

$padOp = max(array_map(strlen(...), array_keys($operations))) + 2;

foreach ($backends as $label => $backend) {
    echo "\n══════ {$label} backend ══════\n";

    gc_collect_cycles();

    $memBaseline = memory_get_usage(true);

    $series = VectorPolyfill::createForced([0], $backend);
    $series->remove(0);
    for ($i = 0; $i < N; $i++) {
        $series->append(random_int(0, 100));
    }

    $memSeriesReady = memory_get_usage(true);

    printf("  %-15s  %s\n", 'series ready', fmt($memSeriesReady - $memBaseline));

    foreach ($operations as $name => $op) {
        $memBefore = memory_get_peak_usage(false);
        $start = (float) hrtime(true);

        $op($series);

        $now = (float) hrtime(true);
        $elapsed = ($now - $start) / 1e6;
        $memDelta = memory_get_peak_usage(false) - $memBefore;

        printf(
            "  %-{$padOp}s  %8.3f ms   %s\n",
            $name,
            $elapsed,
            $memDelta >= 0 ? '+' . fmt($memDelta) : '-' . fmt(abs($memDelta)),
        );
    }

    $peak = memory_get_peak_usage(true);
    printf("\n  %-{$padOp}s  %s\n", 'peak (total)', fmt($peak - $memBaseline));
}
