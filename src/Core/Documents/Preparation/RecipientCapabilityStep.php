<?php

namespace DreaM1\EfakturaConnector\Core\Documents\Preparation;

use DreaM1\EfakturaConnector\Core\Contracts\RecipientCapabilityCheckInterface;
use DreaM1\EfakturaConnector\Core\Documents\OutboundDocumentPayload;

/**
 * Checks through Discovery that the recipient accepts the document type and process of the payload.
 *
 * @api
 */
final class RecipientCapabilityStep implements PreparationStepInterface
{
    public const ID = 'recipient';

    private RecipientCapabilityCheckInterface $check;

    /**
     * Creates the step.
     *
     * @param RecipientCapabilityCheckInterface $check Recipient capability check.
     */
    public function __construct(RecipientCapabilityCheckInterface $check)
    {
        $this->check = $check;
    }

    /**
     * Returns the result identifier.
     *
     * @return string[]
     */
    public function ids(): array
    {
        return [self::ID];
    }

    /**
     * Runs the check; a failure is recorded by the pipeline.
     *
     * @param  OutboundDocumentPayload  $payload Payload being prepared.
     * @param  PreparationReportBuilder $report  Builder receiving the result.
     * @return void
     */
    public function run(OutboundDocumentPayload $payload, PreparationReportBuilder $report): void
    {
        $this->check->check($payload);
        $report->record(PreparationStepResult::passed(self::ID));
    }
}
