<?php

declare(strict_types=1);

namespace Yiggle\Hive\Ordering\Domain\Model;

use Doctrine\ORM\Mapping as ORM;
use Yiggle\Hive\Shared\Domain\Money\Money;
use Yiggle\Hive\Shared\Domain\Tax\SupplyKind;
use Yiggle\Hive\Shared\Domain\Tax\TaxCategory;
use Yiggle\Hive\Shared\Domain\Tax\TaxDecision;
use Yiggle\Hive\Shared\Domain\Tax\TaxJurisdiction;
use Yiggle\Hive\Shared\Domain\Tax\TaxScheme;

/**
 * Written once and never changed. Lines sharing a position form one receipt line: a discount is split into a line per
 * tax decision. A discount line has negative amounts. The tax decision is stored with the line, so a later rate change
 * never alters it.
 *
 * @internal
 */
#[ORM\Entity]
#[ORM\Table(name: 'hive_order_lines')]
#[ORM\Index(name: 'hive_order_lines_item', columns: ['item_reference'])]
final class OrderLine implements OrderLineInterface
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column(name: 'id', type: 'integer')]
    private ?int $id = null;

    #[ORM\ManyToOne(targetEntity: Order::class, inversedBy: 'lines')]
    #[ORM\JoinColumn(name: 'order_id', referencedColumnName: 'id', nullable: false, onDelete: 'CASCADE')]
    private Order $order;

    #[ORM\Column(name: 'discount_share_cents', type: 'bigint')]
    private int $discountShareMinor = 0;

    #[ORM\Column(name: 'tax_category', type: 'string', length: 20, nullable: true, enumType: TaxCategory::class)]
    private ?TaxCategory $taxCategory;

    #[ORM\Column(name: 'tax_rate_ppm', type: 'integer', nullable: true)]
    private ?int $taxRatePpm;

    #[ORM\Column(name: 'tax_jurisdiction', type: 'string', length: TaxJurisdiction::MAX_CODE_LENGTH, nullable: true)]
    private ?string $taxJurisdiction;

    #[ORM\Column(name: 'tax_scheme', type: 'string', length: 20, nullable: true, enumType: TaxScheme::class)]
    private ?TaxScheme $taxScheme;

    #[ORM\Column(name: 'supply_kind', type: 'string', length: 20, nullable: true, enumType: SupplyKind::class)]
    private ?SupplyKind $supplyKind;

    #[ORM\Column(name: 'tax_name', type: 'string', length: TaxDecision::MAX_NAME_LENGTH, nullable: true)]
    private ?string $taxName;

    /**
     * @internal lines are created from a receipt when an order is placed
     */
    public function __construct(
        #[ORM\Column(name: 'position', type: 'integer')]
        private int $position,
        #[ORM\Column(name: 'kind', length: 20, enumType: OrderLineKind::class)]
        private OrderLineKind $kind,
        #[ORM\Embedded(class: OrderLineText::class, columnPrefix: false)]
        private OrderLineText $text,
        #[ORM\Embedded(class: OrderLineAmounts::class, columnPrefix: false)]
        private OrderLineAmounts $amounts,
        ?TaxDecision $tax = null,
        #[ORM\Embedded(class: OrderLineOrigin::class, columnPrefix: false)]
        private OrderLineOrigin $origin = new OrderLineOrigin(),
    ) {
        $this->taxCategory = $tax?->category;
        $this->taxRatePpm = $tax?->ratePpm;
        $this->taxJurisdiction = $tax?->jurisdiction->code();
        $this->taxScheme = $tax?->scheme;
        $this->taxName = $tax?->taxName;
        $this->supplyKind = $tax?->supplyKind;
    }

    /**
     * @internal called once by the order that holds the line
     */
    public function attachTo(Order $order): void
    {
        if (isset($this->order)) {
            throw new \LogicException('An order line belongs to one order.');
        }
        $this->order = $order;
    }

    /**
     * @internal set while the order is placed, before the line is stored
     */
    public function shareDiscount(int $cents): void
    {
        if (isset($this->order)) {
            throw new \LogicException('A stored order line never changes.');
        }
        $this->discountShareMinor = $cents;
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getOrder(): Order
    {
        return $this->order;
    }

    public function getPosition(): int
    {
        return $this->position;
    }

    public function getKind(): OrderLineKind
    {
        return $this->kind;
    }

    public function getLabel(): string
    {
        return $this->text->label;
    }

    public function getDescription(): ?string
    {
        return $this->text->description;
    }

    public function getGroupKey(): ?string
    {
        return $this->text->groupKey;
    }

    public function getGroupTitle(): ?string
    {
        return $this->text->groupTitle;
    }

    public function getItemTitle(): ?string
    {
        return $this->text->itemTitle;
    }

    /**
     * The title of a row ends with it. A group inside a row counts its own rows.
     */
    #[\Override]
    public function getRow(): ?int
    {
        $isInGroup = $this->text->groupKey !== null && ! str_contains($this->text->groupKey, '.');

        return $isInGroup && preg_match('/ (\d+)$/', (string) $this->text->itemTitle, $number) === 1 ? (int) $number[1] : null;
    }

    #[\Override]
    public function getArticleNumber(): ?string
    {
        return $this->text->articleNumber;
    }

    #[\Override]
    public function getCustomerText(): ?string
    {
        return $this->origin->customerText;
    }

    #[\Override]
    public function getContents(): ?string
    {
        return $this->origin->contents;
    }

    public function getQuantity(): int
    {
        return $this->amounts->quantity;
    }

    public function getUnitPriceMinor(): int
    {
        return $this->amounts->unitPriceMinor;
    }

    public function isUnitPriceIncludingTax(): bool
    {
        return $this->amounts->unitPriceIncludesTax;
    }

    public function getDiscountShareMinor(): int
    {
        return $this->discountShareMinor;
    }

    public function getNetMinor(): int
    {
        return $this->amounts->netMinor;
    }

    public function getTaxMinor(): int
    {
        return $this->amounts->taxMinor;
    }

    public function getGrossMinor(): int
    {
        return $this->amounts->grossMinor;
    }

    public function getGross(): Money
    {
        return new Money($this->amounts->grossMinor, $this->order->getCurrency());
    }

    public function getTaxDecision(): ?TaxDecision
    {
        if ($this->taxCategory === null || $this->taxRatePpm === null || $this->taxJurisdiction === null || $this->taxScheme === null || $this->taxName === null) {
            return null;
        }

        return new TaxDecision($this->taxCategory, $this->taxRatePpm, TaxJurisdiction::fromCode($this->taxJurisdiction), $this->taxScheme, $this->supplyKind, $this->taxName);
    }

    public function getSourceField(): ?string
    {
        return $this->origin->sourceField;
    }

    public function getSourceKey(): ?string
    {
        return $this->origin->sourceKey;
    }

    public function getSourceOption(): ?string
    {
        return $this->origin->sourceOption;
    }

    public function getItemReference(): ?string
    {
        return $this->origin->itemReference;
    }
}
