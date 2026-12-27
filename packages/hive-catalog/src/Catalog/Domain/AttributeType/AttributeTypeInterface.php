<?php

declare(strict_types=1);

namespace Yiggle\Hive\Catalog\Domain\AttributeType;

/**
 * A kind of property. Register an implementation with {@see AsAttributeType}; extend {@see AbstractAttributeType} for
 * the defaults.
 *
 * @api
 */
interface AttributeTypeInterface extends AttributeTypeDefinitionInterface, AdminAttributeTypeInterface, WebsiteAttributeTypeInterface
{
}
