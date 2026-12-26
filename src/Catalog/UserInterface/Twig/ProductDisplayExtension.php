<?php

declare(strict_types=1);

namespace Yiggle\Hive\Catalog\UserInterface\Twig;

use Symfony\Component\DependencyInjection\Attribute\AutowireIterator;
use Twig\Extension\AbstractExtension;
use Twig\Markup;
use Twig\TwigFunction;
use Yiggle\Hive\Catalog\Application\View\ProductDisplayInterface;
use Yiggle\Hive\Catalog\Application\View\ProductOfferInterface;
use Yiggle\Hive\Catalog\Application\View\ProductView;

/**
 * What other slices show with the products, for the catalogue's templates.
 *
 * @internal
 */
final class ProductDisplayExtension extends AbstractExtension
{
    /**
     * @param iterable<ProductDisplayInterface> $displays
     * @param iterable<ProductOfferInterface> $offers
     */
    public function __construct(
        #[AutowireIterator(ProductDisplayInterface::class)]
        private readonly iterable $displays = [],
        #[AutowireIterator(ProductOfferInterface::class)]
        private readonly iterable $offers = [],
    ) {
    }

    #[\Override]
    public function getFunctions(): array
    {
        return [
            new TwigFunction('hive_product_cards', $this->cards(...)),
            new TwigFunction('hive_product_selling', $this->page(...)),
            new TwigFunction('hive_product_offer', $this->offer(...)),
        ];
    }

    /**
     * @param list<ProductView> $products
     *
     * @return array<string, Markup> by product id
     */
    public function cards(array $products): array
    {
        $html = [];
        foreach ($this->displays as $display) {
            foreach ($display->cards($products) as $productId => $card) {
                $html[$productId] = ($html[$productId] ?? '') . $card;
            }
        }

        return array_map(static fn (string $card): Markup => new Markup($card, 'UTF-8'), $html);
    }

    public function page(ProductView $product, ?ProductView $variant = null): Markup
    {
        $html = '';
        foreach ($this->displays as $display) {
            $html .= $display->page($product, $variant);
        }

        return new Markup($html, 'UTF-8');
    }

    /**
     * @return array<string, mixed>
     */
    public function offer(ProductView $product, ProductView $shown): array
    {
        $offer = [];
        foreach ($this->offers as $source) {
            $offer += $source->offer($product, $shown);
        }

        return $offer;
    }
}
