<?php

declare(strict_types=1);

namespace Yiggle\Hive\Shop\UserInterface\Controller\Website;

use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Attribute\AsController;
use Symfony\Component\Routing\Attribute\Route;
use Yiggle\Hive\Shared\UserInterface\Http\PageRoute;
use Yiggle\Hive\Shop\Application\Cart\CartEditor;
use Yiggle\Hive\Shop\UserInterface\Website\CartCookie;
use Yiggle\Hive\Shop\UserInterface\Website\CartGuard;
use Yiggle\Hive\Shop\UserInterface\Website\CartUrls;

/**
 * *Add to cart* on a product's page. The cookie comes with the first product, so a visitor who only looks gets none.
 *
 * @internal
 */
#[AsController]
final readonly class AddToCartController
{
    public const string ROUTE = 'hive_shop_cart_add';

    public function __construct(
        private CartGuard $guard,
        private CartEditor $editor,
        private CartCookie $cookie,
        private CartUrls $urls,
    ) {
    }

    #[Route(CartPageController::PATH . '/add', name: self::ROUTE, requirements: [
        '_locale' => PageRoute::LOCALE,
    ], methods: ['POST'])]
    public function __invoke(Request $request): \Symfony\Component\HttpFoundation\RedirectResponse
    {
        $locale = $request->getLocale();
        if (! $this->guard->allows($request)) {
            return $this->back($locale, CartPageController::BUSY);
        }
        $token = $this->cookie->token($request) ?? CartCookie::newToken();
        $itemId = $request->request->getString('item');
        $result = $this->editor->add($token, $request->request->getString('product'), $itemId, (int) $request->request->getString('units', '1'), $locale);
        $response = $this->back($locale, $result->value, $itemId);
        $this->cookie->keep($request, $response, $token);

        return $response;
    }

    private function back(string $locale, string $result, string $itemId = ''): RedirectResponse
    {
        return new RedirectResponse((string) $this->urls->to($locale, query: array_filter([
            CartPageController::RESULT => $result,
            CartPageController::ITEM => $itemId,
        ])), Response::HTTP_SEE_OTHER);
    }
}
