<?php

declare(strict_types=1);

namespace Yiggle\Hive\Ticket\UserInterface\Twig;

use Yiggle\Hive\Shared\Application\Theme\ThemeHooksInterface;

/**
 * The element keys of the page with tickets.
 *
 * @internal
 */
final readonly class TicketThemeHooks implements ThemeHooksInterface
{
    /**
     * Part of the documented markup contract.
     */
    private const array HOOKS = [
        'tickets' => 'hive-tickets',
        'ticket' => 'hive-ticket',
        'ticket_head' => 'hive-ticket__head',
        'ticket_when' => 'hive-ticket__when',
        'ticket_place' => 'hive-ticket__place',
        'ticket_body' => 'hive-ticket__body',
        'ticket_opens' => 'hive-ticket__opens',
        'ticket_stamps' => 'hive-ticket__stamps',
        'ticket_stamp' => 'hive-ticket__stamp',
        'ticket_words' => 'hive-ticket__words',
        'ticket_event' => 'hive-ticket__event',
        'ticket_name' => 'hive-ticket__name',
        'ticket_detail' => 'hive-ticket__detail',
        'ticket_picture' => 'hive-ticket__picture',
        'ticket_code' => 'hive-ticket__code',
        'ticket_change' => 'hive-ticket__change',
        'ticket_state' => 'hive-ticket__state',
    ];

    #[\Override]
    public function hooks(): array
    {
        return self::HOOKS;
    }
}
