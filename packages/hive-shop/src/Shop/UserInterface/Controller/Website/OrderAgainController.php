<?php

declare(strict_types=1);

namespace Yiggle\Hive\Shop\UserInterface\Controller\Website;

use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Attribute\AsController;
use Symfony\Component\Routing\Attribute\Route;
use Yiggle\Hive\Catalog\Application\Product\ProductDirectoryInterface;
use Yiggle\Hive\Shared\Domain\WholeNumber;
use Yiggle\Hive\Shared\UserInterface\Http\PageRoute;
use Yiggle\Hive\Shop\Application\Cart\AddedToCart;
use Yiggle\Hive\Shop\Application\Cart\CartEditor;
use Yiggle\Hive\Shop\Application\Cart\WantedItem;
use Yiggle\Hive\Shop\Application\Customer\WhatToOrderAgain;
use Yiggle\Hive\Shop\Domain\Model\Cart;
use Yiggle\Hive\Shop\UserInterface\Website\CartCookie;
use Yiggle\Hive\Shop\UserInterface\Website\CartGuard;
use Yiggle\Hive\Shop\UserInterface\Website\CartUrls;

/**
 * Several items in the cart at once, such as those of an earlier order. The browser names them; prices and stock are today's.
 *
 * @internal
 */
#[AsController]
final readonly class OrderAgainController
{
    public const string ALL = 'added_all';

    public const string SOME = 'added_some';

    public function __construct(
        private CartGuard $guard,
        private CartEditor $editor,
        private CartCookie $cookie,
        private CartUrls $urls,
        private ProductDirectoryInterface $products,
    ) {
    }

    #[Route(CartPageController::PATH . '/again', name: WhatToOrderAgain::ROUTE, requirements: [
        '_locale' => PageRoute::LOCALE,
    ], methods: ['POST'])]
    public function __invoke(Request $request): RedirectResponse
    {
        $locale = $request->getLocale();
        if (! $this->guard->allows($request)) {
            return $this->toCart($locale, CartPageController::BUSY);
        }
        $token = $this->cookie->token($request) ?? CartCookie::newToken();
        $isComplete = true;
        foreach (\array_slice($request->request->all('units'), 0, Cart::MAX_LINES, true) as $itemId => $units) {
            $isComplete = $this->add($token, (string) $itemId, WholeNumber::of($units) ?? 1, $locale) && $isComplete;
        }
        $response = $this->toCart($locale, $isComplete ? self::ALL : self::SOME);
        $this->cookie->keep($request, $response, $token);

        return $response;
    }

    private function add(string $token, string $itemId, int $units, string $locale): bool
    {
        $productId = $this->products->productIdOf($itemId);

        return $productId !== null && $this->editor->add($token, new WantedItem($productId, $itemId, $units), $locale) === AddedToCart::Added;
    }

    private function toCart(string $locale, string $result): RedirectResponse
    {
        return new RedirectResponse((string) $this->urls->to($locale, query: [
            CartPageController::RESULT => $result,
        ]), Response::HTTP_SEE_OTHER);
    }
}
