<?php

declare(strict_types=1);

namespace Yiggle\Hive\Shop\UserInterface\Controller\Website;

use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Attribute\Cache;
use Symfony\Component\Routing\Attribute\Route;
use Yiggle\Hive\Shared\UserInterface\Http\PageRoute;
use Yiggle\Hive\Shared\UserInterface\Http\SiteOrigin;
use Yiggle\Hive\Shop\Application\Stock\StockAlerts;
use Yiggle\Hive\Shop\Domain\Model\StockAlert;
use Yiggle\Hive\Shop\UserInterface\Website\StockAlertGuard;

/**
 * *Mail me when it is back* on the page of a product that is sold out.
 *
 * @internal
 */
#[Cache(public: false, noStore: true)]
final class StockAlertController extends AbstractController
{
    public const string ROUTE = 'hive_shop_stock_alert';

    public function __construct(
        private readonly StockAlerts $alerts,
        private readonly StockAlertGuard $guard,
        private readonly SiteOrigin $site,
    ) {
    }

    #[Route('/_hive/{_locale}/stock-alert', name: self::ROUTE, requirements: [
        '_locale' => PageRoute::LOCALE,
    ], methods: ['POST'])]
    public function __invoke(Request $request): Response
    {
        $asked = [
            'product' => $request->request->getString('product'),
            'item' => $request->request->getString('item'),
            'email' => trim($request->request->getString('email')),
        ];
        $result = $this->result($request, ...$asked);

        return $this->render('@YiggleHive/shop/stock_alert.html.twig', [
            ...$asked,
            'result' => $result,
        ], new Response(null, match ($result) {
            'invalid' => Response::HTTP_UNPROCESSABLE_ENTITY,
            'busy' => Response::HTTP_TOO_MANY_REQUESTS,
            default => Response::HTTP_OK,
        }));
    }

    private function result(Request $request, string $product, string $item, string $email): string
    {
        return match (true) {
            \strlen($email) > StockAlert::EMAIL_LENGTH, filter_var($email, \FILTER_VALIDATE_EMAIL) === false => 'invalid',
            ! $this->guard->allows($request, $email) => 'busy',
            $this->alerts->ask($product, $item, $email, $request->getLocale(), $this->site->of($request)) => 'asked',
            default => 'gone',
        };
    }
}
