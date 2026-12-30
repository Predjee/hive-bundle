<?php

declare(strict_types=1);

namespace Yiggle\Hive\Shop\Infrastructure\Sulu\Metadata;

use Symfony\Contracts\Translation\TranslatorInterface;
use Yiggle\Hive\Shop\Application\Admin\ShopAdminKeys;

/**
 * The tax rates of the shop, with the goods' own first.
 *
 * @internal
 */
final readonly class DeliveryTaxValuesProvider
{
    public function __construct(
        private TaxChoicesProvider $rates,
        private TranslatorInterface $translator,
    ) {
    }

    /**
     * @return list<array{name: string, title: string}>
     */
    public function getValues(): array
    {
        return [[


            'name' => ShopAdminKeys::DELIVERY_TAX_AS_GOODS,
            'title' => $this->translator->trans('yiggle_hive.shop.delivery.tax_as_goods', [], 'admin'),
        ],
            ...array_values(array_filter($this->rates->getValues(), static fn (array $choice): bool => $choice['name'] !== '')),
        ];
    }
}
