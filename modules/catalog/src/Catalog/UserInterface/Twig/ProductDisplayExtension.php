<?php

declare(strict_types=1);

namespace Yiggle\Hive\Catalog\UserInterface\Twig;

use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\DependencyInjection\Attribute\AutowireIterator;
use Twig\Extension\AbstractExtension;
use Twig\Markup;
use Twig\TwigFunction;
use Yiggle\Hive\Catalog\Application\Stock\Availability;
use Yiggle\Hive\Catalog\Application\View\LeadingSectionInterface;
use Yiggle\Hive\Catalog\Application\View\ProductDisplayInterface;
use Yiggle\Hive\Catalog\Application\View\ProductOfferInterface;
use Yiggle\Hive\Catalog\Application\View\ProductSectionInterface;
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
     * @param iterable<ProductSectionInterface> $sections
     */
    public function __construct(
        #[AutowireIterator(ProductDisplayInterface::class)]
        private readonly iterable $displays = [],
        #[AutowireIterator(ProductOfferInterface::class)]
        private readonly iterable $offers = [],
        #[Autowire(param: 'yiggle_hive.catalog.is_sold')]
        private readonly bool $isSold = false,
        #[AutowireIterator(ProductSectionInterface::class)]
        private readonly iterable $sections = [],
        private readonly ?Availability $availability = null,
    ) {
    }

    #[\Override]
    public function getFunctions(): array
    {
        return [
            new TwigFunction('hive_product_cards', $this->cards(...)),
            new TwigFunction('hive_product_selling', $this->page(...)),
            new TwigFunction('hive_product_offer', $this->offer(...)),
            new TwigFunction('hive_product_sections', $this->sections(...)),
            new TwigFunction('hive_product_facts', $this->facts(...)),
            new TwigFunction('hive_sells_products', $this->sells(...)),
            new TwigFunction('hive_product_comes_later', fn (ProductView $product, ProductView $shown): bool => $this->availability?->comesLater($shown->itemId(), $product->id()) ?? false),
        ];
    }

    /**
     * @param array<array-key, ProductView> $products a template may hold them by id; a display gets a plain list
     *
     * @return array<string, Markup> by product id
     */
    public function cards(array $products): array
    {
        $products = array_values($products);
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
     * @param bool|null $leading only those about the product itself, or only the others; null for all
     */
    public function sections(ProductView $product, ?bool $leading = null): Markup
    {
        $html = '';
        foreach ($this->sections as $section) {
            $html .= $leading === null || $leading === $section instanceof LeadingSectionInterface ? $section->section($product) : '';
        }

        return new Markup($html, 'UTF-8');
    }

    /**
     * @return array<string, mixed>
     */
    public function facts(ProductView $product): array
    {
        $facts = [];
        foreach ($this->sections as $section) {
            $facts += $section->facts($product);
        }

        return $facts;
    }

    /**
     * Whether anything sells the products, so that one without an offer is not for sale.
     */
    public function sells(): bool
    {
        return $this->isSold;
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
