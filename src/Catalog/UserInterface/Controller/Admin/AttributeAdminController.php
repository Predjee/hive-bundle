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
use Symfony\Contracts\Translation\TranslatorInterface;
use Yiggle\Hive\Catalog\Application\Admin\AttributeFormData;
use Yiggle\Hive\Catalog\Application\Admin\CatalogAdminKeys;
use Yiggle\Hive\Catalog\Application\Admin\Message\CreateAttributeMessage;
use Yiggle\Hive\Catalog\Application\Admin\Message\ModifyAttributeMessage;
use Yiggle\Hive\Catalog\Application\Admin\Message\RemoveAttributeMessage;
use Yiggle\Hive\Catalog\Application\AttributeType\AttributeTypeRegistry;
use Yiggle\Hive\Catalog\Domain\Model\Attribute;
use Yiggle\Hive\Catalog\Domain\Repository\AttributeRepositoryInterface;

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
        private readonly CatalogSetupWriter $writer,
        private readonly TranslatorInterface $translator,
    ) {
    }

    #[Route(self::PATH, name: 'hive_catalog_properties_list', methods: ['GET'])]
    public function list(Request $request): JsonResponse
    {
        $this->writer->require(PermissionTypes::VIEW);
        $locale = ContentLocale::of($request);
        $rows = array_map(fn (Attribute $attribute): array => [
            'id' => $attribute->getId(),
            'label' => AdminListResponse::label($attribute->getLabels(), $locale),
            'kind' => $this->kind($attribute, $request->getLocale()),
            'tab' => AdminListResponse::label($attribute->getGroup()->getLabels(), $locale),
            'translatable' => $attribute->isTranslatable(),
            'filterable' => $attribute->isFilterable(),
        ], $this->attributes->all());
        usort($rows, static fn (array $a, array $b): int => strnatcasecmp($a['label'], $b['label']));

        return AdminListResponse::of(CatalogAdminKeys::RESOURCE_KEY_PROPERTIES, $rows, $request);
    }

    #[Route(self::PATH . '/{id}', name: 'hive_catalog_properties_detail', methods: ['GET'])]
    public function detail(string $id, Request $request): JsonResponse
    {
        $this->writer->require(PermissionTypes::VIEW);

        return new JsonResponse(AttributeFormData::of($this->attributes->get($id) ?? throw new NotFoundHttpException(), ContentLocale::of($request)));
    }

    #[Route(self::PATH, name: 'hive_catalog_properties_create', methods: ['POST'])]
    public function create(Request $request): JsonResponse
    {
        $this->writer->require(PermissionTypes::ADD);
        $locale = ContentLocale::of($request);
        $attribute = $this->writer->write(new CreateAttributeMessage(AttributeFormData::message($request->toArray()), $locale), Attribute::class, $request->getLocale());

        return new JsonResponse(AttributeFormData::of($attribute, $locale), Response::HTTP_CREATED);
    }

    #[Route(self::PATH . '/{id}', name: 'hive_catalog_properties_update', methods: ['PUT'])]
    public function update(string $id, Request $request): JsonResponse
    {
        $this->writer->require(PermissionTypes::EDIT);
        $current = $this->attributes->get($id) ?? throw new NotFoundHttpException();
        $locale = ContentLocale::of($request);
        $attribute = $this->writer->write(new ModifyAttributeMessage($id, AttributeFormData::message($request->toArray(), $current->getType()), $locale), Attribute::class, $request->getLocale());

        return new JsonResponse(AttributeFormData::of($attribute, $locale));
    }

    #[Route(self::PATH . '/{id}', name: 'hive_catalog_properties_delete', methods: ['DELETE'])]
    public function delete(string $id, Request $request): JsonResponse
    {
        $this->writer->require(PermissionTypes::DELETE);
        $this->writer->remove(new RemoveAttributeMessage($id), $request->getLocale());

        return new JsonResponse(null, Response::HTTP_NO_CONTENT);
    }

    private function kind(Attribute $attribute, string $locale): string
    {
        return $this->types->has($attribute->getType()) ? $this->translator->trans($this->types->get($attribute->getType())->labelKey(), [], 'admin', $locale) : $attribute->getType();
    }
}
