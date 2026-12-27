<?php

declare(strict_types=1);

namespace Yiggle\Hive\Shop\UserInterface\Website;

use Yiggle\Hive\Ordering\Application\Business\BusinessProfileInterface;
use Yiggle\Hive\Ordering\Domain\Model\Buyers;

/**
 * What a visitor reads about VAT beside a price.
 *
 * @internal
 */
final readonly class ShownTax
{
    public function __construct(
        private BusinessProfileInterface $business,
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
        if (! $this->business->chargesTax()) {
            return null;
        }

        return $this->business->buyers() === Buyers::Businesses ? 'excluded' : 'included';
    }
}
