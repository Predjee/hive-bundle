<?php

declare(strict_types=1);

namespace Yiggle\Hive\Shared\UserInterface\Http;

use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;

/**
 * Whether a page of this site sent a request. For pages that are cached for every visitor and so hold no token: the browser's own word
 * on where a request comes from decides.
 *
 * @internal
 */
final class SameSite
{
    private function __construct()
    {
    }

    /**
     * Without both headers it is no browser, which has no visitor's cookie to misuse either.
     */
    public static function sent(Request $request): bool
    {
        $site = $request->headers->get('Sec-Fetch-Site');
        if ($site !== null) {
            return $site === 'same-origin';
        }
        $origin = $request->headers->get('Origin');

        return $origin === null || parse_url($origin, \PHP_URL_HOST) === $request->getHost();
    }

    /**
     * @throws AccessDeniedHttpException for a request another site sent
     */
    public static function require(Request $request): void
    {
        self::sent($request) || throw new AccessDeniedHttpException('Another site cannot do this for a visitor.');
    }
}
