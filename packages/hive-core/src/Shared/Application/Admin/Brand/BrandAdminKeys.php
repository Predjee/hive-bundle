<?php

declare(strict_types=1);

namespace Yiggle\Hive\Shared\Application\Admin\Brand;

/**
 * @internal
 */
final class BrandAdminKeys
{
    /**
     * A host that keeps the brand in code takes edit away, and the screen turns read-only.
     */
    public const string SECURITY_CONTEXT = 'yiggle.hive.brand';

    public const string RESOURCE_KEY = 'hive_house_style';

    public const string FORM_KEY = 'hive_house_style_details';

    public const string VIEW = 'yiggle_hive.house_style';

    public const string NAVIGATION = 'yiggle_hive.brand.navigation.house_style';

    private function __construct()
    {
    }
}
