<?php

declare(strict_types=1);

namespace Yiggle\Hive\Shared\Application\Install;

/**
 * A part of the site that is the bundle's own, another system or left out. The value is the installer's option.
 *
 * @api
 */
enum InstallBlock: string
{
    case Pim = 'pim';

    case Shop = 'shop';

    case Warehouse = 'warehouse';

    case Crm = 'crm';

    public function question(): string
    {
        return match ($this) {
            self::Pim => 'Where do you keep your products?',
            self::Shop => 'What do you sell them with?',
            self::Warehouse => 'Do you get orders off the shelves here?',
            self::Crm => 'Do you want to see who sent what?',
        };
    }
}
