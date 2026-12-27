<?php

declare(strict_types=1);

namespace Yiggle\Hive\Shop\UserInterface\Website;

use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Yiggle\Hive\Shop\Application\Customer\KnownBuyerInterface;
use Yiggle\Hive\Shop\Application\Wish\WishedProduct;
use Yiggle\Hive\Shop\Application\Wish\WishLists;
use Yiggle\Hive\Shop\Domain\Model\Wish;
use Yiggle\Hive\Shop\Domain\Repository\WishRepositoryInterface;

/**
 * The wish list of who is looking: their own once they are known, with what their browser kept before that, else the browser's.
 *
 * @internal
 */
final readonly class VisitorWishes
{
    public function __construct(
        private KnownBuyerInterface $buyer,
        private WishRepositoryInterface $wishes,
        private WishLists $lists,
        private WishCookie $cookie,
        #[Autowire(param: 'yiggle_hive.shop.wish_list')]
        public bool $isOffered = true,
    ) {
    }

    /**
     * @return list<WishedProduct>
     */
    public function shown(Request $request, string $locale): array
    {
        return $this->lists->of($this->owners($request), $locale);
    }

    /**
     * The cookie comes with the first product, so a visitor who only looks gets none.
     *
     * @return string|null what was added
     */
    public function add(Request $request, Response $response, string $productId, string $itemId): ?string
    {
        $token = $this->cookie->token($request) ?? WishCookie::newToken();
        $owners = $this->owners($request);
        $owner = $owners[0] ?? Wish::ofBrowser($token);
        $added = $this->lists->add($owner, $productId, $itemId, $request->getLocale());
        if ($added !== null && $owner === Wish::ofBrowser($token)) {
            $this->cookie->keep($request, $response, $token);
        }

        return $added;
    }

    public function remove(Request $request, string $id): void
    {
        $owners = $this->owners($request);
        if ($owners !== []) {
            $this->wishes->remove($owners, $id);
        }
    }

    /**
     * What was kept in this browser goes on the list of somebody who logged in.
     */
    public function takeAlong(Request $request): void
    {
        if ($this->isOffered && $this->cookie->token($request) !== null) {
            $this->owners($request);
        }
    }

    /**
     * @return list<string>
     */
    private function owners(Request $request): array
    {
        $token = $this->cookie->token($request);
        $buyer = array_map(Wish::ofBuyer(...), $this->buyer->ids());
        if ($buyer === []) {
            return $token === null ? [] : [Wish::ofBrowser($token)];
        }
        if ($token !== null) {
            $this->wishes->move(Wish::ofBrowser($token), $buyer[0]);
        }

        return $buyer;
    }
}
