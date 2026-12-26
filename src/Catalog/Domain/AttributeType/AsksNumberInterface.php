<?php

declare(strict_types=1);

namespace Yiggle\Hive\Catalog\Domain\AttributeType;

/**
 * A type whose values are whole numbers a visitor can pick from, such as the year of a car. One part is a number; the
 * parts `from` and `to` are every number between them.
 *
 * @api
 */
interface AsksNumberInterface
{
    /**
     * Whether the numbers are stored as visitors read them, so without decimals.
     */
    public function asksNumber(AttributeSettings $settings): bool;
}
