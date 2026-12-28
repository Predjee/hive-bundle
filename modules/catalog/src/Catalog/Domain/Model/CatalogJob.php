<?php

declare(strict_types=1);

namespace Yiggle\Hive\Catalog\Domain\Model;

use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Uid\Uuid;

/**
 * Work on many products that runs in the background, item after item: what kind of work, how far it got and how
 * many items changed or were refused. A trial run checks every item and keeps nothing.
 *
 * @internal
 */
#[ORM\Entity]
#[ORM\Table(name: 'hive_catalog_jobs')]
final class CatalogJob
{
    #[ORM\Id]
    #[ORM\Column(length: 36)]
    private string $id;

    #[ORM\Column(type: Types::INTEGER)]
    private int $position = 0;

    #[ORM\Column(type: Types::INTEGER)]
    private int $changed = 0;

    #[ORM\Column(type: Types::INTEGER)]
    private int $refused = 0;

    #[ORM\Column(length: 10, enumType: CatalogJobStatus::class)]
    private CatalogJobStatus $status = CatalogJobStatus::Queued;

    #[ORM\Column(name: 'finished_at', type: Types::DATETIME_IMMUTABLE, nullable: true)]
    private ?\DateTimeImmutable $finishedAt = null;

    /**
     * @param array<string, mixed> $input
     */
    private function __construct(
        #[ORM\Column(length: 30)]
        private string $kind,
        #[ORM\Column(length: 15)]
        private string $locale,
        #[ORM\Column(type: Types::JSON)]
        private array $input,
        #[ORM\Column(type: Types::INTEGER)]
        private int $total,
        #[ORM\Column(name: 'trial', type: Types::BOOLEAN)]
        private bool $trial,
        #[ORM\Column(name: 'created_at', type: Types::DATETIME_IMMUTABLE)]
        private \DateTimeImmutable $createdAt,
    ) {
        $this->id = Uuid::v7()->toRfc4122();
    }

    /**
     * @param string               $kind  the worker that does it
     * @param array<string, mixed> $input what the editor chose, as the worker reads it
     * @param int                  $total how many items it is queued with
     * @param bool                 $trial check every item, keep nothing
     */
    public static function queue(string $kind, string $locale, array $input, int $total, bool $trial, \DateTimeImmutable $now): self
    {
        $job = new self($kind, $locale, $input, $total, $trial, $now);
        if ($total === 0) {
            $job->finish($now);
        }

        return $job;
    }

    /**
     * @param array<string, mixed>|null $data
     */
    public function item(int $position, string $subject, ?array $data = null): CatalogJobItem
    {
        return new CatalogJobItem($this, $position, $subject, $data);
    }

    /**
     * After an item's turn: counts it, and finishes when it was the last.
     *
     * @param array<string, string|int> $parameters
     */
    public function record(CatalogJobItem $item, ?string $refusal, array $parameters, \DateTimeImmutable $now): void
    {
        $this->status = CatalogJobStatus::Running;
        if ($refusal === null) {
            $this->changed += ($item->getData()[CatalogJobItem::FINISHES_EARLIER] ?? false) === true ? 0 : 1;
        } else {
            ++$this->refused;
            $item->refuse($refusal, $parameters);
        }
        $this->position = max($this->position, $item->getPosition() + 1);
        if ($this->position >= $this->total) {
            $this->finish($now);
        }
    }

    public function getId(): string
    {
        return $this->id;
    }

    public function getKind(): string
    {
        return $this->kind;
    }

    public function getLocale(): string
    {
        return $this->locale;
    }

    /**
     * @return array<string, mixed>
     */
    public function getInput(): array
    {
        return $this->input;
    }

    public function isTrial(): bool
    {
        return $this->trial;
    }

    public function getTotal(): int
    {
        return $this->total;
    }

    public function getPosition(): int
    {
        return $this->position;
    }

    public function getChanged(): int
    {
        return $this->changed;
    }

    public function getRefused(): int
    {
        return $this->refused;
    }

    public function getStatus(): CatalogJobStatus
    {
        return $this->status;
    }

    public function isDone(): bool
    {
        return $this->status === CatalogJobStatus::Done;
    }

    public function getCreatedAt(): \DateTimeImmutable
    {
        return $this->createdAt;
    }

    public function getFinishedAt(): ?\DateTimeImmutable
    {
        return $this->finishedAt;
    }

    private function finish(\DateTimeImmutable $now): void
    {
        $this->status = CatalogJobStatus::Done;
        $this->finishedAt = $now;
    }
}
