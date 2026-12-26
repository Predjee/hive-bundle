<?php

declare(strict_types=1);

namespace Yiggle\Hive\Tests\Unit\Shared\UserInterface;

use PHPUnit\Framework\Attributes\TestWith;
use PHPUnit\Framework\TestCase;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpKernel\Event\RequestEvent;
use Symfony\Component\HttpKernel\HttpKernelInterface;
use Symfony\Component\Translation\LocaleSwitcher;
use Symfony\Component\Translation\Translator;
use Yiggle\Hive\Shared\UserInterface\Http\PageLocaleListener;

final class PageLocaleListenerTest extends TestCase
{
    private string $processLocale;

    #[\Override]
    protected function setUp(): void
    {
        $this->processLocale = \Locale::getDefault();
    }

    #[\Override]
    protected function tearDown(): void
    {
        \Locale::setDefault($this->processLocale);
    }

    #[TestWith(['/_hive/nl/cart', 'nl', 'nl'])]
    #[TestWith(['/_hive/catalog/search', null, 'en'], 'an address without a language')]
    #[TestWith(['/_hive/form/contact?_locale=nl', null, 'nl'], 'a request that a page in Dutch makes')]
    #[TestWith(['/_hive/form/contact?_locale=../x', null, 'en'], 'no language at all')]
    #[TestWith(['/about-us?_locale=nl', null, 'en'], 'a page of the site keeps its own')]
    #[TestWith(['/nl/about-us', 'nl', 'en'], 'a page of the site')]
    public function testOnlyTheBundlesPagesFollowTheirAddress(string $path, ?string $locale, string $expected): void
    {
        $translator = new Translator('en');
        $request = Request::create($path);
        if ($locale !== null) {
            $request->attributes->set('_locale', $locale);
        }

        $locales = new LocaleSwitcher('en', [$translator]);
        new PageLocaleListener($locales)(new RequestEvent(self::createStub(HttpKernelInterface::class), $request, HttpKernelInterface::MAIN_REQUEST));

        self::assertSame($expected, $translator->getLocale());
        self::assertSame($expected, $locales->getLocale(), 'What a template reads as app.locale.');
        self::assertSame($expected === 'nl', $request->getLocale() === 'nl');
    }
}
