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
use Yiggle\Hive\Catalog\Application\Admin\Input\CategoryFiltersInput;
use Yiggle\Hive\Catalog\Application\Admin\Input\CategoryInput;
use Yiggle\Hive\Catalog\Application\Admin\Input\CategorySeoInput;
use Yiggle\Hive\Catalog\Application\Admin\Message\CreateCategoryMessage;
use Yiggle\Hive\Catalog\Application\Admin\Message\ModifyCategoryMessage;
use Yiggle\Hive\Catalog\Application\Admin\Message\MoveCategoryMessage;
use Yiggle\Hive\Catalog\Application\Admin\Message\RemoveCategoryMessage;
use Yiggle\Hive\Catalog\Application\Category\Placements;
use Yiggle\Hive\Catalog\Domain\Model\Category;
use Yiggle\Hive\Catalog\Domain\Repository\CategoryRepositoryInterface;
use Yiggle\Hive\Shared\Application\Admin\Security\RequiresPermission;
use Yiggle\Hive\Shared\UserInterface\Admin\AdminCommands;
use Yiggle\Hive\Shared\UserInterface\Admin\ContentLocale;
use Yiggle\Hive\Shared\UserInterface\Admin\ListAnswer;
use Yiggle\Hive\Shared\UserInterface\Admin\ListQuery;

/**
 * The category tree as Sulu's tree list reads it, and one category with its products in order.
 *
 * @internal
 */
final class CategoryAdminController extends AbstractController
{
    private const string PATH = '/admin/api/hive/catalog/categories';

    private const string CONTEXT = CatalogAdminKeys::CATEGORIES_SECURITY_CONTEXT;

    public function __construct(
        private readonly CategoryRepositoryInterface $categories,
        private readonly Placements $placements,
        private readonly CategoryTree $tree,
        private readonly CategoryOutline $outline,
        private readonly AdminCommands $commands,
    ) {
    }

    #[Route(self::PATH, name: 'hive_catalog_categories_list', methods: ['GET'])]
    #[RequiresPermission(self::CONTEXT, PermissionTypes::VIEW)]
    public function list(#[MapQueryString] ListQuery $list, Request $request): JsonResponse
    {
        if ($request->query->getBoolean('outline')) {
            $rows = $this->outline->rows($this->categories->all(), ContentLocale::of($request), (string) $list->search());

            return ListAnswer::whole(CatalogAdminKeys::RESOURCE_KEY_CATEGORIES, $rows);
        }
        $ids = $list->ids();
        $rows = $ids !== null ? $this->tree->chosen($this->categories->all(), ContentLocale::of($request), $ids) : $this->tree->rows(
            $this->categories->all(),
            ContentLocale::of($request),
            $request->query->getString('parentId') ?: null,
            array_filter(explode(',', $request->query->getString('expandedIds'))),
        );

        return ListAnswer::whole(CatalogAdminKeys::RESOURCE_KEY_CATEGORIES, $rows);
    }

    #[Route(self::PATH . '/{id}', name: 'hive_catalog_categories_detail', methods: ['GET'])]
    #[RequiresPermission(self::CONTEXT, PermissionTypes::VIEW)]
    public function detail(string $id, Request $request): JsonResponse
    {

        return new JsonResponse($this->data($this->categories->get($id) ?? throw new NotFoundHttpException(), ContentLocale::of($request)));
    }

    #[Route(self::PATH, name: 'hive_catalog_categories_create', methods: ['POST'])]
    #[RequiresPermission(self::CONTEXT, PermissionTypes::ADD)]
    public function create(#[MapRequestPayload] CategoryInput $input, #[MapRequestPayload] CategoryFiltersInput $filters, #[MapRequestPayload] CategorySeoInput $seo, Request $request): JsonResponse
    {
        $locale = ContentLocale::of($request);
        $category = $this->commands->write(new CreateCategoryMessage($input, $locale, $request->query->getString('parentId') ?: null, $filters, $seo), Category::class);

        return new JsonResponse($this->data($category, $locale), Response::HTTP_CREATED);
    }

    #[Route(self::PATH . '/{id}', name: 'hive_catalog_categories_update', methods: ['PUT'])]
    #[RequiresPermission(self::CONTEXT, PermissionTypes::EDIT)]
    public function update(string $id, #[MapRequestPayload] CategoryInput $input, #[MapRequestPayload] CategoryFiltersInput $filters, #[MapRequestPayload] CategorySeoInput $seo, Request $request): JsonResponse
    {
        $locale = ContentLocale::of($request);
        $category = $this->commands->write(new ModifyCategoryMessage($id, $input, $locale, $filters, $seo), Category::class);

        return new JsonResponse($this->data($category, $locale));
    }

    /**
     * Sulu's move action, `?action=move&destination=<parent id or root>`.
     */
    #[Route(self::PATH . '/{id}', name: 'hive_catalog_categories_move', methods: ['POST'])]
    #[RequiresPermission(self::CONTEXT, PermissionTypes::EDIT)]
    public function move(string $id, Request $request): JsonResponse
    {
        $locale = ContentLocale::of($request);
        $destination = $request->query->getString('destination');
        $category = $this->commands->write(new MoveCategoryMessage($id, $destination === 'root' || $destination === '' ? null : $destination, $locale), Category::class);

        return new JsonResponse($this->data($category, $locale));
    }

    #[Route(self::PATH . '/{id}', name: 'hive_catalog_categories_delete', methods: ['DELETE'])]
    #[RequiresPermission(self::CONTEXT, PermissionTypes::DELETE)]
    public function delete(string $id, Request $request): JsonResponse
    {
        $this->commands->send(new RemoveCategoryMessage($id));

        return new JsonResponse(null, Response::HTTP_NO_CONTENT);
    }

    /**
     * @return array<string, mixed>
     */
    private function data(Category $category, string $locale): array
    {
        return [
            'id' => $category->getId(),
            'name' => $category->getNames()->in($locale),
            'slug' => $category->getSlugs()[$locale] ?? null,
            'seoTitle' => $category->searchAppearanceIn($locale)->title,
            'seoDescription' => $category->searchAppearanceIn($locale)->description,
            'seoNoIndex' => $category->searchAppearanceIn($locale)->noIndex,
            'seoHideInSitemap' => $category->searchAppearanceIn($locale)->hideInSitemap,
            'parent' => $category->getParent()?->getId(),
            'position' => $category->getPosition(),
            'externalId' => $category->getExternalId(),
            'products' => $this->placements->productsIn($category),
            'filters' => $category->getFilters() ?? [],
        ];
    }
}
