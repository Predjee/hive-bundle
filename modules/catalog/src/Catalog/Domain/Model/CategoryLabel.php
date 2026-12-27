<?php

declare(strict_types=1);

namespace Yiggle\Hive\Catalog\Domain\Model;

use Doctrine\ORM\Mapping as ORM;

/**
 * A category's name and URL part in one locale.
 *
 * @internal
 */
#[ORM\Entity]
#[ORM\Table(name: 'hive_catalog_category_translations')]
#[ORM\Index(name: 'hive_catalog_category_slug', columns: ['locale', 'slug'])]
final class CategoryLabel implements LabelRow
{
    #[ORM\Embedded(class: SearchAppearance::class, columnPrefix: false)]
    private SearchAppearance $appearance;

    public function __construct(
        #[ORM\Id]
        #[ORM\ManyToOne(targetEntity: Category::class, inversedBy: 'labels')]
        #[ORM\JoinColumn(name: 'category_id', nullable: false, onDelete: 'CASCADE')]
        private Category $category,
        #[ORM\Id]
        #[ORM\Column(length: 15)]
        private string $locale,
        #[ORM\Column(name: 'name', length: Labels::MAX_LENGTH)]
        private string $label,
        #[ORM\Column(length: Labels::MAX_LENGTH)]
        private string $slug,
    ) {
        $this->appearance = SearchAppearance::none();
    }

    public function describe(SearchAppearance $appearance): void
    {
        $this->appearance = $appearance;
    }

    public function getAppearance(): SearchAppearance
    {
        return $this->appearance;
    }

    #[\Override]
    public function getLocale(): string
    {
        return $this->locale;
    }

    #[\Override]
    public function getLabel(): string
    {
        return $this->label;
    }

    #[\Override]
    public function rewrite(string $label): void
    {
        $this->label = $label;
    }

    public function reslug(string $slug): void
    {
        $this->slug = $slug;
    }

    public function getSlug(): string
    {
        return $this->slug;
    }

    public function getCategory(): Category
    {
        return $this->category;
    }
}
