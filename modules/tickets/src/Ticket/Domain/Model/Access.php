<?php

declare(strict_types=1);

namespace Yiggle\Hive\Ticket\Domain\Model;

use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Uid\Uuid;
use Yiggle\Hive\Ticket\Domain\Period;

/**
 * How often a kind of ticket opens one part.
 *
 * @internal
 */
#[ORM\Entity]
#[ORM\Table(name: 'hive_ticket_access')]
#[ORM\UniqueConstraint(name: 'hive_ticket_access_once', columns: ['kind_id', 'part_id'])]
class Access
{
    #[ORM\Id]
    #[ORM\Column(name: 'id', length: 36)]
    private string $id;

    public function __construct(
        #[ORM\ManyToOne(targetEntity: Kind::class, inversedBy: 'access')]
        #[ORM\JoinColumn(name: 'kind_id', referencedColumnName: 'id', nullable: false, onDelete: 'CASCADE')]
        private Kind $kind,
        #[ORM\ManyToOne(targetEntity: Part::class)]
        #[ORM\JoinColumn(name: 'part_id', referencedColumnName: 'id', nullable: false, onDelete: 'CASCADE')]
        private Part $part,
        #[ORM\Column(name: 'times', type: Types::SMALLINT, nullable: true)]
        private ?int $times,
        #[ORM\Column(name: 'per', length: 10, enumType: Period::class)]
        private Period $per,
    ) {
        $this->id = Uuid::v7()->toRfc4122();
        $this->change($times, $per);
    }

    public function getId(): string
    {
        return $this->id;
    }

    public function getKind(): Kind
    {
        return $this->kind;
    }

    public function getPart(): Part
    {
        return $this->part;
    }

    /**
     * Null for as often as they like.
     */
    public function getTimes(): ?int
    {
        return $this->times;
    }

    public function getPer(): Period
    {
        return $this->per;
    }

    public function change(?int $times, Period $per): void
    {
        $this->times = $times === null ? null : max(1, $times);
        $this->per = $per;
    }
}
