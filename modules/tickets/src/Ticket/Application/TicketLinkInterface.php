<?php

declare(strict_types=1);

namespace Yiggle\Hive\Ticket\Application;

use Yiggle\Hive\Submission\Domain\Model\SubmissionInterface;

/**
 * @internal
 */
interface TicketLinkInterface
{
    /**
     * The page with the tickets of a registration, for whoever has the link. Null when it was not sent from a website.
     */
    public function of(SubmissionInterface $submission): ?string;
}
