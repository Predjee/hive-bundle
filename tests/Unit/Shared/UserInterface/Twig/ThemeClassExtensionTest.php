<?php

declare(strict_types=1);

namespace Yiggle\Hive\Tests\Unit\Shared\UserInterface\Twig;

use PHPUnit\Framework\TestCase;
use Yiggle\Hive\Catalog\UserInterface\Twig\CatalogThemeHooks;
use Yiggle\Hive\Shared\UserInterface\Twig\ThemeClassExtension;
use Yiggle\Hive\Submission\UserInterface\Twig\FormThemeHooks;

final class ThemeClassExtensionTest extends TestCase
{
    public function testAnElementHasItsHookTheProjectsClassesAndTheExtraOnes(): void
    {
        $extension = new ThemeClassExtension([new FormThemeHooks(), new CatalogThemeHooks()], [
            'catalog_button' => 'btn btn-primary',
            'input' => 'form-control',
        ]);

        self::assertSame('hive-catalog-button btn btn-primary', $extension->classFor('catalog_button'));
        self::assertSame('hive-input form-control', $extension->classFor('input'));
        self::assertSame('hive-catalog-chip is-selected', $extension->classFor('catalog_chip', 'is-selected'));
        self::assertSame('own', $extension->classFor('unknown', 'own'), 'An unknown element keeps only what it is given.');
    }

    public function testTwoSetsOfTemplatesCannotClaimTheSameElement(): void
    {
        $extension = new ThemeClassExtension([new FormThemeHooks(), new FormThemeHooks()]);

        $this->expectException(\LogicException::class);

        $extension->classFor('input');
    }
}
