<?php

declare(strict_types=1);

namespace Yiggle\Hive\Shop\UserInterface\Website;

use Psr\Clock\ClockInterface;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\HttpFoundation\Cookie;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * The visitor's cart in the browser: a random token no script can read, and beside it how many units it holds, so a
 * cached page can show the number without asking the server.
 *
 * @internal
 */
final readonly class CartCookie
{
    public const string TOKEN = 'hive_cart';

    public const string UNITS = 'hive_cart_units';

    public function __construct(
        private ClockInterface $clock,
        #[Autowire(param: 'yiggle_hive.shop.cart_days')]
        private int $days,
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

    public function count(Request $request, Response $response, int $units): void
    {
        $response->headers->setCookie($this->cookie($request, self::UNITS, (string) $units)->withHttpOnly(false));
    }

    private function cookie(Request $request, string $name, string $value): Cookie
    {
        return Cookie::create($name, $value, $this->clock->now()->modify(\sprintf('+%d days', $this->days)), '/', null, $request->isSecure(), true, false, Cookie::SAMESITE_LAX);
    }
}
