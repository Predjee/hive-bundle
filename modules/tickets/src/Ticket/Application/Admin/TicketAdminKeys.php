<?php

declare(strict_types=1);

namespace Yiggle\Hive\Ticket\Application\Admin;

/**
 * @internal
 */
final class TicketAdminKeys
{
    public const string SECURITY_CONTEXT = 'yiggle.hive.tickets';

    public const string LIST_VIEW = 'yiggle_hive.tickets';

    public const string DOOR_VIEW = 'yiggle_hive.tickets.door';

    public const string LIST_VIEW_TYPE = 'yiggle_hive.ticket_forms';

    public const string DOOR_VIEW_TYPE = 'yiggle_hive.ticket_door';

    public const string NAVIGATION = 'yiggle_hive.tickets.navigation';

    private function __construct()
    {
    }

    public static function doorPath(string $formUuid): string
    {
        return '#/tickets/' . $formUuid;
    }
}
