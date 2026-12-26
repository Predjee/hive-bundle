<?php

declare(strict_types=1);

namespace Yiggle\Hive\Tests\Functional\Catalog;

use Symfony\Component\HttpFoundation\File\UploadedFile;
use Symfony\Component\HttpFoundation\Response;
use Yiggle\Hive\Catalog\Application\Admin\Input\ProductTypeInput;
use Yiggle\Hive\Catalog\Application\Admin\Message\CreateProductMessage;
use Yiggle\Hive\Catalog\Application\Admin\Message\CreateProductTypeMessage;
use Yiggle\Hive\Catalog\Application\Product\ProductChange;
use Yiggle\Hive\Catalog\Domain\Model\Attribute;
use Yiggle\Hive\Catalog\Domain\Model\AttributeOption;
use Yiggle\Hive\Catalog\Domain\Model\Product;
use Yiggle\Hive\Catalog\Domain\Model\ProductType;
use Yiggle\Hive\Tests\Support\Catalog\TestItemFields;

/**
 * T-shirts in sizes, with a translated description.
 */
final class ImportExportFunctionalTest extends CatalogFunctionalTestCase
{
    /**
     * @var array<string, string> size code => choice id
     */
    private array $sizes = [];

    protected function setUp(): void
    {
        parent::setUp();
        $size = $this->dispatch($this->createAttribute([
            'label' => 'Size',
            'type' => 'choice',
            'choices' => [[
                'label' => 'S',
            ], [
                'label' => 'M',
            ]],
        ], 'en'));
        $description = $this->dispatch($this->createAttribute([
            'label' => 'Description',
            'type' => 'long_text',
            'translatable' => true,
        ], 'en'));
        self::assertInstanceOf(Attribute::class, $size);
        self::assertInstanceOf(Attribute::class, $description);
        foreach ($size->getChoices() as $choice) {
            $this->sizes[$choice->getCode()] = $choice->getId();
        }
        $shirt = $this->dispatch(new CreateProductTypeMessage($this->input(ProductTypeInput::class, [
            'label' => 'T-shirt',
            'attributes' => [[
                'attribute' => $description->getId(),
            ], [
                'attribute' => $size->getId(),
                'mode' => 'per_variant',
            ]],
            'axes' => [$size->getId()],
        ]), 'en'));
        self::assertInstanceOf(ProductType::class, $shirt);
        $product = $this->dispatch(new CreateProductMessage($shirt->getId(), ProductChange::of([
            'sku' => 'TS',
            'values' => [
                'name' => 'Classic',
                'description' => 'Soft cotton',
            ],
            'variants' => [[
                'sku' => 'TS-S',
                'values' => [
                    'size' => $this->sizes['s'],
                ],
            ], [
                'sku' => 'TS-M',
                'values' => [
                    'size' => $this->sizes['m'],
                ],
            ]],
        ], 'en')));
        self::assertInstanceOf(Product::class, $product);
    }

    public function testAnExportHasAColumnPerPropertyLanguageAndARowPerVariant(): void
    {
        $rows = $this->export();

        self::assertSame(['external_id', 'sku', 'product_type', 'parent', 'enabled', 'stock', 'categories'], \array_slice($rows[0], 0, 7));
        self::assertContains('name@nl', $rows[0]);
        self::assertContains('description@en', $rows[0]);
        $cells = array_map(fn (array $row): array => array_combine($rows[0], $row), \array_slice($rows, 1));
        self::assertSame(['TS', 'TS-S', 'TS-M'], array_column($cells, 'sku'));
        self::assertSame(['', 'TS', 'TS'], array_column($cells, 'parent'));
        self::assertSame(['', 's', 'm'], array_column($cells, 'size'), 'A choice is written as its code.');
        self::assertSame('Soft cotton', $cells[0]['description@en']);
    }

    public function testImportingAnExportAgainChangesNothing(): void
    {
        $this->import($this->csv([['sku', 'parent', 'stock'], ['TS-S', 'TS', '4']]), trial: false);
        $before = $this->export();
        self::assertSame(['', '4', ''], array_column(array_map(static fn (array $row): array => array_combine($before[0], $row), \array_slice($before, 1)), 'stock'));

        $job = $this->import($this->csv($before), trial: false);

        self::assertSame([3, 0], [$job['changed'], $job['refused']], (string) json_encode($job['refusals']));
        self::assertSame($before, $this->export());
    }

    public function testSearchEngineTextsTravelPerLanguageOnTheProductsRow(): void
    {
        $job = $this->import($this->csv([['sku', 'seo_title@en', 'seo_title@nl'], ['TS', 'Classic tee – buy online', 'Klassiek shirt']]), trial: false);
        self::assertSame([1, 0], [$job['changed'], $job['refused']], (string) json_encode($job['refusals']));

        $cells = array_map(fn (array $row): array => array_combine($this->export()[0], $row), \array_slice($this->export(), 1));
        self::assertSame(['Classic tee – buy online', '', ''], array_column($cells, 'seo_title@en'), 'Variants share their product\'s texts.');
        self::assertSame('Klassiek shirt', $cells[0]['seo_title@nl']);
        self::assertSame('', $cells[0]['seo_description@en']);
    }

    public function testAFileOfArticleNumbersAndCountsChangesOnlyTheStock(): void
    {
        $before = $this->export();

        $job = $this->import($this->csv([['sku', 'parent', 'stock'], ['TS-S', 'TS', '7'], ['TS-M', 'TS', '0'], ['TS', '', '3']]), trial: false);

        self::assertSame([2, 1], [$job['changed'], $job['refused']], 'The product itself is counted per variant.');
        $after = $this->export();
        $stock = array_search('stock', $after[0], true);
        self::assertIsInt($stock);
        self::assertSame(['', '7', '0'], array_column(\array_slice($after, 1), $stock));
        $unchanged = static fn (array $rows): array => array_map(static fn (array $row): array => array_values(array_diff_key($row, [
            $stock => true,
        ])), $rows);
        self::assertSame($unchanged($before), $unchanged($after));
    }

    public function testLinkedProductsTravelByArticleNumberInAnyOrder(): void
    {
        $related = $this->dispatch($this->createAttribute([
            'label' => 'Fits with',
            'type' => 'product',
        ], 'en'));
        self::assertInstanceOf(Attribute::class, $related);
        $this->dispatch(new CreateProductTypeMessage($this->input(ProductTypeInput::class, [
            'label' => 'Part',
            'attributes' => [[
                'attribute' => $related->getId(),
            ]],
        ]), 'en'));
        $file = [['sku', 'product_type', 'name@en', 'fits_with'], ['DISC', 'part', 'Disc', 'PADS | TS-M'], ['PADS', 'part', 'Pads', 'DISC'], ['BOLT', 'part', 'Bolt', 'GONE']];

        $trial = $this->import($this->csv($file), trial: true);
        self::assertSame(1, $trial['refused'], (string) json_encode($trial['refusals']));
        self::assertStringContainsString('There is no product GONE to link to.', (string) json_encode($trial['refusals']));

        $job = $this->import($this->csv($file), trial: false);
        self::assertSame(1, $job['refused'], (string) json_encode($job['refusals']));
        $rows = $this->export();
        self::assertEquals([
            'DISC' => 'PADS | TS',
            'PADS' => 'DISC',
        ], array_filter(array_column(array_map(static fn (array $row): array => array_combine($rows[0], $row), \array_slice($rows, 1)), 'fits_with', 'sku')));
    }

    public function testChoicesAreReadByNameAndNewOnesAreAddedWhenAsked(): void
    {
        $file = [['sku', 'parent', 'size'], ['TS-S', 'TS', 'S'], ['TS-XL', 'TS', 'Extra large'], ['TS-XXL', 'TS', 'extra LARGE']];

        $refused = $this->import($this->csv($file), trial: true);
        self::assertSame([1, 2], [$refused['changed'], $refused['refused']]);
        self::assertStringContainsString('Extra large is not a choice of Size.', (string) json_encode($refused['refusals']));

        $trial = $this->import($this->csv($file), trial: true, newChoices: true);
        self::assertSame(3, $trial['changed'], (string) json_encode($trial['refusals']));
        self::assertNotContains('extra_large', $this->sizeCodes(), 'A trial keeps nothing.');

        $job = $this->import($this->csv(\array_slice($file, 0, 3)), trial: false, newChoices: true);
        self::assertSame([2, 0], [$job['changed'], $job['refused']], (string) json_encode($job['refusals']));
        self::assertSame(['s', 'm', 'extra_large'], $this->sizeCodes());
    }

    /**
     * @return list<string>
     */
    private function sizeCodes(): array
    {
        $this->em->clear();

        return array_map(static fn (AttributeOption $choice): string => $choice->getCode(), $this->em->getRepository(Attribute::class)->findOneBy([
            'code' => 'size',
        ])?->getChoices() ?? []);
    }

    public function testAColumnOfAnotherSliceTravelsWithProductsAndVariants(): void
    {
        TestItemFields::$shelves = [];
        $file = [['sku', 'parent', 'shelf'], ['TS', '', 'A1'], ['TS-S', 'TS', 'B2'], ['TS-M', 'TS', 'nowhere']];
        $job = $this->import($this->csv($file), trial: false);
        self::assertSame([2, 1], [$job['changed'], $job['refused']], 'The slice refuses a value for its row only.');

        $exported = $this->export();
        self::assertSame(['A1', 'B2', ''], array_column(array_map(static fn (array $row): array => array_combine($exported[0], $row), \array_slice($exported, 1)), 'shelf'));

        $this->import($this->csv([['sku', 'parent', 'stock'], ['TS-S', 'TS', '4']]), trial: false);
        self::assertSame('B2', $this->rowsBySku($this->export())['TS-S']['shelf'], 'A file without the column leaves it alone.');
        $this->import($this->csv([['sku', 'parent', 'shelf'], ['TS-S', 'TS', '']]), trial: false);
        self::assertSame('', $this->rowsBySku($this->export())['TS-S']['shelf']);
    }

    public function testAPropertyWithTheNameOfAnotherSlicesColumnKeepsAColumnOfItsOwn(): void
    {
        $this->dispatch($this->createAttribute([
            'label' => 'Shelf',
            'type' => 'text',
        ], 'en'));

        self::assertSame(['shelf', 'property.shelf'], array_values(array_filter($this->export()[0], static fn (string $column): bool => str_ends_with($column, 'shelf'))));
    }

    public function testAnImportMakesAndChangesProductsAndVariantsAndReportsEachRefusedRow(): void
    {
        $file = $this->csv([
            ['sku', 'product_type', 'parent', 'name@en', 'name@nl', 'description@en', 'size'],
            ['TS', '', '', 'Classic tee', 'Klassiek shirt', '', ''],
            ['POLO', 't_shirt', '', 'Polo', '', 'Piqué', ''],
            ['POLO-M', '', 'POLO', '', '', '', 'm'],
            ['MUG', 'mug', '', 'Mug', '', '', ''],
            ['X-S', '', 'NOPE', '', '', '', 's'],
        ]);

        $job = $this->import($file, trial: false);

        self::assertSame([3, 2], [$job['changed'], $job['refused']]);
        self::assertSame(['#5 MUG', '#6 X-S'], array_column($job['refusals'], 'name'));
        self::assertSame(['There is no product type mug.', 'There is no product NOPE for this variant.'], array_column($job['refusals'], 'reason'));
        $cells = $this->rowsBySku($this->export());
        self::assertSame(['Classic tee', 'Klassiek shirt', ''], [$cells['TS']['name@en'], $cells['TS']['name@nl'], $cells['TS']['description@en']], 'A mapped empty cell empties the value.');
        self::assertSame(['POLO', 'm'], [$cells['POLO-M']['parent'], $cells['POLO-M']['size']]);
    }

    public function testATrialChecksEveryRowAndKeepsNothing(): void
    {
        $before = $this->export();
        $file = $this->csv([
            ['sku', 'product_type', 'parent', 'name@en', 'size'],
            ['NEW', 't_shirt', '', 'New', ''],
            ['NEW-S', '', 'NEW', '', 's'],
            ['TS-S', '', 'TS', '', 'xl'],
        ]);

        $job = $this->import($file, trial: true);

        self::assertTrue($job['trial']);
        self::assertSame([2, 1], [$job['changed'], $job['refused']], (string) json_encode($job['refusals']));
        self::assertSame($before, $this->export());
    }

    public function testThePreviewMatchesTheFileColumnsToTheCatalogue(): void
    {
        $this->client->request('POST', '/admin/api/hive/catalog/imports?locale=en', server: [
            'HTTP_X_REQUESTED_WITH' => 'XMLHttpRequest',
        ], files: [
            'file' => $this->upload($this->csv([['SKU', 'Name (EN)', 'colour'], ['TS', 'Tee', 'red']])),
        ]);
        self::assertResponseStatusCodeSame(Response::HTTP_CREATED);

        self::assertSame(['sku', 'name@en', ''], $this->json()['mapping']);
        self::assertSame(1, $this->json()['rows']);
    }

    /**
     * @param list<list<string>> $rows
     */
    private function csv(array $rows): string
    {
        $stream = fopen('php://temp', 'r+');
        self::assertIsResource($stream);
        foreach ($rows as $row) {
            fputcsv($stream, $row, ';', '"', '');
        }
        rewind($stream);

        return (string) stream_get_contents($stream);
    }

    /**
     * @return array<string, mixed>
     */
    private function import(string $csv, bool $trial, bool $newChoices = false): array
    {
        $this->client->request('POST', '/admin/api/hive/catalog/imports?locale=en', server: [
            'HTTP_X_REQUESTED_WITH' => 'XMLHttpRequest',
        ], files: [
            'file' => $this->upload($csv),
        ]);
        self::assertResponseStatusCodeSame(Response::HTTP_CREATED, (string) $this->client->getResponse()->getContent());
        $preview = $this->json();
        $this->client->jsonRequest('POST', '/admin/api/hive/catalog/imports/' . $preview['upload'] . '?locale=en', [
            'format' => 'csv',
            'mapping' => $preview['mapping'],
            'trial' => $trial,
            'newChoices' => $newChoices,
        ]);
        self::assertResponseStatusCodeSame(Response::HTTP_CREATED, (string) $this->client->getResponse()->getContent());
        $this->client->request('GET', '/admin/api/hive/catalog/bulk-edits/' . $this->json()['id']);
        self::assertResponseIsSuccessful();
        $this->em->clear();

        return $this->json();
    }

    private function upload(string $csv): UploadedFile
    {
        $path = (string) tempnam(sys_get_temp_dir(), 'hive-import');
        file_put_contents($path, $csv);

        return new UploadedFile($path, 'products.csv', 'text/csv', null, true);
    }

    /**
     * @return list<list<string>>
     */
    private function export(): array
    {
        $this->client->request('GET', '/admin/api/hive/catalog/export?locale=en&format=csv');
        self::assertResponseIsSuccessful();
        $content = (string) $this->client->getInternalResponse()->getContent();
        $lines = array_values(array_filter(explode("\n", substr($content, 3)), static fn (string $line): bool => $line !== ''));

        return array_map(static fn (string $line): array => array_map(strval(...), str_getcsv($line, ',', '"', '')), $lines);
    }

    /**
     * @param list<list<string>> $rows
     *
     * @return array<string, array<string, string>>
     */
    private function rowsBySku(array $rows): array
    {
        $cells = [];
        foreach (\array_slice($rows, 1) as $row) {
            $cells[$row[1]] = array_combine($rows[0], $row);
        }

        return $cells;
    }

    /**
     * @return array<string, mixed>
     */
    private function json(): array
    {
        /** @var array<string, mixed> */
        return json_decode((string) $this->client->getResponse()->getContent(), true, flags: \JSON_THROW_ON_ERROR);
    }
}
