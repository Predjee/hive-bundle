<?php

declare(strict_types=1);

namespace Yiggle\Hive\Shop\UserInterface\Controller\Website;

use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Attribute\Cache;
use Symfony\Component\Routing\Attribute\Route;
use Yiggle\Hive\Shared\Application\Session\SubmissionFlowSession;
use Yiggle\Hive\Shared\UserInterface\Http\PageRoute;
use Yiggle\Hive\Shop\Application\Cart\CartReader;
use Yiggle\Hive\Shop\Application\Checkout\CheckoutFormKind;
use Yiggle\Hive\Shop\Domain\Repository\ShopFormsInterface;
use Yiggle\Hive\Shop\UserInterface\Website\CartCookie;
use Yiggle\Hive\Shop\UserInterface\Website\CartUrls;
use Yiggle\Hive\Shop\UserInterface\Website\LastOrderPage;
use Yiggle\Hive\Submission\Application\Completion\FormEndedInterface;

/**
 * The checkout form on a page of its own. A cart with something left to tell goes back to the cart, except while the
 * form shows how the last order ended.
 *
 * @internal
 */
#[Cache(public: false, noStore: true)]
final class CheckoutPageController extends AbstractController
{
    public const string ROUTE = 'hive_shop_checkout';

    private const string TEMPLATE = '@YiggleHive/shop/checkout.html.twig';

    public function __construct(
        private readonly ShopFormsInterface $forms,
        private readonly CartReader $carts,
        private readonly FormEndedInterface $completion,
        private readonly CartCookie $cookie,
        private readonly CartUrls $urls,
        private readonly LastOrderPage $lastOrder,
    ) {
    }

    #[Route('/_hive/{_locale}/checkout', name: self::ROUTE, requirements: [
        '_locale' => PageRoute::LOCALE,
    ], methods: ['GET'])]
    public function __invoke(Request $request): Response
    {
        $token = $this->cookie->token($request);
        $formId = $this->forms->idFor(CheckoutFormKind::KEY, $request->getLocale());
        $cart = $this->carts->of($token, $request->getLocale());
        if ($formId !== null && $cart->isReady()) {
            $this->lastOrder->leave($request, $formId);
        }
        if ($formId === null || (! $cart->isReady() && ! $this->completion->hasEnded($formId))) {
            return new RedirectResponse((string) $this->urls->to($request->getLocale()), Response::HTTP_SEE_OTHER);
        }
        $hasEnded = $this->completion->hasEnded($formId);
        $request->attributes->set(SubmissionFlowSession::PERSONAL_PAGE, true);
        $isOrdered = $hasEnded && ! $cart->isReady();
        $show = fn (): Response => $this->render(self::TEMPLATE, [
            'formId' => $formId,
            'ordered' => $isOrdered,
        ]);
        $response = $isOrdered ? $this->lastOrder->shown($request, $formId, $show) : $show();
        if ($token !== null) {
            $this->cookie->count($request, $response, $cart->units());
            $this->cookie->shopIn($request, $response, $request->getLocale());
        }

        return $response;
    }
}
