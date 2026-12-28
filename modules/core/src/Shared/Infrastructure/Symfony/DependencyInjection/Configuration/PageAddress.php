<?php

declare(strict_types=1);

namespace Yiggle\Hive\Shared\Infrastructure\Symfony\DependencyInjection\Configuration;

/**
 * One address in `yiggle_hive.pages`.
 *
 * @internal
 */
final class PageAddress
{
    public const string MESSAGE = '%s is not an address on your site, such as "/cart": it begins with a slash, does not end with one, and is not below /_hive or /admin.';

    private function __construct()
    {
    }

    public static function isWrong(mixed $address): bool
    {
        return ! \is_string($address) || preg_match('#^(/[\p{L}\p{N}._~-]+)+$#Du', $address) !== 1 || preg_match('#^/(_hive|admin)(/|$)#D', $address) === 1;
    }

    /**
     * `/cart` alone is the address in every language.
     *
     * @param array<array-key, mixed> $addresses
     *
     * @return array<array-key, mixed>
     */
    public static function perLanguage(array $addresses): array
    {
        return array_keys($addresses) === [0] ? [
            '*' => $addresses[0],
        ] : $addresses;
    }
}
