<?php

declare(strict_types=1);

namespace Yiggle\Hive\Tests\Unit\Shared\Infrastructure\Sulu\Admin;

use PHPUnit\Framework\TestCase;
use Sulu\Bundle\AdminBundle\Admin\Admin;
use Sulu\Bundle\AdminBundle\Admin\View\View;
use Sulu\Bundle\AdminBundle\Admin\View\ViewBuilderFactory;
use Sulu\Bundle\AdminBundle\Admin\View\ViewCollection;
use Symfony\Component\DependencyInjection\ServiceLocator;
use Symfony\Component\Translation\Loader\YamlFileLoader;
use Symfony\Component\Translation\Translator;
use Yiggle\Hive\Catalog\Application\Admin\ContentLocalesInterface;
use Yiggle\Hive\Catalog\Infrastructure\Sulu\Admin\CatalogAdmin;
use Yiggle\Hive\Catalog\Infrastructure\Sulu\Admin\CatalogSetupViews;
use Yiggle\Hive\Catalog\Infrastructure\Sulu\Admin\CategoryViews;
use Yiggle\Hive\Catalog\Infrastructure\Sulu\Admin\ProductViews;
use Yiggle\Hive\Crm\Infrastructure\Sulu\Admin\ContactGroupViews;
use Yiggle\Hive\Crm\Infrastructure\Sulu\Admin\CrmAdmin;
use Yiggle\Hive\Discount\Infrastructure\Sulu\Admin\DiscountAdmin;
use Yiggle\Hive\Discount\Infrastructure\Sulu\Admin\DiscountViews;
use Yiggle\Hive\Form\Application\Kind\FormKindRegistry;
use Yiggle\Hive\Form\Infrastructure\Sulu\Admin\FormAdmin;
use Yiggle\Hive\Invoicing\Infrastructure\Sulu\Admin\InvoicingAdmin;
use Yiggle\Hive\Ordering\Application\Business\BusinessProfile;
use Yiggle\Hive\Ordering\Infrastructure\Sulu\Admin\OrderingAdmin;
use Yiggle\Hive\Payment\Infrastructure\Sulu\Admin\PaymentAdmin;
use Yiggle\Hive\Picking\Infrastructure\Sulu\Admin\PickingAdmin;
use Yiggle\Hive\Processing\Infrastructure\Sulu\Admin\ProcessingAdmin;
use Yiggle\Hive\Shared\Infrastructure\Sulu\Brand\BrandAdmin;
use Yiggle\Hive\Shared\Infrastructure\Sulu\Help\HelpAdmin;
use Yiggle\Hive\Shop\Application\Checkout\CheckoutFormKind;
use Yiggle\Hive\Shop\Application\Withdrawal\WithdrawalFormKind;
use Yiggle\Hive\Shop\Infrastructure\Sulu\Admin\DeliveryViews;
use Yiggle\Hive\Shop\Infrastructure\Sulu\Admin\GiftCardViews;
use Yiggle\Hive\Shop\Infrastructure\Sulu\Admin\PriceAgreementViews;
use Yiggle\Hive\Shop\Infrastructure\Sulu\Admin\PromotionViews;
use Yiggle\Hive\Shop\Infrastructure\Sulu\Admin\ReviewViews;
use Yiggle\Hive\Shop\Infrastructure\Sulu\Admin\ShopAdmin;
use Yiggle\Hive\Shop\Infrastructure\Sulu\Admin\WantedViews;
use Yiggle\Hive\Submission\Infrastructure\Sulu\Admin\SubmissionAdmin;
use Yiggle\Hive\Tests\Support\Admin\HiveScreensAssertions;
use Yiggle\Hive\Tests\Support\Kernel\Security\TestSecurityChecker;
use Yiggle\Hive\Tests\Support\Ordering\InMemoryShopSettings;
use Yiggle\Hive\Tests\Support\Packages\Packages;
use Yiggle\Hive\Warehouse\Infrastructure\Sulu\Admin\WarehouseAdmin;

final class HiveScreensTest extends TestCase
{
    public function testEveryScreenHasHelpLastAnOrderedToolbarAndAnIntro(): void
    {
        HiveScreensAssertions::assertEveryScreen($this->views(), self::translator());
    }

    /**
     * @return list<View>
     */
    private function views(): array
    {
        $factory = new ViewBuilderFactory();
        $security = new TestSecurityChecker();
        $locales = $this->createStub(ContentLocalesInterface::class);
        $locales->method('all')->willReturn(['en']);
        $admins = [
            new FormAdmin($factory, $security, kinds: self::kinds()),
            new SubmissionAdmin($factory, $security),
            new PaymentAdmin($factory, $security),
            new DiscountAdmin(new DiscountViews($factory), $security),
            new OrderingAdmin($factory, $security),
            new InvoicingAdmin($factory, $security),
            new ProcessingAdmin($factory, $security),
            new BrandAdmin($factory, $security),
            new CatalogAdmin($security, new CatalogSetupViews($factory, $locales), new ProductViews($factory, $locales), new CategoryViews($factory, $locales)),
            new ShopAdmin($security, [new DeliveryViews($factory, $locales), new PriceAgreementViews($factory), new PromotionViews($factory, $locales), new GiftCardViews($factory), new WantedViews($factory, $locales), new ReviewViews($factory)], $factory),
            new PickingAdmin($security, $factory),
            new WarehouseAdmin($security, $factory),
            new CrmAdmin($security, $factory, new ContactGroupViews($factory)),
            new HelpAdmin(),
        ];
        usort($admins, static fn (Admin $a, Admin $b): int => $b::getPriority() <=> $a::getPriority());
        $collection = new ViewCollection();
        foreach ($admins as $admin) {
            $admin->configureViews($collection);
        }

        return array_map(static fn (\Sulu\Bundle\AdminBundle\Admin\View\ViewBuilderInterface $builder): View => $builder->getView(), array_values($collection->all()));
    }

    private static function kinds(): FormKindRegistry
    {
        return new FormKindRegistry(new ServiceLocator([
            CheckoutFormKind::KEY => static fn (): CheckoutFormKind => new CheckoutFormKind(new BusinessProfile(new InMemoryShopSettings())),
            WithdrawalFormKind::KEY => static fn (): WithdrawalFormKind => new WithdrawalFormKind(),
        ]));
    }

    private static function translator(): Translator
    {
        $translator = new Translator('en');
        $translator->addLoader('yaml', new YamlFileLoader());
        foreach (['en', 'nl'] as $locale) {
            foreach (Packages::translations('admin', $locale) as $file) {
                $translator->addResource('yaml', $file, $locale, 'admin');
            }
        }

        return $translator;
    }
}
