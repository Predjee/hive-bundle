<?php

declare(strict_types=1);

namespace Yiggle\Hive\Tests\Unit\Catalog\Infrastructure\Doctrine;

use PHPUnit\Framework\TestCase;
use Symfony\Component\Finder\Finder;
use Yiggle\Hive\Tests\Support\Packages\Packages;

/**
 * MySQL answers `variant IS NULL` from the index on the variant, and then reads every value of every product for every row: a list of
 * three thousand products took over half a minute. The owner of a value is indexed and says the same.
 */
final class ProductValueQueriesTest extends TestCase
{
    public function testTheValuesOfAProductAreFoundByTheirOwner(): void
    {
        $slow = [];
        foreach (new Finder()->files()->in(Packages::in('src'))->path('Infrastructure/Doctrine')->name('*.php') as $file) {
            if (preg_match('/\.variant IS NULL/', $file->getContents()) === 1) {
                $slow[] = $file->getRelativePathname();
            }
        }

        self::assertSame([], $slow, 'Compare ownerId with the id of the product.');
    }
}
