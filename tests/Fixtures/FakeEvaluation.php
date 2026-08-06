<?php

namespace Vizra\EvalsUi\Tests\Fixtures;

use Laravel\Ai\Responses\AgentResponse;
use Laravel\Ai\Responses\Data\Meta;
use Laravel\Ai\Responses\Data\Usage;
use Vizra\Evals\Dataset\Dataset;
use Vizra\Evals\Dataset\Row;
use Vizra\Evals\Evaluation;

/**
 * A fully offline evaluation: the closure target fabricates responses, so
 * runs execute with zero network even without SDK fakes.
 */
class FakeEvaluation extends Evaluation
{
    public int $samples = 2;

    public function target(): mixed
    {
        return fn (Row $row): AgentResponse => new AgentResponse(
            'inv-'.$row->index,
            'Refunds are accepted within 30 days.',
            new Usage(promptTokens: 100, completionTokens: 20),
            new Meta('openai', 'gpt-5'),
        );
    }

    public function dataset(): Dataset
    {
        return Dataset::fromArray([
            ['input' => 'What is your refund policy?', 'expected' => '30 days'],
            ['input' => 'Do you accept returns?', 'expected' => '30 days'],
        ]);
    }

    public function evaluate(Row $row, AgentResponse $response): void
    {
        $this->assertContains($row->expected());
    }
}
