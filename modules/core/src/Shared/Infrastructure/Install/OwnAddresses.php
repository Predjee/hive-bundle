<?php

declare(strict_types=1);

namespace Yiggle\Hive\Shared\Infrastructure\Install;

/**
 * Addresses the installer proposes for the pages of a module. Every language but Dutch gets the English one, until the site says
 * otherwise.
 *
 * @internal
 */
final class OwnAddresses
{
    private const array PAGES = [
        'forms' => [
            'continue' => ['/continue', '/verder'],
        ],
        'catalog' => [
            'catalog/search' => ['/products', '/producten'],
        ],
        'commerce' => [
            'pay' => ['/pay', '/betalen'],
            'invoice' => ['/invoice', '/factuur'],
        ],
        'shop' => [
            'cart' => ['/cart', '/winkelwagen'],
            'checkout' => ['/checkout', '/afrekenen'],
            'wish-list' => ['/wish-list', '/verlanglijst'],
            'return' => ['/return', '/retour'],
            'withdraw' => ['/withdraw', '/herroepen'],
            'review' => ['/review', '/beoordelen'],
            'downloads' => ['/downloads', '/downloads'],
        ],
        'tickets' => [
            'tickets' => ['/tickets', '/tickets'],
            'door' => ['/door', '/deur'],
        ],
        'crm' => [
            'mail-consent' => ['/mail-preferences', '/mailvoorkeuren'],
        ],
        'account' => [
            'account' => ['/my-account', '/mijn-account'],
        ],
    ];

    private function __construct()
    {
    }

    /**
     * @param list<Module> $modules
     *
     * @return array<string, array<string, string>> for `yiggle_hive.pages`
     */
    public static function of(array $modules): array
    {
        return array_map(static fn (array $address): array => [
            '*' => $address[0],
            'nl' => $address[1],
        ], array_merge(...array_map(static fn (Module $module): array => self::PAGES[$module->value] ?? [], $modules)));
    }
}
