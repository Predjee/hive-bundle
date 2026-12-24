<?php

declare(strict_types=1);

namespace Yiggle\Hive\Catalog\UserInterface\Controller\Admin;

use Sulu\Component\Security\Authorization\PermissionTypes;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Attribute\MapRequestPayload;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Symfony\Component\Routing\Attribute\Route;
use Yiggle\Hive\Catalog\Application\Admin\CatalogAdminKeys;
use Yiggle\Hive\Catalog\Application\Admin\Input\CopyProductInput;
use Yiggle\Hive\Catalog\Application\Admin\Input\CopyProductLanguageInput;
use Yiggle\Hive\Catalog\Application\Admin\Message\CopyProductLanguageMessage;
use Yiggle\Hive\Catalog\Application\Admin\Message\CopyProductMessage;
use Yiggle\Hive\Catalog\Application\Admin\Message\CreateProductMessage;
use Yiggle\Hive\Catalog\Application\Admin\Message\ModifyProductMessage;
use Yiggle\Hive\Catalog\Application\Admin\Message\RemoveProductMessage;
use Yiggle\Hive\Catalog\Application\Admin\ProductFormData;
use Yiggle\Hive\Catalog\Application\Product\ProductChange;
use Yiggle\Hive\Catalog\Domain\Model\Product;
use Yiggle\Hive\Catalog\Domain\Repository\ProductRepositoryInterface;
use Yiggle\Hive\Shared\Application\Admin\Security\RequiresPermission;

/**
 * @internal
 */
final class ProductAdminController extends AbstractController
{
    private const string PATH = '/admin/api/hive/catalog/products';

    private const string CONTEXT = CatalogAdminKeys::PRODUCTS_SECURITY_CONTEXT;

    public function __construct(
        private readonly ProductRepositoryInterface $products,
        private readonly ProductListRows $rows,
        private readonly ProductFormData $data,
        private readonly CatalogAdminWriter $writer,
    ) {
    }

    #[Route(self::PATH, name: 'hive_catalog_products_list', methods: ['GET'])]
    #[RequiresPermission(self::CONTEXT, PermissionTypes::VIEW)]
    public function list(Request $request): JsonResponse
    {
        $list = $this->rows->of($request);

        return new JsonResponse([
            '_embedded' => [
                CatalogAdminKeys::RESOURCE_KEY_PRODUCTS => $list['rows'],
            ],
            'total' => $list['total'],
            'page' => $list['page'],
            'pages' => max(1, (int) ceil($list['total'] / $list['limit'])),
            'limit' => $list['limit'],
            'counts' => $list['counts'],
        ]);
    }

    #[Route(self::PATH . '/{id}', name: 'hive_catalog_products_detail', methods: ['GET'])]
    #[RequiresPermission(self::CONTEXT, PermissionTypes::VIEW)]
    public function detail(string $id, Request $request): JsonResponse
    {

        return new JsonResponse($this->data->of($this->products->get($id) ?? throw new NotFoundHttpException(), ContentLocale::of($request)));
    }

    #[Route(self::PATH, name: 'hive_catalog_products_create', methods: ['POST'])]
    #[RequiresPermission(self::CONTEXT, PermissionTypes::ADD)]
    public function create(Request $request): JsonResponse
    {
        $payload = $request->toArray();
        $locale = ContentLocale::of($request);
        $type = \is_string($payload['productType'] ?? null) ? $payload['productType'] : '';
        $product = $this->writer->write(new CreateProductMessage($type, ProductChange::of(ProductFormData::input($payload), $locale)), Product::class);

        return new JsonResponse($this->data->of($product, $locale), Response::HTTP_CREATED);
    }

    #[Route(self::PATH . '/{id}', name: 'hive_catalog_products_update', methods: ['PUT'])]
    #[RequiresPermission(self::CONTEXT, PermissionTypes::EDIT)]
    public function update(string $id, Request $request): JsonResponse
    {
        $locale = ContentLocale::of($request);
        $payload = $request->toArray();
        unset($payload['id'], $payload['productType']);
        $form = ProductFormData::input($payload);
        $product = $this->writer->write(new ModifyProductMessage($id, ProductChange::of($form, $locale), $form), Product::class);

        return new JsonResponse($this->data->of($product, $locale));
    }

    #[Route(self::PATH . '/{id}/copy', name: 'hive_catalog_products_copy', methods: ['POST'])]
    #[RequiresPermission(self::CONTEXT, PermissionTypes::ADD)]
    public function copy(string $id, #[MapRequestPayload] CopyProductInput $input, Request $request): JsonResponse
    {
        $locale = ContentLocale::of($request);
        $copy = $this->writer->write(new CopyProductMessage($id, $input->sku, $input->withVariants, $locale), Product::class);

        return new JsonResponse($this->data->of($copy, $locale), Response::HTTP_CREATED);
    }

    #[Route(self::PATH . '/{id}/copy-language', name: 'hive_catalog_products_copy_language', methods: ['POST'])]
    #[RequiresPermission(self::CONTEXT, PermissionTypes::EDIT)]
    public function copyLanguage(string $id, #[MapRequestPayload] CopyProductLanguageInput $input, Request $request): JsonResponse
    {
        $locale = ContentLocale::of($request);
        $product = $this->writer->write(new CopyProductLanguageMessage($id, $input->from, $locale, $input->overwrite), Product::class);

        return new JsonResponse($this->data->of($product, $locale));
    }

    #[Route(self::PATH . '/{id}', name: 'hive_catalog_products_delete', methods: ['DELETE'])]
    #[RequiresPermission(self::CONTEXT, PermissionTypes::DELETE)]
    public function delete(string $id, Request $request): JsonResponse
    {
        $this->writer->remove(new RemoveProductMessage($id));

        return new JsonResponse(null, Response::HTTP_NO_CONTENT);
    }
}
