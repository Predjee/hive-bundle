<?php

declare(strict_types=1);

namespace Yiggle\Hive\Tests\Functional\Catalog;

use Symfony\Component\HttpFoundation\File\UploadedFile;
use Yiggle\Hive\Catalog\Application\Admin\Input\ProductTypeInput;
use Yiggle\Hive\Catalog\Application\Admin\Message\CreateProductTypeMessage;
use Yiggle\Hive\Catalog\Domain\Model\Attribute;
use Yiggle\Hive\Catalog\Domain\Model\Product;
use Yiggle\Hive\Catalog\Domain\Model\ProductType;

/**
 * The first example of docs/user/catalog/examples.md, set up as it says, with the file it shows.
 */
final class DocumentedExampleFunctionalTest extends CatalogFunctionalTestCase
{
    public function testPartsThatFitACar(): void
    {
        $filter = [
            'filterable' => true,
        ];
        $car = $this->type('Car', [$this->property('Make', 'choice', $filter), $this->property('Model', 'text', $filter), $this->property('Engine', 'text', $filter)]);
        $this->type('Part', [
            $this->property('Fits', 'product', [
                'filterable' => true,
                'settings' => [
                    'productTypes' => [$car->getId()],
                ],
            ]),
            $this->property('You also need', 'product'),
            $this->property('Numbers of the maker', 'text'),
            $this->property('Supplier', 'text', [
                'shownToVisitors' => false,
            ]),
        ]);

        $job = $this->import($this->file());

        self::assertSame([4, 0], [$job['changed'], $job['refused']], (string) json_encode($job['refusals']));
        self::assertCount(4, $this->em->getRepository(Product::class)->findAll());
        $this->client->request('GET', '/_hive/en/catalog/finder/fits');
        self::assertSelectorTextContains('h1', 'Choose: Car');
        self::assertSelectorCount(3, 'select[name="step[make]"] option');
        $this->client->request('GET', '/_hive/en/catalog/finder/fits?step[make]=skoda');
        self::assertSelectorTextContains('.hive-finder__answer', 'Skoda Octavia 1.6 TDI');
    }

    private function file(): string
    {
        preg_match('/```csv\n(.*?)```/s', (string) file_get_contents(\dirname(__DIR__, 3) . '/docs/user/catalog/examples.md'), $found);
        self::assertArrayHasKey(1, $found);

        return $found[1];
    }

    /**
     * @return array<string, mixed>
     */
    private function import(string $csv): array
    {
        $path = (string) tempnam(sys_get_temp_dir(), 'hive-example');
        file_put_contents($path, $csv);
        $this->client->request('POST', '/admin/api/hive/catalog/imports?locale=en', server: [
            'HTTP_X_REQUESTED_WITH' => 'XMLHttpRequest',
        ], files: [
            'file' => new UploadedFile($path, 'parts.csv', 'text/csv', null, true),
        ]);
        $preview = $this->answer();
        $this->client->jsonRequest('POST', '/admin/api/hive/catalog/imports/' . $preview['upload'] . '?locale=en', [
            'format' => 'csv',
            'mapping' => $preview['mapping'],
            'trial' => false,
            'newChoices' => true,
        ]);
        $this->client->request('GET', '/admin/api/hive/catalog/bulk-edits/' . $this->answer()['id']);
        $this->em->clear();

        return $this->answer();
    }

    /**
     * @return array<string, mixed>
     */
    private function answer(): array
    {
        self::assertResponseIsSuccessful((string) $this->client->getResponse()->getContent());
        $answer = json_decode((string) $this->client->getResponse()->getContent(), true);
        self::assertIsArray($answer);

        return $answer;
    }

    /**
     * @param array<string, mixed> $more
     */
    private function property(string $label, string $type, array $more = []): Attribute
    {
        $attribute = $this->dispatch($this->createAttribute([
            'label' => $label,
            'type' => $type,
        ] + $more));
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
}
