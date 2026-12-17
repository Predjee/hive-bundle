<?php

declare(strict_types=1);

namespace Yiggle\Hive\Ordering\Domain\Model;

use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Uid\Uuid;

/**
 * Money an editor recorded by hand for an order paid outside the site. Only its order creates one.
 *
 * @internal
 */
#[ORM\Entity]
#[ORM\Table(name: 'hive_order_received_payments')]
final class ReceivedPayment
{
    public const int MAX_REASON_LENGTH = 255;

    #[ORM\Id]
    #[ORM\Column(name: 'id', type: 'string', length: 36)]
    private string $id;

    public function __construct(
        #[ORM\ManyToOne(targetEntity: Order::class, inversedBy: 'receivedPayments')]
        #[ORM\JoinColumn(name: 'order_id', referencedColumnName: 'id', nullable: false, onDelete: 'CASCADE')]
        private Order $order,
        #[ORM\Column(name: 'kind', length: 20, enumType: ReceivedPaymentKind::class)]
        private ReceivedPaymentKind $kind,
        #[ORM\Column(name: 'amount_cents', type: 'integer')]
        private int $amountMinor,
        #[ORM\Column(name: 'received_on', type: 'date_immutable')]
        private \DateTimeImmutable $receivedOn,
        #[ORM\Column(name: 'recorded_at', type: 'datetime_immutable')]
        private \DateTimeImmutable $recordedAt,
        #[ORM\Column(name: 'reason', type: 'string', length: self::MAX_REASON_LENGTH, nullable: true)]
        private ?string $reason = null,
    ) {
        if ($amountMinor <= 0) {
            throw new \InvalidArgumentException('A received amount is more than zero.');
        }
        if (($kind === ReceivedPaymentKind::Difference) !== ($reason !== null)) {
            throw new \InvalidArgumentException('A payment difference, and only a difference, has a reason.');
        }
        if ($reason !== null && ($reason === '' || mb_strlen($reason) > self::MAX_REASON_LENGTH)) {
            throw new \InvalidArgumentException('A reason holds 1 to 255 characters.');
        }
        $this->id = Uuid::v7()->toRfc4122();
        $this->receivedOn = $receivedOn->setTime(0, 0);
    }

    public function getId(): string
    {
        return $this->id;
    }

    public function getOrder(): Order
    {
        return $this->order;
    }

    public function getKind(): ReceivedPaymentKind
    {
        return $this->kind;
    }

    public function getAmountMinor(): int
    {
        return $this->amountMinor;
    }

    public function getReceivedOn(): \DateTimeImmutable
    {
        return $this->receivedOn;
    }

    public function getRecordedAt(): \DateTimeImmutable
    {
        return $this->recordedAt;
    }

    public function getReason(): ?string
    {
        return $this->reason;
    }

    public function settledMinor(): int
    {
        return $this->kind->settles($this->amountMinor);
    }
}
