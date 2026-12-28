<?php

declare(strict_types=1);

namespace Yiggle\Hive\Submission\Domain\Model;

use Yiggle\Hive\Shared\Domain\Refusal\RefusedChangeInterface;
use Yiggle\Hive\Shared\Domain\Refusal\RefusesAsAWhole;

/**
 * @internal
 */
final class EmailNotCorrected extends \DomainException implements RefusedChangeInterface
{
    use RefusesAsAWhole;

    public static function invalid(): self
    {
        return new self('yiggle_hive.submission.inbox.email.invalid');
    }

    public static function noneGiven(): self
    {
        return new self('yiggle_hive.submission.inbox.email.none');
    }
}
