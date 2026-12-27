<?php

declare(strict_types=1);

namespace Yiggle\Hive\Shop\Domain;

/**
 * Sixteen signs, in fours, without those that look alike. Nobody finds one by trying.
 *
 * @internal
 */
final class GiftCardCode
{
    private const string SIGNS = '23456789ABCDEFGHJKLMNPQRSTUVWXYZ';

    private const int LENGTH = 16;

    public static function draw(): string
    {
        $code = '';
        for ($sign = 0; $sign < self::LENGTH; ++$sign) {
            $code .= self::SIGNS[random_int(0, \strlen(self::SIGNS) - 1)];
        }

        return self::written($code);
    }

    /**
     * However somebody types it: small letters, spaces, without the dashes.
     */
    public static function written(string $typed): string
    {
        return implode('-', str_split((string) preg_replace('/[^A-Z0-9]/', '', mb_strtoupper($typed)), 4));
    }

    /**
     * Enough to know which one it is, and not enough to use it.
     */
    public static function ending(string $code): string
    {
        return substr($code, -4);
    }
}
