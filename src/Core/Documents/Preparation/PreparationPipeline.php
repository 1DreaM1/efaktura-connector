<?php

namespace DreaM1\EfakturaConnector\Core\Documents\Preparation;

use DreaM1\EfakturaConnector\Core\Documents\OutboundDocumentPayload;
use DreaM1\EfakturaConnector\Core\Exceptions\EFakturaException;
use DreaM1\EfakturaConnector\Support\Exceptions\InvalidInputException;
use DreaM1\EfakturaConnector\Support\Exceptions\InvariantViolationException;

/**
 * Runs the checks of an outbound payload in order and returns one combined report.
 *
 * Steps are arranged in groups. Steps of one group run independently of each other; a group runs only when no
 * earlier group has a failed result, otherwise its results are skipped with REASON_BLOCKED. The pipeline is explicit:
 * the sending adapters never run it.
 *
 * @api
 */
final class PreparationPipeline
{
    /** @var PreparationStepInterface[][] */
    private array $groups = [];

    /**
     * Creates a pipeline from ordered groups of steps.
     *
     * @param  iterable<iterable<PreparationStepInterface>> $groups Groups of steps in execution order.
     * @throws InvalidInputException                        when there is no group, a group is empty, a step is
     *                                                      invalid or result identifiers are blank or repeat
     */
    public function __construct(iterable $groups)
    {
        foreach ($groups as $group) {
            $steps = [];

            foreach ($group as $step) {
                if (! $step instanceof PreparationStepInterface) {
                    throw new InvalidInputException(
                        'Preparation pipeline steps must implement PreparationStepInterface.'
                    );
                }

                $steps[] = $step;
            }

            if ($steps === []) {
                throw new InvalidInputException('Preparation pipeline groups must contain at least one step.');
            }

            $this->groups[] = $steps;
        }

        if ($this->groups === []) {
            throw new InvalidInputException('Preparation pipeline must contain at least one group.');
        }

        // Rejects blank and repeated result identifiers once, at construction.
        new PreparationReportBuilder($this->ids());
    }

    /**
     * Runs every step that is not blocked and returns the combined report.
     *
     * @param  OutboundDocumentPayload $payload Payload to check.
     * @return PreparationReport
     */
    public function run(OutboundDocumentPayload $payload): PreparationReport
    {
        $report = new PreparationReportBuilder($this->ids());

        $blocked = false;

        foreach ($this->groups as $group) {
            foreach ($group as $step) {
                if ($blocked) {
                    $this->complete($step, $report, static function (string $id): PreparationStepResult {
                        return PreparationStepResult::skipped($id, PreparationStepResult::REASON_BLOCKED);
                    });

                    continue;
                }

                try {
                    $step->run($payload, $report);
                } catch (EFakturaException $exception) {
                    // The failure belongs to every result of the step that has not been answered yet.
                    $this->complete($step, $report, static function (string $id) use ($exception): PreparationStepResult {
                        return PreparationStepResult::failed($id, $exception);
                    });
                }

                $this->assertAnswered($step, $report);
            }

            // Skipped and passed groups let the next one run; only a failure blocks it.
            $blocked = $blocked || $report->hasFailure();
        }

        return $report->build();
    }

    /** @return string[] */
    private function ids(): array
    {
        $parts = [];

        foreach ($this->groups as $group) {
            foreach ($group as $step) {
                $parts[] = $step->ids();
            }
        }

        return array_merge([], ...$parts);
    }

    /**
     * Gives every result of the step that has no outcome yet the outcome built by $outcome.
     *
     * @param callable(string): PreparationStepResult $outcome
     */
    private function complete(PreparationStepInterface $step, PreparationReportBuilder $report, callable $outcome): void
    {
        foreach ($step->ids() as $id) {
            $result = $report->result($id);

            if ($result !== null && $result->status() === PreparationStepResult::PENDING) {
                $report->record($outcome($id));
            }
        }
    }

    private function assertAnswered(PreparationStepInterface $step, PreparationReportBuilder $report): void
    {
        foreach ($step->ids() as $id) {
            $result = $report->result($id);

            if ($result !== null && $result->status() === PreparationStepResult::PENDING) {
                throw new InvariantViolationException('A preparation step finished without reporting every result.');
            }
        }
    }
}
