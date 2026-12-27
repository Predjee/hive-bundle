<?php

declare(strict_types=1);

namespace Yiggle\Hive\Tests\Unit\Shared\Application\Admin\Help;

use PHPUnit\Framework\TestCase;
use Symfony\Component\Yaml\Yaml;
use Yiggle\Hive\Invoicing\Application\Admin\InvoicingAdminKeys;
use Yiggle\Hive\Invoicing\Application\Layout\CurrentInvoiceLayout;
use Yiggle\Hive\Ordering\Application\Admin\OrderingAdminKeys;
use Yiggle\Hive\Shared\Application\Admin\Help\HelpFact;
use Yiggle\Hive\Shared\Application\Admin\Help\HelpSubject;
use Yiggle\Hive\Shared\Application\Admin\Help\HelpTopic;
use Yiggle\Hive\Tests\Support\Invoicing\InMemoryInvoiceLayouts;
use Yiggle\Hive\Tests\Support\Invoicing\InvoiceFixtures;
use Yiggle\Hive\Tests\Support\Packages\Packages;
use Yiggle\Hive\Tests\Support\Shared\HelpProviders;

final class HelpFactsTest extends TestCase
{
    public function testTheInvoiceLayoutTellsTheNextLookTheVersionAndWhatTheSellerLacks(): void
    {
        $facts = HelpProviders::all($this)->facts(InvoicingAdminKeys::LAYOUT_VIEW, new HelpSubject());

        self::assertSame([
            'yiggle_hive.help.facts.invoicing.next_look',
            'yiggle_hive.help.facts.invoicing.no_version',
            'yiggle_hive.help.facts.shop.seller_details',
        ], array_map(static fn (HelpFact $fact): string => $fact->key, $facts));
        self::assertSame($facts[0]->parameters['color'], $facts[0]->swatch);
        self::assertSame(6, $facts[2]->parameters['missing']);
    }

    public function testAnIssuedLayoutVersionIsNamedWithItsNumber(): void
    {
        $layouts = new InMemoryInvoiceLayouts();
        new CurrentInvoiceLayout($layouts, InvoiceFixtures::anyBlock(), InvoiceFixtures::houseStyle())->version();

        $facts = HelpProviders::all($this, layouts: $layouts)->facts(InvoicingAdminKeys::LIST_VIEW, new HelpSubject());

        self::assertSame('yiggle_hive.help.facts.invoicing.version', $facts[1]->key);
        self::assertSame(1, $facts[1]->parameters['number']);
        self::assertSame(InvoicingAdminKeys::LAYOUT_VIEW, $facts[1]->link?->view, 'The list leads to the layout; the layout does not lead to itself.');
        self::assertCount(2, $facts, 'The invoice list does not repeat the seller details.');
    }

    public function testACompleteShopLacksNothing(): void
    {
        $facts = HelpProviders::all($this, InvoiceFixtures::completeShop())->facts(OrderingAdminKeys::SHOP_SETTINGS_VIEW . '.details', new HelpSubject());

        self::assertSame(0, $facts[0]->parameters['missing']);
    }

    public function testEveryTextOfTheHelpIsThereInEnglishAndDutch(): void
    {
        $keys = [];
        foreach (HelpTopic::cases() as $topic) {
            $keys = [...$keys, $topic->titleKey(), ...$topic->stepKeys()];
        }
        $named = [
            'en' => [],
            'nl' => [],
        ];
        foreach (['en', 'nl'] as $locale) {
            $help = array_merge(...array_map(static fn (string $file): array => self::flatten(Yaml::parseFile($file)), Packages::translations('admin', $locale)));
            foreach ($keys as $key) {
                self::assertArrayHasKey($key, $help, $locale);
            }
            foreach (array_keys($help) as $key) {
                if (str_starts_with($key, 'yiggle_hive.help.')) {
                    self::assertDoesNotMatchRegularExpression('/<|yiggle_hive\.|[a-z]+_[a-z]+:|%/', $help[$key], $key);
                    $named[$locale][] = $key;
                }
            }
        }
        self::assertSame($named['en'], $named['nl'], 'Both languages have the same help texts.');
    }

    /**
     * @param array<mixed> $tree
     *
     * @return array<string, string>
     */
    private static function flatten(array $tree, string $prefix = ''): array
    {
        $flat = [];
        foreach ($tree as $key => $value) {
            $flat = \is_array($value) ? [...$flat, ...self::flatten($value, $prefix . $key . '.')] : [
                ...$flat,
                $prefix . $key => (string) $value,
            ];
        }

        return $flat;
    }
}
