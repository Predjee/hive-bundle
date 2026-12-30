<?php

declare(strict_types=1);

namespace Yiggle\Hive\Ticket\Application\Planning;

use Yiggle\Hive\Ticket\Application\Admin\PartInput;
use Yiggle\Hive\Ticket\Domain\Model\Occasion;
use Yiggle\Hive\Ticket\Domain\Model\Part;
use Yiggle\Hive\Ticket\Domain\Model\TimeRule;
use Yiggle\Hive\Ticket\Domain\Repository\OccasionRepositoryInterface;

/**
 * The planning of an event on its copy. The dates stay what they were: a period that is over gives no times, and is there to change.
 *
 * @internal
 */
final readonly class PlanCopy
{
    public function __construct(
        private OccasionRepositoryInterface $occasions,
        private TimesFollowPlan $times,
    ) {
    }

    /**
     * @param list<PartInput> $parts of the copy, in its order
     */
    public function onto(Occasion $copy, string $from, array $parts): void
    {
        $source = $this->occasions->find($from);
        if ($source === null) {
            return;
        }
        $sourceOf = [];
        foreach ($copy->getParts() as $position => $part) {
            $sourceOf[$part->getId()] = $source->part($parts[$position]->copyOf);
        }
        foreach ($copy->plannedFor() as $part) {
            $original = $part === null ? null : $sourceOf[$part->getId()];
            if ($part === null || $original !== null) {
                ($part ?? $copy)->limitCrowd(($original ?? $source)->getMostInside(), ($original ?? $source)->getStayMinutes());
                $this->copy($copy, $part, $this->occasions->rules($source, $original));
            }
        }
    }

    /**
     * @param list<TimeRule> $rules
     */
    private function copy(Occasion $copy, ?Part $part, array $rules): void
    {
        $copies = array_map(static fn (TimeRule $rule): TimeRule => $rule->copyFor($copy, $part), $rules);
        array_map($this->occasions->add(...), $copies);
        if ($copies !== []) {
            $this->times->follow($copy, $part, $copies);
        }
    }
}
