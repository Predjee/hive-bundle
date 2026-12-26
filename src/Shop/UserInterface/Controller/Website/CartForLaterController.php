<?php

declare(strict_types=1);

namespace Yiggle\Hive\Shop\UserInterface\Controller\Website;

use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Attribute\AsController;
use Symfony\Component\Routing\Attribute\Route;
use Yiggle\Hive\Shared\UserInterface\Http\PageRoute;
use Yiggle\Hive\Shared\UserInterface\Http\SiteOrigin;
use Yiggle\Hive\Shop\Application\Cart\Later\CartLinkInterface;
use Yiggle\Hive\Shop\Application\Cart\Later\CartsForLater;
use Yiggle\Hive\Shop\UserInterface\Website\AskedMailGuard;
use Yiggle\Hive\Shop\UserInterface\Website\CartCookie;
use Yiggle\Hive\Shop\UserInterface\Website\CartUrls;

/**
 * *Mail me this cart*, and the link in that mail. The cart says what came of it.
 *
 * @internal
 */
#[AsController]
final readonly class CartForLaterController
{
    public const string MAIL = 'hive_shop_cart_mail';

    public function __construct(
        private CartsForLater $carts,
        private CartLinkInterface $link,
        private CartCookie $cookie,
        private AskedMailGuard $guard,
        private SiteOrigin $site,
        private CartUrls $urls,
    ) {
    }

    #[Route(CartPageController::PATH . '/mail', name: self::MAIL, requirements: [
        '_locale' => PageRoute::LOCALE,
    ], methods: ['POST'])]
    public function mail(Request $request): RedirectResponse
    {
        $email = trim($request->request->getString('email'));
        $token = $this->cookie->token($request);

        return $this->back($request, match (true) {
            \strlen($email) > 190, filter_var($email, \FILTER_VALIDATE_EMAIL) === false => 'no_address',
            ! $this->guard->allows($request, $email) => CartPageController::BUSY,
            $token !== null && $this->carts->mail($token, $email, $this->site->of($request), $request->getLocale()) => 'mailed',
            default => '',
        });
    }

    #[Route(CartPageController::PATH . '/open/{id}', name: CartLinkInterface::ROUTE, requirements: [
        '_locale' => PageRoute::LOCALE,
        'id' => '[0-9a-f-]{36}',
    ], methods: ['GET'])]
    public function open(Request $request, string $id): RedirectResponse
    {
        $token = $this->cookie->token($request) ?? CartCookie::newToken();
        $opened = $this->link->isOurs($request->getRequestUri()) ? $this->carts->open($id, $token, $request->getLocale()) : null;
        $response = $this->back($request, match ($opened) {
            true => 'opened',
            false => 'opened_some',
            null => 'cart_gone',
        });
        if ($opened !== null) {
            $this->cookie->keep($request, $response, $token);
        }
        $response->headers->set('Referrer-Policy', 'no-referrer');

        return $response;
    }

    private function back(Request $request, string $result): RedirectResponse
    {
        return new RedirectResponse((string) $this->urls->to($request->getLocale(), query: array_filter([
            CartPageController::RESULT => $result,
        ])), Response::HTTP_SEE_OTHER);
    }
}
