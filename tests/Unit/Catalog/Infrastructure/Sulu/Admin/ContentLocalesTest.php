<?php

declare(strict_types=1);

namespace Yiggle\Hive\Tests\Unit\Catalog\Infrastructure\Sulu\Admin;

use PHPUnit\Framework\Attributes\TestWith;
use PHPUnit\Framework\TestCase;
use Sulu\Component\Webspace\Manager\WebspaceManagerInterface;
use Yiggle\Hive\Catalog\Infrastructure\Sulu\Admin\ContentLocales;

final class ContentLocalesTest extends TestCase
{
    /**
     * @param list<string> $webspace
     * @param list<string> $expected
     */
    #[TestWith([['de', 'nl'], 'nl', ['nl', 'de']], 'that of the site first')]
    #[TestWith([['en_gb'], 'en_GB', ['en_gb']], 'as the webspace writes it')]
    #[TestWith([['nl'], 'en', ['nl']], 'not what no webspace has')]
    #[TestWith([[], 'en', ['en']], 'without a webspace')]
    public function testTheLanguagesAreThoseOfTheWebspaces(array $webspace, string $default, array $expected): void
    {
        $webspaces = self::createStub(WebspaceManagerInterface::class);
        $webspaces->method('getAllLocalesByWebspaces')->willReturn([
            'site' => array_fill_keys($webspace, true),
        ]);

        self::assertSame($expected, new ContentLocales($webspaces, $default)->all());
    }
}
