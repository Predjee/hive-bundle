<?php

declare(strict_types=1);

namespace Yiggle\Hive\Ticket\Domain\Repository;

use Yiggle\Hive\Ticket\Domain\Model\Occasion;

/**
 * Counts what was sold and not cancelled.
 *
 * @internal
 */
interface TicketSalesInterface
{
    /**
     * By the hour, so whoever asks can say which day that was on the site.
     *
     * @return list<array{at: \DateTimeImmutable, atTheDoor: bool, tickets: int, worthMinor: int}>
     */
    public function byHour(Occasion $occasion): array;

    /**
     * @return array<string, array{tickets: int, came: int}> by kind; `came` at least once
     */
    public function byKind(Occasion $occasion): array;
}
