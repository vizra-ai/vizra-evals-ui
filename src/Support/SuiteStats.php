<?php

namespace Vizra\EvalsUi\Support;

use Illuminate\Support\Collection;
use Vizra\Evals\Models\EvalRun;
use Vizra\Evals\Run\Discovery;

/**
 * Aggregate queries behind the dashboard's suites overview. Three queries
 * total regardless of suite count, and none of them touch the (potentially
 * huge) summary json column.
 */
class SuiteStats
{
    public const RECENT_RUN_LIMIT = 20;

    /**
     * @return Collection<int, array{
     *     suite: string, runs: int, last_run_at: ?string,
     *     latest: ?EvalRun, baseline_id: ?string, scores: array<int, float|null>, registered: bool
     * }>
     */
    public static function overview(): Collection
    {
        $registered = Discovery::all();

        $aggregates = EvalRun::query()
            ->selectRaw('suite, count(*) as runs, max(created_at) as last_run_at')
            ->groupBy('suite')
            ->get()
            ->keyBy('suite');

        $suites = collect($registered)
            ->merge($aggregates->keys())
            ->unique()
            ->reject(fn (string $suite) => str_starts_with($suite, 'calibration:'))
            ->values();

        // Recent completed runs for every suite in one query, reduced in PHP —
        // portable across sqlite/mysql/pgsql, no window functions.
        $recent = EvalRun::query()
            ->whereIn('suite', $suites)
            ->where('status', EvalRun::STATUS_COMPLETED)
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->limit(self::RECENT_RUN_LIMIT * max(1, $suites->count()))
            ->get(['id', 'suite', 'status', 'score', 'pass_rate', 'error_count', 'total_cost', 'is_baseline', 'created_at', 'finished_at'])
            ->groupBy('suite');

        $baselines = EvalRun::query()
            ->whereIn('suite', $suites)
            ->where('is_baseline', true)
            ->get(['id', 'suite', 'score'])
            ->keyBy('suite');

        return $suites->map(function (string $suite) use ($aggregates, $recent, $baselines, $registered) {
            /** @var Collection<int, EvalRun> $runs */
            $runs = $recent->get($suite, collect())->take(self::RECENT_RUN_LIMIT);

            return [
                'suite' => $suite,
                'runs' => (int) ($aggregates[$suite]->runs ?? 0),
                'last_run_at' => $aggregates[$suite]->last_run_at ?? null,
                'latest' => $runs->first(),
                'baseline_id' => $baselines[$suite]->id ?? null,
                'baseline_score' => isset($baselines[$suite]) && $baselines[$suite]->score !== null
                    ? (float) $baselines[$suite]->score
                    : null,
                'scores' => $runs->reverse()->pluck('score')->map(fn ($score) => $score === null ? null : (float) $score)->values()->all(),
                'registered' => in_array($suite, $registered, true),
            ];
        });
    }

    /**
     * The most recent runs across every suite, newest first.
     *
     * Unlike overview(), this includes failed and errored runs: the reason to
     * look at this list is usually that something went wrong, and filtering
     * those out would hide exactly that.
     *
     * Calibration runs are excluded, the same way overview() excludes them.
     * They are measurements of the judge rather than of an agent, they carry no
     * score, and left in they appear here as a scoreless row named after the
     * judge class — which reads like a broken suite.
     *
     * @return Collection<int, EvalRun>
     */
    public static function recentRuns(int $limit = 8): Collection
    {
        return EvalRun::query()
            ->where('suite', 'not like', 'calibration:%')
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->limit($limit)
            // Explicit columns: `summary` is a potentially huge json blob and
            // no list screen has any use for it.
            ->get(['id', 'suite', 'status', 'score', 'pass_rate', 'is_baseline', 'created_at']);
    }

    /**
     * The latest run per suite regardless of status, keyed by suite.
     *
     * overview() deliberately looks only at completed runs, because a trend
     * line of failures means nothing. Triage needs the opposite: a suite whose
     * last run errored is the first thing you want to know about.
     *
     * @param  Collection<int, string>|array<int, string>  $suites
     * @return Collection<string, EvalRun>
     */
    public static function latestRunPerSuite(iterable $suites): Collection
    {
        $suites = collect($suites);

        if ($suites->isEmpty()) {
            return collect();
        }

        // One query, reduced in PHP — no window functions, so this stays
        // portable across sqlite, mysql and pgsql.
        return EvalRun::query()
            ->whereIn('suite', $suites)
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->limit(self::RECENT_RUN_LIMIT * max(1, $suites->count()))
            ->get(['id', 'suite', 'status', 'score', 'pass_rate', 'is_baseline', 'created_at'])
            ->unique('suite')
            ->keyBy('suite');
    }

    /**
     * Recent completed scores for one suite, oldest first.
     *
     * @return array<int, float|null>
     */
    public static function scoreTrend(string $suite, int $limit = 30): array
    {
        return EvalRun::query()
            ->where('suite', $suite)
            ->where('status', EvalRun::STATUS_COMPLETED)
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->limit($limit)
            ->pluck('score')
            ->reverse()
            ->map(fn ($score) => $score === null ? null : (float) $score)
            ->values()
            ->all();
    }
}
