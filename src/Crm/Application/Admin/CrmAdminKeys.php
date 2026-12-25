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

    private function __construct()
    {
    }
}
