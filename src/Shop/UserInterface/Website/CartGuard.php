<?php

declare(strict_types=1);

namespace Yiggle\Hive\Shop\UserInterface\Website;

use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;
use Symfony\Component\RateLimiter\RateLimiterFactoryInterface;
use Yiggle\Hive\Shared\Application\RateLimit\RateLimitPolicy;

/**
 * Who may change a cart: a page of this site, within the limit per IP address. The pages with the button are cached for
 * every visitor and hold no token, so the browser's own word on where a request comes from decides.
 *
 * @internal
 */
final readonly class CartGuard
{
    public const string LIMITER = 'yiggle_hive.rate_limit.cart_changes';

    public function __construct(
        #[Autowire(service: self::LIMITER)]
        private RateLimiterFactoryInterface $limiter,
    ) {
    }

    /**
     * False when the limit is reached.
     *
     * @throws AccessDeniedHttpException for a request another site sent
     */
    public function allows(Request $request): bool
    {
        if (! self::isFromThisSite($request)) {
            throw new AccessDeniedHttpException('Another site cannot change a cart.');
        }

        return $this->limiter->create(RateLimitPolicy::key((string) $request->getClientIp()))->consume()->isAccepted();
    }

    /**
     * Without both headers it is no browser, which has no visitor's cookie to misuse either.
     */
    private static function isFromThisSite(Request $request): bool
    {
        $site = $request->headers->get('Sec-Fetch-Site');
        if ($site !== null) {
            return $site === 'same-origin';
        }
        $origin = $request->headers->get('Origin');

        return $origin === null || parse_url($origin, \PHP_URL_HOST) === $request->getHost();
    }
}
