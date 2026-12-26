<?php

declare(strict_types=1);

namespace Yiggle\Hive\Catalog\UserInterface\Controller\Website;

use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Symfony\Component\Routing\Attribute\Route;
use Yiggle\Hive\Catalog\UserInterface\Website\FinderPart;
use Yiggle\Hive\Shared\UserInterface\Http\PageRoute;

/**
 * A finder's next question: only its Turbo frame for the page it is on, or a page of its own without JavaScript.
 *
 * @internal
 */
final class FinderController extends AbstractController
{
    public function __construct(
        private readonly FinderPart $part,
    ) {
    }

    #[Route('/_hive/{_locale}/catalog/finder/{code}', name: 'hive_catalog_finder', requirements: [
        '_locale' => PageRoute::LOCALE,
        'code' => '[a-z0-9_]+',
    ], methods: ['GET'])]
    public function __invoke(string $code, Request $request): Response
    {
        $part = $this->part->of($code, $request->query->all(), $request->getLocale()) ?? throw new NotFoundHttpException();
        $response = $this->render($request->headers->has('Turbo-Frame') ? FinderPart::TEMPLATE : '@YiggleHive/catalog/finder.html.twig', $part);
        // Every answer has an address of its own; only what they lead to is for search engines.
        $response->headers->set('X-Robots-Tag', 'noindex');
        $response->setVary('Turbo-Frame', false);

        return $response;
    }
}
