<?php

declare(strict_types=1);

namespace Yiggle\Hive\Catalog\Domain\Model;

use Doctrine\ORM\Mapping as ORM;

/**
 * A product's search engine texts and its own URL part in one language; without a row it uses its name for both.
 *
 * @internal
 */
#[ORM\Entity]
#[ORM\Table(name: 'hive_catalog_product_seo')]
final class ProductSeo
{
    #[ORM\Embedded(class: SearchAppearance::class, columnPrefix: false)]
    private SearchAppearance $appearance;

    #[ORM\Column(length: Labels::MAX_LENGTH, nullable: true)]
    private ?string $slug = null;

    public function __construct(
        #[ORM\Id]
        #[ORM\ManyToOne(targetEntity: Product::class)]
        #[ORM\JoinColumn(name: 'product_id', nullable: false, onDelete: 'CASCADE')]
        private Product $product,
        #[ORM\Id]
        #[ORM\Column(length: 15)]
        private string $locale,
    ) {
        $this->appearance = SearchAppearance::none();
    }

    /**
     * An empty URL part follows the name again.
     */
    public function describe(SearchAppearance $appearance, ?string $slug): void
    {
        $this->appearance = $appearance;
        $this->slug = $slug === null || trim($slug) === '' ? null : Slug::of($slug);
    }

    public function getProduct(): Product
    {
        return $this->product;
    }

    public function getLocale(): string
    {
        return $this->locale;
    }

    public function getAppearance(): SearchAppearance
    {
        return $this->appearance;
    }

    public function getSlug(): ?string
    {
        return $this->slug;
    }
}
