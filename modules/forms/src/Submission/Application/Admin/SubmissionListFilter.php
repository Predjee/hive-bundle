<?php

declare(strict_types=1);

namespace Yiggle\Hive\Submission\Application\Admin;

use Yiggle\Hive\Form\Domain\Model\FormInterface;
use Yiggle\Hive\Submission\Domain\Model\FollowUpIsOff;
use Yiggle\Hive\Submission\Domain\Model\SubmissionStatus;

/**
 * Filters of the submissions list in the Sulu admin.
 *
 * @api
 */
final readonly class SubmissionListFilter
{
    /**
     * @param list<SubmissionStatus> $statuses
     * @param list<string>|null $uuids only these submissions; null does not restrict
     * @param array<string, non-empty-list<string>> $answers per question one of these values; every question must match
     * @param list<string> $stillToDo submissions that count as not handled, whatever their handled mark
     */
    public function __construct(
        public array $statuses = [],
        public CreatedPeriod $period = new CreatedPeriod(),
        public ?bool $handled = null,
        public ?array $uuids = null,
        public array $answers = [],
        public array $stillToDo = [],
    ) {
    }

    public static function nothing(): self
    {
        return new self(uuids: []);
    }

    public function matchesNothing(): bool
    {
        return $this->uuids === [];
    }

    /**
     * Only what both let through, such as a view narrowed by the editor's filters.
     */
    public function and(self $other): self
    {
        $statuses = $this->statusesWith($other);
        $answers = $this->answersWith($other);
        if ($this->conflictsWith($other, $statuses, $answers)) {
            return self::nothing();
        }

        /** @var array<string, non-empty-list<string>> $answers no question is left without an answer it allows */
        return new self(
            $statuses,
            $this->period->and($other->period),
            $this->handled ?? $other->handled,
            $this->uuidsWith($other),
            $answers,
            array_values(array_unique([...$this->stillToDo, ...$other->stillToDo])),
        );
    }

    /**
     * @return list<SubmissionStatus> the statuses both allow; no list allows all
     */
    private function statusesWith(self $other): array
    {
        return match (true) {
            $this->statuses === [] => $other->statuses,
            $other->statuses === [] => $this->statuses,
            default => array_values(array_filter($this->statuses, static fn (SubmissionStatus $status): bool => \in_array($status, $other->statuses, true))),
        };
    }

    /**
     * @return array<string, list<string>> per question, the answers both allow
     */
    private function answersWith(self $other): array
    {
        $answers = $this->answers;
        foreach ($other->answers as $question => $values) {
            $answers[$question] = isset($answers[$question]) ? array_values(array_intersect($answers[$question], $values)) : $values;
        }

        return $answers;
    }

    /**
     * @return list<string>|null
     */
    private function uuidsWith(self $other): ?array
    {
        if ($this->uuids === null || $other->uuids === null) {
            return $this->uuids ?? $other->uuids;
        }

        return array_values(array_intersect($this->uuids, $other->uuids));
    }

    /**
     * Two filters that each allow something, but nothing in common.
     *
     * @param list<SubmissionStatus>       $statuses
     * @param array<string, list<string>> $answers
     */
    private function conflictsWith(self $other, array $statuses, array $answers): bool
    {
        return ($this->statuses !== [] && $other->statuses !== [] && $statuses === [])
            || ($this->handled !== null && $other->handled !== null && $this->handled !== $other->handled)
            || \in_array([], $answers, true);
    }

    /**
     * Sulu sends `filter[status]=a,b`, `filter[createdAt][from|to]=Y-m-d` and `filter[handled]=true|false`; only a form
     * that follows up its submissions knows the handled filter.
     *
     * @internal
     * @param array<string, mixed> $filter
     * @throws FollowUpIsOff
     */
    public static function fromQuery(array $filter, FormInterface $form): self
    {
        $period = \is_array($filter['createdAt'] ?? null) ? $filter['createdAt'] : [];
        $handled = $filter['handled'] ?? null;
        if ($handled !== null && ! $form->getSubmissionSettings()->followsUp()) {
            throw FollowUpIsOff::onForm();
        }

        return new self(
            self::statuses($filter['status'] ?? null),
            CreatedPeriod::ofDays($period['from'] ?? null, $period['to'] ?? null),
            match (true) {
                $handled === true, $handled === 'true', $handled === '1' => true,
                $handled === false, $handled === 'false', $handled === '0' => false,
                default => null,
            },
        );
    }

    /**
     * @return list<SubmissionStatus> the known ones only
     */
    private static function statuses(mixed $list): array
    {
        $statuses = [];
        foreach (\is_string($list) ? explode(',', $list) : [] as $value) {
            $status = SubmissionStatus::tryFrom(trim($value));
            if ($status !== null) {
                $statuses[] = $status;
            }
        }

        return $statuses;
    }
}
