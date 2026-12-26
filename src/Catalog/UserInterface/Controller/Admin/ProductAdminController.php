<?php

declare(strict_types=1);

namespace Yiggle\Hive\Catalog\UserInterface\Controller\Admin;

use Sulu\Component\Security\Authorization\PermissionTypes;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Attribute\MapQueryString;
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
use Yiggle\Hive\Shared\UserInterface\Admin\AdminCommands;
use Yiggle\Hive\Shared\UserInterface\Admin\ContentLocale;
use Yiggle\Hive\Shared\UserInterface\Admin\ListAnswer;
use Yiggle\Hive\Shared\UserInterface\Admin\ListQuery;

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
        private readonly AdminCommands $commands,
    ) {
    }

    #[Route(self::PATH, name: 'hive_catalog_products_list', methods: ['GET'])]
    #[RequiresPermission(self::CONTEXT, PermissionTypes::VIEW)]
    public function list(#[MapQueryString] ListQuery $list, Request $request): JsonResponse
    {
        $found = $this->rows->of($list, ContentLocale::of($request), $request->getLocale(), array_values(array_filter(explode(',', $request->query->getString('productTypes')))));

        return ListAnswer::page(CatalogAdminKeys::RESOURCE_KEY_PRODUCTS, $found['rows'], $found['total'], $list, [
            'counts' => $found['counts'],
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
        $form = ProductFormData::input($payload);
        $locale = ContentLocale::of($request);
        $type = \is_string($payload['productType'] ?? null) ? $payload['productType'] : '';
        $product = $this->commands->write(new CreateProductMessage($type, ProductChange::of($form, $locale), $form), Product::class);

        return new JsonResponse($this->data->of($product, $locale), Response::HTTP_CREATED);
    }

    #[Route(self::PATH . '/{id}', name: 'hive_catalog_products_update', methods: ['PUT'])]
    #[RequiresPermission(self::CONTEXT, PermissionTypes::EDIT)]
    public function update(string $id, Request $request): JsonResponse
    {
        $locale = ContentLocale::of($request);
        $payload = $request->toArray();
        unset($payload['id'], $payload['productType']);
        $form = ProductFormData::saved($payload);
        $product = $this->commands->write(new ModifyProductMessage($id, ProductChange::of($form, $locale), $form), Product::class);

        return new JsonResponse($this->data->of($product, $locale));
    }

    #[Route(self::PATH . '/{id}/copy', name: 'hive_catalog_products_copy', methods: ['POST'])]
    #[RequiresPermission(self::CONTEXT, PermissionTypes::ADD)]
    public function copy(string $id, #[MapRequestPayload] CopyProductInput $input, Request $request): JsonResponse
    {
        $locale = ContentLocale::of($request);
        $copy = $this->commands->write(new CopyProductMessage($id, $input->sku, $input->withVariants, $locale), Product::class);

        return new JsonResponse($this->data->of($copy, $locale), Response::HTTP_CREATED);
    }

    #[Route(self::PATH . '/{id}/copy-language', name: 'hive_catalog_products_copy_language', methods: ['POST'])]
    #[RequiresPermission(self::CONTEXT, PermissionTypes::EDIT)]
    public function copyLanguage(string $id, #[MapRequestPayload] CopyProductLanguageInput $input, Request $request): JsonResponse
    {
        $locale = ContentLocale::of($request);
        $product = $this->commands->write(new CopyProductLanguageMessage($id, $input->from, $locale, $input->overwrite), Product::class);

        return new JsonResponse($this->data->of($product, $locale));
    }

    #[Route(self::PATH . '/{id}', name: 'hive_catalog_products_delete', methods: ['DELETE'])]
    #[RequiresPermission(self::CONTEXT, PermissionTypes::DELETE)]
    public function delete(string $id, Request $request): JsonResponse
    {
        $this->commands->send(new RemoveProductMessage($id));

        return new JsonResponse(null, Response::HTTP_NO_CONTENT);
    }
}
