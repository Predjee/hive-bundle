<?php

declare(strict_types=1);

namespace Yiggle\Hive\Catalog\UserInterface\Controller\Admin;

use Sulu\Component\Security\Authorization\PermissionTypes;
use Sulu\Component\Security\Authorization\SecurityCheckerInterface;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Attribute\AsController;
use Symfony\Component\Routing\Attribute\Route;
use Yiggle\Hive\Catalog\Application\Admin\CatalogAdminKeys;
use Yiggle\Hive\Catalog\Application\Admin\Message\OfferChoiceMessage;
use Yiggle\Hive\Catalog\Application\AttributeType\AttributeTypeRegistry;
use Yiggle\Hive\Catalog\Domain\Model\AttributeOption;
use Yiggle\Hive\Shared\Application\Admin\Security\RequiresPermission;
use Yiggle\Hive\Shared\UserInterface\Admin\AdminCommands;
use Yiggle\Hive\Shared\UserInterface\Admin\ContentLocale;

/**
 * What a choice field on a product creates where it is chosen: a choice of a property, and which records the editor
 * may create at all, so a field only offers *New …* where it will work.
 *
 * @internal
 */
#[AsController]
final readonly class CatalogChoiceAdminController
{
    public function __construct(
        private AdminCommands $commands,
        private SecurityCheckerInterface $security,
        private AttributeTypeRegistry $kinds,
    ) {
    }

    #[Route('/admin/api/hive/catalog/properties/{id}/choices', name: 'hive_catalog_property_choices_offer', methods: ['POST'])]
    #[RequiresPermission(CatalogAdminKeys::SETUP_SECURITY_CONTEXT, PermissionTypes::EDIT)]
    public function offer(string $id, Request $request): JsonResponse
    {
        $locale = ContentLocale::of($request);
        $choice = $this->commands->write(new OfferChoiceMessage($id, trim((string) ($request->toArray()['label'] ?? '')), $locale), AttributeOption::class);

        return new JsonResponse([
            'value' => $choice->getId(),
            'label' => $choice->getLabels()->in($locale) ?? $choice->getLabels()->first(),
        ], Response::HTTP_CREATED);
    }

    /**
     * The kinds a new property can have, with their labels' translation keys, for making one where it is chosen.
     */
    #[Route('/admin/api/hive/catalog/property-kinds', name: 'hive_catalog_property_kinds', methods: ['GET'])]
    #[RequiresPermission(CatalogAdminKeys::SETUP_SECURITY_CONTEXT, PermissionTypes::VIEW)]
    public function kinds(): JsonResponse
    {
        $kinds = [];
        foreach ($this->kinds->all() as $key => $kind) {
            $kinds[] = [
                'value' => $key,
                'labelKey' => $kind->labelKey(),
            ];
        }

        return new JsonResponse($kinds);
    }

    #[Route('/admin/api/hive/catalog/create-rights', name: 'hive_catalog_create_rights', methods: ['GET'])]
    #[RequiresPermission(CatalogAdminKeys::PRODUCTS_SECURITY_CONTEXT, PermissionTypes::VIEW)]
    public function rights(): JsonResponse
    {
        return new JsonResponse([
            'categories' => $this->security->hasPermission(CatalogAdminKeys::CATEGORIES_SECURITY_CONTEXT, PermissionTypes::ADD),
            'productTypes' => $this->security->hasPermission(CatalogAdminKeys::SETUP_SECURITY_CONTEXT, PermissionTypes::ADD),
            'choices' => $this->security->hasPermission(CatalogAdminKeys::SETUP_SECURITY_CONTEXT, PermissionTypes::EDIT),
            'properties' => $this->security->hasPermission(CatalogAdminKeys::SETUP_SECURITY_CONTEXT, PermissionTypes::ADD),
        ]);
    }
}
