<?php

declare(strict_types=1);

namespace Yiggle\Hive\Picking\Domain\Model;

use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Uid\Uuid;
use Yiggle\Hive\Picking\Domain\PickedProduct;

/**
 * Units of one product for one line of an order; a set has one for each of its parts.
 *
 * @internal
 */
#[ORM\Entity]
#[ORM\Table(name: 'hive_picking_goods')]
final class PickGoods
{
    #[ORM\Id]
    #[ORM\Column(name: 'id', length: 36)]
    private string $id;

    #[ORM\Column(name: 'position', type: 'smallint')]
    private int $position;

    #[ORM\Column(name: 'product', length: 36)]
    private string $product;

    #[ORM\Column(name: 'item_id', length: 36, nullable: true)]
    private ?string $itemId;

    #[ORM\Column(name: 'label', length: 255)]
    private string $label;

    #[ORM\Column(name: 'article_number', length: 100, nullable: true)]
    private ?string $articleNumber;

    #[ORM\Column(name: 'picked', type: 'integer')]
    private int $picked = 0;

    #[ORM\Column(name: 'short', type: 'boolean')]
    private bool $short = false;

    /**
     * @param int $perUnit how many go in one unit of the line
     */
    public function __construct(
        #[ORM\ManyToOne(targetEntity: PickOrder::class, inversedBy: 'goods')]
        #[ORM\JoinColumn(name: 'pick_order_id', referencedColumnName: 'id', nullable: false, onDelete: 'CASCADE')]
        private PickOrder $order,
        #[ORM\Column(name: 'line_id', type: 'integer')]
        private int $lineId,
        PickedProduct $product,
        #[ORM\Column(name: 'units', type: 'integer')]
        private int $units,
        #[ORM\Column(name: 'per_unit', type: 'integer')]
        private int $perUnit = 1,
        #[ORM\Column(name: 'customer_text', type: 'text', nullable: true)]
        private ?string $customerText = null,
    ) {
        $this->id = Uuid::v7()->toRfc4122();
        $this->position = \count($order->goods());
        $this->product = $product->key();
        $this->itemId = $product->itemId;
        $this->label = mb_substr($product->label, 0, 255);
        $this->articleNumber = $product->articleNumber === null ? null : mb_substr($product->articleNumber, 0, 100);
    }

    public function getId(): string
    {
        return $this->id;
    }

    public function getOrder(): PickOrder
    {
        return $this->order;
    }

    public function getPosition(): int
    {
        return $this->position;
    }

    public function getLineId(): int
    {
        return $this->lineId;
    }

    /**
     * What goods of the same product share.
     */
    public function product(): string
    {
        return $this->product;
    }

    public function getItemId(): ?string
    {
        return $this->itemId;
    }

    public function getLabel(): string
    {
        return $this->label;
    }

    public function getArticleNumber(): ?string
    {
        return $this->articleNumber;
    }

    public function getCustomerText(): ?string
    {
        return $this->customerText;
    }

    public function getUnits(): int
    {
        return $this->units;
    }

    public function getPicked(): int
    {
        return $this->picked;
    }

    /**
     * @return int how many of the units went in here
     */
    public function pick(int $units, bool $noMore): int
    {
        $this->picked = max(0, min($this->units, $units));
        $this->short = $noMore && ! $this->isComplete();

        return $this->picked;
    }

    public function isComplete(): bool
    {
        return $this->picked === $this->units;
    }

    public function isShort(): bool
    {
        return $this->short;
    }

    public function isSettled(): bool
    {
        return $this->short || $this->isComplete();
    }

    /**
     * Units of the order line this is enough for.
     */
    public function wholeUnits(): int
    {
        return intdiv($this->picked, $this->perUnit);
    }
}
