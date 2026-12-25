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

    private function __construct()
    {
    }
}
