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
use Yiggle\Hive\Catalog\Application\Admin\CatalogUsageInterface;
use Yiggle\Hive\Catalog\Application\Admin\Message\CreateAttributeGroupMessage;
use Yiggle\Hive\Catalog\Application\Admin\Message\ModifyAttributeGroupMessage;
use Yiggle\Hive\Catalog\Application\Admin\Message\RemoveAttributeGroupMessage;
use Yiggle\Hive\Catalog\Domain\Model\AttributeGroup;
use Yiggle\Hive\Catalog\Domain\Repository\AttributeGroupRepositoryInterface;

/**
 * The tabs of the product form.
 *
 * @internal
 */
final class AttributeGroupAdminController extends AbstractController
{
    private const string PATH = '/admin/api/hive/catalog/tabs';

    public function __construct(
        private readonly AttributeGroupRepositoryInterface $groups,
        private readonly CatalogUsageInterface $usage,
        private readonly CatalogAdminWriter $writer,
    ) {
    }

    #[Route(self::PATH, name: 'hive_catalog_tabs_list', methods: ['GET'])]
    public function list(Request $request): JsonResponse
    {
        $this->writer->require(PermissionTypes::VIEW);
        $groups = $this->groups->all();
        usort($groups, static fn (AttributeGroup $a, AttributeGroup $b): int => $a->getPosition() <=> $b->getPosition());

        return AdminListResponse::of(CatalogAdminKeys::RESOURCE_KEY_TABS, array_map(fn (AttributeGroup $group): array => [
            'id' => $group->getId(),
            'label' => AdminListResponse::label($group->getLabels(), ContentLocale::of($request)),
            'properties' => $this->usage->attributesIn($group),
        ], $groups), $request);
    }

    #[Route(self::PATH . '/{id}', name: 'hive_catalog_tabs_detail', methods: ['GET'])]
    public function detail(string $id, Request $request): JsonResponse
    {
        $this->writer->require(PermissionTypes::VIEW);

        return new JsonResponse($this->data($this->groups->get($id) ?? throw new NotFoundHttpException(), ContentLocale::of($request)));
    }

    #[Route(self::PATH, name: 'hive_catalog_tabs_create', methods: ['POST'])]
    public function create(Request $request): JsonResponse
    {
        $this->writer->require(PermissionTypes::ADD);
        $locale = ContentLocale::of($request);
        $group = $this->writer->write(new CreateAttributeGroupMessage($request->toArray(), $locale), AttributeGroup::class, $request->getLocale());

        return new JsonResponse($this->data($group, $locale), Response::HTTP_CREATED);
    }

    #[Route(self::PATH . '/{id}', name: 'hive_catalog_tabs_update', methods: ['PUT'])]
    public function update(string $id, Request $request): JsonResponse
    {
        $this->writer->require(PermissionTypes::EDIT);
        $locale = ContentLocale::of($request);
        $group = $this->writer->write(new ModifyAttributeGroupMessage($id, $request->toArray(), $locale), AttributeGroup::class, $request->getLocale());

        return new JsonResponse($this->data($group, $locale));
    }

    #[Route(self::PATH . '/{id}', name: 'hive_catalog_tabs_delete', methods: ['DELETE'])]
    public function delete(string $id, Request $request): JsonResponse
    {
        $this->writer->require(PermissionTypes::DELETE);
        $this->writer->remove(new RemoveAttributeGroupMessage($id), $request->getLocale());

        return new JsonResponse(null, Response::HTTP_NO_CONTENT);
    }

    /**
     * @return array<string, mixed>
     */
    private function data(AttributeGroup $group, string $locale): array
    {
        return [
            'id' => $group->getId(),
            'label' => $group->getLabels()->in($locale),
            'position' => $group->getPosition(),
            'code' => $group->getCode()->value,
            'externalId' => $group->getExternalId(),
        ];
    }
}
