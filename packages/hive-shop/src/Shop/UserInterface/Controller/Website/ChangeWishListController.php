<?php

declare(strict_types=1);

namespace Yiggle\Hive\Shop\UserInterface\Controller\Website;

use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Attribute\AsController;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Symfony\Component\Routing\Attribute\Route;
use Yiggle\Hive\Shared\UserInterface\Http\PageRoute;
use Yiggle\Hive\Shop\UserInterface\Website\CartGuard;
use Yiggle\Hive\Shop\UserInterface\Website\CartUrls;
use Yiggle\Hive\Shop\UserInterface\Website\VisitorWishes;

/**
 * Puts a product on the visitor's wish list, or takes one off. The list then says what came of it.
 *
 * @internal
 */
#[AsController]
final readonly class ChangeWishListController
{
    public const string ADD = 'hive_shop_wish_list_add';

    public const string REMOVE = 'hive_shop_wish_list_remove';

    public function __construct(
        private CartGuard $guard,
        private VisitorWishes $wishes,
        private CartUrls $urls,
    ) {
    }

    #[Route(WishListController::PATH . '/add', name: self::ADD, requirements: [
        '_locale' => PageRoute::LOCALE,
    ], methods: ['POST'])]
    public function add(Request $request): RedirectResponse
    {
        if (! $this->isAllowed($request)) {
            return $this->back($request, 'busy');
        }
        $response = $this->back($request, '');
        $added = $this->wishes->add($request, $response, $request->request->getString('product'), $request->request->getString('item'));

        return $response->setTargetUrl($this->url($request, $added === null ? 'gone' : 'added'));
    }

    #[Route(WishListController::PATH . '/remove', name: self::REMOVE, requirements: [
        '_locale' => PageRoute::LOCALE,
    ], methods: ['POST'])]
    public function remove(Request $request): RedirectResponse
    {
        if (! $this->isAllowed($request)) {
            return $this->back($request, 'busy');
        }
        $this->wishes->remove($request, $request->request->getString('wish'));

        return $this->back($request, '');
    }

    private function isAllowed(Request $request): bool
    {
        $this->wishes->isOffered || throw new NotFoundHttpException('This shop keeps no wish lists.');

        return $this->guard->allows($request);
    }

    private function back(Request $request, string $result): RedirectResponse
    {
        return new RedirectResponse($this->url($request, $result), Response::HTTP_SEE_OTHER);
    }

    private function url(Request $request, string $result): string
    {
        return (string) $this->urls->to($request->getLocale(), WishListController::ROUTE, array_filter([
            WishListController::RESULT => $result,
        ]));
    }
}
