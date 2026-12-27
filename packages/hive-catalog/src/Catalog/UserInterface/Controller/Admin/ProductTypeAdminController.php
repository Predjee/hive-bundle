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
use Symfony\Component\Messenger\MessageBusInterface;
use Symfony\Component\Routing\Attribute\Route;
use Yiggle\Hive\Catalog\Application\Admin\CatalogAdminKeys;
use Yiggle\Hive\Catalog\Application\Admin\Input\ProductTypeInput;
use Yiggle\Hive\Catalog\Application\Admin\Input\ProductTypeRolesInput;
use Yiggle\Hive\Catalog\Application\Admin\Message\CreateProductTypeMessage;
use Yiggle\Hive\Catalog\Application\Admin\Message\ModifyProductTypeMessage;
use Yiggle\Hive\Catalog\Application\Admin\Message\RemoveProductTypeMessage;
use Yiggle\Hive\Catalog\Application\Product\Message\RefreshCompleteness;
use Yiggle\Hive\Catalog\Domain\Model\AttributeRole;
use Yiggle\Hive\Catalog\Domain\Model\ProductType;
use Yiggle\Hive\Catalog\Domain\Model\ProductTypeAttribute;
use Yiggle\Hive\Catalog\Domain\Repository\ProductTypeRepositoryInterface;
use Yiggle\Hive\Shared\Application\Admin\Security\RequiresPermission;
use Yiggle\Hive\Shared\UserInterface\Admin\AdminCommands;
use Yiggle\Hive\Shared\UserInterface\Admin\ContentLocale;
use Yiggle\Hive\Shared\UserInterface\Admin\ListAnswer;
use Yiggle\Hive\Shared\UserInterface\Admin\ListQuery;

/**
 * What products of a type have.
 *
 * @internal
 */
final class ProductTypeAdminController extends AbstractController
{
    private const string PATH = '/admin/api/hive/catalog/product-types';

    public function __construct(
        private readonly ProductTypeRepositoryInterface $productTypes,
        private readonly AdminCommands $commands,
        private readonly MessageBusInterface $bus,
    ) {
    }

    #[Route(self::PATH, name: 'hive_catalog_product_types_list', methods: ['GET'])]
    #[RequiresPermission(CatalogAdminKeys::SETUP_SECURITY_CONTEXT, PermissionTypes::VIEW)]
    public function list(#[MapQueryString] ListQuery $list, Request $request): JsonResponse
    {
        $locale = ContentLocale::of($request);
        $rows = array_map(static fn (ProductType $type): array => [
            'id' => $type->getId(),
            'label' => $type->getLabels()->shownIn($locale),
            'properties' => \count($type->getAttributes()),
            'variesIn' => implode(', ', array_map(static fn (ProductTypeAttribute $axis): string => $axis->getAttribute()->getLabels()->shownIn($locale), $type->getAxes())),
        ], $this->productTypes->all());
        usort($rows, static fn (array $a, array $b): int => strnatcasecmp($a['label'], $b['label']));

        return ListAnswer::searched(CatalogAdminKeys::RESOURCE_KEY_PRODUCT_TYPES, $rows, $list);
    }

    #[Route(self::PATH . '/{id}', name: 'hive_catalog_product_types_detail', methods: ['GET'])]
    #[RequiresPermission(CatalogAdminKeys::SETUP_SECURITY_CONTEXT, PermissionTypes::VIEW)]
    public function detail(string $id, Request $request): JsonResponse
    {

        return new JsonResponse($this->data($this->productTypes->get($id) ?? throw new NotFoundHttpException(), ContentLocale::of($request)));
    }

    #[Route(self::PATH, name: 'hive_catalog_product_types_create', methods: ['POST'])]
    #[RequiresPermission(CatalogAdminKeys::SETUP_SECURITY_CONTEXT, PermissionTypes::ADD)]
    public function create(#[MapRequestPayload] ProductTypeInput $input, #[MapRequestPayload] ProductTypeRolesInput $roles, Request $request): JsonResponse
    {
        $locale = ContentLocale::of($request);
        $type = $this->commands->write(new CreateProductTypeMessage($input, $locale, $roles), ProductType::class);

        return new JsonResponse($this->data($type, $locale), Response::HTTP_CREATED);
    }

    #[Route(self::PATH . '/{id}', name: 'hive_catalog_product_types_update', methods: ['PUT'])]
    #[RequiresPermission(CatalogAdminKeys::SETUP_SECURITY_CONTEXT, PermissionTypes::EDIT)]
    public function update(string $id, #[MapRequestPayload] ProductTypeInput $input, #[MapRequestPayload] ProductTypeRolesInput $roles, Request $request): JsonResponse
    {
        $locale = ContentLocale::of($request);
        $type = $this->commands->write(new ModifyProductTypeMessage($id, $input, $locale, $roles), ProductType::class);
        $response = new JsonResponse($this->data($type, $locale));
        // Once the change is saved, as a worker or this request counts the products against it.
        $this->bus->dispatch(new RefreshCompleteness($id));

        return $response;
    }

    #[Route(self::PATH . '/{id}', name: 'hive_catalog_product_types_delete', methods: ['DELETE'])]
    #[RequiresPermission(CatalogAdminKeys::SETUP_SECURITY_CONTEXT, PermissionTypes::DELETE)]
    public function delete(string $id, Request $request): JsonResponse
    {
        $this->commands->send(new RemoveProductTypeMessage($id));

        return new JsonResponse(null, Response::HTTP_NO_CONTENT);
    }

    /**
     * @return array<string, mixed>
     */
    private function data(ProductType $type, string $locale): array
    {
        return [
            'id' => $type->getId(),
            'label' => $type->getLabels()->in($locale),
            'code' => $type->getCode()->value,
            'externalId' => $type->getExternalId(),
            'lowStockAt' => $type->getLowStockAt(),
            'attributes' => array_map(static fn (ProductTypeAttribute $link): array => [
                'type' => CatalogAdminKeys::ATTRIBUTE_BLOCK,
                'attribute' => $link->getAttribute()->getId(),
                'mode' => $link->getMode()->value,
                'required' => $link->isRequired(),
            ], $type->getAttributes()),
            'axes' => array_map(static fn (ProductTypeAttribute $axis): string => $axis->getAttribute()->getId(), $type->getAxes()),
        ] + array_combine(
            array_map(static fn (AttributeRole $role): string => $role->field(), AttributeRole::cases()),
            array_map(static fn (AttributeRole $role): ?string => $type->withRole($role)?->getId(), AttributeRole::cases()),
        );
    }
}
