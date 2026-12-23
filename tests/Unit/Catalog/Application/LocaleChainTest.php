<?php

declare(strict_types=1);

namespace Yiggle\Hive\Tests\Unit\Catalog\Application;

use PHPUnit\Framework\TestCase;
use Yiggle\Hive\Catalog\Application\View\LocaleChain;
use Yiggle\Hive\Catalog\Infrastructure\Symfony\KernelContentLocales;

final class LocaleChainTest extends TestCase
{
    public function testAMissingValueComesFromTheLanguageThenTheDefault(): void
    {
        $chain = new LocaleChain(new KernelContentLocales('en', ['en', 'de', 'de_at']));

        self::assertSame(['de_at', 'de', 'en'], $chain->of('de_at'));
        self::assertSame(['nl', 'en'], $chain->of('nl'));
        self::assertSame(['en'], $chain->of('en'));
    }
}
