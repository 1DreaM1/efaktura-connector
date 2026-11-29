<?php

namespace DreaM1\EfakturaConnector\Core\Documents\Preparation;

use DreaM1\EfakturaConnector\Core\Contracts\ProviderDocumentValidationCheckInterface;
use DreaM1\EfakturaConnector\Core\Documents\OutboundDocumentPayload;
use DreaM1\EfakturaConnector\Core\Documents\ValidateDocumentRequest;

/**
 * Validates the payload at the provider as its sender.
 *
 * @api
 */
final class ProviderValidationStep implements PreparationStepInterface
{
    public const ID = 'provider';

    private ProviderDocumentValidationCheckInterface $check;

    /**
     * Creates the step.
     *
     * @param ProviderDocumentValidationCheckInterface $check Remote document validation.
     */
    public function __construct(ProviderDocumentValidationCheckInterface $check)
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
        $this->check->check(new ValidateDocumentRequest($payload->sender(), $payload));
        $report->record(PreparationStepResult::passed(self::ID));
    }
}
