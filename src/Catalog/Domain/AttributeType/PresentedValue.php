<?php

declare(strict_types=1);

namespace Yiggle\Hive\Catalog\Domain\AttributeType;

/**
 * A value as the website shows it: the text a visitor reads and the raw value a template may use instead.
 *
 * @api
 */
final readonly class PresentedValue
{
    /**
     * @param scalar|array<array-key, mixed>|null $raw
     */
    public function __construct(
        public string $text,
        public string|int|float|bool|array|null $raw,
    ) {
    }

    public static function none(): self
    {
        return new self('', null);
    }
}
