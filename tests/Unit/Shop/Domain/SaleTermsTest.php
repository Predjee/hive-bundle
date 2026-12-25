<?php

declare(strict_types=1);

namespace Yiggle\Hive\Tests\Unit\Shop\Domain;

use PHPUnit\Framework\TestCase;
use Yiggle\Hive\Shared\Domain\Tax\SupplyKind;
use Yiggle\Hive\Shared\Domain\Tax\TaxCategory;
use Yiggle\Hive\Shop\Domain\Model\Terms;
use Yiggle\Hive\Shop\Domain\SaleTerms;

final class SaleTermsTest extends TestCase
{
    public function testAVariantFillsWhatItLeavesOutFromItsProduct(): void
    {
        $book = new Terms('book', 'book');
        $book->tax(TaxCategory::Reduced);
        $ebook = new Terms('ebook', 'book');
        $ebook->supply(SupplyKind::Digital);

        $terms = SaleTerms::of($ebook, $book);
        self::assertSame([TaxCategory::Reduced, SupplyKind::Digital, false], [$terms->taxCategory, $terms->supplyKind, $terms->needsShipping()]);
        self::assertTrue(SaleTerms::of(null, $book)->needsShipping());
        self::assertSame(TaxCategory::Standard, SaleTerms::of(null, null)->taxCategory);
    }
}
