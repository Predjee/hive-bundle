<?php

declare(strict_types=1);

namespace Yiggle\Hive\Account\UserInterface\Website;

use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;
use Symfony\Component\RateLimiter\RateLimiterFactoryInterface;
use Yiggle\Hive\Shared\Application\RateLimit\RateLimitPolicy;

/**
 * Another site cannot ask for a link or log somebody in, and nobody fills a mailbox or tries a list of addresses.
 *
 * @internal
 */
final readonly class LoginGuard
{
    public const string PER_VISITOR = 'yiggle_hive.rate_limit.login_visitor';

    public const string PER_ADDRESS = 'yiggle_hive.rate_limit.login_address';

    public function __construct(
        #[Autowire(service: self::PER_VISITOR)]
        private RateLimiterFactoryInterface $visitors,
        #[Autowire(service: self::PER_ADDRESS)]
        private RateLimiterFactoryInterface $addresses,
    ) {
    }

    /**
     * @throws AccessDeniedHttpException for a request another site sent
     */
    public function requireThisSite(Request $request): void
    {
        $site = $request->headers->get('Sec-Fetch-Site');
        $origin = $request->headers->get('Origin');
        if ($site === null ? $origin !== null && parse_url($origin, \PHP_URL_HOST) !== $request->getHost() : $site !== 'same-origin') {
            throw new AccessDeniedHttpException('Another site cannot log somebody in.');
        }
    }

    public function allowsVisitor(Request $request): bool
    {
        return $this->visitors->create(RateLimitPolicy::key((string) $request->getClientIp()))->consume()->isAccepted();
    }

    public function allowsAddress(string $email): bool
    {
        return $this->addresses->create(RateLimitPolicy::key(mb_strtolower($email)))->consume()->isAccepted();
    }
}
