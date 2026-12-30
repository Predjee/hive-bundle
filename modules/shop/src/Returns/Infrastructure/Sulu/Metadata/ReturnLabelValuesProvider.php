<?php

declare(strict_types=1);

namespace Yiggle\Hive\Returns\Infrastructure\Sulu\Metadata;

use Symfony\Contracts\Translation\TranslatorInterface;
use Yiggle\Hive\Returns\Application\Admin\ReturnsAdminKeys;
use Yiggle\Hive\Returns\Domain\Repository\ReturnSettingsRepositoryInterface;
use Yiggle\Hive\Shop\Application\Shipping\ShippingOption;
use Yiggle\Hive\Shop\Application\Shipping\ShippingServices;

/**
 * Who pays for the way back: the customer, or the shop with a label of a shipping service.
 *
 * @internal
 */
final readonly class ReturnLabelValuesProvider
{
    public function __construct(
        private ShippingServices $services,
        private ReturnSettingsRepositoryInterface $settings,
        private TranslatorInterface $translator,
    ) {
    }

    /**
     * @return list<array{name: string, title: string}>
     */
    public function getValues(): array
    {
        $titles = array_map(static fn (ShippingOption $option): string => $option->label, $this->services->returnOptions());
        // What is chosen stays to be seen when its service does not answer.
        $chosen = $this->settings->get()->getLabel()?->key();
        if ($chosen !== null) {
            $titles[$chosen] ??= $chosen;
        }

        return [[


            'name' => ReturnsAdminKeys::LABEL_BY_CUSTOMER,
            'title' => $this->translator->trans('yiggle_hive.returns.settings.label_by_customer', [], 'admin'),
        ],
            ...array_map(static fn (string $key, string $title): array => [
                'name' => $key,
                'title' => explode('/', $key)[0] . ': ' . $title,
            ], array_keys($titles), $titles),
        ];
    }
}
