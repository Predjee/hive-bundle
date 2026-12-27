<?php

declare(strict_types=1);

namespace Yiggle\Hive\Ordering\Domain\Model;

use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Uid\Uuid;

/**
 * What one other system knows about one order. It is stored together with the order, so an order that has to be told
 * about is never forgotten; it is due while the system knows another state than the order has.
 *
 * @internal
 */
#[ORM\Entity]
#[ORM\Table(name: 'hive_order_handovers')]
#[ORM\UniqueConstraint(name: 'hive_order_handovers_system', columns: ['order_id', 'system_name'])]
#[ORM\Index(name: 'hive_order_handovers_reference', columns: ['system_name', 'reference'])]
#[ORM\Index(name: 'hive_order_handovers_next_try', columns: ['next_try_at'])]
final class OrderHandover
{
    /**
     * Fewer failures are a system that is away for a moment, and no news for an editor.
     */
    public const int STUCK_AFTER = 3;

    public const int MAX_PROBLEM_LENGTH = 1000;

    private const int FIRST_WAIT_MINUTES = 5;

    private const int LONGEST_WAIT_MINUTES = 1440;

    #[ORM\Id]
    #[ORM\Column(name: 'id', type: 'string', length: 36)]
    private string $id;

    #[ORM\Column(name: 'told_state', length: 20, nullable: true, enumType: OrderState::class)]
    private ?OrderState $told = null;

    #[ORM\Column(name: 'known_since', type: 'datetime_immutable', nullable: true)]
    private ?\DateTimeImmutable $knownSince = null;

    #[ORM\Column(name: 'reference', length: 255, nullable: true)]
    private ?string $reference = null;

    #[ORM\Column(name: 'url', length: 2000, nullable: true)]
    private ?string $url = null;

    #[ORM\Column(name: 'attempts', type: 'integer')]
    private int $attempts = 0;

    #[ORM\Column(name: 'problem', length: self::MAX_PROBLEM_LENGTH, nullable: true)]
    private ?string $problem = null;

    /**
     * Told again although the state is known, such as after a second refund of a part.
     */
    #[ORM\Column(name: 'again', type: 'boolean')]
    private bool $again = false;

    public function __construct(
        #[ORM\ManyToOne(targetEntity: Order::class)]
        #[ORM\JoinColumn(name: 'order_id', referencedColumnName: 'id', nullable: false, onDelete: 'CASCADE')]
        private Order $order,
        #[ORM\Column(name: 'system_name', length: 64)]
        private string $system,
        #[ORM\Column(name: 'next_try_at', type: 'datetime_immutable')]
        private \DateTimeImmutable $nextTryAt,
    ) {
        $this->id = Uuid::v7()->toRfc4122();
    }

    public function getId(): string
    {
        return $this->id;
    }

    public function getOrder(): Order
    {
        return $this->order;
    }

    public function getSystem(): string
    {
        return $this->system;
    }

    public function getReference(): ?string
    {
        return $this->reference;
    }

    public function getUrl(): ?string
    {
        return $this->url;
    }

    /**
     * Why the system does not want it; null when it takes orders or gives no answer.
     */
    public function getProblem(): ?string
    {
        return $this->problem;
    }

    public function getNextTryAt(): \DateTimeImmutable
    {
        return $this->nextTryAt;
    }

    public function isStuck(): bool
    {
        return $this->problem !== null || $this->attempts >= self::STUCK_AFTER;
    }

    /**
     * An online order waits for its payment, and one that was cancelled before the system heard of it stays unknown there.
     */
    public function isBehind(): bool
    {
        $state = $this->order->getState();
        $waitsForPayment = $state === OrderState::Placed && $this->order->getPaymentMethod() === OrderPaymentMethod::Online && $this->order->getTotal()->minor > 0;

        return $this->again || ($this->told !== $state && ! $waitsForPayment && ($this->told !== null || $state !== OrderState::Cancelled));
    }

    /**
     * @param OrderState $state as it was handed over; the order may have moved on since
     */
    public function taken(OrderState $state, string $reference, ?string $url, \DateTimeImmutable $at): void
    {
        $this->told = $state;
        $this->knownSince ??= $at;
        $this->reference = $reference;
        $this->url = $url;
        $this->attempts = 0;
        $this->problem = null;
        $this->nextTryAt = $at;
        $this->again = false;
    }

    public function refused(string $problem, \DateTimeImmutable $at): void
    {
        ++$this->attempts;
        $this->problem = mb_substr($problem, 0, self::MAX_PROBLEM_LENGTH);
        $this->nextTryAt = $at;
    }

    /**
     * Each wait is three times the one before, up to a day.
     */
    public function unanswered(\DateTimeImmutable $at): void
    {
        $minutes = min(self::FIRST_WAIT_MINUTES * 3 ** min($this->attempts, 10), self::LONGEST_WAIT_MINUTES);
        ++$this->attempts;
        $this->nextTryAt = $at->modify(\sprintf('+%d minutes', $minutes));
    }

    public function tryAgain(\DateTimeImmutable $at): void
    {
        $this->attempts = 0;
        $this->problem = null;
        $this->nextTryAt = $at;
        $this->again = true;
    }
}
