<?php

declare(strict_types=1);

namespace Yiggle\Hive\Returns\UserInterface\Website;

use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\RateLimiter\RateLimiterFactoryInterface;
use Yiggle\Hive\Shared\Application\RateLimit\RateLimitPolicy;
use Yiggle\Hive\Shared\UserInterface\Http\SameSite;

/**
 * Keeps a program from trying order numbers.
 *
 * @internal
 */
final readonly class ReturnGuard
{
    public const string LIMITER = 'yiggle_hive.rate_limit.returns';

    public function __construct(
        #[Autowire(service: self::LIMITER)]
        private RateLimiterFactoryInterface $visitors,
    ) {
    }

    public function allows(Request $request): bool
    {
        SameSite::require($request);

        return $this->visitors->create(RateLimitPolicy::key((string) $request->getClientIp()))->consume()->isAccepted();
    }
}
