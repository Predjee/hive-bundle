<?php

declare(strict_types=1);

namespace Yiggle\Hive\Ticket\UserInterface\Door;

use Symfony\Component\HttpFoundation\Cookie;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * What a phone proves itself with: one per door, that no script can read and no other site can send.
 *
 * @internal
 */
final class PhoneCookie
{
    private const string NAME = 'hive_door_';

    private function __construct()
    {
    }

    public static function of(Request $request, string $gateId): string
    {
        return $request->cookies->getString(self::NAME . $gateId);
    }

    /**
     * It says nothing about how long the door works: the server knows.
     */
    public static function keep(Request $request, Response $response, string $gateId, string $token): void
    {
        $response->headers->setCookie(Cookie::create(self::NAME . $gateId, $token, '+1 year', '/', null, $request->isSecure(), true, false, Cookie::SAMESITE_STRICT));
    }

    public static function forget(Response $response, string $gateId): void
    {
        $response->headers->clearCookie(self::NAME . $gateId);
    }
}
