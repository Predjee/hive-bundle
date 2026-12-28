<?php

declare(strict_types=1);

namespace Yiggle\Hive\Tests\Unit\Catalog\Infrastructure\Sulu;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Sulu\Component\Webspace\Manager\WebspaceCollection;
use Sulu\Component\Webspace\Manager\WebspaceManagerInterface;
use Sulu\Component\Webspace\Webspace;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\RequestStack;
use Symfony\Component\HttpKernel\Event\ControllerEvent;
use Symfony\Component\HttpKernel\HttpKernelInterface;
use Symfony\Component\Routing\RequestContext;
use Yiggle\Hive\Catalog\Infrastructure\Sulu\Website\PreviewWithoutWebspace;
use Yiggle\Hive\Catalog\Infrastructure\Sulu\Website\WebspaceOfLink;

final class PreviewWithoutWebspaceTest extends TestCase
{
    /**
     * @param array<string, string> $query
     */
    #[DataProvider('requests')]
    public function testOnlyAPreviewOfHiveWithoutAWebsiteGetsOne(string $route, array $query, ?string $expected): void
    {
        $request = new Request($query, attributes: [
            '_route' => $route,
        ]);
        $webspace = new Webspace();
        $webspace->setKey('website');
        $webspaces = $this->createStub(WebspaceManagerInterface::class);
        $webspaces->method('getWebspaceCollection')->willReturn(new WebspaceCollection([
            'website' => $webspace,
        ]));
        $listener = new PreviewWithoutWebspace(new WebspaceOfLink(new RequestContext(), new RequestStack(), $webspaces));

        $listener->choose(new ControllerEvent($this->createStub(HttpKernelInterface::class), static fn (): null => null, $request, null));

        self::assertSame($expected, $request->query->get('webspaceKey'));
    }

    /**
     * @return iterable<string, array{string, array<string, string>, string|null}>
     */
    public static function requests(): iterable
    {
        yield 'a product, by who may see no pages' => ['sulu_preview.render', [
            'provider' => 'hive_catalog_products',
            'locale' => 'en',
        ], 'website'];
        yield 'a website was chosen' => ['sulu_preview.render', [
            'provider' => 'hive_catalog_products',
            'webspaceKey' => 'other',
        ], 'other'];
        yield 'a page of Sulu' => ['sulu_preview.render', [
            'provider' => 'pages',
        ], null];
        yield 'something else' => ['hive_shop_cart', [
            'provider' => 'hive_catalog_products',
        ], null];
    }
}
