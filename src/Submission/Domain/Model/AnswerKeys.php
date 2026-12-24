<?php

declare(strict_types=1);

namespace Yiggle\Hive\Submission\Domain\Model;

use Yiggle\Hive\Form\Domain\Definition\FieldDefinition;
use Yiggle\Hive\Form\Domain\Definition\FormDefinition;
use Yiggle\Hive\Form\Domain\FieldType\CoreFieldType;

/**
 * So the inbox filters on answers in the query. A question inside a repeatable group holds the choices of every row.
 *
 * @internal
 */
final readonly class AnswerKeys
{
    /**
     * Never part of a key, so a key cannot run into its neighbour.
     */
    private const string SEPARATOR = "\x1F";

    private const string PATH_SEPARATOR = '::';

    private function __construct(
        public string $value,
    ) {
    }

    /**
     * @param array<string, mixed>   $data       answers by step uuid and field name, as stored
     * @param \Closure(string): bool $isChoice   whether a field type is a choice question
     */
    public static function of(FormDefinition $definition, array $data, \Closure $isChoice): self
    {
        $keys = [];
        foreach ($definition->steps as $step) {
            $answers = \is_array($data[$step->uuid] ?? null) ? $data[$step->uuid] : [];
            foreach ($step->fields as $field) {
                $keys = [...$keys, ...self::fieldKeys($step->uuid, $field, $answers[$field->name] ?? null, $isChoice)];
            }
        }

        return self::fromKeys($keys);
    }

    /**
     * @param \Closure(string): bool $isChoice
     *
     * @return list<string>
     */
    private static function fieldKeys(string $stepUuid, FieldDefinition $field, mixed $answer, \Closure $isChoice): array
    {
        if ($field->type === CoreFieldType::REPEATABLE_GROUP) {
            return self::groupKeys($stepUuid, $field, \is_array($answer) ? $answer : [], $isChoice);
        }

        return $isChoice($field->type) ? self::keysOf(self::question($stepUuid, null, $field->name), $answer) : [];
    }

    /**
     * @param array<mixed>           $rows
     * @param \Closure(string): bool $isChoice
     *
     * @return list<string>
     */
    private static function groupKeys(string $stepUuid, FieldDefinition $group, array $rows, \Closure $isChoice): array
    {
        $keys = [];
        foreach (self::choiceRowFields($group, $isChoice) as $name) {
            $question = self::question($stepUuid, $group->name, $name);
            foreach ($rows as $row) {
                $keys = [...$keys, ...self::keysOf($question, \is_array($row) ? $row[$name] ?? null : null)];
            }
        }

        return $keys;
    }

    /**
     * @param \Closure(string): bool $isChoice
     *
     * @return list<string> the names of the group's row fields that are choice questions
     */
    private static function choiceRowFields(FieldDefinition $group, \Closure $isChoice): array
    {
        $names = [];
        foreach (\is_array($group->config['rowFields'] ?? null) ? $group->config['rowFields'] : [] as $rowField) {
            if (\is_array($rowField) && \is_string($rowField['name'] ?? null) && \is_string($rowField['type'] ?? null) && $isChoice($rowField['type'])) {
                $names[] = $rowField['name'];
            }
        }

        return $names;
    }

    public static function none(): self
    {
        return new self('');
    }

    /**
     * Its step, its repeatable group and its field name.
     */
    public static function question(string $stepUuid, ?string $group, string $field): string
    {
        return implode(self::PATH_SEPARATOR, array_filter([$stepUuid, $group, $field], static fn (?string $part): bool => $part !== null));
    }

    public static function needle(string $question, string $value): string
    {
        return self::SEPARATOR . self::key($question, $value) . self::SEPARATOR;
    }

    /**
     * @param list<string> $keys
     */
    private static function fromKeys(array $keys): self
    {
        $keys = array_values(array_unique($keys));

        return new self($keys === [] ? '' : self::SEPARATOR . implode(self::SEPARATOR, $keys) . self::SEPARATOR);
    }

    /**
     * Yes and no are stored as booleans or as 1 and 0, and read as 1 and 0.
     *
     * @return list<string>
     */
    private static function keysOf(string $question, mixed $answer): array
    {
        $keys = [];
        foreach (\is_array($answer) ? $answer : [$answer] as $value) {
            $text = self::text($value);
            if ($text !== null) {
                $keys[] = self::key($question, $text);
            }
        }

        return $keys;
    }

    private static function text(mixed $value): ?string
    {
        if (! \is_scalar($value) || $value === '') {
            return null;
        }

        return (string) (\is_bool($value) ? (int) $value : $value);
    }

    private static function key(string $question, string $value): string
    {
        return str_replace(self::SEPARATOR, '', $question . '=' . $value);
    }
}
