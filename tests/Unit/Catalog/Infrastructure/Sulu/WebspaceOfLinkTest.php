<?php

declare(strict_types=1);

namespace Yiggle\Hive\Tests\Unit\Catalog\Infrastructure\Sulu;

use PHPUnit\Framework\TestCase;
use Sulu\Component\Localization\Localization;
use Sulu\Component\Webspace\Manager\WebspaceCollection;
use Sulu\Component\Webspace\Manager\WebspaceManagerInterface;
use Sulu\Component\Webspace\Webspace;
use Symfony\Component\HttpFoundation\RequestStack;
use Symfony\Component\Routing\RequestContext;
use Yiggle\Hive\Catalog\Infrastructure\Sulu\Website\WebspaceOfLink;

final class WebspaceOfLinkTest extends TestCase
{
    public function testAMailFromTheQueueLinksToAWebsiteInItsLanguage(): void
    {
        $link = $this->link(new RequestContext());

        self::assertSame(['english', 'dutch', 'english'], [$link->key('en'), $link->key('nl'), $link->key('fr')]);
    }

    public function testAVisitorStaysOnTheirWebsite(): void
    {
        $context = new RequestContext();
        $context->setParameter('webspace', 'outlet');

        self::assertSame('outlet', $this->link($context)->key('nl'));
    }

    private function link(RequestContext $context): WebspaceOfLink
    {
        $webspaces = $this->createStub(WebspaceManagerInterface::class);
        $collection = new WebspaceCollection();
        $collection->setWebspaces([
            'english' => self::webspace('english', 'en'),
            'dutch' => self::webspace('dutch', 'nl'),
        ]);
        $webspaces->method('getWebspaceCollection')->willReturn($collection);

        return new WebspaceOfLink($context, new RequestStack(), $webspaces);
    }

    private static function webspace(string $key, string $locale): Webspace
    {
        $webspace = new Webspace();
        $webspace->setKey($key);
        $webspace->addLocalization(new Localization($locale));

        return $webspace;
    }
}
