<?php

declare(strict_types=1);

namespace Yiggle\Hive\Shop\Application\Price;

use Yiggle\Hive\Catalog\Application\Website\OfferChangesInterface;
use Yiggle\Hive\Shop\Domain\AgreementScope;
use Yiggle\Hive\Shop\Domain\CoveringInterface;
use Yiggle\Hive\Shop\Domain\Repository\OfferRepositoryInterface;

/**
 * Pages are kept for every visitor, with what a promotion or agreement says on them, or with the question what this visitor gets.
 *
 * @internal
 */
final readonly class CoveredPages
{
    public function __construct(
        private OfferRepositoryInterface $sold,
        private OfferChangesInterface $offers,
    ) {
    }

    public function tell(CoveringInterface $changed): void
    {
        $this->offers->allChanged($changed->getScope() === AgreementScope::Products ? $changed->getCovered() : $this->sold->productIds());
    }
}
