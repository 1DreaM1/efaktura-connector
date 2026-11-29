<?php

namespace DreaM1\EfakturaConnector\Tests\Support\Preparation;

use DreaM1\EfakturaConnector\Core\Documents\OutboundDocumentPayload;
use DreaM1\EfakturaConnector\Core\Documents\Preparation\PreparationReportBuilder;
use DreaM1\EfakturaConnector\Core\Documents\Preparation\PreparationStepInterface;
use DreaM1\EfakturaConnector\Core\Documents\Preparation\PreparationStepResult;
use DreaM1\EfakturaConnector\Core\Exceptions\EFakturaException;

/** Step that passes every result it owns, or throws the configured failure. */
class RecordingStep implements PreparationStepInterface
{
    /** @var string[] */
    private array $ids;
    private ?EFakturaException $failure;

    /**
     * Creates the step.
     *
     * @param string[]               $ids     Result identifiers the step owns.
     * @param EFakturaException|null $failure Failure to throw instead of passing.
     */
    public function __construct(array $ids, ?EFakturaException $failure = null)
    {
        $this->ids     = $ids;
        $this->failure = $failure;
    }

    /**
     * Returns the owned result identifiers.
     *
     * @return string[]
     */
    public function ids(): array
    {
        return $this->ids;
    }

    /**
     * Passes every owned result, or throws the configured failure.
     *
     * @param  OutboundDocumentPayload  $payload Payload being prepared.
     * @param  PreparationReportBuilder $report  Builder receiving the results.
     * @return void
     */
    public function run(OutboundDocumentPayload $payload, PreparationReportBuilder $report): void
    {
        if ($this->failure !== null) {
            throw $this->failure;
        }

        foreach ($this->ids as $id) {
            $report->record(PreparationStepResult::passed($id));
        }
    }
}
