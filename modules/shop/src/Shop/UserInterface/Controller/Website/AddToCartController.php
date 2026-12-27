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
use Yiggle\Hive\Shop\Application\Cart\WantedItem;
use Yiggle\Hive\Shop\Domain\OwnTexts;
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
        $units = (int) $request->request->getString('units', '1');
        $result = $this->editor->add($token, new WantedItem($request->request->getString('product'), $itemId, $units, self::texts($request->request->all()['text'] ?? '', max(1, $units))), $locale);
        $response = $this->back($locale, $result->value, $itemId);
        $this->cookie->keep($request, $response, $token);

        return $response;
    }

    /**
     * One text is for all of them, as from a page without JavaScript.
     */
    private static function texts(mixed $posted, int $units): OwnTexts
    {
        $texts = array_values(array_filter(\is_array($posted) ? $posted : [$posted], is_string(...)));

        return \count($texts) > 1 ? OwnTexts::each(\array_slice($texts, 0, OwnTexts::MOST)) : OwnTexts::one($texts[0] ?? '', $units);
    }

    private function back(string $locale, string $result, string $itemId = ''): RedirectResponse
    {
        return new RedirectResponse((string) $this->urls->to($locale, query: array_filter([
            CartPageController::RESULT => $result,
            CartPageController::ITEM => $itemId,
        ])), Response::HTTP_SEE_OTHER);
    }
}
