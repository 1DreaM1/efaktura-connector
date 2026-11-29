<?php

namespace DreaM1\EfakturaConnector\Core\Documents\Preparation;

use DreaM1\EfakturaConnector\Core\Contracts\LocalUblValidationInterface;
use DreaM1\EfakturaConnector\Core\Documents\OutboundDocumentPayload;
use DreaM1\EfakturaConnector\Core\Exceptions\ConfigurationException;
use DreaM1\EfakturaConnector\Support\Exceptions\InvalidInputException;
use DreaM1\EfakturaConnector\Support\Exceptions\InvariantViolationException;

/**
 * Runs the local UBL validation pipeline and reports each of its stages as one result.
 *
 * It needs the XML loaded by ReadUblDocumentStep in an earlier group.
 *
 * @api
 */
final class LocalUblValidationStep implements PreparationStepInterface
{
    /** Stage identifiers of the default local validation pipeline. */
    public const DEFAULT_IDS = ['schema', 'peppol_billing_header', 'peppol_schematron'];

    private LocalUblValidationInterface $validator;

    /** @var string[] */
    private array $ids;
    private bool $enabled;

    /**
     * Creates the step.
     *
     * @param  LocalUblValidationInterface $validator Local validation.
     * @param  string[]                    $ids       Identifiers of the validator's stages; results of other stages are ignored.
     * @param  bool                        $enabled   When false the results are skipped with REASON_DISABLED.
     * @throws InvalidInputException       when no identifier is given
     */
    public function __construct(
        LocalUblValidationInterface $validator,
        array $ids = self::DEFAULT_IDS,
        bool $enabled = true
    ) {
        if ($ids === []) {
            throw new InvalidInputException('Local validation step needs at least one stage identifier.');
        }

        $this->validator = $validator;
        $this->ids       = array_values($ids);
        $this->enabled   = $enabled;
    }

    /**
     * Returns the identifiers of the stages this step reports.
     *
     * @return string[]
     */
    public function ids(): array
    {
        return $this->ids;
    }

    /**
     * Validates the loaded XML.
     *
     * @param  OutboundDocumentPayload  $payload Payload being prepared.
     * @param  PreparationReportBuilder $report  Builder receiving one result per stage.
     * @return void
     */
    public function run(OutboundDocumentPayload $payload, PreparationReportBuilder $report): void
    {
        if (! $this->enabled) {
            foreach ($this->ids as $id) {
                $report->record(PreparationStepResult::skipped($id, PreparationStepResult::REASON_DISABLED));
            }

            return;
        }

        $xmlDocument = $report->xmlDocument();

        if ($xmlDocument === null) {
            throw new InvariantViolationException('Local validation needs the XML loaded by an earlier step.');
        }

        $stepResults = $this->validator->validateDocument($xmlDocument)->stepResults();

        foreach ($this->ids as $id) {
            if (! isset($stepResults[$id])) {
                $report->record(PreparationStepResult::failed(
                    $id,
                    new ConfigurationException('Local validation stage "' . $id . '" is not configured.')
                ));

                continue;
            }

            $report->record(
                $stepResults[$id]->isValid()
                    ? PreparationStepResult::passed($id, $stepResults[$id])
                    : PreparationStepResult::failedValidation($id, $stepResults[$id])
            );
        }
    }
}
