<?php

declare(strict_types=1);

namespace Yiggle\Hive\Submission\UserInterface\Security;

use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\RateLimiter\RateLimiterFactoryInterface;
use Yiggle\Hive\Shared\Application\RateLimit\RateLimitPolicy;

/**
 * Nobody fills somebody else's mailbox with links to a form.
 *
 * @internal
 */
final readonly class LaterGuard
{
    public const string PER_VISITOR = 'yiggle_hive.rate_limit.later_visitor';

    public const string PER_ADDRESS = 'yiggle_hive.rate_limit.later_address';

    public function __construct(
        #[Autowire(service: self::PER_VISITOR)]
        private RateLimiterFactoryInterface $visitors,
        #[Autowire(service: self::PER_ADDRESS)]
        private RateLimiterFactoryInterface $addresses,
    ) {
    }

    public function allows(Request $request, string $email): bool
    {
        return $this->visitors->create(RateLimitPolicy::key((string) $request->getClientIp()))->consume()->isAccepted()
            && $this->addresses->create(RateLimitPolicy::key(mb_strtolower($email)))->consume()->isAccepted();
    }
}
