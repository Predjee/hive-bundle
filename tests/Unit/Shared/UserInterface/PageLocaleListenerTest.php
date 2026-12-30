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
use Yiggle\Hive\Shared\Infrastructure\Symfony\Routing\PlaceLocales;
use Yiggle\Hive\Shared\Infrastructure\Symfony\Routing\SitePlace;
use Yiggle\Hive\Shared\Infrastructure\Symfony\Routing\SitePlacesInterface;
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
        new PageLocaleListener($locales, self::places('en'))(new RequestEvent(self::createStub(HttpKernelInterface::class), $request, HttpKernelInterface::MAIN_REQUEST));

        self::assertSame($expected, $translator->getLocale());
        self::assertSame($expected, $locales->getLocale(), 'What a template reads as app.locale.');
        self::assertSame($expected === 'nl', $request->getLocale() === 'nl');
    }

    public function testARegionIsWrittenAsTheSiteDoes(): void
    {
        $request = Request::create('/_hive/ticket/abc?_locale=en_GB');
        $locales = new LocaleSwitcher('en_gb', []);
        new PageLocaleListener($locales, self::places('en_gb'))(new RequestEvent(self::createStub(HttpKernelInterface::class), $request, HttpKernelInterface::MAIN_REQUEST));

        self::assertSame('en_gb', $locales->getLocale(), 'What Sulu looks the address of a page up with.');
    }

    public function testTheLanguageOfTheSiteIsOneItHas(): void
    {
        self::assertSame('nl', self::places('nl')->default(), 'Not the `en` a new project starts with.');
        self::assertSame('en', self::places('en')->default());
    }

    private static function places(string $locale): PlaceLocales
    {
        return new PlaceLocales(new readonly class($locale) implements SitePlacesInterface {
            public function __construct(
                private string $locale,
            ) {
            }

            #[\Override]
            public function all(): array
            {
                return [new SitePlace('website', $this->locale, '')];
            }

            #[\Override]
            public function current(Request $request): ?SitePlace
            {
                return null;
            }
        });
    }
}
