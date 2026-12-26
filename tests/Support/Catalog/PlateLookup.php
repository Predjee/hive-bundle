<?php

declare(strict_types=1);

namespace Yiggle\Hive\Tests\Support\Catalog;

use Yiggle\Hive\Catalog\Application\Fit\FinderLookupInterface;
use Yiggle\Hive\Catalog\Application\Fit\FoundByLookup;

/**
 * Knows the make of one licence plate, the car of another, and breaks on a third.
 */
final class PlateLookup implements FinderLookupInterface
{
    #[\Override]
    public static function key(): string
    {
        return 'plate';
    }

    #[\Override]
    public function property(): string
    {
        return 'fits';
    }

    #[\Override]
    public function label(string $locale): string
    {
        return 'Licence plate';
    }

    #[\Override]
    public function find(string $text, string $locale): ?FoundByLookup
    {
        return match ($text) {
            'MAKE' => FoundByLookup::answers([
                'make' => 'VOLKSWAGEN',
            ]),
            'CAR' => FoundByLookup::product('Ibiza'),
            'BREAKS' => throw new \RuntimeException('Offline.'),
            default => null,
        };
    }
}
