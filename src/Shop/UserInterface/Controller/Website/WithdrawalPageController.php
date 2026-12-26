<?php

declare(strict_types=1);

namespace Yiggle\Hive\Shop\UserInterface\Controller\Website;

use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Attribute\Cache;
use Symfony\Component\Routing\Attribute\Route;
use Yiggle\Hive\Shared\UserInterface\Http\PageRoute;
use Yiggle\Hive\Shop\Application\Withdrawal\WithdrawalFormKind;
use Yiggle\Hive\Shop\Application\Withdrawal\WithdrawalMailContext;
use Yiggle\Hive\Shop\Domain\Repository\ShopFormsInterface;

/**
 * The page a customer withdraws from a purchase on, with the online form of the kind `withdrawal` in their language.
 *
 * @internal
 */
#[Cache(public: false, noStore: true)]
final class WithdrawalPageController extends AbstractController
{
    private const string TEMPLATE = '@YiggleHive/shop/withdrawal.html.twig';

    public function __construct(
        private readonly ShopFormsInterface $forms,
    ) {
    }

    #[Route('/_hive/{_locale}/withdraw', name: WithdrawalMailContext::ROUTE, requirements: [
        '_locale' => PageRoute::LOCALE,
    ], methods: ['GET'])]
    public function __invoke(Request $request): Response
    {
        return $this->render(self::TEMPLATE, [
            'formId' => $this->forms->idFor(WithdrawalFormKind::KEY, $request->getLocale()) ?? throw $this->createNotFoundException(),
        ]);
    }
}
