<?php

declare(strict_types=1);

namespace Yiggle\Hive\Shop\UserInterface\Website;

use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\HttpFoundation\Request;
use Yiggle\Hive\Shared\UserInterface\Http\SiteOrigin;
use Yiggle\Hive\Shop\Application\Customer\KnownBuyerInterface;
use Yiggle\Hive\Shop\Domain\Repository\CartRepositoryInterface;

/**
 * Writes down whose cart it is, only where customers are reminded of theirs.
 *
 * @internal
 */
final readonly class RecogniseBuyer
{
    public function __construct(
        private KnownBuyerInterface $buyer,
        private CartRepositoryInterface $carts,
        private SiteOrigin $site,
        #[Autowire(param: 'yiggle_hive.shop.cart_reminder_hours')]
        private int $hours = 0,
    ) {
    }

    public function in(Request $request, ?string $token): void
    {
        $buyer = $this->hours > 0 && $token !== null ? $this->buyer->ids()[0] ?? null : null;
        if ($buyer !== null && $token !== null) {
            $this->carts->recognise($token, $buyer, $request->getLocale(), $this->site->of($request));
        }
    }
}
