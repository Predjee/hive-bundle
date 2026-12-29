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
            $settings = FieldConfig::of($field->getConfig());
            if (array_any([$settings, ...array_map(FieldConfig::of(...), $settings->rowFields())], self::namesItems(...))) {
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
     * What each option keeps, by its value.
     *
     * @return array<string, string> item references
     */
    public function byOption(): array
    {
        $items = [];
        foreach ($this->sourcedFields() as $field) {
            $settings = FieldConfig::of($field->getConfig());
            foreach ([$settings, ...array_map(FieldConfig::of(...), $settings->rowFields())] as $asked) {
                $items += self::namesItems($asked) ? array_filter(array_column($asked->options(), 'itemReference', 'value')) : [];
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
        if ($field->getOptionSources() === []) {
            return [];
        }
        $settings = FieldConfig::of($field->getConfig());
        $answer = $stepAnswers[$field->getName()] ?? null;
        $items = self::chosenOf($settings, $answer);
        foreach (\is_array($answer) ? array_filter($answer, \is_array(...)) : [] as $row) {
            foreach ($settings->namedRowFields() as $name => $rowField) {
                $items = [...$items, ...self::chosenOf(FieldConfig::of($rowField), $row[$name] ?? null)];
            }
        }

        return $items;
    }

    /**
     * @return list<ItemReference>
     */
    private static function chosenOf(FieldConfig $settings, mixed $answer): array
    {
        if ($settings->nullableString('optionSource') === null) {
            return [];
        }
        $chosen = array_map(strval(...), array_filter(\is_array($answer) ? $answer : [$answer], \is_scalar(...)));
        $items = [];
        foreach ($settings->options() as $option) {
            if ($option['itemReference'] !== null && \in_array($option['value'], $chosen, true)) {
                $items[] = new ItemReference($option['itemReference']);
            }
        }

        return $items;
    }

    private static function namesItems(FieldConfig $settings): bool
    {
        return $settings->nullableString('optionSource') !== null && array_any($settings->options(), static fn (array $option): bool => $option['itemReference'] !== null);
    }

    /**
     * @return \Generator<Field>
     */
    private function sourcedFields(): \Generator
    {
        foreach ($this->form->getSteps() as $step) {
            foreach ($step->getStepFields() as $stepField) {
                if ($stepField->getField()->getOptionSources() !== []) {
                    yield $stepField->getField();
                }
            }
        }
    }
}
