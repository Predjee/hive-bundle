<?php

declare(strict_types=1);

namespace Yiggle\Hive\Picking\Domain\Model;

use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Uid\Uuid;
use Yiggle\Hive\Picking\Domain\PickedProduct;
use Yiggle\Hive\Picking\Domain\PickingRefused;

/**
 * An order in a round. While it is in one, nobody else can start on it.
 *
 * @internal
 */
#[ORM\Entity]
#[ORM\Table(name: 'hive_picking_orders')]
#[ORM\UniqueConstraint(name: 'hive_picking_orders_open', columns: ['open_order_id'])]
#[ORM\Index(name: 'hive_picking_orders_order', columns: ['order_id'])]
final class PickOrder
{
    #[ORM\Id]
    #[ORM\Column(name: 'id', length: 36)]
    private string $id;

    /**
     * The order while it is open and null afterwards, so the database refuses a second round for it.
     */
    #[ORM\Column(name: 'open_order_id', length: 100, nullable: true)]
    private ?string $openOrderId;

    /**
     * @var Collection<int, PickGoods>
     */
    #[ORM\OneToMany(targetEntity: PickGoods::class, mappedBy: 'order', cascade: ['persist'])]
    #[ORM\OrderBy([
        'position' => 'ASC',
    ])]
    private Collection $goods;

    public function __construct(
        #[ORM\ManyToOne(targetEntity: PickRound::class, inversedBy: 'orders')]
        #[ORM\JoinColumn(name: 'round_id', referencedColumnName: 'id', nullable: false, onDelete: 'CASCADE')]
        private PickRound $round,
        #[ORM\Column(name: 'order_id', length: 100)]
        private string $orderId,
        #[ORM\Column(name: 'reference', length: 60)]
        private string $reference,
        #[ORM\Column(name: 'box', type: 'smallint')]
        private int $box,
    ) {
        $this->id = Uuid::v7()->toRfc4122();
        $this->openOrderId = $orderId;
        $this->goods = new ArrayCollection();
    }

    public function getId(): string
    {
        return $this->id;
    }

    public function getRound(): PickRound
    {
        return $this->round;
    }

    /**
     * With its source, as `AllOrders` knows it.
     */
    public function getOrderId(): string
    {
        return $this->orderId;
    }

    public function getReference(): string
    {
        return $this->reference;
    }

    public function getBox(): int
    {
        return $this->box;
    }

    public function isOpen(): bool
    {
        return $this->openOrderId !== null;
    }

    public function close(): void
    {
        $this->openOrderId = null;
    }

    public function reopen(): void
    {
        $this->openOrderId = $this->orderId;
    }

    public function add(string $lineId, PickedProduct $product, int $units, int $perUnit = 1, ?string $customerText = null): void
    {
        $this->goods->add(new PickGoods($this, $lineId, $product, $units, $perUnit, $customerText));
    }

    /**
     * @return list<PickGoods>
     */
    public function goods(): array
    {
        return array_values($this->goods->toArray());
    }

    /**
     * Everything is in the box, or known not to be there.
     */
    public function isPicked(): bool
    {
        return array_all($this->goods(), static fn (PickGoods $goods): bool => $goods->isSettled());
    }

    public function isComplete(): bool
    {
        return array_all($this->goods(), static fn (PickGoods $goods): bool => $goods->isComplete());
    }

    /**
     * @throws PickingRefused while something still has to be picked, or when there is nothing to send
     */
    public function requirePacked(): void
    {
        if (! $this->isPicked()) {
            throw PickingRefused::notPicked();
        }
        if ($this->sendable() === []) {
            throw PickingRefused::emptyBox();
        }
    }

    /**
     * What can go out: of a set as many as all its parts are there for.
     *
     * @return array<string, int> units by the id of the order line, without those of which there is nothing
     */
    public function sendable(): array
    {
        $units = [];
        foreach ($this->goods() as $goods) {
            // PHP makes a number of a key that looks like one.
            $units[$goods->getLineId()] = min($units[$goods->getLineId()] ?? \PHP_INT_MAX, $goods->wholeUnits());
        }

        return array_filter($units);
    }

    /**
     * @return array<string, int> what goes out, of a set its parts
     */
    public function unitsByItem(): array
    {
        $sendable = $this->sendable();
        $units = [];
        foreach ($this->goods() as $goods) {
            $going = ($sendable[$goods->getLineId()] ?? 0) * $goods->getPerUnit();
            if ($goods->getItemId() !== null && $going > 0) {
                $units[$goods->getItemId()] = ($units[$goods->getItemId()] ?? 0) + $going;
            }
        }

        return $units;
    }
}
