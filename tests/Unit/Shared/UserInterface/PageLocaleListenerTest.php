<?php

declare(strict_types=1);

namespace Yiggle\Hive\Tests\Unit\Shared\UserInterface;

use PHPUnit\Framework\Attributes\TestWith;
use PHPUnit\Framework\TestCase;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpKernel\Event\RequestEvent;
use Symfony\Component\HttpKernel\HttpKernelInterface;
use Symfony\Component\Translation\Translator;
use Yiggle\Hive\Shared\UserInterface\Http\PageLocaleListener;

final class PageLocaleListenerTest extends TestCase
{
    #[TestWith(['/_hive/nl/cart', 'nl', 'nl'])]
    #[TestWith(['/_hive/catalog/search', null, 'en'], 'an address without a language')]
    #[TestWith(['/nl/about-us', 'nl', 'en'], 'a page of the site')]
    public function testOnlyTheBundlesPagesFollowTheirAddress(string $path, ?string $locale, string $expected): void
    {
        $translator = new Translator('en');
        $request = Request::create($path);
        if ($locale !== null) {
            $request->attributes->set('_locale', $locale);
        }

        new PageLocaleListener($translator)(new RequestEvent(self::createStub(HttpKernelInterface::class), $request, HttpKernelInterface::MAIN_REQUEST));

        self::assertSame($expected, $translator->getLocale());
    }
}
