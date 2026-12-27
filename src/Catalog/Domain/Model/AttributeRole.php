<?php

declare(strict_types=1);

namespace Yiggle\Hive\Catalog\Domain\Model;

/**
 * What a property means for the product's page, beyond its value: its picture, its description, or what
 * goes with it. At most one property of a product type has each role.
 *
 * @api
 */
enum AttributeRole: string
{
    case Image = 'image';

    case Description = 'description';

    /**
     * Offered in the cart with the product, such as the filter that goes with the oil.
     */
    case GoesWith = 'goes_with';

    /**
     * How much is in it, for the price per kilo, litre or metre.
     */
    case Content = 'content';

    /**
     * What it weighs with its packaging, for what sending costs.
     */
    case Weight = 'weight';

    /**
     * Who makes it, for search engines and price comparison.
     */
    case Brand = 'brand';

    /**
     * The EAN, UPC or ISBN, for search engines and price comparison.
     */
    case Barcode = 'barcode';

    /**
     * What a customer gets for their money, such as an e-book: never on the website, only for who paid.
     */
    case Download = 'download';

    /**
     * Whether only a shop has use for it.
     */
    public function isForSelling(): bool
    {
        return \in_array($this, [self::GoesWith, self::Content, self::Weight, self::Download], true);
    }

    /**
     * The kinds of property that can carry the role.
     *
     * @return list<string>
     */
    public function types(): array
    {
        return match ($this) {
            self::Image, self::Download => ['media'],
            self::Description => ['rich_text', 'long_text'],
            self::GoesWith => ['product'],
            self::Content, self::Weight => ['measurement'],
            self::Brand => ['text', 'choice'],
            self::Barcode => ['text'],
        };
    }

    public function fits(string $type): bool
    {
        return \in_array($type, $this->types(), true);
    }

    /**
     * The field of the product type form.
     */
    public function field(): string
    {
        return 'role_' . $this->value;
    }

    public function labelKey(): string
    {
        return 'yiggle_hive.catalog.role.' . $this->value;
    }
}
