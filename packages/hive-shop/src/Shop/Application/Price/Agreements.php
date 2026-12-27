<?php

declare(strict_types=1);

namespace Yiggle\Hive\Shop\Application\Price;

use Yiggle\Hive\Shop\Domain\AgreedPrices;
use Yiggle\Hive\Shop\Domain\Model\PriceAgreement;
use Yiggle\Hive\Shop\Domain\Repository\PriceAgreementRepositoryInterface;

/**
 * Which price agreements count, for the visitor or for everybody.
 *
 * @internal
 */
final readonly class Agreements
{
    public function __construct(
        private PriceAgreementRepositoryInterface $agreements,
        private Coverage $coverage,
        private Prices $prices,
    ) {
    }

    /**
     * For what only this visitor sees, such as the cart.
     *
     * @param list<string> $productIds
     */
    public function forVisitor(array $productIds): AgreedPrices
    {
        return $this->from($this->coverage->forVisitor($this->active()), $productIds);
    }

    /**
     * For a page that every visitor gets.
     *
     * @param list<string> $productIds
     */
    public function forEverybody(array $productIds): AgreedPrices
    {
        return $this->from(Coverage::forEverybody($this->active()), $productIds);
    }

    /**
     * Whether some visitors pay something else than the page says that everybody gets.
     */
    public function differPerVisitor(): bool
    {
        return Coverage::differ($this->active());
    }

    /**
     * @param list<PriceAgreement> $counting
     * @param list<string>         $productIds
     */
    private function from(array $counting, array $productIds): AgreedPrices
    {
        return new AgreedPrices($counting, $this->coverage->collections($counting, $productIds));
    }

    /**
     * @return list<PriceAgreement>
     */
    private function active(): array
    {
        return $this->agreements->active($this->prices->currency->code);
    }
}
