<?php

declare(strict_types=1);

namespace Yiggle\Hive\Shop\Domain\Model;

use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Uid\Uuid;
use Yiggle\Hive\Shared\Domain\Money\Money;
use Yiggle\Hive\Shop\Domain\GiftCardCode;
use Yiggle\Hive\Shop\Domain\GiftCardMove;

/**
 * Money somebody paid before, to order with later. Everything that happens with it is kept, so its balance can always be explained.
 *
 * @internal
 */
#[ORM\Entity]
#[ORM\Table(name: 'hive_shop_gift_cards')]
#[ORM\UniqueConstraint(name: 'hive_shop_gift_cards_code', columns: ['code'])]
#[ORM\Index(name: 'hive_shop_gift_cards_order', columns: ['sold_with'])]
final class GiftCard
{
    public const int NOTE_LENGTH = 255;

    #[ORM\Id]
    #[ORM\Column(name: 'id', length: 36)]
    private string $id;

    #[ORM\Column(name: 'code', length: 24)]
    private string $code;

    #[ORM\Column(name: 'amount_cents', type: Types::BIGINT)]
    private int $amountMinor;

    #[ORM\Column(name: 'currency', length: 3)]
    private string $currency;

    #[ORM\Column(name: 'valid_until', type: Types::DATETIME_IMMUTABLE, nullable: true)]
    private ?\DateTimeImmutable $validUntil = null;

    #[ORM\Column(name: 'blocked', type: Types::BOOLEAN, options: [
        'default' => false,
    ])]
    private bool $blocked = false;

    #[ORM\Column(name: 'note', length: self::NOTE_LENGTH, nullable: true)]
    private ?string $note = null;

    #[ORM\Column(name: 'mailed_at', type: Types::DATETIME_IMMUTABLE, nullable: true)]
    private ?\DateTimeImmutable $mailedAt = null;

    /**
     * @var Collection<int, GiftCardUse>
     */
    #[ORM\OneToMany(targetEntity: GiftCardUse::class, mappedBy: 'card', cascade: ['persist', 'detach'])]
    #[ORM\OrderBy([
        'id' => 'ASC',
    ])]
    private Collection $uses;

    public function __construct(
        Money $amount,
        #[ORM\Column(name: 'made_at', type: Types::DATETIME_IMMUTABLE)]
        private \DateTimeImmutable $madeAt,
        #[ORM\Column(name: 'email', length: 190, nullable: true)]
        private ?string $email = null,
        #[ORM\Column(name: 'sold_with', length: 36, nullable: true)]
        private ?string $soldWith = null,
    ) {
        if ($amount->minor <= 0) {
            throw new \InvalidArgumentException('A gift card holds more than nothing.');
        }
        $this->id = Uuid::v7()->toRfc4122();
        $this->code = GiftCardCode::draw();
        $this->amountMinor = $amount->minor;
        $this->currency = $amount->currency;
        $this->uses = new ArrayCollection();
    }

    public function getId(): string
    {
        return $this->id;
    }

    public function getCode(): string
    {
        return $this->code;
    }

    public function getAmount(): Money
    {
        return new Money($this->amountMinor, $this->currency);
    }

    public function getMadeAt(): \DateTimeImmutable
    {
        return $this->madeAt;
    }

    public function getEmail(): ?string
    {
        return $this->email;
    }

    /**
     * The submission of the order it was bought with; null for one an editor made.
     */
    public function getSoldWith(): ?string
    {
        return $this->soldWith;
    }

    public function getNote(): ?string
    {
        return $this->note;
    }

    public function getValidUntil(): ?\DateTimeImmutable
    {
        return $this->validUntil;
    }

    public function isBlocked(): bool
    {
        return $this->blocked;
    }

    public function describe(?string $note, ?\DateTimeImmutable $validUntil): void
    {
        $this->note = $note === null || trim($note) === '' ? null : mb_substr(trim($note), 0, self::NOTE_LENGTH);
        $this->validUntil = $validUntil;
    }

    public function block(bool $blocked): void
    {
        $this->blocked = $blocked;
    }

    public function isMailed(): bool
    {
        return $this->mailedAt !== null;
    }

    public function mailed(\DateTimeImmutable $at): void
    {
        $this->mailedAt = $at;
    }

    public function belongsTo(?string $email): void
    {
        $this->email = $email;
    }

    public function drawNewCode(): void
    {
        $this->code = GiftCardCode::draw();
        $this->mailedAt = null;
    }

    /**
     * @return list<GiftCardUse> the oldest first
     */
    public function getUses(): array
    {
        return array_values($this->uses->toArray());
    }

    public function getBalance(): Money
    {
        $moved = array_sum(array_map(static fn (GiftCardUse $use): int => $use->getMove()->of($use->getAmountMinor()), $this->getUses()));

        return new Money(max(0, $this->amountMinor + $moved), $this->currency);
    }

    public function hasExpired(\DateTimeImmutable $now): bool
    {
        return $this->validUntil !== null && $this->validUntil < $now;
    }

    public function canPay(\DateTimeImmutable $now): bool
    {
        return ! $this->blocked && ! $this->hasExpired($now) && $this->getBalance()->minor > 0;
    }

    /**
     * Keeps money for an order; again for the same order it looks anew at how much that is.
     *
     * @return int how much it pays
     */
    public function hold(string $submissionUuid, Money $due, \DateTimeImmutable $now): int
    {
        $use = $this->useBy($submissionUuid);
        if ($use?->getMove() === GiftCardMove::Used) {
            return $use->getAmountMinor();
        }
        $use?->become(GiftCardMove::Released, $use->getAmountMinor(), $now);
        if ($due->currency !== $this->currency || ! $this->canPay($now)) {
            return 0;
        }
        $pays = min($due->minor, $this->getBalance()->minor);
        if ($use === null) {
            $this->uses->add(new GiftCardUse($this, $submissionUuid, GiftCardMove::Held, $pays, $now));
        } else {
            $use->become(GiftCardMove::Held, $pays, $now);
        }

        return $pays;
    }

    /**
     * Also after a release, as the order was paid counting on it.
     */
    public function settle(string $submissionUuid, \DateTimeImmutable $now): void
    {
        $use = $this->useBy($submissionUuid);
        $use?->become(GiftCardMove::Used, $use->getAmountMinor(), $now);
    }

    public function release(string $submissionUuid, \DateTimeImmutable $now): void
    {
        $use = $this->useBy($submissionUuid);
        if ($use?->getMove() === GiftCardMove::Held) {
            $use->become(GiftCardMove::Released, $use->getAmountMinor(), $now);
        }
    }

    public function paidFor(string $submissionUuid): int
    {
        $use = $this->useBy($submissionUuid);

        return $use !== null && \in_array($use->getMove(), [GiftCardMove::Held, GiftCardMove::Used], true) ? $use->getAmountMinor() : 0;
    }

    public function giveBack(string $submissionUuid, int $minor, string $refundId, \DateTimeImmutable $now): void
    {
        $known = array_any($this->getUses(), static fn (GiftCardUse $use): bool => $use->getRefundId() === $refundId);
        if (! $known && $minor > 0) {
            $this->uses->add(new GiftCardUse($this, $submissionUuid, GiftCardMove::Returned, $minor, $now, $refundId));
        }
    }

    private function useBy(string $submissionUuid): ?GiftCardUse
    {
        return array_find($this->getUses(), static fn (GiftCardUse $use): bool => $use->getSubmissionUuid() === $submissionUuid && $use->getMove() !== GiftCardMove::Returned);
    }
}
