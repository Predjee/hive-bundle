<?php

declare(strict_types=1);

namespace Yiggle\Hive\Ticket\Domain\Model;

use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;

/**
 * How many people fit in at the same time, whatever time they chose.
 *
 * @internal
 */
trait HasCrowd
{
    /**
     * Null for no limit but the places of each time.
     */
    #[ORM\Column(name: 'most_inside', type: Types::INTEGER, nullable: true)]
    private ?int $mostInside = null;

    /**
     * Counted from the start of their time. Null when they leave at the end of it, or nobody counts them.
     */
    #[ORM\Column(name: 'stay_minutes', type: Types::SMALLINT, nullable: true)]
    private ?int $stayMinutes = null;

    public function getMostInside(): ?int
    {
        return $this->mostInside;
    }

    public function getStayMinutes(): ?int
    {
        return $this->stayMinutes;
    }

    public function limitCrowd(?int $mostInside, ?int $stayMinutes): void
    {
        $this->mostInside = $mostInside === null || $mostInside < 1 ? null : $mostInside;
        $this->stayMinutes = $this->mostInside === null || $stayMinutes === null || $stayMinutes < 1 ? null : min(24 * 60, $stayMinutes);
    }
}
