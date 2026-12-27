<?php

declare(strict_types=1);

namespace Yiggle\Hive\Shared\Domain\Brand;

/**
 * Where the brand is shown.
 *
 * @api
 */
enum BrandChannel: string
{
    case Form = 'form';
    case Mail = 'mail';
    case Invoice = 'invoice';

    /**
     * The catalogue's and the shop's website pages.
     */
    case Shop = 'shop';

    /**
     * Invoices and the shop's pages belong to the shop, not to a form.
     */
    public function readsTheForm(): bool
    {
        return $this !== self::Invoice && $this !== self::Shop;
    }
}
