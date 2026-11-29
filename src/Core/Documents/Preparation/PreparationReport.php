<?php

namespace DreaM1\EfakturaConnector\Core\Documents\Preparation;

use DreaM1\EfakturaConnector\Core\Ubl\UblXmlDocument;
use DreaM1\EfakturaConnector\Domain\Ubl\UblDocument;

/**
 * Immutable combined outcome of a PreparationPipeline run, plus the artifacts the steps read from the payload.
 *
 * @api
 */
final class PreparationReport
{
    /** @var array<string, PreparationStepResult> */
    private array $results;
    private ?UblXmlDocument $xmlDocument;
    private ?UblDocument $document;

    /**
     * Creates a report; the pipeline builds it through PreparationReportBuilder::build().
     *
     * @param array<string, PreparationStepResult> $results     Results keyed by identifier, in display order.
     * @param UblXmlDocument|null                  $xmlDocument Parsed XML, when a step loaded it.
     * @param UblDocument|null                     $document    Document data, when a step read it.
     */
    public function __construct(array $results, ?UblXmlDocument $xmlDocument = null, ?UblDocument $document = null)
    {
        $this->results     = $results;
        $this->xmlDocument = $xmlDocument;
        $this->document    = $document;
    }

    /**
     * Returns every result keyed by identifier, in display order.
     *
     * @return array<string, PreparationStepResult>
     */
    public function results(): array
    {
        return $this->results;
    }

    /**
     * Returns one result, or null for an unknown identifier.
     *
     * @param  string                     $id Result identifier.
     * @return PreparationStepResult|null
     */
    public function result(string $id): ?PreparationStepResult
    {
        return $this->results[$id] ?? null;
    }

    /**
     * Returns the first failed result in display order.
     *
     * @return PreparationStepResult|null
     */
    public function firstFailure(): ?PreparationStepResult
    {
        foreach ($this->results as $result) {
            if ($result->isFailed()) {
                return $result;
            }
        }

        return null;
    }

    /**
     * Whether no result failed and none is still pending.
     *
     * @return bool
     */
    public function isPassed(): bool
    {
        foreach ($this->results as $result) {
            if ($result->isFailed() || $result->status() === PreparationStepResult::PENDING) {
                return false;
            }
        }

        return true;
    }

    /**
     * Returns the versions of the validation rule sets that produced the local results.
     *
     * @return array<string, string>
     */
    public function ruleVersions(): array
    {
        $parts = [];

        foreach ($this->results as $result) {
            $validation = $result->validation();
            $metadata   = $validation === null ? null : $validation->metadata();

            if ($metadata !== null) {
                $parts[] = $metadata->ruleVersions();
            }
        }

        return array_merge([], ...$parts);
    }

    /**
     * Returns the parsed XML shared by the steps, once a step has loaded it.
     *
     * @return UblXmlDocument|null
     */
    public function xmlDocument(): ?UblXmlDocument
    {
        return $this->xmlDocument;
    }

    /**
     * Returns the document data read from the XML, once a step has read it.
     *
     * @return UblDocument|null
     */
    public function document(): ?UblDocument
    {
        return $this->document;
    }
}
