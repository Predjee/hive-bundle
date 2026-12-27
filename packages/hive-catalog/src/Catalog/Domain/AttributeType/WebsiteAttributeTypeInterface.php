<?php

declare(strict_types=1);

namespace Yiggle\Hive\Catalog\Domain\AttributeType;

/**
 * @api
 */
interface WebsiteAttributeTypeInterface
{
    public function present(AttributeValue $value, PresentationContext $context): PresentedValue;
}
