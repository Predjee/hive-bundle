<?php

declare(strict_types=1);

namespace Yiggle\Hive\Catalog\Domain\Model;

/**
 * What a property means for the product's page, beyond its value: its picture, or its title and description for
 * search engines. At most one property of a product type has each role.
 *
 * @api
 */
enum AttributeRole: string
{
    case Image = 'image';

    case SeoTitle = 'seo_title';

    case SeoDescription = 'seo_description';

    /**
     * The kinds of property that can carry the role.
     *
     * @return list<string>
     */
    public function types(): array
    {
        return match ($this) {
            self::Image => ['media'],
            self::SeoTitle => ['text'],
            self::SeoDescription => ['text', 'long_text'],
        };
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
