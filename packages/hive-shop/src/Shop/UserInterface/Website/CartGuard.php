<?php

declare(strict_types=1);

namespace Yiggle\Hive\Shop\UserInterface\Website;

use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;
use Symfony\Component\RateLimiter\RateLimiterFactoryInterface;
use Yiggle\Hive\Shared\Application\RateLimit\RateLimitPolicy;
use Yiggle\Hive\Shared\UserInterface\Http\SameSite;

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
        SameSite::require($request);

        return $this->limiter->create(RateLimitPolicy::key((string) $request->getClientIp()))->consume()->isAccepted();
    }
}
