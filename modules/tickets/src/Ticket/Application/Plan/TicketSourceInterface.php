<?php

declare(strict_types=1);

namespace Yiggle\Hive\Ticket\Application\Plan;

use Symfony\Component\DependencyInjection\Attribute\AutoconfigureTag;
use Yiggle\Hive\Submission\Domain\Model\SubmissionInterface;
use Yiggle\Hive\Ticket\Domain\PlannedTicket;

/**
 * Something that gives tickets with a registration or an order. In the same order each time, as a correction follows it.
 *
 * @internal
 */
#[AutoconfigureTag]
interface TicketSourceInterface
{
    /**
     * @return list<PlannedTicket>
     */
    public function planned(SubmissionInterface $submission): array;
}
