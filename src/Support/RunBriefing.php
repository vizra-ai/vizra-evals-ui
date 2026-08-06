<?php

namespace Vizra\EvalsUi\Support;

use Illuminate\Support\Collection;
use Vizra\Evals\Models\EvalRowResult;
use Vizra\Evals\Models\EvalRun;

/**
 * A failed run, written as a prompt.
 *
 * The output of a failing eval already contains everything needed to fix the
 * agent — the input, what was expected, what the model actually said, which
 * tools it called and why the judge scored it the way it did. Without this it
 * is trapped behind a drill-down and has to be hand-copied a row at a time.
 *
 * This renders it as markdown to paste straight into an agent, get a suggested
 * change, and then re-run to find out whether the suggestion actually helped.
 * That last step is what makes it more than a convenience: everyone else's copy
 * button ends in a guess. Locally it is a shorter loop still — the agent is
 * already sitting in the repository the eval runs against.
 *
 * Three rules shape what comes out:
 *
 *  - Failures only. A 200-row run is unusable as context, and the passing rows
 *    are not the material anyone wants changed.
 *  - Framing first. Pasted cold with no other instructions, the reader has to
 *    know what this is and what a good answer looks like.
 *  - Capped, and honest about it. Silent truncation would have an agent reason
 *    confidently about a subset believing it had seen everything.
 *
 * Kept deliberately in step with the cloud's App\Support\RunBriefing: someone
 * moving between the two should get the same briefing, not a lesser one.
 */
class RunBriefing
{
    /**
     * Roughly 6k tokens — comfortably inside every current context window while
     * leaving room for the codebase the agent also needs to read.
     */
    public const BUDGET = 24000;

    /** Long responses are where the budget goes; this keeps one row from eating it. */
    private const FIELD_LIMIT = 1200;

    public function __construct(private readonly EvalRun $run) {}

    public function render(): string
    {
        $failing = $this->failingRows();

        if ($failing->isEmpty()) {
            return "# {$this->suiteName()}\n\nEvery row passed in this run, so there is nothing to fix.\n";
        }

        $samples = $this->worstSamplePerRow($failing->pluck('row_hash')->all());

        $out = $this->preamble($failing->count());
        $included = 0;

        foreach ($failing as $row) {
            $block = $this->row($row, $samples->get($row['row_hash'].'|'.$row['combo_key']));

            // Budget checked before appending, so the output never exceeds it
            // rather than overshooting on the last block.
            if (mb_strlen($out) + mb_strlen($block) > self::BUDGET && $included > 0) {
                break;
            }

            $out .= $block;
            $included++;
        }

        if ($included < $failing->count()) {
            $out .= "\n---\n\n> **Truncated.** Showing {$included} of {$failing->count()} failing rows, "
                ."worst first. The rest were left out to stay inside a usable context size.\n";
        }

        return $out;
    }

    /**
     * Failing rows from the run's pre-aggregated summary, worst first.
     *
     * @return Collection<int, array<string, mixed>>
     */
    private function failingRows(): Collection
    {
        return collect($this->run->summary['per_row'] ?? [])
            ->filter(fn (array $row) => $this->isFailing($row))
            ->sortBy(fn (array $row) => $row['score_mean'] ?? -1)
            ->values();
    }

    /**
     * The worst sample of each failing row, keyed by row_hash|combo_key.
     *
     * One query for the whole briefing, and the worst sample carries the most
     * signal — including every sample of every row is how the budget vanishes.
     *
     * @param  array<int, string>  $rowHashes
     * @return Collection<string, EvalRowResult>
     */
    private function worstSamplePerRow(array $rowHashes): Collection
    {
        if ($rowHashes === []) {
            return collect();
        }

        return $this->run->rowResults()
            ->whereIn('row_hash', $rowHashes)
            ->with('assertionResults')
            ->get()
            ->sortBy(fn (EvalRowResult $sample) => $sample->score ?? -1)
            ->groupBy(fn (EvalRowResult $sample) => $sample->row_hash.'|'.$sample->combo_key)
            ->map(fn (Collection $samples) => $samples->first());
    }

    private function preamble(int $failingCount): string
    {
        $score = $this->run->score === null ? 'n/a' : number_format((float) $this->run->score * 100, 1).'%';
        $total = count($this->run->summary['per_row'] ?? []);

        $md = "# Failing agent evaluation: {$this->suiteName()}\n\n";

        $md .= 'I run automated evaluations against an AI agent. The run below failed. '
            .'Each row is a test case: an input the agent received, what it was expected to do, and '
            .'what it actually produced. Some assertions are deterministic; others are an LLM judge '
            ."scoring the response against a written criterion, and its reasoning is included.\n\n";

        $md .= '**What I want:** work out why these are failing and propose specific changes — to the '
            ."agent's instructions, its tools, or the expectations themselves if you think a test is "
            ."wrong. Say which, and why. Do not rewrite the eval to make it pass.\n\n";

        $md .= "## The run\n\n";
        $md .= "- Suite: `{$this->run->suite}`\n";
        $md .= "- Score: {$score}";

        $baseline = EvalRun::baselineFor($this->run->suite);

        if ($baseline !== null && $baseline->id !== $this->run->id && $baseline->score !== null) {
            $md .= ' (baseline '.number_format((float) $baseline->score * 100, 1).'%)';
        }

        $md .= "\n- Failing rows: {$failingCount} of {$total}\n";

        if ($this->run->git_branch !== null) {
            $md .= "- Branch: `{$this->run->git_branch}`\n";
        }

        return $md."\n";
    }

    /** @param  array<string, mixed>  $row */
    private function row(array $row, ?EvalRowResult $sample): string
    {
        $score = $row['score_mean'] === null ? 'errored' : number_format((float) $row['score_mean'] * 100, 1).'%';

        $md = "\n---\n\n## Failing row: ".$this->headline((string) ($row['input_preview'] ?? 'untitled'))."\n\n";
        $md .= "Score {$score}.\n";

        if ($sample === null) {
            return $md."\nNo per-sample detail was reported for this row.\n";
        }

        if ($sample->input !== null) {
            $md .= "\n**Input**\n\n".$this->input($sample->input);
        }

        if ($sample->expected !== null) {
            $md .= "\n**Expected**\n\n".$this->fence($sample->expected);
        }

        // An errored sample has no response and no assertions to explain; the
        // exception is the whole story.
        if ($sample->error !== null) {
            return $md."\n**The agent errored**\n\n".$this->fence($sample->error);
        }

        if ($sample->response_text !== null) {
            $md .= "\n**What the agent actually said**\n\n".$this->fence($sample->response_text);
        }

        if (! empty($sample->tool_calls)) {
            $md .= "\n**Tool calls**\n\n".$this->fence(
                json_encode($sample->tool_calls, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE),
                'json'
            );
        }

        $failed = $sample->assertionResults->filter(fn ($assertion) => $assertion->status !== 'passed');

        if ($failed->isNotEmpty()) {
            $md .= "\n**Failed assertions**\n\n";

            foreach ($failed as $assertion) {
                $md .= "- `{$assertion->name}`";

                if ($assertion->score !== null) {
                    $md .= ' scored '.number_format((float) $assertion->score, 2);
                }

                $md .= "\n";

                if ($assertion->expected !== null && $assertion->expected !== '') {
                    $md .= '  - expected: '.$this->oneLine($assertion->expected)."\n";
                }

                if ($assertion->message !== null && $assertion->message !== '') {
                    $md .= '  - '.$this->oneLine($assertion->message)."\n";
                }

                // The single most useful line in the whole export: the judge
                // saying, in prose, what was wrong with the answer.
                if ($assertion->judge_reasoning !== null && $assertion->judge_reasoning !== '') {
                    $md .= '  - judge: '.$this->oneLine($assertion->judge_reasoning)."\n";
                }
            }
        }

        return $md;
    }

    /**
     * A multi-turn row stores its conversation as encoded messages, and
     * dumping that raw hands the agent a wall of JSON to parse before it can
     * read the thing that failed. Multi-turn rows are already the hardest ones
     * to reason about; a transcript is what a person would write out.
     */
    private function input(string $input): string
    {
        $turns = $this->transcript($input);

        if ($turns === null) {
            return $this->fence($input);
        }

        $lines = array_map(
            fn (array $turn) => $turn['role'].': '.$this->oneLine($turn['content']),
            $turns,
        );

        return "A conversation, oldest turn first:\n\n".$this->fence(implode("\n", $lines));
    }

    /**
     * The row's title.
     *
     * For a transcript that is the last thing the user said — the question the
     * agent got wrong. A heading of encoded JSON tells the reader nothing and
     * costs a line of context to say it.
     */
    private function headline(string $preview): string
    {
        $turns = $this->transcript($preview);

        if ($turns === null) {
            return $this->oneLine($preview);
        }

        $lastUser = collect($turns)->last(fn (array $turn) => $turn['role'] === 'user');

        return $this->oneLine($lastUser['content'] ?? $preview);
    }

    /**
     * Decode a multi-turn input, or null when it is not one.
     *
     * Anything that is not a list of {role, content} pairs is left alone:
     * guessing at an unfamiliar shape would be worse than showing what was
     * actually stored.
     *
     * @return array<int, array{role: string, content: string}>|null
     */
    private function transcript(string $value): ?array
    {
        $decoded = json_decode($value, true);

        if (! is_array($decoded) || $decoded === [] || ! array_is_list($decoded)) {
            return null;
        }

        $turns = [];

        foreach ($decoded as $message) {
            if (! is_array($message) || ! isset($message['role']) || ! array_key_exists('content', $message)) {
                return null;
            }

            $turns[] = [
                'role' => (string) $message['role'],
                'content' => is_string($message['content'])
                    ? $message['content']
                    : (string) json_encode($message['content'], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE),
            ];
        }

        return $turns;
    }

    private function suiteName(): string
    {
        return class_basename($this->run->suite);
    }

    private function fence(string $value, string $lang = ''): string
    {
        $value = $this->clamp($value);

        // A response containing a fence would end the block early and the rest
        // would read as instructions rather than data.
        $ticks = str_contains($value, '```') ? '````' : '```';

        return "{$ticks}{$lang}\n{$value}\n{$ticks}\n";
    }

    private function clamp(string $value): string
    {
        return mb_strlen($value) > self::FIELD_LIMIT
            ? mb_substr($value, 0, self::FIELD_LIMIT)."\n… truncated"
            : $value;
    }

    private function oneLine(string $value): string
    {
        return trim(preg_replace('/\s+/u', ' ', $this->clamp($value)) ?? $value);
    }

    /** @param  array<string, mixed>  $row */
    private function isFailing(array $row): bool
    {
        return ($row['score_mean'] ?? null) === null
            || ($row['errors'] ?? 0) > 0
            || (($row['pass_rate'] ?? 1.0) < 1.0)
            || (($row['passed'] ?? 0) < ($row['samples'] ?? 0));
    }
}
