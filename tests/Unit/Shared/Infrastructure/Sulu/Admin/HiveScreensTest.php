<?php

declare(strict_types=1);

namespace Yiggle\Hive\Tests\Unit\Shared\Infrastructure\Sulu\Admin;

use PHPUnit\Framework\TestCase;
use Sulu\Bundle\AdminBundle\Admin\Admin;
use Sulu\Bundle\AdminBundle\Admin\View\View;
use Sulu\Bundle\AdminBundle\Admin\View\ViewBuilderFactory;
use Sulu\Bundle\AdminBundle\Admin\View\ViewCollection;
use Symfony\Component\Translation\Loader\YamlFileLoader;
use Symfony\Component\Translation\Translator;
use Yiggle\Hive\Catalog\Application\Admin\ContentLocalesInterface;
use Yiggle\Hive\Catalog\Infrastructure\Sulu\Admin\CatalogAdmin;
use Yiggle\Hive\Catalog\Infrastructure\Sulu\Admin\CatalogSetupViews;
use Yiggle\Hive\Catalog\Infrastructure\Sulu\Admin\CategoryViews;
use Yiggle\Hive\Catalog\Infrastructure\Sulu\Admin\ProductViews;
use Yiggle\Hive\Discount\Infrastructure\Sulu\Admin\DiscountAdmin;
use Yiggle\Hive\Discount\Infrastructure\Sulu\Admin\DiscountViews;
use Yiggle\Hive\Form\Infrastructure\Sulu\Admin\FormAdmin;
use Yiggle\Hive\Invoicing\Infrastructure\Sulu\Admin\InvoicingAdmin;
use Yiggle\Hive\Ordering\Infrastructure\Sulu\Admin\OrderingAdmin;
use Yiggle\Hive\Payment\Infrastructure\Sulu\Admin\PaymentAdmin;
use Yiggle\Hive\Processing\Infrastructure\Sulu\Admin\ProcessingAdmin;
use Yiggle\Hive\Shared\Infrastructure\Sulu\Brand\BrandAdmin;
use Yiggle\Hive\Shared\Infrastructure\Sulu\Help\HelpAdmin;
use Yiggle\Hive\Submission\Infrastructure\Sulu\Admin\SubmissionAdmin;
use Yiggle\Hive\Tests\Support\Admin\HiveScreensAssertions;
use Yiggle\Hive\Tests\Support\Kernel\Security\TestSecurityChecker;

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
            new FormAdmin($factory, $security),
            new SubmissionAdmin($factory, $security),
            new PaymentAdmin($factory, $security),
            new DiscountAdmin(new DiscountViews($factory), $security),
            new OrderingAdmin($factory, $security),
            new InvoicingAdmin($factory, $security),
            new ProcessingAdmin($factory, $security),
            new BrandAdmin($factory, $security),
            new CatalogAdmin($security, new CatalogSetupViews($factory, $locales), new ProductViews($factory, $locales), new CategoryViews($factory, $locales)),
            new HelpAdmin(),
        ];
        usort($admins, static fn (Admin $a, Admin $b): int => $b::getPriority() <=> $a::getPriority());
        $collection = new ViewCollection();
        foreach ($admins as $admin) {
            $admin->configureViews($collection);
        }

        return array_map(static fn (\Sulu\Bundle\AdminBundle\Admin\View\ViewBuilderInterface $builder): View => $builder->getView(), array_values($collection->all()));
    }

    private static function translator(): Translator
    {
        $translator = new Translator('en');
        $translator->addLoader('yaml', new YamlFileLoader());
        foreach (['en', 'nl'] as $locale) {
            $translator->addResource('yaml', __DIR__ . '/../../../../../../translations/admin.' . $locale . '.yaml', $locale, 'admin');
        }

        return $translator;
    }
}
