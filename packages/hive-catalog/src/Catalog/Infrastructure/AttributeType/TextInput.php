<?php

declare(strict_types=1);

namespace Yiggle\Hive\Catalog\Infrastructure\AttributeType;

use Yiggle\Hive\Catalog\Domain\AttributeType\InvalidAttributeInput;

/**
 * @internal
 */
final class TextInput
{
    private function __construct()
    {
    }

    /**
     * One line: line breaks become spaces.
     *
     * @throws InvalidAttributeInput
     */
    public static function line(mixed $input, int $maxLength): string
    {
        return self::limited(trim((string) preg_replace('/\s+/u', ' ', self::string($input))), $maxLength);
    }

    /**
     * @throws InvalidAttributeInput
     */
    public static function block(mixed $input, int $maxLength): string
    {
        return self::limited(trim(str_replace("\r\n", "\n", self::string($input))), $maxLength);
    }

    /**
     * @throws InvalidAttributeInput
     */
    private static function string(mixed $input): string
    {
        if ($input === null) {
            return '';
        }
        if (! \is_string($input) && ! \is_int($input)) {
            throw InvalidAttributeInput::because('yiggle_hive.catalog.error.not_text');
        }
        $text = (string) $input;
        if (! mb_check_encoding($text, 'UTF-8')) {
            throw InvalidAttributeInput::because('yiggle_hive.catalog.error.not_text');
        }

        return $text;
    }

    /**
     * @throws InvalidAttributeInput
     */
    private static function limited(string $text, int $maxLength): string
    {
        if (mb_strlen($text) > $maxLength) {
            throw InvalidAttributeInput::because('yiggle_hive.catalog.error.text_too_long', [
                '{max}' => $maxLength,
            ]);
        }

        return $text;
    }
}
