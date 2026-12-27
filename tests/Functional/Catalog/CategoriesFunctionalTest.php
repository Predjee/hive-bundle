<?php

declare(strict_types=1);

namespace Yiggle\Hive\Tests\Functional\Catalog;

use Symfony\Component\HttpFoundation\Response;
use Yiggle\Hive\Catalog\Application\Admin\Input\ProductTypeInput;
use Yiggle\Hive\Catalog\Application\Admin\Message\CreateProductMessage;
use Yiggle\Hive\Catalog\Application\Admin\Message\CreateProductTypeMessage;
use Yiggle\Hive\Catalog\Application\Product\ProductChange;
use Yiggle\Hive\Catalog\Domain\Model\Category;
use Yiggle\Hive\Catalog\Domain\Model\Product;
use Yiggle\Hive\Catalog\Domain\Model\ProductType;

/**
 * Clothing > Shirts > Tees moves under Sale, and Shirts keeps its products in their order.
 */
final class CategoriesFunctionalTest extends CatalogFunctionalTestCase
{
    public function testMovingASubtreeKeepsTheProductsAndTheirOrder(): void
    {
        $clothing = $this->post([
            'name' => 'Clothing',
        ]);
        $sale = $this->post([
            'name' => 'Sale',
        ]);
        $shirts = $this->post([
            'name' => 'Shirts',
        ], $clothing['id']);
        $tees = $this->post([
            'name' => 'Tees',
        ], $shirts['id']);
        [$first, $second] = [$this->product('A'), $this->product('B')];
        $this->send('PUT', '/' . $shirts['id'], [
            'name' => 'Shirts',
            'products' => [$second, $first],
        ]);

        $this->send('POST', '/' . $shirts['id'] . '?action=move&destination=' . $sale['id']);

        $this->em->clear();
        $moved = $this->category($tees['id']);
        self::assertSame('/' . $sale['id'] . '/' . $shirts['id'] . '/' . $tees['id'] . '/', $moved->getPath());
        self::assertSame(2, $moved->getDepth());
        self::assertSame([$second, $first], $this->send('GET', '/' . $shirts['id'])['products']);
        self::assertSame([
            [
                'id' => $clothing['id'],
                'name' => 'Clothing',
                'hasChildren' => false,
            ],
            [
                'id' => $sale['id'],
                'name' => 'Sale',
                'hasChildren' => true,
                '_embedded' => [
                    'hive_catalog_categories' => [[
                        'id' => $shirts['id'],
                        'name' => 'Shirts',
                        'hasChildren' => true,
                    ]],
                ],
            ],
        ], $this->send('GET', '?expandedIds=' . $shirts['id'])['_embedded']['hive_catalog_categories'], 'Opened down to Shirts, which itself stays closed.');
    }

    public function testACategoryIsEmptiedBeforeItGoes(): void
    {
        $clothing = $this->post([
            'name' => 'Clothing',
        ]);
        $shirts = $this->post([
            'name' => 'Shirts',
        ], $clothing['id']);
        $this->send('PUT', '/' . $shirts['id'], [
            'name' => 'Shirts',
            'products' => [$this->product('A')],
        ]);

        $this->assertRefused('DELETE', '/' . $clothing['id'], 'This category has subcategories; move or remove them first.');
        $this->assertRefused('DELETE', '/' . $shirts['id'], 'This category has products; take them out first.');
        $this->assertRefused('POST', '/' . $clothing['id'] . '?action=move&destination=' . $shirts['id'], 'A category cannot move under itself.');
    }

    public function testTheWorkspaceGetsEveryCategoryAsOneOutlineAndSearchesThePaths(): void
    {
        $clothing = $this->post([
            'name' => 'Clothing',
        ]);
        $shirts = $this->post([
            'name' => 'Shirts',
        ], $clothing['id']);
        $books = $this->post([
            'name' => 'Books',
        ]);

        $outline = $this->send('GET', '?outline=1')['_embedded']['hive_catalog_categories'];
        self::assertSame(['Books', 'Clothing', 'Clothing › Shirts'], array_column($outline, 'path'), 'Siblings by position, then name; a child right under its parent.');
        self::assertSame([0, 0, 1], array_column($outline, 'depth'));
        self::assertSame([null, null, $clothing['id']], array_column($outline, 'parentId'));
        self::assertSame([0, 1, 0], array_column($outline, 'children'));
        self::assertNotContains($books['id'], array_column($this->send('GET', '?outline=1&search=clothing')['_embedded']['hive_catalog_categories'], 'id'));
        self::assertSame([$clothing['id'], $shirts['id']], array_column($this->send('GET', '?outline=1&search=clothing')['_embedded']['hive_catalog_categories'], 'id'));
    }

    public function testASelectionFieldGetsOnlyItsChosenCategoriesWithTheirPath(): void
    {
        $clothing = $this->post([
            'name' => 'Clothing',
        ]);
        $shirts = $this->post([
            'name' => 'Shirts',
        ], $clothing['id']);
        $this->post([
            'name' => 'Books',
        ]);

        $chosen = $this->send('GET', '?ids=' . $shirts['id'] . ',gone')['_embedded']['hive_catalog_categories'];

        self::assertSame([[
            'id' => $shirts['id'],
            'name' => 'Clothing › Shirts',
            'hasChildren' => false,
        ]], $chosen);
    }

    public function testAProductChoosesItsCategories(): void
    {
        $shirts = $this->post([
            'name' => 'Shirts',
        ]);
        $id = $this->product('A');

        $this->client->jsonRequest('PUT', '/admin/api/hive/catalog/products/' . $id . '?locale=en', [
            'categories' => [$shirts['id']],
        ]);
        self::assertResponseIsSuccessful();

        self::assertSame([$shirts['id']], $this->json()['categories']);
        self::assertSame([$id], $this->send('GET', '/' . $shirts['id'])['products']);
    }

    public function testAnExternalIdOfAnotherCategoryIsRefused(): void
    {
        $this->post([
            'name' => 'Clothing',
            'externalId' => 'erp-1',
        ]);

        $this->client->jsonRequest('POST', '/admin/api/hive/catalog/categories?locale=en', [
            'name' => 'Shoes',
            'externalId' => 'erp-1',
        ]);
        self::assertResponseStatusCodeSame(422);
        self::assertStringContainsString('belongs to something else already', (string) $this->client->getResponse()->getContent());
    }

    private function product(string $sku): string
    {
        $type = $this->em->getRepository(ProductType::class)->findOneBy([
            'code' => 'poster',
        ]) ?? $this->dispatch(new CreateProductTypeMessage($this->input(ProductTypeInput::class, [
            'label' => 'Poster',
        ]), 'en'));
        self::assertInstanceOf(ProductType::class, $type);
        $product = $this->dispatch(new CreateProductMessage($type->getId(), ProductChange::of([
            'sku' => $sku,
            'values' => [
                'name' => $sku,
            ],
        ], 'en')));
        self::assertInstanceOf(Product::class, $product);

        return $product->getId();
    }

    private function category(string $id): Category
    {
        $category = $this->em->find(Category::class, $id);
        self::assertInstanceOf(Category::class, $category);

        return $category;
    }

    /**
     * @param array<string, mixed> $data
     *
     * @return array<string, mixed>
     */
    private function post(array $data, ?string $parent = null): array
    {
        return $this->send('POST', $parent === null ? '' : '?parentId=' . $parent, $data, Response::HTTP_CREATED);
    }

    private function assertRefused(string $method, string $path, string $message): void
    {
        self::assertSame($message, $this->send($method, $path, status: Response::HTTP_UNPROCESSABLE_ENTITY)['message'] ?? null);
        $this->em->clear();
    }

    /**
     * @param array<string, mixed> $data
     *
     * @return array<string, mixed>
     */
    private function send(string $method, string $path, array $data = [], int $status = Response::HTTP_OK): array
    {
        $separator = str_contains($path, '?') ? '&' : '?';
        $this->client->jsonRequest($method, '/admin/api/hive/catalog/categories' . $path . $separator . 'locale=en', $data);
        if ($status === Response::HTTP_OK && $method === 'DELETE') {
            $status = Response::HTTP_NO_CONTENT;
        }
        self::assertResponseStatusCodeSame($status, (string) $this->client->getResponse()->getContent());

        return $status === Response::HTTP_NO_CONTENT ? [] : $this->json();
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
