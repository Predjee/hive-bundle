<?php

declare(strict_types=1);

namespace Yiggle\Hive\Ticket\Application;

use Yiggle\Hive\Submission\Domain\Model\SubmissionInterface;
use Yiggle\Hive\Ticket\Domain\Model\DoorSale;

/**
 * @internal
 */
interface TicketLinkInterface
{
    /**
     * The page with the tickets of a registration, for whoever has the link. Null when it was not sent from a website.
     */
    public function of(SubmissionInterface $submission): ?string;

    /**
     * The page with what somebody bought at the door.
     *
     * @param string $site where the visitor opens it, such as `https://example.com`
     */
    public function ofSale(DoorSale $sale, string $site, string $locale): string;
}
