<?php

declare(strict_types=1);

namespace Yiggle\Hive\Ticket\Application\Offer;

use Yiggle\Hive\Form\Application\OptionSource\OptionRequest;
use Yiggle\Hive\Form\Domain\Model\Step;
use Yiggle\Hive\Form\Domain\Model\StepField;

/**
 * What somebody chose from a list, in a question that is asked once.
 *
 * @internal
 */
final class ChosenAnswer
{
    private function __construct()
    {
    }

    public static function in(OptionRequest $request, string $source): ?string
    {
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

    /**
     * Whether the form asks it once, and not of everybody by themselves.
     */
    public static function isAskedOnce(OptionRequest $request, string $source): bool
    {
        return array_any([...$request->form?->getSteps() ?? []], static fn (Step $step): bool => array_any($step->getStepFields(), static fn (StepField $stepField): bool => $stepField->getField()->getOptionSource() === $source));
    }
}
