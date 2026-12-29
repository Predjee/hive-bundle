<?php

declare(strict_types=1);

namespace Yiggle\Hive\Ticket\UserInterface\Door;

use Symfony\Component\Routing\Requirement\Requirement;
use Yiggle\Hive\Shared\UserInterface\Http\PageRoute;

/**
 * Where a phone at a door asks and tells.
 *
 * @internal
 */
final class DoorRoute
{
    public const string PAGE = '/_hive/{_locale}/door';

    public const string PATH = self::PAGE . '/{gate}';

    public const array REQUIREMENTS = [
        '_locale' => PageRoute::LOCALE,
        'gate' => Requirement::UUID,
    ];

    /**
     * On every route of a phone: what goes wrong is answered as JSON.
     */
    public const string ATTRIBUTE = '_hive_door';

    public const array DEFAULTS = [
        self::ATTRIBUTE => true,
    ];

    private function __construct()
    {
    }
}
