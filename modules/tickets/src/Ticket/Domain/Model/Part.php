<?php

declare(strict_types=1);

namespace Yiggle\Hive\Ticket\Domain\Model;

use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Uid\Uuid;
use Yiggle\Hive\Ticket\Domain\Admission;
use Yiggle\Hive\Ticket\Domain\Leaving;

/**
 * Something of an occasion that is checked by itself: the entrance, the Saturday, backstage, a drink.
 *
 * @internal
 */
#[ORM\Entity]
#[ORM\Table(name: 'hive_ticket_parts')]
class Part
{
    use HasCrowd;

    #[ORM\Id]
    #[ORM\Column(name: 'id', length: 36)]
    private string $id;

    #[ORM\Column(name: 'valid_from', type: Types::DATETIME_IMMUTABLE, nullable: true)]
    private ?\DateTimeImmutable $from = null;

    #[ORM\Column(name: 'valid_until', type: Types::DATETIME_IMMUTABLE, nullable: true)]
    private ?\DateTimeImmutable $until = null;

    /**
     * People come at the time they chose.
     */
    #[ORM\Column(name: 'at_chosen_time', type: Types::BOOLEAN)]
    private bool $atChosenTime = false;

    /**
     * That is a time for this part alone, beside the one for the rest of the event.
     */
    #[ORM\Column(name: 'own_times', type: Types::BOOLEAN)]
    private bool $ownTimes = false;

    /**
     * How many minutes before that time the door opens for them.
     */
    #[ORM\Column(name: 'minutes_early', type: Types::SMALLINT)]
    private int $minutesEarly = 0;

    #[ORM\Column(name: 'goal', type: Types::SMALLINT, nullable: true)]
    private ?int $goal = null;

    #[ORM\Column(name: 'leaving', length: 10, enumType: Leaving::class)]
    private Leaving $leaving = Leaving::Free;

    public function __construct(
        #[ORM\ManyToOne(targetEntity: Occasion::class, inversedBy: 'parts')]
        #[ORM\JoinColumn(name: 'occasion_id', referencedColumnName: 'id', nullable: false, onDelete: 'CASCADE')]
        private Occasion $occasion,
        #[ORM\Column(name: 'name', length: Occasion::MAX_LENGTH)]
        private string $name,
        #[ORM\Column(name: 'position', type: Types::SMALLINT)]
        private int $position,
    ) {
        $this->id = Uuid::v7()->toRfc4122();
    }

    public function getId(): string
    {
        return $this->id;
    }

    public function getOccasion(): Occasion
    {
        return $this->occasion;
    }

    public function getName(): string
    {
        return $this->name;
    }

    public function getPosition(): int
    {
        return $this->position;
    }

    public function getFrom(): ?\DateTimeImmutable
    {
        return $this->from;
    }

    public function getUntil(): ?\DateTimeImmutable
    {
        return $this->until;
    }

    public function isAtChosenTime(): bool
    {
        return $this->atChosenTime;
    }

    public function hasOwnTimes(): bool
    {
        return $this->atChosenTime && $this->ownTimes;
    }

    public function getMinutesEarly(): int
    {
        return $this->minutesEarly;
    }

    /**
     * On how many days somebody has to come to have done all of it.
     */
    public function getGoal(): ?int
    {
        return $this->goal;
    }

    public function getLeaving(): Leaving
    {
        return $this->leaving;
    }

    public function rename(string $name, int $position): void
    {
        $this->name = $name;
        $this->position = $position;
    }

    public function open(?\DateTimeImmutable $from, ?\DateTimeImmutable $until): void
    {
        if ($from !== null && $until !== null && $from >= $until) {
            throw new \InvalidArgumentException('It ends after it starts.');
        }
        $this->from = $from;
        $this->until = $until;
    }

    public function expectAtChosenTime(bool $atChosenTime, int $minutesEarly = 0, bool $ownTimes = false): void
    {
        $this->ownTimes = $ownTimes;
        $this->atChosenTime = $atChosenTime;
        $this->minutesEarly = max(0, $minutesEarly);
    }

    public function completeAfter(?int $days): void
    {
        $this->goal = $days !== null && $days > 1 ? $days : null;
    }

    public function watchWhoLeaves(Leaving $leaving): void
    {
        $this->leaving = $leaving;
    }

    /**
     * Whether the moment is right, for whoever chose this time.
     */
    public function admissionAt(\DateTimeImmutable $at, ?TimeSlot $slot): Admission
    {
        $chosen = $this->atChosenTime ? $slot : null;

        return match (true) {
            $this->from !== null && $at < $this->from,
            $chosen !== null && $at < $chosen->getStartsAt()->modify(\sprintf('-%d minutes', $this->minutesEarly)) => Admission::TooEarly,
            $this->until !== null && $at > $this->until,
            $chosen !== null && $at > $chosen->getEndsAt() => Admission::TooLate,
            default => Admission::Welcome,
        };
    }
}
