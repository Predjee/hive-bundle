<?php

declare(strict_types=1);

namespace Yiggle\Hive\Shared\Application\Admin\Settings;

/**
 * @api
 */
final readonly class SettingsFieldOption
{
    public const string STRING = 'string';

    public const string EXPRESSION = 'expression';

    public const string COLLECTION = 'collection';

    /**
     * Text the editor reads; its value is a translation key.
     */
    public const string TRANSLATED = 'translated';

    /**
     * @param list<array{name: string|int, value: string|null, title: string|null}> $entries title is a translation key
     */
    private function __construct(
        public string $name,
        public string $type,
        public string|int|bool|null $value = null,
        public array $entries = [],
    ) {
    }

    public static function value(string $name, string|int|bool $value): self
    {
        return new self($name, self::STRING, $value);
    }

    public static function translated(string $name, string $translationKey): self
    {
        return new self($name, self::TRANSLATED, $translationKey);
    }

    public static function expression(string $name, string $expression): self
    {
        return new self($name, self::EXPRESSION, $expression);
    }

    /**
     * @param list<array{name: string|int, value: string|null, title: string|null}> $entries
     */
    public static function collection(string $name, array $entries): self
    {
        return new self($name, self::COLLECTION, null, $entries);
    }
}
