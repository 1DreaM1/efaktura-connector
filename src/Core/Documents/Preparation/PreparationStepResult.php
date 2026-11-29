<?php

namespace DreaM1\EfakturaConnector\Core\Documents\Preparation;

use DreaM1\EfakturaConnector\Core\Exceptions\EFakturaException;
use DreaM1\EfakturaConnector\Core\Ubl\Validation\UblValidationStepResult;
use DreaM1\EfakturaConnector\Support\NonBlankString;

/**
 * Outcome of one result identifier of a PreparationReport.
 *
 * @api
 */
final class PreparationStepResult
{
    /** The step has not run yet. */
    public const PENDING = 'pending';

    /** The check passed. */
    public const PASSED = 'passed';

    /** The check failed or could not give an answer. */
    public const FAILED = 'failed';

    /** The check did not run. */
    public const SKIPPED = 'skipped';

    /** Skipped because an earlier group of steps failed. */
    public const REASON_BLOCKED = 'blocked';

    /** Skipped because the check is switched off. */
    public const REASON_DISABLED = 'disabled';

    private string $id;
    private string $status;
    private ?EFakturaException $failure;
    private ?UblValidationStepResult $validation;
    private ?string $skipReason;

    private function __construct(
        string $id,
        string $status,
        ?EFakturaException $failure = null,
        ?UblValidationStepResult $validation = null,
        ?string $skipReason = null
    ) {
        NonBlankString::assertNotBlank($id, 'Preparation result identifier must not be empty.');

        $this->id         = $id;
        $this->status     = $status;
        $this->failure    = $failure;
        $this->validation = $validation;
        $this->skipReason = $skipReason;
    }

    /**
     * Creates a result of a step that has not run yet.
     *
     * @param  string $id Result identifier.
     * @return self
     */
    public static function pending(string $id): self
    {
        return new self($id, self::PENDING);
    }

    /**
     * Creates a passed result.
     *
     * @param  string                       $id         Result identifier.
     * @param  UblValidationStepResult|null $validation Local validation findings and metadata, when the check has them.
     * @return self
     */
    public static function passed(string $id, ?UblValidationStepResult $validation = null): self
    {
        return new self($id, self::PASSED, null, $validation);
    }

    /**
     * Creates a failed result carrying the exception that explains it.
     *
     * @param  string            $id      Result identifier.
     * @param  EFakturaException $failure Connector failure of the check.
     * @return self
     */
    public static function failed(string $id, EFakturaException $failure): self
    {
        return new self($id, self::FAILED, $failure);
    }

    /**
     * Creates a failed result carrying the findings of a local validation step.
     *
     * @param  string                  $id         Result identifier.
     * @param  UblValidationStepResult $validation Findings that made the step fail.
     * @return self
     */
    public static function failedValidation(string $id, UblValidationStepResult $validation): self
    {
        return new self($id, self::FAILED, null, $validation);
    }

    /**
     * Creates a result of a check that did not run.
     *
     * @param  string $id     Result identifier.
     * @param  string $reason Machine-readable reason, such as REASON_BLOCKED or REASON_DISABLED.
     * @return self
     */
    public static function skipped(string $id, string $reason): self
    {
        NonBlankString::assertNotBlank($reason, 'Skip reason must not be empty.');

        return new self($id, self::SKIPPED, null, null, $reason);
    }

    /**
     * Returns the result identifier.
     *
     * @return string
     */
    public function id(): string
    {
        return $this->id;
    }

    /**
     * Returns PENDING, PASSED, FAILED or SKIPPED.
     *
     * @return string
     */
    public function status(): string
    {
        return $this->status;
    }

    /**
     * Whether the check passed.
     *
     * @return bool
     */
    public function isPassed(): bool
    {
        return $this->status === self::PASSED;
    }

    /**
     * Whether the check failed.
     *
     * @return bool
     */
    public function isFailed(): bool
    {
        return $this->status === self::FAILED;
    }

    /**
     * Returns the exception of a failed check, or null when it failed with validation findings.
     *
     * @return EFakturaException|null
     */
    public function failure(): ?EFakturaException
    {
        return $this->failure;
    }

    /**
     * Returns the local validation findings of this result, if any.
     *
     * @return UblValidationStepResult|null
     */
    public function validation(): ?UblValidationStepResult
    {
        return $this->validation;
    }

    /**
     * Returns the reason a skipped check did not run.
     *
     * @return string|null
     */
    public function skipReason(): ?string
    {
        return $this->skipReason;
    }
}
