<?php

declare(strict_types=1);

namespace Yiggle\Hive\Shop\Domain\Model;

use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Uid\Uuid;
use Yiggle\Hive\Shop\Domain\GiftCardMove;

/**
 * @internal
 */
#[ORM\Entity]
#[ORM\Table(name: 'hive_shop_gift_card_uses')]
#[ORM\Index(name: 'hive_shop_gift_card_uses_order', columns: ['submission_uuid'])]
final class GiftCardUse
{
    #[ORM\Id]
    #[ORM\Column(name: 'id', length: 36)]
    private string $id;

    public function __construct(
        #[ORM\ManyToOne(targetEntity: GiftCard::class, inversedBy: 'uses')]
        #[ORM\JoinColumn(name: 'card_id', nullable: false, onDelete: 'CASCADE')]
        private GiftCard $card,
        #[ORM\Column(name: 'submission_uuid', length: 36)]
        private string $submissionUuid,
        #[ORM\Column(name: 'move', length: 20, enumType: GiftCardMove::class)]
        private GiftCardMove $move,
        #[ORM\Column(name: 'amount_cents', type: Types::INTEGER)]
        private int $amountMinor,
        #[ORM\Column(name: 'moved_at', type: Types::DATETIME_IMMUTABLE)]
        private \DateTimeImmutable $movedAt,
        #[ORM\Column(name: 'refund_id', length: 36, nullable: true)]
        private ?string $refundId = null,
    ) {
        $this->id = Uuid::v7()->toRfc4122();
    }

    public function getId(): string
    {
        return $this->id;
    }

    public function getCard(): GiftCard
    {
        return $this->card;
    }

    public function getSubmissionUuid(): string
    {
        return $this->submissionUuid;
    }

    public function getMove(): GiftCardMove
    {
        return $this->move;
    }

    public function getAmountMinor(): int
    {
        return $this->amountMinor;
    }

    public function getMovedAt(): \DateTimeImmutable
    {
        return $this->movedAt;
    }

    public function getRefundId(): ?string
    {
        return $this->refundId;
    }

    public function become(GiftCardMove $move, int $amountMinor, \DateTimeImmutable $at): void
    {
        $this->move = $move;
        $this->amountMinor = $amountMinor;
        $this->movedAt = $at;
    }
}
