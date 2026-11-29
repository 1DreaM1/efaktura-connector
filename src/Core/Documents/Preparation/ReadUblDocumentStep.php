<?php

namespace DreaM1\EfakturaConnector\Core\Documents\Preparation;

use DreaM1\EfakturaConnector\Core\Documents\OutboundDocumentPayload;
use DreaM1\EfakturaConnector\Core\Ubl\Contracts\UblDocumentReaderInterface;
use DreaM1\EfakturaConnector\Core\Ubl\Contracts\UblXmlDocumentLoaderInterface;

/**
 * Loads the payload XML safely and reads its document data; later steps reuse both from the report.
 *
 * @api
 */
final class ReadUblDocumentStep implements PreparationStepInterface
{
    public const ID = 'document';

    private UblXmlDocumentLoaderInterface $loader;
    private UblDocumentReaderInterface $reader;

    /**
     * Creates the step.
     *
     * @param UblXmlDocumentLoaderInterface $loader Safe XML loader.
     * @param UblDocumentReaderInterface    $reader Reader of the core Peppol document data.
     */
    public function __construct(UblXmlDocumentLoaderInterface $loader, UblDocumentReaderInterface $reader)
    {
        $this->loader = $loader;
        $this->reader = $reader;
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
     * Loads and reads the payload XML.
     *
     * @param  OutboundDocumentPayload  $payload Payload being prepared.
     * @param  PreparationReportBuilder $report  Builder receiving the XML, the document data and the result.
     * @return void
     */
    public function run(OutboundDocumentPayload $payload, PreparationReportBuilder $report): void
    {
        $xmlDocument = $this->loader->parse($payload->xml());
        $report->useXmlDocument($xmlDocument);
        $report->useDocument($this->reader->readDocument($xmlDocument));
        $report->record(PreparationStepResult::passed(self::ID));
    }
}
