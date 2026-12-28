<?php

declare(strict_types=1);

namespace Yiggle\Hive\Shared\Application\Url;

/**
 * @internal
 */
final class HivePage
{
    /**
     * The route default, and so the request attribute, that names a page of the bundle at an address of the project.
     */
    public const string ATTRIBUTE = '_hive_page';

    private function __construct()
    {
    }
}
