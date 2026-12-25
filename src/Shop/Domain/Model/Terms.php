<?php

declare(strict_types=1);

namespace Yiggle\Hive\Shop\Domain\Model;

use Doctrine\ORM\Mapping as ORM;
use Yiggle\Hive\Shared\Domain\Tax\SupplyKind;
use Yiggle\Hive\Shared\Domain\Tax\TaxCategory;
use Yiggle\Hive\Shop\Domain\WithdrawalRight;

/**
 * What a product or variant is for VAT, as far as it says so itself: a variant leaves out what its product says.
 *
 * @internal
 */
#[ORM\Entity]
#[ORM\Table(name: 'hive_shop_terms')]
#[ORM\Index(name: 'hive_shop_terms_product', columns: ['product_id'])]
final class Terms
{
    #[ORM\Column(name: 'tax_category', length: 20, nullable: true, enumType: TaxCategory::class)]
    private ?TaxCategory $taxCategory = null;

    #[ORM\Column(name: 'supply_kind', length: 20, nullable: true, enumType: SupplyKind::class)]
    private ?SupplyKind $supplyKind = null;

    #[ORM\Column(name: 'withdrawal', length: 20, nullable: true, enumType: WithdrawalRight::class)]
    private ?WithdrawalRight $withdrawal = null;

    public function __construct(
        #[ORM\Id]
        #[ORM\Column(name: 'item_id', length: 36)]
        private string $itemId,
        #[ORM\Column(name: 'product_id', length: 36)]
        private string $productId,
    ) {
    }

    public function getItemId(): string
    {
        return $this->itemId;
    }

    public function getProductId(): string
    {
        return $this->productId;
    }

    public function getTaxCategory(): ?TaxCategory
    {
        return $this->taxCategory;
    }

    public function getSupplyKind(): ?SupplyKind
    {
        return $this->supplyKind;
    }

    public function tax(?TaxCategory $category): void
    {
        $this->taxCategory = $category;
    }

    public function supply(?SupplyKind $kind): void
    {
        $this->supplyKind = $kind;
    }

    public function getWithdrawal(): ?WithdrawalRight
    {
        return $this->withdrawal;
    }

    public function withdraw(?WithdrawalRight $right): void
    {
        $this->withdrawal = $right;
    }
}
