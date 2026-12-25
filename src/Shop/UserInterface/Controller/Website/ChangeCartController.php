<?php

declare(strict_types=1);

namespace Yiggle\Hive\Shop\UserInterface\Controller\Website;

use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Attribute\AsController;
use Symfony\Component\Routing\Attribute\Route;
use Yiggle\Hive\Shop\Application\Cart\CartEditor;
use Yiggle\Hive\Shop\UserInterface\Website\CartCookie;
use Yiggle\Hive\Shop\UserInterface\Website\CartGuard;
use Yiggle\Hive\Shop\UserInterface\Website\CartUrls;

/**
 * Other numbers in the cart: `units[<item>]`, zero to remove. An empty or unreadable number changes nothing.
 *
 * @internal
 */
#[AsController]
final readonly class ChangeCartController
{
    public const string ROUTE = 'hive_shop_cart_change';

    public function __construct(
        private CartGuard $guard,
        private CartEditor $editor,
        private CartCookie $cookie,
        private CartUrls $urls,
    ) {
    }

    #[Route(CartPageController::PATH, name: self::ROUTE, requirements: [
        '_locale' => CartPageController::LOCALE,
    ], methods: ['POST'])]
    public function __invoke(Request $request): \Symfony\Component\HttpFoundation\RedirectResponse
    {
        $locale = $request->getLocale();
        $token = $this->cookie->token($request);
        if (! $this->guard->allows($request)) {
            return new RedirectResponse((string) $this->urls->to($locale, query: [
                CartPageController::RESULT => CartPageController::BUSY,
            ]), Response::HTTP_SEE_OTHER);
        }
        $response = new RedirectResponse((string) $this->urls->to($locale), Response::HTTP_SEE_OTHER);
        if ($token !== null) {
            $this->editor->change($token, self::units($request), $locale);
            $this->cookie->keep($request, $response, $token);
        }

        return $response;
    }

    /**
     * @return array<string, int>
     */
    private static function units(Request $request): array
    {
        $units = [];
        $posted = $request->request->all()['units'] ?? [];
        foreach (\is_array($posted) ? $posted : [] as $itemId => $number) {
            if (\is_string($number) && preg_match('/^\d{1,9}$/D', $number) === 1) {
                $units[(string) $itemId] = (int) $number;
            }
        }

        return $units;
    }
}
