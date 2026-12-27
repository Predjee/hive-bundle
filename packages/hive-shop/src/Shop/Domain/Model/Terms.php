<?php

declare(strict_types=1);

namespace Yiggle\Hive\Shop\Domain\Model;

use Doctrine\ORM\Mapping as ORM;
use Yiggle\Hive\Shared\Domain\Tax\SupplyKind;
use Yiggle\Hive\Shared\Domain\Tax\TaxCategory;
use Yiggle\Hive\Shop\Domain\TextQuestion;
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

    /**
     * Days until it is delivered when nothing is in stock; null when it is not sold then.
     */
    #[ORM\Column(name: 'later_days', type: 'smallint', nullable: true)]
    private ?int $laterDays = null;

    #[ORM\Column(name: 'gift_card', type: 'boolean', options: [
        'default' => false,
    ])]
    private bool $giftCard = false;

    /**
     * What the customer is asked to write, by locale; null when nothing is asked.
     *
     * @var array<string, string>|null
     */
    #[ORM\Column(name: 'text_labels', type: 'json', nullable: true)]
    private ?array $textLabels = null;

    #[ORM\Column(name: 'text_length', type: 'smallint', nullable: true)]
    private ?int $textLength = null;

    #[ORM\Column(name: 'text_required', type: 'boolean', options: [
        'default' => false,
    ])]
    private bool $textRequired = false;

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

    public function getLaterDays(): ?int
    {
        return $this->laterDays;
    }

    public function deliverLater(?int $days): void
    {
        $this->laterDays = $days;
    }

    /**
     * Whether who buys it gets a gift card worth its price.
     */
    public function isGiftCard(): bool
    {
        return $this->giftCard;
    }

    public function sellAsGiftCard(bool $giftCard): void
    {
        $this->giftCard = $giftCard;
    }

    /**
     * Null when the customer writes nothing.
     */
    public function getTextQuestion(): ?TextQuestion
    {
        return $this->textLabels === null || $this->textLabels === [] ? null : new TextQuestion($this->textLabels, $this->textLength ?? TextQuestion::LENGTH, $this->textRequired);
    }

    public function askForText(string $locale, string $label): void
    {
        $labels = array_filter([
            ...$this->textLabels ?? [],
            $locale => $label,
        ]);
        $this->textLabels = $labels === [] ? null : $labels;
    }

    public function getTextLength(): ?int
    {
        return $this->textLength;
    }

    public function limitText(?int $length): void
    {
        $this->textLength = $length;
    }

    public function isTextRequired(): bool
    {
        return $this->textRequired;
    }

    public function requireText(bool $required): void
    {
        $this->textRequired = $required;
    }

    /**
     * @return array<string, string> by locale
     */
    public function getTextLabels(): array
    {
        return $this->textLabels ?? [];
    }
}
