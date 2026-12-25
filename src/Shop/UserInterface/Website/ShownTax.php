<?php

declare(strict_types=1);

namespace Yiggle\Hive\Shop\UserInterface\Website;

use Yiggle\Hive\Ordering\Domain\Model\Buyers;
use Yiggle\Hive\Ordering\Domain\Repository\ShopSettingsRepositoryInterface;

/**
 * What a visitor reads about VAT beside a price.
 *
 * @internal
 */
final readonly class ShownTax
{
    public function __construct(
        private ShopSettingsRepositoryInterface $settings,
    ) {
    }

    /**
     * Consumers read prices with VAT; only a shop that sells to businesses alone shows them without. Null for a seller
     * who charges no VAT.
     *
     * @return 'included'|'excluded'|null
     */
    public function shown(): ?string
    {
        $tax = $this->settings->find()?->tax();
        if ($tax !== null && ! $tax->chargesTax()) {
            return null;
        }

        return $tax?->buyers() === Buyers::Businesses ? 'excluded' : 'included';
    }
}
