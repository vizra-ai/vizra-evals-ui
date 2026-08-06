<?php

namespace Vizra\EvalsUi\Support;

/**
 * The hero trend chart: a smoothed area path over a suite's score history.
 *
 * This is deliberately not Sparkline. Sparkline normalises to the series' own
 * min and max, which is right for a thumbnail — it maximises the visible
 * wiggle in 120px. It is wrong for the chart a page is built around, because
 * a suite sitting between 97.1% and 97.9% renders as a mountain range, and a
 * suite that genuinely fell off a cliff renders identically.
 *
 * Here the domain is anchored: the top is always 100%, and the floor snaps
 * down to a 5% step below the worst point in view. Height therefore means
 * quality, the same way on every suite, and two charts can be compared by eye.
 */
class Trend
{
    /**
     * @param  array<int, float|int|null>  $values  oldest first
     * @return array{line: string, area: string, points: array<int, array{0: float, 1: float}>, baselineY: float|null, lastX: float, lastY: float, floor: float, width: float, height: float}|null
     */
    public static function build(
        array $values,
        ?float $baseline = null,
        float $width = 620,
        float $height = 150,
        float $padTop = 12,
        float $padBottom = 18,
        float $padX = 9,
    ): ?array {
        $known = array_values(array_filter($values, fn ($value) => $value !== null));

        if ($known === []) {
            return null;
        }

        $floor = self::floorFor($known, $baseline);
        $span = max(1e-6, 1.0 - $floor);

        $plotHeight = $height - $padTop - $padBottom;
        $y = fn (float $value) => $padTop + (1 - (min(1.0, max($floor, $value)) - $floor) / $span) * $plotHeight;

        // padX keeps the endpoint dot inside the viewBox; without it the marker
        // for the most recent run — the one people look at first — is clipped
        // in half by the card edge.
        $left = $padX;
        $right = $width - $padX;

        $count = count($known);
        $stepX = $count > 1 ? (($right - $left) / ($count - 1)) : 0.0;

        $points = [];

        foreach ($known as $i => $value) {
            $points[] = [$count > 1 ? $left + $i * $stepX : $width / 2, $y((float) $value)];
        }

        // A single run has no line to draw; render it as a flat rule so the
        // card is never empty, and so the endpoint dot still lands correctly.
        if ($count === 1) {
            $points = [[$left, $points[0][1]], [$right, $points[0][1]]];
        }

        $line = self::smooth($points);
        $last = end($points);
        $baseY = $height - $padBottom;

        return [
            'line' => $line,
            'area' => $line.sprintf(' L%.1f,%.1f L%.1f,%.1f Z', $right, $baseY, $left, $baseY),
            // Every run gets a mark. Without them a smooth curve hides how
            // many runs it spans, and "6 runs" in the caption is unverifiable.
            'points' => array_map(fn ($p) => [round($p[0], 1), round($p[1], 1)], $points),
            'baselineY' => $baseline === null ? null : round($y($baseline), 1),
            'lastX' => round($last[0], 1),
            'lastY' => round($last[1], 1),
            'floor' => $floor,
            'width' => $width,
            'height' => $height,
        ];
    }

    /**
     * Snap the floor to a 5% step below the worst value in view, so the axis
     * doesn't jitter between renders as runs come and go.
     *
     * @param  array<int, float|int>  $known
     */
    private static function floorFor(array $known, ?float $baseline): float
    {
        $lowest = min($known);

        if ($baseline !== null) {
            $lowest = min($lowest, $baseline);
        }

        $floor = floor(($lowest - 0.02) * 20) / 20;

        // Never show less than a 10-point band, or a flat series fills the card.
        return max(0.0, min($floor, 0.9));
    }

    /**
     * Fritsch–Carlson monotone cubic interpolation.
     *
     * The obvious cheap smoothing — quadratic through the midpoints between
     * data points — is wrong here, for two reasons that matter in an eval
     * chart specifically:
     *
     *   1. The curve does not pass through the data. A run that scored 62%
     *      renders at wherever the midpoints put it, so the line is not a
     *      record of what happened.
     *   2. It rounds off sharp transitions. A 35-point collapse between two
     *      consecutive runs — the single most important thing a trend can
     *      show — reads as a gentle valley.
     *
     * Monotone cubic passes through every point exactly, and is constructed so
     * it cannot overshoot between them: the curve never implies a score higher
     * than any run actually achieved, or lower. Sharp drops stay sharp; smooth
     * stretches stay soft.
     *
     * @param  array<int, array{0: float, 1: float}>  $points
     */
    private static function smooth(array $points): string
    {
        $n = count($points);
        $path = sprintf('M%.1f,%.1f', $points[0][0], $points[0][1]);

        if ($n < 2) {
            return $path;
        }

        // Secant slopes between consecutive points.
        $slopes = [];

        for ($i = 0; $i < $n - 1; $i++) {
            $dx = $points[$i + 1][0] - $points[$i][0];
            $slopes[$i] = $dx == 0.0 ? 0.0 : ($points[$i + 1][1] - $points[$i][1]) / $dx;
        }

        // Tangents: average of adjacent secants, endpoints take the secant itself.
        $tangents = [$slopes[0]];

        for ($i = 1; $i < $n - 1; $i++) {
            $tangents[$i] = ($slopes[$i - 1] * $slopes[$i] <= 0.0)
                ? 0.0                                        // a local extreme — flatten, don't overshoot
                : ($slopes[$i - 1] + $slopes[$i]) / 2;
        }

        $tangents[$n - 1] = $slopes[$n - 2];

        // Fritsch–Carlson limiter: keep each tangent inside the circle of
        // radius 3 around the secant, which is what guarantees monotonicity.
        for ($i = 0; $i < $n - 1; $i++) {
            if ($slopes[$i] == 0.0) {
                $tangents[$i] = 0.0;
                $tangents[$i + 1] = 0.0;

                continue;
            }

            $alpha = $tangents[$i] / $slopes[$i];
            $beta = $tangents[$i + 1] / $slopes[$i];
            $magnitude = $alpha ** 2 + $beta ** 2;

            if ($magnitude > 9.0) {
                $tau = 3.0 / sqrt($magnitude);
                $tangents[$i] = $tau * $alpha * $slopes[$i];
                $tangents[$i + 1] = $tau * $beta * $slopes[$i];
            }
        }

        for ($i = 0; $i < $n - 1; $i++) {
            $dx = ($points[$i + 1][0] - $points[$i][0]) / 3;

            $path .= sprintf(
                ' C%.1f,%.1f %.1f,%.1f %.1f,%.1f',
                $points[$i][0] + $dx,
                $points[$i][1] + $tangents[$i] * $dx,
                $points[$i + 1][0] - $dx,
                $points[$i + 1][1] - $tangents[$i + 1] * $dx,
                $points[$i + 1][0],
                $points[$i + 1][1],
            );
        }

        return $path;
    }
}
