<?php

declare(strict_types=1);

namespace Yiggle\Hive\Submission\UserInterface\Controller\Website;

use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Attribute\AsController;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Symfony\Component\Routing\Attribute\Route;
use Yiggle\Hive\Form\Application\Brand\FormStylesheet;
use Yiggle\Hive\Form\Domain\Repository\FormRepositoryInterface;

/**
 * The brand of one form as a stylesheet from the site's own origin, so it works under `style-src 'self'`. The page
 * links it with the brand's version: that address never changes content and is cached for a year; any other version
 * gets the brand as it is now and is not kept.
 *
 * @internal
 */
#[AsController]
final readonly class BrandStylesheetController
{
    public const string ROUTE = 'hive_brand_stylesheet';

    public const string VERSION = 'v';

    private const int A_YEAR = 31_536_000;

    public function __construct(
        private FormRepositoryInterface $forms,
        private FormStylesheet $stylesheet,
    ) {
    }

    #[Route('/_hive/brand/{id}.css', name: self::ROUTE, requirements: [
        'id' => '[A-Za-z0-9_-]+',
    ], methods: ['GET'])]
    public function __invoke(Request $request, string $id): Response
    {
        $form = $this->forms->findByUuid($id) ?? throw new NotFoundHttpException();
        $brand = $this->stylesheet->of($form);

        $response = new Response($brand['css'] ?? '', Response::HTTP_OK, [
            'Content-Type' => 'text/css; charset=UTF-8',
            'X-Content-Type-Options' => 'nosniff',
        ]);
        if ($brand !== null && $request->query->get(self::VERSION) === $brand['version']) {
            $response->setPublic();
            $response->setMaxAge(self::A_YEAR);
            $response->setImmutable();

            return $response;
        }
        $response->setPublic();
        $response->setMaxAge(0);
        $response->headers->addCacheControlDirective('must-revalidate');

        return $response;
    }
}
