<?php

namespace DreaM1\EfakturaConnector\Tests\Unit\Core\Documents\Preparation;

use DreaM1\EfakturaConnector\Core\Documents\Preparation\PreparationReport;
use DreaM1\EfakturaConnector\Core\Documents\Preparation\PreparationStepResult;
use DreaM1\EfakturaConnector\Core\Exceptions\RecipientUnsupportedException;
use DreaM1\EfakturaConnector\Core\Ubl\Validation\UblValidationStepMetadata;
use DreaM1\EfakturaConnector\Core\Ubl\Validation\UblValidationStepResult;
use DreaM1\EfakturaConnector\Core\Ubl\Validation\UblValidationStepStatus;
use PHPUnit\Framework\TestCase;

/** Tests the read-only views of a finished preparation report. */
class PreparationReportTest extends TestCase
{
    public function testPassedReportAcceptsPassedAndSkippedResults(): void
    {
        $report = new PreparationReport([
            'a' => PreparationStepResult::passed('a'),
            'b' => PreparationStepResult::skipped('b', PreparationStepResult::REASON_DISABLED),
        ]);

        $this->assertTrue($report->isPassed());
        $this->assertNull($report->firstFailure());
        $this->assertNull($report->xmlDocument());
        $this->assertNull($report->document());
        $this->assertSame([], $report->ruleVersions());
    }

    public function testPendingOrFailedResultMeansNotPassed(): void
    {
        $pending = new PreparationReport(['a' => PreparationStepResult::pending('a')]);
        $failed  = new PreparationReport([
            'a' => PreparationStepResult::failed('a', new RecipientUnsupportedException()),
        ]);

        $this->assertFalse($pending->isPassed());
        $this->assertFalse($failed->isPassed());
    }

    public function testFirstFailureFollowsDisplayOrder(): void
    {
        $first  = PreparationStepResult::failed('x', new RecipientUnsupportedException());
        $second = PreparationStepResult::failed('y', new RecipientUnsupportedException());
        $report = new PreparationReport(['z' => PreparationStepResult::passed('z'), 'x' => $first, 'y' => $second]);

        $this->assertSame($first, $report->firstFailure());
    }

    public function testRuleVersionsAreMergedFromResultsWithMetadata(): void
    {
        $withVersions = static function (array $versions): UblValidationStepResult {
            return (new UblValidationStepResult())->withMetadata(
                new UblValidationStepMetadata(1.0, UblValidationStepStatus::passed(), $versions)
            );
        };
        $report = new PreparationReport([
            'schema'    => PreparationStepResult::passed('schema', $withVersions(['xsd' => '2.1'])),
            'recipient' => PreparationStepResult::passed('recipient'),
            'rules'     => PreparationStepResult::passed('rules', $withVersions(['cen' => '1.3'])),
        ]);

        $this->assertSame(['xsd' => '2.1', 'cen' => '1.3'], $report->ruleVersions());
    }
}
