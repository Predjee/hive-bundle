<?php

declare(strict_types=1);

namespace Yiggle\Hive\Catalog\Domain\Model;

use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Uid\Uuid;

/**
 * Work on many products that runs in the background, batch after batch: which products, how far it got, how many
 * changed and which were refused, with the reason.
 *
 * @internal
 */
#[ORM\Entity]
#[ORM\Table(name: 'hive_catalog_jobs')]
final class CatalogJob
{
    /**
     * Enough to see what went wrong; the count says how many there were.
     */
    public const int KEPT_REFUSALS = 200;

    #[ORM\Id]
    #[ORM\Column(length: 36)]
    private string $id;

    #[ORM\Column(type: Types::INTEGER)]
    private int $position = 0;

    #[ORM\Column(type: Types::INTEGER)]
    private int $changed = 0;

    #[ORM\Column(name: 'refused_count', type: Types::INTEGER)]
    private int $refusedCount = 0;

    /**
     * @var list<array{subject: string, reason: string, parameters: array<string, string|int>}>
     */
    #[ORM\Column(type: Types::JSON)]
    private array $refusals = [];

    #[ORM\Column(length: 10, enumType: CatalogJobStatus::class)]
    private CatalogJobStatus $status = CatalogJobStatus::Queued;

    #[ORM\Column(name: 'finished_at', type: Types::DATETIME_IMMUTABLE, nullable: true)]
    private ?\DateTimeImmutable $finishedAt = null;

    /**
     * @param array<string, mixed> $input
     * @param list<string>         $targets
     */
    private function __construct(
        #[ORM\Column(length: 60)]
        private string $kind,
        #[ORM\Column(length: 15)]
        private string $locale,
        #[ORM\Column(type: Types::JSON)]
        private array $input,
        #[ORM\Column(type: Types::JSON)]
        private array $targets,
        #[ORM\Column(name: 'created_at', type: Types::DATETIME_IMMUTABLE)]
        private \DateTimeImmutable $createdAt,
    ) {
        $this->id = Uuid::v7()->toRfc4122();
    }

    /**
     * @param array<string, mixed> $input   what the editor chose, as the job's kind reads it
     * @param list<string>         $targets the ids of the products to work on, in order
     */
    public static function queue(string $kind, string $locale, array $input, array $targets, \DateTimeImmutable $now): self
    {
        $job = new self($kind, $locale, $input, array_values(array_unique($targets)), $now);
        if ($job->targets === []) {
            $job->finish($now);
        }

        return $job;
    }

    /**
     * @return list<string> the next products to work on
     */
    public function nextBatch(int $size): array
    {
        return \array_slice($this->targets, $this->position, $size);
    }

    /**
     * @param string|null               $refusal    translation key of why the subject was not changed, null when it was
     * @param array<string, string|int> $parameters
     */
    public function record(string $subject, ?string $refusal, array $parameters = []): void
    {
        $this->status = CatalogJobStatus::Running;
        if ($refusal === null) {
            ++$this->changed;

            return;
        }
        ++$this->refusedCount;
        if (\count($this->refusals) < self::KEPT_REFUSALS) {
            $this->refusals[] = [
                'subject' => $subject,
                'reason' => $refusal,
                'parameters' => $parameters,
            ];
        }
    }

    /**
     * After a batch: moves past it, and finishes when nothing is left.
     */
    public function advance(int $done, \DateTimeImmutable $now): void
    {
        $this->position = min(\count($this->targets), $this->position + $done);
        if ($this->position >= \count($this->targets)) {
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

    public function total(): int
    {
        return \count($this->targets);
    }

    public function getPosition(): int
    {
        return $this->position;
    }

    public function getChanged(): int
    {
        return $this->changed;
    }

    public function getRefusedCount(): int
    {
        return $this->refusedCount;
    }

    /**
     * @return list<array{subject: string, reason: string, parameters: array<string, string|int>}>
     */
    public function getRefusals(): array
    {
        return $this->refusals;
    }

    public function getStatus(): CatalogJobStatus
    {
        return $this->status;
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
