<?php

declare(strict_types=1);

namespace Yiggle\Hive\Shop\UserInterface\Website;

use Symfony\Component\DependencyInjection\Attribute\AsTaggedItem;
use Twig\Environment;
use Yiggle\Hive\Catalog\Application\View\LinkedProductsInterface;
use Yiggle\Hive\Catalog\Application\View\ProductSectionInterface;
use Yiggle\Hive\Catalog\Application\View\ProductView;
use Yiggle\Hive\Shop\Application\Order\AlsoBought;

/**
 * *Often bought together* on a product's page, without what the editor linked to it already.
 *
 * @internal
 */
#[AsTaggedItem(priority: 30)]
final readonly class AlsoBoughtSection implements ProductSectionInterface
{
    private const int LINKED = 50;

    public function __construct(
        private AlsoBought $bought,
        private LinkedProductsInterface $links,
        private Environment $twig,
    ) {
    }

    #[\Override]
    public function section(ProductView $product): string
    {
        $linked = $product->goesWith() === [] ? [] : $this->links->of($product->goesWith(), $product->locale, self::LINKED);
        $products = $this->bought->with($product, array_map(strval(...), array_keys($linked)));

        return $products === [] ? '' : $this->twig->render('@YiggleHive/shop/_bought_together.html.twig', [
            'products' => $products,
        ]);
    }

    #[\Override]
    public function facts(ProductView $product): array
    {
        return [];
    }
}
