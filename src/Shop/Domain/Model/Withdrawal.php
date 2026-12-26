<?php

declare(strict_types=1);

namespace Yiggle\Hive\Shop\Domain\Model;

use Doctrine\ORM\Mapping as ORM;
use Yiggle\Hive\Ordering\Domain\Model\OrderInterface;
use Yiggle\Hive\Ordering\Domain\Model\OrderState;
use Yiggle\Hive\Submission\Domain\Model\SubmissionInterface;

/**
 * A customer who withdrew from an order, or from part of it: the submission of the withdrawal form holds their words.
 * Nothing happens to the order by itself; the editor settles it.
 *
 * @internal
 */
#[ORM\Entity]
#[ORM\Table(name: 'hive_shop_withdrawals')]
#[ORM\Index(name: 'hive_shop_withdrawals_order', columns: ['order_id'])]
final class Withdrawal
{
    /**
     * An order that ended this way has nothing left to settle; one cancelled after it was paid still owes the money.
     */
    public const array ENDED = [OrderState::Cancelled, OrderState::Refunded, OrderState::ChargedBack];

    #[ORM\Column(name: 'settled_at', type: 'datetime_immutable', nullable: true)]
    private ?\DateTimeImmutable $settledAt = null;

    public function __construct(
        #[ORM\Id]
        #[ORM\OneToOne(targetEntity: SubmissionInterface::class)]
        #[ORM\JoinColumn(name: 'submission_uuid', referencedColumnName: 'uuid', nullable: false, onDelete: 'CASCADE')]
        private SubmissionInterface $submission,
        #[ORM\ManyToOne(targetEntity: OrderInterface::class)]
        #[ORM\JoinColumn(name: 'order_id', referencedColumnName: 'id', nullable: false, onDelete: 'CASCADE')]
        private OrderInterface $order,
    ) {
    }

    public function getSubmission(): SubmissionInterface
    {
        return $this->submission;
    }

    public function getOrder(): OrderInterface
    {
        return $this->order;
    }

    public function getReceivedAt(): \DateTimeImmutable
    {
        return $this->submission->getCreatedAt();
    }

    public function isOpen(): bool
    {
        return $this->settledAt === null && ! \in_array($this->order->getState(), self::ENDED, true);
    }

    public function settle(\DateTimeImmutable $at): void
    {
        $this->settledAt ??= $at;
    }
}
