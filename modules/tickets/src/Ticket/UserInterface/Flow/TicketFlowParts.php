<?php

declare(strict_types=1);

namespace Yiggle\Hive\Ticket\UserInterface\Flow;

use Yiggle\Hive\Submission\UserInterface\Flow\FlowPart;
use Yiggle\Hive\Submission\UserInterface\Flow\FlowPartsInterface;

/**
 * The way to the tickets right after sending, without waiting for the mail.
 *
 * @internal
 */
final readonly class TicketFlowParts implements FlowPartsInterface
{
    #[\Override]
    public function templates(): array
    {
        return [
            FlowPart::Completed->value => '@YiggleHive/ticket/flow/_tickets.html.twig',
        ];
    }
}
