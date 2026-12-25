<?php

declare(strict_types=1);

namespace Yiggle\Hive\Tests\Functional\Catalog;

use Sulu\Bundle\AdminBundle\Metadata\FormMetadata\FieldMetadata;
use Sulu\Bundle\AdminBundle\Metadata\FormMetadata\SectionMetadata;
use Symfony\Component\Clock\Test\ClockSensitiveTrait;
use Symfony\Contracts\Translation\TranslatorInterface;
use Yiggle\Hive\Catalog\Application\Admin\CatalogAdminKeys;
use Yiggle\Hive\Catalog\Application\Admin\Input\ProductTypeInput;
use Yiggle\Hive\Catalog\Application\Admin\Message\ChangeVariantsMessage;
use Yiggle\Hive\Catalog\Application\Admin\Message\CreateProductMessage;
use Yiggle\Hive\Catalog\Application\Admin\Message\CreateProductTypeMessage;
use Yiggle\Hive\Catalog\Application\Admin\Message\ModifyProductMessage;
use Yiggle\Hive\Catalog\Application\Product\ProductChange;
use Yiggle\Hive\Catalog\Application\Sync\IncomingItem;
use Yiggle\Hive\Catalog\Application\Sync\IncomingProduct;
use Yiggle\Hive\Catalog\Application\Sync\ProductSyncInterface;
use Yiggle\Hive\Catalog\Application\Sync\SyncReport;
use Yiggle\Hive\Catalog\Application\View\ProductViewProviderInterface;
use Yiggle\Hive\Catalog\Domain\Model\Attribute;
use Yiggle\Hive\Catalog\Domain\Model\CatalogRuleViolation;
use Yiggle\Hive\Catalog\Domain\Model\Product;
use Yiggle\Hive\Catalog\Domain\Model\ProductType;
use Yiggle\Hive\Catalog\Domain\Repository\ProductRepositoryInterface;
use Yiggle\Hive\Catalog\Infrastructure\Sulu\Product\ProductFormMetadataLoader;
use Yiggle\Hive\Catalog\Infrastructure\Sulu\Product\SourcedFieldsVisitor;
use Yiggle\Hive\Tests\Support\Bridge\OutsidePim;
use Yiggle\Hive\Tests\Support\Catalog\RecordingWebsite;

/**
 * T-shirts a PIM keeps, with a care text the site's own editors write.
 *
 * @phpstan-import-type Row from OutsidePim
 */
final class ProductSyncFunctionalTest extends CatalogFunctionalTestCase
{
    use ClockSensitiveTrait;

    private const array SHIRT = [
        'identifier' => 'TS',
        'family' => 't_shirt',
        'values' => [
            'name' => [[
                'locale' => 'en_US',
                'data' => 'Classic',
            ], [
                'locale' => 'nl_NL',
                'data' => 'Klassiek',
            ]],
        ],
        'products' => [[
            'identifier' => 'TS-42',
            'values' => [
                'size' => [[
                    'locale' => null,
                    'data' => '42',
                    'labels' => [
                        'en' => 'Forty-two',
                    ],
                ]],
            ],
        ], [
            'identifier' => 'TS-S',
            'values' => [
                'size' => [[
                    'locale' => null,
                    'data' => 'S',
                ]],
            ],
        ]],
    ];

    private string $type;

    protected function setUp(): void
    {
        parent::setUp();
        self::mockTime('2027-05-01 12:00');
        $size = $this->dispatch($this->createAttribute([
            'label' => 'Size',
            'type' => 'choice',
            'choices' => [[
                'label' => 'S',
            ]],
        ]));
        $care = $this->dispatch($this->createAttribute([
            'label' => 'Care',
            'type' => 'long_text',
        ]));
        self::assertInstanceOf(Attribute::class, $size);
        self::assertInstanceOf(Attribute::class, $care);
        $type = $this->dispatch(new CreateProductTypeMessage($this->input(ProductTypeInput::class, [
            'label' => 'T-shirt',
            'attributes' => [[
                'attribute' => $care->getId(),
            ], [
                'attribute' => $size->getId(),
                'mode' => 'per_variant',
            ]],
            'axes' => [$size->getId()],
        ]), 'en'));
        self::assertInstanceOf(ProductType::class, $type);
        $this->type = $type->getId();
        $this->em->clear();
    }

    public function testAProductArrivesWithItsVariantsLanguagesAndNewChoices(): void
    {
        self::assertEquals(new SyncReport(created: 1), $this->bring([self::SHIRT]));

        self::assertCount(1, $this->service(RecordingWebsite::class)->changed, 'Told twice before it is stored, a product gets two addresses.');
        $view = $this->view();
        self::assertSame(['Classic', 'Klassiek'], [$view->name(), $this->view('nl')->name()]);
        self::assertSame(['Forty-two', 'S'], array_map(static fn (\Yiggle\Hive\Catalog\Application\View\ProductView $variant): string => $variant->value('size')->text, $view->variants));

        self::mockTime('2027-05-02 12:00');
        self::assertEquals(new SyncReport(unchanged: 1), $this->bring([self::SHIRT]), 'The choice 42 is found again.');
    }

    public function testWhatTheSourceFillsInStaysAndTheRestIsTheEditors(): void
    {
        $this->bring([self::SHIRT]);
        $product = $this->product();
        [$first, $second] = $product->getVariants();

        $this->dispatch(new ModifyProductMessage($product->getId(), ProductChange::of([
            'sku' => 'MINE',
            'externalId' => 'mine',
            'enabled' => false,
            'values' => [
                'name' => 'My own name',
                'care' => 'Wash at 30 degrees',
            ],
            'variants' => [[
                'id' => $second->getId(),
                'sku' => 'MINE-S',
            ]],
        ], 'en')));
        $this->em->clear();

        $product = $this->product();
        self::assertSame(['TS', false], [$product->getSku(), $product->isEnabled()], 'The PIM never said whether it is on.');
        self::assertSame(['TS-42', 'TS-S'], array_map(static fn (\Yiggle\Hive\Catalog\Domain\Model\Variant $variant): ?string => $variant->getSku(), $product->getVariants()));
        self::assertSame(['Classic', 'Wash at 30 degrees'], [$this->view()->name(), $this->view()->value('care')->text]);

        $this->expectException(CatalogRuleViolation::class);
        $this->dispatch(new ChangeVariantsMessage($product->getId(), [$first->getId()], ChangeVariantsMessage::REMOVE));
    }

    public function testTheProductPageShowsWhatCannotBeChangedHere(): void
    {
        $this->bring([self::SHIRT]);
        $options = [
            'id' => $this->product()->getId(),
        ];
        $form = $this->service(ProductFormMetadataLoader::class)->getMetadata(CatalogAdminKeys::FORM_PRODUCT, 'en', $options);
        self::assertNotNull($form);
        new SourcedFieldsVisitor($this->service(ProductRepositoryInterface::class), $this->service(TranslatorInterface::class))->visitFormMetadata($form, 'en', $options);

        $locked = [];
        foreach ($form->getItems() as $item) {
            foreach ($item instanceof SectionMetadata ? $item->getItems() : [$item] as $field) {
                if ($field instanceof FieldMetadata) {
                    $locked[$field->getName()] = $field->getDisabledCondition() === 'true';
                }
            }
        }
        self::assertSame([true, true, false, true], [$locked['sku'], $locked['value_name'], $locked['value_care'], $locked['externalId']]);
        self::assertSame([true, false], [$locked['variantMaker'], $locked['variants']], 'Stock and prices of variants are still typed in here.');
    }

    public function testWhatIsGoneThereIsSwitchedOffUntilItComesBack(): void
    {
        $this->bring([self::SHIRT]);
        self::mockTime('2027-05-02 12:00');
        $this->bring([]);
        self::assertSame([false, true], [$this->product()->isEnabled(), $this->product()->getOrigin()->gone]);

        self::mockTime('2027-05-03 12:00');
        self::assertEquals(new SyncReport(changed: 1), $this->bring([self::SHIRT]));
        self::assertTrue($this->product()->isEnabled());

        self::mockTime('2027-05-04 12:00');
        $shirt = self::SHIRT;
        $shirt['products'] = [$shirt['products'][0]];
        $this->bring([$shirt]);
        self::assertSame([true, false], array_map(static fn (\Yiggle\Hive\Catalog\Domain\Model\Variant $variant): bool => $variant->isEnabled(), $this->product()->getVariants()));
    }

    public function testAWebhookSwitchesOffWhatItNames(): void
    {
        $this->bring([self::SHIRT]);
        $sync = $this->service(ProductSyncInterface::class);

        self::assertSame(0, $sync->switchOff('Another', ['TS']));
        self::assertSame(1, $sync->switchOff(OutsidePim::NAME, ['TS', 'UNKNOWN']));
        self::assertFalse($this->product()->isEnabled());
        self::assertSame(0, $sync->switchOff(OutsidePim::NAME, ['TS']), 'It was gone already.');
    }

    public function testARefusedProductNamesItsReasonAndIsNotTakenForMissing(): void
    {
        $this->bring([self::SHIRT]);
        self::mockTime('2027-05-02 12:00');
        $wrong = self::SHIRT;
        $wrong['values']['colour'] = [[
            'locale' => null,
            'data' => 'red',
        ]];

        $report = $this->bring([$wrong, [
            'identifier' => 'MUG',
            'family' => 'mug',
            'values' => [],
        ]]);

        self::assertSame([
            'TS' => 'The product type t_shirt does not have the property colour.',
            'MUG' => 'There is no product type mug.',
        ], $report->refused);
        self::assertTrue($this->product()->isEnabled());
    }

    public function testAProductMadeHereIsTakenOverByItsArticleNumberAndGivenBack(): void
    {
        $this->dispatch(new CreateProductMessage($this->type, ProductChange::of([
            'sku' => 'TS',
            'values' => [
                'name' => 'Old name',
                'care' => 'Dry clean',
            ],
        ], 'en')));
        $this->em->clear();

        self::assertEquals(new SyncReport(changed: 1), $this->bring([self::SHIRT]));
        self::assertSame(['Classic', 'Dry clean'], [$this->view()->name(), $this->view()->value('care')->text]);
        $sync = $this->service(ProductSyncInterface::class);
        self::assertCount(1, $sync->sync('Another', [new IncomingProduct('t_shirt', new IncomingItem('TS'))])->refused);

        self::assertSame(1, $sync->release(OutsidePim::NAME));
        self::assertNull($this->product()->getOrigin()->source);
    }

    /**
     * @param list<Row> $rows
     */
    private function bring(array $rows): SyncReport
    {
        return new OutsidePim($this->service(ProductSyncInterface::class))->run($rows, \Symfony\Component\Clock\now());
    }

    private function product(): Product
    {
        return $this->em->getRepository(Product::class)->findOneBy([]) ?? self::fail('No product.');
    }

    private function view(string $locale = 'en'): \Yiggle\Hive\Catalog\Application\View\ProductView
    {
        return $this->service(ProductViewProviderInterface::class)->product($this->product()->getId(), $locale) ?? self::fail('No product.');
    }

    /**
     * @template T of object
     *
     * @param class-string<T> $id
     *
     * @return T
     */
    private function service(string $id): object
    {
        $service = self::getContainer()->get($id);
        self::assertInstanceOf($id, $service);

        return $service;
    }
}
