<?php

declare(strict_types=1);

namespace Yiggle\Hive\Catalog\UserInterface\Controller\Website;

use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Attribute\AsController;
use Symfony\Component\Routing\Attribute\Route;
use Yiggle\Hive\Catalog\Application\Website\CatalogStylesheet;

/**
 * The house style of the catalogue's pages. Asked for with its version, it is kept for a year; a change of the house
 * style gives a new version.
 *
 * @internal
 */
#[AsController]
final readonly class CatalogStylesheetController
{
    public const string ROUTE = 'hive_catalog_stylesheet';

    public const string VERSION = 'v';

    private const int A_YEAR = 31_536_000;

    public function __construct(
        private CatalogStylesheet $stylesheet,
    ) {
    }

    #[Route('/_hive/catalog/brand.css', name: self::ROUTE, methods: ['GET'])]
    public function __invoke(Request $request): Response
    {
        $brand = $this->stylesheet->current();
        $response = new Response($brand['css'] ?? '', Response::HTTP_OK, [
            'Content-Type' => 'text/css; charset=UTF-8',
            'X-Content-Type-Options' => 'nosniff',
        ]);
        $response->setPublic();
        if ($brand !== null && $request->query->get(self::VERSION) === $brand['version']) {
            $response->setMaxAge(self::A_YEAR);
            $response->setImmutable();

            return $response;
        }
        $response->setMaxAge(0);
        $response->headers->addCacheControlDirective('must-revalidate');

        return $response;
    }
}
