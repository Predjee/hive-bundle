<?php

declare(strict_types=1);

namespace Yiggle\Hive\Ticket\Application;

use Yiggle\Hive\Shared\Application\Time\SiteClock;

/**
 * Which day it is at the door. An evening goes on after midnight, so a new day starts in the early morning.
 *
 * @internal
 */
final readonly class EventDay
{
    private const int STARTS_AT = 5;

    public function __construct(
        private SiteClock $clock,
    ) {
    }

    /**
     * @return string such as `2027-05-18`
     */
    public function of(\DateTimeImmutable $moment): string
    {
        return $this->clock->local($moment)->modify(\sprintf('-%d hours', self::STARTS_AT))->format('Y-m-d');
    }

    public function nextAfter(\DateTimeImmutable $moment): \DateTimeImmutable
    {
        return $this->clock->local($moment)->modify(\sprintf('-%d hours', self::STARTS_AT))->modify('+1 day')->setTime(self::STARTS_AT, 0);
    }
}
