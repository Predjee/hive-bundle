<?php

declare(strict_types=1);

namespace Yiggle\Hive\Shop\Domain\Model;

use Doctrine\ORM\Mapping as ORM;
use Yiggle\Hive\Ordering\Domain\Model\OrderInterface;
use Yiggle\Hive\Shop\Domain\DeliveryWay;
use Yiggle\Hive\Shop\Domain\FulfilmentNotPossible;
use Yiggle\Hive\Shop\Domain\FulfilmentState;

/**
 * Getting the goods of one order to the customer. An order without goods has none.
 *
 * @internal
 */
#[ORM\Entity]
#[ORM\Table(name: 'hive_shop_fulfilments')]
#[ORM\UniqueConstraint(name: 'hive_shop_fulfilments_submission', columns: ['submission_uuid'])]
#[ORM\Index(name: 'hive_shop_fulfilments_state', columns: ['state'])]
final class Fulfilment
{
    public const int MAX_LINK_LENGTH = 2000;

    public const int MAX_POINT_LENGTH = 60;

    #[ORM\Column(name: 'state', length: 20, enumType: FulfilmentState::class)]
    private FulfilmentState $state = FulfilmentState::Open;

    #[ORM\Column(name: 'tracking_url', length: self::MAX_LINK_LENGTH, nullable: true)]
    private ?string $trackingUrl = null;

    #[ORM\Column(name: 'changed_at', type: 'datetime_immutable', nullable: true)]
    private ?\DateTimeImmutable $changedAt = null;

    #[ORM\Column(name: 'review_asked_at', type: 'datetime_immutable', nullable: true)]
    private ?\DateTimeImmutable $reviewAskedAt = null;

    /**
     * The delivery method, for its label. It can be gone.
     */
    #[ORM\Column(name: 'method_id', length: 36, nullable: true)]
    private ?string $methodId = null;

    #[ORM\Column(name: 'pickup_point', length: self::MAX_POINT_LENGTH, nullable: true)]
    private ?string $pickupPoint = null;

    public function __construct(
        #[ORM\Id]
        #[ORM\OneToOne(targetEntity: OrderInterface::class)]
        #[ORM\JoinColumn(name: 'order_id', referencedColumnName: 'id', nullable: false, onDelete: 'CASCADE')]
        private OrderInterface $order,
        #[ORM\Column(name: 'submission_uuid', length: 36)]
        private string $submissionUuid,
        #[ORM\Column(name: 'way', length: 20, enumType: DeliveryWay::class)]
        private DeliveryWay $way = DeliveryWay::Send,
        #[ORM\Column(name: 'method', length: 255, nullable: true)]
        private ?string $method = null,
        #[ORM\Column(name: 'before_payment', type: 'boolean')]
        private bool $beforePayment = false,
    ) {
    }

    public function getOrder(): OrderInterface
    {
        return $this->order;
    }

    public function getOrderId(): string
    {
        return $this->order->getId();
    }

    public function getSubmissionUuid(): string
    {
        return $this->submissionUuid;
    }

    public function getWay(): DeliveryWay
    {
        return $this->way;
    }

    /**
     * The name of the delivery method as the customer chose it.
     */
    public function getMethod(): ?string
    {
        return $this->method;
    }

    /**
     * @param string|null $pickupPoint the id of where the customer collects it
     */
    public function goBy(?string $methodId, ?string $pickupPoint): void
    {
        $this->methodId = $methodId;
        $this->pickupPoint = $pickupPoint;
    }

    public function getMethodId(): ?string
    {
        return $this->methodId;
    }

    public function getPickupPoint(): ?string
    {
        return $this->pickupPoint;
    }

    /**
     * Whether it is got ready before an order by transfer or in cash is paid.
     */
    public function isBeforePayment(): bool
    {
        return $this->beforePayment;
    }

    public function getState(): FulfilmentState
    {
        return $this->state;
    }

    public function getTrackingUrl(): ?string
    {
        return $this->trackingUrl;
    }

    public function getChangedAt(): ?\DateTimeImmutable
    {
        return $this->changedAt;
    }

    /**
     * When the customer was asked what they think of it; once per order.
     */
    public function getReviewAskedAt(): ?\DateTimeImmutable
    {
        return $this->reviewAskedAt;
    }

    public function reviewAsked(\DateTimeImmutable $at): void
    {
        $this->reviewAskedAt = $at;
    }

    public function mayMoveTo(FulfilmentState $state): bool
    {
        return \in_array($state, $this->state->next($this->way), true);
    }

    /**
     * @throws FulfilmentNotPossible
     */
    public static function checkedLink(?string $trackingUrl): ?string
    {
        return $trackingUrl === null || (\strlen($trackingUrl) <= self::MAX_LINK_LENGTH && preg_match('~^https?://[^\s/]+~i', $trackingUrl) === 1) ? $trackingUrl : throw FulfilmentNotPossible::noLink();
    }

    /**
     * @throws FulfilmentNotPossible
     */
    public function moveTo(FulfilmentState $state, \DateTimeImmutable $at, ?string $trackingUrl = null): void
    {
        if (! $this->mayMoveTo($state)) {
            throw FulfilmentNotPossible::alreadyMoved();
        }
        self::checkedLink($trackingUrl);
        $this->state = $state;
        $this->trackingUrl = $state === FulfilmentState::Sent ? $trackingUrl : null;
        $this->changedAt = $at;
    }
}
