<?php

declare(strict_types=1);

namespace Yiggle\Hive\Catalog\UserInterface\Controller\Website;

use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Yiggle\Hive\Catalog\Application\Admin\CatalogAdminKeys;
use Yiggle\Hive\Catalog\Application\Website\CategoryPages;
use Yiggle\Hive\Catalog\Application\Website\VisitorFilters;

/**
 * A category's page with its shown products in order, reached through its Sulu route.
 *
 * @internal
 */
final class CategoryPageController extends AbstractController
{
    public const string TEMPLATE = '@YiggleHive/catalog/category.html.twig';

    public function __construct(
        private readonly CategoryPages $pages,
        private readonly CacheReferences $references,
    ) {
    }

    public function __invoke(string $categoryId, Request $request): Response
    {
        $page = $this->pages->page($categoryId, $request->getLocale(), VisitorFilters::fromQuery($request->query->all()), $request->query->getInt('page', 1)) ?? throw new NotFoundHttpException();
        $this->references->add(CatalogAdminKeys::RESOURCE_KEY_CATEGORIES, $categoryId);
        foreach ($page->products as $product) {
            $this->references->add(CatalogAdminKeys::RESOURCE_KEY_PRODUCTS, $product->id());
        }

        return $this->render(self::TEMPLATE, [
            'category' => $page,
        ]);
    }
}
