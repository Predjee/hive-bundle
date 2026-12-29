<?php

declare(strict_types=1);

namespace Yiggle\Hive\Shared\Infrastructure\Install;

use Composer\InstalledVersions;

/**
 * A part of Hive somebody can tick. The value is its option under `yiggle_hive`.
 *
 * @internal
 */
enum Module: string
{
    case Forms = 'forms';

    case Catalog = 'catalog';

    case Commerce = 'commerce';

    case Shop = 'shop';

    case Picking = 'picking';

    case Warehouse = 'warehouse';

    case Tickets = 'tickets';

    case Crm = 'crm';

    case Account = 'account';

    public function label(): string
    {
        return match ($this) {
            self::Forms => 'Forms',
            self::Catalog => 'Product catalogue',
            self::Commerce => 'Commerce & payments',
            self::Shop => 'Webshop',
            self::Picking => 'Order picking',
            self::Warehouse => 'Warehouse management',
            self::Tickets => 'Tickets',
            self::Crm => 'CRM',
            self::Account => 'Customer accounts',
        };
    }

    /**
     * What somebody gets who ticks it.
     */
    public function hint(): string
    {
        return match ($this) {
            self::Forms => 'build forms in the admin, with steps, mails and webhooks',
            self::Catalog => 'products with variants, stock, search and filters',
            self::Commerce => 'prices, taking payments, VAT and invoices',
            self::Shop => 'cart, checkout, orders, delivery and returns',
            self::Picking => 'several orders in one round past the shelves',
            self::Warehouse => 'what lies on which shelf, and what came and went',
            self::Tickets => 'for a day, ten times or a chosen time, scanned at the door with a phone',
            self::Crm => 'who sent and bought what, on the contacts of Sulu',
            self::Account => 'customers log in with a link and see their orders',
        };
    }

    /**
     * @return list<self>
     */
    public function needs(): array
    {
        return match ($this) {
            self::Forms, self::Catalog, self::Picking => [],
            self::Commerce, self::Tickets, self::Crm => [self::Forms],
            self::Shop => [self::Catalog, self::Commerce],
            self::Warehouse => [self::Catalog],
            self::Account => [self::Crm],
        };
    }

    /**
     * @param list<self> $modules
     *
     * @return list<self> with everything they need, in the order of the list
     */
    public static function withNeeds(array $modules): array
    {
        $all = $modules;
        foreach ($modules as $module) {
            array_push($all, ...self::withNeeds($module->needs()));
        }

        return array_values(array_filter(self::cases(), static fn (self $module): bool => \in_array($module, $all, true)));
    }

    /**
     * @param list<self> $with everything the site uses
     *
     * @return list<string> what is left to do by hand
     */
    public function nextSteps(array $with): array
    {
        return match ($this) {
            self::Forms => [],
            self::Catalog => [
                ...(InstalledVersions::isInstalled('cmsig/seal-loupe-adapter') ? [] : ['For search and filters: composer require cmsig/seal-loupe-adapter']),
                'Set up product types and properties under Catalogue > Setup',
            ],
            self::Commerce => ['Fill in Hive settings > Business settings'],
            self::Shop => [
                'Put {{ hive_cart_link() }} in the header of your site and {{ hive_withdrawal_link() }} in its footer',
                'Add a checkout under Shop > Checkout and a delivery method under Shop > Delivery',
            ],
            self::Picking => \in_array(self::Shop, $with, true) ? [] : ['Orders come from the shop of this site, or from another one: connect it with yiggle/hive-woocommerce, or your own OrdersToPickInterface'],
            self::Warehouse => ['Add your places under Catalogue > Warehouse, a whole row at once, and print the stickers'],
            self::Tickets => ['Open Tickets and set up an event, then choose its tickets in a form. Give whoever stands at the door a role with the permission yiggle.hive.tickets'],
            self::Crm => ['Say in your privacy statement that you keep who sent what, then bin/console yiggle:hive:link-contacts for what was sent before'],
            self::Account => ['Put {{ hive_account_link() }} in the header of your site; with more than one domain, set framework.trusted_hosts'],
        };
    }
}
