<?php

declare(strict_types=1);

namespace Yiggle\Hive\Ticket\Application\Plan;

use Symfony\Component\DependencyInjection\Attribute\AutowireIterator;
use Yiggle\Hive\Submission\Domain\Model\SubmissionInterface;
use Yiggle\Hive\Ticket\Domain\PlannedTicket;

/**
 * The tickets a registration or an order is good for.
 *
 * @internal
 */
final readonly class TicketPlan
{
    /**
     * Somebody who fills in a million gets no million.
     */
    private const int MOST = 500;

    /**
     * @param iterable<TicketSourceInterface> $sources
     */
    public function __construct(
        #[AutowireIterator(TicketSourceInterface::class)]
        private iterable $sources,
    ) {
    }

    /**
     * @return list<PlannedTicket>
     */
    public function of(SubmissionInterface $submission): array
    {
        $planned = [];
        foreach ($submission->getData() === [] ? [] : $this->sources as $source) {
            $planned = [...$planned, ...$source->planned($submission)];
        }

        return \array_slice($planned, 0, self::MOST);
    }
}
