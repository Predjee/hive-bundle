<?php

declare(strict_types=1);

namespace Yiggle\Hive\Ordering\UserInterface\Controller\Admin\ShopSettings;

use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Yiggle\Hive\Ordering\Application\Admin\OrderingActivity;

/**
 * The shop settings are one record with the fixed id `shop`.
 *
 * @internal
 */
final class ShopSettingsId
{
    public const string PATH = '/admin/api/hive/shop-settings/{id}';

    public static function assertKnown(string $id): void
    {
        if ($id !== OrderingActivity::SHOP_SETTINGS_ID) {
            throw new NotFoundHttpException();
        }
    }
}
