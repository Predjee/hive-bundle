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
use Yiggle\Hive\Catalog\Application\Admin\CatalogUsageInterface;
use Yiggle\Hive\Catalog\Application\Admin\Input\AttributeGroupInput;
use Yiggle\Hive\Catalog\Application\Admin\Message\CreateAttributeGroupMessage;
use Yiggle\Hive\Catalog\Application\Admin\Message\ModifyAttributeGroupMessage;
use Yiggle\Hive\Catalog\Application\Admin\Message\RemoveAttributeGroupMessage;
use Yiggle\Hive\Catalog\Domain\Model\AttributeGroup;
use Yiggle\Hive\Catalog\Domain\Repository\AttributeGroupRepositoryInterface;
use Yiggle\Hive\Shared\Application\Admin\Security\RequiresPermission;
use Yiggle\Hive\Shared\UserInterface\Admin\AdminCommands;
use Yiggle\Hive\Shared\UserInterface\Admin\ContentLocale;
use Yiggle\Hive\Shared\UserInterface\Admin\ListAnswer;
use Yiggle\Hive\Shared\UserInterface\Admin\ListQuery;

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
        private readonly AdminCommands $commands,
    ) {
    }

    #[Route(self::PATH, name: 'hive_catalog_tabs_list', methods: ['GET'])]
    #[RequiresPermission(CatalogAdminKeys::SETUP_SECURITY_CONTEXT, PermissionTypes::VIEW)]
    public function list(#[MapQueryString] ListQuery $list, Request $request): JsonResponse
    {
        $groups = $this->groups->all();
        usort($groups, static fn (AttributeGroup $a, AttributeGroup $b): int => $a->getPosition() <=> $b->getPosition());

        return ListAnswer::searched(CatalogAdminKeys::RESOURCE_KEY_TABS, array_map(fn (AttributeGroup $group): array => [
            'id' => $group->getId(),
            'label' => $group->getLabels()->shownIn(ContentLocale::of($request)),
            'properties' => $this->usage->attributesIn($group),
        ], $groups), $list);
    }

    #[Route(self::PATH . '/{id}', name: 'hive_catalog_tabs_detail', methods: ['GET'])]
    #[RequiresPermission(CatalogAdminKeys::SETUP_SECURITY_CONTEXT, PermissionTypes::VIEW)]
    public function detail(string $id, Request $request): JsonResponse
    {

        return new JsonResponse($this->data($this->groups->get($id) ?? throw new NotFoundHttpException(), ContentLocale::of($request)));
    }

    #[Route(self::PATH, name: 'hive_catalog_tabs_create', methods: ['POST'])]
    #[RequiresPermission(CatalogAdminKeys::SETUP_SECURITY_CONTEXT, PermissionTypes::ADD)]
    public function create(#[MapRequestPayload] AttributeGroupInput $input, Request $request): JsonResponse
    {
        $locale = ContentLocale::of($request);
        $group = $this->commands->write(new CreateAttributeGroupMessage($input, $locale), AttributeGroup::class);

        return new JsonResponse($this->data($group, $locale), Response::HTTP_CREATED);
    }

    #[Route(self::PATH . '/{id}', name: 'hive_catalog_tabs_update', methods: ['PUT'])]
    #[RequiresPermission(CatalogAdminKeys::SETUP_SECURITY_CONTEXT, PermissionTypes::EDIT)]
    public function update(string $id, #[MapRequestPayload] AttributeGroupInput $input, Request $request): JsonResponse
    {
        $locale = ContentLocale::of($request);
        $group = $this->commands->write(new ModifyAttributeGroupMessage($id, $input, $locale), AttributeGroup::class);

        return new JsonResponse($this->data($group, $locale));
    }

    #[Route(self::PATH . '/{id}', name: 'hive_catalog_tabs_delete', methods: ['DELETE'])]
    #[RequiresPermission(CatalogAdminKeys::SETUP_SECURITY_CONTEXT, PermissionTypes::DELETE)]
    public function delete(string $id, Request $request): JsonResponse
    {
        $this->commands->send(new RemoveAttributeGroupMessage($id));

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
