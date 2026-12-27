<?php

declare(strict_types=1);

namespace Yiggle\Hive\Crm\Application\Admin;

/**
 * @internal
 */
final class CrmAdminKeys
{
    public const string ACTIVITY_VIEW = 'yiggle_hive.contact_activity';

    /**
     * The tab's path under a contact.
     */
    public const string ACTIVITY_PATH = '/activity';

    /**
     * Sulu's own permission on people.
     */
    public const string CONTACTS_SECURITY_CONTEXT = 'sulu.contact.people';

    public const string CHOOSE_ROUTE = 'hive_contact_choose';

    public const string CHOOSE_DIALOG = 'choose_contact';

    public const string RESOURCE_KEY_GROUPS = 'hive_contact_groups';

    public const string RESOURCE_KEY_GROUP_PEOPLE = 'hive_contact_group_people';

    public const string RESOURCE_KEY_FOLLOW_UPS = 'hive_contact_follow_ups';

    public const string FOLLOW_UPS_VIEW = 'yiggle_hive.contact_follow_ups';

    public const string IMPORT_VIEW = 'yiggle_hive.contact_import';

    public const string GROUPS_VIEW = 'yiggle_hive.contact_groups';

    private function __construct()
    {
    }
}
