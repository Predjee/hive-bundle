<?php

declare(strict_types=1);

namespace Yiggle\Hive\Tests\Unit\Catalog\Application\Product;

use PHPUnit\Framework\TestCase;
use Yiggle\Hive\Catalog\Application\Product\ProductChange;

final class ProductChangeTest extends TestCase
{
    public function testAFieldLeftOutKeepsWhatAnEmptiedFieldClears(): void
    {
        $partial = ProductChange::of([
            'enabled' => 'no',
        ], 'nl');
        $emptied = ProductChange::of([
            'externalId' => ' ',
            'variants' => [],
        ], 'nl');

        self::assertFalse($partial->has('externalId'));
        self::assertFalse($partial->enabled());
        self::assertNull($partial->variants(), 'No variants given keeps the list.');
        self::assertTrue($emptied->has('externalId'));
        self::assertNull($emptied->externalId());
        self::assertSame([], $emptied->variants(), 'An empty list removes every variant.');
    }

    public function testVariantsAndCategoriesAreReadInTheChangesLocale(): void
    {
        $change = ProductChange::of([
            'sku' => ' TS ',
            'categories' => ['a', 7, 'b'],
            'variants' => [[
                'id' => 'v1',
                'sku' => 'TS-M',
                'values' => [
                    'size' => 'm',
                ],
            ], 'not a row'],
        ], 'nl');

        self::assertSame('TS', $change->sku());
        self::assertSame(['a', 'b'], $change->categories());
        $variants = $change->variants() ?? [];
        self::assertCount(1, $variants);
        self::assertSame('nl', $variants[0]->locale);
        self::assertTrue($variants[0]->enabled, 'A variant is on unless the change says otherwise.');
        self::assertSame([
            'size' => 'm',
        ], $variants[0]->values);
    }
}
