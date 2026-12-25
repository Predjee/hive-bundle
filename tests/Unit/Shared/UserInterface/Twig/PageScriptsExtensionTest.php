<?php

declare(strict_types=1);

namespace Yiggle\Hive\Tests\Unit\Shared\UserInterface\Twig;

use PHPUnit\Framework\TestCase;
use Twig\Environment;
use Twig\Loader\ArrayLoader;
use Twig\TwigFunction;
use Yiggle\Hive\Shared\UserInterface\Twig\PageScriptsExtension;

final class PageScriptsExtensionTest extends TestCase
{
    public function testTheBundlesPageLoadsTheHostsImportmapWhenThereIsOne(): void
    {
        $twig = $this->twig();
        $twig->addFunction(new TwigFunction('importmap', static fn (string $entry): string => '<script type="importmap" data-entry="' . $entry . '"></script>', [
            'is_safe' => ['html'],
        ]));

        self::assertSame('<script type="importmap" data-entry="app"></script>', $twig->render('page'));
    }

    public function testWithoutAssetMapperThePageLoadsNothing(): void
    {
        self::assertSame('', $this->twig()->render('page'));
    }

    private function twig(): Environment
    {
        $twig = new Environment(new ArrayLoader([
            'page' => '{{ hive_importmap() }}',
        ]));
        $twig->addExtension(new PageScriptsExtension());

        return $twig;
    }
}
