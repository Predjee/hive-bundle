<?php

declare(strict_types=1);

namespace Yiggle\Hive\Submission\Application\Export;

use Yiggle\Hive\Form\Domain\Definition\FieldDefinition;
use Yiggle\Hive\Form\Domain\Definition\FormDefinition;

/**
 * Once per step field. A question takes its label and place from the newest definition that has it; questions only
 * older definitions have follow at the end, so a removed question keeps its column for those who answered it.
 *
 * @internal
 */
final readonly class ExportQuestions
{
    /**
     * @param list<array{string, FieldDefinition}> $questions step uuid and question, in column order
     */
    private function __construct(
        private array $questions,
    ) {
    }

    /**
     * @param list<FormDefinition> $definitions newest first
     * @param \Closure(string): bool $takesAnswer whether a field type takes answers; display-only fields have no column
     * @param list<string> $taken the other columns, whose names a question never gets
     */
    public static function of(array $definitions, \Closure $takesAnswer, array $taken = []): self
    {
        $questions = [];
        foreach (self::fields($definitions) as [$stepUuid, $field]) {
            if (! isset($questions[$field->uuid]) && $takesAnswer($field->type)) {
                $questions[$field->uuid] = [$stepUuid, $field];
            }
        }

        return new self(self::distinct(array_values($questions), $taken));
    }

    /**
     * Cells are found by the name of their column, so two questions with one label each keep their answer: *City* and
     * *City (2)*.
     *
     * @param list<array{string, FieldDefinition}> $questions
     * @param list<string> $taken
     *
     * @return list<array{string, FieldDefinition}>
     */
    private static function distinct(array $questions, array $taken): array
    {
        $used = array_fill_keys($taken, true);
        foreach ($questions as $i => [$stepUuid, $field]) {
            $label = $name = $field->label ?: $field->name;
            for ($number = 2; isset($used[$name]); ++$number) {
                $name = \sprintf('%s (%d)', $label, $number);
            }
            $used[$name] = true;
            $questions[$i] = [$stepUuid, $name === $label ? $field : $field->labelled($name)];
        }

        return $questions;
    }

    /**
     * @param iterable<FormDefinition> $definitions
     *
     * @return iterable<array{string, FieldDefinition}> each field of each definition with its step's uuid
     */
    private static function fields(iterable $definitions): iterable
    {
        foreach ($definitions as $definition) {
            foreach ($definition->steps as $step) {
                foreach ($step->fields as $field) {
                    yield [$step->uuid, $field];
                }
            }
        }
    }

    /**
     * @return list<array{string, FieldDefinition}> step uuid and question, in column order
     */
    public function all(): array
    {
        return $this->questions;
    }
}
