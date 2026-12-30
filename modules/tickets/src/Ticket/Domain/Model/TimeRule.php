<?php

declare(strict_types=1);

namespace Yiggle\Hive\Ticket\Domain\Model;

use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Uid\Uuid;
use Yiggle\Hive\Ticket\Domain\CalendarDay;

/**
 * When people can come in a period: the usual week, or what is different from it for a season, a week or one day.
 *
 * @internal
 */
#[ORM\Entity]
#[ORM\Table(name: 'hive_ticket_time_rules')]
class TimeRule
{
    #[ORM\Id]
    #[ORM\Column(name: 'id', length: 36)]
    private string $id;

    /**
     * Such as `2027-07-10`, null for the usual week that has no first day.
     */
    #[ORM\Column(name: 'first_day', length: 10, nullable: true)]
    private ?string $firstDay = null;

    #[ORM\Column(name: 'last_day', length: 10, nullable: true)]
    private ?string $lastDay = null;

    /**
     * @var Collection<int, TimeRuleHours>
     */
    #[ORM\OneToMany(targetEntity: TimeRuleHours::class, mappedBy: 'rule', cascade: ['persist'], orphanRemoval: true)]
    #[ORM\OrderBy([
        'weekday' => 'ASC',
        'starts' => 'ASC',
    ])]
    private Collection $hours;

    /**
     * @param Part|null $part with times of its own, null for the times of the event
     */
    public function __construct(
        #[ORM\ManyToOne(targetEntity: Occasion::class)]
        #[ORM\JoinColumn(name: 'occasion_id', referencedColumnName: 'id', nullable: false, onDelete: 'CASCADE')]
        private Occasion $occasion,
        #[ORM\ManyToOne(targetEntity: Part::class)]
        #[ORM\JoinColumn(name: 'part_id', referencedColumnName: 'id', nullable: true, onDelete: 'CASCADE')]
        private ?Part $part,
        #[ORM\Column(name: 'is_usual', type: Types::BOOLEAN)]
        private bool $usual,
        #[ORM\Column(name: 'name', length: Occasion::MAX_LENGTH)]
        private string $name = '',
    ) {
        $this->id = Uuid::v7()->toRfc4122();
        $this->hours = new ArrayCollection();
    }

    public function getId(): string
    {
        return $this->id;
    }

    public function getOccasion(): Occasion
    {
        return $this->occasion;
    }

    public function getPart(): ?Part
    {
        return $this->part;
    }

    /**
     * The week that counts when nothing else does.
     */
    public function isUsual(): bool
    {
        return $this->usual;
    }

    public function getName(): string
    {
        return $this->name;
    }

    public function getFirstDay(): ?string
    {
        return $this->firstDay;
    }

    public function getLastDay(): ?string
    {
        return $this->lastDay;
    }

    public function rename(string $name): void
    {
        $this->name = $name;
    }

    public function last(?string $firstDay, ?string $lastDay): void
    {
        if ($firstDay !== null && $lastDay !== null && $firstDay > $lastDay) {
            throw new \InvalidArgumentException('It ends after it starts.');
        }
        $this->firstDay = $firstDay;
        $this->lastDay = $lastDay;
    }

    /**
     * @return list<TimeRuleHours> none on a day that is closed
     */
    public function getHours(): array
    {
        return array_values($this->hours->toArray());
    }

    /**
     * @param int $weekday 1 for Monday to 7 for Sunday
     *
     * @return list<TimeRuleHours>
     */
    public function hoursOn(int $weekday): array
    {
        return array_values(array_filter($this->getHours(), static fn (TimeRuleHours $hours): bool => $hours->getWeekday() === $weekday));
    }

    public function openOn(int $weekday, string $starts, string $ends, ?int $minutes = null): TimeRuleHours
    {
        $hours = new TimeRuleHours($this, $weekday, $starts, $ends, $minutes);
        $this->hours->add($hours);

        return $hours;
    }

    public function closeEveryDay(): void
    {
        $this->hours->clear();
    }

    public function copyFor(Occasion $occasion, ?Part $part): self
    {
        $copy = new self($occasion, $part, $this->usual, $this->name);
        $copy->last($this->firstDay, $this->lastDay);
        foreach ($this->getHours() as $hours) {
            $copy->openOn($hours->getWeekday(), $hours->getStarts(), $hours->getEnds(), $hours->getMinutes())
                ->offer($hours->getPlaces(), $hours->getSurchargeMinor());
        }

        return $copy;
    }

    /**
     * @param string $day such as `2027-07-24`
     */
    public function countsOn(string $day): bool
    {
        return ($this->firstDay === null || $day >= $this->firstDay) && ($this->lastDay === null || $day <= $this->lastDay);
    }

    /**
     * One day says more about that day than a season does, and a season more than the usual week.
     */
    public function comesBefore(self $other): bool
    {
        return $this->span() === $other->span() ? $this->id > $other->id : $this->span() < $other->span();
    }

    private function span(): int
    {
        return $this->usual || $this->firstDay === null || $this->lastDay === null ? \PHP_INT_MAX : new CalendarDay($this->firstDay)->daysUntil(new CalendarDay($this->lastDay));
    }
}
