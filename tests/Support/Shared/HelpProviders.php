<?php

declare(strict_types=1);

namespace Yiggle\Hive\Tests\Support\Shared;

use PHPUnit\Framework\TestCase;
use Symfony\Component\Translation\LocaleSwitcher;
use Yiggle\Hive\Form\Application\Admin\Help\FormHelpFacts;
use Yiggle\Hive\Form\Application\Locale\FormLocale;
use Yiggle\Hive\Form\Application\Mail\MailTemplateRegistry;
use Yiggle\Hive\Form\Domain\Repository\FormRepositoryInterface;
use Yiggle\Hive\Invoicing\Application\Admin\Help\InvoicingHelpFacts;
use Yiggle\Hive\Notification\Application\Mail\Branding\MailBrandingResolver;
use Yiggle\Hive\Notification\Application\Mail\Help\MailHelpFacts;
use Yiggle\Hive\Ordering\Application\Admin\Help\ShopHelpFacts;
use Yiggle\Hive\Ordering\Domain\Model\ShopSettings;
use Yiggle\Hive\Shared\Application\Admin\Help\HelpFacts;
use Yiggle\Hive\Tests\Support\Form\InMemoryFormBrands;
use Yiggle\Hive\Tests\Support\Invoicing\InMemoryInvoiceLayouts;
use Yiggle\Hive\Tests\Support\Invoicing\InvoiceFixtures;
use Yiggle\Hive\Tests\Support\Ordering\InMemoryShopSettings;

/**
 * Every context's help, as the container collects it.
 */
final class HelpProviders
{
    public static function all(TestCase $test, ?ShopSettings $shop = null, ?InMemoryInvoiceLayouts $layouts = null): HelpFacts
    {
        $forms = new \ReflectionMethod($test, 'createStub')->invoke($test, FormRepositoryInterface::class);
        \assert($forms instanceof FormRepositoryInterface);
        $brands = new InMemoryFormBrands();
        $shopFacts = new ShopHelpFacts(new InMemoryShopSettings($shop));

        return new HelpFacts([
            new FormHelpFacts($forms, $brands, TestBrands::resolver()),
            new MailHelpFacts($forms, new MailBrandingResolver(new MailTemplateRegistry(), TestBrands::resolver(), $brands), new FormLocale(new LocaleSwitcher('en', []), new OneLanguage())),
            $shopFacts,
            new InvoicingHelpFacts(InvoiceFixtures::houseStyle(), $layouts ?? new InMemoryInvoiceLayouts(), $shopFacts),
        ]);
    }
}
