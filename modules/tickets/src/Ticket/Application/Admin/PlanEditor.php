<?php

declare(strict_types=1);

namespace Yiggle\Hive\Ticket\Application\Admin;

use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Yiggle\Hive\Shared\Domain\Money\Currency;
use Yiggle\Hive\Ticket\Domain\Model\Occasion;
use Yiggle\Hive\Ticket\Domain\Model\Part;
use Yiggle\Hive\Ticket\Domain\Model\TimeRule;
use Yiggle\Hive\Ticket\Domain\OccasionNotChanged;
use Yiggle\Hive\Ticket\Domain\Repository\OccasionRepositoryInterface;

/**
 * Puts what the planning screen sent on the rules.
 *
 * @internal
 */
final readonly class PlanEditor
{
    private Currency $currency;

    public function __construct(
        private OccasionRepositoryInterface $occasions,
        #[Autowire(param: 'yiggle_hive.currency')]
        string $currency,
    ) {
        $this->currency = Currency::of($currency);
    }

    /**
     * @param list<RuleInput> $inputs
     *
     * @return list<TimeRule> all there are now
     */
    public function change(Occasion $occasion, ?Part $part, array $inputs): array
    {
        self::check($inputs);
        $known = [];
        foreach ($this->occasions->rules($occasion, $part) as $rule) {
            $known[$rule->getId()] = $rule;
        }
        $rules = [];
        foreach ($inputs as $input) {
            $rule = $known[$input->id] ?? null;
            if ($rule === null || $rule->isUsual() !== $input->usual) {
                $rule = new TimeRule($occasion, $part, $input->usual);
                $this->occasions->add($rule);
            }
            $this->fill($rule, $input);
            $rules[$rule->getId()] = $rule;
        }
        array_map($this->occasions->remove(...), array_values(array_diff_key($known, $rules)));

        return array_values($rules);
    }

    /**
     * @param list<RuleInput> $inputs
     */
    private static function check(array $inputs): void
    {
        foreach ($inputs as $input) {
            $reason = match (true) {
                ! $input->usual && $input->name === '' => 'rule_name',
                ! $input->hasDays() => 'rule_days',
                ! array_all($input->hours, static fn (HoursInput $hours): bool => $hours->isRight()) => 'times',
                default => null,
            };
            if ($reason !== null) {
                throw OccasionNotChanged::because($reason, $input->name);
            }
        }
        if (\count(array_filter($inputs, static fn (RuleInput $input): bool => $input->usual)) > 1) {
            throw OccasionNotChanged::because('rule_days');
        }
    }

    private function fill(TimeRule $rule, RuleInput $input): void
    {
        $rule->rename(mb_substr($input->name, 0, Occasion::MAX_LENGTH));
        try {
            $rule->last($input->from, $input->until);
        } catch (\InvalidArgumentException) {
            throw OccasionNotChanged::because('until_before_from', $input->name);
        }
        $rule->closeEveryDay();
        foreach ($input->hours as $hours) {
            // What a part of its own costs is the price of the ticket that opens it.
            $rule->openOn($hours->weekday, $hours->starts, $hours->ends, $hours->minutes)
                ->offer($hours->places, $rule->getPart() === null ? $this->currency->toMinor($hours->surcharge ?? 0) : 0);
        }
    }
}
