<?php

namespace Vizra\EvalsUi\Tests\Fixtures;

use Vizra\Evals\Models\EvalRowResult;
use Vizra\Evals\Models\EvalRun;

/**
 * Seeds EvalRun graphs whose summary json matches the exact shape the core's
 * RunResult::aggregate() writes, so UI components read realistic data.
 */
class Seed
{
    /**
     * @param  array<int, array{input?: string, pass_rate?: float, score_mean?: ?float, errors?: int, combo_key?: string}>  $rows
     */
    public static function completedRun(
        string $suite = 'App\\Evals\\SupportQuality',
        array $rows = [],
        int $samples = 2,
        array $attributes = [],
    ): EvalRun {
        $rows = $rows ?: [
            ['input' => 'What is your refund policy?', 'pass_rate' => 1.0, 'score_mean' => 0.95],
            ['input' => 'Do you ship to France?', 'pass_rate' => 0.5, 'score_mean' => 0.6],
        ];

        $perRow = [];
        $rowScores = [];
        $rowPassRates = [];
        $totalErrors = 0;

        foreach ($rows as $index => $row) {
            $hash = hash('sha256', $row['input'] ?? "row {$index}");
            $comboKey = $row['combo_key'] ?? '-';
            $errors = $row['errors'] ?? 0;
            $passRate = $row['pass_rate'] ?? 1.0;
            $scoreMean = array_key_exists('score_mean', $row) ? $row['score_mean'] : 0.9;

            $perRow[$hash.'|'.$comboKey] = [
                'row_hash' => $hash,
                'combo_key' => $comboKey,
                'row_index' => $index,
                'input_preview' => $row['input'] ?? "row {$index}",
                'samples' => $samples,
                'passed' => (int) round($passRate * $samples),
                'errors' => $errors,
                'cost' => 0.002 * $samples,
                'pass_rate' => $passRate,
                'score_mean' => $scoreMean,
                'score_stddev' => 0.05,
            ];

            $totalErrors += $errors;

            if ($scoreMean !== null) {
                $rowScores[] = $scoreMean;
            }

            $rowPassRates[] = $passRate;
        }

        $scoreMean = $rowScores === [] ? null : round(array_sum($rowScores) / count($rowScores), 4);
        $passRate = round(array_sum($rowPassRates) / count($rowPassRates), 4);

        $run = EvalRun::create([
            'suite' => $suite,
            'name' => class_basename($suite),
            'status' => EvalRun::STATUS_COMPLETED,
            'git_sha' => str_repeat('a', 40),
            'git_branch' => 'main',
            'git_dirty' => false,
            'config' => [
                'samples' => $samples,
                'concurrency' => 1,
                'planned_rows' => count($rows),
                'planned_samples' => count($rows) * $samples,
                'across' => [],
                'dry_run' => false,
            ],
            'summary' => [
                'score_mean' => $scoreMean,
                'score_stddev' => 0.02,
                'pass_rate' => $passRate,
                'rows' => count($rows),
                'samples' => count($rows) * $samples,
                'errors' => $totalErrors,
                'total_cost' => 0.02,
                'judge_cost' => 0.008,
                'duration_ms' => 21500,
                'per_row' => $perRow,
                'per_combo' => collect($perRow)
                    ->groupBy('combo_key')
                    ->map(fn ($group, $key) => [
                        'combo_key' => $key,
                        'rows' => $group->count(),
                        'pass_rate' => round($group->avg('pass_rate'), 4),
                        'score_mean' => round($group->avg('score_mean'), 4),
                        'score_stddev' => 0.02,
                    ])->values()->all(),
            ],
            'score' => $scoreMean,
            'pass_rate' => $passRate,
            'total_rows' => count($rows),
            'total_samples' => count($rows) * $samples,
            'error_count' => $totalErrors,
            'total_cost' => 0.02,
            'judge_cost' => 0.008,
            'started_at' => now()->subMinute(),
            'finished_at' => now(),
            ...$attributes,
        ]);

        foreach ($rows as $index => $row) {
            $hash = hash('sha256', $row['input'] ?? "row {$index}");
            $comboKey = $row['combo_key'] ?? '-';
            $passRate = $row['pass_rate'] ?? 1.0;
            $passing = (int) round($passRate * $samples);

            for ($sample = 0; $sample < $samples; $sample++) {
                $passed = $sample < $passing;

                $rowResult = EvalRowResult::create([
                    'run_id' => $run->id,
                    'row_hash' => $hash,
                    'row_index' => $index,
                    'sample_index' => $sample,
                    'combo_key' => $comboKey,
                    'input' => $row['input'] ?? "row {$index}",
                    'expected' => '30 days',
                    'status' => $passed ? EvalRowResult::STATUS_PASSED : EvalRowResult::STATUS_FAILED,
                    'score' => $passed ? 1.0 : 0.2,
                    'response_text' => $passed
                        ? 'Refunds are accepted within 30 days of purchase.'
                        : 'Sorry, I am not able to help with that.',
                    'tool_calls' => [['id' => 'call_1', 'name' => 'lookup_policy', 'arguments' => ['topic' => 'refunds']]],
                    'usage' => ['prompt_tokens' => 100, 'completion_tokens' => 20],
                    'finish_reason' => 'stop',
                    'cost' => 0.002,
                    'duration_ms' => 800 + $sample,
                    'created_at' => now(),
                ]);

                $rowResult->assertionResults()->createMany([
                    [
                        'name' => 'contains',
                        'type' => 'deterministic',
                        'status' => $passed ? 'passed' : 'failed',
                        'score' => $passed ? 1.0 : 0.0,
                        'weight' => 1.0,
                        'is_gate' => false,
                        'expected' => '30 days',
                        'actual' => $passed ? 'Refunds are accepted within 30 days.' : 'Sorry, I am not able to help.',
                        'message' => $passed ? '' : 'Response does not contain "30 days".',
                        'created_at' => now(),
                    ],
                    [
                        'name' => 'judge:quality',
                        'type' => 'judge',
                        'status' => $passed ? 'passed' : 'failed',
                        'score' => $passed ? 0.9 : 0.3,
                        'weight' => 1.0,
                        'is_gate' => false,
                        'expected' => '>= 7/10',
                        'actual' => $passed ? '9/10' : '3/10',
                        'message' => '',
                        'judge_reasoning' => $passed
                            ? 'Accurately states the documented 30-day policy.'
                            : 'Refuses to answer a question the policy covers.',
                        'created_at' => now(),
                    ],
                ]);
            }
        }

        return $run->refresh();
    }

    public static function runningRun(string $suite = 'App\\Evals\\SupportQuality', array $attributes = []): EvalRun
    {
        return EvalRun::create([
            'suite' => $suite,
            'name' => class_basename($suite),
            'status' => EvalRun::STATUS_RUNNING,
            'config' => ['samples' => 2, 'planned_rows' => 3, 'planned_samples' => 6],
            'started_at' => now()->subSeconds(30),
            ...$attributes,
        ]);
    }
}
