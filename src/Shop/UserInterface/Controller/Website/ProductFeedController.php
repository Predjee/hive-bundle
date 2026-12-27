<?php

declare(strict_types=1);

namespace Yiggle\Hive\Shop\UserInterface\Controller\Website;

use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Attribute\AsController;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Contracts\Cache\CacheInterface;
use Symfony\Contracts\Cache\ItemInterface;
use Yiggle\Hive\Shared\UserInterface\Http\PageRoute;
use Yiggle\Hive\Shared\UserInterface\Http\SiteOrigin;
use Yiggle\Hive\Shop\Application\ProductFeed\ProductFeed;
use Yiggle\Hive\Shop\UserInterface\Website\FeedXml;

/**
 * The product feed of a site in one language: only what everybody can see on it. Made at most once an hour, however often it is asked.
 *
 * @internal
 */
#[AsController]
final readonly class ProductFeedController
{
    private const int SECONDS = 3600;

    public function __construct(
        private ProductFeed $feed,
        private FeedXml $xml,
        private SiteOrigin $site,
        #[Autowire(service: 'cache.app')]
        private CacheInterface $cache,
        #[Autowire(param: 'yiggle_hive.shop.product_feed')]
        private bool $isOn = true,
    ) {
    }

    #[Route('/_hive/{_locale}/products.xml', name: 'hive_shop_product_feed', requirements: [
        '_locale' => PageRoute::LOCALE,
    ], methods: ['GET'])]
    public function __invoke(Request $request): Response
    {
        $this->isOn || throw new NotFoundHttpException();
        $site = $this->site->of($request);
        $locale = $request->getLocale();
        $xml = $this->cache->get('yiggle_hive_product_feed_' . hash('xxh128', $site . ' ' . $locale), function (ItemInterface $item) use ($site, $locale): string {
            $item->expiresAfter(self::SECONDS);

            return $this->xml->of($this->feed->items($locale, $site), (string) parse_url($site, \PHP_URL_HOST), $site);
        });

        return new Response($xml, Response::HTTP_OK, [
            'Content-Type' => 'application/xml; charset=UTF-8',
            'X-Robots-Tag' => 'noindex',
        ]);
    }
}
