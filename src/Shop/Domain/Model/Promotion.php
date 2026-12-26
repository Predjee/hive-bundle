<?php

declare(strict_types=1);

namespace Yiggle\Hive\Shop\Domain\Model;

use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Uid\Uuid;
use Yiggle\Hive\Catalog\Domain\Model\Labels;
use Yiggle\Hive\Shared\Domain\Money\Money;
use Yiggle\Hive\Shop\Domain\CoveringInterface;

/**
 * Of every so many units, the cheapest for less or for nothing: "3 for 2" is a hundred percent off every third.
 *
 * @internal
 */
#[ORM\Entity]
#[ORM\Table(name: 'hive_shop_promotions')]
final class Promotion implements CoveringInterface
{
    use Covering;

    #[ORM\Id]
    #[ORM\Column(name: 'id', length: 36)]
    private string $id;

    /**
     * @var array<string, string> by locale
     */
    #[ORM\Column(name: 'names', type: 'json')]
    private array $names;

    #[ORM\Column(name: 'every_units', type: Types::INTEGER)]
    private int $every = 3;

    #[ORM\Column(name: 'percent', type: Types::SMALLINT)]
    private int $percent = 100;

    #[ORM\Column(name: 'starts_at', type: Types::DATETIME_IMMUTABLE, nullable: true)]
    private ?\DateTimeImmutable $startsAt = null;

    #[ORM\Column(name: 'ends_at', type: Types::DATETIME_IMMUTABLE, nullable: true)]
    private ?\DateTimeImmutable $endsAt = null;

    #[ORM\Column(name: 'is_active', type: 'boolean')]
    private bool $active = true;

    /**
     * When cached pages last heard of it.
     */
    #[ORM\Column(name: 'shown_at', type: Types::DATETIME_IMMUTABLE, nullable: true)]
    private ?\DateTimeImmutable $shownAt = null;

    public function __construct(Labels $names)
    {
        $this->id = Uuid::v7()->toRfc4122();
        $this->names = $names->all();
    }

    public function getId(): string
    {
        return $this->id;
    }

    /**
     * What visitors read, such as "3 for 2".
     */
    public function getNames(): Labels
    {
        return Labels::of($this->names);
    }

    public function rename(Labels $names): void
    {
        $this->names = $names->all();
    }

    public function getEvery(): int
    {
        return $this->every;
    }

    public function getPercent(): int
    {
        return $this->percent;
    }

    /**
     * @param int $every   of how many units the cheapest is for less
     * @param int $percent off that one; a hundred gives it away
     */
    public function give(int $every, int $percent): void
    {
        if ($every < 2 || $percent < 1 || $percent > 100) {
            throw new \InvalidArgumentException('A promotion takes 1 to 100% off one of two units or more.');
        }
        $this->every = $every;
        $this->percent = $percent;
    }

    public function priceOf(Money $price): Money
    {
        return new Money(intdiv($price->minor * (100 - $this->percent) + 50, 100), $price->currency);
    }

    public function getStartsAt(): ?\DateTimeImmutable
    {
        return $this->startsAt;
    }

    public function getEndsAt(): ?\DateTimeImmutable
    {
        return $this->endsAt;
    }

    /**
     * @param \DateTimeImmutable|null $from  null when it needs no beginning
     * @param \DateTimeImmutable|null $until null until somebody ends it
     */
    public function last(?\DateTimeImmutable $from, ?\DateTimeImmutable $until): void
    {
        if ($from !== null && $until !== null && $until <= $from) {
            throw new \InvalidArgumentException('A promotion ends after it starts.');
        }
        $this->startsAt = $from;
        $this->endsAt = $until;
    }

    public function hasEnded(\DateTimeImmutable $at): bool
    {
        return $this->endsAt !== null && $this->endsAt <= $at;
    }

    public function isActive(): bool
    {
        return $this->active;
    }

    public function activate(bool $active): void
    {
        $this->active = $active;
    }

    public function isOn(\DateTimeImmutable $at): bool
    {
        return $this->active && ($this->startsAt === null || $this->startsAt <= $at) && ! $this->hasEnded($at);
    }

    /**
     * Whether it began or ended since cached pages heard of it.
     */
    public function hasTurned(\DateTimeImmutable $at): bool
    {
        return array_any([$this->startsAt, $this->endsAt], fn (?\DateTimeImmutable $moment): bool => $moment !== null && $moment <= $at && ($this->shownAt === null || $this->shownAt < $moment));
    }

    public function shown(\DateTimeImmutable $at): void
    {
        $this->shownAt = $at;
    }
}
