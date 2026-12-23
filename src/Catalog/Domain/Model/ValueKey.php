<?php

declare(strict_types=1);

namespace Yiggle\Hive\Catalog\Domain\Model;

/**
 * Where a value lives: its owner (a product or a variant), its property and its locale, `''` when it is the same in
 * every locale.
 *
 * @internal
 */
final readonly class ValueKey
{
    public const string ALL_LOCALES = '';

    public function __construct(
        public string $ownerId,
        public string $attributeId,
        public string $locale,
    ) {
    }

    public function id(): string
    {
        return $this->ownerId . '|' . $this->attributeId . '|' . $this->locale;
    }
}
