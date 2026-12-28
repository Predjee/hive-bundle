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
     * Without any word of a browser it is no browser, which has no visitor's cookie to misuse either.
     */
    public static function sent(Request $request): bool
    {
        return self::isProven($request) || ($request->headers->get('Sec-Fetch-Site') === null && $request->headers->get('Origin') === null);
    }

    /**
     * For a page that a link alone opens: a request that does not say where it comes from is refused.
     */
    public static function isProven(Request $request): bool
    {
        $site = $request->headers->get('Sec-Fetch-Site');
        if ($site !== null) {
            return $site === 'same-origin';
        }
        return self::isOwn($request, $request->headers->get('Origin') ?? $request->headers->get('Referer') ?? '');
    }

    private static function isOwn(Request $request, string $address): bool
    {
        $source = parse_url($address);
        if (! \is_array($source) || ! isset($source['scheme'], $source['host'])) {
            return false;
        }
        $isSecure = strtolower($source['scheme']) === 'https';
        $port = $source['port'] ?? null;
        $host = strtolower($source['host']) . ($port === null || $port === ($isSecure ? 443 : 80) ? '' : ':' . $port);

        // Behind a proxy that is not in trusted_proxies a secure page looks like an insecure one; the other way round is somebody else.
        return $host === strtolower($request->getHttpHost()) && ($isSecure || ! $request->isSecure());
    }

    /**
     * @throws AccessDeniedHttpException for a request another site sent
     */
    public static function require(Request $request): void
    {
        self::sent($request) || throw new AccessDeniedHttpException('Another site cannot do this for a visitor.');
    }
}
