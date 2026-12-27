<?php

declare(strict_types=1);

namespace Yiggle\Hive\Shop\UserInterface\Controller\Website;

use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Attribute\AsController;
use Symfony\Component\Routing\Attribute\Route;
use Yiggle\Hive\Shared\UserInterface\Http\PageRoute;
use Yiggle\Hive\Shared\UserInterface\Http\SameSite;
use Yiggle\Hive\Shop\Application\Cart\CartEditor;
use Yiggle\Hive\Shop\Application\Cart\CurrentCartInterface;
use Yiggle\Hive\Shop\UserInterface\Website\AssistedPrices;
use Yiggle\Hive\Shop\UserInterface\Website\CartUrls;

/**
 * An editor who enters an order says whose prices the customer pays.
 *
 * @internal
 */
#[AsController]
final readonly class ChoosePricesController
{
    public function __construct(
        private AssistedPrices $prices,
        private CartUrls $urls,
        private CurrentCartInterface $current,
        private CartEditor $editor,
    ) {
    }

    #[Route('/_hive/{_locale}/cart/prices-of', name: 'hive_shop_cart_prices_of', requirements: [
        '_locale' => PageRoute::LOCALE,
    ], methods: ['POST'])]
    public function __invoke(Request $request): RedirectResponse
    {
        SameSite::require($request);
        $this->prices->choose($request->request->getString('group'));
        $token = $this->current->token();
        if ($token !== null) {
            $this->editor->acceptPrices($token, $request->getLocale());
        }

        return new RedirectResponse((string) $this->urls->to($request->getLocale()), Response::HTTP_SEE_OTHER);
    }
}
