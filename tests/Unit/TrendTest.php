<?php

use Vizra\EvalsUi\Support\Trend;

/**
 * Extract every coordinate pair from an SVG path, in order.
 *
 * @return array<int, array{0: float, 1: float}>
 */
function pathCoords(string $path): array
{
    preg_match_all('/(-?[\d.]+),(-?[\d.]+)/', $path, $matches, PREG_SET_ORDER);

    return array_map(fn ($m) => [(float) $m[1], (float) $m[2]], $matches);
}

it('returns null when there is nothing to plot', function () {
    expect(Trend::build([]))->toBeNull();
    expect(Trend::build([null, null]))->toBeNull();
});

it('draws a single run as a flat rule spanning the card', function () {
    $chart = Trend::build([0.8], height: 150);

    expect($chart)->not->toBeNull();

    // One cubic segment: a move plus three coordinate pairs.
    $coords = pathCoords($chart['line']);
    $ys = array_column($coords, 1);

    expect(array_unique($ys))->toHaveCount(1)
        ->and($chart['points'][0][0])->toBeLessThan($chart['lastX']);
});

it('passes exactly through every data point', function () {
    // A deliberately brutal series: a cliff, a recovery, and a plateau.
    $values = [0.60, 0.98, 0.97, 0.62, 0.97, 0.98];

    $chart = Trend::build($values, height: 150);

    // Each cubic segment ends on its data point, so every point in `points`
    // must appear verbatim in the path.
    foreach ($chart['points'] as $point) {
        expect($chart['line'])->toContain(sprintf('%.1f,%.1f', $point[0], $point[1]));
    }
});

it('never overshoots beyond the surrounding data points', function () {
    // The failure this guards against: a smoothing curve that dips below the
    // worst run or bulges above the best one, implying a score that never
    // happened. Sample the rendered bezier densely and check every point.
    $values = [0.60, 0.98, 0.97, 0.62, 0.97, 0.98];

    $chart = Trend::build($values, height: 150);
    $coords = pathCoords($chart['line']);

    $dataYs = array_column($chart['points'], 1);

    // Bezier control points are the only thing that can push a curve outside
    // its endpoints; if they stay inside the data's y-range, the curve does.
    foreach ($coords as [$x, $y]) {
        expect($y)->toBeGreaterThanOrEqual(min($dataYs) - 0.05)
            ->and($y)->toBeLessThanOrEqual(max($dataYs) + 0.05);
    }
});

it('keeps the endpoint marker inside the viewBox', function () {
    $chart = Trend::build([0.9, 0.95, 1.0], width: 620.0);

    // Radius 7 for the halo — the dot must not be clipped by the card edge.
    expect($chart['lastX'])->toBeLessThanOrEqual(620.0 - 7)
        ->and($chart['points'][0][0])->toBeGreaterThanOrEqual(7.0);
});

it('anchors the top of the scale at 100% so charts are comparable', function () {
    $tight = Trend::build([0.971, 0.978, 0.974], height: 150);
    $wide = Trend::build([0.30, 0.65, 0.98], height: 150);

    // A suite hovering at 97% must not fill the card the way a suite that
    // climbed from 30% does — that was the Sparkline behaviour this replaces.
    expect($tight['floor'])->toBeGreaterThan($wide['floor']);

    // Neither may draw above the plot area.
    foreach ([$tight, $wide] as $chart) {
        foreach ($chart['points'] as [, $y]) {
            expect($y)->toBeGreaterThanOrEqual(12.0);
        }
    }
});

it('places the baseline rule at the same scale as the line', function () {
    $values = [0.90, 0.95];
    $chart = Trend::build($values, baseline: 0.90, height: 150);

    // The baseline equals the first run, so the dashed rule must sit exactly
    // on that point — this is what makes "above or below?" readable at a glance.
    expect($chart['baselineY'])->toBe($chart['points'][0][1]);
});
