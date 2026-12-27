<?php

declare(strict_types=1);

namespace Yiggle\Hive\Warehouse\Domain\Model;

use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Uid\Uuid;
use Yiggle\Hive\Warehouse\Domain\MoveKind;

/**
 * What happened to goods, so somebody can find out where they went. It holds the codes as they were then.
 *
 * @internal
 */
#[ORM\Entity]
#[ORM\Table(name: 'hive_warehouse_moves')]
#[ORM\Index(name: 'hive_warehouse_moves_item', columns: ['item_id', 'moved_at'])]
#[ORM\Index(name: 'hive_warehouse_moves_order', columns: ['order_id'])]
final class GoodsMove
{
    #[ORM\Id]
    #[ORM\Column(name: 'id', length: 36)]
    private string $id;

    #[ORM\Column(name: 'moved_at', type: 'datetime_immutable')]
    private \DateTimeImmutable $movedAt;

    #[ORM\Column(name: 'moved_by', type: 'integer', nullable: true)]
    private ?int $movedBy = null;

    #[ORM\Column(name: 'order_id', length: 100, nullable: true)]
    private ?string $orderId = null;

    #[ORM\Column(name: 'reference', length: 60, nullable: true)]
    private ?string $reference = null;

    /**
     * @param int $units less than zero when a count found fewer
     */
    public function __construct(
        #[ORM\Column(name: 'kind', length: 20, enumType: MoveKind::class)]
        private MoveKind $kind,
        #[ORM\Column(name: 'item_id', length: 36)]
        private string $itemId,
        #[ORM\Column(name: 'units', type: 'integer')]
        private int $units,
        #[ORM\Column(name: 'from_code', length: Place::MAX_LENGTH, nullable: true)]
        private ?string $from = null,
        #[ORM\Column(name: 'to_code', length: Place::MAX_LENGTH, nullable: true)]
        private ?string $to = null,
    ) {
        $this->id = Uuid::v7()->toRfc4122();
        $this->movedAt = new \DateTimeImmutable();
    }

    public function by(?int $userId, \DateTimeImmutable $at): self
    {
        $this->movedBy = $userId;
        $this->movedAt = $at;

        return $this;
    }

    public function forOrder(string $orderId, string $reference): self
    {
        $this->orderId = $orderId;
        $this->reference = mb_substr($reference, 0, 60);

        return $this;
    }

    public function getId(): string
    {
        return $this->id;
    }

    public function getKind(): MoveKind
    {
        return $this->kind;
    }

    public function getItemId(): string
    {
        return $this->itemId;
    }

    public function getUnits(): int
    {
        return $this->units;
    }

    public function getFrom(): ?string
    {
        return $this->from;
    }

    public function getTo(): ?string
    {
        return $this->to;
    }

    public function getMovedAt(): \DateTimeImmutable
    {
        return $this->movedAt;
    }

    public function getMovedBy(): ?int
    {
        return $this->movedBy;
    }

    public function getOrderId(): ?string
    {
        return $this->orderId;
    }

    public function getReference(): ?string
    {
        return $this->reference;
    }
}
