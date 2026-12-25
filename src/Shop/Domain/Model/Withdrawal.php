<?php

declare(strict_types=1);

namespace Yiggle\Hive\Shop\Domain\Model;

use Doctrine\ORM\Mapping as ORM;
use Yiggle\Hive\Ordering\Domain\Model\Order;
use Yiggle\Hive\Submission\Domain\Model\Submission;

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
    #[ORM\Column(name: 'settled_at', type: 'datetime_immutable', nullable: true)]
    private ?\DateTimeImmutable $settledAt = null;

    public function __construct(
        #[ORM\Id]
        #[ORM\OneToOne(targetEntity: Submission::class)]
        #[ORM\JoinColumn(name: 'submission_uuid', referencedColumnName: 'uuid', nullable: false, onDelete: 'CASCADE')]
        private Submission $submission,
        #[ORM\ManyToOne(targetEntity: Order::class)]
        #[ORM\JoinColumn(name: 'order_id', referencedColumnName: 'id', nullable: false, onDelete: 'CASCADE')]
        private Order $order,
    ) {
    }

    public function getSubmission(): Submission
    {
        return $this->submission;
    }

    public function getOrder(): Order
    {
        return $this->order;
    }

    public function getReceivedAt(): \DateTimeImmutable
    {
        return $this->submission->getCreatedAt();
    }

    public function isOpen(): bool
    {
        return $this->settledAt === null;
    }

    public function settle(\DateTimeImmutable $at): void
    {
        $this->settledAt ??= $at;
    }
}
