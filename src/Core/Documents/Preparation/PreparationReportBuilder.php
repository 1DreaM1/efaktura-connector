<?php

namespace DreaM1\EfakturaConnector\Core\Documents\Preparation;

use DreaM1\EfakturaConnector\Core\Ubl\UblXmlDocument;
use DreaM1\EfakturaConnector\Domain\Ubl\UblDocument;
use DreaM1\EfakturaConnector\Support\Exceptions\InvalidInputException;

/**
 * Mutable collector the steps of a PreparationPipeline write their results and shared artifacts into.
 *
 * The pipeline turns it into the immutable PreparationReport with build() once every step has run.
 *
 * @api
 */
final class PreparationReportBuilder
{
    /** @var array<string, PreparationStepResult> */
    private array $results               = [];
    private ?UblXmlDocument $xmlDocument = null;
    private ?UblDocument $document       = null;

    /**
     * Creates a builder with every planned result pending.
     *
     * @param  string[]              $ids Result identifiers in display order.
     * @throws InvalidInputException when an identifier is blank or repeated
     */
    public function __construct(array $ids)
    {
        foreach ($ids as $id) {
            if (isset($this->results[$id])) {
                throw new InvalidInputException('Preparation result identifiers must be unique.');
            }

            $this->results[$id] = PreparationStepResult::pending($id);
        }
    }

    /**
     * Records the outcome of a planned result identifier.
     *
     * @param  PreparationStepResult $result Outcome to store.
     * @return void
     * @throws InvalidInputException when the identifier was not planned
     */
    public function record(PreparationStepResult $result): void
    {
        if (! isset($this->results[$result->id()])) {
            throw new InvalidInputException('Preparation result identifier is not part of the pipeline.');
        }

        $this->results[$result->id()] = $result;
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
     * Whether any recorded result failed.
     *
     * @return bool
     */
    public function hasFailure(): bool
    {
        foreach ($this->results as $result) {
            if ($result->isFailed()) {
                return true;
            }
        }

        return false;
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
     * Stores the parsed XML for later steps.
     *
     * @param  UblXmlDocument $xmlDocument Parsed document.
     * @return void
     */
    public function useXmlDocument(UblXmlDocument $xmlDocument): void
    {
        $this->xmlDocument = $xmlDocument;
    }

    /**
     * Stores the document data read from the XML.
     *
     * @param  UblDocument $document Document data.
     * @return void
     */
    public function useDocument(UblDocument $document): void
    {
        $this->document = $document;
    }

    /**
     * Returns the immutable report of the current state.
     *
     * @return PreparationReport
     */
    public function build(): PreparationReport
    {
        return new PreparationReport($this->results, $this->xmlDocument, $this->document);
    }
}
