<?php

declare(strict_types=1);

namespace Yiggle\Hive\Tests\Unit\Submission\Application;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Yiggle\Hive\Submission\Application\PersonNameFields;

final class PersonNameFieldsTest extends TestCase
{
    /**
     * @return iterable<string, array{list<array{name: string, type: string, role: mixed}>, list<int>}>
     */
    public static function forms(): iterable
    {
        $field = static fn (string $name, string $type = 'text', mixed $role = null): array => [
            'name' => $name,
            'type' => $type,
            'role' => $role,
        ];

        yield 'first name before last name' => [[$field('Last_name'), $field('email', 'email'), $field('first-name')], [2, 0]];
        yield 'a full name' => [[$field('Naam')], [0]];
        yield 'the first of two people' => [[$field('voornaam'), $field('first name')], [0]];
        yield 'what the editor said it is' => [[$field('name'), $field('q1', 'text', 'last_name'), $field('q2', 'text', 'first_name')], [2, 1]];
        yield 'no text' => [[$field('name', 'email')], []];
        yield 'nothing' => [[], []];
    }

    /**
     * @param list<array{name: string, type: string, role: mixed}> $fields
     * @param list<int> $expected
     */
    #[DataProvider('forms')]
    public function testItFindsWhoItIsAbout(array $fields, array $expected): void
    {
        self::assertSame($expected, PersonNameFields::among($fields));
    }

    public function testANameIsWrittenWithoutWhatIsMissing(): void
    {
        self::assertSame('Jan de Vries', PersonNameFields::written([' Jan ', 'de Vries']));
        self::assertSame('Jan', PersonNameFields::written(['Jan', '', null, ['x']]));
        self::assertNull(PersonNameFields::written([' ']));
    }
}
