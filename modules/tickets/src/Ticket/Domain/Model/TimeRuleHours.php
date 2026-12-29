<?php

declare(strict_types=1);

namespace Yiggle\Hive\Ticket\Domain\Model;

use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Uid\Uuid;

/**
 * From when to when on one day of the week: one time, or one after the other of so many minutes.
 *
 * @internal
 */
#[ORM\Entity]
#[ORM\Table(name: 'hive_ticket_time_hours')]
class TimeRuleHours
{
    #[ORM\Id]
    #[ORM\Column(name: 'id', length: 36)]
    private string $id;

    #[ORM\Column(name: 'places', type: Types::INTEGER, nullable: true)]
    private ?int $places = null;

    #[ORM\Column(name: 'surcharge_minor', type: Types::BIGINT)]
    private int $surchargeMinor = 0;

    /**
     * @param int      $weekday 1 for Monday to 7 for Sunday
     * @param string   $starts  such as `10:00`
     * @param string   $ends    the next morning when it is before the start
     * @param int|null $minutes how long each time takes, null for one time
     */
    public function __construct(
        #[ORM\ManyToOne(targetEntity: TimeRule::class, inversedBy: 'hours')]
        #[ORM\JoinColumn(name: 'rule_id', referencedColumnName: 'id', nullable: false, onDelete: 'CASCADE')]
        private TimeRule $rule,
        #[ORM\Column(name: 'weekday', type: Types::SMALLINT)]
        private int $weekday,
        #[ORM\Column(name: 'starts', length: 5)]
        private string $starts,
        #[ORM\Column(name: 'ends', length: 5)]
        private string $ends,
        #[ORM\Column(name: 'minutes', type: Types::SMALLINT, nullable: true)]
        private ?int $minutes,
    ) {
        $this->id = Uuid::v7()->toRfc4122();
    }

    public function getId(): string
    {
        return $this->id;
    }

    public function getRule(): TimeRule
    {
        return $this->rule;
    }

    public function getWeekday(): int
    {
        return $this->weekday;
    }

    public function getStarts(): string
    {
        return $this->starts;
    }

    public function getEnds(): string
    {
        return $this->ends;
    }

    public function getMinutes(): ?int
    {
        return $this->minutes;
    }

    /**
     * At each time, null without a limit.
     */
    public function getPlaces(): ?int
    {
        return $this->places;
    }

    public function getSurchargeMinor(): int
    {
        return $this->surchargeMinor;
    }

    public function offer(?int $places, int $surchargeMinor): void
    {
        $this->places = $places === null ? null : max(0, $places);
        $this->surchargeMinor = max(0, $surchargeMinor);
    }
}
