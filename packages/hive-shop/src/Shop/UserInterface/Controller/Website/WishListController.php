<?php

declare(strict_types=1);

namespace Yiggle\Hive\Shop\UserInterface\Controller\Website;

use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Attribute\Cache;
use Symfony\Component\Routing\Attribute\Route;
use Yiggle\Hive\Shared\UserInterface\Http\PageRoute;
use Yiggle\Hive\Shop\UserInterface\Website\VisitorWishes;
use Yiggle\Hive\Shop\UserInterface\Website\WishCookie;

/**
 * The visitor's wish list.
 *
 * @internal
 */
#[Cache(public: false, noStore: true)]
final class WishListController extends AbstractController
{
    public const string ROUTE = 'hive_shop_wish_list';

    public const string PATH = '/_hive/{_locale}/wish-list';

    public const string RESULT = 'result';

    public function __construct(
        private readonly VisitorWishes $wishes,
        private readonly WishCookie $cookie,
    ) {
    }

    #[Route(self::PATH, name: self::ROUTE, requirements: [
        '_locale' => PageRoute::LOCALE,
    ], methods: ['GET'])]
    public function __invoke(Request $request): Response
    {
        $this->wishes->isOffered || throw $this->createNotFoundException();
        $wishes = $this->wishes->shown($request, $request->getLocale());
        $response = $this->render('@YiggleHive/shop/wish_list.html.twig', [
            'wishes' => $wishes,
            'result' => $request->query->getString(self::RESULT),
        ]);
        if ($wishes !== [] || $request->cookies->has(WishCookie::COUNT)) {
            $this->cookie->count($request, $response, \count($wishes));
        }

        return $response;
    }
}
