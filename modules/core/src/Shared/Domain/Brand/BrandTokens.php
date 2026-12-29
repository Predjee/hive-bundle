<?php

declare(strict_types=1);

namespace Yiggle\Hive\Shared\Domain\Brand;

/**
 * Properties of the stylesheet that have no field of their own, such as `offer-radius` for `--hive-offer-radius`. Checked, as they end up in a
 * stylesheet as they are.
 *
 * @internal
 */
final class BrandTokens
{
    private const string NAME = '/^[a-z][a-z0-9]*(-[a-z0-9]+)*$/D';

    /**
     * No end of the rule, no comment, nothing from elsewhere.
     */
    private const string NOT_IN_A_VALUE = '~[;{}<>\\\\@]|/\*|url\(|[\r\n]~i';

    private function __construct()
    {
    }

    /**
     * @param array<string, string> $tokens
     *
     * @return array<string, string>
     */
    public static function checked(array $tokens): array
    {
        foreach ($tokens as $name => $value) {
            preg_match(self::NAME, $name) === 1 || throw new InvalidBrand(\sprintf('"%s" is not a token; write "offer-radius" for --hive-offer-radius.', $name));
            trim($value) !== '' && preg_match(self::NOT_IN_A_VALUE, $value) === 0 || throw new InvalidBrand(\sprintf('The token "%s" cannot be "%s".', $name, $value));
        }

        return $tokens;
    }
}
