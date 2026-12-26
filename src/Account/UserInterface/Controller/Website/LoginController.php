<?php

declare(strict_types=1);

namespace Yiggle\Hive\Account\UserInterface\Controller\Website;

use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Attribute\Cache;
use Symfony\Component\Messenger\MessageBusInterface;
use Symfony\Component\Routing\Attribute\Route;
use Yiggle\Hive\Account\Application\Login\AccountKeys;
use Yiggle\Hive\Account\Application\Login\Message\SendLoginLink;
use Yiggle\Hive\Account\Application\Login\ReturnPath;
use Yiggle\Hive\Account\UserInterface\Website\AccountCookie;
use Yiggle\Hive\Account\UserInterface\Website\LoginGuard;
use Yiggle\Hive\Account\UserInterface\Website\LoginSite;
use Yiggle\Hive\Shared\UserInterface\Http\PageRoute;
use Yiggle\Hive\Shared\UserInterface\Http\SameSite;

/**
 * Log in with a link in a mail, and log out.
 *
 * @internal
 */
final class LoginController extends AbstractController
{
    public const string SENT = 'sent';

    public const string BUSY = 'busy';

    public const string INVALID = 'invalid';

    private const int MAX_EMAIL_LENGTH = 254;

    public function __construct(
        private readonly LoginGuard $guard,
        private readonly AccountKeys $keys,
        private readonly AccountCookie $cookie,
        private readonly LoginSite $site,
        private readonly MessageBusInterface $bus,
    ) {
    }

    /**
     * Says the same whether the address is known or not.
     */
    #[Route(AccountPageController::PATH . '/ask', name: 'hive_account_ask', requirements: [
        '_locale' => PageRoute::LOCALE,
    ], methods: ['POST'])]
    public function ask(Request $request): \Symfony\Component\HttpFoundation\RedirectResponse
    {
        SameSite::require($request);
        $email = trim($request->getPayload()->getString('email'));
        if (\strlen($email) > self::MAX_EMAIL_LENGTH || filter_var($email, \FILTER_VALIDATE_EMAIL) === false) {
            return $this->backToLogin($request, self::INVALID);
        }
        if (! $this->guard->allowsVisitor($request)) {
            return $this->backToLogin($request, self::BUSY);
        }
        if ($this->guard->allowsAddress($email)) {
            $this->bus->dispatch(new SendLoginLink($email, $request->getLocale(), $this->site->of($request), self::back($request)));
        }

        return $this->backToLogin($request, self::SENT);
    }

    /**
     * Opening the link only shows a button, so link scanners in mail clients do not use it up.
     */
    #[Cache(public: false, noStore: true)]
    #[Route(AccountPageController::PATH . '/open/{token}', name: 'hive_account_open', requirements: [
        '_locale' => PageRoute::LOCALE,
        'token' => '[0-9a-f]{64}',
    ], methods: ['GET', 'POST'])]
    public function open(Request $request, string $token): Response
    {
        if ($request->isMethod('POST')) {
            SameSite::require($request);
            $visit = $this->keys->enter($token);
            if ($visit !== null) {
                $response = $this->redirect(ReturnPath::of($request->query->getString(ReturnPath::KEY)) ?? $this->generateUrl(AccountPageController::ROUTE, [
                    '_locale' => $request->getLocale(),
                ]), Response::HTTP_SEE_OTHER);
                $this->cookie->keep($request, $response, $visit);

                return $response;
            }
        }
        $response = $this->render('@YiggleHive/account/open.html.twig', [
            'open' => $this->keys->isOpen($token),
            'action' => $request->getUri(),
        ]);
        // The address of this page is the key: it goes to nobody.
        $response->headers->set('Referrer-Policy', 'no-referrer');

        return AccountPageController::personal($response);
    }

    #[Route(AccountPageController::PATH . '/leave', name: 'hive_account_leave', requirements: [
        '_locale' => PageRoute::LOCALE,
    ], methods: ['POST'])]
    public function leave(Request $request): \Symfony\Component\HttpFoundation\RedirectResponse
    {
        SameSite::require($request);
        $token = $this->cookie->token($request);
        $token === null || $this->keys->leave($token);
        $back = self::back($request);
        $response = $back === null ? $this->backToLogin($request) : $this->redirect($back, Response::HTTP_SEE_OTHER);
        $this->cookie->forget($response);

        return $response;
    }

    private function backToLogin(Request $request, ?string $result = null): \Symfony\Component\HttpFoundation\RedirectResponse
    {
        $back = $result === null ? null : self::back($request);

        return $this->redirectToRoute($back === null ? AccountPageController::ROUTE : AccountPartController::ROUTE, array_filter([
            '_locale' => $request->getLocale(),
            'slug' => $back === null ? null : AccountPartController::LOGIN,
            ReturnPath::KEY => $back,
            'result' => $result,
        ]), Response::HTTP_SEE_OTHER);
    }

    /**
     * Set by the form that is part of a page of the site.
     */
    private static function back(Request $request): ?string
    {
        return ReturnPath::of($request->getPayload()->getString(ReturnPath::KEY));
    }
}
