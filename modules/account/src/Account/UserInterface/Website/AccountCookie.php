<?php

declare(strict_types=1);

namespace Yiggle\Hive\Account\UserInterface\Website;

use Psr\Clock\ClockInterface;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\HttpFoundation\Cookie;
use Symfony\Component\HttpFoundation\HeaderUtils;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * The browser's key to the account, which no script can read. Sulu's choice of target group goes whenever it changes, so Sulu chooses
 * again.
 *
 * @internal
 */
final readonly class AccountCookie
{
    public const string NAME = 'hive_account';

    private const array SULU_TARGET_GROUP = ['_svtg', '_svs'];

    public function __construct(
        private ClockInterface $clock,
        #[Autowire(param: 'yiggle_hive.account.days')]
        private int $days,
    ) {
    }

    /**
     * Sulu's cache asks for the target group in a request of its own, which has the cookies in the header only.
     */
    public function token(Request $request): ?string
    {
        $cookies = $request->cookies->all();
        $token = $cookies[self::NAME] ?? HeaderUtils::parseQuery((string) $request->headers->get('cookie'), false, ';')[self::NAME] ?? null;

        return \is_string($token) && preg_match('/^[0-9a-f]{64}$/D', $token) === 1 ? $token : null;
    }

    public function keep(Request $request, Response $response, string $token): void
    {
        $response->headers->setCookie(Cookie::create(self::NAME, $token, $this->clock->now()->modify(\sprintf('+%d days', $this->days)), '/', null, $request->isSecure(), true, false, Cookie::SAMESITE_LAX));
        self::chooseAgain($response);
    }

    public function forget(Response $response): void
    {
        $response->headers->clearCookie(self::NAME);
        self::chooseAgain($response);
    }

    private static function chooseAgain(Response $response): void
    {
        foreach (self::SULU_TARGET_GROUP as $cookie) {
            $response->headers->clearCookie($cookie);
        }
        // Pages the browser kept from before show what is meant for somebody else.
        $response->headers->set('Clear-Site-Data', '"cache"');
    }
}
