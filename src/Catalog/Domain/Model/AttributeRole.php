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

    case Description = 'description';

    /**
     * The kinds of property that can carry the role.
     *
     * @return list<string>
     */
    public function types(): array
    {
        return match ($this) {
            self::Image => ['media'],
            self::Description => ['rich_text', 'long_text'],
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
