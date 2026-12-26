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
use Symfony\Contracts\Translation\TranslatorInterface;
use Yiggle\Hive\Catalog\Application\Admin\AttributeFormData;
use Yiggle\Hive\Catalog\Application\Admin\CatalogAdminKeys;
use Yiggle\Hive\Catalog\Application\Admin\Input\AttributeBehaviourInput;
use Yiggle\Hive\Catalog\Application\Admin\Input\AttributeFilteringInput;
use Yiggle\Hive\Catalog\Application\Admin\Input\AttributeInput;
use Yiggle\Hive\Catalog\Application\Admin\Message\CreateAttributeMessage;
use Yiggle\Hive\Catalog\Application\Admin\Message\ModifyAttributeMessage;
use Yiggle\Hive\Catalog\Application\Admin\Message\RemoveAttributeMessage;
use Yiggle\Hive\Catalog\Application\AttributeType\AttributeTypeRegistry;
use Yiggle\Hive\Catalog\Domain\Model\Attribute;
use Yiggle\Hive\Catalog\Domain\Repository\AttributeRepositoryInterface;
use Yiggle\Hive\Shared\Application\Admin\Security\RequiresPermission;
use Yiggle\Hive\Shared\UserInterface\Admin\AdminCommands;
use Yiggle\Hive\Shared\UserInterface\Admin\ContentLocale;
use Yiggle\Hive\Shared\UserInterface\Admin\ListAnswer;
use Yiggle\Hive\Shared\UserInterface\Admin\ListQuery;

/**
 * The properties products can have.
 *
 * @internal
 */
final class AttributeAdminController extends AbstractController
{
    private const string PATH = '/admin/api/hive/catalog/properties';

    public function __construct(
        private readonly AttributeRepositoryInterface $attributes,
        private readonly AttributeTypeRegistry $types,
        private readonly AdminCommands $commands,
        private readonly TranslatorInterface $translator,
    ) {
    }

    #[Route(self::PATH, name: 'hive_catalog_properties_list', methods: ['GET'])]
    #[RequiresPermission(CatalogAdminKeys::SETUP_SECURITY_CONTEXT, PermissionTypes::VIEW)]
    public function list(#[MapQueryString] ListQuery $list, Request $request): JsonResponse
    {
        $locale = ContentLocale::of($request);
        $rows = array_map(fn (Attribute $attribute): array => [
            'id' => $attribute->getId(),
            'label' => $attribute->getLabels()->shownIn($locale),
            'kind' => $this->kind($attribute, $request->getLocale()),
            'tab' => $attribute->getGroup()->getLabels()->shownIn($locale),
            'translatable' => $attribute->isTranslatable(),
            'filterable' => $attribute->getFiltering()->isOn(),
            'canVary' => $this->types->has($attribute->getType()) && $this->types->get($attribute->getType())->canBeAxis(),
        ], $this->attributes->all());
        usort($rows, static fn (array $a, array $b): int => strnatcasecmp($a['label'], $b['label']));

        return ListAnswer::searched(CatalogAdminKeys::RESOURCE_KEY_PROPERTIES, $rows, $list);
    }

    #[Route(self::PATH . '/{id}', name: 'hive_catalog_properties_detail', methods: ['GET'])]
    #[RequiresPermission(CatalogAdminKeys::SETUP_SECURITY_CONTEXT, PermissionTypes::VIEW)]
    public function detail(string $id, Request $request): JsonResponse
    {

        return new JsonResponse(AttributeFormData::of($this->attributes->get($id) ?? throw new NotFoundHttpException(), ContentLocale::of($request)));
    }

    #[Route(self::PATH, name: 'hive_catalog_properties_create', methods: ['POST'])]
    #[RequiresPermission(CatalogAdminKeys::SETUP_SECURITY_CONTEXT, PermissionTypes::ADD)]
    public function create(#[MapRequestPayload] AttributeInput $input, #[MapRequestPayload] AttributeBehaviourInput $behaviour, #[MapRequestPayload] AttributeFilteringInput $filtering, Request $request): JsonResponse
    {
        $locale = ContentLocale::of($request);
        $attribute = $this->commands->write(new CreateAttributeMessage($input, $behaviour->withSettings(AttributeFormData::settings($request->toArray())), $locale, $filtering), Attribute::class);

        return new JsonResponse(AttributeFormData::of($attribute, $locale), Response::HTTP_CREATED);
    }

    #[Route(self::PATH . '/{id}', name: 'hive_catalog_properties_update', methods: ['PUT'])]
    #[RequiresPermission(CatalogAdminKeys::SETUP_SECURITY_CONTEXT, PermissionTypes::EDIT)]
    public function update(string $id, #[MapRequestPayload] AttributeInput $input, #[MapRequestPayload] AttributeBehaviourInput $behaviour, #[MapRequestPayload] AttributeFilteringInput $filtering, Request $request): JsonResponse
    {
        $current = $this->attributes->get($id) ?? throw new NotFoundHttpException();
        $locale = ContentLocale::of($request);
        $attribute = $this->commands->write(new ModifyAttributeMessage($id, $input, $behaviour->withSettings(AttributeFormData::settings($request->toArray(), $current->getType())), $locale, $filtering), Attribute::class);

        return new JsonResponse(AttributeFormData::of($attribute, $locale));
    }

    #[Route(self::PATH . '/{id}', name: 'hive_catalog_properties_delete', methods: ['DELETE'])]
    #[RequiresPermission(CatalogAdminKeys::SETUP_SECURITY_CONTEXT, PermissionTypes::DELETE)]
    public function delete(string $id, Request $request): JsonResponse
    {
        $this->commands->send(new RemoveAttributeMessage($id));

        return new JsonResponse(null, Response::HTTP_NO_CONTENT);
    }

    private function kind(Attribute $attribute, string $locale): string
    {
        return $this->types->has($attribute->getType()) ? $this->translator->trans($this->types->get($attribute->getType())->labelKey(), [], 'admin', $locale) : $attribute->getType();
    }
}
