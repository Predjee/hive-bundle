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
use Yiggle\Hive\Shop\Application\Cart\CartReader;
use Yiggle\Hive\Shop\Application\Cart\ChangedTexts;
use Yiggle\Hive\Shop\Domain\OwnTexts;
use Yiggle\Hive\Shop\UserInterface\Website\CartCookie;
use Yiggle\Hive\Shop\UserInterface\Website\CartGuard;
use Yiggle\Hive\Shop\UserInterface\Website\CartUrls;

/**
 * Other numbers in the cart: `units[<item>]`, zero to remove. An empty or unreadable number changes nothing. With
 * `checkout` the visitor goes on to order, unless the cart has something to tell first.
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
        private CartReader $carts,
    ) {
    }

    #[Route(CartPageController::PATH, name: self::ROUTE, requirements: [
        '_locale' => PageRoute::LOCALE,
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
        if ($token === null) {
            return new RedirectResponse((string) $this->urls->to($locale), Response::HTTP_SEE_OTHER);
        }
        $response = new RedirectResponse((string) $this->urls->to($locale, $this->next($request, $token, $locale)), Response::HTTP_SEE_OTHER);
        $this->cookie->keep($request, $response, $token);

        return $response;
    }

    /**
     * @return string the route the visitor goes on to
     */
    private function next(Request $request, string $token, string $locale): string
    {
        $toCheckout = $request->request->has('checkout');
        $posted = $request->request->all()['texts'] ?? [];
        $perText = array_filter(array_map(static fn (mixed $units): array => array_values(self::numbers($units)), \is_array($posted) ? $posted : []));
        $kept = $this->editor->change($token, array_map(static fn (array $units): int => array_sum($units), $perText) + self::numbers($request->request->all()['units'] ?? null), $locale, self::numbers($request->request->all()['seen'] ?? null), $toCheckout, new ChangedTexts(self::texts($request->request->all()['own_texts'] ?? null), $perText));

        return $toCheckout && $kept && $this->carts->of($token, $locale)->isReady() ? CheckoutPageController::ROUTE : CartPageController::ROUTE;
    }

    /**
     * @return array<string, list<string>> one for each unit, by item id
     */
    private static function texts(mixed $posted): array
    {
        $texts = [];
        foreach (array_filter(\is_array($posted) ? $posted : [], is_array(...)) as $itemId => $written) {
            $texts[(string) $itemId] = \array_slice(array_values(array_filter($written, is_string(...))), 0, OwnTexts::MOST);
        }

        return $texts;
    }

    /**
     * @return array<string, int> by what was posted, such as item ids
     */
    private static function numbers(mixed $posted): array
    {
        $units = [];
        foreach (\is_array($posted) ? $posted : [] as $itemId => $number) {
            if (\is_string($number) && preg_match('/^\d{1,9}$/D', $number) === 1) {
                $units[(string) $itemId] = (int) $number;
            }
        }

        return $units;
    }
}
