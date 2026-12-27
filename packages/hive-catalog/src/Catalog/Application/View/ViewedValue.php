<?php

declare(strict_types=1);

namespace Yiggle\Hive\Catalog\Application\View;

use Yiggle\Hive\Catalog\Domain\AttributeType\PresentedValue;
use Yiggle\Hive\Catalog\Domain\Model\AttributeRole;

/**
 * One property of a product as the website shows it: its label in the locale, its value, its role, if any, and its
 * kind of property, so a page can show formatted text as such. `isShown` is false for
 * what is only for those who work with the products.
 *
 * @api
 */
final readonly class ViewedValue
{
    public function __construct(
        public string $code,
        public string $label,
        public PresentedValue $value,
        public ?AttributeRole $role = null,
        public string $type = '',
        public bool $isShown = true,
    ) {
    }

    public function isEmpty(): bool
    {
        return $this->value->text === '' && $this->value->raw === null;
    }
}
