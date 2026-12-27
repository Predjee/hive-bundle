<?php

declare(strict_types=1);

namespace Yiggle\Hive\Crm\Application\Import;

use Symfony\Component\Intl\Countries;
use Yiggle\Hive\Crm\Application\People\PersonDetails;
use Yiggle\Hive\Crm\Application\People\PersonName;

/**
 * One row of a list of people, read by the columns somebody chose.
 *
 * @internal
 */
final readonly class ImportedContact
{
    private const array LANGUAGES = ['en', 'nl', 'de', 'fr'];

    /**
     * @param list<string> $labels
     */
    private function __construct(
        public string $email,
        public PersonDetails $details,
        public array $labels,
    ) {
    }

    /**
     * @param list<string>               $row
     * @param array<int, ContactColumn> $columns by the position in the row
     */
    public static function of(array $row, array $columns): self
    {
        $cell = array_fill_keys(array_column(ContactColumn::cases(), 'value'), '');
        foreach ($columns as $position => $column) {
            $text = trim((string) preg_replace('/\s+/u', ' ', $row[$position] ?? ''));
            $cell[$column->value] = $cell[$column->value] === '' ? $text : $cell[$column->value];
        }
        $name = self::name($cell[ContactColumn::Name->value]);

        return new self(
            filter_var($cell[ContactColumn::Email->value], \FILTER_VALIDATE_EMAIL) === false ? '' : $cell[ContactColumn::Email->value],
            new PersonDetails(
                new PersonName(
                    mb_substr($cell[ContactColumn::FirstName->value] ?: $name->first, 0, PersonDetails::MAX_NAME_LENGTH),
                    mb_substr($cell[ContactColumn::LastName->value] ?: $name->last, 0, PersonDetails::MAX_NAME_LENGTH),
                ),
                mb_substr($cell[ContactColumn::Phone->value], 0, PersonDetails::MAX_PHONE_LENGTH),
                mb_substr($cell[ContactColumn::Street->value], 0, PersonDetails::MAX_STREET_LENGTH),
                mb_substr($cell[ContactColumn::PostalCode->value], 0, PersonDetails::MAX_POSTAL_CODE_LENGTH),
                mb_substr($cell[ContactColumn::City->value], 0, PersonDetails::MAX_CITY_LENGTH),
                self::country($cell[ContactColumn::Country->value]),
            ),
            self::labels($cell[ContactColumn::Labels->value]),
        );
    }

    /**
     * @return list<string>
     */
    public static function labels(string $text): array
    {
        return array_values(array_unique(array_filter(array_map(trim(...), preg_split('/[,;|]/', $text) ?: []), static fn (string $label): bool => $label !== '')));
    }

    /**
     * "Jan de Bakker" and "Bakker, Jan".
     */
    private static function name(string $full): PersonName
    {
        if (str_contains($full, ',')) {
            [$last, $first] = explode(',', $full, 2);

            return new PersonName(trim($first), trim($last));
        }
        [$first, $last] = [...explode(' ', $full, 2), ''];

        return new PersonName($first, $last);
    }

    /**
     * Its two letters, or its name in one of the languages; empty when it is neither.
     */
    private static function country(string $text): string
    {
        $code = mb_strtoupper($text);
        if ($text === '' || (\strlen($code) === 2 && Countries::exists($code))) {
            return $code;
        }
        foreach (self::LANGUAGES as $language) {
            $found = array_find_key(Countries::getNames($language), static fn (string $name): bool => mb_strtoupper($name) === $code);
            if ($found !== null) {
                return (string) $found;
            }
        }

        return '';
    }
}
