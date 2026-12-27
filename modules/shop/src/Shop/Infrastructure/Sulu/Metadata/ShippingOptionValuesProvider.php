<?php

declare(strict_types=1);

namespace Yiggle\Hive\Shop\Infrastructure\Sulu\Metadata;

use Symfony\Contracts\Translation\TranslatorInterface;
use Yiggle\Hive\Shop\Application\Admin\ShopAdminKeys;
use Yiggle\Hive\Shop\Application\Shipping\ShippingOption;
use Yiggle\Hive\Shop\Application\Shipping\ShippingServices;
use Yiggle\Hive\Shop\Domain\Repository\DeliveryMethodRepositoryInterface;

/**
 * How the connected shipping services can send, with a label made by hand first.
 *
 * @internal
 */
final readonly class ShippingOptionValuesProvider
{
    public function __construct(
        private ShippingServices $services,
        private DeliveryMethodRepositoryInterface $methods,
        private TranslatorInterface $translator,
    ) {
    }

    /**
     * @return list<array{name: string, title: string}>
     */
    public function getValues(): array
    {
        $titles = array_map(fn (ShippingOption $option): string => $option->toPickupPoint ? $this->translator->trans('yiggle_hive.shop.delivery.shipping_to_point', [
            '{option}' => $option->label,
        ], 'admin') : $option->label, $this->services->options());
        // What is chosen stays to be seen when its service does not answer.
        foreach ($this->methods->all() as $method) {
            $key = $method->getShipping()?->key();
            if ($key !== null) {
                $titles[$key] ??= $key;
            }
        }

        return [[
            'name' => ShopAdminKeys::SHIPPING_BY_HAND,
            'title' => $this->translator->trans('yiggle_hive.shop.delivery.shipping_by_hand', [], 'admin'),
        ], ...array_map(static fn (string $key, string $title): array => [
            'name' => $key,
            'title' => explode('/', $key)[0] . ': ' . $title,
        ], array_keys($titles), $titles)];
    }
}
