<?php

declare(strict_types=1);

namespace Yiggle\Hive\Shop\Infrastructure\Sulu\Metadata;

use Symfony\Contracts\Translation\TranslatorInterface;
use Yiggle\Hive\Shop\Application\Admin\ShopAdminKeys;
use Yiggle\Hive\Shop\Application\Price\BuyerGroupsInterface;

/**
 * The groups prices can be agreed with, everybody first.
 *
 * @internal
 */
final readonly class BuyerGroupValuesProvider
{
    public function __construct(
        private BuyerGroupsInterface $groups,
        private TranslatorInterface $translator,
    ) {
    }

    /**
     * @return list<array{name: string, title: string}>
     */
    public function getValues(): array
    {
        return [[


            'name' => ShopAdminKeys::AGREEMENT_WITH_EVERYBODY,
            'title' => $this->translator->trans('yiggle_hive.shop.agreement.everybody', [], 'admin'),
        ],
            ...array_map(static fn (string $id, string $name): array => [
                'name' => $id,
                'title' => $name,
            ], array_keys($this->groups->names()), $this->groups->names()),
        ];
    }
}
