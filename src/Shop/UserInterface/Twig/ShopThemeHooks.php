<?php

declare(strict_types=1);

namespace Yiggle\Hive\Shop\UserInterface\Twig;

use Yiggle\Hive\Shared\Application\Theme\ThemeHooksInterface;

/**
 * The element keys of what the shop shows.
 *
 * @internal
 */
final readonly class ShopThemeHooks implements ThemeHooksInterface
{
    /**
     * Part of the documented markup contract.
     */
    private const array HOOKS = [
        'shop_price' => 'hive-shop-price',
        'shop_price_amount' => 'hive-shop-price__amount',
        'shop_price_before' => 'hive-shop-price__before',
        'shop_price_note' => 'hive-shop-price__note',
    ];

    #[\Override]
    public function hooks(): array
    {
        return self::HOOKS;
    }
}
