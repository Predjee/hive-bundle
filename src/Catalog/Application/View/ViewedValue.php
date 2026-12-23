<?php

declare(strict_types=1);

namespace Yiggle\Hive\Catalog\Application\View;

use Yiggle\Hive\Catalog\Domain\AttributeType\PresentedValue;
use Yiggle\Hive\Catalog\Domain\Model\AttributeRole;

/**
 * One property of a product as the website shows it: its label in the locale, its value and its role, if any.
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
    ) {
    }

    public function isEmpty(): bool
    {
        return $this->value->text === '' && $this->value->raw === null;
    }
}
