<?php

declare(strict_types=1);

namespace Yiggle\Hive\Submission\Application\Availability;

use Symfony\Component\DependencyInjection\Attribute\AutoconfigureTag;
use Yiggle\Hive\Submission\Domain\Model\SubmissionInterface;

/**
 * Knows whether somebody already got something of what a submission holds, such as goods that were sent. Then cancelling it proposes to leave the stock as it
 * is. Autoconfigured services are tagged.
 *
 * @api
 */
#[AutoconfigureTag]
interface HandedOverInterface
{
    public function hasAnyOf(SubmissionInterface $submission): bool;
}
