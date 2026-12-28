<?php

declare(strict_types=1);

namespace Yiggle\Hive\Picking\Domain\Model;

use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Uid\Uuid;
use Yiggle\Hive\Picking\Domain\PickingRefused;

/**
 * One walk past the shelves, for the goods of several orders at once. Each order has a box of its own.
 *
 * @internal
 */
#[ORM\Entity]
#[ORM\Table(name: 'hive_picking_rounds')]
#[ORM\Index(name: 'hive_picking_rounds_finished', columns: ['finished_at'])]
final class PickRound
{
    #[ORM\Id]
    #[ORM\Column(name: 'id', length: 36)]
    private string $id;

    #[ORM\Column(name: 'finished_at', type: 'datetime_immutable', nullable: true)]
    private ?\DateTimeImmutable $finishedAt = null;

    /**
     * @var Collection<int, PickOrder>
     */
    #[ORM\OneToMany(targetEntity: PickOrder::class, mappedBy: 'round', cascade: ['persist'])]
    #[ORM\OrderBy([
        'box' => 'ASC',
    ])]
    private Collection $orders;

    /**
     * @param int|null $pickerId the Sulu user who picks
     */
    public function __construct(
        #[ORM\Column(name: 'picker_id', type: 'integer', nullable: true)]
        private ?int $pickerId,
        #[ORM\Column(name: 'started_at', type: 'datetime_immutable')]
        private \DateTimeImmutable $startedAt,
    ) {
        $this->id = Uuid::v7()->toRfc4122();
        $this->orders = new ArrayCollection();
    }

    public function getId(): string
    {
        return $this->id;
    }

    public function getPickerId(): ?int
    {
        return $this->pickerId;
    }

    public function getStartedAt(): \DateTimeImmutable
    {
        return $this->startedAt;
    }

    public function isFinished(): bool
    {
        return $this->finishedAt !== null;
    }

    public function add(string $orderId, string $reference): PickOrder
    {
        $added = new PickOrder($this, $orderId, mb_substr($reference, 0, 60), $this->orders->count() + 1);
        $this->orders->add($added);

        return $added;
    }

    /**
     * @return array<string, array<string, int>|null> by order the units in its box, null while it is not picked; an empty box is left out
     */
    public function boxes(): array
    {
        $boxes = [];
        foreach ($this->orders() as $order) {
            $boxes[$order->getOrderId()] = $order->isPicked() ? $order->sendable() : null;
        }

        return array_filter($boxes, static fn (?array $units): bool => $units !== []);
    }

    /**
     * @return list<PickOrder> that are still in it, by box
     */
    public function orders(): array
    {
        return array_values($this->orders->filter(static fn (PickOrder $order): bool => $order->isOpen())->toArray());
    }

    /**
     * Also once its box is packed.
     */
    public function had(string $orderId): bool
    {
        return $this->orders->exists(static fn (int $position, PickOrder $order): bool => $order->getOrderId() === $orderId);
    }

    /**
     * @throws PickingRefused
     */
    public function order(string $orderId): PickOrder
    {
        return array_find($this->orders(), static fn (PickOrder $order): bool => $order->getOrderId() === $orderId) ?? throw PickingRefused::notInRound();
    }

    /**
     * So many units of one product are in the boxes now, the first box first: that way a shortage leaves as few orders waiting as it can.
     *
     * @param bool $noMore there are no more on the shelf
     */
    public function pick(string $product, int $units, bool $noMore): void
    {
        foreach ($this->orders() as $order) {
            foreach ($order->goods() as $goods) {
                if ($goods->product() === $product) {
                    $units -= $goods->pick($units, $noMore);
                }
            }
        }
    }

    /**
     * The order goes out, or back to those that wait.
     *
     * @throws PickingRefused
     */
    public function close(string $orderId, \DateTimeImmutable $at): void
    {
        $this->order($orderId)->close();
        if ($this->orders() === []) {
            $this->finishedAt = $at;
        }
    }

    /**
     * @throws PickingRefused
     */
    public function closed(string $orderId): PickOrder
    {
        return array_find($this->orders->toArray(), static fn (PickOrder $order): bool => $order->getOrderId() === $orderId && ! $order->isOpen()) ?? throw PickingRefused::notInRound();
    }

    /**
     * It did not go out after all.
     *
     * @throws PickingRefused
     */
    public function takeBack(string $orderId): void
    {
        $this->closed($orderId)->reopen();
        $this->finishedAt = null;
    }
}
