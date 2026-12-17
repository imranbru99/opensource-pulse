<?php

declare(strict_types=1);

namespace App\Domain\Metrics\Services;

final class PercentileMath
{
    /**
     * Computes R-7 linearly interpolated percentile ($p in [0, 1]).
     *
     * @param  list<float|int>  $values
     */
    public static function percentile(array $values, float $p): ?float
    {
        $count = count($values);
        if ($count === 0) {
            return null;
        }

        $sorted = array_map(static fn (float|int $v): float => (float) $v, $values);
        sort($sorted, SORT_NUMERIC);

        if ($count === 1) {
            return round($sorted[0], 4);
        }

        $index = ($count - 1) * $p;
        $lower = (int) floor($index);
        $upper = (int) ceil($index);

        if ($lower === $upper) {
            return round($sorted[$lower], 4);
        }

        $weight = $index - $lower;

        return round($sorted[$lower] + ($sorted[$upper] - $sorted[$lower]) * $weight, 4);
    }

    /** @param list<float|int> $values */
    public static function median(array $values): ?float
    {
        return self::percentile($values, 0.5);
    }

    /** @param list<float|int> $values */
    public static function p75(array $values): ?float
    {
        return self::percentile($values, 0.75);
    }

    /**
     * Robust dispersion: IQR / median for release cadence variance.
     *
     * @param  list<float|int>  $values
     */
    public static function iqrOverMedian(array $values): ?float
    {
        if (count($values) < 2) {
            return null;
        }

        $median = self::median($values);
        $q1 = self::percentile($values, 0.25);
        $q3 = self::percentile($values, 0.75);

        if ($median === null || $q1 === null || $q3 === null || $median <= 0.0) {
            return null;
        }

        return round(($q3 - $q1) / $median, 4);
    }

    /**
     * Piecewise linear interpolation over sorted anchors [[x0, y0], [x1, y1], ...].
     *
     * @param  list<array{0: float|int, 1: float|int}>  $anchors
     */
    public static function piecewiseNormalize(float $value, array $anchors): float
    {
        $count = count($anchors);
        if ($count === 0) {
            return 0.0;
        }

        // Handle descending x anchors gracefully by normalizing to ascending x
        $ascending = $anchors;
        usort($ascending, static fn (array $a, array $b): int => $a[0] <=> $b[0]);

        if ($value <= (float) $ascending[0][0]) {
            return round((float) $ascending[0][1], 2);
        }

        $last = $ascending[$count - 1];
        if ($value >= (float) $last[0]) {
            return round((float) $last[1], 2);
        }

        for ($i = 0; $i < $count - 1; $i++) {
            $x0 = (float) $ascending[$i][0];
            $y0 = (float) $ascending[$i][1];
            $x1 = (float) $ascending[$i + 1][0];
            $y1 = (float) $ascending[$i + 1][1];

            if ($value >= $x0 && $value <= $x1) {
                if ($x1 === $x0) {
                    return round($y1, 2);
                }

                $ratio = ($value - $x0) / ($x1 - $x0);

                return round($y0 + ($y1 - $y0) * $ratio, 2);
            }
        }

        return round((float) $last[1], 2);
    }
}
