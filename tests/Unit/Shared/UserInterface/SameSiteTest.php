<?php

declare(strict_types=1);

namespace Yiggle\Hive\Tests\Unit\Shared\UserInterface;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Symfony\Component\HttpFoundation\Request;
use Yiggle\Hive\Shared\UserInterface\Http\SameSite;

final class SameSiteTest extends TestCase
{
    /**
     * @param array<string, string> $headers
     */
    #[DataProvider('requests')]
    public function testWhoSentIt(string $url, array $headers, bool $isSent, bool $isProven): void
    {
        $request = Request::create($url, 'POST');
        $request->headers->add($headers);

        self::assertSame([$isSent, $isProven], [SameSite::sent($request), SameSite::isProven($request)]);
    }

    /**
     * @return iterable<string, array{string, array<string, string>, bool, bool}>
     */
    public static function requests(): iterable
    {
        $secure = 'https://shop.example/cart';
        yield 'the browser says so' => [$secure, [
            'Sec-Fetch-Site' => 'same-origin',
        ], true, true];
        foreach (['cross-site', 'same-site', 'none'] as $site) {
            yield 'the browser says ' . $site => [$secure, [
                'Sec-Fetch-Site' => $site,
                'Origin' => 'https://shop.example',
            ], false, false];
        }
        yield 'an older browser' => [$secure, [
            'Origin' => 'https://shop.example',
        ], true, true];
        yield 'in capitals, with the usual port' => [$secure, [
            'Origin' => 'https://Shop.example:443',
        ], true, true];
        yield 'another host' => [$secure, [
            'Origin' => 'https://evil.example',
        ], false, false];
        yield 'a subdomain' => [$secure, [
            'Origin' => 'https://blog.shop.example',
        ], false, false];
        yield 'another port' => [$secure, [
            'Origin' => 'https://shop.example:8443',
        ], false, false];
        yield 'its own port' => ['https://shop.example:8443/cart', [
            'Origin' => 'https://shop.example:8443',
        ], true, true];
        yield 'an insecure page of the same name' => [$secure, [
            'Origin' => 'http://shop.example',
        ], false, false];
        yield 'behind a proxy nobody told Symfony about' => ['http://shop.example/cart', [
            'Origin' => 'https://shop.example',
        ], true, true];
        yield 'hidden' => [$secure, [
            'Origin' => 'null',
        ], false, false];
        yield 'no origin' => [$secure, [
            'Origin' => '',
        ], false, false];
        yield 'only the page before' => [$secure, [
            'Referer' => 'https://shop.example/cart?a=b',
        ], true, true];
        yield 'nothing' => [$secure, [], true, false];
    }
}
