<?php

declare(strict_types=1);

namespace Yiggle\Hive\Shop\UserInterface\Controller\Website;

use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Attribute\Cache;
use Symfony\Component\Routing\Attribute\Route;
use Yiggle\Hive\Shared\UserInterface\Http\PageRoute;
use Yiggle\Hive\Shop\Application\Cart\CartReader;
use Yiggle\Hive\Shop\Application\Checkout\CheckoutFormKind;
use Yiggle\Hive\Shop\Application\Delivery\GoodsToSend;
use Yiggle\Hive\Shop\Domain\Repository\ShopFormsInterface;
use Yiggle\Hive\Shop\UserInterface\Website\AroundTheCart;
use Yiggle\Hive\Shop\UserInterface\Website\CartCookie;
use Yiggle\Hive\Shop\UserInterface\Website\RecogniseBuyer;

/**
 * The cart. After a change the visitor comes back here, `result` and `item` saying what came of it.
 *
 * @internal
 */
#[Cache(public: false, noStore: true)]
final class CartPageController extends AbstractController
{
    public const string ROUTE = 'hive_shop_cart';

    public const string PATH = '/_hive/{_locale}/cart';

    public const string RESULT = 'result';

    public const string ITEM = 'item';

    /**
     * The visitor changed the cart too often.
     */
    public const string BUSY = 'busy';

    private const string TEMPLATE = '@YiggleHive/shop/cart.html.twig';

    public function __construct(
        private readonly CartReader $carts,
        private readonly CartCookie $cookie,
        private readonly ShopFormsInterface $checkouts,
        private readonly GoodsToSend $goods,
        private readonly AroundTheCart $around,
        private readonly RecogniseBuyer $buyer,
    ) {
    }

    #[Route(self::PATH, name: self::ROUTE, requirements: [
        '_locale' => PageRoute::LOCALE,
    ], methods: ['GET'])]
    public function __invoke(Request $request): Response
    {
        $token = $this->cookie->token($request);
        $this->buyer->in($request, $token);
        $cart = $this->carts->of($token, $request->getLocale());
        $response = $this->render(self::TEMPLATE, [
            'cart' => $cart,
            ...$this->around->of($cart, $request->getLocale(), $token),
            'checkout' => $this->checkouts->idFor(CheckoutFormKind::KEY, $request->getLocale()) !== null,
            'delivery' => $this->goods->costExtra($request->getLocale()),
            'result' => $request->query->getString(self::RESULT),
            'changed' => array_find($cart->lines, static fn ($line): bool => $line->itemId === $request->query->getString(self::ITEM)),
        ]);
        if ($token !== null) {
            $this->cookie->count($request, $response, $cart->units());
        }

        return $response;
    }
}
