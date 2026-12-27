<?php

declare(strict_types=1);

namespace Yiggle\Hive\Catalog\Application\View;

use Yiggle\Hive\Catalog\Domain\AttributeType\PresentedValue;
use Yiggle\Hive\Catalog\Domain\Model\AttributeRole;
use Yiggle\Hive\Catalog\Domain\Model\CompletenessScore;
use Yiggle\Hive\Shared\Domain\Joined;

/**
 * A product or one of its variants, resolved for one locale: each value by its property's mode and, where it is
 * missing, from the next locale of the site. Templates and the frontend read this, never value rows.
 *
 * @api
 */
final readonly class ProductView
{
    private const string DESCRIPTION = 'description';

    /**
     * The kind of property that links other products.
     */
    public const string LINKED = 'product';

    /**
     * @param array<string, ViewedValue>    $values   by property code, in the product type's order
     * @param list<ProductView>             $variants  a product's variants; a variant has none
     */
    public function __construct(
        public ProductIdentity $identity,
        public string $locale,
        public CompletenessScore $completeness,
        private array $values,
        public array $variants = [],
        public ProductListing $listing = new ProductListing(),
    ) {
    }

    public function id(): string
    {
        return $this->identity->productId;
    }

    /**
     * What is priced, counted and ordered: the variant, or the product itself.
     */
    public function itemId(): string
    {
        return $this->identity->variantId ?? $this->identity->productId;
    }

    /**
     * What is sold of a product: its variants on the website, or itself when it has none.
     *
     * @return list<self>
     */
    public function items(): array
    {
        return $this->identity->axes === [] || $this->identity->variantId !== null ? [$this] : $this->shownVariants();
    }

    public function sku(): ?string
    {
        return $this->identity->sku;
    }

    public function isEnabled(): bool
    {
        return $this->identity->enabled;
    }

    public function name(): string
    {
        return $this->value('name')->text;
    }

    public function value(string $code): PresentedValue
    {
        return isset($this->values[$code]) ? $this->values[$code]->value : PresentedValue::none();
    }

    public function label(string $code): string
    {
        return isset($this->values[$code]) ? $this->values[$code]->label : $code;
    }

    /**
     * The value of the property that has the role, such as the product's picture.
     */
    public function withRole(AttributeRole $role): PresentedValue
    {
        foreach ($this->values as $value) {
            if ($value->role === $role) {
                return $value->value;
            }
        }

        return PresentedValue::none();
    }

    /**
     * The media ids of the product's picture, the first being the main one.
     *
     * @return list<int>
     */
    public function imageIds(): array
    {
        $raw = $this->withRole(AttributeRole::Image)->raw;

        return \is_array($raw) ? array_values(array_filter($raw, is_int(...))) : [];
    }

    /**
     * The items offered with it in the cart, as {@see LinkedProductsInterface} reads them.
     *
     * @return list<string>
     */
    public function goesWith(): array
    {
        return self::linked($this->withRole(AttributeRole::GoesWith));
    }

    /**
     * The properties that link other products, such as *Accessories* or *Spare parts*.
     *
     * @return array<string, list<string>> the items linked, by the code of the property
     */
    public function links(): array
    {
        return array_filter(array_map(static fn (ViewedValue $value): array => $value->isShown && $value->type === self::LINKED ? self::linked($value->value) : [], $this->values));
    }

    /**
     * What a property links: of the product, else of any of its variants.
     *
     * @return list<string>
     */
    public function linkedIn(string $code): array
    {
        $own = $this->links()[$code] ?? [];

        return $own !== [] ? $own : array_values(array_unique(array_merge([], ...array_map(static fn (self $variant): array => $variant->links()[$code] ?? [], $this->shownVariants()))));
    }

    /**
     * @return list<string>
     */
    private static function linked(PresentedValue $value): array
    {
        return \is_array($value->raw) ? array_values(array_filter($value->raw, is_string(...))) : [];
    }

    /**
     * Whether it can be ordered, see ProductListing.
     */
    public function isAvailable(): bool
    {
        return $this->listing->available;
    }

    public function seoTitle(): string
    {
        return $this->listing->search->title ?? $this->name();
    }

    /**
     * Its own, else the text of its description, else of its property `description` when it has one.
     */
    public function seoDescription(): string
    {
        return $this->listing->search->description ?? ($this->withRole(AttributeRole::Description)->text ?: (isset($this->values[self::DESCRIPTION]) ? $this->values[self::DESCRIPTION]->value->text : ''));
    }

    /**
     * The text its type uses as description, shown as text of its own rather than as a detail; null without one.
     */
    public function description(): ?ViewedValue
    {
        return array_find($this->values, static fn (ViewedValue $value): bool => $value->role === AttributeRole::Description && ! $value->isEmpty());
    }

    /**
     * The values a page lists: filled, without the name, those with a place of their own on the page, those a variant is chosen by and linked products,
     * which are shown as products.
     *
     * @return list<ViewedValue>
     */
    public function details(): array
    {
        return array_values(array_filter($this->values, fn (ViewedValue $value): bool => $value->isShown && ! $value->isEmpty() && \in_array($value->role, [null, AttributeRole::Content, AttributeRole::Weight, AttributeRole::Brand, AttributeRole::Barcode], true) && $value->type !== self::LINKED && $value->code !== 'name' && ! \in_array($value->code, $this->identity->axes, true)));
    }

    /**
     * @return array<string, ViewedValue> by property code
     */
    public function values(): array
    {
        return $this->values;
    }

    /**
     * Whether the website may show it in this locale: active and complete there.
     */
    public function isShown(): bool
    {
        return $this->identity->enabled && $this->completeness->complete;
    }

    /**
     * The labels of the required properties it still lacks in its language, for an editor to fill in.
     *
     * @return list<string>
     */
    public function missingLabels(): array
    {
        return array_map($this->label(...), $this->completeness->missing);
    }

    /**
     * @return list<ProductView> the variants the website may show
     */
    public function shownVariants(): array
    {
        return array_values(array_filter($this->variants, static fn (self $variant): bool => $variant->isShown()));
    }

    /**
     * Per property its variants vary in, the values a visitor chooses from; `$current` is the variant shown now, else
     * `$chosen` holds the values chosen so far by property code. An option leads to a variant (`variantId`) once
     * every property is chosen, else to the values chosen with it (`chosen`).
     *
     * @param array<array-key, mixed> $chosen
     *
     * @return list<array{code: string, label: string, options: list<array{text: string, variantId: ?string, chosen: ?array<string, string>, selected: bool, available: bool}>}>
     */
    public function variantChoices(?self $current = null, array $chosen = []): array
    {
        return VariantChoices::of($this, $current, $chosen);
    }

    /**
     * What tells a variant apart for a visitor: its axis values, "Red · XS"; empty for a product.
     */
    public function variantLabel(): string
    {
        return Joined::with(' · ', array_map(fn (string $code): string => $this->value($code)->text, $this->identity->axes));
    }

    public function isVariant(): bool
    {
        return $this->identity->variantId !== null;
    }
}
