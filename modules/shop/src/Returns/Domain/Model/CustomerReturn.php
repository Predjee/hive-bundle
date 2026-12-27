<?php

declare(strict_types=1);

namespace Yiggle\Hive\Returns\Domain\Model;

use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Uid\Uuid;
use Yiggle\Hive\Ordering\Domain\Model\OrderInterface;
use Yiggle\Hive\Returns\Domain\ReturnedLine;
use Yiggle\Hive\Returns\Domain\ReturnOrigin;
use Yiggle\Hive\Returns\Domain\ReturnReason;
use Yiggle\Hive\Returns\Domain\ReturnRefused;
use Yiggle\Hive\Returns\Domain\ReturnState;

/**
 * What comes back of one order.
 *
 * @phpstan-import-type StoredLine from ReturnedLine
 *
 * @internal
 */
#[ORM\Entity]
#[ORM\Table(name: 'hive_returns')]
#[ORM\UniqueConstraint(name: 'hive_returns_number', columns: ['number'])]
#[ORM\Index(name: 'hive_returns_submission', columns: ['submission_uuid'])]
#[ORM\Index(name: 'hive_returns_state', columns: ['state', 'announced_at'])]
final class CustomerReturn
{
    public const int MAX_NOTE_LENGTH = 2000;

    #[ORM\Id]
    #[ORM\Column(name: 'id', length: 36)]
    private string $id;

    #[ORM\Column(name: 'submission_uuid', length: 36)]
    private string $submissionUuid;

    #[ORM\Column(name: 'number', length: 40)]
    private string $number;

    #[ORM\Column(name: 'state', length: 20, enumType: ReturnState::class)]
    private ReturnState $state = ReturnState::Announced;

    #[ORM\Column(name: 'reason', length: 30, nullable: true, enumType: ReturnReason::class)]
    private ?ReturnReason $reason = null;

    #[ORM\Column(name: 'note', type: 'text', nullable: true)]
    private ?string $note = null;

    /**
     * @var list<StoredLine>
     */
    #[ORM\Column(name: 'goods', type: 'json')]
    private array $goods;

    #[ORM\Column(name: 'changed_at', type: 'datetime_immutable')]
    private \DateTimeImmutable $changedAt;

    #[ORM\Column(name: 'received_at', type: 'datetime_immutable', nullable: true)]
    private ?\DateTimeImmutable $receivedAt = null;

    /**
     * @param int                          $sequence how many the order had before, for the number
     * @param non-empty-list<ReturnedLine> $lines
     */
    public function __construct(
        #[ORM\ManyToOne(targetEntity: OrderInterface::class)]
        #[ORM\JoinColumn(name: 'order_id', referencedColumnName: 'id', nullable: false, onDelete: 'CASCADE')]
        private OrderInterface $order,
        int $sequence,
        array $lines,
        #[ORM\Column(name: 'origin', length: 20, enumType: ReturnOrigin::class)]
        private ReturnOrigin $origin,
        #[ORM\Column(name: 'announced_at', type: 'datetime_immutable')]
        private \DateTimeImmutable $announcedAt,
    ) {
        $this->id = Uuid::v7()->toRfc4122();
        $this->submissionUuid = $order->getSubmission()->getUuid();
        $this->number = $order->getSubmission()->getReference() . '-R' . ($sequence + 1);
        $this->goods = self::toStore($lines);
        $this->changedAt = $announcedAt;
    }

    public function explain(?ReturnReason $reason, ?string $note): self
    {
        $note = trim((string) $note);
        $this->reason = $reason;
        $this->note = $note === '' ? null : mb_substr($note, 0, self::MAX_NOTE_LENGTH);

        return $this;
    }

    public function getId(): string
    {
        return $this->id;
    }

    public function getOrder(): OrderInterface
    {
        return $this->order;
    }

    public function getSubmissionUuid(): string
    {
        return $this->submissionUuid;
    }

    public function getNumber(): string
    {
        return $this->number;
    }

    public function getState(): ReturnState
    {
        return $this->state;
    }

    public function getOrigin(): ReturnOrigin
    {
        return $this->origin;
    }

    public function getReason(): ?ReturnReason
    {
        return $this->reason;
    }

    public function getNote(): ?string
    {
        return $this->note;
    }

    public function getAnnouncedAt(): \DateTimeImmutable
    {
        return $this->announcedAt;
    }

    public function getReceivedAt(): ?\DateTimeImmutable
    {
        return $this->receivedAt;
    }

    public function getChangedAt(): \DateTimeImmutable
    {
        return $this->changedAt;
    }

    /**
     * @return list<ReturnedLine>
     */
    public function getLines(): array
    {
        return array_map(ReturnedLine::stored(...), $this->goods);
    }

    /**
     * @return list<string> "2 × Mug": what was announced, and what arrived once it did
     */
    public function texts(): array
    {
        $texts = [];
        foreach ($this->getLines() as $line) {
            $units = $this->receivedAt === null ? $line->units : $line->received;
            if ($units > 0) {
                $texts[] = $line->text($units);
            }
        }

        return $texts;
    }

    /**
     * @return array<int, int> by the id of the order line, as {@see texts()}
     */
    public function units(): array
    {
        return array_filter(array_column($this->goods, $this->receivedAt === null ? 'units' : 'received', 'line'));
    }

    /**
     * @return array<int, int> by the id of the order line
     */
    public function sellable(): array
    {
        return array_filter(array_column($this->goods, 'sellable', 'line'));
    }

    /**
     * @param array<int, int> $received by the id of the order line
     * @param array<int, int> $sellable by the id of the order line
     *
     * @throws ReturnRefused
     */
    public function receive(array $received, array $sellable, \DateTimeImmutable $at): void
    {
        if ($this->state !== ReturnState::Announced) {
            throw ReturnRefused::alreadyMoved();
        }
        $lines = array_map(static fn (ReturnedLine $line): ReturnedLine => $line->arrived($received[$line->line] ?? 0, $sellable[$line->line] ?? 0), $this->getLines());
        if (array_sum(array_map(static fn (ReturnedLine $line): int => $line->received, $lines)) === 0) {
            throw ReturnRefused::nothingChosen();
        }
        $this->goods = self::toStore($lines);
        $this->receivedAt = $at;
        $this->moveTo(ReturnState::Received, $at);
    }

    /**
     * @param ReturnState $state settled, or cancelled while nothing arrived
     *
     * @throws ReturnRefused
     */
    public function end(ReturnState $state, \DateTimeImmutable $at): void
    {
        if (! $this->state->isOpen() || $state->isOpen() || ($state === ReturnState::Cancelled && $this->state === ReturnState::Received)) {
            throw ReturnRefused::alreadyMoved();
        }
        $this->moveTo($state, $at);
    }

    private function moveTo(ReturnState $state, \DateTimeImmutable $at): void
    {
        $this->state = $state;
        $this->changedAt = $at;
    }

    /**
     * @param array<ReturnedLine> $lines
     *
     * @return list<StoredLine>
     */
    private static function toStore(array $lines): array
    {
        return array_map(static fn (ReturnedLine $line): array => $line->toStore(), array_values($lines));
    }
}
