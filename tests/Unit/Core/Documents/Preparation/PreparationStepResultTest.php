<?php

namespace DreaM1\EfakturaConnector\Tests\Unit\Core\Documents\Preparation;

use DreaM1\EfakturaConnector\Core\Documents\Preparation\PreparationStepResult;
use DreaM1\EfakturaConnector\Core\Exceptions\RecipientUnsupportedException;
use DreaM1\EfakturaConnector\Core\Ubl\Validation\UblValidationStepResult;
use DreaM1\EfakturaConnector\Support\Exceptions\InvalidInputException;
use PHPUnit\Framework\TestCase;

/** Tests the outcome value of one preparation result identifier. */
class PreparationStepResultTest extends TestCase
{
    public function testFactoriesSetStatusAndPayload(): void
    {
        $validation = new UblValidationStepResult();
        $failure    = new RecipientUnsupportedException();

        $pending = PreparationStepResult::pending('a');
        $passed  = PreparationStepResult::passed('a', $validation);
        $failed  = PreparationStepResult::failed('a', $failure);
        $invalid = PreparationStepResult::failedValidation('a', $validation);
        $skipped = PreparationStepResult::skipped('a', PreparationStepResult::REASON_BLOCKED);

        $this->assertSame(PreparationStepResult::PENDING, $pending->status());
        $this->assertTrue($passed->isPassed());
        $this->assertSame($validation, $passed->validation());
        $this->assertTrue($failed->isFailed());
        $this->assertSame($failure, $failed->failure());
        $this->assertNull($failed->validation());
        $this->assertTrue($invalid->isFailed());
        $this->assertNull($invalid->failure());
        $this->assertSame($validation, $invalid->validation());
        $this->assertSame(PreparationStepResult::SKIPPED, $skipped->status());
        $this->assertSame(PreparationStepResult::REASON_BLOCKED, $skipped->skipReason());
        $this->assertFalse($skipped->isPassed());
        $this->assertFalse($skipped->isFailed());
        $this->assertNull($passed->skipReason());
        $this->assertSame('a', $passed->id());
    }

    public function testRejectsBlankIdentifier(): void
    {
        $this->expectException(InvalidInputException::class);

        PreparationStepResult::pending(' ');
    }

    public function testRejectsBlankSkipReason(): void
    {
        $this->expectException(InvalidInputException::class);

        PreparationStepResult::skipped('a', '');
    }
}
