<?php

declare(strict_types=1);

namespace Yiggle\Hive\Shop\Domain;

use Yiggle\Hive\Shared\Domain\Tax\SupplyKind;
use Yiggle\Hive\Shared\Domain\Tax\TaxCategory;
use Yiggle\Hive\Shop\Domain\Model\Terms;

/**
 * On which terms an item is sold: its own, else its product's, else goods at the standard rate.
 *
 * @internal
 */
final readonly class SaleTerms
{
    public function __construct(
        public TaxCategory $taxCategory = TaxCategory::Standard,
        public SupplyKind $supplyKind = SupplyKind::GoodsSent,
        public WithdrawalRight $withdrawal = WithdrawalRight::Allowed,
        public ?TextQuestion $question = null,
    ) {
    }

    public static function of(?Terms $item, ?Terms $product): self
    {
        return new self(
            $item?->getTaxCategory() ?? $product?->getTaxCategory() ?? TaxCategory::Standard,
            $item?->isGiftCard() || $product?->isGiftCard() ? SupplyKind::Digital : $item?->getSupplyKind() ?? $product?->getSupplyKind() ?? SupplyKind::GoodsSent,
            $item?->getWithdrawal() ?? $product?->getWithdrawal() ?? WithdrawalRight::Allowed,
            $item?->getTextQuestion() ?? $product?->getTextQuestion(),
        );
    }

    /**
     * What a product can be; whether goods are sent or collected follows from how the customer wants them.
     *
     * @return list<SupplyKind>
     */
    public static function kinds(): array
    {
        return [SupplyKind::GoodsSent, SupplyKind::Digital, SupplyKind::Service, SupplyKind::Admission, SupplyKind::VirtualEvent];
    }

    public function needsShipping(): bool
    {
        return $this->supplyKind === SupplyKind::GoodsSent;
    }
}
