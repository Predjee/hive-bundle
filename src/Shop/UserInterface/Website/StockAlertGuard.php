<?php

declare(strict_types=1);

namespace Yiggle\Hive\Shop\UserInterface\Website;

use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\RateLimiter\RateLimiterFactoryInterface;
use Yiggle\Hive\Shared\Application\RateLimit\RateLimitPolicy;
use Yiggle\Hive\Shared\UserInterface\Http\SameSite;

/**
 * Nobody signs somebody else up for a hundred mails.
 *
 * @internal
 */
final readonly class StockAlertGuard
{
    public const string PER_VISITOR = 'yiggle_hive.rate_limit.stock_alert_visitor';

    public const string PER_ADDRESS = 'yiggle_hive.rate_limit.stock_alert_address';

    public function __construct(
        #[Autowire(service: self::PER_VISITOR)]
        private RateLimiterFactoryInterface $visitors,
        #[Autowire(service: self::PER_ADDRESS)]
        private RateLimiterFactoryInterface $addresses,
    ) {
    }

    public function allows(Request $request, string $email): bool
    {
        SameSite::require($request);

        return $this->visitors->create(RateLimitPolicy::key((string) $request->getClientIp()))->consume()->isAccepted()
            && $this->addresses->create(RateLimitPolicy::key(mb_strtolower($email)))->consume()->isAccepted();
    }
}
