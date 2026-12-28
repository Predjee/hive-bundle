<?php

declare(strict_types=1);

namespace Yiggle\Hive\Catalog\Domain\Model;

use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;

/**
 * One thing a job works on, in order: a product to change, or a row of a file to import, with its data. After its
 * turn it says whether it was refused and why.
 *
 * @internal
 */
#[ORM\Entity]
#[ORM\Table(name: 'hive_catalog_job_items')]
final class CatalogJobItem
{
    /**
     * In the data of an item that finishes an earlier one, such as the links of a row: not counted a second time.
     */
    public const string FINISHES_EARLIER = 'finishesEarlier';

    #[ORM\Column(length: 120, nullable: true)]
    private ?string $refusal = null;

    /**
     * @var array<string, string|int>
     */
    #[ORM\Column(name: 'refusal_parameters', type: Types::JSON)]
    private array $refusalParameters = [];

    /**
     * @param array<string, mixed>|null $data
     */
    public function __construct(
        #[ORM\Id]
        #[ORM\ManyToOne(targetEntity: CatalogJob::class)]
        #[ORM\JoinColumn(name: 'job_id', nullable: false, onDelete: 'CASCADE')]
        private CatalogJob $job,
        #[ORM\Id]
        #[ORM\Column(type: Types::INTEGER)]
        private int $position,
        #[ORM\Column(length: 255)]
        private string $subject,
        #[ORM\Column(type: Types::JSON, nullable: true)]
        private ?array $data = null,
    ) {
    }

    /**
     * @param array<string, string|int> $parameters
     */
    public function refuse(string $reason, array $parameters = []): void
    {
        $this->refusal = $reason;
        $this->refusalParameters = $parameters;
    }

    public function getJob(): CatalogJob
    {
        return $this->job;
    }

    public function getPosition(): int
    {
        return $this->position;
    }

    public function getSubject(): string
    {
        return $this->subject;
    }

    /**
     * @return array<string, mixed>
     */
    public function getData(): array
    {
        return $this->data ?? [];
    }

    public function getRefusal(): ?string
    {
        return $this->refusal;
    }

    /**
     * @return array<string, string|int>
     */
    public function getRefusalParameters(): array
    {
        return $this->refusalParameters;
    }
}
