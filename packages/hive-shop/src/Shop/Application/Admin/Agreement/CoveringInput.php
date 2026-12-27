<?php

declare(strict_types=1);

namespace Yiggle\Hive\Shop\Application\Admin\Agreement;

/**
 * For whom and on what; what is left out stays as it is.
 *
 * @internal
 */
abstract class CoveringInput
{
    /**
     * The id of a group, or `everybody`.
     */
    public ?string $group = null;

    public ?string $scope = null;

    /**
     * @var list<string>|null
     */
    public ?array $collections = null;

    /**
     * @var list<string>|null
     */
    public ?array $products = null;
}
