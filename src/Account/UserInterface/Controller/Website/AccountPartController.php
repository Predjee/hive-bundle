<?php

declare(strict_types=1);

namespace Yiggle\Hive\Account\UserInterface\Controller\Website;

use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Attribute\Cache;
use Symfony\Component\Routing\Attribute\Route;
use Yiggle\Hive\Account\Application\Customer\CurrentCustomerInterface;
use Yiggle\Hive\Account\Application\Login\ReturnPath;
use Yiggle\Hive\Account\Application\Section\AccountSections;
use Yiggle\Hive\Shared\UserInterface\Http\PageRoute;

/**
 * One part of the account, for a page of the site to load in a frame. The page is the same for everybody and can be cached; only this
 * answer is personal.
 *
 * @internal
 */
#[Cache(public: false, noStore: true)]
final class AccountPartController extends AbstractController
{
    public const string ROUTE = 'hive_account_part';

    /**
     * The form to log in, or who is logged in and the button to leave.
     */
    public const string LOGIN = 'login';

    public function __construct(
        private readonly CurrentCustomerInterface $customer,
        private readonly AccountSections $sections,
    ) {
    }

    #[Route(AccountPageController::PATH . '/part/{slug}', name: self::ROUTE, requirements: [
        '_locale' => PageRoute::LOCALE,
        'slug' => AccountPageController::SLUG,
    ], methods: ['GET'])]
    public function __invoke(Request $request, string $slug): Response
    {
        $section = $slug === self::LOGIN ? null : $this->sections->page($slug) ?? throw $this->createNotFoundException();
        $customer = $this->customer->get();

        return AccountPageController::personal($this->render('@YiggleHive/account/part.html.twig', [
            'slug' => $slug,
            'customer' => $customer,
            'page' => $customer === null ? null : $section?->page($customer, $request->getLocale(), null),
            'back' => ReturnPath::of($request->query->getString(ReturnPath::KEY)),
            'result' => $request->query->getString('result'),
        ]));
    }
}
