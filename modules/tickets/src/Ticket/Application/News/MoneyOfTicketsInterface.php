<?php

declare(strict_types=1);

namespace Yiggle\Hive\Ticket\Application\News;

use Yiggle\Hive\Submission\Domain\Model\SubmissionInterface;
use Yiggle\Hive\Ticket\Domain\Model\Ticket;
use Yiggle\Hive\Ticket\Domain\MoneyBack;

/**
 * What people paid for tickets, for a site that takes payments.
 *
 * @internal
 */
interface MoneyOfTicketsInterface
{
    /**
     * @param list<Ticket> $tickets of one registration or order; what else is in it stays paid
     * @param string       $key     the same for the same reason, so it never goes back twice
     *
     * @return array{MoneyBack, int} with the amount
     */
    public function giveBack(SubmissionInterface $submission, array $tickets, string $key): array;
}
