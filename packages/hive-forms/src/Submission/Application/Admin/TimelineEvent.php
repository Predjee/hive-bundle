<?php

declare(strict_types=1);

namespace Yiggle\Hive\Submission\Application\Admin;

/**
 * Something that happened to a submission.
 *
 * @api
 */
final readonly class TimelineEvent
{
    /**
     * @param string $label translation key in the `admin` domain
     */
    public function __construct(
        public string $label,
        public \DateTimeImmutable $at,
    ) {
    }
}
