<?php

declare(strict_types=1);

namespace Yiggle\Hive\Shop\UserInterface\Controller\Website;

use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Attribute\AsController;
use Symfony\Component\Routing\Attribute\Route;
use Yiggle\Hive\Shared\UserInterface\Http\PageRoute;
use Yiggle\Hive\Shop\Application\GiftCard\CartGiftCards;
use Yiggle\Hive\Shop\UserInterface\Website\AskedMailGuard;
use Yiggle\Hive\Shop\UserInterface\Website\CartCookie;
use Yiggle\Hive\Shop\UserInterface\Website\CartUrls;

/**
 * *Pay with a gift card* on the cart.
 *
 * @internal
 */
#[AsController]
final readonly class GiftCardController
{
    public const string ROUTE = 'hive_shop_cart_gift_card';

    public const string CODE = 'gift_card';

    public function __construct(
        private CartGiftCards $cards,
        private CartCookie $cookie,
        private AskedMailGuard $guard,
        private CartUrls $urls,
    ) {
    }

    /**
     * Without a code it takes the card away. Trying codes is limited, and a wrong one says no more than that.
     */
    #[Route(CartPageController::PATH . '/gift-card', name: self::ROUTE, requirements: [
        '_locale' => PageRoute::LOCALE,
    ], methods: ['POST'])]
    public function __invoke(Request $request): RedirectResponse
    {
        $token = $this->cookie->token($request);
        $code = trim($request->request->getString(self::CODE));
        $result = match (true) {
            ! $this->guard->allows($request, $code) => CartPageController::BUSY,
            $token === null => '',
            $code === '' => $this->remove($token),
            default => $this->cards->use($token, $code) ? 'gift_card' : 'no_gift_card',
        };

        return new RedirectResponse((string) $this->urls->to($request->getLocale(), query: array_filter([
            CartPageController::RESULT => $result,
        ])), Response::HTTP_SEE_OTHER);
    }

    private function remove(string $token): string
    {
        $this->cards->remove($token);

        return '';
    }
}
