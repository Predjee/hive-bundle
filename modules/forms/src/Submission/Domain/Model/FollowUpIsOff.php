<?php

declare(strict_types=1);

namespace Yiggle\Hive\Submission\Domain\Model;

use Yiggle\Hive\Shared\Domain\Refusal\RefusedChangeInterface;
use Yiggle\Hive\Shared\Domain\Refusal\RefusesAsAWhole;

/**
 * The form does not follow up its submissions, so none is handled or not.
 *
 * @internal
 */
final class FollowUpIsOff extends \DomainException implements RefusedChangeInterface
{
    use RefusesAsAWhole;

    public static function onForm(): self
    {
        return new self('yiggle_hive.submission.inbox.follow_up_off');
    }
}
