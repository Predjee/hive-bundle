<?php

declare(strict_types=1);

namespace Yiggle\Hive\Catalog\UserInterface\Controller\Website;

use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Yiggle\Hive\Catalog\Application\Website\CatalogSearchPages;
use Yiggle\Hive\Catalog\Application\Website\VisitorFilters;
use Yiggle\Hive\Shared\UserInterface\Http\PageRoute;

/**
 * The product search, `?q=` with the same filters as a category page. The address names the language; the one without
 * it answers in the site's default language.
 *
 * @internal
 */
final class SearchPageController extends AbstractController
{
    public const string TEMPLATE = '@YiggleHive/catalog/search.html.twig';

    public function __construct(
        private readonly CatalogSearchPages $pages,
    ) {
    }

    #[Route('/_hive/catalog/search', name: 'hive_catalog_search', methods: ['GET'])]
    #[Route('/_hive/{_locale}/catalog/search', name: 'hive_catalog_search_in', requirements: [
        '_locale' => PageRoute::LOCALE,
    ], methods: ['GET'])]
    public function __invoke(Request $request): Response
    {
        $text = mb_substr(trim($request->query->getString('q')), 0, 200);

        return $this->render(self::TEMPLATE, [
            'search' => $this->pages->page($text, $request->getLocale(), VisitorFilters::fromQuery($request->query->all()), $request->query->getInt('page', 1)),
        ]);
    }
}
