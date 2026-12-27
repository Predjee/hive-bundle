<?php

declare(strict_types=1);

namespace Yiggle\Hive\Catalog\Domain\AttributeType;

/**
 * Whether and how visitors and editors filter on a property.
 *
 * @api
 */
enum FilterKind: string
{
    case None = 'none';

    /**
     * One or more of its values, with counts.
     */
    case Choice = 'choice';

    /**
     * From and to.
     */
    case Range = 'range';

    /**
     * What a product fits, such as a car or a printer: visitors say which one they have and see what fits it.
     */
    case Fit = 'fit';
}
