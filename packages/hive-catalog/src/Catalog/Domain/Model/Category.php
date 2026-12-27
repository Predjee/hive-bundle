<?php

declare(strict_types=1);

namespace Yiggle\Hive\Catalog\Domain\Model;

use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Uid\Uuid;

/**
 * A node of the catalogue's tree. Its path lists its ancestors' ids and its own, `/a/b/c/`, so a subtree is found
 * with one prefix and a category is never moved under itself.
 *
 * @internal
 */
#[ORM\Entity]
#[ORM\Table(name: 'hive_catalog_categories')]
#[ORM\Index(name: 'hive_catalog_category_path', columns: ['path'])]
#[ORM\UniqueConstraint(name: 'hive_catalog_category_external', columns: ['external_id'])]
final class Category
{
    /**
     * Six ids fit the path column.
     */
    public const int MAX_DEPTH = 6;

    #[ORM\Id]
    #[ORM\Column(length: 36)]
    private string $id;

    #[ORM\Column(length: 255)]
    private string $path;

    #[ORM\Column(type: Types::SMALLINT)]
    private int $depth;

    #[ORM\Column(type: Types::INTEGER)]
    private int $position = 0;

    #[ORM\Column(name: 'external_id', length: 255, nullable: true)]
    private ?string $externalId = null;

    /**
     * @var list<string>|null property codes, null for every filter its products have
     */
    #[ORM\Column(type: Types::JSON, nullable: true)]
    private ?array $filters = null;

    /**
     * @var Collection<int, CategoryLabel>
     */
    #[ORM\OneToMany(targetEntity: CategoryLabel::class, mappedBy: 'category', cascade: ['persist'], orphanRemoval: true)]
    private Collection $labels;

    private function __construct(
        #[ORM\ManyToOne(targetEntity: self::class)]
        #[ORM\JoinColumn(name: 'parent_id', nullable: true, onDelete: 'RESTRICT')]
        private ?self $parent,
        ?string $id,
    ) {
        $this->id = $id ?? Uuid::v7()->toRfc4122();
        $this->labels = new ArrayCollection();
        $this->path = ($parent === null ? '/' : $parent->path) . $this->id . '/';
        $this->depth = $parent === null ? 0 : $parent->depth + 1;
        $this->guardDepth($this->depth);
    }

    /**
     * @throws CatalogRuleViolation
     */
    public function guardDepth(int $depth): void
    {
        if ($depth >= self::MAX_DEPTH) {
            throw CatalogRuleViolation::because('yiggle_hive.catalog.error.category_too_deep', [
                '{max}' => self::MAX_DEPTH,
            ]);
        }
    }

    /**
     * @param array<string, string> $slugs locale => URL part; a locale without one takes it from its name
     *
     * @throws CatalogRuleViolation
     */
    public static function create(?self $parent, Labels $names, array $slugs = [], ?string $id = null): self
    {
        $category = new self($parent, $id);
        $category->rename($names, $slugs);

        return $category;
    }

    /**
     * @param array<string, string> $slugs
     *
     * @throws CatalogRuleViolation
     */
    public function rename(Labels $names, array $slugs = []): void
    {
        if ($names->all() === []) {
            throw CatalogRuleViolation::because('yiggle_hive.catalog.error.label_required');
        }
        LabelRows::sync($this->labels, $names, fn (string $locale, string $name): CategoryLabel => new CategoryLabel($this, $locale, $name, Slug::of($name)));
        foreach ($this->labels as $row) {
            $slug = trim($slugs[$row->getLocale()] ?? '');
            if ($slug !== '') {
                $row->reslug(Slug::of($slug));
            }
        }
    }

    /**
     * Moves the category, and so its subtree, under another parent; the repository rewrites the paths below it.
     *
     * @return string the old path, the prefix of the subtree to rewrite
     *
     * @throws CatalogRuleViolation
     */
    public function moveUnder(?self $parent): string
    {
        if ($parent !== null && str_starts_with($parent->path, $this->path)) {
            throw CatalogRuleViolation::because('yiggle_hive.catalog.error.category_under_itself');
        }
        $old = $this->path;
        $this->parent = $parent;
        $this->path = ($parent === null ? '/' : $parent->path) . $this->id . '/';
        $this->depth = $parent === null ? 0 : $parent->depth + 1;
        $this->guardDepth($this->depth);

        return $old;
    }

    public function moveTo(int $position): void
    {
        $this->position = max(0, $position);
    }

    public function identifyExternally(?string $externalId): void
    {
        $this->externalId = ExternalId::normalise($externalId);
    }

    public function getId(): string
    {
        return $this->id;
    }

    public function getParent(): ?self
    {
        return $this->parent;
    }

    public function getPath(): string
    {
        return $this->path;
    }

    public function getDepth(): int
    {
        return $this->depth;
    }

    public function getPosition(): int
    {
        return $this->position;
    }

    public function getExternalId(): ?string
    {
        return $this->externalId;
    }

    /**
     * In a language the category is named in; another language is refused, as it has no page there.
     *
     * @throws CatalogRuleViolation
     */
    public function describeForSearch(string $locale, SearchAppearance $appearance): void
    {
        $row = array_find($this->labels->toArray(), static fn (CategoryLabel $row): bool => $row->getLocale() === $locale) ?? throw CatalogRuleViolation::because('yiggle_hive.catalog.error.label_required');
        $row->describe($appearance);
    }

    public function searchAppearanceIn(string $locale): SearchAppearance
    {
        return array_find($this->labels->toArray(), static fn (CategoryLabel $row): bool => $row->getLocale() === $locale)?->getAppearance() ?? SearchAppearance::none();
    }

    public function getNames(): Labels
    {
        return LabelRows::labels($this->labels);
    }

    /**
     * @return array<string, string> locale => URL part
     */
    public function getSlugs(): array
    {
        $slugs = [];
        foreach ($this->labels as $row) {
            $slugs[$row->getLocale()] = $row->getSlug();
        }

        return $slugs;
    }

    /**
     * The filters its page offers, in the catalogue's order; none chosen is every filter its products have.
     *
     * @param list<string> $codes
     */
    public function offerFilters(array $codes): void
    {
        $codes = array_values(array_unique(array_filter($codes, static fn (string $code): bool => $code !== '')));
        $this->filters = $codes === [] ? null : $codes;
    }

    /**
     * @return list<string>|null null for every filter its products have
     */
    public function getFilters(): ?array
    {
        return $this->filters;
    }
}
