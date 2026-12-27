<?php

declare(strict_types=1);

namespace Yiggle\Hive\Submission\Application\Admin;

use Symfony\Component\DependencyInjection\Attribute\AutoconfigureTag;
use Yiggle\Hive\Submission\Domain\Model\SubmissionInterface;

/**
 * Adds what happened to a submission to its history in the admin. Autoconfigured services are tagged automatically.
 *
 * @api
 */
#[AutoconfigureTag]
interface SubmissionTimelineInterface
{
    /**
     * @return list<TimelineEvent> in any order
     */
    public function events(SubmissionInterface $submission): array;
}
