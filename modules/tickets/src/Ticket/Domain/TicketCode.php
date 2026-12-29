<?php

declare(strict_types=1);

namespace Yiggle\Hive\Ticket\Domain;

/**
 * Sixteen signs, in fours, without those that look alike. Nobody finds one by trying, and a picture of it stays coarse enough to read in the dark.
 *
 * @internal
 */
final class TicketCode
{
    public const string PATTERN = '(?:[2-9A-HJ-NP-Z]{4}-){3}[2-9A-HJ-NP-Z]{4}';

    private const string SIGNS = '23456789ABCDEFGHJKLMNPQRSTUVWXYZ';

    private const int LENGTH = 16;

    private function __construct()
    {
    }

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
}
