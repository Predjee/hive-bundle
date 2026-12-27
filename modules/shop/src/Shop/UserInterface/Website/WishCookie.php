<?php

declare(strict_types=1);

namespace Yiggle\Hive\Shop\UserInterface\Website;

use Psr\Clock\ClockInterface;
use Symfony\Component\HttpFoundation\Cookie;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Yiggle\Hive\Shop\Application\Customer\KeptForBuyer;

/**
 * The visitor's wish list in the browser: a random token no script can read, and beside it how many products it holds, for the link in the
 * header of a cached page.
 *
 * @internal
 */
final readonly class WishCookie
{
    public const string TOKEN = 'hive_wishes';

    public const string COUNT = 'hive_wishes_count';

    public function __construct(
        private ClockInterface $clock,
    ) {
    }

    public function token(Request $request): ?string
    {
        $token = $request->cookies->all()[self::TOKEN] ?? null;

        return \is_string($token) && preg_match('/^[0-9a-f]{64}$/D', $token) === 1 ? $token : null;
    }

    public static function newToken(): string
    {
        return bin2hex(random_bytes(32));
    }

    public function keep(Request $request, Response $response, string $token): void
    {
        $response->headers->setCookie($this->cookie($request, self::TOKEN, $token));
    }

    public function forget(Response $response): void
    {
        $response->headers->clearCookie(self::TOKEN);
    }

    public function count(Request $request, Response $response, int $products): void
    {
        $response->headers->setCookie($this->cookie($request, self::COUNT, (string) $products)->withHttpOnly(false));
    }

    private function cookie(Request $request, string $name, string $value): Cookie
    {
        return Cookie::create($name, $value, $this->clock->now()->modify(\sprintf('+%d days', KeptForBuyer::DAYS)), '/', null, $request->isSecure(), true, false, Cookie::SAMESITE_LAX);
    }
}
