<?php

declare(strict_types=1);

namespace Yiggle\Hive\Tests\Support\Ordering;

use Yiggle\Hive\Ordering\Domain\Model\ShopSettings;
use Yiggle\Hive\Ordering\Domain\Repository\ShopSettingsRepositoryInterface;

final class InMemoryShopSettings implements ShopSettingsRepositoryInterface
{
    public function __construct(
        private ?ShopSettings $settings = null,
    ) {
    }

    public static function checkingVatNumbers(): self
    {
        $settings = new ShopSettings();
        $settings->changeTax($settings->tax()->withVatNumberCheck(true));

        return new self($settings);
    }

    public static function aboveEuThreshold(bool $above): self
    {
        $settings = new ShopSettings();
        $settings->changeTax($settings->tax()->withEuThreshold($above));

        return new self($settings);
    }

    #[\Override]
    public function find(): ?ShopSettings
    {
        return $this->settings;
    }

    #[\Override]
    public function add(ShopSettings $settings): void
    {
        $this->settings = $settings;
    }
}
