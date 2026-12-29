<?php

declare(strict_types=1);

namespace Yiggle\Hive\Submission\Application;

use Yiggle\Hive\Form\Domain\FieldType\FieldRole;

/**
 * Which of some fields ask for the name of a person.
 *
 * @internal
 */
final class PersonNameFields
{
    /**
     * Lowered and without spaces, "-" and "_"; used when no field has a name role, as on forms built before 0.6.
     */
    private const array PART_BY_NAME = [
        'firstname' => 'first',
        'givenname' => 'first',
        'voornaam' => 'first',
        'roepnaam' => 'first',
        'lastname' => 'last',
        'surname' => 'last',
        'familyname' => 'last',
        'achternaam' => 'last',
        'name' => 'full',
        'fullname' => 'full',
        'naam' => 'full',
        'volledigenaam' => 'full',
        'contactname' => 'full',
        'contactpersoon' => 'full',
    ];

    private const array TEXT_TYPES = ['text'];

    private function __construct()
    {
    }

    /**
     * First name before last name, else a field for the full name.
     *
     * @param list<array{name: string, type: string, role: mixed, ...}> $fields in the order of the questions
     *
     * @return list<int> their positions in the list
     */
    public static function among(array $fields): array
    {
        $byRole = self::first(array_map(static fn (array $field): ?string => FieldRole::fromConfig($field['role'])?->value, $fields));
        $byPart = self::first(array_map(self::partOf(...), $fields));
        $present = static fn (?int ...$positions): array => array_values(array_filter($positions, is_int(...)));

        return $present($byRole[FieldRole::FirstName->value] ?? null, $byRole[FieldRole::LastName->value] ?? null)
            ?: $present($byPart['first'] ?? null, $byPart['last'] ?? null)
            ?: $present($byPart['full'] ?? null);
    }

    /**
     * @param list<string|null> $parts
     *
     * @return array<string, int> the first position of each
     */
    private static function first(array $parts): array
    {
        return array_flip(array_unique(array_filter($parts, is_string(...))));
    }

    /**
     * The part of a name a text field asks for, read from its name in English or Dutch.
     *
     * @param array{name: string, type: string, role: mixed, ...} $field
     */
    private static function partOf(array $field): ?string
    {
        return \in_array($field['type'], self::TEXT_TYPES, true) ? self::PART_BY_NAME[str_replace([' ', '-', '_'], '', mb_strtolower($field['name']))] ?? null : null;
    }

    /**
     * @param list<mixed> $answers those to the fields, in their order
     */
    public static function written(array $answers): ?string
    {
        $parts = array_filter(array_map(static fn (mixed $answer): string => \is_string($answer) ? trim($answer) : '', $answers), static fn (string $part): bool => $part !== '');

        return $parts === [] ? null : implode(' ', $parts);
    }
}
