<?php

declare(strict_types=1);

namespace Yiggle\Hive\Tests\Unit\Shared\Infrastructure\Sulu;

use PHPUnit\Framework\TestCase;
use Sulu\Component\Localization\Localization;
use Sulu\Component\Webspace\Analyzer\Attributes\RequestAttributes;
use Sulu\Component\Webspace\Analyzer\RequestAnalyzerInterface;
use Sulu\Component\Webspace\Manager\WebspaceManagerInterface;
use Sulu\Component\Webspace\PortalInformation;
use Sulu\Component\Webspace\Webspace;
use Symfony\Component\HttpFoundation\Request;
use Yiggle\Hive\Shared\Infrastructure\Sulu\Url\WebspacePlaces;
use Yiggle\Hive\Shared\Infrastructure\Symfony\Routing\SitePlace;

final class WebspacePlacesTest extends TestCase
{
    public function testAPlaceIsAWebsiteInALanguage(): void
    {
        self::assertEquals([new SitePlace('coffee', 'nl', 'nl/'), new SitePlace('coffee', 'en', 'en/'), new SitePlace('tea', 'nl')], $this->places()->all(), 'What only redirects is none.');
    }

    public function testWhichOneIsVisited(): void
    {
        self::assertEquals(new SitePlace('coffee', 'nl', 'nl/'), $this->places()->current(self::at(self::portal('coffee', 'nl', '{host}/nl'))));
        self::assertEquals(new SitePlace('coffee', 'en', 'en/'), $this->places()->current(self::at(self::portal('coffee', null, '{host}', RequestAnalyzerInterface::MATCH_TYPE_PARTIAL), 'en')), 'Under /_hive the route says the language.');
        self::assertNull($this->places()->current(self::at(null)));
        self::assertNull($this->places()->current(new Request()));
    }

    private function places(): WebspacePlaces
    {
        $webspaces = $this->createStub(WebspaceManagerInterface::class);
        $webspaces->method('getPortalInformations')->willReturn([
            self::portal('coffee', 'nl', '{host}/nl'),
            self::portal('coffee', 'en', '{host}/en'),
            self::portal('coffee', null, '{host}', RequestAnalyzerInterface::MATCH_TYPE_PARTIAL),
            self::portal('tea', 'nl', 'thee.example'),
        ]);

        return new WebspacePlaces($webspaces);
    }

    private static function at(?PortalInformation $portal, ?string $locale = null): Request
    {
        return new Request(attributes: [
            '_sulu' => new RequestAttributes([
                'portalInformation' => $portal,
            ]),
            '_locale' => $locale,
        ]);
    }

    private static function portal(string $key, ?string $locale, string $url, int $type = RequestAnalyzerInterface::MATCH_TYPE_FULL): PortalInformation
    {
        $webspace = new Webspace();
        $webspace->setKey($key);

        return new PortalInformation($type, $webspace, null, $locale === null ? null : new Localization($locale), $url);
    }
}
