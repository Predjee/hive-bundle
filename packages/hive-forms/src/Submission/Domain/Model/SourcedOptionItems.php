<?php

declare(strict_types=1);

namespace Yiggle\Hive\Submission\Domain\Model;

use Yiggle\Hive\Form\Domain\Model\Field;
use Yiggle\Hive\Form\Domain\Model\FieldConfig;
use Yiggle\Hive\Form\Domain\Model\FormInterface;

/**
 * Options that come from an option source and name the item whose stock they take, such as a catalog product. Each
 * chosen option takes one place of its item.
 *
 * @internal
 */
final readonly class SourcedOptionItems
{
    private function __construct(
        private FormInterface $form,
    ) {
    }

    public static function of(FormInterface $form): self
    {
        return new self($form);
    }

    public function exist(): bool
    {
        foreach ($this->sourcedFields() as $field) {
            if (array_any(FieldConfig::of($field->getConfig())->options(), static fn (array $option): bool => $option['itemReference'] !== null)) {
                return true;
            }
        }

        return false;
    }

    /**
     * @param array<string, mixed> $answers answers per step
     *
     * @return list<ItemReference>
     */
    public function chosen(array $answers): array
    {
        $items = [];
        foreach ($this->form->getSteps() as $step) {
            $stepAnswers = $answers[$step->getUuid()] ?? null;
            if (! \is_array($stepAnswers)) {
                continue;
            }
            foreach ($step->getStepFields() as $stepField) {
                $items = [...$items, ...self::chosenIn($stepField->getField(), $stepAnswers)];
            }
        }

        return $items;
    }

    /**
     * @param array<mixed> $stepAnswers
     *
     * @return list<ItemReference>
     */
    private static function chosenIn(Field $field, array $stepAnswers): array
    {
        if ($field->getOptionSource() === null) {
            return [];
        }
        $chosen = $stepAnswers[$field->getName()] ?? null;
        $chosen = array_map(strval(...), array_filter(\is_array($chosen) ? $chosen : [$chosen], \is_scalar(...)));
        $items = [];
        foreach (FieldConfig::of($field->getConfig())->options() as $option) {
            if ($option['itemReference'] !== null && \in_array($option['value'], $chosen, true)) {
                $items[] = new ItemReference($option['itemReference']);
            }
        }

        return $items;
    }

    /**
     * @return \Generator<Field>
     */
    private function sourcedFields(): \Generator
    {
        foreach ($this->form->getSteps() as $step) {
            foreach ($step->getStepFields() as $stepField) {
                if ($stepField->getField()->getOptionSource() !== null) {
                    yield $stepField->getField();
                }
            }
        }
    }
}
