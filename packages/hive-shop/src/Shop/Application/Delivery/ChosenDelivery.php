<?php

declare(strict_types=1);

namespace Yiggle\Hive\Shop\Application\Delivery;

use Yiggle\Hive\Form\Domain\Model\FormInterface;
use Yiggle\Hive\Form\Domain\Model\Step;
use Yiggle\Hive\Form\Domain\Model\StepField;
use Yiggle\Hive\Shop\Domain\Model\DeliveryMethod;
use Yiggle\Hive\Shop\Domain\Repository\DeliveryMethodRepositoryInterface;

/**
 * The delivery method a customer chose, wherever the editor put the question.
 *
 * @internal
 */
final readonly class ChosenDelivery
{
    public function __construct(
        private DeliveryMethodRepositoryInterface $methods,
    ) {
    }

    /**
     * @param array<string, mixed> $answers per step uuid
     */
    public function in(FormInterface $form, array $answers): ?DeliveryMethod
    {
        $choice = self::choiceIn($form, $answers);

        return $choice === null ? null : $this->methods->get($choice->methodId);
    }

    /**
     * @param array<string, mixed> $answers per step uuid
     */
    public static function choiceIn(FormInterface $form, array $answers): ?DeliveryChoice
    {
        foreach ($form->getSteps() as $step) {
            $stepAnswers = $answers[$step->getUuid()] ?? null;
            $chosen = \is_array($stepAnswers) ? self::inStep($step, $stepAnswers) : null;
            if ($chosen !== null) {
                return DeliveryChoice::of($chosen);
            }
        }

        return null;
    }

    /**
     * @param array<mixed> $answers
     */
    private static function inStep(Step $step, array $answers): ?string
    {
        $field = array_find($step->getStepFields(), static fn (StepField $stepField): bool => $stepField->getField()->getOptionSource() === DeliveryOptions::SOURCE);
        $answer = $field === null ? null : $answers[$field->getField()->getName()] ?? null;

        return \is_string($answer) && $answer !== '' ? $answer : null;
    }
}
