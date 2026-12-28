<?php

declare(strict_types=1);

namespace Yiggle\Hive\Tests\Unit\Catalog\UserInterface\Twig;

use PHPUnit\Framework\TestCase;
use Yiggle\Hive\Catalog\Application\View\ProductDisplayInterface;
use Yiggle\Hive\Catalog\Application\View\ProductView;
use Yiggle\Hive\Catalog\UserInterface\Twig\ProductDisplayExtension;

final class ProductDisplayExtensionTest extends TestCase
{
    /**
     * Linked products come by their id; stars and prices read the language of the first one.
     */
    public function testADisplayAlwaysGetsAPlainList(): void
    {
        $product = new \ReflectionClass(ProductView::class)->newInstanceWithoutConstructor();
        $display = $this->createMock(ProductDisplayInterface::class);
        $display->expects(self::once())->method('cards')->with([$product])->willReturn([
            'mug' => '★★★★☆',
        ]);

        $cards = new ProductDisplayExtension([$display])->cards([
            'mug' => $product,
        ]);

        self::assertSame('★★★★☆', (string) $cards['mug']);
    }
}
