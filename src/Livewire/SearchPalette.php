<?php

namespace Vizra\EvalsUi\Livewire;

use Illuminate\Contracts\View\View;
use Livewire\Component;
use Vizra\Evals\Models\EvalRun;
use Vizra\EvalsUi\Support\SuiteSlug;
use Vizra\EvalsUi\Support\SuiteStats;

/**
 * ⌘K — jump to a suite or a run.
 *
 * Livewire rather than a JSON endpoint. Vizra Cloud fetches its results because
 * its palette is Alpine talking to an API; here the whole dashboard is already
 * Livewire, so a component needs no new route, no new controller, and nothing
 * extra to authorise. It inherits the gate the layout is already behind.
 *
 * The list screens keep their *filters* — a status dropdown shows a subset you
 * could not name — but their free-text boxes went when this arrived. Finding a
 * thing you can name is this control's job, and two fields for one job leaves
 * people wondering which they were meant to use.
 */
class SearchPalette extends Component
{
    /** Enough to fill the palette without turning it into a report. */
    private const PER_KIND = 6;

    public string $q = '';

    /**
     * Suites and runs matching the query, suites first.
     *
     * Suites lead because a suite is a place you go to and a run is a thing that
     * happened, and the former is more often what someone is reaching for.
     *
     * @return array<int, array{kind: string, title: string, detail: string, url: string}>
     */
    public function results(): array
    {
        $term = trim($this->q);

        // One character matches most of the database and tells you nothing.
        if (mb_strlen($term) < 2) {
            return [];
        }

        $needle = mb_strtolower($term);

        $suites = collect(SuiteStats::overview())
            ->filter(fn (array $row) => str_contains(mb_strtolower($row['suite']), $needle))
            ->take(self::PER_KIND)
            ->map(fn (array $row) => [
                'kind' => 'suite',
                'title' => class_basename($row['suite']),
                'detail' => $row['runs'].' '.str($row['runs'] === 1 ? 'run' : 'runs'),
                'url' => route('evals-ui.suites.show', SuiteSlug::encode($row['suite'])),
            ])
            ->values();

        /*
         * Runs match on their id or on the suite they belong to. The id people
         * can actually see is the last eight characters — every table prints
         * that — so a suffix has to match, which a contains-search gives free.
         *
         * Escaped with an explicit ESCAPE clause, and not with a backslash:
         * MySQL treats backslash as LIKE's escape by default while SQLite has
         * none, and `ESCAPE '\'` is itself a syntax error on MySQL. `!` means
         * the same thing in both.
         */
        $like = '%'.str_replace(['!', '%', '_'], ['!!', '!%', '!_'], $term).'%';

        $runs = EvalRun::query()
            ->where('suite', 'not like', 'calibration:%')
            ->where(fn ($query) => $query
                ->whereRaw("id LIKE ? ESCAPE '!'", [$like])
                ->orWhereRaw("suite LIKE ? ESCAPE '!'", [$like]))
            ->orderByDesc('created_at')
            ->limit(self::PER_KIND)
            ->get()
            ->map(fn (EvalRun $run) => [
                'kind' => 'run',
                'title' => substr($run->id, -8),
                'detail' => trim(class_basename($run->suite)
                    .($run->score === null ? '' : ' · '.number_format($run->score * 100, 1).'%')),
                'url' => route('evals-ui.runs.show', $run->id),
            ])
            ->values();

        return $suites->concat($runs)->all();
    }

    public function render(): View
    {
        return view('evals-ui::livewire.search-palette', [
            'results' => $this->results(),
        ]);
    }
}
