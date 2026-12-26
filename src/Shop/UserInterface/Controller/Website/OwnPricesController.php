<?php

declare(strict_types=1);

namespace Yiggle\Hive\Shop\UserInterface\Controller\Website;

use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpKernel\Attribute\AsController;
use Symfony\Component\HttpKernel\Attribute\Cache;
use Symfony\Component\Routing\Attribute\Route;
use Yiggle\Hive\Shared\UserInterface\Http\PageRoute;
use Yiggle\Hive\Shop\UserInterface\Website\OwnPrices;
use Yiggle\Hive\Shop\UserInterface\Website\PriceQuestion;

/**
 * What this visitor pays for the products on a page that is the same for everybody.
 *
 * @internal
 */
#[AsController]
#[Cache(public: false, noStore: true)]
final readonly class OwnPricesController
{
    public const string ROUTE = 'hive_shop_own_prices';

    /**
     * As many as the browser asks for at once.
     */
    public const int MAX = 60;

    public function __construct(
        private OwnPrices $prices,
    ) {
    }

    #[Route('/_hive/{_locale}/own-prices', name: self::ROUTE, requirements: [
        '_locale' => PageRoute::LOCALE,
    ], methods: ['GET'])]
    public function __invoke(Request $request): JsonResponse
    {
        $asked = $request->query->all()['of'] ?? [];
        $questions = \is_array($asked) ? array_filter(array_map(PriceQuestion::read(...), \array_slice(array_values($asked), 0, self::MAX))) : [];

        return new JsonResponse((object) $this->prices->of(array_values($questions), $request->getLocale()));
    }
}
