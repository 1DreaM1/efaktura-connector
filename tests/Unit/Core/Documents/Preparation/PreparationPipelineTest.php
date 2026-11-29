<?php

namespace DreaM1\EfakturaConnector\Tests\Unit\Core\Documents\Preparation;

use DreaM1\EfakturaConnector\Core\Contracts\LocalUblValidationInterface;
use DreaM1\EfakturaConnector\Core\Contracts\ProviderDocumentValidationCheckInterface;
use DreaM1\EfakturaConnector\Core\Contracts\RecipientCapabilityCheckInterface;
use DreaM1\EfakturaConnector\Core\Documents\OutboundDocumentPayload;
use DreaM1\EfakturaConnector\Core\Documents\Preparation\LocalUblValidationStep;
use DreaM1\EfakturaConnector\Core\Documents\Preparation\PreparationPipeline;
use DreaM1\EfakturaConnector\Core\Documents\Preparation\PreparationReportBuilder;
use DreaM1\EfakturaConnector\Core\Documents\Preparation\PreparationStepInterface;
use DreaM1\EfakturaConnector\Core\Documents\Preparation\PreparationStepResult;
use DreaM1\EfakturaConnector\Core\Documents\Preparation\ProviderValidationStep;
use DreaM1\EfakturaConnector\Core\Documents\Preparation\ReadUblDocumentStep;
use DreaM1\EfakturaConnector\Core\Documents\Preparation\RecipientCapabilityStep;
use DreaM1\EfakturaConnector\Core\Exceptions\DocumentRejectedByProviderException;
use DreaM1\EfakturaConnector\Core\Exceptions\EFakturaException;
use DreaM1\EfakturaConnector\Core\Exceptions\RecipientUnsupportedException;
use DreaM1\EfakturaConnector\Core\Ubl\Contracts\UblDocumentReaderInterface;
use DreaM1\EfakturaConnector\Core\Ubl\Contracts\UblXmlDocumentLoaderInterface;
use DreaM1\EfakturaConnector\Core\Ubl\Exceptions\InvalidXmlException;
use DreaM1\EfakturaConnector\Core\Ubl\UblXmlDocument;
use DreaM1\EfakturaConnector\Core\Ubl\Validation\LocalUblValidationResult;
use DreaM1\EfakturaConnector\Core\Ubl\Validation\UblValidationStepResult;
use DreaM1\EfakturaConnector\Domain\EFaktura\Participant;
use DreaM1\EfakturaConnector\Domain\EFaktura\PeppolDocumentTypeIdentifier;
use DreaM1\EfakturaConnector\Domain\EFaktura\PeppolProcessIdentifier;
use DreaM1\EfakturaConnector\Domain\EFaktura\SubmittedDocumentId;
use DreaM1\EfakturaConnector\Support\Exceptions\InvalidInputException;
use DreaM1\EfakturaConnector\Support\Exceptions\InvariantViolationException;
use DreaM1\EfakturaConnector\Support\Timestamp;
use DreaM1\EfakturaConnector\Tests\Support\Preparation\RecordingStep;
use PHPUnit\Framework\TestCase;
use RuntimeException;

/** Tests the ordering, blocking and combined result of the outbound document preparation pipeline. */
class PreparationPipelineTest extends TestCase
{
    public function testRunsEveryGroupWhenAllStepsPass(): void
    {
        $report = (new PreparationPipeline([
            [$this->step(['a'])],
            [$this->step(['b']), $this->step(['c'])],
        ]))->run($this->payload());

        $this->assertTrue($report->isPassed());
        $this->assertNull($report->firstFailure());
        $this->assertSame(['a', 'b', 'c'], array_keys($report->results()));
    }

    public function testFailureBlocksLaterGroupsButNotTheRestOfItsOwnGroup(): void
    {
        $failure = new RecipientUnsupportedException();
        $report  = (new PreparationPipeline([
            [$this->step(['document'], $failure)],
            [$this->step(['schema'])],
            [$this->step(['recipient']), $this->step(['provider'])],
        ]))->run($this->payload());

        $this->assertFalse($report->isPassed());
        $this->assertSame('document', $report->firstFailure()->id());
        $this->assertSame($failure, $report->result('document')->failure());
        $this->assertSame(PreparationStepResult::SKIPPED, $report->result('schema')->status());
        $this->assertSame(PreparationStepResult::REASON_BLOCKED, $report->result('schema')->skipReason());
        $this->assertSame(PreparationStepResult::REASON_BLOCKED, $report->result('provider')->skipReason());
    }

    public function testFailedStepDoesNotStopItsGroupSiblings(): void
    {
        $report = (new PreparationPipeline([
            [$this->step(['recipient'], new RecipientUnsupportedException()), $this->step(['provider'])],
        ]))->run($this->payload());

        $this->assertTrue($report->result('recipient')->isFailed());
        $this->assertTrue($report->result('provider')->isPassed());
    }

    public function testSkippedGroupDoesNotBlockTheNextOne(): void
    {
        $skipping = new class (['local']) extends RecordingStep {
            public function run(OutboundDocumentPayload $payload, PreparationReportBuilder $report): void
            {
                $report->record(PreparationStepResult::skipped('local', PreparationStepResult::REASON_DISABLED));
            }
        };

        $report = (new PreparationPipeline([[$skipping], [$this->step(['remote'])]]))->run($this->payload());

        $this->assertTrue($report->isPassed());
        $this->assertTrue($report->result('remote')->isPassed());
    }

    public function testFailureOfAMultiResultStepFailsEveryUnansweredResult(): void
    {
        $report = (new PreparationPipeline([
            [$this->step(['schema', 'schematron'], InvalidXmlException::malformed())],
        ]))->run($this->payload());

        $this->assertTrue($report->result('schema')->isFailed());
        $this->assertTrue($report->result('schematron')->isFailed());
    }

    public function testStepThatLeavesAResultUnansweredIsAnInvariantViolation(): void
    {
        $forgetful = new class (['a']) extends RecordingStep {
            public function run(OutboundDocumentPayload $payload, PreparationReportBuilder $report): void
            {
            }
        };

        $this->expectException(InvariantViolationException::class);

        (new PreparationPipeline([[$forgetful]]))->run($this->payload());
    }

    public function testRejectsAnEmptyPipelineEmptyGroupsAndRepeatedIdentifiers(): void
    {
        foreach ([[], [[]], [[$this->step(['a'])], [$this->step(['a'])]]] as $groups) {
            try {
                new PreparationPipeline($groups);
                $this->fail('Invalid pipeline was accepted.');
            } catch (InvalidInputException $exception) {
                $this->addToAssertionCount(1);
            }
        }
    }

    public function testRejectsBlankResultIdentifiers(): void
    {
        $this->expectException(InvalidInputException::class);

        new PreparationPipeline([[$this->step([''])]]);
    }

    public function testNonConnectorExceptionsPropagate(): void
    {
        $broken = new class () extends RecordingStep {
            public function __construct()
            {
                parent::__construct(['a']);
            }

            public function run(OutboundDocumentPayload $payload, PreparationReportBuilder $report): void
            {
                throw new RuntimeException('Synthetic programmer error.');
            }
        };

        $this->expectException(RuntimeException::class);

        (new PreparationPipeline([[$broken]]))->run($this->payload());
    }

    public function testLocalStepWithoutLoadedXmlIsAnInvariantViolation(): void
    {
        $this->expectException(InvariantViolationException::class);

        (new PreparationPipeline([[
            new LocalUblValidationStep($this->createMock(LocalUblValidationInterface::class)),
        ]]))->run($this->payload());
    }

    public function testReaderKeepsLoadedXmlWhenReadingTheDocumentFails(): void
    {
        $xml    = UblXmlDocument::fromXml('<Invoice xmlns="urn:oasis:names:specification:ubl:schema:xsd:Invoice-2"/>');
        $loader = $this->createMock(UblXmlDocumentLoaderInterface::class);
        $loader->method('parse')->willReturn($xml);
        $reader = $this->createMock(UblDocumentReaderInterface::class);
        $reader->method('readDocument')->willThrowException(InvalidXmlException::malformed());

        $report = (new PreparationPipeline([[new ReadUblDocumentStep($loader, $reader)]]))->run($this->payload());

        $this->assertTrue($report->result('document')->isFailed());
        $this->assertSame($xml, $report->xmlDocument());
        $this->assertNull($report->document());
    }

    public function testStandardStepsProduceOneCombinedReport(): void
    {
        $loader = $this->createMock(UblXmlDocumentLoaderInterface::class);
        $loader->method('parse')->willThrowException(InvalidXmlException::malformed());
        $validator = $this->createMock(LocalUblValidationInterface::class);
        $validator->expects($this->never())->method('validateDocument');
        $recipient = $this->createMock(RecipientCapabilityCheckInterface::class);
        $recipient->expects($this->never())->method('check');

        $report = (new PreparationPipeline([
            [new ReadUblDocumentStep($loader, $this->createMock(UblDocumentReaderInterface::class))],
            [new LocalUblValidationStep($validator)],
            [new RecipientCapabilityStep($recipient)],
        ]))->run($this->payload());

        $this->assertSame(
            ['document', 'schema', 'peppol_billing_header', 'peppol_schematron', 'recipient'],
            array_keys($report->results())
        );
        $this->assertTrue($report->result('document')->isFailed());
        $this->assertInstanceOf(InvalidXmlException::class, $report->result('document')->failure());
        $this->assertSame(PreparationStepResult::REASON_BLOCKED, $report->result('schema')->skipReason());
        $this->assertSame(PreparationStepResult::REASON_BLOCKED, $report->result('recipient')->skipReason());
    }

    public function testLocalStepReportsFindingsPerStageAndMissingStages(): void
    {
        $failed    = UblValidationStepResult::infrastructureFailure('Synthetic stage failure.');
        $validator = $this->createMock(LocalUblValidationInterface::class);
        $validator->method('validateDocument')->willReturn(LocalUblValidationResult::fromStepResults([
            'schema'                => new UblValidationStepResult(),
            'peppol_billing_header' => $failed,
        ]));

        $report = new PreparationReportBuilder(['schema', 'peppol_billing_header', 'peppol_schematron']);
        $report->useXmlDocument(UblXmlDocument::fromXml('<Invoice xmlns="urn:oasis:names:specification:ubl:schema:xsd:Invoice-2"/>'));

        (new LocalUblValidationStep($validator))->run($this->payload(), $report);

        $this->assertTrue($report->result('schema')->isPassed());
        $this->assertTrue($report->result('peppol_billing_header')->isFailed());
        $this->assertSame($failed, $report->result('peppol_billing_header')->validation());
        $this->assertTrue($report->result('peppol_schematron')->isFailed());
        $this->assertNotNull($report->result('peppol_schematron')->failure());
    }

    public function testLocalStepRejectsEmptyStageIdentifiers(): void
    {
        $this->expectException(InvalidInputException::class);

        new LocalUblValidationStep($this->createMock(LocalUblValidationInterface::class), []);
    }

    public function testDisabledLocalStepIsSkippedAndNeverValidates(): void
    {
        $validator = $this->createMock(LocalUblValidationInterface::class);
        $validator->expects($this->never())->method('validateDocument');
        $report = new PreparationReportBuilder(['schema']);

        (new LocalUblValidationStep($validator, ['schema'], false))->run($this->payload(), $report);

        $this->assertSame(PreparationStepResult::REASON_DISABLED, $report->result('schema')->skipReason());
    }

    public function testRemoteStepsRecordTheirOwnFailures(): void
    {
        $recipient = $this->createMock(RecipientCapabilityCheckInterface::class);
        $recipient->method('check')->willThrowException(new RecipientUnsupportedException());
        $provider = $this->createMock(ProviderDocumentValidationCheckInterface::class);
        $provider->method('check')->willThrowException(new DocumentRejectedByProviderException());

        $report = (new PreparationPipeline([
            [new RecipientCapabilityStep($recipient), new ProviderValidationStep($provider)],
        ]))->run($this->payload());

        $this->assertInstanceOf(RecipientUnsupportedException::class, $report->result('recipient')->failure());
        $this->assertInstanceOf(DocumentRejectedByProviderException::class, $report->result('provider')->failure());
    }

    /**
     * @param string[] $ids
     */
    private function step(array $ids, ?EFakturaException $failure = null): PreparationStepInterface
    {
        return new RecordingStep($ids, $failure);
    }

    private function payload(): OutboundDocumentPayload
    {
        return new OutboundDocumentPayload(
            SubmittedDocumentId::fromString('document-1'),
            PeppolDocumentTypeIdentifier::fromString('invoice-type'),
            PeppolProcessIdentifier::fromString('process-1'),
            Participant::parse('0245:2012345676'),
            Participant::parse('0245:2012345687'),
            Timestamp::fromIso8601('2026-11-20T14:30:00Z'),
            '<Invoice/>'
        );
    }
}
