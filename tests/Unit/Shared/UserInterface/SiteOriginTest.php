<?php

declare(strict_types=1);

namespace Yiggle\Hive\Tests\Unit\Shared\UserInterface;

use PHPUnit\Framework\Attributes\TestWith;
use PHPUnit\Framework\TestCase;
use Symfony\Component\HttpFoundation\Request;
use Yiggle\Hive\Shared\UserInterface\Http\SiteOrigin;

final class SiteOriginTest extends TestCase
{
    #[\Override]
    protected function tearDown(): void
    {
        Request::setTrustedHosts([]);
    }

    #[TestWith(['https://shop.example.com/', 'https://shop.example.com'])]
    #[TestWith(['http://127.0.0.1:8020', 'http://127.0.0.1:8020'])]
    #[TestWith(['', 'http://localhost'])]
    public function testALinkInAMailGoesToTheAddressOfTheSiteWhateverTheRequestSays(string $defaultUri, string $origin): void
    {
        self::assertSame($origin, new SiteOrigin($defaultUri)->of(Request::create('https://made-up.example/account')));
    }

    public function testAHostThatSymfonyCheckedIsUsed(): void
    {
        Request::setTrustedHosts(['^second\\.example$']);

        self::assertSame('https://second.example', new SiteOrigin('https://shop.example.com')->of(Request::create('https://second.example/account')));
    }
}
