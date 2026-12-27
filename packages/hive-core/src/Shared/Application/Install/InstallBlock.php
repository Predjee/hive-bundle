<?php

declare(strict_types=1);

namespace Yiggle\Hive\Shared\Application\Install;

/**
 * The part of the bundle that another system takes the place of.
 *
 * @api
 */
enum InstallBlock: string
{
    case Pim = 'pim';

    case Shop = 'shop';

    case Warehouse = 'warehouse';

    case Crm = 'crm';
}
