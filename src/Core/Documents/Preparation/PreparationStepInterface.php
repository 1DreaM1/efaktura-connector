<?php

namespace DreaM1\EfakturaConnector\Core\Documents\Preparation;

use DreaM1\EfakturaConnector\Core\Documents\OutboundDocumentPayload;
use DreaM1\EfakturaConnector\Core\Exceptions\EFakturaException;

/**
 * One step of a PreparationPipeline: a single check, or a group of related checks, of an outbound payload.
 *
 * A step reports its outcome in the PreparationReportBuilder. A connector failure it throws is recorded by the
 * pipeline as the failure of every result of the step that has no outcome yet.
 *
 * @api
 */
interface PreparationStepInterface
{
    /**
     * Returns the stable result identifiers this step reports, in display order.
     *
     * @return string[]
     */
    public function ids(): array;

    /**
     * Runs the step and records its results in the report.
     *
     * @param  OutboundDocumentPayload  $payload Payload being prepared.
     * @param  PreparationReportBuilder $report  Builder receiving the results and the artifacts shared with later steps.
     * @throws EFakturaException        when the step cannot give an answer
     */
    public function run(OutboundDocumentPayload $payload, PreparationReportBuilder $report): void;
}
