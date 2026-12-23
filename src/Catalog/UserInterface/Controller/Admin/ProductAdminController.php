<?php

declare(strict_types=1);

namespace Yiggle\Hive\Catalog\UserInterface\Controller\Admin;

use Sulu\Component\Security\Authorization\PermissionTypes;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Symfony\Component\Routing\Attribute\Route;
use Yiggle\Hive\Catalog\Application\Admin\CatalogAdminKeys;
use Yiggle\Hive\Catalog\Application\Admin\Message\CopyProductLanguageMessage;
use Yiggle\Hive\Catalog\Application\Admin\Message\CopyProductMessage;
use Yiggle\Hive\Catalog\Application\Admin\Message\CreateProductMessage;
use Yiggle\Hive\Catalog\Application\Admin\Message\ModifyProductMessage;
use Yiggle\Hive\Catalog\Application\Admin\Message\RemoveProductMessage;
use Yiggle\Hive\Catalog\Application\Admin\ProductFormData;
use Yiggle\Hive\Catalog\Application\Admin\ProductListFilter;
use Yiggle\Hive\Catalog\Application\Admin\ProductListSearch;
use Yiggle\Hive\Catalog\Application\Website\CatalogImagesInterface;
use Yiggle\Hive\Catalog\Domain\Model\Product;
use Yiggle\Hive\Catalog\Domain\Repository\ProductRepositoryInterface;
use Yiggle\Hive\Catalog\Domain\Repository\ProductTypeRepositoryInterface;

/**
 * @internal
 */
final class ProductAdminController extends AbstractController
{
    private const string PATH = '/admin/api/hive/catalog/products';

    private const string CONTEXT = CatalogAdminKeys::PRODUCTS_SECURITY_CONTEXT;

    private const int MAX_LIMIT = 100;

    public function __construct(
        private readonly ProductRepositoryInterface $products,
        private readonly ProductTypeRepositoryInterface $productTypes,
        private readonly ProductListSearch $list,
        private readonly ProductFormData $data,
        private readonly CatalogAdminWriter $writer,
        private readonly CatalogImagesInterface $images,
    ) {
    }

    #[Route(self::PATH, name: 'hive_catalog_products_list', methods: ['GET'])]
    public function list(Request $request): JsonResponse
    {
        $this->writer->require(PermissionTypes::VIEW, self::CONTEXT);
        $page = max(1, $request->query->getInt('page', 1));
        $limit = min(self::MAX_LIMIT, max(1, $request->query->getInt('limit', 20)));
        $search = trim($request->query->getString('search'));
        $locale = ContentLocale::of($request);
        $ids = AdminListResponse::ids($request);
        $result = $ids === null
            ? $this->list->page($locale, $page, $limit, $search === '' ? null : $search, ProductListFilter::fromList($request->query->all('filter')))
            : $this->list->chosen($locale, $ids);
        $types = [];
        foreach ($this->productTypes->all() as $type) {
            $types[$type->getId()] = AdminListResponse::label($type->getLabels(), $locale);
        }

        return new JsonResponse([
            '_embedded' => [
                CatalogAdminKeys::RESOURCE_KEY_PRODUCTS => array_map(fn (array $row): array => [
                    'productType' => $types[$row['productType']] ?? '',
                    'completeness' => $row['filled'] . '/' . $row['required'],
                    'image' => $row['imageId'] === null ? null : $this->images->thumbnail($row['imageId'], $locale),
                    'incompleteIn' => strtoupper(implode(', ', $row['incompleteIn'])),
                ] + $row, $result['items']),
            ],
            'total' => $result['total'],
            'page' => $page,
            'pages' => max(1, (int) ceil($result['total'] / $limit)),
            'limit' => $limit,
        ]);
    }

    #[Route(self::PATH . '/{id}', name: 'hive_catalog_products_detail', methods: ['GET'])]
    public function detail(string $id, Request $request): JsonResponse
    {
        $this->writer->require(PermissionTypes::VIEW, self::CONTEXT);

        return new JsonResponse($this->data->of($this->products->get($id) ?? throw new NotFoundHttpException(), ContentLocale::of($request)));
    }

    #[Route(self::PATH, name: 'hive_catalog_products_create', methods: ['POST'])]
    public function create(Request $request): JsonResponse
    {
        $this->writer->require(PermissionTypes::ADD, self::CONTEXT);
        $payload = $request->toArray();
        $locale = ContentLocale::of($request);
        $type = \is_string($payload['productType'] ?? null) ? $payload['productType'] : '';
        $product = $this->writer->write(new CreateProductMessage($type, ProductFormData::input($payload), $locale), Product::class, $request->getLocale());

        return new JsonResponse($this->data->of($product, $locale), Response::HTTP_CREATED);
    }

    #[Route(self::PATH . '/{id}', name: 'hive_catalog_products_update', methods: ['PUT'])]
    public function update(string $id, Request $request): JsonResponse
    {
        $this->writer->require(PermissionTypes::EDIT, self::CONTEXT);
        $locale = ContentLocale::of($request);
        $payload = $request->toArray();
        unset($payload['id'], $payload['productType']);
        $product = $this->writer->write(new ModifyProductMessage($id, ProductFormData::input($payload), $locale), Product::class, $request->getLocale());

        return new JsonResponse($this->data->of($product, $locale));
    }

    #[Route(self::PATH . '/{id}/copy', name: 'hive_catalog_products_copy', methods: ['POST'])]
    public function copy(string $id, Request $request): JsonResponse
    {
        $this->writer->require(PermissionTypes::ADD, self::CONTEXT);
        $payload = $request->toArray();
        $locale = ContentLocale::of($request);
        $copy = $this->writer->write(new CopyProductMessage($id, \is_string($payload['sku'] ?? null) ? $payload['sku'] : '', (bool) ($payload['withVariants'] ?? true), $locale), Product::class, $request->getLocale());

        return new JsonResponse($this->data->of($copy, $locale), Response::HTTP_CREATED);
    }

    #[Route(self::PATH . '/{id}/copy-language', name: 'hive_catalog_products_copy_language', methods: ['POST'])]
    public function copyLanguage(string $id, Request $request): JsonResponse
    {
        $this->writer->require(PermissionTypes::EDIT, self::CONTEXT);
        $payload = $request->toArray();
        $locale = ContentLocale::of($request);
        $product = $this->writer->write(new CopyProductLanguageMessage($id, \is_string($payload['from'] ?? null) ? $payload['from'] : '', $locale, (bool) ($payload['overwrite'] ?? false)), Product::class, $request->getLocale());

        return new JsonResponse($this->data->of($product, $locale));
    }

    #[Route(self::PATH . '/{id}', name: 'hive_catalog_products_delete', methods: ['DELETE'])]
    public function delete(string $id, Request $request): JsonResponse
    {
        $this->writer->require(PermissionTypes::DELETE, self::CONTEXT);
        $this->writer->remove(new RemoveProductMessage($id), $request->getLocale());

        return new JsonResponse(null, Response::HTTP_NO_CONTENT);
    }
}
