<?php

declare(strict_types=1);

namespace Yiggle\Hive\Tests\Functional\Catalog;

use CmsIg\Seal\EngineInterface;
use Symfony\Component\DomCrawler\Crawler;
use Symfony\Component\Filesystem\Filesystem;
use Yiggle\Hive\Catalog\Application\Admin\Input\CategoryInput;
use Yiggle\Hive\Catalog\Application\Admin\Input\ProductTypeInput;
use Yiggle\Hive\Catalog\Application\Admin\Message\CreateCategoryMessage;
use Yiggle\Hive\Catalog\Application\Admin\Message\CreateProductMessage;
use Yiggle\Hive\Catalog\Application\Admin\Message\CreateProductTypeMessage;
use Yiggle\Hive\Catalog\Application\Admin\Message\ModifyProductMessage;
use Yiggle\Hive\Catalog\Application\Product\ProductChange;
use Yiggle\Hive\Catalog\Application\Search\CatalogIndexFields;
use Yiggle\Hive\Catalog\Domain\Model\Attribute;
use Yiggle\Hive\Catalog\Domain\Model\CatalogRuleViolation;
use Yiggle\Hive\Catalog\Domain\Model\Category;
use Yiggle\Hive\Catalog\Domain\Model\Product;
use Yiggle\Hive\Catalog\Domain\Model\ProductType;
use Yiggle\Hive\Catalog\Infrastructure\Sulu\Product\PropertyFieldMetadata;
use Yiggle\Hive\Tests\Kernel\CatalogSearchTestKernel;
use Yiggle\Hive\Tests\Support\Catalog\RecordingWebsite;

/**
 * Parts that fit cars: a visitor says which car, and sees what fits it.
 */
final class FitFunctionalTest extends CatalogFunctionalTestCase
{
    private const string FINDER = '/_hive/en/catalog/finder/fits';

    /**
     * @var array<string, string> product id by name
     */
    private array $ids = [];

    private Attribute $fits;

    private Attribute $make;

    private ProductType $part;

    private Category $brakes;

    protected function setUp(): void
    {
        new Filesystem()->remove(sys_get_temp_dir() . CatalogSearchTestKernel::INDEX_DIR);
        parent::setUp();
        $engine = self::getContainer()->get(EngineInterface::class);
        self::assertInstanceOf(EngineInterface::class, $engine);
        $engine->createIndex(CatalogIndexFields::INDEX);
        $this->make = $this->choice('Make', ['Volkswagen', 'Seat', 'Volvo']);
        $model = $this->choice('Model', ['Golf', 'Polo', 'Ibiza']);
        $colour = $this->choice('Colour', ['Red', 'Blue'], false);
        $car = $this->type('Car', [$this->make, $model, $colour]);
        $fits = $this->dispatch($this->createAttribute([
            'label' => 'Fits',
            'type' => 'product',
            'filterable' => true,
            'settings' => [
                'productTypes' => [$car->getId()],
            ],
        ]));
        self::assertInstanceOf(Attribute::class, $fits);
        $this->fits = $fits;
        $this->part = $this->type('Part', [$fits]);
        $value = static fn (Attribute $attribute, int $choice): string => $attribute->getChoices()[$choice]->getId();
        foreach ([['Golf VI', 0, 0], ['Golf VII', 0, 0], ['Polo', 0, 1], ['Ibiza', 1, 2]] as [$name, $make, $model_]) {
            $this->product($car, $name, [
                'make' => $value($this->make, $make),
                'model' => $value($model, $model_),
                'colour' => $value($colour, 0),
            ]);
        }
        $this->product($this->part, 'Brake pads', [
            'fits' => [$this->ids['Golf VI'], $this->ids['Golf VII']],
        ]);
        $this->product($this->part, 'Brake disc', [
            'fits' => [$this->ids['Ibiza']],
        ]);
        $this->product($this->part, 'Brake fluid', []);
        $brakes = $this->dispatch(new CreateCategoryMessage($this->input(CategoryInput::class, [
            'name' => 'Brakes',
            'products' => [$this->ids['Brake pads'], $this->ids['Brake disc'], $this->ids['Brake fluid']],
        ]), 'en'));
        self::assertInstanceOf(Category::class, $brakes);
        $this->brakes = $brakes;
        $this->em->clear();
    }

    public function testAFinderAsksOnlyWhatStillLeadsToSomething(): void
    {
        $page = $this->client->request('GET', self::FINDER);
        self::assertResponseIsSuccessful();
        self::assertSame('noindex', $this->client->getResponse()->headers->get('X-Robots-Tag'));
        self::assertSelectorTextContains('h1', 'Choose: Car');
        self::assertSame(['Volkswagen', 'Seat'], self::choices($page, 'step[make]'), 'No car of the shop is a Volvo.');
        self::assertCount(0, $page->filter('[name="step[model]"], [name="step[colour]"], [name=item]'));

        $page = $this->client->request('GET', self::FINDER . '?step[make]=volkswagen');
        self::assertSame(['Golf', 'Polo'], self::choices($page, 'step[model]'));

        $page = $this->client->request('GET', self::FINDER . '?step[make]=volkswagen&step[model]=golf');
        self::assertSame(['Golf VI', 'Golf VII'], self::choices($page, 'item'), 'Two are left: the visitor picks one by name.');

        $this->client->request('GET', self::FINDER . '?step[make]=volkswagen&step[model]=polo');
        self::assertSelectorTextContains('.hive-finder__answer', 'Car: Polo');

        $this->client->request('GET', self::FINDER . '?step[make]=seat');
        self::assertSelectorTextContains('.hive-finder__answer', 'Car: Ibiza', 'With one car left there is nothing more to ask.');
        self::assertSame('/_hive/en/catalog/search?fit%5Bfits%5D=' . $this->ids['Ibiza'], $this->client->getCrawler()->filter('.hive-finder__actions a')->attr('href'));
    }

    public function testTheYearsSomethingWasMadeAreAQuestion(): void
    {
        $years = $this->dispatch($this->createAttribute([
            'label' => 'Built',
            'type' => 'range',
            'filterable' => true,
            'settings' => [
                'max' => 2021,
                'plain' => true,
            ],
        ]));
        $doors = $this->dispatch($this->createAttribute([
            'label' => 'Doors',
            'type' => 'whole_number',
            'filterable' => true,
        ]));
        self::assertInstanceOf(Attribute::class, $years);
        self::assertInstanceOf(Attribute::class, $doors);
        $van = $this->type('Van', [$years, $doors]);
        $made = static fn (?int $from, ?int $to, int $count): array => [
            'built' => [
                'from' => $from,
                'to' => $to,
            ],
            'doors' => $count,
        ];
        $this->product($van, 'Caddy III', $made(2015, 2017, 4));
        $this->product($van, 'Caddy III Maxi', $made(2016, 2017, 5));
        $this->product($van, 'Caddy IV', $made(2019, null, 5));
        $this->product($van, 'Prototype', [
            'doors' => 2,
        ]);
        $this->dispatch($this->modifyAttribute($this->fits->getId(), [
            'settings' => [
                'productTypes' => [$van->getId()],
            ],
        ]));

        $page = $this->client->request('GET', self::FINDER);
        self::assertSame(['2015', '2016', '2017', '2019', '2020', '2021'], self::choices($page, 'step[built]'), 'Nothing was made in 2018; the last one is still made.');
        $this->client->request('GET', self::FINDER . '?step[built]=2020');
        self::assertSelectorTextContains('.hive-finder__answer', 'Van: Caddy IV');
        $this->client->request('GET', self::FINDER . '?step[built]=2015');
        self::assertSelectorTextContains('.hive-finder__answer', 'Van: Caddy III');
        $page = $this->client->request('GET', self::FINDER . '?step[built]=2016');
        self::assertSame(['4', '5'], self::choices($page, 'step[doors]'));
        $this->client->request('GET', self::FINDER . '?step[built]=2016&step[doors]=5');
        self::assertSelectorTextContains('.hive-finder__answer', 'Van: Caddy III Maxi');
        $this->client->request('GET', '/test-catalog/products/' . $this->ids['Caddy III']);
        self::assertSelectorTextContains('body', '2015 – 2017');
    }

    public function testNonsenseGivesTheQuestionsAgain(): void
    {
        foreach (['?step[make]=tesla', '?step=make', '?step[make][]=seat', '?item=nothing', '?item=' . $this->ids['Brake pads'], '?lookup=x'] as $query) {
            $page = $this->client->request('GET', self::FINDER . $query);
            self::assertResponseIsSuccessful();
            self::assertSame(['Volkswagen', 'Seat'], self::choices($page, 'step[make]'), $query);
        }
        $this->expectLoggedErrors('/NotFoundHttpException/');
        $this->client->request('GET', '/_hive/en/catalog/finder/name');
        self::assertResponseStatusCodeSame(404);
    }

    public function testInAPageOnlyTheFrameIsDrawnAgain(): void
    {
        $this->client->request('GET', self::FINDER, server: [
            'HTTP_TURBO_FRAME' => 'hive-finder-fits',
        ]);

        self::assertStringStartsWith('<turbo-frame id="hive-finder-fits" data-hive-brand="site"', trim((string) $this->client->getResponse()->getContent()), 'It wears the house style on a page of the site too.');
    }

    public function testACategoryShowsWhatFits(): void
    {
        $url = '/test-catalog/categories/' . $this->brakes->getId();
        $this->client->request('GET', $url);
        self::assertSame(['Brake disc', 'Brake fluid', 'Brake pads'], $this->found());
        self::assertSelectorTextContains('.hive-fit summary', 'Choose: Car');
        self::assertSelectorExists('.hive-fit input[name=category][value="' . $this->brakes->getId() . '"]');

        $this->client->request('GET', $url . '?fit[fits]=' . $this->ids['Golf VI']);
        self::assertSame(['Brake pads'], $this->found());
        self::assertSelectorTextContains('.hive-fit__chosen', 'Fits: Golf VI');
        self::assertSelectorExists('.hive-catalog-filters input[name="fit[fits]"][value="' . $this->ids['Golf VI'] . '"]', 'Another filter keeps the car.');

        $this->client->request('GET', $url . '?fit[fits]=all');
        self::assertCount(3, $this->found());
    }

    public function testWhatNamesNothingFitsEverythingWhenThePropertySaysSo(): void
    {
        $this->dispatch($this->modifyAttribute($this->fits->getId(), [
            'settings' => [
                'productTypes' => $this->fits->getSettings()->strings('productTypes'),
                'fitsAll' => true,
            ],
        ]));

        $this->client->request('GET', '/_hive/en/catalog/search?fit[fits]=' . $this->ids['Golf VI']);
        self::assertSame(['Brake fluid', 'Brake pads'], $this->found(), 'The products are indexed again by themselves.');
        $this->client->request('GET', '/test-catalog/products/' . $this->ids['Brake fluid']);
        self::assertSelectorTextContains('.hive-fits', 'Fits everything.');
    }

    public function testAProductSaysWhatItFitsAndAnswersForTheVisitorsCar(): void
    {
        $this->client->request('GET', '/test-catalog/products/' . $this->ids['Brake pads']);
        self::assertSelectorTextContains('.hive-fits h2', 'Fits');
        self::assertSame(['Golf VI', 'Golf VII'], $this->client->getCrawler()->filter('.hive-fits__list li')->each(static fn (Crawler $item): string => trim($item->text())));
        self::assertSelectorNotExists('.hive-catalog-linked', 'Cars are no accessories.');

        $this->client->request('GET', self::FINDER . '?product=' . $this->ids['Brake pads'] . '&item=' . $this->ids['Golf VI']);
        self::assertSelectorTextContains('.is-fitting', 'Fits: Golf VI');
        $this->client->request('GET', self::FINDER . '?product=' . $this->ids['Brake pads'] . '&item=' . $this->ids['Polo']);
        self::assertSelectorTextContains('.is-not-fitting', 'Does not fit: Polo');
        self::assertSelectorTextContains('[data-fits=no] [data-fit-text]', 'Does not fit: Polo', 'What the cart reads.');
    }

    public function testThePageOfACarShowsItsParts(): void
    {
        $this->client->request('GET', '/test-catalog/products/' . $this->ids['Golf VII']);

        self::assertSelectorTextContains('.hive-catalog-linked__title', 'Fits Golf VII');
        self::assertSame(['Brake pads'], $this->client->getCrawler()->filter('.hive-catalog-linked li')->each(static fn (Crawler $item): string => trim($item->text())));
    }

    public function testALicencePlateAnswersWhatItKnows(): void
    {
        $page = $this->client->request('GET', self::FINDER);
        self::assertSame('Licence plate', $page->filter('label')->first()->text());

        $page = $this->client->request('GET', self::FINDER . '?lookup[plate]=MAKE');
        self::assertSame(['Golf', 'Polo'], self::choices($page, 'step[model]'));
        $this->client->request('GET', self::FINDER . '?lookup[plate]=CAR');
        self::assertSelectorTextContains('.hive-finder__answer', 'Car: Ibiza');
        $page = $this->client->request('GET', self::FINDER . '?lookup[plate]=UNKNOWN');
        self::assertSelectorExists('input[aria-invalid=true]');
        self::assertSame(['Volkswagen', 'Seat'], self::choices($page, 'step[make]'));
    }

    public function testALookupThatBreaksLeavesTheQuestions(): void
    {
        $this->expectLoggedErrors('/lookup "plate" of a finder failed/');
        $page = $this->client->request('GET', self::FINDER . '?lookup[plate]=BREAKS');

        self::assertSame(['Volkswagen', 'Seat'], self::choices($page, 'step[make]'));
    }

    public function testFilteringNeedsToKnowWhatCanBeChosen(): void
    {
        try {
            $this->dispatch($this->createAttribute([
                'label' => 'Suits',
                'type' => 'product',
                'filterable' => true,
            ]));
            self::fail('Without product types a finder has nothing to ask.');
        } catch (CatalogRuleViolation $refused) {
            self::assertSame('settings_product_productTypes', $refused->property);
        }
    }

    public function testAnEditorPicksOnlyFromCars(): void
    {
        $this->client->request('GET', '/admin/api/hive/catalog/products?locale=en&productTypes=' . $this->fits->getSettings()->strings('productTypes')[0]);

        $answer = json_decode((string) $this->client->getResponse()->getContent(), true);
        self::assertIsArray($answer);
        self::assertEqualsCanonicalizing(['Golf VI', 'Golf VII', 'Ibiza', 'Polo'], array_column($answer['_embedded']['hive_catalog_products'], 'name'));

        $fields = self::getContainer()->get('test.property_fields');
        self::assertInstanceOf(PropertyFieldMetadata::class, $fields);
        $parameters = $fields->fields($this->fits, 'en')[0]->getOptions()['request_parameters'];
        self::assertSame('collection', $parameters->getType(), 'The field in the admin asks for cars only.');
    }

    public function testThePagesOfTheCarsAreMadeAgain(): void
    {
        $website = self::getContainer()->get(RecordingWebsite::class);
        self::assertInstanceOf(RecordingWebsite::class, $website);
        $this->dispatch(new ModifyProductMessage($this->ids['Brake pads'], ProductChange::of([
            'values' => [
                'fits' => [$this->ids['Polo']],
            ],
        ], 'en')));

        self::assertContains($this->ids['Polo'], $website->offers);
    }

    #[\Override]
    protected static function getKernelClass(): string
    {
        return CatalogSearchTestKernel::class;
    }

    /**
     * @return list<string>
     */
    private static function choices(Crawler $page, string $name): array
    {
        return \array_slice($page->filter('select[name="' . $name . '"] option')->each(static fn (Crawler $option): string => $option->text()), 1);
    }

    /**
     * @return list<string>
     */
    private function found(): array
    {
        $names = $this->client->getCrawler()->filter('.hive-catalog-listing .hive-catalog-card__name')->each(static fn (Crawler $name): string => trim($name->text()));
        sort($names);

        return $names;
    }

    /**
     * @param list<string> $choices
     */
    private function choice(string $label, array $choices, bool $filterable = true): Attribute
    {
        $attribute = $this->dispatch($this->createAttribute([
            'label' => $label,
            'type' => 'choice',
            'filterable' => $filterable,
            'choices' => array_map(static fn (string $choice): array => [
                'label' => $choice,
            ], $choices),
        ]));
        self::assertInstanceOf(Attribute::class, $attribute);

        return $attribute;
    }

    /**
     * @param list<Attribute> $attributes
     */
    private function type(string $label, array $attributes): ProductType
    {
        $type = $this->dispatch(new CreateProductTypeMessage($this->input(ProductTypeInput::class, [
            'label' => $label,
            'attributes' => array_map(static fn (Attribute $attribute): array => [
                'attribute' => $attribute->getId(),
            ], $attributes),
        ]), 'en'));
        self::assertInstanceOf(ProductType::class, $type);

        return $type;
    }

    /**
     * @param array<string, mixed> $values
     */
    private function product(ProductType $type, string $name, array $values): void
    {
        $product = $this->dispatch(new CreateProductMessage($type->getId(), ProductChange::of([
            'sku' => strtr($name, ' ', '-'),
            'values' => [
                'name' => $name,
            ] + $values,
        ], 'en')));
        self::assertInstanceOf(Product::class, $product);
        $this->ids[$name] = $product->getId();
    }
}
