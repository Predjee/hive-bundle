<?php

declare(strict_types=1);

namespace Yiggle\Hive\Ticket\Domain\Model;

use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Uid\Uuid;
use Yiggle\Hive\Ticket\Domain\PaidWith;

/**
 * Tickets sold at the entrance.
 *
 * @internal
 */
#[ORM\Entity]
#[ORM\Table(name: 'hive_ticket_sales')]
#[ORM\Index(name: 'hive_ticket_sales_day', columns: ['occasion_id', 'sold_at'])]
class DoorSale
{
    #[ORM\Id]
    #[ORM\Column(name: 'id', length: 36)]
    private string $id;

    #[ORM\Column(name: 'amount_minor', type: Types::BIGINT)]
    private int $amountMinor;

    #[ORM\Column(name: 'taken_back_at', type: Types::DATETIME_IMMUTABLE, nullable: true)]
    private ?\DateTimeImmutable $takenBackAt = null;

    #[ORM\ManyToOne(targetEntity: Occasion::class)]
    #[ORM\JoinColumn(name: 'occasion_id', referencedColumnName: 'id', nullable: false, onDelete: 'CASCADE')]
    private Occasion $occasion;

    public function __construct(
        #[ORM\ManyToOne(targetEntity: Kind::class)]
        #[ORM\JoinColumn(name: 'kind_id', referencedColumnName: 'id', nullable: false, onDelete: 'CASCADE')]
        private Kind $kind,
        #[ORM\Column(name: 'quantity', type: Types::SMALLINT)]
        private int $quantity,
        #[ORM\Column(name: 'paid_with', length: 10, enumType: PaidWith::class)]
        private PaidWith $paidWith,
        #[ORM\Column(name: 'sold_at', type: Types::DATETIME_IMMUTABLE)]
        private \DateTimeImmutable $soldAt,
        #[ORM\Column(name: 'sold_by', length: Gate::MAX_LENGTH, nullable: true)]
        private ?string $soldBy,
        ?TimeSlot $slot = null,
    ) {
        $this->id = Uuid::v7()->toRfc4122();
        $this->occasion = $kind->getOccasion();
        $this->amountMinor = $paidWith === PaidWith::Free ? 0 : $kind->priceAt($slot) * $quantity;
    }

    public function getId(): string
    {
        return $this->id;
    }

    /**
     * As they called themselves.
     */
    public function getSoldBy(): ?string
    {
        return $this->soldBy;
    }

    public function getOccasion(): Occasion
    {
        return $this->occasion;
    }

    public function getKind(): Kind
    {
        return $this->kind;
    }

    public function getQuantity(): int
    {
        return $this->quantity;
    }

    public function getAmountMinor(): int
    {
        return $this->amountMinor;
    }

    public function getPaidWith(): PaidWith
    {
        return $this->paidWith;
    }

    public function getSoldAt(): \DateTimeImmutable
    {
        return $this->soldAt;
    }

    public function getTakenBackAt(): ?\DateTimeImmutable
    {
        return $this->takenBackAt;
    }

    public function takeBack(\DateTimeImmutable $now): void
    {
        $this->takenBackAt ??= $now;
    }
}
