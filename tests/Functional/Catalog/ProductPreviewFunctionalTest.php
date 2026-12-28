<?php

declare(strict_types=1);

namespace Yiggle\Hive\Tests\Functional\Catalog;

use Sulu\Bundle\AdminBundle\Metadata\FormMetadata\FieldMetadata;
use Sulu\Bundle\AdminBundle\Metadata\FormMetadata\FormMetadata;
use Sulu\Bundle\PreviewBundle\Preview\Preview;
use Sulu\Bundle\PreviewBundle\Preview\PreviewContext;
use Sulu\Component\Security\Authorization\PermissionTypes;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpKernel\HttpKernelInterface;
use Yiggle\Hive\Catalog\Application\Admin\CatalogAdminKeys;
use Yiggle\Hive\Catalog\Application\Admin\Input\CategoryInput;
use Yiggle\Hive\Catalog\Application\Admin\Input\ProductTypeInput;
use Yiggle\Hive\Catalog\Application\Admin\Message\CreateCategoryMessage;
use Yiggle\Hive\Catalog\Application\Admin\Message\CreateProductMessage;
use Yiggle\Hive\Catalog\Application\Admin\Message\CreateProductTypeMessage;
use Yiggle\Hive\Catalog\Application\Product\ProductChange;
use Yiggle\Hive\Catalog\Application\View\ProductPreviewInterface;
use Yiggle\Hive\Catalog\Application\View\ProductViewProviderInterface;
use Yiggle\Hive\Catalog\Domain\Model\Attribute;
use Yiggle\Hive\Catalog\Domain\Model\Category;
use Yiggle\Hive\Catalog\Domain\Model\Product;
use Yiggle\Hive\Catalog\Domain\Model\ProductType;
use Yiggle\Hive\Catalog\Infrastructure\Sulu\Product\ReadOnlyFieldsVisitor;
use Yiggle\Hive\Catalog\UserInterface\Controller\Website\CatalogPreviewDefaults;
use Yiggle\Hive\Catalog\UserInterface\Controller\Website\ProductPreviewController;
use Yiggle\Hive\Shared\Application\Admin\Settings\SettingsConditions;
use Yiggle\Hive\Tests\Support\Catalog\RecordingCatalogActivityLog;
use Yiggle\Hive\Tests\Support\Kernel\Security\TestSecurityChecker;

/**
 * The preview beside the product form shows what is typed, and stores nothing.
 */
final class ProductPreviewFunctionalTest extends CatalogFunctionalTestCase
{
    private string $productId;

    protected function setUp(): void
    {
        parent::setUp();
        $type = $this->dispatch(new CreateProductTypeMessage($this->input(ProductTypeInput::class, [
            'label' => 'Poster',
        ]), 'en'));
        self::assertInstanceOf(ProductType::class, $type);
        $product = $this->dispatch(new CreateProductMessage($type->getId(), ProductChange::of([
            'sku' => 'SUNSET',
            'enabled' => false,
            'values' => [
                'name' => 'Sunset',
            ],
        ], 'en')));
        self::assertInstanceOf(Product::class, $product);
        $this->productId = $product->getId();
    }

    public function testThePreviewShowsWhatIsTypedAndStoresNothing(): void
    {
        $log = self::getContainer()->get(RecordingCatalogActivityLog::class);
        self::assertInstanceOf(RecordingCatalogActivityLog::class, $log);
        $activities = \count($log->recorded);
        $rows = $this->em->getConnection()->fetchAllAssociative('SELECT * FROM hive_catalog_values ORDER BY id');

        $preview = self::getContainer()->get(ProductPreviewInterface::class);
        self::assertInstanceOf(ProductPreviewInterface::class, $preview);
        self::assertSame('Night', $preview->view($this->productId, [
            'id' => $this->productId,
            'value_name' => 'Night',
        ], 'en')?->name());
        self::assertSame('Sunset', $preview->view($this->productId, [
            'sku' => '',
        ], 'en')?->name(), 'A form the save would refuse shows the stored product.');

        self::assertSame($rows, $this->em->getConnection()->fetchAllAssociative('SELECT * FROM hive_catalog_values ORDER BY id'));
        self::assertCount($activities, $log->recorded);
        $views = self::getContainer()->get(ProductViewProviderInterface::class);
        self::assertInstanceOf(ProductViewProviderInterface::class, $views);
        self::assertSame('Sunset', $views->product($this->productId, 'en')?->name());
    }

    public function testWhoMayOnlyLookGetsFieldsThatCannotBeTypedIn(): void
    {
        $url = '/admin/api/hive/catalog/products/' . $this->productId . '?locale=en';
        $this->client->disableReboot();
        $this->client->request('GET', $url);
        self::assertResponseIsSuccessful();
        self::assertStringNotContainsString(SettingsConditions::READ_ONLY_KEY, (string) $this->client->getResponse()->getContent());

        $checker = self::getContainer()->get(TestSecurityChecker::class);
        self::assertInstanceOf(TestSecurityChecker::class, $checker);
        $checker->deny(CatalogAdminKeys::PRODUCTS_SECURITY_CONTEXT, PermissionTypes::EDIT);
        $this->client->request('GET', $url);
        self::assertStringContainsString('"_readOnly":["hive_catalog_products"]', (string) $this->client->getResponse()->getContent());

        $form = new FormMetadata();
        $form->setKey(CatalogAdminKeys::FORM_PRODUCT);
        $form->addItem(new FieldMetadata('sku'));
        new ReadOnlyFieldsVisitor()->visitFormMetadata($form, 'en');
        self::assertSame('(_readOnly && _readOnly|includes("hive_catalog_products"))', $form->getItems()['sku']->getDisabledCondition());
    }

    public function testACategoryPreviewShowsTheNameAsTypedAndStoresNothing(): void
    {
        $category = $this->dispatch(new CreateCategoryMessage($this->input(CategoryInput::class, [
            'name' => 'Prints',
        ]), 'en'));
        self::assertInstanceOf(Category::class, $category);
        $defaults = CatalogPreviewDefaults::categories();
        $context = new PreviewContext($category->getId(), 'en');
        $request = new Request(attributes: $defaults->updateValues($context, $defaults->getDefaults($context), [
            'name' => 'Posters',
        ]));
        $request->setLocale('en');
        $kernel = self::getContainer()->get('http_kernel');
        self::assertInstanceOf(HttpKernelInterface::class, $kernel);

        $response = $kernel->handle($request, HttpKernelInterface::SUB_REQUEST);

        self::assertSame(200, $response->getStatusCode());
        self::assertStringContainsString('Posters', (string) $response->getContent());
        $this->em->clear();
        self::assertSame('Prints', $this->em->find(Category::class, $category->getId())?->getNames()->in('en'));
    }

    public function testSulusPreviewRendersTheProductPageWithTheUnsavedFormEvenWhenItIsSwitchedOff(): void
    {
        $defaults = CatalogPreviewDefaults::products();
        $context = new PreviewContext($this->productId, 'en');
        $attributes = $defaults->updateValues($context, $defaults->getDefaults($context), [
            'value_name' => 'Night',
        ]);
        self::assertSame(ProductPreviewController::class, $attributes['_controller']);

        $request = new Request(attributes: $attributes);
        $request->setLocale('en');
        $kernel = self::getContainer()->get('http_kernel');
        self::assertInstanceOf(HttpKernelInterface::class, $kernel);
        $response = $kernel->handle($request, HttpKernelInterface::SUB_REQUEST);

        self::assertSame(200, $response->getStatusCode());
        $page = (string) $response->getContent();
        self::assertStringContainsString('Night', $page);
        self::assertCount(3, explode(Preview::CONTENT_REPLACER, $page), 'Sulu swaps what lies between its two markers.');
        self::assertStringContainsString('Visitors cannot see this product yet: it is switched off.', $page, 'The editor learns why.');

        $request->attributes->set('partial', true);
        $update = $kernel->handle($request, HttpKernelInterface::SUB_REQUEST);
        self::assertSame(200, $update->getStatusCode());
        $part = (string) $update->getContent();
        self::assertStringContainsString('Night', $part);
        self::assertStringNotContainsString('<html', $part, 'An update sends only the part that changes.');
    }

    public function testAProductWhoseVariantsAreNotMadeYetIsNotCalledSoldOut(): void
    {
        $colour = $this->dispatch($this->createAttribute([
            'label' => 'Colour',
            'type' => 'choice',
            'choices' => [[
                'label' => 'Red',
            ]],
        ]));
        self::assertInstanceOf(Attribute::class, $colour);
        $shirt = $this->dispatch(new CreateProductTypeMessage($this->input(ProductTypeInput::class, [
            'label' => 'Shirt',
            'attributes' => [[
                'attribute' => $colour->getId(),
                'mode' => 'per_variant',
            ]],
            'axes' => [$colour->getId()],
        ]), 'en'));
        self::assertInstanceOf(ProductType::class, $shirt);
        $product = $this->dispatch(new CreateProductMessage($shirt->getId(), ProductChange::of([
            'sku' => 'TS',
            'values' => [
                'name' => 'Tee',
            ],
        ], 'en')));
        self::assertInstanceOf(Product::class, $product);
        $defaults = CatalogPreviewDefaults::products();
        $context = new PreviewContext($product->getId(), 'en');
        $request = new Request(attributes: $defaults->updateValues($context, $defaults->getDefaults($context), []));
        $request->setLocale('en');
        $kernel = self::getContainer()->get('http_kernel');
        self::assertInstanceOf(HttpKernelInterface::class, $kernel);

        $page = (string) $kernel->handle($request, HttpKernelInterface::SUB_REQUEST)->getContent();

        self::assertStringNotContainsString('Sold out', $page);
        self::assertStringContainsString('none of its variants is complete and active', $page);
    }
}
