<?php

declare(strict_types=1);

namespace Yiggle\Hive\Ticket\Application\Admin;

/**
 * @internal
 */
final class TicketAdminKeys
{
    public const string SECURITY_CONTEXT = 'yiggle.hive.tickets';

    /**
     * To set up what there are tickets for, which a volunteer at the door does not.
     */
    public const string EVENTS_CONTEXT = 'yiggle.hive.ticket_events';

    public const string EVENT_VIEW = 'yiggle_hive.tickets.event';

    public const string NEW_VIEW = 'yiggle_hive.tickets.new';

    public const string PLANNING_VIEW = 'yiggle_hive.tickets.planning';

    public const string SALES_VIEW = 'yiggle_hive.tickets.sales';

    public const string NEWS_VIEW = 'yiggle_hive.tickets.news';

    public const string LIST_VIEW = 'yiggle_hive.tickets';

    public const string DOOR_VIEW = 'yiggle_hive.tickets.door';

    public const string LIST_VIEW_TYPE = 'yiggle_hive.ticket_events';

    public const string DOOR_VIEW_TYPE = 'yiggle_hive.ticket_door';

    public const string EVENT_VIEW_TYPE = 'yiggle_hive.ticket_event';

    public const string PLANNING_VIEW_TYPE = 'yiggle_hive.ticket_planning';

    public const string SALES_VIEW_TYPE = 'yiggle_hive.ticket_sales';

    public const string NEWS_VIEW_TYPE = 'yiggle_hive.ticket_news';

    public const string NAVIGATION = 'yiggle_hive.tickets.navigation';

    private function __construct()
    {
    }

    public static function doorPath(string $occasionId): string
    {
        return '#/tickets/' . $occasionId;
    }
}
