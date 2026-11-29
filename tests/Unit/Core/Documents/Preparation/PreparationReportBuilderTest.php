<?php

namespace DreaM1\EfakturaConnector\Tests\Unit\Core\Documents\Preparation;

use DreaM1\EfakturaConnector\Core\Documents\Preparation\PreparationReportBuilder;
use DreaM1\EfakturaConnector\Core\Documents\Preparation\PreparationStepResult;
use DreaM1\EfakturaConnector\Core\Exceptions\RecipientUnsupportedException;
use DreaM1\EfakturaConnector\Core\Ubl\UblXmlDocument;
use DreaM1\EfakturaConnector\Domain\Ubl\UblDocument;
use DreaM1\EfakturaConnector\Domain\Ubl\UblDocumentContent;
use DreaM1\EfakturaConnector\Domain\Ubl\UblDocumentHeader;
use DreaM1\EfakturaConnector\Domain\Ubl\UblDocumentParty;
use DreaM1\EfakturaConnector\Domain\Ubl\UblDocumentRoot;
use DreaM1\EfakturaConnector\Support\Exceptions\InvalidInputException;
use PHPUnit\Framework\TestCase;

/** Tests the collector the preparation steps write into and the immutable report it builds. */
class PreparationReportBuilderTest extends TestCase
{
    public function testPlannedResultsStartPendingInDisplayOrder(): void
    {
        $builder = new PreparationReportBuilder(['b', 'a']);
        $report  = $builder->build();

        $this->assertSame(['b', 'a'], array_keys($report->results()));
        $this->assertSame(PreparationStepResult::PENDING, $report->result('a')->status());
        $this->assertFalse($builder->hasFailure());
        $this->assertFalse($report->isPassed());
        $this->assertNull($report->result('missing'));
        $this->assertNull($builder->result('missing'));
    }

    public function testRejectsRepeatedAndBlankIdentifiers(): void
    {
        foreach ([['a', 'a'], ['']] as $ids) {
            try {
                new PreparationReportBuilder($ids);
                $this->fail('Invalid identifiers were accepted.');
            } catch (InvalidInputException $exception) {
                $this->addToAssertionCount(1);
            }
        }
    }

    public function testRecordReplacesAPlannedResultAndRejectsUnknownOnes(): void
    {
        $builder = new PreparationReportBuilder(['a']);
        $builder->record(PreparationStepResult::passed('a'));

        $this->assertTrue($builder->result('a')->isPassed());

        $this->expectException(InvalidInputException::class);

        $builder->record(PreparationStepResult::passed('unknown'));
    }

    public function testHasFailureReflectsRecordedFailures(): void
    {
        $builder = new PreparationReportBuilder(['a', 'b']);
        $builder->record(PreparationStepResult::skipped('a', PreparationStepResult::REASON_DISABLED));

        $this->assertFalse($builder->hasFailure());

        $builder->record(PreparationStepResult::failed('b', new RecipientUnsupportedException()));

        $this->assertTrue($builder->hasFailure());
    }

    public function testBuildSnapshotsResultsAndSharedArtifacts(): void
    {
        $builder = new PreparationReportBuilder(['a']);

        $this->assertNull($builder->xmlDocument());
        $this->assertNull($builder->build()->xmlDocument());
        $this->assertNull($builder->build()->document());

        $xml      = UblXmlDocument::fromXml('<Invoice xmlns="urn:oasis:names:specification:ubl:schema:xsd:Invoice-2"/>');
        $document = $this->document();
        $builder->useXmlDocument($xml);
        $builder->useDocument($document);
        $before = $builder->build();
        $builder->record(PreparationStepResult::passed('a'));

        $this->assertSame($xml, $builder->xmlDocument());
        $this->assertSame($xml, $before->xmlDocument());
        $this->assertSame($document, $before->document());
        $this->assertSame(PreparationStepResult::PENDING, $before->result('a')->status());
        $this->assertTrue($builder->build()->isPassed());
    }

    private function document(): UblDocument
    {
        $kind = UblDocumentRoot::INVOICE;

        return new UblDocument(
            UblDocumentHeader::fromArray(['documentRoot' => $kind]),
            UblDocumentContent::create(
                $kind,
                UblDocumentParty::fromArray([]),
                UblDocumentParty::fromArray([]),
                [],
                false,
                []
            )
        );
    }
}
