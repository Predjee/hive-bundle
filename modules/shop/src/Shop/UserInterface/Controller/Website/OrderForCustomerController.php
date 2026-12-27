<?php

declare(strict_types=1);

namespace Yiggle\Hive\Shop\UserInterface\Controller\Website;

use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Attribute\AsController;
use Symfony\Component\HttpKernel\Attribute\Cache;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Symfony\Component\Routing\Attribute\Route;
use Yiggle\Hive\Catalog\Application\Admin\CatalogScreens;
use Yiggle\Hive\Shared\UserInterface\Http\PageRoute;
use Yiggle\Hive\Shop\Application\Checkout\CheckoutFormKind;
use Yiggle\Hive\Shop\Application\Price\AssistedBuyerInterface;
use Yiggle\Hive\Shop\Domain\Repository\ShopFormsInterface;
use Yiggle\Hive\Shop\UserInterface\Website\CartCookie;
use Yiggle\Hive\Shop\UserInterface\Website\CartUrls;
use Yiggle\Hive\Submission\Application\Assisted\AssistedEntryInterface;

/**
 * An editor starts here with an empty cart, among all products, and orders as a customer does.
 *
 * @internal
 */
#[AsController]
#[Cache(public: false, noStore: true)]
final readonly class OrderForCustomerController
{
    public const string ROUTE = 'hive_shop_order_for_customer';

    public function __construct(
        private AssistedEntryInterface $entry,
        private ShopFormsInterface $forms,
        private CartCookie $cookie,
        private CartUrls $urls,
        private AssistedBuyerInterface $buyer,
    ) {
    }

    #[Route('/_hive/{_locale}/order-for-customer', name: self::ROUTE, requirements: [
        '_locale' => PageRoute::LOCALE,
    ], methods: ['GET'])]
    public function __invoke(Request $request): \Symfony\Component\HttpFoundation\RedirectResponse
    {
        $formId = $this->forms->idFor(CheckoutFormKind::KEY, $request->getLocale());
        if ($formId === null || $this->entry->editorOf($formId) === null) {
            throw new NotFoundHttpException();
        }

        $this->buyer->choose(null);
        $response = new RedirectResponse((string) $this->urls->to($request->getLocale(), CatalogScreens::PRODUCTS_PAGE), Response::HTTP_SEE_OTHER);
        $this->cookie->keep($request, $response, CartCookie::newToken());
        $this->cookie->count($request, $response, 0);

        return $response;
    }
}
