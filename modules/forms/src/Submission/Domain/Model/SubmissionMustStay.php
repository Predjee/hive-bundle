<?php

declare(strict_types=1);

namespace Yiggle\Hive\Submission\Domain\Model;

use Yiggle\Hive\Shared\Domain\Refusal\RefusedChangeInterface;
use Yiggle\Hive\Shared\Domain\Refusal\RefusesAsAWhole;

/**
 * @internal
 */
final class SubmissionMustStay extends \DomainException implements RefusedChangeInterface
{
    use RefusesAsAWhole;

    public static function hasInvoice(): self
    {
        return new self('yiggle_hive.submission.inbox.delete.must_stay');
    }

    public static function ofForm(): self
    {
        return new self('yiggle_hive.submission.inbox.delete.form_must_stay');
    }
}
