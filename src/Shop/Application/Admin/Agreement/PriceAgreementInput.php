<?php

declare(strict_types=1);

namespace Yiggle\Hive\Shop\Application\Admin\Agreement;

/**
 * What is left out stays as it is.
 *
 * @internal
 */
final class PriceAgreementInput
{
    public ?string $name = null;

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

    /**
     * @var list<array<string, mixed>>|null each with `from` and `value`, such as `8,50` or `10%`
     */
    public ?array $steps = null;

    public ?bool $active = null;
}
