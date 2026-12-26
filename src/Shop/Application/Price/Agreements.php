<?php

declare(strict_types=1);

namespace Yiggle\Hive\Shop\Application\Price;

use Yiggle\Hive\Catalog\Application\Website\ProductCollectionsInterface;
use Yiggle\Hive\Shop\Domain\AgreedPrices;
use Yiggle\Hive\Shop\Domain\AgreementScope;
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
        private ProductCollectionsInterface $collections,
        private BuyerGroupsInterface $groups,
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
        $agreements = $this->active();

        return $this->from($agreements, array_any($agreements, self::isForAGroup(...)) ? $this->groups->ofVisitor() : [], $productIds);
    }

    /**
     * For a page that every visitor gets.
     *
     * @param list<string> $productIds
     */
    public function forEverybody(array $productIds): AgreedPrices
    {
        return $this->from($this->active(), [], $productIds);
    }

    /**
     * Whether some visitors pay something else than the page says that everybody gets.
     */
    public function differPerVisitor(): bool
    {
        return array_any($this->active(), self::isForAGroup(...));
    }

    /**
     * @param list<PriceAgreement> $agreements
     * @param list<string>         $groupIds
     * @param list<string>         $productIds
     */
    private function from(array $agreements, array $groupIds, array $productIds): AgreedPrices
    {
        $counting = array_values(array_filter($agreements, static fn (PriceAgreement $agreement): bool => $agreement->countsFor($groupIds)));
        $byCollection = array_any($counting, static fn (PriceAgreement $agreement): bool => $agreement->getScope() === AgreementScope::Collections);

        return new AgreedPrices($counting, $byCollection ? $this->collections->ofEach($productIds) : []);
    }

    /**
     * @return list<PriceAgreement>
     */
    private function active(): array
    {
        return $this->agreements->active($this->prices->currency->code);
    }

    private static function isForAGroup(PriceAgreement $agreement): bool
    {
        return $agreement->getGroupId() !== null;
    }
}
