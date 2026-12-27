<?php

declare(strict_types=1);

namespace Yiggle\Hive\Shared\Infrastructure\Install;

use Yiggle\Hive\Shared\Application\Install\InstallBlock;
use Yiggle\Hive\Shared\Application\Install\InstallChoiceInterface;

/**
 * The answers the bundle brings itself: its own part, or none.
 *
 * @internal
 */
final readonly class OwnChoice implements InstallChoiceInterface
{
    public const string NONE = 'none';

    public const string OWN = 'own';

    public const string WITH_ACCOUNT = 'account';

    public const string WITH_PICKING = 'picking';

    /**
     * @param array<string, mixed> $configuration
     * @param list<string>         $nextSteps
     */
    private function __construct(
        private InstallBlock $block,
        private string $key,
        private string $label,
        private array $configuration = [],
        private array $nextSteps = [],
    ) {
    }

    /**
     * @return list<self>
     */
    public static function all(): array
    {
        $on = [
            'enabled' => true,
        ];

        return [
            new self(InstallBlock::Pim, self::NONE, 'Nowhere, this site has no products'),
            new self(InstallBlock::Pim, self::OWN, 'In this site, with the bundle\'s catalogue', [
                'catalog' => $on,
            ], [
                'For search and filters: composer require cmsig/seal-loupe-adapter, then bin/console cmsig:seal:reindex --index=hive_catalog --drop',
                'Set up product types and properties under Catalogue > Setup',
            ]),
            ...self::selling($on),
            ...self::contacts($on),
        ];
    }

    /**
     * @param array{enabled: true} $on
     *
     * @return list<self>
     */
    private static function selling(array $on): array
    {
        return [
            new self(InstallBlock::Shop, self::NONE, 'Nothing, products are only shown'),
            new self(InstallBlock::Shop, self::OWN, 'With the bundle\'s shop', [
                'shop' => $on,
            ], [
                'Put {{ hive_cart_link() }} in the header of your site and {{ hive_withdrawal_link() }} in its footer',
                'Add a checkout under Sales > Checkout and a delivery method under Sales > Delivery',
            ]),
            new self(InstallBlock::Shop, self::WITH_PICKING, 'With the bundle\'s shop, and rounds past the shelves for who picks the orders', [
                'shop' => $on,
                'picking' => $on,
            ], [
                'Put {{ hive_cart_link() }} in the header of your site and {{ hive_withdrawal_link() }} in its footer',
                'Add a checkout under Sales > Checkout and a delivery method under Sales > Delivery',
                'Say where each product lies with Place on the shelf, one by one or with an import file',
            ]),
        ];
    }

    /**
     * @param array{enabled: true} $on
     *
     * @return list<self>
     */
    private static function contacts(array $on): array
    {
        return [
            new self(InstallBlock::Crm, self::NONE, 'No, submissions stand on their own'),
            new self(InstallBlock::Crm, self::OWN, 'Yes, on the contacts of Sulu', [
                'crm' => $on,
            ], [
                'Say in your privacy statement that you keep who sent what, then bin/console yiggle:hive:link-contacts for what was sent before',
            ]),
            new self(InstallBlock::Crm, self::WITH_ACCOUNT, 'Yes, and they can log in to see it themselves', [
                'crm' => $on,
                'account' => $on,
            ], [
                'Say in your privacy statement that you keep who sent what, then bin/console yiggle:hive:link-contacts for what was sent before',
                'Put {{ hive_account_link() }} in the header of your site; with more than one domain, set framework.trusted_hosts',
            ]),
        ];
    }

    #[\Override]
    public function block(): InstallBlock
    {
        return $this->block;
    }

    #[\Override]
    public function key(): string
    {
        return $this->key;
    }

    #[\Override]
    public function label(): string
    {
        return $this->label;
    }

    #[\Override]
    public function configuration(): array
    {
        return $this->configuration;
    }

    #[\Override]
    public function nextSteps(): array
    {
        return $this->nextSteps;
    }
}
