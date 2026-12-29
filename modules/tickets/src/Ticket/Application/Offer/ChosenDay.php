<?php

declare(strict_types=1);

namespace Yiggle\Hive\Ticket\Application\Offer;

use Yiggle\Hive\Form\Application\OptionSource\OptionRequest;
use Yiggle\Hive\Form\Domain\Model\StepField;
use Yiggle\Hive\Ticket\Domain\Model\Occasion;

/**
 * The day somebody chose from the days of an occasion.
 *
 * @internal
 */
final class ChosenDay
{
    private function __construct()
    {
    }

    /**
     * @return string|null such as `2027-06-12`
     */
    public static function in(OptionRequest $request, Occasion $occasion): ?string
    {
        $source = DayOptions::KEY . ':' . $occasion->getId();
        foreach ($request->form?->getSteps() ?? [] as $step) {
            $asked = array_find($step->getStepFields(), static fn (StepField $stepField): bool => $stepField->getField()->getOptionSource() === $source);
            $answers = $request->answers[$step->getUuid()] ?? null;
            $answer = $asked !== null && \is_array($answers) ? $answers[$asked->getField()->getName()] ?? null : null;
            if (\is_string($answer) && $answer !== '') {
                return $answer;
            }
        }

        return null;
    }
}
